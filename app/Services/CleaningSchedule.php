<?php

namespace App\Services;

use App\Models\CleaningPeriod;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Makes the schedule for cleaning the gym, where every member in the rotation has one turn. */
class CleaningSchedule
{
    private const GROUP_SIZE = 4;

    /** Replaces the draft, if there is one, with a new randomized schedule. */
    public static function randomize(Carbon $startsOn): void
    {
        $groups = self::groups(User::inCleaningRotation()->get(['id', 'last_visited_at']));

        DB::transaction(function () use ($startsOn, $groups) {
            CleaningPeriod::draft()->delete();

            foreach ($groups as $index => $group) {
                $start = $startsOn->copy()->addWeeks($index * CleaningPeriod::WEEKS);

                CleaningPeriod::create([
                    'starts_on' => $start,
                    'ends_on' => $start->copy()->addWeeks(CleaningPeriod::WEEKS)->subDay(),
                ])->cleaners()->attach($group->pluck('id'));
            }
        });
    }

    /**
     * Random groups with both members who visit the site often and members who seldom do. The members that are left
     * over when the groups are full get a group each, so some groups have one more.
     *
     * @param  Collection<int, User>  $members
     * @return Collection<int, Collection<int, User>>
     */
    public static function groups(Collection $members): Collection
    {
        $groupCount = \max(1, \intdiv($members->count(), self::GROUP_SIZE));
        $groups = [];

        // The members are split into levels from the latest visit to the oldest, with one member per group in each
        // level. Every group then gets a random member from each level.
        $levels = $members->sortByDesc(fn (User $member) => (string) $member->last_visited_at)->chunk($groupCount);

        foreach ($levels as $level) {
            foreach ($level->shuffle()->values() as $group => $member) {
                $groups[$group][] = $member;
            }
        }

        return collect($groups)->shuffle()->map(fn (array $group) => collect($group));
    }

    /** Shows the draft to the members. It replaces the active schedule from the day it starts. */
    public static function activateDraft(): void
    {
        DB::transaction(function () {
            $startsOn = CleaningPeriod::draft()->orderBy('starts_on')->firstOrFail()->starts_on;

            CleaningPeriod::active()->whereDate('starts_on', '>=', $startsOn)->delete();
            CleaningPeriod::active()->whereDate('ends_on', '>=', $startsOn)->update(['ends_on' => $startsOn->copy()->subDay()]);
            CleaningPeriod::draft()->update(['activated_at' => now()]);
        });
    }
}
