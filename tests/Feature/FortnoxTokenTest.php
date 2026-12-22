<?php

use App\Exceptions\FortnoxTokenException;
use App\Models\IntegrationToken;
use App\Services\Fortnox;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();

    $this->integrationToken = IntegrationToken::create([
        'type' => 'fortnox',
        'scope' => 'invoice customer article print',
        'access_token' => 'old-access-token',
        'refresh_token' => 'old-refresh-token',
        'access_token_expires_at' => now()->subMinute(),
    ]);
});

function fakeFortnoxTokenAnswer(mixed $answer): void
{
    Http::fake(['https://apps.fortnox.se/oauth-v1/token' => $answer]);
}

test('an expired access token is renewed and stored', function () {
    $this->freezeSecond();
    fakeFortnoxTokenAnswer(Http::response(['access_token' => 'new-access-token', 'refresh_token' => 'new-refresh-token', 'expires_in' => 3600]));

    expect(app(Fortnox::class)->token())->toBe('new-access-token');

    $this->integrationToken->refresh();
    expect($this->integrationToken->access_token)->toBe('new-access-token');
    expect($this->integrationToken->refresh_token)->toBe('new-refresh-token');
    expect($this->integrationToken->access_token_expires_at->equalTo(now()->addHour()))->toBeTrue();

    Http::assertSent(fn ($request) => $request->data() === ['refresh_token' => 'old-refresh-token', 'grant_type' => 'refresh_token']);
});

test('a token that cannot be renewed gives a clear error without tokens and keeps the stored ones', function (Closure $answer, string $reason) {
    config(['services.fortnox.client_secret' => 'the-client-secret']);
    fakeFortnoxTokenAnswer($answer());

    try {
        app(Fortnox::class)->token();
        $this->fail('No exception was thrown.');
    } catch (FortnoxTokenException $exception) {
        expect($exception->getMessage())->toBe("Could not renew the Fortnox access token: {$reason}.");
        expect($exception->getPrevious())->toBeNull();
    }

    $this->integrationToken->refresh();
    expect($this->integrationToken->access_token)->toBe('old-access-token');
    expect($this->integrationToken->refresh_token)->toBe('old-refresh-token');
    expect($this->integrationToken->access_token_expires_at->isPast())->toBeTrue();
})->with([
    'rejected' => [fn () => Http::response(['error' => 'invalid_grant', 'error_description' => 'Invalid refresh token old-refresh-token'], 400), 'HTTP 400, invalid_grant'],
    'not json' => [fn () => Http::response('<html>Bad gateway</html>', 502), 'HTTP 502, no error code'],
    'incomplete' => [fn () => Http::response(['access_token' => 'new-access-token', 'expires_in' => 3600]), 'HTTP 200, no error code'],
    'no answer' => [fn () => Http::failedConnection(), 'no answer from Fortnox'],
]);

test('the payment tools tell the admin that the connection to fortnox has to be renewed', function (string $tool) {
    loginAdmin();
    fakeFortnoxTokenAnswer(Http::response(['error' => 'invalid_grant'], 400));

    $this->postJson("/admin/payment-tools/{$tool}/execute")
        ->assertStatus(422)
        ->assertExactJson(['error' => 'Anslutningen till Fortnox kunde inte förnyas. Försök igen om en stund. Om det inte hjälper behöver Fortnox-integrationen kopplas från och aktiveras på nytt.']);
})->with(['sync-customers', 'create-invoices', 'email-invoices', 'verify-payments']);
