<?php

namespace App\Models;

use App\Services\CleaningPicks;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Two weeks in which a group of members cleans the gym, on a day they choose themselves. The members may first pick
 * their period. When the rest of them are randomized it is a draft that only the admins see, until it is activated.
 */
class CleaningPeriod extends Model
{
    use HasFactory;

    public const WEEKS = 2;

    /** What a group does, from the list in the gym. The keys are saved when a task is ticked off, so don't change them. */
    public const TASKS = [
        'trash' => 'Plocka bort och släng skräp som ligger på hyllor och golv',
        'surfaces' => 'Damma av plana ytor',
        'equipment' => 'Lägg träningsutrustning på sin plats',
        'weights' => 'Se till att vikterna hänger ordnat',
        'vacuum' => 'Dammsug golv och ställningar',
        'wall' => 'Damma den sluttande väggytan',
    ];

    public const SUPPLIES = 'Städartiklar, till exempel trasor, hink och medel, finns att låna i receptionen. Dammsugaren finns i förrådet i stora salen.';

    protected $guarded = [];

    protected $casts = [
        'starts_on' => 'date:Y-m-d',
        'ends_on' => 'date:Y-m-d',
        'pick_until' => 'date:Y-m-d',
        'activated_at' => 'datetime',
    ];

    /**
     * The group, without those who have left the club or been exempted since it was made.
     *
     * @return BelongsToMany<User, $this>
     */
    public function cleaners(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('picked')->inCleaningRotation()->orderBy('first_name')->orderBy('last_name');
    }

    /** @return HasMany<CleaningTask, $this> */
    public function doneTasks(): HasMany
    {
        return $this->hasMany(CleaningTask::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereNotNull('activated_at');
    }

    /** Both a draft and what the members are picking from. There is only one of them at a time. */
    public function scopeNotActivated(Builder $query): void
    {
        $query->whereNull('activated_at');
    }

    public function scopeDraft(Builder $query): void
    {
        $query->whereNull('activated_at')->whereNull('pick_until');
    }

    /** Also after the last day to pick, until the rest of the groups are randomized. */
    public function scopePicking(Builder $query): void
    {
        $query->whereNull('activated_at')->whereNotNull('pick_until');
    }

    public function scopeOpenForPicks(Builder $query): void
    {
        $query->whereNull('activated_at')->whereDate('pick_until', '>=', today()->toDateString());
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

    /** E.g. "4 juli". */
    public function pickUntil(): ?string
    {
        return $this->pick_until ? self::day($this->pick_until) : null;
    }

    /** What the pages show. The members see it too, so it has only the names of the cleaners. */
    public function summary(): array
    {
        return [
            'id' => $this->id,
            'weeks' => $this->weeks(),
            'dates' => $this->dates(),
            'started' => $this->starts_on->lte(today()),
            'cleaners' => $this->cleaners->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->fullName(),
                'picked' => (bool) $user->getRelationValue('pivot')->picked,
            ]),
            'tasks' => $this->activated_at && $this->starts_on->lte(today()) ? $this->tasks() : [],
        ];
    }

    /** Every task, and who ticked it off when, if it is done. */
    public function tasks(): array
    {
        $done = $this->doneTasks->keyBy('task');

        return collect(self::TASKS)->map(fn (string $name, string $key) => [
            'key' => $key,
            'name' => $name,
            'done' => isset($done[$key])
                ? ['by' => $done[$key]->user?->fullName(), 'on' => self::day($done[$key]->created_at)]
                : null,
        ])->values()->all();
    }

    /** The period where the member can tick off tasks. It is possible for a week after the period too. */
    public static function toTickOffBy(User $user): ?self
    {
        return self::active()
            ->whereDate('starts_on', '<=', today()->toDateString())
            ->whereDate('ends_on', '>=', today()->subWeek()->toDateString())
            ->whereHas('cleaners', fn ($query) => $query->whereKey($user->id))
            ->orderByDesc('starts_on')
            ->first();
    }

    /**
     * Who cleans now, or next if nobody does, when it is the member's own turn, and if they can pick a period in the next
     * schedule. Null when there is none of it, and for accounts that are not approved yet.
     */
    public static function overviewFor(User $user): ?array
    {
        if ($user->granted_by == 0) {
            return null;
        }

        $upcoming = self::active()->notEnded()->orderBy('starts_on');
        $period = (clone $upcoming)->first();
        $invitation = CleaningPicks::invitationFor($user);

        if (! $period && ! $invitation) {
            return null;
        }

        return [
            'period' => $period?->summary(),
            'own' => $upcoming->whereHas('cleaners', fn ($query) => $query->whereKey($user->id))->first()?->summary(),
            'invitation' => $invitation,
        ];
    }

    private static function day(CarbonInterface $date): string
    {
        return $date->locale('sv')->isoFormat('D MMMM');
    }

    private function range(string $from, string $to): string
    {
        return $from === $to ? $from : "{$from}–{$to}";
    }
}
