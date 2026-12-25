<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Inertia\Testing\AssertableInertia;

function enableDatabaseMaintenance()
{
    config(['gkk.database-maintenance' => true]);
}

test('pages work as usual when maintenance is off', function () {
    $this->getJson('/slideshow/slides')->assertOk();
});

test('public pages that do not need the database still work', function () {
    enableDatabaseMaintenance();

    $this->get('/')->assertOk()->assertSee('Styrka kommer från gemenskap');
    $this->get('/gkk')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component('Site/About')->where('board', []));
});

test('anything that queries the database shows the maintenance page', function () {
    enableDatabaseMaintenance();

    $this->getJson('/slideshow/slides')
        ->assertStatus(503)
        ->assertHeader('Retry-After', 600)
        ->assertJson(['message' => 'Vi flyttar till en ny server. Försök igen om en stund.']);
});

test('writes, login and member pages are blocked', function () {
    enableDatabaseMaintenance();

    $this->post('/login', ['email' => 'a@example.com', 'password' => 'secret'])
        ->assertStatus(503)
        ->assertHeader('Retry-After', 600)
        ->assertInertia(fn (AssertableInertia $page) => $page->component('Maintenance'));
    $this->get('/login')->assertStatus(503);
    $this->get('/insidan')->assertStatus(503);
    $this->get('/admin/accounts')->assertStatus(503);
});

test('a client-side visit shows the maintenance page, but a form that is sent keeps its page', function () {
    enableDatabaseMaintenance();
    $headers = ['X-Inertia' => 'true', 'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(request())];

    $this->get('/insidan', $headers)
        ->assertStatus(503)
        ->assertHeader('X-Inertia', 'true')
        ->assertJsonPath('component', 'Maintenance');
    $this->post('/profile/name', [], $headers)->assertStatus(503)->assertHeaderMissing('X-Inertia');
});

test('logged-in members see the public pages as guests', function () {
    $user = User::factory()->create();
    $sessionKey = Auth::guard('web')->getName();

    enableDatabaseMaintenance();

    $this->withSession([$sessionKey => $user->id])
        ->get('/')
        ->assertOk()
        ->assertSessionHas($sessionKey, $user->id);
});
