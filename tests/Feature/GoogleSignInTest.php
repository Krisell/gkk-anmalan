<?php

use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;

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

/** Goes to Google and comes back with its answer, as the callback page does. */
function signInWithGoogle(string $email, array $claims = ['email_verified' => true], string $url = '/auth/google')
{
    \parse_str(\parse_url(test()->get($url)->headers->get('Location'), PHP_URL_QUERY), $query);

    return test()->post('/auth/google', ['idToken' => googleIdToken($email, ['nonce' => $query['nonce'], ...$claims])]);
}

test('the visitor is sent to Google in the same window', function () {
    $location = $this->get('/auth/google')->assertRedirect()->headers->get('Location');
    \parse_str(\parse_url($location, PHP_URL_QUERY), $query);

    expect($location)->toStartWith('https://accounts.google.com/o/oauth2/v2/auth?')
        ->and($query['redirect_uri'])->toBe(url('/auth/google/callback'))
        ->and($query['response_type'])->toBe('id_token')
        ->and($query['nonce'])->toBe(session('google_sign_in.nonce'));
});

test('a member can sign in with Google', function () {
    $user = User::factory()->create(['email' => 'martin@example.com']);

    signInWithGoogle('Martin@example.com')->assertRedirect('/insidan');

    $this->assertAuthenticatedAs($user);
    expect($user->logins()->pluck('method')->all())->toBe(['GOOGLE']);
});

test('a member who signs in with Google stays signed in only when asked for, as the app does', function (string $url, bool $remembered) {
    $response = signInWithGoogle(User::factory()->create()->email, url: $url);

    $remembered
        ? $response->assertCookie(Auth::getRecallerName())
        : $response->assertCookieMissing(Auth::getRecallerName());
})->with([
    'in the app' => ['/auth/google?remember=1', true],
    'in a browser' => ['/auth/google', false],
]);

test('an address without an account is filled in on the register page', function (string $email) {
    $this->get(signInWithGoogle($email)->headers->get('Location'))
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

test('a member who signs in with Google gets to the page they were going to', function () {
    $this->get('/events')->assertRedirect('/login');

    signInWithGoogle(User::factory()->create()->email)->assertRedirect('/events');
});

test('an address that Google has not verified can not be used', function (array $claims) {
    signInWithGoogle(User::factory()->create()->email, $claims)->assertRedirect('/login');

    expect($this->get('/login')->inertiaProps('errors.email'))->toBe('Kunde inte logga in med dessa användaruppgifter.');
    $this->assertGuest();
})->with([
    'not verified' => [['email_verified' => false]],
    'not stated' => [[]],
]);

test('an answer from Google only works for the sign-in it belongs to', function (?string $nonce) {
    $user = User::factory()->create();

    if ($nonce) {
        $this->get('/auth/google');
    }

    $this->post('/auth/google', ['idToken' => googleIdToken($user->email, ['email_verified' => true, 'nonce' => (string) $nonce])])
        ->assertRedirect('/login');

    $this->get('/login')->assertSee('Det gick inte att logga in med Google.');
    $this->assertGuest();
})->with([
    'another sign-in' => ['from-somewhere-else'],
    'no sign-in was started' => [null],
]);

test('a visitor who cancels at Google gets back to the login page', function () {
    $this->get('/auth/google');

    $this->post('/auth/google', ['idToken' => ''])->assertRedirect('/login')->assertSessionHasNoErrors();
});
