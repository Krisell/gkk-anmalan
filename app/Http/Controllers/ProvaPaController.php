<?php

namespace App\Http\Controllers;

use App\Mail\ProvaPaRegistrationMail;
use App\Models\ProvaPaRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\ExceptionInterface as MailException;

/**
 * The page and registration form for the prova på competition. Each registration is saved and emailed to the club.
 */
class ProvaPaController extends Controller
{
    /** The last day to register, in Swedish time. */
    private const LAST_REGISTRATION_DAY = '2027-02-19';

    private const RECEIVER = 'info@gkk-styrkelyft.se';

    private const FORM_URL = '/prova-pa#anmalan';

    public function show()
    {
        return view('prova-pa', ['site' => 'prova-pa', 'registrationOpen' => $this->registrationIsOpen()]);
    }

    public function register(Request $request): RedirectResponse
    {
        // The page then says that the registration has closed.
        if (! $this->registrationIsOpen()) {
            return redirect(self::FORM_URL);
        }

        // A field hidden from people, so only bots fill it in. They are told that it went well.
        if ($request->filled('website')) {
            return redirect(self::FORM_URL)->with('registered', ['member' => false]);
        }

        $validator = ProvaPaRegistration::validator($request->all());

        if ($validator->fails()) {
            return redirect(self::FORM_URL)->withErrors($validator)->withInput();
        }

        $registration = ProvaPaRegistration::create([
            ...$validator->validated(),
            'member' => $request->boolean('member'),
        ]);

        try {
            Mail::to(self::RECEIVER)->send(new ProvaPaRegistrationMail($registration));
        } catch (MailException $exception) {
            // The registration is saved and shows on the admin page, so it went well for the visitor.
            report($exception);
        }

        return redirect(self::FORM_URL)->with('registered', ['member' => $registration->member]);
    }

    private function registrationIsOpen(): bool
    {
        return now()->lte(Carbon::parse(self::LAST_REGISTRATION_DAY, 'Europe/Stockholm')->endOfDay());
    }
}
