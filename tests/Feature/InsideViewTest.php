<?php

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\NewsItem;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

test('the start page gets when the member has helped, and nothing else about their answers', function () {
    $user = User::factory()->create();
    $event = Event::factory()->create(['date' => '2026-05-01', 'description' => 'En lång text om eventet']);
    EventRegistration::factory()->create(['user_id' => $user->id, 'event_id' => $event->id, 'presence_confirmed' => true]);
    // Not confirmed, and somebody else's
    EventRegistration::factory()->create(['user_id' => $user->id, 'event_id' => Event::factory()->create()->id, 'presence_confirmed' => false]);
    EventRegistration::factory()->create(['event_id' => $event->id, 'presence_confirmed' => true]);

    $response = $this->actingAs($user)->get('/insidan')->assertSuccessful()->assertDontSee('En lång text om eventet');

    expect($response->inertiaProps('helperRegistrations'))->toHaveCount(1)
        ->and($response->inertiaProps('helperRegistrations.0.presence_confirmed'))->toBeTrue()
        ->and($response->inertiaProps('helperRegistrations.0.event'))->toBe(['id' => $event->id, 'date' => '2026-05-01'])
        ->and($response->inertiaProps('user'))->not->toHaveKey('event_registrations');
});

test('the start page has the news of the last year, and the older ones are fetched apart from them', function () {
    $this->travelTo('2026-12-23 12:00:00');

    foreach (['2026-12-18', '2025-12-23', '2025-12-22', '2021-03-28'] as $date) {
        NewsItem::create(['title' => "Nyhet {$date}", 'body' => 'Text', 'published_at_date' => $date]);
    }
    NewsItem::create(['title' => 'Borttagen', 'body' => 'Text', 'published_at_date' => '2021-01-01'])->delete();

    $response = $this->actingAs(User::factory()->create())->get('/insidan')->assertDontSee('Nyhet 2025-12-22');

    expect(\array_column($response->inertiaProps('news'), 'title'))->toBe(['Nyhet 2026-12-18', 'Nyhet 2025-12-23'])
        ->and($response->inertiaProps('olderNewsCount'))->toBe(2);
    $this->getJson('/news/older')->assertOk()->assertJsonCount(2)
        ->assertJsonPath('0.title', 'Nyhet 2025-12-22')
        ->assertJsonPath('1', NewsItem::firstWhere('title', 'Nyhet 2021-03-28')
            ->only('id', 'title', 'body', 'published_at_date') + ['created_at' => now()->toJSON()]);
});

test('only approved members can fetch the older news', function () {
    NewsItem::create(['title' => 'Gammal', 'body' => 'Text', 'published_at_date' => '2021-03-28']);

    $this->getJson('/news/older')->assertUnauthorized();
    $this->actingAs(User::factory()->ungranted()->create())->get('/news/older')->assertRedirect('/insidan');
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

    expect($response->inertiaProps('helperRegistrations'))->toBeEmpty();
});
