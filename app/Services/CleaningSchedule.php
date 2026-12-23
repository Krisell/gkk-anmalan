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
    /** Replaces the draft, if there is one, with a new randomized schedule. */
    public static function randomize(Carbon $startsOn, int $groupSize): void
    {
        $groups = self::groups(User::inCleaningRotation()->get(['id', 'last_visited_at']), $groupSize);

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
     * Random groups with both members who visit the site often and members who seldom do. A group has at most the
     * given size, and those that can't be full are one short.
     *
     * @param  Collection<int, User>  $members
     * @return Collection<int, Collection<int, User>>
     */
    public static function groups(Collection $members, int $size): Collection
    {
        $groupCount = \max(1, (int) \ceil($members->count() / $size));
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
