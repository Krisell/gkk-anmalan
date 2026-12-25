<?php

use App\Models\Competition;
use App\Models\Event;
use App\Models\User;
use App\Notifications\PushMessage;
use App\Services\PushNotifications;
use Illuminate\Http\Client\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Minishlink\WebPush\VAPID;

beforeEach(function () {
    $keys = VAPID::createVapidKeys();
    config([
        'webpush.vapid.public_key' => $keys['publicKey'],
        'webpush.vapid.private_key' => $keys['privateKey'],
        'gkk.push-notifications-for' => 'all',
    ]);
    $this->travelTo('2027-03-01 06:20:00');
    Http::preventStrayRequests();
    Http::fake(['web.push.apple.com/device-gone' => Http::response(status: 410), 'web.push.apple.com/*' => Http::response(status: 201)]);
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
    return $user->notifications()->reorder('id')->get()
        ->map(fn (DatabaseNotification $notification) => [
            $notification->data['title'], $notification->data['body'], $notification->data['url'],
        ])
        ->all();
}

test('only the chosen members can turn on notifications', function (?string $for, bool $annaCan, bool $bertilCan) {
    config(['gkk.push-notifications-for' => $for]);

    foreach (['anna@example.com' => $annaCan, 'bertil@example.com' => $bertilCan] as $email => $can) {
        $this->actingAs(User::factory()->create(['email' => $email]));

        expect($this->get('/profile')->inertiaProps('pushKey'))->toBe($can ? config('webpush.vapid.public_key') : null);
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
    $member = memberWithNotifications();
    memberWithNotifications();

    $this->actingAs($member)->postJson('/push-subscriptions/test')->assertNoContent();

    Http::assertSentCount(2);
    Http::assertNotSent(fn (Request $request) => $request->url() !== "https://web.push.apple.com/{$member->id}");
});

test('a device that no longer accepts notifications is removed', function () {
    $member = User::factory()->create();
    $member->updatePushSubscription('https://web.push.apple.com/device-gone', ...\array_values(pushSubscription()['keys']));

    $this->actingAs($member)->postJson('/push-subscriptions/test')->assertUnprocessable();

    expect($member->pushSubscriptions()->count())->toBe(0);
});

test('a new competition is announced once, to those who test the notifications', function () {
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
    expect(DatabaseNotification::count())->toBe(1);
    Http::assertSentCount(1);
});

test('those that members can not register for are not announced', function (array $attributes) {
    memberWithNotifications();
    Competition::factory()->create($attributes);
    Event::factory()->create($attributes);

    $this->artisan('gkk:notify-members');

    expect(DatabaseNotification::count())->toBe(0);
    Http::assertNothingSent();
})->with([
    'hidden' => [['show_status' => 'hide']],
    'closed' => [['last_registration_at' => '2027-02-28']],
    'held' => [['show_status' => 'show', 'date' => '2027-02-28', 'last_registration_at' => null]],
    'removed' => [['deleted_at' => '2027-02-28']],
    'announced before' => [['announced_at' => '2027-02-28']],
]);

test('several new competitions are announced together', function () {
    $member = memberWithNotifications();

    foreach (['Serie 1' => '2027-04-17', 'Serie 2' => '2027-05-17', 'DM' => '2027-06-17'] as $name => $date) {
        Competition::factory()->create(['name' => $name, 'date' => $date]);
    }

    $this->artisan('gkk:notify-members');

    expect(messagesTo($member))->toBe([['3 nya tävlingar', 'Serie 1, Serie 2 och DM', '/competitions']]);
});

test('a new event is announced once', function () {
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
    $member = memberWithNotifications();
    Event::factory()->create(['name' => 'Städdag']);

    $this->artisan('gkk:notify-members');

    expect(messagesTo($member)[0][1])->toBe('Städdag.');
});

test('several new events are announced together, and apart from the competitions', function () {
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
    [$anna, $bertil] = [memberWithNotifications(), memberWithNotifications()];
    Competition::factory()->create()->registrations()
        ->create(['user_id' => $bertil->id, 'status' => false, 'events' => '{}', 'gender' => 'M', 'weight_class' => '-83']);
    Event::factory()->create()->registrations()->create(['user_id' => $bertil->id, 'status' => false]);

    $this->artisan('gkk:notify-members');

    expect(messagesTo($anna))->toHaveCount(2)->and(messagesTo($bertil))->toBe([]);
});

test('what happened before somebody turned on the notifications is not sent afterwards', function () {
    config(['gkk.push-notifications-for' => null]);
    Competition::factory()->create();
    Event::factory()->create();
    $this->artisan('gkk:notify-members')->assertSuccessful();

    config(['gkk.push-notifications-for' => 'all']);
    memberWithNotifications();
    $this->travel(1)->day();
    $this->artisan('gkk:notify-members')->assertSuccessful();

    expect(DatabaseNotification::count())->toBe(0);
    Http::assertNothingSent();
});

test('the app can ask which notifications were sent to the member', function () {
    $anna = memberWithNotifications();
    $bertil = memberWithNotifications();
    $competition = Competition::factory()->create(['date' => '2027-04-01', 'last_registration_at' => '2027-03-20']);
    $this->artisan('gkk:notify-members')->assertSuccessful();
    $this->travel(5)->minutes();
    $this->actingAs($bertil)->postJson('/push-subscriptions/test')->assertNoContent();

    $messages = $this->actingAs($anna)->getJson('/push-subscriptions/messages')->assertOk()->json();

    expect($messages)->toHaveCount(1)
        ->and($messages[0])->toMatchArray(['url' => "/notifications/{$messages[0]['tag']}", 'age' => 300])
        ->and($messages[0]['tag'])->toBeUuid();
    $this->get($messages[0]['url'])->assertRedirect("/competitions/{$competition->id}");
    $this->actingAs($bertil)->getJson('/push-subscriptions/messages')->assertJsonCount(3);

    // One that is only in the list on the site can't have been tapped on the phone
    $anna->pushSubscriptions()->delete();
    PushNotifications::send($anna->fresh(), new PushMessage('Ny', 'Text', '/insidan'));
    $this->actingAs($anna)->getJson('/push-subscriptions/messages')->assertJsonCount(1);

    $this->travel(1)->day();
    $this->actingAs($anna)->getJson('/push-subscriptions/messages')->assertExactJson([]);
});

test('members without notifications on a device can read them on the site', function () {
    $member = User::factory()->create();
    $competition = Competition::factory()->create(['name' => 'Serie 1']);
    $this->artisan('gkk:notify-members')->assertSuccessful();
    Http::assertNothingSent();

    $this->actingAs($member);
    expect($this->get('/insidan')->inertiaProps('unreadNotifications'))->toBe(1);
    $first = $this->get('/notifications')->assertOk();
    $second = $this->get('/notifications');

    expect($first->inertiaProps('unreadNotifications'))->toBe(0)
        ->and($first->inertiaProps('notifications')[0])
        ->toMatchArray(['title' => 'Ny tävling: Serie 1', 'url' => "/competitions/{$competition->id}", 'unread' => true])
        ->and($second->inertiaProps('notifications')[0]['unread'])->toBeFalse();
});

test('a notification is read when the member opens the page it is about', function () {
    $member = User::factory()->create();
    [$first, $second] = Competition::factory()->count(2)->create();

    foreach ([$first, $second] as $competition) {
        PushNotifications::send($member, PushNotifications::newCompetitions(collect([$competition])));
    }
    $unread = fn () => $member->unreadNotifications()->get()->pluck('data.url')->all();

    // An admin who looks at the site as the member
    $this->actingAs($member)->withSession(['original_impersonating_user' => 1])->get("/competitions/{$first->id}")->assertOk();
    $this->get('/notifications')->assertOk();
    expect($unread())->toHaveCount(2);

    $this->withSession(['original_impersonating_user' => null])->get("/competitions/{$first->id}")->assertOk();
    expect($unread())->toBe(["/competitions/{$second->id}"]);
});

test('a page that is fetched early marks its notifications as read when it is shown', function () {
    $member = User::factory()->create();
    $competition = Competition::factory()->create();
    $url = "/competitions/{$competition->id}";
    PushNotifications::send($member, PushNotifications::newCompetitions(collect([$competition])));
    PushNotifications::send($member, new PushMessage('Från en admin', 'Text', $url, sender: User::factory()->create()));

    $this->actingAs($member)->get($url, ['Sec-Purpose' => 'prefetch'])->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->where('loadedEarly', true)->where('unreadNotifications', 2));

    // An admin who looks at the site as the member
    $this->withSession(['original_impersonating_user' => 1])->postJson('/notifications/page-shown', ['path' => $url])->assertExactJson(['count' => 2]);
    $this->withSession(['original_impersonating_user' => null])->postJson('/notifications/page-shown', ['path' => $url])->assertExactJson(['count' => 1]);
    expect($this->get('/insidan')->inertiaProps('loadedEarly'))->toBeFalse();
});

test('one from an admin is not read just because the member opens the page it leads to', function () {
    $member = User::factory()->create();
    $message = new PushMessage('Hej!', 'Glöm inte mötet.', '/insidan', sender: User::factory()->create());
    PushNotifications::send($member, $message);

    $this->actingAs($member)->get('/insidan')->assertOk();
    $this->getJson('/notifications/unread')->assertExactJson(['count' => 1]);

    $url = $message->toWebPush($member)->toArray()['data']['url'];

    // An admin who looks at the site as the member
    $this->withSession(['original_impersonating_user' => 1])->get($url)->assertRedirect('/insidan');
    $this->getJson('/notifications/unread')->assertExactJson(['count' => 1]);

    $this->withSession(['original_impersonating_user' => null])->get($url)->assertRedirect('/insidan');
    $this->getJson('/notifications/unread')->assertExactJson(['count' => 0]);
});

test('a notification to somebody else leads to the list', function () {
    $other = User::factory()->create();
    PushNotifications::send($other, $message = new PushMessage('Hemlig', 'Text', '/events'));

    $this->actingAs(User::factory()->create())->get("/notifications/{$message->id}")->assertRedirect('/notifications');
    expect($other->unreadNotifications()->count())->toBe(1);
});

test('members only see their own notifications', function () {
    PushNotifications::send(User::factory()->create(), new PushMessage('Hemlig', 'Text', '/insidan'));

    expect($this->actingAs(User::factory()->create())->get('/notifications')->inertiaProps('notifications'))->toBeEmpty();
    $this->getJson('/push-subscriptions/messages')->assertExactJson([]);
});

test('the notification on the phone has the tag that the app is told about, and the number for its icon', function () {
    $member = User::factory()->create();
    PushNotifications::send($member, new PushMessage('Läst', 'Text', '/insidan'));
    $member->unreadNotifications()->update(['read_at' => now()]);
    PushNotifications::send($member, new PushMessage('Ny funktionärsanmälan öppen', 'Text', '/events'));
    PushNotifications::send($member, $message = new PushMessage('Ny tävling', 'Anmäl dig', '/competitions/1'));

    expect($message->toWebPush($member)->toArray())
        ->toMatchArray(['tag' => $message->id, 'data' => ['url' => "/notifications/{$message->id}", 'unread' => 2]]);
});

test('a device that fails does not stop the notifications to the others', function () {
    $anna = User::factory()->create();
    $anna->updatePushSubscription('https://web.push.apple.com/broken', 'not a key', 'not a token');
    $bertil = memberWithNotifications();
    Competition::factory()->create();

    $this->artisan('gkk:notify-members')->assertSuccessful();

    expect($anna->notifications()->sole()->devices)->toBe(0)
        ->and($bertil->notifications()->sole()->devices)->toBe(1);
});

test('old notifications are removed', function () {
    PushNotifications::send($member = User::factory()->create(), new PushMessage('Gammal', 'Text', '/insidan'));
    $this->travel(7)->months();
    PushNotifications::send($member, new PushMessage('Ny', 'Text', '/insidan'));

    $this->artisan('gkk:notify-members')->assertSuccessful();

    expect(messagesTo($member))->toBe([['Ny', 'Text', '/insidan']]);
});
