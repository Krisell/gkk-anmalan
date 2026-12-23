<?php

use App\Models\Login;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

test('sign in can be completed with the correct details', function () {
    $user = User::factory()->create();

    $this->assertNull(auth()->user());

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password', // default in factory
    ])->assertRedirect('/insidan');

    $this->assertNotNull(auth()->user());
    expect($user->logins()->pluck('method')->all())->toBe(['PASSWORD']);
});

test('sign in cannot be completed with the incorrect details', function () {
    $user = User::factory()->create();

    $this->assertNull(auth()->user());

    $this->get('/login');
    $response = $this->followingRedirects()->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertSee($user->email);
    $response->assertSee('Kunde inte logga in med dessa användaruppgifter.');

    $this->assertNull(auth()->user());
    expect($user->logins()->count())->toBe(0);
});

test('exclamation point still points to landing page', function () {
    $this->get('!')->assertRedirect('');
});

test('a member stays signed in only when asked for, as the app does', function (array $data, bool $remembered) {
    $user = User::factory()->create();

    $response = $this->post('/login', ['email' => $user->email, 'password' => 'password', ...$data])->assertRedirect('/insidan');

    $remembered
        ? $response->assertCookie(Auth::getRecallerName())
        : $response->assertCookieMissing(Auth::getRecallerName());
})->with([
    'in the app' => [['remember' => '1'], true],
    'in a browser' => [[], false],
]);

test('signing out on one device does not sign the member out of the app', function () {
    $user = User::factory()->create(['remember_token' => 'the-token-of-the-app']);

    $this->actingAs($user)->postJson('/logout')->assertNoContent();

    $this->assertGuest();
    expect($user->fresh()->remember_token)->toBe('the-token-of-the-app');
});

test('signing out in a browser leads to the landing page', function () {
    login();

    $this->post('/logout')->assertRedirect('/');

    $this->assertGuest();
});

test('admins see the latest logins of a member', function () {
    $user = User::factory()->create();
    Login::factory()->count(6)->for($user)->create();
    Login::factory()->for($user)->create(['method' => Login::GOOGLE]);
    Login::factory()->create();

    $this->actingAs($user)->getJson("/admin/accounts/{$user->id}/logins")->assertUnauthorized();
    $logins = $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->getJson("/admin/accounts/{$user->id}/logins")->assertOk()->json();

    expect($logins)->toHaveCount(5)
        ->and($logins[0])->toHaveKeys(['id', 'method', 'created_at'])
        ->and(\array_column($logins, 'method'))->toBe(['GOOGLE', ...\array_fill(0, 4, 'PASSWORD')]);
});
