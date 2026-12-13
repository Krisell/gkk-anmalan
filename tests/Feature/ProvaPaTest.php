<?php

use App\Mail\ProvaPaRegistrationMail;
use App\Models\ProvaPaRegistration;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;

beforeEach(function () {
    $this->travelTo('2027-01-15 12:00:00');
});

function provaPaRegistration(array $overrides = []): array
{
    return [
        'name' => "Anna O'Brien",
        'email' => 'Anna@Example.com',
        'birth_date' => '1995-04-12',
        'event' => 'styrkelyft',
        'squat' => '80',
        'bench' => '52.5',
        'deadlift' => '',
        ...$overrides,
    ];
}

it('links to the prova på competition from the landing page', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('28 februari 2027')
        ->assertSee('href="/prova-pa"', false);
});

it('shows the date, deadline and registration form', function () {
    $this->get('/prova-pa')
        ->assertOk()
        ->assertSee('Söndag 28 februari 2027')
        ->assertSee('senast fredag 19 februari 2027')
        ->assertSee('Skicka anmälan');
});

it('emails the registration to the club', function () {
    Mail::fake();

    $this->followingRedirects()
        ->post('/prova-pa', provaPaRegistration())
        ->assertOk()
        ->assertSee('Tack för din anmälan!')
        ->assertSee('Betala avgiften på 300 kr nu')
        ->assertDontSee('Skicka anmälan');

    expect(ProvaPaRegistration::sole()->deadlift)->toBeNull();
    Mail::assertSentCount(1);
    Mail::assertSent(ProvaPaRegistrationMail::class, function (ProvaPaRegistrationMail $mail) {
        $mail->assertTo('info@gkk-styrkelyft.se');
        $mail->assertHasReplyTo('anna@example.com');
        $mail->assertHasSubject("Anmälan till prova på-tävlingen: Anna O'Brien");
        $mail->assertSeeInText("Namn: Anna O'Brien");
        $mail->assertSeeInText('Födelsedatum: 1995-04-12');
        $mail->assertSeeInText('Gren: Styrkelyft');
        $mail->assertSeeInText('Medlem i GKK: Nej (300 kr)');
        $mail->assertSeeInText('Knäböj: 80 kg');
        $mail->assertSeeInText('Bänkpress: 52.5 kg');
        $mail->assertSeeInText('Marklyft: Ej angiven');

        return true;
    });
});

it('leaves out the other lifts for bench press only, and the fee for members', function () {
    Mail::fake();

    $this->followingRedirects()
        ->post('/prova-pa', provaPaRegistration(['event' => 'bankpress', 'member' => '1']))
        ->assertSee('Som medlem i GKK behöver du inte betala');

    Mail::assertSent(ProvaPaRegistrationMail::class, function (ProvaPaRegistrationMail $mail) {
        $mail->assertSeeInText('Gren: Enbart bänkpress');
        $mail->assertSeeInText('Medlem i GKK: Ja');
        $mail->assertDontSeeInText('Knäböj');

        return true;
    });
});

it('explains what is missing and keeps what was filled in', function () {
    Mail::fake();

    $this->followingRedirects()
        ->post('/prova-pa', provaPaRegistration(['email' => 'anna', 'squat' => '900']))
        ->assertSee('Skriv en giltig e-postadress.')
        ->assertSee('Ange vikten i kilo, högst 500.')
        ->assertSee('1995-04-12');

    Mail::assertNothingSent();
});

it('does not send what bots fill in', function () {
    Mail::fake();

    $this->post('/prova-pa', provaPaRegistration(['website' => 'https://spam.example']))->assertRedirect('/prova-pa#anmalan');

    expect(ProvaPaRegistration::count())->toBe(0);
    Mail::assertNothingSent();
});

it('keeps the registration when the email could not be sent', function () {
    Mail::shouldReceive('to->send')->andThrow(new TransportException('Down'));

    $this->followingRedirects()
        ->post('/prova-pa', provaPaRegistration())
        ->assertSee('Tack för din anmälan!');

    expect(ProvaPaRegistration::sole()->email)->toBe('anna@example.com');
});

it('is open through the last day in Swedish time', function () {
    Mail::fake();

    $this->travelTo('2027-02-19 22:30:00');
    $this->get('/prova-pa')->assertSee('Skicka anmälan');

    $this->travelTo('2027-02-19 23:30:00');
    $this->get('/prova-pa')->assertSee('Anmälan har stängt')->assertDontSee('Skicka anmälan');
    $this->post('/prova-pa', provaPaRegistration())->assertRedirect('/prova-pa#anmalan');

    expect(ProvaPaRegistration::count())->toBe(0);
    Mail::assertNothingSent();
});

describe('the admin page', function () {
    it('lists the registrations', function () {
        loginAdmin();
        ProvaPaRegistration::create(provaPaRegistration(['deadlift' => null]));

        $this->get('/admin/prova-pa')->assertOk()->assertSee('Anna O\u0027Brien', false);
    });

    it('adds a registration without sending an email', function () {
        Mail::fake();
        loginAdmin();

        $this->postJson('/admin/prova-pa', provaPaRegistration())->assertCreated();

        expect(ProvaPaRegistration::sole())->bench->toBe(52.5)->member->toBeFalse();
        Mail::assertNothingSent();
    });

    it('edits a registration, and drops the lifts that bench press only leaves out', function () {
        loginAdmin();
        $registration = ProvaPaRegistration::create(provaPaRegistration(['deadlift' => 100]));

        $this->putJson("/admin/prova-pa/{$registration->id}", provaPaRegistration(['name' => 'Anna Ny', 'event' => 'bankpress', 'deadlift' => 100, 'member' => true]))
            ->assertOk()
            ->assertJson(['name' => 'Anna Ny', 'birth_date' => '1995-04-12']);

        expect($registration->fresh())
            ->name->toBe('Anna Ny')
            ->squat->toBeNull()
            ->bench->toBe(52.5)
            ->deadlift->toBeNull()
            ->member->toBeTrue();

        $this->putJson("/admin/prova-pa/{$registration->id}", provaPaRegistration(['name' => '']))->assertJsonValidationErrors('name');
    });

    it('removes a registration', function () {
        loginAdmin();
        $registration = ProvaPaRegistration::create(provaPaRegistration(['deadlift' => null]));

        $this->deleteJson("/admin/prova-pa/{$registration->id}")->assertOk();

        expect(ProvaPaRegistration::count())->toBe(0);
    });

    it('is only for admins', function () {
        $registration = ProvaPaRegistration::create(provaPaRegistration(['deadlift' => null]));

        $this->get('/admin/prova-pa')->assertRedirect('/login');

        login();
        $this->get('/admin/prova-pa')->assertStatus(401);
        $this->putJson("/admin/prova-pa/{$registration->id}", provaPaRegistration())->assertStatus(401);
        $this->deleteJson("/admin/prova-pa/{$registration->id}")->assertStatus(401);

        expect(ProvaPaRegistration::count())->toBe(1);
    });
});
