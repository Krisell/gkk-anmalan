<?php

namespace App\Support;

/**
 * The tags in <head> that differ between pages. The server writes them in the HTML, so that search engines and link
 * previews see them, and Inertia replaces them on client-side visits (the serverHead option in app.js).
 */
class PageHead
{
    private const CLUB = 'Göteborg Kraftsportklubb';

    /**
     * @param  ?string  $description  Only for public pages, which then also get a canonical address. A shared link to a
     *                                member page is redirected to the login page, and link previews could then replace
     *                                the link with the login page's address.
     * @param  ?string  $canonical  For a page that is served at several addresses.
     * @param  list<string>  $extra  Other tags, as HTML.
     * @return list<string>
     */
    public static function make(
        ?string $title = null,
        ?string $description = null,
        ?string $canonical = null,
        bool $noindex = false,
        array $extra = [],
    ): array {
        $fullTitle = e($title ? "{$title} – ".self::CLUB : self::CLUB);
        $text = e($description ?? 'Styrkelyft i Göteborg');

        $tags = [
            "<title data-inertia=\"title\">{$fullTitle}</title>",
            "<meta data-inertia=\"description\" name=\"description\" content=\"{$text}\">",
            "<meta data-inertia=\"og:title\" property=\"og:title\" content=\"{$fullTitle}\">",
            "<meta data-inertia=\"og:description\" property=\"og:description\" content=\"{$text}\">",
        ];

        if ($description !== null) {
            $url = e($canonical ?? url()->current());
            $tags[] = "<link data-inertia=\"canonical\" rel=\"canonical\" href=\"{$url}\">";
            $tags[] = "<meta data-inertia=\"og:url\" property=\"og:url\" content=\"{$url}\">";
        }

        if ($noindex) {
            $tags[] = '<meta data-inertia="robots" name="robots" content="noindex">';
        }

        return [...$tags, ...$extra];
    }
}
