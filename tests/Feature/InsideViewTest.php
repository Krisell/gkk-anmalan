<?php

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

test('inside view includes user with event_registrations', function () {
    $user = User::factory()->create();
    $event = Event::factory()->create();
    $eventRegistration = EventRegistration::factory()->create([
        'user_id' => $user->id,
        'event_id' => $event->id,
    ]);

    $this->actingAs($user);

    $response = $this->get('/insidan');

    $response->assertSuccessful();
    $response->assertInertia(fn (AssertableInertia $page) => $page->component('Member/Home')->has('user'));

    $viewUser = $response->inertiaProps('user');
    expect($viewUser['event_registrations'])->toHaveCount(1);
    expect($viewUser['event_registrations'][0]['event'])->not->toBeNull();
});

test('the events badge is not reduced by answers to past events', function () {
    $user = User::factory()->create();
    Event::factory()->count(3)->create(['date' => now()->subMonth()])
        ->each(fn ($event) => EventRegistration::factory()->create(['user_id' => $user->id, 'event_id' => $event->id]));
    Event::factory()->count(2)->create(['date' => now()->addMonth()]);

    $response = $this->actingAs($user)->get('/insidan');

    expect($response->inertiaProps('unanswered.events'))->toBe(2);
});

test('the events badge treats both yes and no as answers, but only from the member', function () {
    $user = User::factory()->create();
    [$yes, $no, $answeredByOther] = Event::factory()->count(3)->create(['date' => now()->addMonth()]);
    EventRegistration::factory()->create(['user_id' => $user->id, 'event_id' => $yes->id, 'status' => 1]);
    EventRegistration::factory()->create(['user_id' => $user->id, 'event_id' => $no->id, 'status' => 0]);
    EventRegistration::factory()->create(['event_id' => $answeredByOther->id]);

    $response = $this->actingAs($user)->get('/insidan');

    expect($response->inertiaProps('unanswered.events'))->toBe(1);
});

test('the events badge only counts events that can still be answered', function (string $showStatus) {
    $event = ['date' => now()->addMonth(), 'show_status' => $showStatus];
    Event::factory()->create([...$event, 'last_registration_at' => null]);
    Event::factory()->create([...$event, 'last_registration_at' => now()]);
    Event::factory()->create([...$event, 'last_registration_at' => now()->subDay()]);

    $response = $this->actingAs(User::factory()->create())->get('/insidan');

    expect($response->inertiaProps('unanswered.events'))->toBe(2);
})->with(['default', 'show']);

test('the events badge does not count an answered event that is always shown', function () {
    $user = User::factory()->create();
    $event = Event::factory()->create(['date' => now()->addMonth(), 'show_status' => 'show']);
    EventRegistration::factory()->create(['user_id' => $user->id, 'event_id' => $event->id]);

    $response = $this->actingAs($user)->get('/insidan');

    expect($response->inertiaProps('unanswered.events'))->toBe(0);
});

test('the events badge does not count hidden, past or deleted events', function () {
    Event::factory()->create(['date' => now()->addMonth(), 'show_status' => 'hide']);
    Event::factory()->create(['date' => now()->subDay()]);
    Event::factory()->create(['date' => now()->addMonth(), 'show_status' => 'show'])->delete();

    $response = $this->actingAs(User::factory()->create())->get('/insidan');

    expect($response->inertiaProps('unanswered.events'))->toBe(0);
});

test('the inside view works for guests and for members who are not approved yet', function () {
    Event::factory()->create(['date' => now()->addMonth()]);

    $response = $this->get('/insidan');
    $response->assertSuccessful();
    expect($response->inertiaProps('unanswered.events'))->toBe(0);

    $this->actingAs(User::factory()->ungranted()->create())->get('/insidan')->assertSuccessful();
});

test('inside view works when user has no event registrations', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = $this->get('/insidan');

    $response->assertSuccessful();
    $response->assertInertia(fn (AssertableInertia $page) => $page->component('Member/Home')->has('user'));

    $viewUser = $response->inertiaProps('user');
    expect($viewUser['event_registrations'])->toHaveCount(0);
});
