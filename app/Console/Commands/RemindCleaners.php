<?php

namespace App\Console\Commands;

use App\Mail\CleaningReminderMail;
use App\Models\CleaningPeriod;
use App\Models\User;
use App\Services\MemberEmails;
use Illuminate\Console\Command;

class RemindCleaners extends Command
{
    private const DAYS_BEFORE = 3;

    protected $signature = 'gkk:remind-cleaners';

    protected $description = 'Email the members whose turn to clean the gym starts within a few days';

    public function handle(): int
    {
        if (! config('gkk.cleaning-reminders')) {
            $this->info('The cleaning reminders are turned off.');

            return self::SUCCESS;
        }

        // Also periods that have started, so that a missed run, a failed email or a member added late is caught up on.
        $periods = CleaningPeriod::active()
            ->notEnded()
            ->whereDate('starts_on', '<=', today()->addDays(self::DAYS_BEFORE)->toDateString())
            ->with('cleaners')
            ->get();

        foreach ($periods as $period) {
            $result = MemberEmails::send(
                $period,
                $period->cleaners->whereNotIn('id', MemberEmails::sentAt($period)->keys()),
                fn (User $user) => new CleaningReminderMail($period, $user),
            );

            $this->info("Week {$period->weeks()}: {$result['message']}");
        }

        return self::SUCCESS;
    }
}
