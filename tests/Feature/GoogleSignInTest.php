<?php

use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;

/**
 * An ID token as Google signs it, with Google's key endpoint faked to return the matching key.
 */
function googleIdToken(string $email): string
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
    ], $privateKey, 'RS256', 'test');
}

test('a member can sign in with Google', function () {
    $user = User::factory()->create(['email' => 'martin@example.com']);

    $this->post('/auth/google', ['idToken' => googleIdToken('Martin@example.com')])->assertRedirect('/insidan');

    $this->assertAuthenticatedAs($user);
});

test('an address without an account is filled in on the register page', function (string $email) {
    $this->followingRedirects()->post('/auth/google', ['idToken' => googleIdToken($email)])
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Auth/Register')
            ->where('emailWithoutAccount', $email));

    $this->assertGuest();
})->with([
    'plain' => ['kurt.svensson@example.com'],
    'with +' => ['kurt+gkk@example.com'],
    'with other special characters' => ["kurt&o'hara#1%41@example.com"],
]);
