<?php

namespace App\Http\Controllers;

use App\Mail\CleaningReminderMail;
use App\Models\ActivityLog;
use App\Models\CleaningPeriod;
use App\Models\User;
use App\Services\CleaningPicks;
use App\Services\CleaningSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** The cleaning schedule. Every change answers with the page's new data. */
class AdminCleaningController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Cleaning', ['initialSchedule' => $this->schedule()]);
    }

    /** Lets the members pick a period in a new schedule. */
    public function openPicks(Request $request)
    {
        $startsOn = $this->validatedStart($request);
        $data = $request->validate(
            ['pick_until' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before:starts_on']],
            ['pick_until.*' => 'Sista dagen att välja måste vara tidigast i dag och före schemat börjar.'],
        );

        CleaningSchedule::openPicks($startsOn, Carbon::parse($data['pick_until']));

        return $this->schedule();
    }

    public function randomize(Request $request)
    {
        CleaningSchedule::randomize($this->validatedStart($request));

        return $this->schedule();
    }

    public function randomizeRest()
    {
        CleaningSchedule::randomizeRest();

        return $this->schedule();
    }

    public function destroyDraft()
    {
        CleaningPeriod::notActivated()->delete();

        return $this->schedule();
    }

    public function activate()
    {
        $first = CleaningPeriod::draft()->orderBy('starts_on')->first();

        if (! $first || $first->ends_on->lt(today())) {
            throw ValidationException::withMessages(['draft' => 'Utkastet saknas, eller så har dess första period redan passerat. Slumpa ett nytt schema.']);
        }

        CleaningSchedule::activateDraft();

        return $this->schedule();
    }

    /** Hides the schedule from the members again. The periods that have ended are kept. */
    public function deactivate()
    {
        CleaningPeriod::active()->notEnded()->delete();

        return $this->schedule();
    }

    public function addCleaner(CleaningPeriod $period, User $user)
    {
        // While the members pick, this picks for the member, who then keeps the period when the rest are randomized.
        if ($period->pick_until) {
            CleaningPicks::remove($user);
        }

        $period->cleaners()->syncWithoutDetaching([$user->id => ['picked' => $period->pick_until !== null]]);

        return $this->schedule();
    }

    public function removeCleaner(CleaningPeriod $period, User $user)
    {
        $period->cleaners()->detach($user->id);

        return $this->schedule();
    }

    public function updateMember(Request $request, User $user)
    {
        $data = $request->validate(['exempt_from_cleaning' => 'required|boolean']);

        $user->update($data);

        ActivityLog::create([
            'performed_by' => auth()->id(),
            'action' => 'cleaning-exemption-update',
            'user_id' => $user->id,
            'data' => $user->exempt_from_cleaning ? 'exempted' : 'cleared',
        ]);

        return $this->schedule();
    }

    /** Sends the reminder for the next period to the admin, whether the reminders are turned on or not. */
    public function testReminder()
    {
        $period = CleaningPeriod::active()->notEnded()->orderBy('starts_on')->first()
            ?? CleaningPeriod::notActivated()->orderBy('starts_on')->firstOrFail();

        Mail::to(auth()->user())->send(new CleaningReminderMail($period, auth()->user()));
    }

    private function validatedStart(Request $request): Carbon
    {
        $data = $request->validate([
            'starts_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.today()->startOfWeek()->toDateString()],
        ]);

        $startsOn = Carbon::parse($data['starts_on']);

        if (! $startsOn->isMonday()) {
            throw ValidationException::withMessages(['starts_on' => 'Schemat måste börja på en måndag.']);
        }

        // Otherwise what the members have picked would be lost.
        if (CleaningPeriod::picking()->exists()) {
            throw ValidationException::withMessages(['starts_on' => 'Medlemmarna väljer redan perioder. Avbryt det först.']);
        }

        return $startsOn;
    }

    private function schedule(): array
    {
        $periods = CleaningPeriod::with('cleaners', 'doneTasks.user')->orderBy('starts_on')->get();
        [$active, $notActivated] = $periods->partition(fn (CleaningPeriod $period) => $period->activated_at !== null);
        [$ended, $current] = $active->partition(fn (CleaningPeriod $period) => $period->ends_on->lt(today()));

        return [
            'active' => $current->map->summary()->values(),
            'draft' => $notActivated->map->summary()->values(),
            'ended' => $ended->reverse()->take(10)->map->summary()->values(),
            'pickUntil' => $notActivated->first()?->pickUntil(),
            'picksAreOpen' => $notActivated->first()?->pick_until?->gte(today()) ?? false,
            'seats' => CleaningPicks::SEATS,
            'nextStart' => CleaningSchedule::nextStart()->toDateString(),
            'members' => User::active()->orderBy('first_name')->orderBy('last_name')->get()->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->fullName(),
                'exempt' => $user->exempt_from_cleaning,
                'last_visited_on' => $user->last_visited_at ? Carbon::parse($user->last_visited_at)->toDateString() : null,
            ]),
            'remindersEnabled' => config('gkk.cleaning-reminders'),
        ];
    }
}
