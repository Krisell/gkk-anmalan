<?php

namespace App\Http\Controllers;

/** Lists the pages that search engines should find, see also public/robots.txt. */
class SitemapController extends Controller
{
    /** The pages in the site's menu, and the competition that the front page links to. */
    public const PAGES = [
        '/',
        '/styrkelyft',
        '/gkk',
        '/medlem',
        '/traning',
        '/dokument',
        '/klubbrekord',
        '/prova-pa',
    ];

    public function index()
    {
        $urls = collect(self::PAGES)->map(fn ($page) => '<url><loc>'.e(url($page)).'</loc></url>')->implode("\n");

        return response(<<<XML
            <?xml version="1.0" encoding="UTF-8"?>
            <urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
            {$urls}
            </urlset>
            XML)->header('Content-Type', 'application/xml');
    }
}
