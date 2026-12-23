<?php

namespace App\Services;

use App\Models\Competition;
use App\Models\Event;
use App\Models\SentPushMessage;
use App\Models\User;
use App\Notifications\PushMessage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Who can get push notifications, and what they say. See docs/notifications.md */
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

    /** Has to be called when a message is sent. The app asks for them when it is opened again (tappedNotification.js). */
    public static function remember(User $member, PushMessage $message): void
    {
        SentPushMessage::create(['user_id' => $member->id, 'tag' => $message->tag, 'url' => $message->url]);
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
            self::message('Ny tävling: Testtävlingen', self::details(new Competition($example)), '/competitions'),
            self::message('Ny funktionärsanmälan öppen', 'Testtävlingen. '.self::details(new Event($example)), '/events'),
        ];
    }

    private static function message(string $title, string $body, string $url): PushMessage
    {
        return new PushMessage($title, Str::limit($body, 300), $url);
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
