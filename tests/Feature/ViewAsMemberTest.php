<?php

use App\Http\Middleware\ViewAsMemberMiddleware;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

/** The user is read from the database again, as in a new request. */
function viewAsMember(User $user): void
{
    login($user);
    test()->post('/admin/view-as-member')->assertRedirect();
    auth()->forgetGuards();
}

test('An admin who views the site as a member has no role on the pages', function (string $role) {
    $admin = User::factory()->withExplicitApproval()->create(['role' => $role]);

    expect($this->actingAs($admin)->get('/insidan')->inertiaProps('user.role'))->toBe($role);

    viewAsMember($admin);

    $this->get('/insidan')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('user.id', $admin->id)
            ->where('user.role', null)
            ->where('auth.user.role', null)
            ->where('viewingAsMember', true)
            ->where('adminTasks', [])
            ->missing('unanswered.ungranted'));
})->with(['admin', 'superadmin']);

test('An admin who views the site as a member can not use the admin pages', function () {
    $superadmin = User::factory()->superadmin()->create();
    $member = User::factory()->create();

    viewAsMember($superadmin);

    // Also when the id doesn't exist, since members never get to know that.
    foreach (['/admin/accounts', '/admin/events/12345', '/fn'] as $url) {
        $this->get($url)->assertUnauthorized()->assertSee('Du har inte åtkomst');
        auth()->forgetGuards();
    }

    $this->post("/admin/impersonate/{$member->id}")->assertUnauthorized();
    auth()->forgetGuards();
    $this->post("/admin/accounts/promote/{$member->id}")->assertUnauthorized();

    expect($member->fresh()->role)->toBeNull();
});

test('An admin can go back from viewing the site as a member', function () {
    $admin = User::factory()->admin()->create();

    viewAsMember($admin);

    $this->get('/admin/accounts')->assertUnauthorized();
    auth()->forgetGuards();

    $this->delete('/view-as-member')->assertRedirect();
    auth()->forgetGuards();

    $this->get('/admin/accounts')->assertOk();
});

test('The account keeps its role when it is saved while viewing the site as a member', function () {
    $admin = User::factory()->admin()->withExplicitApproval()->create(['last_visited_at' => now()->subDay()]);

    viewAsMember($admin);
    $this->travel(1)->hours();

    // The visit is saved on the user.
    $this->get('/insidan')->assertOk();
    auth()->forgetGuards();
    $this->post('/profile/name', ['first_name' => 'Nytt', 'last_name' => 'Namn'])->assertRedirect();

    expect($admin->fresh())
        ->role->toBe('admin')
        ->first_name->toBe('Nytt')
        ->visits->toBe($admin->visits + 1);
});

test('An admin stays on the page, except on the admin pages that members can not open', function () {
    login(User::factory()->admin()->create());

    $this->from('/events')->post('/admin/view-as-member')->assertRedirect('/events');
    auth()->forgetGuards();
    $this->from('/events')->delete('/view-as-member')->assertRedirect('/events');
    auth()->forgetGuards();
    $this->from('/admin/accounts')->post('/admin/view-as-member')->assertRedirect('/insidan');
});

test('Signing out ends viewing the site as a member', function () {
    viewAsMember(User::factory()->admin()->create());

    $this->post('/logout');

    expect(session()->has(ViewAsMemberMiddleware::SESSION_KEY))->toBeFalse();
});

test('A member can not turn on viewing the site as a member', function () {
    $this->actingAs(User::factory()->create())->post('/admin/view-as-member')->assertUnauthorized();

    expect(session()->has(ViewAsMemberMiddleware::SESSION_KEY))->toBeFalse();
});
