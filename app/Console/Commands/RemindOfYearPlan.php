<?php

namespace App\Console\Commands;

use App\Models\YearPlanItem;
use App\Services\PushNotifications;
use Illuminate\Console\Command;

/**
 * Notifies the admins of the important deadlines in the plan for the year (årshjulet) that are not done: the chosen
 * number of days before it starts, and again the day before the last day.
 */
class RemindOfYearPlan extends Command
{
    protected $signature = 'gkk:remind-of-year-plan';

    protected $description = 'Notify the admins of important deadlines in the plan for the year';

    public function handle(): int
    {
        // The years next to this one too, for what is around New Year.
        $years = [today()->year - 1, today()->year, today()->year + 1];

        $due = YearPlanItem::whereNotNull('remind_days_before')->with('dates', 'statuses')->get()
            ->toBase()
            ->flatMap(fn (YearPlanItem $item) => collect($years)
                ->filter(fn (int $year) => $item->needsReminder($year))
                ->map(fn (int $year): array => [$item, $year]))
            ->sortBy(fn (array $pair) => $pair[0]->datesIn($pair[1])['ends_on'])
            ->values();

        if ($due->isEmpty()) {
            $this->info('Nothing to remind of.');

            return self::SUCCESS;
        }

        // Before sending, so that nobody gets the same notification every morning if something fails.
        $due->each(fn (array $pair) => $pair[0]->statuses()->updateOrCreate(['year' => $pair[1]], ['reminded_at' => now()]));

        $admins = PushNotifications::members()->whereIn('role', ['admin', 'superadmin'])->with('pushSubscriptions')->get();
        PushNotifications::sendToSeveral($admins, PushNotifications::yearPlanDeadlines($due));

        $this->info("Deadlines: {$due->count()}, admins: {$admins->count()}");

        return self::SUCCESS;
    }
}
