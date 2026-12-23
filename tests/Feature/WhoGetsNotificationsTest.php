<?php

use App\Models\Competition;
use App\Models\Event;
use App\Models\User;

function memberWithDevice(array $attributes = []): User
{
    $member = User::factory()->create($attributes);
    $member->updatePushSubscription("https://web.push.apple.com/{$member->id}", 'key', 'token');

    return $member;
}

test('admins see who gets notifications when they email members about a competition', function () {
    config(['gkk.push-notifications-for' => 'anna@example.com, cecilia@example.com']);
    $anna = memberWithDevice(['email' => 'anna@example.com']);
    $bertil = memberWithDevice(['email' => 'bertil@example.com']); // Turned them on, but may no longer get them
    $cecilia = User::factory()->create(['email' => 'cecilia@example.com']); // May get them, but hasn't turned them on
    $admin = loginAdmin();
    $competition = Competition::factory()->create();

    $notified = fn (string $type, int $id) => $this->get("/admin/{$type}/{$id}/email/recipients")->assertOk()
        ->collect('recipients')->pluck('gets_notifications', 'id')->all();

    expect($notified('competitions', $competition->id))
        ->toEqual([$anna->id => true, $bertil->id => false, $cecilia->id => false, $admin->id => false]);
    // Nobody gets notifications about events.
    expect($notified('events', Event::factory()->create()->id))->each->toBeFalse();
});

test('admins see who has turned on notifications', function () {
    $anna = memberWithDevice();
    $bertil = User::factory()->create();
    loginAdmin();

    $accounts = $this->getJson('/admin/accounts')->assertOk()->collect()->pluck('has_notifications', 'id');

    expect($accounts[$anna->id])->toBeTrue()->and($accounts[$bertil->id])->toBeFalse();
});
