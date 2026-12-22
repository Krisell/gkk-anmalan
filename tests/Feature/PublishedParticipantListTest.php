<?php

use App\Models\Competition;
use App\Models\CompetitionRegistration;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;

test('the published list of an event has names but not comments', function () {
    login();

    $event = Event::factory()->create(['publish_list' => true]);
    EventRegistration::factory()->for($event)->for(User::factory()->state(['first_name' => 'Stella']))->create(['comment' => 'Only for the admins']);

    $this->get("/events/{$event->id}")->assertOk()->assertSee('Stella')->assertDontSee('Only for the admins');

    expect(\array_keys($event->publish_list_value->first()->toArray()))->toBe(['id', 'user_id', 'user']);
});

test('the published list of a competition has what the page shows but not comments', function () {
    login();

    $competition = Competition::factory()->create(['publish_list' => true]);
    CompetitionRegistration::factory()->for($competition)->for(User::factory()->state(['first_name' => 'Stella']))->create(['comment' => 'Only for the admins']);

    $this->get("/competitions/{$competition->id}")->assertOk()->assertSee('Stella')->assertDontSee('Only for the admins');

    expect(\array_keys($competition->publish_list_value->first()->toArray()))->toBe(['id', 'user_id', 'weight_class', 'events', 'user']);
});
