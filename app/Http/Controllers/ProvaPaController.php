<?php

namespace App\Http\Controllers;

use App\Mail\ProvaPaConfirmationMail;
use App\Mail\ProvaPaRegistrationMail;
use App\Models\ProvaPaRegistration;
use App\Support\PageHead;
use App\Support\StructuredData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Inertia;
use Symfony\Component\Mailer\Exception\ExceptionInterface as MailException;

/**
 * The page and registration form for the prova på competition. Each registration is saved and emailed to the club, and
 * confirmed to the person who registered.
 */
class ProvaPaController extends Controller
{
    /** The last day to register, in Swedish time. */
    private const LAST_REGISTRATION_DAY = '2027-02-19';

    private const RECEIVER = 'info@gkk-styrkelyft.se';

    private const FORM_URL = '/prova-pa';

    public function show()
    {
        return Inertia::render('Site/ProvaPa', [
            'registrationOpen' => $this->registrationIsOpen(),
            'registered' => session('registered'),
            'latestBirthDate' => now()->subDay()->toDateString(),
            'head' => PageHead::make(
                'Prova på-tävling',
                'Testa att tävla i styrkelyft eller bänkpress söndag 28 februari 2027 på Friskis & Svettis Majorna i Göteborg. Du behöver varken licens eller tävlingsvana.',
                extra: [StructuredData::provaPa($this->registrationCloses()->toIso8601String())],
            ),
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        // The page then says that the registration has closed.
        if (! $this->registrationIsOpen()) {
            return redirect(self::FORM_URL);
        }

        // A field hidden from people, so only bots fill it in. They are told that it went well.
        if ($request->filled('website')) {
            return redirect(self::FORM_URL)->with('registered', ['member' => false, 'confirmed' => false]);
        }

        $validator = ProvaPaRegistration::validator($request->all());

        if ($validator->fails()) {
            return redirect(self::FORM_URL)->withErrors($validator);
        }

        $registration = ProvaPaRegistration::create([
            ...$validator->validated(),
            'member' => $request->boolean('member'),
        ]);

        $this->send(self::RECEIVER, new ProvaPaRegistrationMail($registration));

        // One address can register several people, but the form should not be a way to fill someone's inbox.
        $confirmed = RateLimiter::attempt(
            'prova-pa-confirmation:'.$registration->email,
            5,
            fn () => $this->send($registration->email, new ProvaPaConfirmationMail($registration)),
            60 * 60 * 24,
        );

        return redirect(self::FORM_URL)->with('registered', [
            'member' => $registration->member,
            'confirmed' => $confirmed,
        ]);
    }

    /** The registration is saved and shows on the admin page, so a failed email does not stop it. */
    private function send(string $to, Mailable $mail): bool
    {
        try {
            Mail::to($to)->send($mail);

            return true;
        } catch (MailException $exception) {
            report($exception);

            return false;
        }
    }

    private function registrationIsOpen(): bool
    {
        return now()->lte($this->registrationCloses());
    }

    private function registrationCloses(): Carbon
    {
        return Carbon::parse(self::LAST_REGISTRATION_DAY, 'Europe/Stockholm')->endOfDay();
    }
}
