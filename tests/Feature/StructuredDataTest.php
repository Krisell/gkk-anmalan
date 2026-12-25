<?php

use Dom\HTMLDocument;

/** @return list<array<string, mixed>> */
function structuredData(string $url): array
{
    $page = HTMLDocument::createFromString(test()->get($url)->assertOk()->getContent(), LIBXML_NOERROR);

    return collect(\iterator_to_array($page->querySelectorAll('head script[type="application/ld+json"]')))
        ->map(fn ($tag) => \json_decode($tag->textContent, true, flags: JSON_THROW_ON_ERROR))
        ->all();
}

test('the landing page tells search engines about the club', function () {
    [$club] = structuredData('/');

    expect($club)->toMatchArray([
        '@context' => 'https://schema.org',
        '@type' => 'SportsClub',
        'name' => 'Göteborg Kraftsportklubb',
        'foundingDate' => '1933',
    ])->and($club['address']['streetAddress'])->toBe('Karl Johansgatan 152');

    // The same address as in the page.
    $this->get('/')->assertSee('Karl Johansgatan 152, 414 51 Göteborg');
});

test('the prova på page tells search engines when and where the competition is', function () {
    [$event] = structuredData('/prova-pa');

    expect($event['@type'])->toBe('SportsEvent')
        ->and($event['startDate'])->toBe('2027-02-28T10:00:00+01:00')
        ->and($event['location']['name'])->toBe('Friskis & Svettis Majorna')
        ->and($event['offers'])->toMatchArray(['price' => 300, 'validThrough' => '2027-02-19T23:59:59+01:00']);
});

test('the images in the structured data exist', function () {
    foreach ([...structuredData('/'), ...structuredData('/prova-pa')] as $data) {
        foreach (\array_filter([$data['image'], $data['logo'] ?? null]) as $image) {
            expect(public_path(\parse_url($image, PHP_URL_PATH)))->toBeFile();
        }
    }
});
