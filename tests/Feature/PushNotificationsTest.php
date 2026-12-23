<?php

use App\Models\Competition;
use App\Models\Event;
use App\Models\SentPushMessage;
use App\Models\User;
use App\Notifications\PushMessage;
use App\Services\PushNotifications;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Minishlink\WebPush\VAPID;

beforeEach(function () {
    $keys = VAPID::createVapidKeys();
    config([
        'webpush.vapid.public_key' => $keys['publicKey'],
        'webpush.vapid.private_key' => $keys['privateKey'],
        'gkk.push-notifications-for' => 'all',
    ]);
    $this->travelTo('2027-03-01 06:20:00');
});

/** What a browser sends when notifications are turned on in it. */
function pushSubscription(string $endpoint = 'https://web.push.apple.com/device-1'): array
{
    return ['endpoint' => $endpoint, 'keys' => [
        'p256dh' => VAPID::createVapidKeys()['publicKey'],
        'auth' => \rtrim(\strtr(\base64_encode(\random_bytes(16)), '+/', '-_'), '='),
    ]];
}

function memberWithNotifications(array $attributes = []): User
{
    $user = User::factory()->create($attributes);
    $subscription = pushSubscription("https://web.push.apple.com/{$user->id}");
    $user->updatePushSubscription($subscription['endpoint'], ...\array_values($subscription['keys']));

    return $user;
}

/** The texts of what the member has got. */
function messagesTo(User $user): array
{
    return Notification::sent($user, PushMessage::class)
        ->map(fn (PushMessage $message) => [$message->title, $message->body, $message->url])
        ->all();
}

test('only the chosen members can turn on notifications', function (?string $for, bool $annaCan, bool $bertilCan) {
    config(['gkk.push-notifications-for' => $for]);

    foreach (['anna@example.com' => $annaCan, 'bertil@example.com' => $bertilCan] as $email => $can) {
        $this->actingAs(User::factory()->create(['email' => $email]));

        $this->get('/profile')->assertViewHas('pushKey', $can ? config('webpush.vapid.public_key') : null);
        $this->postJson('/push-subscriptions', pushSubscription("https://web.push.apple.com/{$email}"))->assertStatus($can ? 204 : 403);

        if (! $can) {
            $this->postJson('/push-subscriptions/test')->assertForbidden();
        }
    }
})->with([
    'nobody' => [null, false, false],
    'only one' => ['Anna@example.com', true, false],
    'two' => ['anna@example.com, bertil@example.com', true, true],
    'everyone' => ['all', true, true],
]);

test('nobody can turn on notifications without keys', function () {
    config(['webpush.vapid.private_key' => null]);

    $this->actingAs(User::factory()->create())->postJson('/push-subscriptions', pushSubscription())->assertForbidden();
});

test('a device belongs to the member who last used it', function () {
    [$anna, $bertil] = User::factory()->count(2)->create();

    $this->actingAs($anna)->postJson('/push-subscriptions', pushSubscription())->assertNoContent();
    $this->actingAs($anna)->postJson('/push-subscriptions', pushSubscription())->assertNoContent();
    expect($anna->pushSubscriptions()->count())->toBe(1);

    $this->actingAs($bertil)->postJson('/push-subscriptions', pushSubscription())->assertNoContent();
    expect($anna->pushSubscriptions()->count())->toBe(0)
        ->and($bertil->pushSubscriptions()->count())->toBe(1);

    // Only one's own can be turned off
    $this->actingAs($anna)->deleteJson('/push-subscriptions', pushSubscription())->assertNoContent();
    expect($bertil->pushSubscriptions()->count())->toBe(1);
    $this->actingAs($bertil)->deleteJson('/push-subscriptions', pushSubscription())->assertNoContent();
    expect($bertil->pushSubscriptions()->count())->toBe(0);
});

test('an admin who looks at the site as a member does not connect their device to the member', function () {
    $this->actingAs(User::factory()->create())
        ->withSession(['original_impersonating_user' => 1])
        ->postJson('/push-subscriptions', pushSubscription())
        ->assertForbidden();
});

