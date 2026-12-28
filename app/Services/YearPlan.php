<?php

namespace App\Services;

use App\Models\AnnualMeeting;
use App\Models\Competition;
use App\Models\Event;
use App\Models\YearPlanItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Everything in the plan for the year (årshjulet): what is added to the plan itself, and what already has a date
 * elsewhere on the site. The latter is only shown, and is changed on the page it comes from.
 */
class YearPlan
{
    /** @return list<array<string, mixed>> */
    public static function items(): array
    {
        return [
            ...YearPlanItem::with('dates', 'statuses.completedBy')->orderBy('id')->get()->map->present(),
            ...self::competitions(),
            ...self::events(),
            ...self::annualMeetings(),
        ];
    }

    private static function competitions(): Collection
    {
        return Competition::whereNotNull('date')->orderBy('date')->get()
            ->map(fn (Competition $competition) => self::fromSite('competition', $competition->id, [
                'title' => $competition->name,
                'category' => 'competition',
                'description' => self::timeAndPlace($competition->time, $competition->location),
                'url' => "/admin/competitions/{$competition->id}",
            ], $competition->date, $competition->end_date));
    }

    private static function events(): Collection
    {
        $annualMeetings = AnnualMeeting::whereNotNull('date')->get()->map(fn ($meeting) => $meeting->date->toDateString());

        return Event::whereNotNull('date')->orderBy('date')->get()
            // The annual meeting can also be an event, to register helpers for it.
            ->reject(fn (Event $event) => Str::contains($event->name, 'årsmöte', ignoreCase: true)
                && $annualMeetings->contains(Carbon::parse($event->date)->toDateString()))
            ->map(fn (Event $event) => self::fromSite('event', $event->id, [
                'title' => $event->name,
                'category' => 'members',
                'description' => self::timeAndPlace($event->time, $event->location),
                'url' => "/admin/events/{$event->id}",
            ], $event->date, $event->end_date));
    }

    private static function annualMeetings(): Collection
    {
        return AnnualMeeting::whereNotNull('date')->orderBy('date')->get()
            ->map(fn (AnnualMeeting $meeting) => self::fromSite('annual-meeting', $meeting->id, [
                'title' => 'Årsmöte',
                'category' => 'meeting',
                'description' => self::timeAndPlace($meeting->time, $meeting->location),
                'url' => '/admin/annual-meeting',
            ], $meeting->date));
    }

    /**
     * In the same format as YearPlanItem::present(), with where it comes from.
     *
     * @param  array<string, ?string>  $attributes
     * @return array<string, mixed>
     */
    private static function fromSite(string $source, int $id, array $attributes, mixed $from, mixed $to = null): array
    {
        $startsOn = Carbon::parse($from)->toDateString();
        $endsOn = $to ? Carbon::parse($to)->toDateString() : $startsOn;

        return [
            // Not the same as the id of an item in the plan
            'id' => "{$source}-{$id}",
            'source' => $source,
            ...$attributes,
            'starts_on' => $startsOn,
            // The end date isn't checked when a competition or an event is saved.
            'ends_on' => \max($startsOn, $endsOn),
            'repeats_yearly' => false,
            'approximate' => false,
            'dates' => [],
            'remind_days_before' => null,
            'done' => [],
        ];
    }

    private static function timeAndPlace(?string $time, ?string $place): ?string
    {
        return \implode(', ', \array_filter([$time, $place])) ?: null;
    }
}
