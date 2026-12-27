<?php

namespace App\Support;

/**
 * Facts about the club and its competitions in the form that search engines read (schema.org, as JSON-LD). It has to say
 * the same as the page that it is on. Goes in the page's `extra` tags, see PageHead.
 */
class StructuredData
{
    private const URL = 'https://goteborgkk.se';

    private const ADDRESS = [
        '@type' => 'PostalAddress',
        'streetAddress' => 'Karl Johansgatan 152',
        'postalCode' => '414 51',
        'addressLocality' => 'Göteborg',
        'addressCountry' => 'SE',
    ];

    public static function club(): string
    {
        return self::tag('club', [
            '@type' => 'SportsClub',
            '@id' => self::URL.'/#club',
            'name' => 'Göteborg Kraftsportklubb',
            'alternateName' => 'GKK',
            'description' => 'Styrkelyftsklubb i Göteborg för både motionärer och elitaktiva.',
            'sport' => ['Styrkelyft', 'Bänkpress'],
            'foundingDate' => '1933',
            'url' => self::URL,
            'logo' => self::URL.'/img/gkk-logo.png',
            'image' => self::URL.'/img/photos/bankpress-klovare.webp',
            'email' => 'info@gkk-styrkelyft.se',
            'address' => self::ADDRESS,
            'sameAs' => ['https://www.instagram.com/goteborgkk/'],
        ]);
    }

    /** @param  string  $lastRegistration  When the registration closes, with time zone. */
    public static function provaPa(string $lastRegistration): string
    {
        return self::tag('event', [
            '@type' => 'SportsEvent',
            'name' => 'Prova på-tävling i styrkelyft',
            'description' => 'Testa att tävla i styrkelyft eller bänkpress under avslappnade former. Du behöver varken licens eller tävlingsvana.',
            'sport' => 'Styrkelyft',
            'startDate' => '2027-02-28T10:00:00+01:00',
            'endDate' => '2027-02-28T14:00:00+01:00',
            'eventStatus' => 'https://schema.org/EventScheduled',
            'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
            'url' => self::URL.'/prova-pa',
            'image' => self::URL.'/img/photos/bankpress-klovare.webp',
            'location' => [
                '@type' => 'Place',
                'name' => 'Friskis & Svettis Majorna',
                'address' => self::ADDRESS,
            ],
            'organizer' => [
                '@type' => 'SportsClub',
                '@id' => self::URL.'/#club',
                'name' => 'Göteborg Kraftsportklubb',
                'url' => self::URL,
            ],
            'offers' => [
                '@type' => 'Offer',
                'price' => 300,
                'priceCurrency' => 'SEK',
                'url' => self::URL.'/prova-pa',
                'validThrough' => $lastRegistration,
            ],
        ]);
    }

    /** @param  array<string, mixed>  $data */
    private static function tag(string $key, array $data): string
    {
        // JSON_HEX_TAG, so that no text can end the script tag.
        $json = \json_encode(['@context' => 'https://schema.org', ...$data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR);

        return "<script data-inertia=\"{$key}\" type=\"application/ld+json\">{$json}</script>";
    }
}
