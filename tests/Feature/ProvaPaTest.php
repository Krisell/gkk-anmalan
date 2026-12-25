<?php

use App\Mail\ProvaPaConfirmationMail;
use App\Mail\ProvaPaRegistrationMail;
use App\Models\ProvaPaRegistration;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;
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

it('shows the registration form', function () {
    $this->travelTo('2027-01-10');

    $this->get('/prova-pa')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component('Site/ProvaPa')
        ->where('registrationOpen', true)
        ->where('registered', null)
        ->where('latestBirthDate', '2027-01-09'));
});

it('emails the registration to the club', function () {
    Mail::fake();

    $this->followingRedirects()
        ->post('/prova-pa', provaPaRegistration())
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->where('registered', ['member' => false, 'confirmed' => true]));

    expect(ProvaPaRegistration::sole()->deadlift)->toBeNull();
    Mail::assertSentCount(2);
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
        ->assertInertia(fn (AssertableInertia $page) => $page->where('registered', ['member' => true, 'confirmed' => true]));

    Mail::assertSent(ProvaPaRegistrationMail::class, function (ProvaPaRegistrationMail $mail) {
        $mail->assertSeeInText('Gren: Enbart bänkpress');
        $mail->assertSeeInText('Medlem i GKK: Ja');
        $mail->assertDontSeeInText('Knäböj');

        return true;
    });
});

it('confirms the registration with how to pay', function () {
    Mail::fake();

    $this->followingRedirects()
        ->post('/prova-pa', provaPaRegistration())
        ->assertInertia(fn (AssertableInertia $page) => $page->where('registered', ['member' => false, 'confirmed' => true]));

    Mail::assertSent(ProvaPaConfirmationMail::class, function (ProvaPaConfirmationMail $mail) {
        $mail->assertTo('anna@example.com');
        $mail->assertHasReplyTo('info@gkk-styrkelyft.se');
        $mail->assertSeeInHtml('123-581 34 56');
        $mail->assertSeeInHtml('846-0891');
        $mail->assertSeeInHtml('300 kr');
        // The address is not verified, so nothing the visitor wrote is sent to it.
        $mail->assertDontSeeInHtml('Anna');

        return true;
    });
});

it('does not ask members to pay', function () {
    Mail::fake();

    $this->post('/prova-pa', provaPaRegistration(['member' => '1']));

    Mail::assertSent(ProvaPaConfirmationMail::class, function (ProvaPaConfirmationMail $mail) {
        $mail->assertSeeInHtml('behöver du inte betala');
        $mail->assertDontSeeInHtml('123-581 34 56');

        return true;
    });
});

it('limits the confirmations to one address, but still registers', function () {
    Mail::fake();

    foreach (\range(1, 6) as $i) {
        $this->post('/prova-pa', provaPaRegistration(['name' => "Person {$i}"]));
    }

    expect(ProvaPaRegistration::count())->toBe(6);
    Mail::assertSent(ProvaPaRegistrationMail::class, 6);
    Mail::assertSent(ProvaPaConfirmationMail::class, 5);
});

it('explains what is missing', function () {
    Mail::fake();

    $this->followingRedirects()
        ->post('/prova-pa', provaPaRegistration(['email' => 'anna', 'squat' => '900']))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('errors', [
            'email' => 'Skriv en giltig e-postadress.',
            'squat' => 'Ange vikten i kilo, högst 500.',
        ]));

    Mail::assertNothingSent();
});

it('does not send what bots fill in', function () {
    Mail::fake();

    $this->post('/prova-pa', provaPaRegistration(['website' => 'https://spam.example']))->assertRedirect('/prova-pa');

    expect(ProvaPaRegistration::count())->toBe(0);
    Mail::assertNothingSent();
});

it('keeps the registration when the email could not be sent', function () {
    Mail::shouldReceive('to->send')->andThrow(new TransportException('Down'));

    $this->followingRedirects()
        ->post('/prova-pa', provaPaRegistration())
        ->assertInertia(fn (AssertableInertia $page) => $page->where('registered', ['member' => false, 'confirmed' => false]));

    expect(ProvaPaRegistration::sole()->email)->toBe('anna@example.com');
});

it('is open through the last day in Swedish time', function () {
    Mail::fake();

    $this->travelTo('2027-02-19 22:30:00');
    $this->get('/prova-pa')->assertInertia(fn (AssertableInertia $page) => $page->where('registrationOpen', true));

    $this->travelTo('2027-02-19 23:30:00');
    $this->get('/prova-pa')->assertInertia(fn (AssertableInertia $page) => $page->where('registrationOpen', false));
    $this->post('/prova-pa', provaPaRegistration())->assertRedirect('/prova-pa');

    expect(ProvaPaRegistration::count())->toBe(0);
    Mail::assertNothingSent();
});

describe('the admin page', function () {
    it('lists the registrations', function () {
        loginAdmin();
        ProvaPaRegistration::create(provaPaRegistration(['deadlift' => null]));

        $this->get('/admin/prova-pa')->assertInertia(fn (AssertableInertia $page) => $page->where('registrations.0.name', "Anna O'Brien"));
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
