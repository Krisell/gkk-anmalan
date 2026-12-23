<?php

namespace App\Console\Commands;

use App\Models\Competition;
use App\Models\SentPushMessage;
use App\Models\User;
use App\Notifications\PushMessage;
use App\Services\PushNotifications;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

class NotifyMembersOfCompetitions extends Command
{
    private const DAYS_BEFORE_DEADLINE = 3;

    protected $signature = 'gkk:notify-members-of-competitions';

    protected $description = 'Send push notifications about new competitions, and about those whose registration closes soon';

    public function handle(): int
    {
        // The app only asks for those from the last day.
        SentPushMessage::where('created_at', '<', now()->subWeek())->delete();

        $open = Competition::visible()
            ->where(fn ($query) => $query
                ->whereNull('date')
                ->orWhereDate('date', '>=', today()))
            ->where(fn ($query) => $query
                ->whereNull('last_registration_at')
                ->orWhereDate('last_registration_at', '>=', today()))
            ->orderBy('date')
            ->get();

        $new = $open->whereNull('announced_at');
        $closing = $open->filter(fn (Competition $competition) => $competition->last_registration_at
            && $competition->last_registration_at->lte(today()->addDays(self::DAYS_BEFORE_DEADLINE))
            && ! $competition->reminded_of_deadline?->isSameDay($competition->last_registration_at));

        // Also when nobody gets the notifications, so that old news is not sent once somebody does. Before sending, so
        // that nobody gets the same notification every morning if something fails.
        $new->each(fn (Competition $competition) => $competition->update(['announced_at' => now()]));
        $closing->each(fn (Competition $competition) => $competition->update([
            'reminded_of_deadline' => $competition->last_registration_at,
        ]));

        // Those that are new today say when the registration closes.
        $closing = $closing->diff($new);

        $members = $new->isEmpty() && $closing->isEmpty()
            ? collect()
            : PushNotifications::members()->has('pushSubscriptions')->with('pushSubscriptions', 'competitionRegistrations')->get();

        foreach ($members as $member) {
            $this->notifyMember($member, $new, $closing);
        }

        $this->info("New: {$new->count()}, closing soon: {$closing->count()}, members with notifications: {$members->count()}");

        return self::SUCCESS;
    }

    /**
     * @param  Collection<int, Competition>  $new
     * @param  Collection<int, Competition>  $closing
     */
    private function notifyMember(User $member, Collection $new, Collection $closing): void
    {
        // Also those who have said that they will not take part.
        $answered = $member->competitionRegistrations->pluck('competition_id');

        $new = $new->whereNotIn('id', $answered);

        if ($new->isNotEmpty()) {
            $this->send($member, PushNotifications::newCompetitions($new));
        }

        $closing = $closing->whereNotIn('id', $answered);

        if ($closing->isNotEmpty()) {
            $this->send($member, PushNotifications::deadlines($closing));
        }
    }

    private function send(User $member, PushMessage $message): void
    {
        PushNotifications::remember($member, $message);
        $member->notify($message);
    }
}
