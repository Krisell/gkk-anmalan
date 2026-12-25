<?php

use App\Models\Result;
use App\Models\Slide;
use App\Services\SlideshowSnapshot;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    Http::preventStrayRequests();
    // No competition results unless a test says otherwise (see StyrkelyftResultsTest).
    Cache::put('styrkelyft.results', [], 3600);
});

function enableSlideshowPublishing(bool $succeed = true)
{
    $key = \openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    \openssl_pkey_export($key, $privateKey);

    config([
        'firebase.database_url' => 'https://example-db.firebaseio.com',
        'firebase.service_account_email' => 'publisher@example.iam.gserviceaccount.com',
        'firebase.private_key' => $privateKey,
    ]);

    Http::fake($succeed ? [
        'oauth2.googleapis.com/token' => Http::response(['access_token' => 'test-token']),
        'example-db.firebaseio.com/*' => Http::response(),
    ] : [
        '*' => Http::response('Permission denied', 401),
    ]);
}

function publishedVersions(): array
{
    return Http::recorded(fn (Request $request) => $request->method() === 'PATCH')
        ->map(fn ($pair) => $pair[0]['published']['version'])
        ->values()
        ->all();
}

test('the screen is served at /slides-for-screen and /slideshow', function (string $path) {
    $this->get($path)
        ->assertOk()
        ->assertHeader('Content-Security-Policy', "frame-ancestors 'self'")
        ->assertSee('name="unattended-screen"', false)
        ->assertInertia(fn (AssertableInertia $page) => $page->component('Screens/Slideshow'));
})->with(['/slides-for-screen', '/slideshow']);

test('the app serves the slides and club records', function () {
    $slide = Slide::factory()->create();
    Result::factory()->create();

    $this->getJson('/slideshow/snapshot')
        ->assertOk()
        ->assertJsonPath('slides.0.id', $slide->id)
        ->assertJsonCount(1, 'records')
        ->assertJsonStructure(['slides', 'records', 'version']);
});

test('counts the club records broken in the last year, also those beaten again since', function () {
    $this->travelTo('2026-12-04');
    $squat = ['gender' => 'M', 'weight_class' => '120+', 'event' => 'Knäböj'];

    Result::factory()->create([...$squat, 'competition_date' => '2025-11-01', 'result' => '320']);
    // Broken, then beaten again: both count.
    Result::factory()->create([...$squat, 'competition_date' => '2026-05-09', 'result' => '325']);
    Result::factory()->create([...$squat, 'competition_date' => '2026-10-24', 'result' => '340']);
    // Only equals the record at the time: not a record.
    Result::factory()->create([...$squat, 'competition_date' => '2026-10-24', 'result' => '325']);
    // Lighter than an older record in the same class: not a record.
    Result::factory()->create(['gender' => 'F', 'weight_class' => '69', 'event' => 'Bänkpress', 'competition_date' => '2024-03-09', 'result' => '105']);
    Result::factory()->create(['gender' => 'F', 'weight_class' => '69', 'event' => 'Bänkpress', 'competition_date' => '2026-09-12', 'result' => '100']);
    // A first result in a class is a record; this one, set more than a year ago, is not counted.
    Result::factory()->create(['gender' => 'F', 'weight_class' => '63', 'event' => 'Total', 'competition_date' => '2025-12-01', 'result' => '400']);
    Result::factory()->create(['gender' => 'F', 'weight_class' => '57', 'event' => 'Total', 'competition_date' => '2025-12-05', 'result' => '380']);

    expect(SlideshowSnapshot::recordsBroken(now()->subYear()))->toBe(3)
        ->and(SlideshowSnapshot::build()['recordsBrokenLastYear'])->toBe(3);
});

test('the version changes when the slides or the records change', function () {
    $slide = Slide::factory()->create();
    $version = SlideshowSnapshot::build()['version'];

    $slide->update(['data' => ['title' => 'Ny rubrik']]);
    expect(SlideshowSnapshot::build()['version'])->not->toBe($version);

    $version = SlideshowSnapshot::build()['version'];
    Result::factory()->create();
    expect(SlideshowSnapshot::build()['version'])->not->toBe($version);
});

test('changing slides publishes the version once, with the service account', function () {
    enableSlideshowPublishing();
    loginAdmin();

    $slides = Slide::factory()->count(3)->create();

    $this->post('/slideshow/order', [
        'slides' => $slides->reverse()->values()->map(fn ($slide) => ['id' => $slide->id])->all(),
    ])->assertOk();

    expect(publishedVersions())->toBe([SlideshowSnapshot::build()['version']]);

    Http::assertSent(fn (Request $request) => $request->method() === 'PATCH'
        && $request->url() === 'https://example-db.firebaseio.com/slideshow.json'
        && \array_key_exists('build', $request->data()['published'])
        && \array_keys($request->data()) === ['published']
        && $request->hasHeader('Authorization', 'Bearer test-token'));
});

test('deleting a result publishes the version', function () {
    enableSlideshowPublishing();
    loginAdmin();

    $result = Result::factory()->create();

    $this->delete("/admin/results/{$result->id}")->assertRedirect();

    expect(last(publishedVersions()))->toBe(SlideshowSnapshot::build()['version']);
});

test('nothing is published without a database URL', function () {
    Http::fake();
    loginAdmin();

    Slide::factory()->create();
    $this->artisan('gkk:publish-slideshow')->assertSuccessful();

    Http::assertNothingSent();
});

test('a failed publish does not fail the save, but fails the command', function () {
    enableSlideshowPublishing(succeed: false);
    loginAdmin();

    $this->post('/slideshow/slides', ['type' => 'Slide', 'data' => ['title' => 'Hej']])->assertCreated();

    $this->artisan('gkk:publish-slideshow')->assertFailed();
});

test('the publish command publishes the version', function () {
    enableSlideshowPublishing();
    Slide::factory()->create();

    $this->artisan('gkk:publish-slideshow')->assertSuccessful();

    expect(publishedVersions())->toBe([SlideshowSnapshot::build()['version']]);
});

test('the slideshow can be framed by our own pages, such as the live overlay', function () {
    foreach (['/slideshow', '/slides-for-screen', '/slideshow?stream=1'] as $url) {
        $this->get($url)
            ->assertOk()
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'self'");
    }
});
