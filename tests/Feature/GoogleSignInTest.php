<?php

use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

/**
 * An ID token as Google signs it, with Google's key endpoint faked to return the matching key.
 */
function googleIdToken(string $email, array $claims = ['email_verified' => true]): string
{
    $privateKey = config('firebase.private_key');
    $key = \openssl_pkey_get_details(\openssl_pkey_get_private($privateKey))['rsa'];

    Http::preventStrayRequests();
    Http::fake(['www.googleapis.com/oauth2/v3/certs' => Http::response(['keys' => [[
        'kid' => 'test',
        'kty' => 'RSA',
        'alg' => 'RS256',
        'n' => JWT::urlsafeB64Encode($key['n']),
        'e' => JWT::urlsafeB64Encode($key['e']),
    ]]])]);

    return JWT::encode([
        'aud' => '52915573324-bn4g8a0iuv4r9mbgmi23sd8464g0j0mv.apps.googleusercontent.com',
        'email' => $email,
        'exp' => \time() + 60,
        ...$claims,
    ], $privateKey, 'RS256', 'test');
}

test('a member can sign in with Google', function () {
    $user = User::factory()->create(['email' => 'martin@example.com']);

    $this->post('/auth/google', ['idToken' => googleIdToken('Martin@example.com')])->assertRedirect('/insidan');

    $this->assertAuthenticatedAs($user);
});

test('a member who signs in with Google stays signed in only when asked for, as the app does', function (string $remember, bool $remembered) {
    $user = User::factory()->create();

    $response = $this->post('/auth/google', ['idToken' => googleIdToken($user->email), 'remember' => $remember]);

    $remembered
        ? $response->assertCookie(Auth::getRecallerName())
        : $response->assertCookieMissing(Auth::getRecallerName());
})->with([
    'in the app' => ['1', true],
    'in a browser' => ['0', false],
]);

test('an address without an account is filled in on the register page', function (string $email) {
    $this->followingRedirects()->post('/auth/google', ['idToken' => googleIdToken($email)])
        ->assertOk()
        ->assertSee("Det finns inget konto med adressen {$email} än.")
        ->assertSee('id="register_email" value="'.e($email).'"', false);

    $this->assertGuest();
})->with([
    'plain' => ['kurt.svensson@example.com'],
    'with +' => ['kurt+gkk@example.com'],
    'with other special characters' => ["kurt&o'hara#1%41@example.com"],
]);

test('a member who signs in with Google gets to the page they were going to, and nowhere else', function () {
    $user = User::factory()->create();

    $this->get('/events')->assertRedirect('/login');
    $this->post('/auth/google', ['idToken' => googleIdToken($user->email), 'to' => 'https://example.com'])
        ->assertRedirect('/events');

    auth()->logout();
    $this->post('/auth/google', ['idToken' => googleIdToken($user->email), 'to' => 'https://example.com'])
        ->assertRedirect('/insidan');
});

test('an address that Google has not verified can not be used', function (array $claims) {
    $user = User::factory()->create();

    $this->followingRedirects()->post('/auth/google', ['idToken' => googleIdToken($user->email, $claims)])
        ->assertSee('Kunde inte logga in med dessa användaruppgifter.');

    $this->assertGuest();
})->with([
    'not verified' => [['email_verified' => false]],
    'not stated' => [[]],
]);
