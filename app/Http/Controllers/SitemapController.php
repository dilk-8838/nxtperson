<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/**
 * Generates a public-only XML sitemap exclusively from a configured non-localhost HTTPS origin.
 * Never exposes authenticated, admin, API, demo, or localhost URLs.
 */
class SitemapController extends Controller
{
    public function index(): Response
    {
        $base = rtrim((string) config('app.url'), '/');
        $host = strtolower((string) (parse_url($base, PHP_URL_HOST) ?: ''));

        if (! str_starts_with($base, 'https://') || in_array($host, ['', 'localhost', '127.0.0.1', '::1'], true)) {
            return response('Sitemap is disabled until a public HTTPS APP_URL is configured.', 404, [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'X-Robots-Tag' => 'noindex, nofollow',
            ]);
        }

        $publicPaths = [
            '/',
            '/about',
            '/services/it-technology',
            '/services/agriculture',
            '/services/food-packaging',
            '/products',
            '/products/it',
            '/products/food-packaging',
            '/partner-network',
            '/media',
            '/careers',
            '/contact',
            '/distributors',
            '/ecosystem',
            '/download-app',
        ];

        $urls = [];
        foreach ($publicPaths as $path) {
            $loc = htmlspecialchars($base.($path === '/' ? '/' : $path), ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $urls[] = "  <url>\n    <loc>{$loc}</loc>\n  </url>";
        }

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
            ."<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n"
            .implode("\n", $urls)."\n"
            ."</urlset>\n";

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
