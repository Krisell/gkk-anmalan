<?php

use App\Models\Login;
use App\Models\User;
use Illuminate\Auth\Events\Login as SignedIn;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia;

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

    $response->assertInertia(fn (AssertableInertia $page) => $page
        ->component('Auth/Login')
        ->where('errors.email', 'Kunde inte logga in med dessa användaruppgifter.'));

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

test('someone who is already signed in stays signed in in the app', function () {
    $user = User::factory()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    Event::fake([SignedIn::class]);

    $response = $this->postJson('/app/stay-signed-in')->assertNoContent();

    $cookie = $response->getCookie(Auth::getRecallerName());
    expect($cookie->getExpiresTime())->toBeGreaterThan(now()->addDays(399)->timestamp);
    // A new login would replace the session, and other requests from the same page would fail.
    Event::assertNotDispatched(SignedIn::class);
    expect($user->logins()->count())->toBe(1);

    // Later, when the session has ended.
    session()->flush();
    Auth::forgetGuards();
    $this->withCookie($cookie->getName(), $cookie->getValue())->get('/profile')->assertOk();
    expect(auth()->id())->toBe($user->id);
});

test('starting the app does not sign the member out on other devices', function () {
    $user = User::factory()->create(['remember_token' => 'the-token-of-another-phone']);

    $this->actingAs($user)->postJson('/app/stay-signed-in')->assertNoContent();

    expect($user->fresh()->remember_token)->toBe('the-token-of-another-phone');
});

test('an admin does not stay signed in as the member they impersonate', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post('/admin/impersonate/'.User::factory()->create()->id)->assertRedirect('/insidan');

    $this->postJson('/app/stay-signed-in')->assertForbidden()->assertCookieMissing(Auth::getRecallerName());
});

test('a visitor can not stay signed in', function () {
    $this->postJson('/app/stay-signed-in')->assertUnauthorized();
});

test('signing in from the install page leads back to it', function () {
    $user = User::factory()->create(['first_name' => 'Anna']);
    expect($this->get('/app')->assertOk()->inertiaProps('firstName'))->toBeNull();

    $this->get('/app/login')->assertRedirect('/login');
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/app/login');
    $this->get('/app/login')->assertRedirect('/app');

    expect($this->get('/app')->inertiaProps('firstName'))->toBe('Anna');
});

test('signing out on one device does not sign the member out of the app', function () {
    $user = User::factory()->create(['remember_token' => 'the-token-of-the-app']);

    $this->actingAs($user)->post('/logout')->assertRedirect('/insidan');

    $this->assertGuest();
    expect($user->fresh()->remember_token)->toBe('the-token-of-the-app');
});

test('signing out leads to Insidan, where the member can sign in again', function () {
    login();

    $this->post('/logout')->assertRedirect('/insidan');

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
