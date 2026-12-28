<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

/**
 * Something in the club's plan for the year (årshjulet). It either repeats every year or belongs to a single one, and
 * is either on exact dates or at some point within a range.
 *
 * @property int $id
 * @property string $title
 * @property string $category
 * @property ?string $description
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 * @property bool $repeats_yearly
 * @property bool $approximate
 * @property bool $important
 */
class YearPlanItem extends Model
{
    /** Their names and colors are in resources/js/utils/yearPlan.js. */
    public const CATEGORIES = ['competition', 'meeting', 'economy', 'members', 'other'];

    /** How long before an important deadline the admins are reminded of it. */
    public const REMINDER_DAYS = [7, 3, 1];

    protected $guarded = [];

    protected $attributes = ['important' => false];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date:Y-m-d',
            'ends_on' => 'date:Y-m-d',
            'repeats_yearly' => 'boolean',
            'approximate' => 'boolean',
            'important' => 'boolean',
        ];
    }

    /** @return HasMany<YearPlanDate, $this> */
    public function dates(): HasMany
    {
        return $this->hasMany(YearPlanDate::class)->orderBy('year');
    }

    /** @return HasMany<YearPlanStatus, $this> */
    public function statuses(): HasMany
    {
        return $this->hasMany(YearPlanStatus::class)->orderBy('year');
    }

    /**
     * When it takes place the year it starts, or null if it doesn't. As occurrenceStarting() in
     * resources/js/utils/yearPlan.js.
     *
     * @return ?array{starts_on: Carbon, ends_on: Carbon, approximate: bool}
     */
    public function datesIn(int $year): ?array
    {
        if (! $this->repeats_yearly && $this->starts_on->year !== $year) {
            return null;
        }

        $decided = $this->repeats_yearly ? $this->dates->firstWhere('year', $year) : null;

        if ($decided) {
            return ['starts_on' => $decided->starts_on, 'ends_on' => $decided->ends_on, 'approximate' => false];
        }

        $endsOn = $this->ends_on->copy()->addYearsNoOverflow($year - $this->starts_on->year);

        return [
            'starts_on' => $this->starts_on->copy()->addYearsNoOverflow($year - $this->starts_on->year),
            // The end of February is a day later in a leap year.
            'ends_on' => $this->approximate && $endsOn->day > 20 ? $endsOn->endOfMonth()->startOfDay() : $endsOn,
            'approximate' => $this->approximate,
        ];
    }

    /**
     * Whether it is time to remind the admins of it, REMINDER_DAYS before the last day of it. Also later than the exact
     * day, so that a missed run or something added late is caught up on.
     */
    public function needsReminder(int $year): bool
    {
        $dates = $this->datesIn($year);
        $status = $this->statuses->firstWhere('year', $year);

        if (! $this->important || ! $dates || $status?->completed_at || $dates['ends_on']->lt(today())) {
            return false;
        }

        $latest = collect(self::REMINDER_DAYS)
            ->map(fn (int $days) => $dates['ends_on']->copy()->subDays($days))
            ->filter(fn (Carbon $day) => $day->lte(today()))
            ->max();

        return $latest !== null && (! $status?->reminded_at || $status->reminded_at->lt($latest));
    }

    /** Whether it goes on past New Year, such as from December to January. */
    public function crossesNewYear(): bool
    {
        return $this->ends_on->year > $this->starts_on->year;
    }

    /**
     * Everything about it that an admin can change, for the activity log.
     *
     * @return array<string, mixed>
     */
    public function snapshot(): array
    {
        $this->load('dates', 'statuses.completedBy');

        return Arr::except($this->present(), 'id');
    }

    /**
     * What the admin page needs to show.
     *
     * @return array<string, mixed>
     */
    public function present(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'category' => $this->category,
            'description' => $this->description,
            'starts_on' => $this->starts_on->toDateString(),
            'ends_on' => $this->ends_on->toDateString(),
            'repeats_yearly' => $this->repeats_yearly,
            'approximate' => $this->approximate,
            'dates' => $this->dates->map(fn (YearPlanDate $date) => [
                'year' => $date->year,
                'starts_on' => $date->starts_on->toDateString(),
                'ends_on' => $date->ends_on->toDateString(),
            ])->values()->all(),
            'important' => $this->important,
            'done' => $this->statuses->whereNotNull('completed_at')->map(fn (YearPlanStatus $status) => [
                'year' => $status->year,
                'at' => $status->completed_at->toIso8601String(),
                'by' => $status->completedBy?->fullName(),
            ])->values()->all(),
        ];
    }
}
