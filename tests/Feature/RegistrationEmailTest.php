<?php

use App\Mail\NewsMail;
use App\Models\Competition;
use App\Models\EmailSend;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

$email = fn (array $userIds) => ['title' => 'Kom och hjälp till', 'body' => '<div>Vi behöver dig</div>', 'user_ids' => $userIds];

test('only admins can use the emails about events and competitions', function () use ($email) {
    Mail::fake();
    $event = Event::factory()->create();

    $this->get("/admin/events/{$event->id}/email")->assertRedirect();

    $member = login();
    $this->get("/admin/events/{$event->id}/email")->assertUnauthorized();
    $this->get("/admin/events/{$event->id}/email/recipients")->assertUnauthorized();
    $this->postJson("/admin/events/{$event->id}/email/send", $email([$member->id]))->assertUnauthorized();

    Mail::assertNothingSent();
});

test('the email starts with the information about the competition', function () {
    $competition = Competition::factory()->create([
        'name' => 'Serie 2 <Göteborg>',
        'date' => '2027-01-16',
        'end_date' => '2027-01-17',
        'time' => null,
        'location' => 'Friskis Majorna',
        'last_registration_at' => '2027-01-04',
        'events' => \json_encode(['ksl' => true, 'kbp' => true, 'sl' => false]),
        'description' => "Rad ett\r\n\r\nRad <b>två</b>",
    ]);

    loginAdmin();
    $item = $this->get("/admin/competitions/{$competition->id}/email")->assertOk()->inertiaProps('item');

    expect($item['title'])->toBe('Tävlingsanmälan: Serie 2 <Göteborg>')
        ->and($item['body'])->toContain('Serie 2 &lt;Göteborg&gt;')
        ->toContain('<strong>Datum:</strong> lördag 16 januari 2027 – söndag 17 januari 2027')
        ->toContain('<strong>Plats:</strong> Friskis Majorna')
        ->toContain('<strong>Grenar:</strong> KSL, KBP')
        ->toContain('<strong>Sista anmälningsdag:</strong> måndag 4 januari 2027')
        ->toContain('Rad ett<br><br>Rad &lt;b&gt;två&lt;/b&gt;')
        ->toContain('href="'.url("/competitions/{$competition->id}").'"')
        ->not->toContain('Tid:')
        ->not->toContain("\n");
});

test('an event without details still gets an email to start from', function () {
    $event = Event::factory()->create(['name' => 'Städdag']);

    loginAdmin();
    $item = $this->get("/admin/events/{$event->id}/email")->assertOk()->inertiaProps('item');

    expect($item['title'])->toBe('Funktionärsanmälan: Städdag')
        ->and($item['body'])->toContain(url("/events/{$event->id}"))
        ->not->toContain('<strong>');
});

test('the recipients are the approved members, with who has answered and who has got the email', function () {
    $event = Event::factory()->create();
    $answered = User::factory()->create();
    $declined = User::factory()->create();
    $emailed = User::factory()->create();
    User::factory()->inactivated()->create();
    User::factory()->ungranted()->create();
    EventRegistration::factory()->create(['event_id' => $event->id, 'user_id' => $answered->id, 'status' => 1]);
    EventRegistration::factory()->create(['event_id' => $event->id, 'user_id' => $declined->id, 'status' => 0]);

    // The same id for another kind of subject, which is not about this event.
    foreach ([[Event::class, $emailed], [Competition::class, $answered]] as [$type, $user]) {
        EmailSend::create(['subject_type' => $type, 'subject_id' => $event->id, 'user_id' => $user->id, 'email' => $user->email, 'sent_at' => now()]);
    }

    $admin = loginAdmin();
    $recipients = $this->get("/admin/events/{$event->id}/email/recipients")->assertOk()->collect('recipients')->keyBy('id');

    expect($recipients->keys()->all())->toEqualCanonicalizing([$answered->id, $declined->id, $emailed->id, $admin->id])
        ->and($recipients->where('answered', true)->keys()->all())->toEqualCanonicalizing([$answered->id, $declined->id])
        ->and($recipients->whereNotNull('sent_at')->keys()->all())->toBe([$emailed->id]);
});

test('the email goes to the chosen members only and is logged', function () use ($email) {
    Mail::fake();
    $event = Event::factory()->create();
    $chosen = User::factory()->create();
    $notChosen = User::factory()->create();
    $inactivated = User::factory()->inactivated()->create();

    loginAdmin();
    $this->postJson("/admin/events/{$event->id}/email/send", $email([$chosen->id, $inactivated->id]))
        ->assertOk()
        ->assertExactJson(['count' => 1, 'failed' => [], 'message' => '1 mail skickade.']);

    Mail::assertSentCount(1);
    Mail::assertSent(NewsMail::class, fn (NewsMail $mail) => $mail->hasTo($chosen->email)
        && \str_contains($mail->render(), 'Vi behöver dig')
        && $mail->hasSubject('Kom och hjälp till'));
    expect(EmailSend::sole()->only('subject_type', 'subject_id', 'user_id'))
        ->toBe(['subject_type' => Event::class, 'subject_id' => $event->id, 'user_id' => $chosen->id]);
});

test('the email needs at least one recipient', function () use ($email) {
    Mail::fake();
    $event = Event::factory()->create();

    loginAdmin();
    $this->postJson("/admin/events/{$event->id}/email/send", $email([]))->assertJsonValidationErrors('user_ids');

    Mail::assertNothingSent();
});
