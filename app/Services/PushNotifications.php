<?php

namespace App\Services;

use App\Models\Competition;
use App\Models\Event;
use App\Models\User;
use App\Models\YearPlanItem;
use App\Notifications\PushMessage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\Channels\DatabaseChannel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Minishlink\WebPush\MessageSentReport;
use NotificationChannels\WebPush\WebPushChannel;

/** Who gets notifications, and what they say. See docs/notifications.md */
class PushNotifications
{
    /**
     * Everyone, or only those who test the notifications.
     *
     * @return Builder<User>
     */
    public static function members(): Builder
    {
        $for = Str::lower(\trim((string) config('gkk.push-notifications-for')));

        return $for === 'all'
            ? User::active()
            : User::active()->whereIn('email', \array_map(\trim(...), \explode(',', $for)));
    }

    /**
     * Those who have turned them on, on at least one device.
     *
     * @return Builder<User>
     */
    public static function receivers(): Builder
    {
        return self::members()->has('pushSubscriptions');
    }

    public static function availableTo(User $user): bool
    {
        return config('webpush.vapid.public_key')
            && config('webpush.vapid.private_key')
            // An admin who looks at the site as a member would otherwise connect their own phone to that member.
            && ! session()->has('original_impersonating_user')
            && self::members()->whereKey($user->id)->exists();
    }

    /**
     * Shows the message in the member's list at /notifications, and sends it to the devices where the member has turned
     * notifications on. Returns how many devices it was sent to.
     */
    public static function send(User $member, PushMessage $message): int
    {
        self::save($member, $message);

        return self::push($member, $message);
    }

    /**
     * Saves the message for all of the members before it is sent to the first device. If the sending is interrupted, all
     * of them still have it in their lists. Returns how many devices it was sent to for each member.
     *
     * @param  Collection<int, User>  $members
     * @return Collection<int, int>
     */
    public static function sendToSeveral(Collection $members, PushMessage $message): Collection
    {
        // Each member has their own, since the id tells who has read it.
        $messages = $members->map(fn () => clone $message);

        DB::transaction(fn () => $members->each(fn (User $member, int $key) => self::save($member, $messages[$key])));

        return $members->map(fn (User $member, int $key) => self::push($member, $messages[$key]));
    }

    /**
     * The notifications that led to the page. Not those that an admin has written, since the page says nothing about what
     * the admin wrote.
     */
    public static function markPageAsRead(User $member, string $path): void
    {
        $member->unreadNotifications()
            ->whereNull('data->sent_by')
            ->where('data->url', $path)
            ->update(['read_at' => now()]);
    }

    private static function save(User $member, PushMessage $message): void
    {
        // In the order they are sent, since several can be sent the same second.
        $message->id = (string) Str::uuid7();
        app(DatabaseChannel::class)->send($member, $message);
    }

    private static function push(User $member, PushMessage $message): int
    {
        if ($member->pushSubscriptions->isEmpty()) {
            return 0;
        }

        // One device that fails must not stop the notifications to the other members.
        $devices = rescue(fn () => collect(app(WebPushChannel::class)->send($member, $message))
            ->filter(fn (MessageSentReport $report) => $report->isSuccess())
            ->count(), 0);

        $member->notifications()->whereKey($message->id)->update(['devices' => $devices]);

        return $devices;
    }

    /** @param  Collection<int, Competition>  $competitions */
    public static function newCompetitions(Collection $competitions): PushMessage
    {
        if ($competitions->count() > 1) {
            return self::message("{$competitions->count()} nya tävlingar", self::names($competitions), '/competitions');
        }

        $competition = $competitions->firstOrFail();

        return self::message("Ny tävling: {$competition->name}", self::details($competition), "/competitions/{$competition->id}");
    }

    /** @param  Collection<int, Event>  $events */
    public static function newEvents(Collection $events): PushMessage
    {
        if ($events->count() > 1) {
            return self::message("{$events->count()} nya funktionärsanmälningar öppna", self::names($events), '/events');
        }

        $event = $events->firstOrFail();

        return self::message(
            'Ny funktionärsanmälan öppen',
            \trim("{$event->name}. ".self::details($event)),
            "/events/{$event->id}",
        );
    }

    /**
     * To the admins, about what is not done in the plan for the year.
     *
     * @param  Collection<int, array{YearPlanItem, int}>  $deadlines  Each with the year it is about
     */
    public static function yearPlanDeadlines(Collection $deadlines): PushMessage
    {
        if ($deadlines->count() > 1) {
            $names = $deadlines->map(fn (array $deadline) => $deadline[0]->title)->join(', ', ' och ');

            return self::message("{$deadlines->count()} saker i årshjulet närmar sig", "{$names}.", '/admin/year-plan');
        }

        [$item, $year] = $deadlines->firstOrFail();
        ['ends_on' => $lastDay, 'approximate' => $approximate] = $item->datesIn($year);
        $days = (int) today()->diffInDays($lastDay);

        return self::message(
            "Årshjulet: {$item->title}",
            ($approximate ? 'Ungefärlig deadline ' : 'Deadline ').match ($days) {
                0 => 'i dag',
                1 => 'i morgon',
                default => "om {$days} dagar",
            }.', '.self::day($lastDay).'. Inte klart än.',
            '/admin/year-plan',
        );
    }

    /**
     * One of each kind, about something made up.
     *
     * @return list<PushMessage>
     */
    public static function examples(): array
    {
        $example = [
            'location' => 'Göteborg',
            'date' => today()->addMonth(),
            'last_registration_at' => today()->addWeeks(2),
        ];

        return [
            self::message('Ny tävling: Testtävlingen', self::details(new Competition($example)), '/competitions', isTest: true),
            self::message('Ny funktionärsanmälan öppen', 'Testtävlingen. '.self::details(new Event($example)), '/events', isTest: true),
        ];
    }

    private static function message(string $title, string $body, string $url, bool $isTest = false): PushMessage
    {
        return new PushMessage($title, Str::limit($body, 300), $url, isTest: $isTest);
    }

    private static function names(Collection $items): string
    {
        return $items->pluck('name')->join(', ', ' och ');
    }

    /** When, where and the last day to register, as far as they are known. */
    private static function details(Competition|Event $item): string
    {
        return collect([
            collect([Str::ucfirst(self::day($item->date)), $item->location])->filter()->join(', '),
            $item->last_registration_at ? 'Anmäl dig senast '.self::day($item->last_registration_at) : null,
        ])->filter()->map(fn (string $sentence) => "{$sentence}.")->join(' ');
    }

    private static function day(mixed $date): string
    {
        return $date ? Carbon::parse($date)->locale('sv')->isoFormat('dddd D MMMM') : '';
    }
}
