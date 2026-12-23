<?php

use App\Models\ActivityLog;
use App\Models\User;
use App\Notifications\PushMessage;
use App\Services\PushNotifications;
use Illuminate\Support\Facades\Http;
use Minishlink\WebPush\VAPID;

beforeEach(function () {
    $keys = VAPID::createVapidKeys();
    config(['webpush.vapid.public_key' => $keys['publicKey'], 'webpush.vapid.private_key' => $keys['privateKey']]);
    Http::preventStrayRequests();
    Http::fake(['web.push.apple.com/*' => Http::response(status: 201)]);
});

function message(array $values = []): array
{
    return ['title' => 'Test från GKK', 'body' => 'Det här är en testnotis.', 'url' => '/events', ...$values];
}

test('an admin sends a notification to one member', function () {
    [$anna, $bertil] = User::factory()->count(2)->create();
    $anna->updatePushSubscription(
        'https://web.push.apple.com/1',
        VAPID::createVapidKeys()['publicKey'],
        \rtrim(\strtr(\base64_encode(\random_bytes(16)), '+/', '-_'), '='),
    );
    $admin = loginAdmin();

    $this->postJson('/admin/notifications', message(['user_id' => $anna->id]))->assertOk()
        ->assertJsonPath('devices', 1)
        ->assertJsonPath('sent.0.title', 'Test från GKK')
        ->assertJsonPath('sent.0.member', $anna->fullName())
        ->assertJsonPath('sent.0.sent_by', $admin->fullName())
        ->assertJsonPath('sent.0.on_devices', 1);
    $this->postJson('/admin/notifications', message(['user_id' => $bertil->id]))->assertOk()->assertJsonPath('devices', 0);

    expect($anna->notifications()->sole()->data)->toMatchArray(message())
        ->and($bertil->notifications()->count())->toBe(1)
        ->and(ActivityLog::where('action', 'notification-sent')->pluck('user_id')->all())->toBe([$anna->id, $bertil->id]);
    Http::assertSentCount(1);
});

test('a notification from an admin needs a text, a page on the site and an active member', function (array $values, int $status) {
    $member = User::factory()->create();
    $inactive = User::factory()->create(['inactivated_at' => now()]);
    loginAdmin();

    $this->postJson('/admin/notifications', message(['user_id' => $member->id, ...$values, ...isset($values['inactive']) ? ['user_id' => $inactive->id] : []]))
        ->assertStatus($status);
})->with([
    'without a title' => [['title' => ''], 422],
    'without a text' => [['body' => ''], 422],
    'too long' => [['body' => \str_repeat('a', 301)], 422],
    'another site' => [['url' => 'https://example.com'], 422],
    'an inactive member' => [['inactive' => true], 404],
    'complete' => [[], 200],
]);

test('only admins can send and see all notifications', function () {
    $member = login();

    $this->postJson('/admin/notifications', message(['user_id' => $member->id]))->assertUnauthorized();
    $this->get('/admin/notifications')->assertUnauthorized();

    expect($member->notifications()->count())->toBe(0);
});

test('admins see what was sent, with how many members got and read it', function () {
    $this->travelTo('2027-03-01 06:20:00');
    [$anna, $bertil, $cecilia] = User::factory()->count(3)->create();

    foreach ([$anna, $bertil, $cecilia] as $member) {
        PushNotifications::send($member, new PushMessage('Ny tävling: Serie 1', 'Anmäl dig.', '/competitions/1'));
    }
    $anna->notifications()->update(['read_at' => now(), 'devices' => 2]);
    $this->travel(1)->day();
    PushNotifications::send($anna, new PushMessage('Ny tävling: Testtävlingen', 'Anmäl dig.', '/competitions', isTest: true));
    loginAdmin();

    $sent = \json_decode($this->get('/admin/notifications')->assertOk()->viewData('sent')->toJson(), true);

    expect($sent)->toHaveCount(2)
        ->and($sent[0])->toMatchArray(['title' => 'Ny tävling: Testtävlingen', 'is_test' => true, 'member' => $anna->fullName()])
        ->and($sent[1])->toMatchArray([
            'title' => 'Ny tävling: Serie 1', 'sent_at' => '2027-03-01T06:20:00.000000Z', 'member' => null, 'members' => 3, 'read_by' => 1, 'on_devices' => 1, 'sent_by' => null,
        ]);
});
