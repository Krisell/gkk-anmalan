<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Inertia\Testing\AssertableInertia;

/** What the browser sends on a client-side visit. */
function inertiaHeaders(?string $version = null): array
{
    return [
        'X-Inertia' => 'true',
        'X-Requested-With' => 'XMLHttpRequest',
        'X-Inertia-Version' => $version ?? app(HandleInertiaRequests::class)->version(new Request) ?? '',
    ];
}

describe('a new version of the frontend', function () {
    beforeEach(function () {
        // The version comes from the built files, which don't have to exist when the tests run.
        $this->swap(HandleInertiaRequests::class, new class extends HandleInertiaRequests
        {
            public function version(Request $request): ?string
            {
                return 'new';
            }
        });
    });

    test('makes the next visit load the page from scratch', function () {
        $this->get('/medlem?a=b', inertiaHeaders('old'))
            ->assertConflict()
            ->assertHeader('X-Inertia-Location', url('/medlem?a=b'));
    });

    test('does not interrupt visits when nothing has changed', function () {
        $this->get('/medlem', inertiaHeaders('new'))
            ->assertOk()
            ->assertJsonPath('component', 'Site/Member')
            ->assertJsonPath('version', 'new');
    });

    test('does not stop something from being saved', function () {
        $user = login();

        $this->post('/profile/name', ['first_name' => 'Kim', 'last_name' => 'Ny'], inertiaHeaders('old'))->assertRedirect();

        expect($user->fresh()->first_name)->toBe('Kim');
    });
});

test('the version changes with the built files', function () {
    $public = \sys_get_temp_dir().'/'.\uniqid('gkk-public-');
    \mkdir("{$public}/build", recursive: true);
    $this->app->usePublicPath($public);
    $version = fn () => (new HandleInertiaRequests)->version(new Request);

    expect($version())->toBeNull();

    \file_put_contents("{$public}/build/manifest.json", '{"resources/js/app.js":{"file":"assets/app-1.js"}}');
    $first = $version();
    \file_put_contents("{$public}/build/manifest.json", '{"resources/js/app.js":{"file":"assets/app-2.js"}}');

    expect($first)->not->toBeNull()->and($version())->not->toBeNull()->not->toBe($first);

    \unlink("{$public}/build/manifest.json");
    \rmdir("{$public}/build");
    \rmdir($public);
});

describe('errors', function () {
    test('a page that does not exist is shown in the design of the site', function () {
        $this->get('/finns-inte')
            ->assertNotFound()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Error')->where('status', 404));

        $this->get('/finns-inte', inertiaHeaders())->assertNotFound()->assertJsonPath('component', 'Error');
    });

    test('something that could not be saved does not replace the page', function () {
        login();

        $this->post('/admin/impersonate/1', [], inertiaHeaders())->assertHeaderMissing('X-Inertia');
        $this->post('/finns-inte', [], inertiaHeaders())->assertNotFound()->assertHeaderMissing('X-Inertia');
    });

    test('requests for JSON get JSON', function () {
        $this->getJson('/finns-inte')->assertNotFound()->assertHeader('Content-Type', 'application/json');
    });
});

test('signing in and out loads the page from scratch, so that nothing is left from the other user', function () {
    $user = User::factory()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'], inertiaHeaders())
        ->assertConflict()
        ->assertHeader('X-Inertia-Location', url('/insidan'));

    $this->post('/logout', [], inertiaHeaders())
        ->assertConflict()
        ->assertHeader('X-Inertia-Location', '/insidan');

    expect($this->get('/insidan')->inertiaProps('auth.user'))->toBeNull();
});

test('every page only gets what it needs about the signed-in user', function () {
    login();

    expect(\array_keys($this->get('/medlem')->inertiaProps('auth.user')))->toBe(['id', 'email', 'role', 'granted_by']);
});

test('the browser waits with showing a page until its code has started, but not the first page', function (array $headers, bool $waits) {
    // As if the dev server is running, so that the test doesn't need a build.
    \file_put_contents($hotFile = \tempnam(\sys_get_temp_dir(), 'hot'), 'http://localhost:5173');
    $this->withVite();
    Vite::useHotFile($hotFile);

    $html = $this->get('/klubbrekord', $headers)->assertOk()->getContent();
    \unlink($hotFile);

    expect(\str_contains($html, 'blocking="render"'))->toBe($waits);
})->with([
    'the first page' => [['Sec-Fetch-Site' => 'none'], false],
    'from another page' => [['Sec-Fetch-Site' => 'same-origin'], true],
    'fetched early' => [['Sec-Fetch-Site' => 'none', 'Sec-Purpose' => 'prefetch'], true],
]);
