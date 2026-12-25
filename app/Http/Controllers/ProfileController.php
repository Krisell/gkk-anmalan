<?php

namespace App\Http\Controllers;

use App\Services\PushNotifications;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ProfileController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user()->load('eventRegistrations.event');
        $payments = $request->user()->payments()->where('year', '>=', 2025)->with('competition')->get();

        // Find last helper activity. Postgres would sort an event without a date first.
        $lastHelperDate = $user->eventRegistrations()
            ->whereHas('event')
            ->where('presence_confirmed', true)
            ->join('events', 'event_registrations.event_id', '=', 'events.id')
            ->whereNotNull('events.date')
            ->orderBy('events.date', 'desc')
            ->value('events.date');

        return Inertia::render('Member/Profile', [
            'user' => $user,
            'payments' => $payments,
            'lastHelperDate' => $lastHelperDate,
            'agreementStatuses' => $user->agreementStatuses(),
            'pushKey' => PushNotifications::availableTo($user) ? config('webpush.vapid.public_key') : null,
        ]);
    }

    public function updateName(Request $request)
    {
        $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
        ], [
            'first_name.*' => 'Skriv ett förnamn, högst 255 tecken.',
            'last_name.*' => 'Skriv ett efternamn, högst 255 tecken.',
        ]);

        auth()->user()->update([
            'first_name' => request('first_name'),
            'last_name' => request('last_name'),
        ]);

        return back();
    }

    public function updateEmail(Request $request)
    {
        $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($request->user())],
        ], [
            'email.unique' => 'Epostadressen används redan av ett annat konto.',
            'email.*' => 'Skriv en giltig epostadress.',
        ]);

        auth()->user()->update([
            'email' => request('email'),
        ]);

        return back();
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'password' => 'required|confirmed|min:6',
        ], [
            'password.confirmed' => 'Lösenorden är inte lika.',
            'password.*' => 'Lösenordet måste vara minst 6 tecken.',
        ]);

        auth()->user()->update([
            'password' => bcrypt(request('password')),
            // Nobody stays signed in with the old password, such as on a lost phone.
            'remember_token' => Str::random(60),
        ]);

        if ($request->hasCookie(Auth::getRecallerName())) {
            Auth::login(auth()->user(), remember: true);
        }

        return back();
    }
}
