<?php

use App\Models\ActivityLog;
use App\Models\EmailReplyText;
use App\Support\SentryEvents;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Sentry\Event;

beforeEach(function () {
    Http::preventStrayRequests();
    \openssl_pkey_export(\openssl_pkey_new(['private_key_bits' => 2048]), $privateKey);
    config(['services.email_replies.google_key' => \base64_encode(\json_encode([
        'project_id' => 'gkk-test',
        'client_email' => 'email-replies@gkk-test.iam.gserviceaccount.com',
        'private_key' => $privateKey,
    ]))]);
});

/** Fakes what Claude answers. */
function claudeAnswers(array $answer = ['reply' => 'Hej!', 'notes' => []], string $stopReason = 'end_turn', int $status = 200): void
{
    Http::fake([
        'oauth2.googleapis.com/token' => ['access_token' => 'google-token'],
        'aiplatform.eu.rep.googleapis.com/*' => Http::response([
            'id' => 'msg_1',
            'type' => 'message',
            'role' => 'assistant',
            'model' => 'claude-sonnet-5-6',
            'content' => [
                ['type' => 'thinking', 'thinking' => '', 'signature' => 'abc'],
                ['type' => 'text', 'text' => \json_encode($answer)],
            ],
            'stop_reason' => $stopReason,
            'stop_sequence' => null,
            'usage' => ['input_tokens' => 10, 'output_tokens' => 10],
        ], $status),
    ]);
}

function sentToClaude(): Request
{
    return Http::recorded(fn (Request $request) => Str::contains($request->url(), 'aiplatform'))->sole()[0];
}

test('an admin gets a draft from Claude in the EU, based on the website and the texts', function () {
    claudeAnswers(['reply' => 'Hej Kim!', 'notes' => ['Kolla vem som kan möta upp.']]);
    EmailReplyText::create(['title' => 'Fakta', 'body' => 'Medlemmar är på plats efter kl 16.']);
    $admin = loginSuperadmin();

    $this->postJson('/admin/email-replies/draft', ['message' => 'Hej, kan jag provträna? /Kim'])->assertOk()
        ->assertExactJson(['reply' => 'Hej Kim!', 'notes' => ['Kolla vem som kan möta upp.']]);

    $request = sentToClaude();
    expect($request->url())->toBe('https://aiplatform.eu.rep.googleapis.com/v1/projects/gkk-test/locations/eu/publishers/anthropic/models/claude-sonnet-5-6:rawPredict')
        ->and($request->header('Authorization'))->toBe(['Bearer google-token'])
        ->and($request['messages'][0]['content'])
        ->toContain('Hej, kan jag provträna? /Kim', "The sender's first name is {$admin->first_name}.")
        ->not->toContain('<draft>')
        ->and($request['system'][0]['text'])
        // The fees, and the last day for signing up for prova på.
        ->toContain('Medlemmar är på plats efter kl 16.', '1500', '700', '300 kr', 'senast fredag 19 februari 2027')
        ->not->toContain('class="');
});

test('an admin changes a draft', function () {
    claudeAnswers();
    loginSuperadmin();

    $this->postJson('/admin/email-replies/draft', ['message' => 'Hej', 'draft' => 'Hej Kim!', 'change' => 'Kortare'])->assertOk();

    expect(sentToClaude()['messages'][0]['content'])->toContain("<draft>\nHej Kim!\n</draft>", "<requested_change>\nKortare\n</requested_change>");

    $this->postJson('/admin/email-replies/draft', ['message' => 'Hej', 'change' => 'Kortare'])->assertJsonValidationErrorFor('draft');
});

test('personal data that Claude does not need is removed', function (string $text, string $expected) {
    claudeAnswers();
    loginSuperadmin();

    $this->postJson('/admin/email-replies/draft', ['message' => "Hej! {$text}, mvh Kim"])->assertOk();

    expect(sentToClaude()['messages'][0]['content'])->toContain("Hej! {$expected}, mvh Kim");
})->with([
    ['19900203-1234', '[personnummer]'],
    ['199002031234', '[personnummer]'],
    ['900203-1234', '[personnummer]'],
    ['900203 - 1234', '[personnummer]'],
    ['900203 1234', '[personnummer]'],
    ['9002031234', '[personnummer]'],
    ['1990-02-03-1234', '[personnummer]'],
    ['070-123 45 67', '[telefonnummer]'],
    ['0701234567', '[telefonnummer]'],
    ['+46 70 123 45 67', '[telefonnummer]'],
    ['+46 (0)70-123 45 67', '[telefonnummer]'],
    ['0046701234567', '[telefonnummer]'],
    ['031-12 34 56', '[telefonnummer]'],
    ['kim.andersson+gkk@example.co.uk', '[e-postadress]'],
    ['<kim@example.com>', '<[e-postadress]>'],
    // Not personal data
    ['info@gkk-styrkelyft.se', 'info@gkk-styrkelyft.se'],
    ['2027-02-28 10:00', '2027-02-28 10:00'],
    ['27-28 februari 2027', '27-28 februari 2027'],
    ['120 kg, 100 kg och 180 kg', '120 kg, 100 kg och 180 kg'],
    ['bankgiro 846-0891', 'bankgiro 846-0891'],
    ['org.nr 857200-1234', 'org.nr 857200-1234'],
]);

