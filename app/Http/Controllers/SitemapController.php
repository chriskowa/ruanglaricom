<?php

namespace App\Http\Controllers;

class SitemapController extends Controller
{
    public function index()
    {
        // 1. Static Pages
        $urls = [
            ['loc' => route('home'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => route('programs.realistic'), 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => route('landing.program-lari-5k'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => route('landing.program-lari-5k-pemula'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => route('landing.program-lari-10k'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => route('tools.index'), 'priority' => '0.8', 'changefreq' => 'monthly'],
            ['loc' => route('about'), 'priority' => '0.8', 'changefreq' => 'monthly'],
            ['loc' => route('events.index'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => route('programs.index'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => route('marketplace.index'), 'priority' => '0.8', 'changefreq' => 'daily'],
            ['loc' => route('blog.index'), 'priority' => '0.8', 'changefreq' => 'daily'],
            ['loc' => route('calculator'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => route('pacer.index'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => route('run-connect.index'), 'priority' => '0.8', 'changefreq' => 'daily'],
            ['loc' => route('coaches.index'), 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => route('challenge.index'), 'priority' => '0.7', 'changefreq' => 'daily'],
            ['loc' => route('vcard.index'), 'priority' => '0.6', 'changefreq' => 'weekly'],
            ['loc' => route('eo.landing'), 'priority' => '0.8', 'changefreq' => 'monthly'],
            ['loc' => route('rekayasa-lalu-lintas-pelari'), 'priority' => '0.9', 'changefreq' => 'monthly'],
            ['loc' => route('gpx.index'), 'priority' => '0.9', 'changefreq' => 'daily'],
        ];

        // 2. Events (Published)
        // The public URL differs by event kind: directory events are served by
        // /event-lari/{slug}, while managed events live on their own /event/{slug}
        // microsite. Event::public_url already resolves that rule, so use it here
        // instead of hardcoding the listing route (which 404s for managed events).
        \App\Models\Event::published()->upcoming()->chunk(100, function ($events) use (&$urls) {
            foreach ($events as $event) {
                $urls[] = [
                    'loc' => $event->public_url,
                    'lastmod' => $event->updated_at->toIso8601String(),
                    'priority' => '0.9',
                    'changefreq' => 'weekly',
                ];
            }
        });

        // 3. Blog Articles (Published)
        \App\Models\Article::published()->chunk(100, function ($articles) use (&$urls) {
            foreach ($articles as $article) {
                $idUrl = route('blog.show', $article->slug);
                $alternates = [
                    ['hreflang' => 'id', 'href' => $idUrl],
                ];

                if (! empty($article->title_en) && ! empty($article->content_en)) {
                    $alternates[] = ['hreflang' => 'en', 'href' => $idUrl.'?lang=en'];
                }
                $alternates[] = ['hreflang' => 'x-default', 'href' => $idUrl];

                $urls[] = [
                    'loc' => $idUrl,
                    'lastmod' => $article->updated_at->toIso8601String(),
                    'priority' => '0.8',
                    'changefreq' => 'weekly',
                    'alternates' => $alternates,
                ];
            }
        });

        // 3.1 Blog Categories
        \App\Models\BlogCategory::chunk(100, function ($categories) use (&$urls) {
            foreach ($categories as $category) {
                $urls[] = [
                    'loc' => route('blog.category', $category->slug),
                    'lastmod' => $category->updated_at->toIso8601String(),
                    'priority' => '0.7',
                    'changefreq' => 'weekly',
                ];
            }
        });

        // 3.2 City Event Archives
        \App\Models\City::whereNotNull('seourl')->chunk(100, function ($cities) use (&$urls) {
            foreach ($cities as $city) {
                $urls[] = [
                    'loc' => route('events.city', $city->seourl),
                    'lastmod' => $city->updated_at->toIso8601String(),
                    'priority' => '0.8',
                    'changefreq' => 'daily',
                ];
            }
        });

        // 3.3 Category Event Archives
        $seoCategories = ['5k', '10k', 'half-marathon', 'marathon', 'trail-run', 'fun-run', 'virtual-run', 'ultra-marathon'];
        foreach ($seoCategories as $cat) {
            $urls[] = [
                'loc' => route('events.category', $cat),
                'lastmod' => now()->toIso8601String(),
                'priority' => '0.8',
                'changefreq' => 'daily',
            ];
        }

        // 4. Marketplace Products (Active)
        \App\Models\Marketplace\MarketplaceProduct::where('is_active', true)->chunk(100, function ($products) use (&$urls) {
            foreach ($products as $product) {
                $urls[] = [
                    'loc' => route('marketplace.show', $product->slug),
                    'lastmod' => $product->updated_at->toIso8601String(),
                    'priority' => '0.7',
                    'changefreq' => 'daily',
                ];
            }
        });

        // 5. Pacer City SEO Pages & Profiles
        \App\Models\City::whereHas('users.pacer')
            ->whereNotNull('seourl')
            ->chunk(100, function ($pacerCities) use (&$urls) {
                foreach ($pacerCities as $city) {
                    $urls[] = [
                        'loc' => route('pacer.city', $city->seourl),
                        'lastmod' => ($city->updated_at ?? now())->toIso8601String(),
                        'priority' => '0.8',
                        'changefreq' => 'weekly',
                    ];
                }
            });

        \App\Models\Pacer::whereNotNull('seo_slug')
            ->whereHas('user', fn ($q) => $q->where('is_pacer', true))
            ->chunk(100, function ($pacers) use (&$urls) {
                foreach ($pacers as $pacer) {
                    $urls[] = [
                        'loc' => route('pacer.show', $pacer->seo_slug),
                        'lastmod' => ($pacer->updated_at ?? now())->toIso8601String(),
                        'priority' => ($pacer->verified || $pacer->status === 'active') ? '0.7' : '0.5',
                        'changefreq' => 'weekly',
                    ];
                }
            });

        // 6. Master GPX Database Routes (Published)
        \App\Models\MasterGpx::where('is_published', true)->chunk(100, function ($gpxes) use (&$urls) {
            foreach ($gpxes as $gpx) {
                $urls[] = [
                    'loc' => route('gpx.show', $gpx->slug ?: $gpx->id),
                    'lastmod' => $gpx->updated_at ? $gpx->updated_at->toIso8601String() : now()->toIso8601String(),
                    'priority' => '0.8',
                    'changefreq' => 'weekly',
                ];
            }
        });

        return response()->view('sitemap.index', compact('urls'))
            ->header('Content-Type', 'text/xml');
    }
}
