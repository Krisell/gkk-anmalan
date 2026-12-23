<?php

namespace App\Services;

use App\Models\CleaningPeriod;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Lets the members pick when to clean, before the rest of the groups are randomized. */
class CleaningPicks
{
    /**
     * How many in each group can pick their period. The others are randomized, since a group of only members who picked
     * would leave the members who seldom visit the site to clean with each other.
     */
    public const SEATS = 2;

    /** Gives the member a seat, instead of the one they may already have. Returns the reason if it isn't possible. */
    public static function pick(CleaningPeriod $period, User $user): ?string
    {
        return DB::transaction(function () use ($period, $user) {
            // All are locked, so that two members can't take the last seat, or one member two seats, at the same time.
            $open = CleaningPeriod::openForPicks()->orderBy('id')->lockForUpdate()->pluck('id');

            if (! $open->contains($period->id)) {
                return 'Det går inte längre att välja den perioden.';
            }

            if ($period->cleaners()->whereKeyNot($user->id)->count() >= self::SEATS) {
                return 'Någon annan hann före. Välj en annan period.';
            }

            self::remove($user);
            $period->cleaners()->attach($user->id, ['picked' => true]);

            return null;
        });
    }

    public static function remove(User $user): void
    {
        CleaningPeriod::picking()->get()->each(fn (CleaningPeriod $period) => $period->cleaners()->detach($user->id));
    }

    /** What the schedule's page shows while the members pick, and until the rest of the groups are randomized. */
    public static function forMember(User $user): ?array
    {
        $periods = CleaningPeriod::picking()->with('cleaners')->orderBy('starts_on')->get();

        if ($periods->isEmpty()) {
            return null;
        }

        return [
            'open' => $periods->first()->pick_until->gte(today()),
            'lastDay' => $periods->first()->pickUntil(),
            'seats' => self::SEATS,
            'exempt' => $user->exempt_from_cleaning,
            'periods' => $periods->map->summary(),
        ];
    }

    /** Asks the member to pick, or tells what they have picked. Null when there is nothing to pick for them. */
    public static function invitationFor(User $user): ?array
    {
        $open = CleaningPeriod::openForPicks();

        if ($user->exempt_from_cleaning || ! $first = (clone $open)->first()) {
            return null;
        }

        return [
            'lastDay' => $first->pickUntil(),
            'own' => $open->whereHas('cleaners', fn ($query) => $query->whereKey($user->id))->first()?->summary(),
        ];
    }
}