test('it says so when there is no answer', function (Closure $fake) {
    $fake();
    loginSuperadmin();

    $this->postJson('/admin/email-replies/draft', ['message' => 'Hej'])->assertStatus(503);
})->with([
    'too long' => [fn () => claudeAnswers(stopReason: 'max_tokens')],
    'refused' => [fn () => claudeAnswers(stopReason: 'refusal')],
    'overloaded' => [fn () => claudeAnswers(status: 529)],
    'no access to Google' => [fn () => Http::fake(['oauth2.googleapis.com/token' => Http::response(status: 400)])],
]);

test('it is off without a key', function () {
    config(['services.email_replies.google_key' => null]);
    loginSuperadmin();

    $this->get('/admin/email-replies')->assertInertia(fn (AssertableInertia $page) => $page->where('configured', false));
    $this->postJson('/admin/email-replies/draft', ['message' => 'Hej'])->assertStatus(503);
    Http::assertNothingSent();
});

test('admins edit the texts', function () {
    loginSuperadmin();

    $this->postJson('/admin/email-replies/texts', ['title' => 'Fakta', 'body' => 'Gammalt'])->assertOk()->assertJsonPath('0.title', 'Fakta');
    $text = EmailReplyText::sole();
    $this->putJson("/admin/email-replies/texts/{$text->id}", ['title' => 'Fakta', 'body' => 'Nytt'])->assertOk()->assertJsonPath('0.body', 'Nytt');
    $this->get('/admin/email-replies')->assertInertia(fn (AssertableInertia $page) => $page
        ->component('Admin/EmailReplies')
        ->where('configured', true)
        ->where('initialTexts.0.body', 'Nytt'));
    $this->deleteJson("/admin/email-replies/texts/{$text->id}")->assertOk()->assertExactJson([]);

    expect(ActivityLog::pluck('data', 'action')->all())->toBe([
        'email-reply-text-created' => 'Fakta',
        'email-reply-text-updated' => 'Fakta',
        'email-reply-text-deleted' => 'Fakta',
    ]);
});

test('only superadmins have access', function (Closure $login) {
    $text = EmailReplyText::create(['title' => 'Fakta', 'body' => 'Hemligt']);
    $login();

    $this->getJson('/admin/email-replies')->assertUnauthorized();
    $this->postJson('/admin/email-replies/draft', ['message' => 'Hej'])->assertUnauthorized();
    $this->postJson('/admin/email-replies/texts', ['title' => 'A', 'body' => 'B'])->assertUnauthorized();
    $this->putJson("/admin/email-replies/texts/{$text->id}", ['title' => 'A', 'body' => 'B'])->assertUnauthorized();
    $this->deleteJson("/admin/email-replies/texts/{$text->id}")->assertUnauthorized();
    expect($text->fresh()->body)->toBe('Hemligt');
})->with([
    'member' => [fn () => login()],
    'admin' => [fn () => loginAdmin()],
]);

test('Sentry does not get the emails', function () {
    $event = Event::createEvent();
    $event->setRequest(['url' => 'https://goteborgkk.se/admin/email-replies/draft', 'method' => 'POST', 'data' => ['email' => 'Hej']]);
    expect(SentryEvents::withoutEmails($event)->getRequest())->not->toHaveKey('data')->toHaveKey('method', 'POST');

    $event->setRequest(['url' => 'https://goteborgkk.se/admin/events', 'data' => ['name' => 'Städdag']]);
    expect(SentryEvents::withoutEmails($event)->getRequest())->toHaveKey('data')
        ->and(config('sentry.before_send'))->toBe([SentryEvents::class, 'withoutEmails']);
});
