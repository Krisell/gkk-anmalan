<?php

namespace App\Http\Controllers;

use App\Mail\AccountGrantedMail;
use App\Mail\ExitSurveyMail;
use App\Mail\NotifyAboutNewRegistrationMail;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

class AccountController extends Controller
{
    public function index()
    {
        if (request()->wantsJson()) {
            return User::with([
                'eventRegistrations' => fn ($query) => $query->select('id', 'user_id', 'event_id', 'presence_confirmed'),
                'eventRegistrations.event' => fn ($query) => $query->select('id', 'name', 'date'),
                'payments',
            ])->withExists('pushSubscriptions as has_notifications')->get();
        }

        return Inertia::render('Admin/Accounts', [
            'ungranted' => User::whereGrantedBy(0)->get(),
            'initialAccounts' => User::with([
                'eventRegistrations' => fn ($query) => $query->select('id', 'user_id', 'event_id', 'presence_confirmed'),
                'eventRegistrations.event' => fn ($query) => $query->select('id', 'name', 'date'),
                'payments',
            ])->withExists('pushSubscriptions as has_notifications')->get(),
            'user' => auth()->user(),
        ]);
    }

    /** The latest ones, with how the member signed in. */
    public function logins(User $user)
    {
        return $user->logins()->latest('id')->limit(5)->get(['id', 'method', 'created_at']);
    }

    public function promote(User $user)
    {
        $user->update(['role' => 'admin']);

        ActivityLog::create([
            'performed_by' => auth()->id(),
            'action' => 'account-promotion',
            'user_id' => $user->id,
        ]);

        return back();
    }

    public function demote(User $user)
    {
        $user->update(['role' => null]);

        ActivityLog::create([
            'performed_by' => auth()->id(),
            'action' => 'account-demotion',
            'user_id' => $user->id,
        ]);

        return back();
    }

    public function grant(User $user)
    {
        $user->update(['granted_by' => auth()->id()]);

        Mail::to($user->email)->send(new AccountGrantedMail);

        if (config('gkk.new-member-receivers')) {
            $receivers = collect(\explode(',', config('gkk.new-member-receivers')))->map(fn ($email) => \trim($email));

            foreach ($receivers as $receiver) {
                Mail::to($receiver)->send(new NotifyAboutNewRegistrationMail(
                    $user->email,
                    "$user->first_name $user->last_name",
                    $user->birth_year,
                ));
            }
        }

        return back();
    }

    public function destroyUngranted(User $user)
    {
        if ($user->granted_by == 0) {
            $user->delete();
        }

        return back();
    }

    public function inactivate(User $user, Request $request)
    {
        if ($user->role) {
            ActivityLog::create([
                'performed_by' => auth()->id(),
                'action' => 'account-demotion',
                'user_id' => $user->id,
            ]);
        }

        $user->update([
            'inactivated_at' => now(),
            // Otherwise an administrator would be one again if the account is reactivated.
            'role' => null,
        ]);

        if ($request->boolean('sendSurveyEmail')) {
            Mail::to($user->email)->send(new ExitSurveyMail($user));
        }

        return back();
    }

    public function reactivate(User $user)
    {
        $user->update([
            'inactivated_at' => null,
        ]);

        return back();
    }

    public function updateCompetitionPermission(User $user, Request $request)
    {
        $data = $request->validate([
            'explicit_registration_approval' => 'required|boolean',
        ]);

        $user->update($data);

        ActivityLog::create([
            'performed_by' => auth()->id(),
            'action' => 'explicit-registration-approval-update',
            'user_id' => $user->id,
            'data' => $data['explicit_registration_approval'] ? 'granted' : 'revoked',
        ]);

        return response()->json(['message' => 'Registration approval updated successfully']);
    }

    public function updateRenVinnareEducation(User $user, Request $request)
    {
        $data = $request->validate([
            'ren_vinnare_education_completed' => 'required|boolean',
        ]);

        $user->update([
            'ren_vinnare_education_completed_at' => $data['ren_vinnare_education_completed'] ? now() : null,
        ]);

        ActivityLog::create([
            'performed_by' => auth()->id(),
            'action' => 'ren-vinnare-education-update',
            'user_id' => $user->id,
            'data' => $data['ren_vinnare_education_completed'] ? 'completed' : 'cleared',
        ]);

        return response()->json(['message' => 'Ren Vinnare education status updated successfully']);
    }

    public function updateBackgroundCheck(User $user, Request $request)
    {
        $data = $request->validate([
            'background_check_valid_from' => 'nullable|date',
        ]);

        $user->update([
            'background_check_valid_from' => $data['background_check_valid_from'],
        ]);

        ActivityLog::create([
            'performed_by' => auth()->id(),
            'action' => 'background-check-update',
            'user_id' => $user->id,
            'data' => $data['background_check_valid_from'] ?? 'cleared',
        ]);

        return response()->json(['message' => 'Background check status updated successfully']);
    }
}
