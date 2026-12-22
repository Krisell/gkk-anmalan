<?php

use App\Http\Controllers\SitemapController;
use App\Models\AnnualMeeting;
use Dom\HTMLDocument;

/** What the page tells search engines and link previews. */
function pageInfo(string $url): array
{
    $page = HTMLDocument::createFromString(test()->get($url)->assertOk()->getContent(), LIBXML_NOERROR);
    $content = fn (string $selector, string $attribute = 'content') => $page->querySelector($selector)?->getAttribute($attribute);

    return [
        'title' => $page->title,
        'description' => $content('meta[name="description"]'),
        'og:title' => $content('meta[property="og:title"]'),
        'og:description' => $content('meta[property="og:description"]'),
        'og:url' => $content('meta[property="og:url"]'),
        'canonical' => $content('link[rel="canonical"]', 'href'),
        'robots' => $content('meta[name="robots"]'),
    ];
}

/** The addresses in the sitemap, without the domain. */
function sitemapPages(): array
{
    $response = test()->get('https://goteborgkk.se/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml');

    return collect(\iterator_to_array(\simplexml_load_string($response->getContent())->url, false))
        ->map(fn ($url) => (string) $url->loc)
        ->each(fn ($url) => expect($url)->toStartWith('https://goteborgkk.se'))
        ->map(fn ($url) => \substr($url, \strlen('https://goteborgkk.se')) ?: '/')
        ->all();
}

test('every public page has a title and a description of its own', function () {
    AnnualMeeting::create(['year' => 2027, 'date' => '2027-02-13', 'time' => '10:00', 'notice_published_at' => now()]);

    $pages = collect([...SitemapController::PAGES, '/lag-sm', '/dm2026', '/dm2025', '/gm2024', '/arsmote/2027'])
        ->mapWithKeys(fn ($path) => [$path => pageInfo($path)]);

    foreach ($pages as $path => $info) {
        expect($info['title'])->toEndWith(' – Göteborg Kraftsportklubb')
            ->and($info['og:title'])->toBe($info['title'])
            ->and(\mb_strlen($info['description']))->toBeGreaterThan(80)->toBeLessThan(165)
            ->and($info['og:description'])->toBe($info['description'])
            ->and($info['canonical'])->toBe(url($path))
            ->and($info['og:url'])->toBe(url($path))
            ->and($info['robots'])->toBeNull();
    }

    expect($pages->pluck('title')->duplicates())->toBeEmpty()
        ->and($pages->pluck('description')->duplicates())->toBeEmpty();
});

test('the canonical address has no query string, and is the same for both addresses of the team championship page', function () {
    expect(pageInfo('https://goteborgkk.se/medlem?utm_source=discord')['canonical'])->toBe('https://goteborgkk.se/medlem')
        ->and(pageInfo('https://goteborgkk.se/lagsm')['canonical'])->toBe('https://goteborgkk.se/lag-sm');
});

test('a link to a member page is not replaced by the login page it is redirected to', function () {
    $this->get('/events')->assertRedirect('/login');

    expect(pageInfo('/login'))
        ->title->toBe('Göteborg Kraftsportklubb')
        ->description->toBe('Styrkelyft i Göteborg')
        ->canonical->toBeNull()
        ->{'og:url'}->toBeNull();
});

test('the sitemap lists public pages that a guest can open', function () {
    expect($pages = sitemapPages())->toContain('/', '/medlem', '/prova-pa');

    foreach ($pages as $page) {
        // /insidan and the login page also answer 200, but only pages for everyone have a canonical address.
        expect(pageInfo($page)['canonical'])->not->toBeNull();
    }
});

test('robots.txt points to the sitemap', function () {
    expect(\file_get_contents(public_path('robots.txt')))->toContain('Sitemap: https://goteborgkk.se/sitemap.xml');
});

test('screens and one-off links are kept out of search results', function (string $path) {
    expect(pageInfo($path)['robots'])->toBe('noindex');
})->with(['/slideshow', '/slides-for-screen', '/live/speaker', '/password/reset/token']);
