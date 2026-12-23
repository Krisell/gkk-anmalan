<?php

namespace App\Http\Controllers;

use App\Mail\CleaningReminderMail;
use App\Models\ActivityLog;
use App\Models\CleaningPeriod;
use App\Models\User;
use App\Services\CleaningSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/** The cleaning schedule. Every change answers with the page's new data. */
class AdminCleaningController extends Controller
{
    public function index()
    {
        return view('admin.cleaning', ['schedule' => $this->schedule()]);
    }

    public function randomize(Request $request)
    {
        $data = $request->validate([
            'starts_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.today()->startOfWeek()->toDateString()],
            'group_size' => 'required|integer|between:2,8',
        ]);

        $startsOn = Carbon::parse($data['starts_on']);

        if (! $startsOn->isMonday()) {
            throw ValidationException::withMessages(['starts_on' => 'Schemat måste börja på en måndag.']);
        }

        CleaningSchedule::randomize($startsOn, $data['group_size']);

        return $this->schedule();
    }

    public function destroyDraft()
    {
        CleaningPeriod::draft()->delete();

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
        $period->cleaners()->syncWithoutDetaching([$user->id]);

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
            ?? CleaningPeriod::draft()->orderBy('starts_on')->firstOrFail();

        Mail::to(auth()->user())->send(new CleaningReminderMail($period, auth()->user()));
    }

    private function schedule(): array
    {
        $periods = CleaningPeriod::with('cleaners')->notEnded()->orderBy('starts_on')->get();

        return [
            'active' => $periods->whereNotNull('activated_at')->map->summary()->values(),
            'draft' => $periods->whereNull('activated_at')->map->summary()->values(),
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