test('the server only sends to the push services of the browsers', function (string $endpoint, int $status) {
    $this->actingAs(User::factory()->create())->postJson('/push-subscriptions', pushSubscription($endpoint))->assertStatus($status);
})->with([
    'Safari' => ['https://web.push.apple.com/abc', 204],
    'Chrome' => ['https://fcm.googleapis.com/fcm/send/abc', 204],
    'Firefox' => ['https://updates.push.services.mozilla.com/wpush/v2/abc', 204],
    'Edge' => ['https://wns2-par02p.notify.windows.com/w/?token=abc', 204],
    'another site' => ['https://example.com/abc', 422],
    'an address that looks alike' => ['https://web.push.apple.com.example.com/abc', 422],
    'a user name that looks alike' => ['https://web.push.apple.com@example.com/abc', 422],
    'without encryption' => ['http://web.push.apple.com/abc', 422],
    'the server itself' => ['https://localhost/admin', 422],
]);

test('a test is sent only to the devices of the member', function () {
    Http::preventStrayRequests();
    Http::fake(['web.push.apple.com/*' => Http::response(status: 201)]);
    $member = memberWithNotifications();
    memberWithNotifications();

    $this->actingAs($member)->postJson('/push-subscriptions/test')->assertNoContent();

    Http::assertSentCount(2);
    Http::assertNotSent(fn (Request $request) => $request->url() !== "https://web.push.apple.com/{$member->id}");
});

test('a device that no longer accepts notifications is removed', function () {
    Http::fake(['web.push.apple.com/*' => Http::response(status: 410)]);
    $member = memberWithNotifications();

    $this->actingAs($member)->postJson('/push-subscriptions/test')->assertUnprocessable();

    expect($member->pushSubscriptions()->count())->toBe(0);
});

test('a new competition is announced once, to those who test the notifications', function () {
    Notification::fake();
    config(['gkk.push-notifications-for' => 'anna@example.com']);
    $anna = memberWithNotifications(['email' => 'anna@example.com']);
    memberWithNotifications();
    $competition = Competition::factory()->create([
        'name' => 'Serie 1', 'date' => '2027-04-17', 'location' => 'Göteborg', 'last_registration_at' => '2027-04-01',
    ]);

    $this->artisan('gkk:notify-members')->assertSuccessful();
    $this->travel(1)->day();
    $this->artisan('gkk:notify-members')->assertSuccessful();

    expect(messagesTo($anna))->toBe([
        ['Ny tävling: Serie 1', 'Lördag 17 april, Göteborg. Anmäl dig senast torsdag 1 april.', "/competitions/{$competition->id}"],
    ]);
    Notification::assertCount(1);
});

test('those that members can not register for are not announced', function (array $attributes) {
    Notification::fake();
    memberWithNotifications();
    Competition::factory()->create($attributes);
    Event::factory()->create($attributes);

    $this->artisan('gkk:notify-members');

    Notification::assertNothingSent();
})->with([
    'hidden' => [['show_status' => 'hide']],
    'closed' => [['last_registration_at' => '2027-02-28']],
    'held' => [['show_status' => 'show', 'date' => '2027-02-28', 'last_registration_at' => null]],
    'removed' => [['deleted_at' => '2027-02-28']],
    'announced before' => [['announced_at' => '2027-02-28']],
]);

test('several new competitions are announced together', function () {
    Notification::fake();
    $member = memberWithNotifications();

    foreach (['Serie 1' => '2027-04-17', 'Serie 2' => '2027-05-17', 'DM' => '2027-06-17'] as $name => $date) {
        Competition::factory()->create(['name' => $name, 'date' => $date]);
    }

    $this->artisan('gkk:notify-members');

    expect(messagesTo($member))->toBe([['3 nya tävlingar', 'Serie 1, Serie 2 och DM', '/competitions']]);
});

test('a new event is announced once', function () {
    Notification::fake();
    $member = memberWithNotifications();
    $event = Event::factory()->create([
        'name' => 'Serie 1', 'date' => '2027-04-17', 'location' => 'Göteborg', 'last_registration_at' => '2027-04-01',
    ]);

    $this->artisan('gkk:notify-members')->assertSuccessful();
    $this->travel(1)->day();
    $this->artisan('gkk:notify-members')->assertSuccessful();

    expect(messagesTo($member))->toBe([[
        'Ny funktionärsanmälan öppen',
        'Serie 1. Lördag 17 april, Göteborg. Anmäl dig senast torsdag 1 april.',
        "/events/{$event->id}",
    ]]);
});

