<?php

namespace App\Services;

use App\Models\Competition;
use App\Models\SentPushMessage;
use App\Models\User;
use App\Notifications\PushMessage;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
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
            return self::message("{$competitions->count()} nya tävlingar", $competitions->pluck('name')->join(', ', ' och '));
        }

        $competition = $competitions->firstOrFail();
        $day = Str::ucfirst(self::day($competition->date));

        return self::message("Ny tävling: {$competition->name}", collect([
            collect([$day, $competition->location])->filter()->join(', '),
            $competition->last_registration_at ? 'Anmäl dig senast '.self::day($competition->last_registration_at) : null,
        ])->filter()->map(fn (string $sentence) => "{$sentence}.")->join(' '), $competition);
    }

    /** @param  Collection<int, Competition>  $competitions */
    public static function deadlines(Collection $competitions): PushMessage
    {
        if ($competitions->count() > 1) {
            return self::message(
                "Snart stänger anmälan till {$competitions->count()} tävlingar",
                $competitions
                    ->map(fn (Competition $competition) => "{$competition->name} (".self::day($competition->last_registration_at, 'D MMMM').')')
                    ->join(', ', ' och '),
            );
        }

        $competition = $competitions->firstOrFail();
        $day = $competition->last_registration_at?->isToday() ? 'idag' : self::day($competition->last_registration_at);

        return self::message('Snart stänger anmälan', "Sista dagen att anmäla sig till {$competition->name} är {$day}.", $competition);
    }

    private static function message(string $title, string $body, ?Competition $competition = null): PushMessage
    {
        return new PushMessage(
            $title,
            Str::limit($body, 300),
            $competition?->exists ? "/competitions/{$competition->id}" : '/competitions',
        );
    }

    private static function day(?CarbonInterface $date, string $format = 'dddd D MMMM'): string
    {
        return (string) $date?->locale('sv')->isoFormat($format);
    }
}
