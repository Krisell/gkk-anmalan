<?php

namespace App\Console\Commands;

use App\Models\Competition;
use App\Models\Event;
use App\Services\PushNotifications;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;

class NotifyMembers extends Command
{
    private const MONTHS_KEPT = 6;

    protected $signature = 'gkk:notify-members';

    protected $description = 'Send notifications about new competitions and events that members can register for';

    public function handle(): int
    {
        DatabaseNotification::where('created_at', '<', now()->subMonths(self::MONTHS_KEPT))->delete();

        $competitions = $this->announce(Competition::visible());
        $events = $this->announce(Event::visible());

        $members = $competitions->isEmpty() && $events->isEmpty()
            ? collect()
            : PushNotifications::members()->with('pushSubscriptions', 'competitionRegistrations', 'eventRegistrations')->get();

        foreach ($members as $member) {
            // Those who have answered already know, also if they will not take part.
            $newCompetitions = $competitions->whereNotIn('id', $member->competitionRegistrations->pluck('competition_id'));
            $newEvents = $events->whereNotIn('id', $member->eventRegistrations->pluck('event_id'));

            if ($newCompetitions->isNotEmpty()) {
                PushNotifications::send($member, PushNotifications::newCompetitions($newCompetitions));
            }

            if ($newEvents->isNotEmpty()) {
                PushNotifications::send($member, PushNotifications::newEvents($newEvents));
            }
        }

        $this->info("Competitions: {$competitions->count()}, events: {$events->count()}, members: {$members->count()}");

        return self::SUCCESS;
    }

    /**
     * Those that are open for registration and that the members have not been told about.
     *
     * @template T of Model
     *
     * @param  Builder<T>  $query
     * @return Collection<int, T>
     */
    private function announce(Builder $query): Collection
    {
        $new = $query
            ->whereNull('announced_at')
            ->where(fn ($query) => $query
                ->whereNull('date')
                ->orWhereDate('date', '>=', today()))
            ->where(fn ($query) => $query
                ->whereNull('last_registration_at')
                ->orWhereDate('last_registration_at', '>=', today()))
            ->orderBy('date')
            ->get();

        // Also when nobody gets the notifications, so that old news is not sent once somebody does. Before sending, so
        // that nobody gets the same notification every morning if something fails.
        $new->each(fn (Model $item) => $item->update(['announced_at' => now()]));

        return $new;
    }
}