test('an event without a date is announced with only its name', function () {
    Notification::fake();
    $member = memberWithNotifications();
    Event::factory()->create(['name' => 'Städdag']);

    $this->artisan('gkk:notify-members');

    expect(messagesTo($member)[0][1])->toBe('Städdag.');
});

test('several new events are announced together, and apart from the competitions', function () {
    Notification::fake();
    $member = memberWithNotifications();
    Event::factory()->create(['name' => 'Serie 1', 'date' => '2027-04-17']);
    Event::factory()->create(['name' => 'Städdag', 'date' => '2027-05-17']);
    Competition::factory()->create(['name' => 'DM']);

    $this->artisan('gkk:notify-members');

    expect(messagesTo($member))->toHaveCount(2)
        ->and(messagesTo($member)[0][0])->toBe('Ny tävling: DM')
        ->and(messagesTo($member)[1])->toBe(['2 nya funktionärsanmälningar öppna', 'Serie 1 och Städdag', '/events']);
});

test('members who have already answered are not told', function () {
    Notification::fake();
    [$anna, $bertil] = [memberWithNotifications(), memberWithNotifications()];
    Competition::factory()->create()->registrations()
        ->create(['user_id' => $bertil->id, 'status' => false, 'events' => '{}', 'gender' => 'M', 'weight_class' => '-83']);
    Event::factory()->create()->registrations()->create(['user_id' => $bertil->id, 'status' => false]);

    $this->artisan('gkk:notify-members');

    expect(messagesTo($anna))->toHaveCount(2)->and(messagesTo($bertil))->toBe([]);
});

test('what happened before somebody turned on the notifications is not sent afterwards', function () {
    Notification::fake();
    config(['gkk.push-notifications-for' => null]);
    Competition::factory()->create();
    Event::factory()->create();
    $this->artisan('gkk:notify-members')->assertSuccessful();

    config(['gkk.push-notifications-for' => 'all']);
    memberWithNotifications();
    $this->travel(1)->day();
    $this->artisan('gkk:notify-members')->assertSuccessful();

    Notification::assertNothingSent();
});

test('the app can ask which notifications were sent to the member', function () {
    Http::fake(['web.push.apple.com/*' => Http::response(status: 201)]);
    $anna = memberWithNotifications();
    $bertil = memberWithNotifications();
    $competition = Competition::factory()->create(['date' => '2027-04-01', 'last_registration_at' => '2027-03-20']);
    $this->artisan('gkk:notify-members')->assertSuccessful();
    $this->travel(5)->minutes();
    $this->actingAs($bertil)->postJson('/push-subscriptions/test')->assertNoContent();

    $messages = $this->actingAs($anna)->getJson('/push-subscriptions/messages')->assertOk()->json();

    expect($messages)->toHaveCount(1)
        ->and($messages[0])->toMatchArray(['url' => "/competitions/{$competition->id}", 'age' => 300])
        ->and($messages[0]['tag'])->toBeUuid();
    $this->actingAs($bertil)->getJson('/push-subscriptions/messages')->assertJsonCount(3);

    $this->travel(1)->day();
    $this->actingAs($anna)->getJson('/push-subscriptions/messages')->assertExactJson([]);
});

test('a notification has the tag that the app is told about', function () {
    $message = new PushMessage('Ny tävling', 'Anmäl dig', '/competitions/1');

    expect($message->toWebPush()->toArray())->toMatchArray(['tag' => $message->tag, 'data' => ['url' => '/competitions/1']]);
});

test('old notifications are forgotten', function () {
    PushNotifications::remember($member = User::factory()->create(), new PushMessage('Gammal', '', '/'));
    $this->travel(8)->days();
    PushNotifications::remember($member, new PushMessage('Ny', '', '/competitions'));

    $this->artisan('gkk:notify-members')->assertSuccessful();

    expect(SentPushMessage::pluck('url')->all())->toBe(['/competitions']);
});
