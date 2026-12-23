<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Two weeks in which a group of members cleans the gym, on a day they choose themselves. It is a draft that only the
 * admins see until it is activated.
 */
class CleaningPeriod extends Model
{
    use HasFactory;

    public const WEEKS = 2;

    protected $guarded = [];

    protected $casts = [
        'starts_on' => 'date:Y-m-d',
        'ends_on' => 'date:Y-m-d',
        'activated_at' => 'datetime',
    ];

    /**
     * The group, without those who have left the club or been exempted since it was made.
     *
     * @return BelongsToMany<User, $this>
     */
    public function cleaners(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->inCleaningRotation()->orderBy('first_name')->orderBy('last_name');
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereNotNull('activated_at');
    }

    public function scopeDraft(Builder $query): void
    {
        $query->whereNull('activated_at');
    }

    public function scopeNotEnded(Builder $query): void
    {
        $query->whereDate('ends_on', '>=', now()->toDateString());
    }

    /** E.g. "2–3". */
    public function weeks(): string
    {
        return $this->range((string) $this->starts_on->isoWeek(), (string) $this->ends_on->isoWeek());
    }

    /** E.g. "11–24 januari" or "25 januari – 7 februari". */
    public function dates(): string
    {
        $start = $this->starts_on->locale('sv');
        $end = $this->ends_on->locale('sv');

        return $start->isSameMonth($end)
            ? $this->range((string) $start->day, (string) $end->day).$end->isoFormat(' MMMM')
            : $start->isoFormat('D MMMM').' – '.$end->isoFormat('D MMMM');
    }

    /** What the pages show. The members see it too, so it has only the names of the cleaners. */
    public function summary(): array
    {
        return [
            'id' => $this->id,
            'weeks' => $this->weeks(),
            'dates' => $this->dates(),
            'started' => $this->starts_on->lte(today()),
            'cleaners' => $this->cleaners->map(fn (User $user) => ['id' => $user->id, 'name' => $user->fullName()]),
        ];
    }

    /**
     * Who cleans now, or next if nobody does, and when it is the member's own turn. Null without an active schedule,
     * and for accounts that are not approved yet.
     */
    public static function overviewFor(User $user): ?array
    {
        if ($user->granted_by == 0) {
            return null;
        }

        $upcoming = self::active()->notEnded()->orderBy('starts_on');
        $period = (clone $upcoming)->with('cleaners')->first();

        if (! $period) {
            return null;
        }

        return [
            'period' => $period->summary(),
            'own' => $upcoming->whereHas('cleaners', fn ($query) => $query->whereKey($user->id))->first()?->summary(),
        ];
    }

    private function range(string $from, string $to): string
    {
        return $from === $to ? $from : "{$from}–{$to}";
    }
}
