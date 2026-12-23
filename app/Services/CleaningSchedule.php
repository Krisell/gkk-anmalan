<?php

namespace App\Services;

use App\Models\CleaningPeriod;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Makes the schedule for cleaning the gym, where every member in the rotation has one turn. */
class CleaningSchedule
{
    private const GROUP_SIZE = 4;

    /** The schedule before this one is kept outside the site, and ends with week 28 in 2027. */
    private const FIRST_MONDAY = '2027-07-19';

    /** The Monday after the active schedule, or next Monday if that has passed. */
    public static function nextStart(): Carbon
    {
        $lastDay = CleaningPeriod::active()->max('ends_on');
        $start = $lastDay ? Carbon::parse($lastDay)->addDay() : Carbon::parse(self::FIRST_MONDAY);
        $nextMonday = today()->startOfWeek()->addWeek();

        return $start->gt($nextMonday) ? $start : $nextMonday;
    }

    /** Lets the members pick their period in a new schedule, which replaces the draft if there is one. */
    public static function openPicks(Carbon $startsOn, Carbon $pickUntil): void
    {
        DB::transaction(function () use ($startsOn, $pickUntil) {
            CleaningPeriod::notActivated()->delete();

            for ($index = 0; $index < self::groupCount(User::inCleaningRotation()->count()); $index++) {
                self::createPeriod($startsOn, $index, $pickUntil);
            }
        });
    }

    /** Replaces the draft, if there is one, with a new randomized schedule. */
    public static function randomize(Carbon $startsOn): void
    {
        DB::transaction(function () use ($startsOn) {
            CleaningPeriod::notActivated()->delete();

            foreach (self::groups(self::rotation()) as $index => $group) {
                self::createPeriod($startsOn, $index)->cleaners()->attach($group->pluck('id'));
            }
        });
    }

    /**
     * Randomizes the members who haven't picked a period, and closes the picking. Can be repeated until the schedule is
     * activated. The members may have become more or fewer since the periods were made, and then so do the periods.
     */
    public static function randomizeRest(): void
    {
        DB::transaction(function () {
            $periods = CleaningPeriod::notActivated()->orderBy('id')->lockForUpdate()->get()->sortBy('starts_on')->values();
            $startsOn = $periods->firstOrFail()->starts_on;
            $members = self::rotation();
            $picks = $periods->map(fn (CleaningPeriod $period) => $period->cleaners()->wherePivot('picked', true)->pluck('users.id')->all())->all();

            while (\count($picks) > self::groupCount($members->count()) && \end($picks) === []) {
                \array_pop($picks);
            }

            $groups = self::groups($members, $picks);

            foreach ($groups as $index => $group) {
                $period = $periods[$index] ?? self::createPeriod($startsOn, $index);
                $period->update(['pick_until' => null]);
                $period->cleaners()->sync($group->mapWithKeys(fn (User $member) => [
                    $member->id => ['picked' => \in_array($member->id, $picks[$index] ?? [])],
                ]));
            }

            $periods->slice($groups->count())->each->delete();
        });
    }

    /**
     * Random groups with both members who visit the site often and members who seldom do. The members that are left
     * over when the groups are full get a group each, so some groups have one more.
     *
     * @param  Collection<int, User>  $members
     * @param  list<list<int>>  $picks  The ids of the members who have picked each group, if any have
     * @return Collection<int, Collection<int, User>>
     */
    public static function groups(Collection $members, array $picks = []): Collection
    {
        $groupCount = \max(self::groupCount($members->count()), \count($picks));

        // The members are split into levels from the latest visit to the oldest, with one member per group in each
        // level. Every group should then have a member from each level, as far as the picks allow.
        $levels = $members->sortByDesc(fn (User $member) => (string) $member->last_visited_at)->chunk($groupCount);

        $groups = collect(\range(0, $groupCount - 1))->map(fn (int $group) => $members->whereIn('id', $picks[$group] ?? [])->values());
        $sizes = self::sizes($groups, $members->count());

        // The last level comes first, so that those who seldom visit are spread out before the groups with picks fill up.
        foreach ($levels->reverse() as $level) {
            $fromLevel = fn (int $group) => $groups[$group]->whereIn('id', $level->pluck('id'))->count();

            foreach ($level->whereNotIn('id', collect($picks)->flatten())->shuffle() as $member) {
                $group = $groups->keys()
                    ->filter(fn (int $group) => $groups[$group]->count() < $sizes[$group])
                    ->shuffle()
                    ->sortBy([
                        fn (int $a, int $b) => $fromLevel($a) <=> $fromLevel($b),
                        fn (int $a, int $b) => $sizes[$b] - $groups[$b]->count() <=> $sizes[$a] - $groups[$a]->count(),
                    ])
                    ->first();

                $groups[$group]->push($member);
            }
        }

        return $groups;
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

    /** @return Collection<int, User> */
    private static function rotation(): Collection
    {
        return User::inCleaningRotation()->get(['id', 'last_visited_at'])->toBase();
    }

    private static function groupCount(int $members): int
    {
        return \max(1, \intdiv($members, self::GROUP_SIZE));
    }

    /**
     * How many each group should have when the members are divided evenly. Those with the most picks get the members that
     * are left over.
     *
     * @param  Collection<int, Collection<int, User>>  $groups  With only the members who picked them
     * @return array<int, int>
     */
    private static function sizes(Collection $groups, int $members): array
    {
        $size = \intdiv($members, $groups->count());
        $leftOver = $members % $groups->count();

        return $groups->keys()->shuffle()
            ->sortByDesc(fn (int $group) => $groups[$group]->count())
            ->values()
            ->mapWithKeys(fn (int $group, int $order) => [
                $group => \max($size + ($order < $leftOver ? 1 : 0), $groups[$group]->count()),
            ])
            ->all();
    }

    private static function createPeriod(CarbonInterface $scheduleStartsOn, int $index, ?Carbon $pickUntil = null): CleaningPeriod
    {
        $start = $scheduleStartsOn->copy()->addWeeks($index * CleaningPeriod::WEEKS);

        return CleaningPeriod::create([
            'starts_on' => $start,
            'ends_on' => $start->copy()->addWeeks(CleaningPeriod::WEEKS)->subDay(),
            'pick_until' => $pickUntil,
        ]);
    }
}
