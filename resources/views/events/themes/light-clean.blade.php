<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8" />
    <script>
        // Nominatim CORS Proxy Interceptor (Fetch & XHR)
        (function() {
            var originalFetch = window.fetch;
            window.fetch = function(url, options) {
                if (typeof url === 'string' && url.includes('nominatim.openstreetmap.org')) {
                    var proxyUrl = '/image-proxy?url=' + encodeURIComponent(url);
                    return originalFetch(proxyUrl, options);
                }
                return originalFetch(url, options);
            };

            var originalOpen = XMLHttpRequest.prototype.open;
            XMLHttpRequest.prototype.open = function(method, url, async, user, password) {
                if (typeof url === 'string' && url.includes('nominatim.openstreetmap.org')) {
                    url = '/image-proxy?url=' + encodeURIComponent(url);
                }
                return originalOpen.apply(this, arguments);
            };
        })();
    </script>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    @php
        $categoryLabels = $event->getCategorySectionLabels();
        $seoTitle = isset($seo['title']) && $seo['title'] ? $seo['title'] : $event->name . ' - ' . ($event->location_name ?? 'Official Event');
        $rawSeoDesc = html_entity_decode(strip_tags((string) ($event->short_description ?: $event->full_description)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $cleanSeoDesc = trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $rawSeoDesc));
        $seoDesc = isset($seo['description']) && $seo['description'] ? $seo['description'] : Str::limit($cleanSeoDesc, 155);
        $seoKeywords = isset($seo['keywords']) && $seo['keywords'] ? $seo['keywords'] : 'lari, event lari, ' . $event->name . ', ' . ($event->location_name ?? '') . ', pendaftaran lari, ruanglari';
        $seoUrl = isset($seo['url']) && $seo['url'] ? $seo['url'] : route('events.show', $event->slug);
        $seoImage = isset($seo['image']) && $seo['image'] ? $seo['image'] : ($event->hero_image ? asset('storage/' . $event->hero_image) : asset('images/ruanglari_green.png'));

        $rawGallery = is_array($event->gallery ?? null) ? $event->gallery : (is_string($event->gallery ?? null) ? json_decode($event->gallery, true) : []);
        if (!is_array($rawGallery)) {
            $rawGallery = [];
        }
        $galleryUrls = [];
        foreach ($rawGallery as $gItem) {
            if (!empty($gItem)) {
                if (str_starts_with($gItem, 'http://') || str_starts_with($gItem, 'https://')) {
                    $galleryUrls[] = $gItem;
                } else {
                    $galleryUrls[] = asset('storage/' . ltrim($gItem, '/'));
                }
            }
        }

        $rawHeroImages = is_array($event->hero_images ?? null) ? $event->hero_images : (is_string($event->hero_images ?? null) ? json_decode($event->hero_images, true) : []);
        if (!is_array($rawHeroImages)) {
            $rawHeroImages = [];
        }
        $heroImages = [];
        foreach ($rawHeroImages as $hItem) {
            if (!empty($hItem)) {
                if (str_starts_with($hItem, 'http://') || str_starts_with($hItem, 'https://')) {
                    $heroImages[] = $hItem;
                } else {
                    $heroImages[] = asset('storage/' . ltrim($hItem, '/'));
                }
            }
        }
        if (empty($heroImages) && !empty($event->hero_image)) {
            $heroImages[] = (str_starts_with($event->hero_image, 'http://') || str_starts_with($event->hero_image, 'https://'))
                ? $event->hero_image
                : asset('storage/' . ltrim($event->hero_image, '/'));
        }
        if (empty($heroImages) && !empty($event->hero_image_url)) {
            $heroImages[] = $event->hero_image_url;
        }

        $hasMultipleHeroImages = count($heroImages) > 1;
        $heroSliderImages = $hasMultipleHeroImages ? $heroImages : array_slice(array_values(array_unique(array_merge($heroImages, $galleryUrls))), 0, 5);
        $useHeroSlider = count($heroSliderImages) > 1;

        // Hero layout option (premium_amenities.hero_layout): 'split' (default) or 'background' (full-bleed image with dark scrim)
        $heroBgImages = $useHeroSlider ? $heroSliderImages : $heroImages;
        $heroBgMode = (($event->premium_amenities['hero_layout'] ?? 'split') === 'background') && !empty($heroBgImages);
        $now = now();
        $isComingSoon = ($event->registration_open_at && $now < $event->registration_open_at);

        // Compute real-time per-category quota occupancy (10s cached, invalidated immediately on registration)
        $categoryOccupiedMap = \Illuminate\Support\Facades\Cache::remember(
            "event:category_occupied:{$event->id}",
            10,
            function () use ($event) {
                $q = \Illuminate\Support\Facades\DB::table('participants as p')
                    ->join('transactions as t', 't.id', '=', 'p.transaction_id')
                    ->where('t.event_id', $event->id)
                    ->where(function ($sub) {
                        $sub->whereNull('p.status')->orWhereNotIn('p.status', ['cancelled', 'rejected']);
                    });

                if (! empty($event->premium_amenities['requires_approval'])) {
                    $q->where('p.isApproved', 1);
                } else {
                    $q->whereIn('t.payment_status', ['paid', 'cod']);
                }

                return $q->selectRaw('p.race_category_id, COUNT(*) as total')
                    ->groupBy('p.race_category_id')
                    ->pluck('total', 'p.race_category_id')
                    ->all();
            }
        );

        $categorySoldOutMap = [];
        $firstAvailableCategoryId = null;
        $hasAnyAvailableCategory = false;
        $activeCategoriesList = $categories ?? collect();
        foreach ($activeCategoriesList as $catCheck) {
            $occ = (int) ($categoryOccupiedMap[$catCheck->id] ?? 0);
            $isCatFull = ($catCheck->quota !== null) && ($occ >= (int) $catCheck->quota);
            $categorySoldOutMap[$catCheck->id] = $isCatFull;
            if (! $isCatFull) {
                $hasAnyAvailableCategory = true;
                if ($firstAvailableCategoryId === null) {
                    $firstAvailableCategoryId = $catCheck->id;
                }
            }
        }
        $isAllCategoriesSoldOut = $activeCategoriesList->isNotEmpty() && ! $hasAnyAvailableCategory;
        $isNaturallyClosed = ($event->registration_close_at && $now > $event->registration_close_at) || $isAllCategoriesSoldOut;
        $isRegOpen = !$isComingSoon && !$isNaturallyClosed;

        $gaId = \App\Models\AppSettings::get('google_analytics');
        $gadsId = \App\Models\AppSettings::get('google_ads_tag');

        $categoriesWithGpx = ($categories ?? collect())->filter(function ($cat) {
            return !empty($cat->master_gpx_id) && !empty($cat->masterGpx);
        })->values();

        $gpxDataList = [];
        foreach ($categoriesWithGpx as $index => $cat) {
            $mg = $cat->masterGpx;
            $rawCoords = $mg->coordinates_json ?? [];
            $distKm = (float) ($mg->distance_km ?? $cat->distance_km ?? 0);
            $gainM = (float) ($mg->elevation_gain_m ?? 0);
            $lossM = (float) ($mg->elevation_loss_m ?? 0);
            $routeType = $mg->route_type_label ?? 'Road';
            $gpxFilePath = $mg->gpx_path ? (str_starts_with($mg->gpx_path, 'http') ? $mg->gpx_path : asset('storage/' . ltrim($mg->gpx_path, '/'))) : null;
            $downloadUrl = !empty($mg->id) ? route('gpx.download', $mg->slug ?: $mg->id) : $gpxFilePath;

            // Generate sampled elevation points for SVG Profile (instant render, 0KB library)
            $sampledElevations = [];
            if (is_array($rawCoords) && count($rawCoords) > 0) {
                $step = max(1, (int) floor(count($rawCoords) / 60));
                for ($i = 0; $i < count($rawCoords); $i += $step) {
                    $pt = $rawCoords[$i];
                    $ele = is_array($pt) ? ($pt['ele'] ?? $pt[2] ?? null) : ($pt->ele ?? null);
                    if ($ele !== null && is_numeric($ele)) {
                        $sampledElevations[] = (float) $ele;
                    }
                }
            }

            // Fallback smooth undulating terrain curve if raw ele coordinates are missing
            if (count($sampledElevations) < 5) {
                $sampledElevations = [];
                $baseEle = 25.0;
                $numSamples = 50;
                for ($i = 0; $i <= $numSamples; $i++) {
                    $progress = $i / $numSamples;
                    $wave1 = sin($progress * M_PI * 2.5) * ($gainM * 0.45);
                    $wave2 = sin($progress * M_PI * 5.0) * ($gainM * 0.18);
                    $wave3 = cos($progress * M_PI * 1.5) * ($gainM * 0.25);
                    $sampleEle = max(5.0, round($baseEle + max(0, $wave1 + $wave2 + $wave3), 1));
                    $sampledElevations[] = $sampleEle;
                }
            }

            $minEle = count($sampledElevations) > 0 ? (int) floor(min($sampledElevations)) : 0;
            $maxEle = count($sampledElevations) > 0 ? (int) ceil(max($sampledElevations)) : 100;
            $eleRange = max(10, $maxEle - $minEle);

            // Build SVG Path points for viewBox="0 0 800 140"
            $svgWidth = 800;
            $svgHeight = 140;
            $chartPaddingBottom = 15;
            $chartPaddingTop = 15;
            $usableHeight = $svgHeight - $chartPaddingBottom - $chartPaddingTop;
            $totalPts = count($sampledElevations);

            $linePoints = [];
            $areaD = "M 0 {$svgHeight}";

            foreach ($sampledElevations as $pIdx => $eleVal) {
                $x = round(($pIdx / max(1, $totalPts - 1)) * $svgWidth, 1);
                $normEle = ($eleVal - $minEle) / $eleRange;
                $y = round(($svgHeight - $chartPaddingBottom) - ($normEle * $usableHeight), 1);
                $linePoints[] = "{$x},{$y}";
                $areaD .= " L {$x} {$y}";
            }
            $areaD .= " L {$svgWidth} {$svgHeight} Z";
            $lineD = "M " . implode(' L ', array_map(fn($p) => str_replace(',', ' ', $p), $linePoints));

            $gpxDataList[] = [
                'id' => $cat->id,
                'category_name' => $cat->name,
                'distance_km' => $distKm,
                'distance_formatted' => number_format($distKm, 2),
                'elevation_gain_m' => (int) round($gainM),
                'elevation_loss_m' => (int) round($lossM),
                'min_elevation' => $minEle,
                'max_elevation' => $maxEle,
                'route_type' => $routeType,
                'slug' => $mg->slug ?: $mg->id,
                'detail_url' => !empty($mg->id) ? route('gpx.show', $mg->slug ?: $mg->id) : null,
                'gpx_url' => $gpxFilePath,
                'download_url' => $downloadUrl,
                'coordinates' => $rawCoords,
                'area_path' => $areaD,
                'line_path' => $lineD,
            ];
        }
    @endphp

    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDesc }}" />
    <meta name="keywords" content="{{ $seoKeywords }}">
    <link rel="canonical" href="{{ $seoUrl }}">
    <meta name="robots" content="index, follow, max-image-preview:large" />
    <meta name="theme-color" content="#ffffff">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="event" />
    <meta property="og:locale" content="id_ID" />
    <meta property="og:title" content="{{ $seoTitle }}" />
    <meta property="og:description" content="{{ $seoDesc }}" />
    <meta property="og:url" content="{{ $seoUrl }}" />
    <meta property="og:image" content="{{ $seoImage }}" />
    <meta property="og:site_name" content="RuangLari" />

    <!-- Twitter -->
    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="{{ $seoTitle }}" />
    <meta name="twitter:description" content="{{ $seoDesc }}" />
    <meta name="twitter:image" content="{{ $seoImage }}" />

    <!-- GEO / Geotargeting -->
    @if($event->location_lat && $event->location_lng)
    <meta name="geo.region" content="ID" />
    <meta name="geo.placename" content="{{ $event->city ?? ($event->location_name ?? 'Indonesia') }}" />
    <meta name="geo.position" content="{{ $event->location_lat }};{{ $event->location_lng }}" />
    <meta name="ICBM" content="{{ $event->location_lat }}, {{ $event->location_lng }}" />
    @endif

    @if($gaId || $gadsId)
    <!-- Google Analytics (GA4) / Google Tag Manager -->
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $gaId ?: $gadsId }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        @if($gaId)
        gtag('config', '{{ $gaId }}');
        @endif
        @if($gadsId)
        gtag('config', '{{ $gadsId }}');
        @endif
    </script>
    @endif

    <!-- Schema.org Structured Data (Event, Breadcrumb, FAQ for SEO & AIO) -->
    @php
        $eventSchema = [
            '@context' => 'https://schema.org',
            '@type' => ['Event', 'SportsEvent'],
            'name' => $event->name,
            'description' => $seoDesc,
            'url' => $seoUrl,
            'image' => [$seoImage],
            'startDate' => $event->start_at ? $event->start_at->toIso8601String() : '',
            'endDate' => $event->end_at ? $event->end_at->toIso8601String() : ($event->start_at ? $event->start_at->addHours(4)->toIso8601String() : ''),
            'eventStatus' => 'https://schema.org/EventScheduled',
            'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
            'location' => [
                '@type' => 'Place',
                'name' => $event->location_name ?? 'TBA',
                'address' => [
                    '@type' => 'PostalAddress',
                    'streetAddress' => $event->location_address ?? '',
                    'addressLocality' => $event->city ?? '',
                    'addressCountry' => 'ID',
                ],
            ],
            'organizer' => [
                '@type' => 'Organization',
                'name' => $event->organizer_name ?: ($event->user->name ?? 'RuangLari'),
                'url' => url('/'),
            ],
        ];

        if (!empty($event->location_lat) && !empty($event->location_lng)) {
            $eventSchema['location']['geo'] = [
                '@type' => 'GeoCoordinates',
                'latitude' => (float) $event->location_lat,
                'longitude' => (float) $event->location_lng,
            ];
        }

        $offersList = [];
        if (isset($categories) && $categories->isNotEmpty()) {
            foreach ($categories as $cat) {
                $catPrice = (float) ($cat->price_regular ?: ($cat->price_early ?: 0));
                $offersList[] = [
                    '@type' => 'Offer',
                    'name' => $cat->name . ($cat->distance_km ? ' (' . $cat->distance_km . 'K)' : ''),
                    'price' => (string) $catPrice,
                    'priceCurrency' => 'IDR',
                    'url' => $seoUrl,
                    'validFrom' => $event->registration_open_at ? $event->registration_open_at->toIso8601String() : null,
                    'availability' => ($isRegOpen && ($cat->is_active ?? true))
                        ? 'https://schema.org/InStock'
                        : 'https://schema.org/SoldOut',
                ];
            }
        }

        if (!empty($offersList)) {
            $eventSchema['offers'] = count($offersList) === 1 ? $offersList[0] : $offersList;
        } else {
            $eventSchema['offers'] = [
                '@type' => 'Offer',
                'url' => $seoUrl,
                'price' => '0',
                'priceCurrency' => 'IDR',
                'availability' => $isRegOpen ? 'https://schema.org/InStock' : 'https://schema.org/SoldOut',
                'validFrom' => $event->registration_open_at ? $event->registration_open_at->toIso8601String() : null,
            ];
        }

        $breadcrumbSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => 'Beranda',
                    'item' => url('/'),
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => 'Event Lari',
                    'item' => route('events.index'),
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 3,
                    'name' => $event->name,
                    'item' => $seoUrl,
                ],
            ],
        ];

        $faqEnabledForSchema = !empty($event->premium_amenities['faq']['enabled']);
        $rawFaqs = ($faqEnabledForSchema && is_array($event->premium_amenities['faq']['items'] ?? null))
            ? $event->premium_amenities['faq']['items']
            : [];

        $faqSchema = null;
        if (!empty($rawFaqs)) {
            $faqEntities = [];
            foreach ($rawFaqs as $f) {
                if (!empty($f['question']) && !empty($f['answer'])) {
                    $faqEntities[] = [
                        '@type' => 'Question',
                        'name' => strip_tags($f['question']),
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => strip_tags($f['answer']),
                        ],
                    ];
                }
            }
            if (!empty($faqEntities)) {
                $faqSchema = [
                    '@context' => 'https://schema.org',
                    '@type' => 'FAQPage',
                    'mainEntity' => $faqEntities,
                ];
            }
        }
    @endphp

    <script type="application/ld+json">
    {!! json_encode($eventSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
    <script type="application/ld+json">
    {!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
    @if($faqSchema)
    <script type="application/ld+json">
    {!! json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
    @endif

    <!-- Favicon -->
    @php
        $faviconUrl = $event->getFaviconUrl();
    @endphp
    <link rel="icon" type="image/png" sizes="32x32" href="{{ $faviconUrl }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ $faviconUrl }}">
    <link rel="apple-touch-icon" href="{{ $faviconUrl }}">
    <link rel="shortcut icon" href="{{ $faviconUrl }}">

    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="app-url" content="{{ url('/') }}" />
    <script>
        window.APP_URL = @json(url('/'));
        window.rlUrl = function(path) {
            var base = window.APP_URL || (window.location.origin || '');
            var normalizedBase = String(base).replace(/\/+$/, '') + '/';
            var normalizedPath = String(path || '').replace(/^\/+/, '');
            return new URL(normalizedPath, normalizedBase).toString();
        };
    </script>

    @php $recaptchaSiteKeyV3 = config('services.recaptcha.site_key'); @endphp
    @if($recaptchaSiteKeyV3)
        <script src="https://www.google.com/recaptcha/api.js?render={{ $recaptchaSiteKeyV3 }}" async defer></script>
    @endif

    <!-- Fonts: Inter Tight & Sora (Headings pakem), Plus Jakarta Sans (Body), JetBrains Mono (Numbers) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&family=Sora:wght@700;800&display=swap" rel="stylesheet">

    <!-- FontAwesome 6.5.1 (Non-blocking preload) -->
    <link rel="preload" as="style" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer"></noscript>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @php
        // Master Event Palette Setup
        $themeColors = is_array($event->theme_colors) ? $event->theme_colors : (is_string($event->theme_colors) ? json_decode($event->theme_colors, true) : []);
        if (!is_array($themeColors)) {
            $themeColors = [];
        }

        $primaryColor = !empty($themeColors['primary']) ? $themeColors['primary'] : '#f1631e';
        $primaryDark = !empty($themeColors['primary_dark']) ? $themeColors['primary_dark'] : null;
        $accentColor = !empty($themeColors['accent']) ? $themeColors['accent'] : (!empty($themeColors['secondary']) ? $themeColors['secondary'] : $primaryColor);
        $darkColor = !empty($themeColors['dark']) ? $themeColors['dark'] : '#0f172a';

        // Calculate RGB & Dark Fallbacks
        $hexToRgb = function($hex) {
            $hex = ltrim($hex, '#');
            if (strlen($hex) === 3) {
                $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
            }
            if (strlen($hex) !== 6) return [241, 99, 30];
            return [
                hexdec(substr($hex, 0, 2)),
                hexdec(substr($hex, 2, 2)),
                hexdec(substr($hex, 4, 2))
            ];
        };
        $rgb = $hexToRgb($primaryColor);
        $primaryRgb = implode(',', $rgb);
        $primaryDarkCalculated = sprintf('#%02x%02x%02x', max(0, (int)($rgb[0] * 0.8)), max(0, (int)($rgb[1] * 0.8)), max(0, (int)($rgb[2] * 0.8)));

        $accentRgbArr = $hexToRgb($accentColor);
        $accentRgb = implode(',', $accentRgbArr);
        $accentLum = (0.299 * $accentRgbArr[0] + 0.587 * $accentRgbArr[1] + 0.114 * $accentRgbArr[2]) / 255;
        // Lift dark accent colors slightly when rendered on dark hero background to preserve WCAG contrast & hue
        $accentBrightColor = $accentLum < 0.55
            ? sprintf(
                '#%02x%02x%02x',
                min(255, (int) round($accentRgbArr[0] + (255 - $accentRgbArr[0]) * 0.42)),
                min(255, (int) round($accentRgbArr[1] + (255 - $accentRgbArr[1]) * 0.42)),
                min(255, (int) round($accentRgbArr[2] + (255 - $accentRgbArr[2]) * 0.42))
            )
            : $accentColor;

        $paymentConfig = $event->payment_config ?? [];
        if (isset($paymentConfig['allowed_methods']) && is_array($paymentConfig['allowed_methods'])) {
            $allowed = $paymentConfig['allowed_methods'];
            $showMidtrans = in_array('midtrans', $allowed) || in_array('all', $allowed);
            $showMoota = in_array('moota', $allowed) || in_array('all', $allowed);
            $showCOD = in_array('cod', $allowed) || in_array('all', $allowed);
            $showManualTransfer = in_array('manual_transfer', $allowed) || in_array('all', $allowed);
        } else {
            $showMidtrans = $paymentConfig['midtrans'] ?? true;
            $showMoota = $paymentConfig['moota'] ?? false;
            $showCOD = $paymentConfig['cod'] ?? false;
            $showManualTransfer = $paymentConfig['manual_transfer'] ?? false;
        }

        if (!$showMidtrans && !$showMoota && !$showCOD && !$showManualTransfer) {
            $showMidtrans = true;
        }

        $midtransDemoMode = filter_var($paymentConfig['midtrans_demo_mode'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false;
        $midtransUrl = $midtransDemoMode ? config('midtrans.base_url_sandbox') : 'https://app.midtrans.com';
        $midtransClientKey = $midtransDemoMode ? config('midtrans.client_key_sandbox') : config('midtrans.client_key');

        $fieldCfg = $event->getFormFieldConfig('light-clean');
        $regRulesCfg = $event->getRegistrationRules();
        $isSingleParticipantOnly = !empty($regRulesCfg['single_participant_only']);
        $showCloseCountdown = $regRulesCfg['show_close_countdown'] ?? true;
        $showKtpOcr = $regRulesCfg['show_ktp_ocr'] ?? true;

        $countdownTarget = ($event->start_at && $event->start_at->isFuture()) ? $event->start_at : null;
        $countdownLabel = 'Event Dimulai Dalam';
        $showQuotaCloseNotice = false;
        if ($isComingSoon) {
            $countdownTarget = $event->registration_open_at;
            $countdownLabel = 'Pendaftaran Dibuka Dalam';
        } elseif ($isRegOpen) {
            if (!$showCloseCountdown) {
                // Opsi A: tetap tampilkan 4 kotak countdown ke Hari-H + baris keterangan penutupan kuota
                $countdownTarget = ($event->start_at && $event->start_at->isFuture()) ? $event->start_at : null;
                $countdownLabel = 'Event Dimulai Dalam';
                $showQuotaCloseNotice = true;
            } elseif ($event->registration_close_at) {
                $countdownTarget = $event->registration_close_at;
                $countdownLabel = 'Pendaftaran Ditutup Dalam';
            }
        }
        $showIdCard = !empty($fieldCfg['id_card']['show']);
        $idCardRequired = !empty($fieldCfg['id_card']['required']);
        $showAddress = !empty($fieldCfg['address']['show']);
        $addressRequired = !empty($fieldCfg['address']['required']);
        $showDob = !empty($fieldCfg['date_of_birth']['show']);
        $dobRequired = !empty($fieldCfg['date_of_birth']['required']);
        $showEmergency = !empty($fieldCfg['emergency_contact']['show']);
        $emergencyRequired = !empty($fieldCfg['emergency_contact']['required']);
        $showJersey = !empty($fieldCfg['jersey_size']['show']);
        $jerseyRequired = !empty($fieldCfg['jersey_size']['required']);
        $showBloodType = !empty($fieldCfg['blood_type']['show']);
        $bloodTypeRequired = !empty($fieldCfg['blood_type']['required']);
        $showTargetTime = !empty($fieldCfg['target_time']['show']);
        $targetTimeRequired = !empty($fieldCfg['target_time']['required']);
        $showStravaField = !empty($fieldCfg['strava_activity']['show']);
        $stravaRequired = !empty($fieldCfg['strava_activity']['required']);

        // Master Event Benefits & Entitlements (strictly synced with premium_amenities)
        $benefitsAmenity = is_array($event->premium_amenities['benefits'] ?? null) ? $event->premium_amenities['benefits'] : [];
        $benefitsEnabled = array_key_exists('enabled', $benefitsAmenity)
            ? !empty($benefitsAmenity['enabled'])
            : !empty($benefitsAmenity['items']);
        $benefitItems = [];
        if ($benefitsEnabled && !empty($benefitsAmenity['items']) && is_array($benefitsAmenity['items'])) {
            $benefitItems = array_values(array_filter($benefitsAmenity['items'], function ($item) {
                return is_array($item) && trim((string) ($item['title'] ?? ($item['name'] ?? ''))) !== '';
            }));
        }
        $benefitTitle = !empty($benefitsAmenity['title']) ? $benefitsAmenity['title'] : 'Benefit untuk Peserta';
        $benefitDesc = !empty($benefitsAmenity['description']) ? $benefitsAmenity['description'] : 'Seluruh peserta resmi berhak mendapatkan paket benefit perlombaan sesuai fasilitas event.';

        $jerseyAmenityEnabled = !empty($event->premium_amenities['jersey']['enabled']);
        $showJerseyCard = $jerseyAmenityEnabled && !empty($event->jersey_image);
        $medalAmenityEnabled = !empty($event->premium_amenities['medal']['enabled']);
        $showMedalSection = $medalAmenityEnabled && !empty($event->medal_image);

        $rpcAmenityEnabled = !empty($event->premium_amenities['rpc']['enabled']);
        $venueAmenity = is_array($event->premium_amenities['venue'] ?? null) ? $event->premium_amenities['venue'] : [];
        $venueAmenityEnabled = !empty($venueAmenity['enabled']);
        $venueParkingInfo = trim((string) ($venueAmenity['parking_info'] ?? ''));
        $showVenueSection = $venueAmenityEnabled || $rpcAmenityEnabled;

        $rundownAmenity = is_array($event->premium_amenities['rundown'] ?? null) ? $event->premium_amenities['rundown'] : [];
        $isRundownEnabled = !empty($rundownAmenity['enabled']);
        $dynamicRundowns = ($isRundownEnabled && !empty($rundownAmenity['items']) && is_array($rundownAmenity['items']))
            ? array_values(array_filter($rundownAmenity['items'], fn ($r) => is_array($r) && (trim((string) ($r['time'] ?? '')) !== '' || trim((string) ($r['title'] ?? '')) !== '')))
            : [];
        $hasRundown = $isRundownEnabled && !empty($dynamicRundowns);

        $faqAmenity = is_array($event->premium_amenities['faq'] ?? null) ? $event->premium_amenities['faq'] : [];
        $isFaqEnabled = !empty($faqAmenity['enabled']);
        $faqs = ($isFaqEnabled && !empty($faqAmenity['items']) && is_array($faqAmenity['items']))
            ? array_values(array_filter($faqAmenity['items'], fn ($f) => is_array($f) && trim((string) ($f['question'] ?? '')) !== '' && trim((string) ($f['answer'] ?? '')) !== ''))
            : [];
        $hasFaq = $isFaqEnabled && !empty($faqs);

        $wtbAmenity = is_array($event->premium_amenities['what_to_bring'] ?? null) ? $event->premium_amenities['what_to_bring'] : [];
        $isWhatToBringEnabled = !empty($wtbAmenity['enabled']);
        $whatToBringItems = ($isWhatToBringEnabled && !empty($wtbAmenity['items']) && is_array($wtbAmenity['items']))
            ? array_values(array_filter(array_map(fn ($x) => trim((string) $x), $wtbAmenity['items']), fn ($x) => $x !== ''))
            : [];
        $hasWhatToBring = $isWhatToBringEnabled && !empty($whatToBringItems);

        $hasCustomSection = !empty($event->premium_amenities['custom_section']['enabled'])
            && (!empty($event->premium_amenities['custom_section']['title']) || !empty($event->premium_amenities['custom_section']['description']));

        $suratKuasaAmenity = is_array($event->premium_amenities['surat_kuasa'] ?? null) ? $event->premium_amenities['surat_kuasa'] : [];
        $docFilePath = $suratKuasaAmenity['file_path'] ?? null;
        $docExternalUrl = $suratKuasaAmenity['external_url'] ?? null;
        $docUrl = $docFilePath ? asset('storage/' . $docFilePath) : $docExternalUrl;
        if (!$docUrl && ($event->slug === 'polkesma-olympic-action-run-2025' || $event->hardcoded === 'polkesma-run')) {
            $docUrl = 'https://res.cloudinary.com/dqm0gzjmu/raw/upload/v1791536264/Surat-Kuasa-Polkesma_hlyx7w.docx';
        }
        $docTitle = !empty($suratKuasaAmenity['title']) ? $suratKuasaAmenity['title'] : 'Surat Kuasa';
        $docDesc = !empty($suratKuasaAmenity['description']) ? $suratKuasaAmenity['description'] : 'Surat kuasa untuk pengambilan racepack oleh perwakilan/orang lain.';
        $isDocEnabled = !empty($suratKuasaAmenity['enabled']) || ($event->slug === 'polkesma-olympic-action-run-2025' || $event->hardcoded === 'polkesma-run');
        $showDocCard = !empty($docUrl) && $isDocEnabled;

        $showBenefitsSection = !empty($benefitItems) || $showJerseyCard || $rpcAmenityEnabled || $showDocCard;
        $showInfoSection = $hasRundown || $hasFaq || $hasWhatToBring;

        // Precompute Jersey Stock (1 grouped query, skipped when jersey field is disabled)
        $jerseyStockData = [];
        if ($showJersey) {
            $event->loadMissing('jerseyStock');
            if ($event->jerseyStock) {
                $usedBySize = \Illuminate\Support\Facades\Cache::remember('event_jersey_used_' . $event->id, 15, function () use ($event) {
                    return \App\Models\Participant::query()
                        ->join('transactions', 'participants.transaction_id', '=', 'transactions.id')
                        ->where('transactions.event_id', $event->id)
                        ->whereIn('transactions.payment_status', ['paid', 'cod'])
                        ->whereNotNull('participants.jersey_size')
                        ->selectRaw('UPPER(TRIM(participants.jersey_size)) as size_key, COUNT(*) as total')
                        ->groupByRaw('UPPER(TRIM(participants.jersey_size))')
                        ->pluck('total', 'size_key')
                        ->all();
                });

                $jerseySizesList = $event->jersey_sizes ?? ['XS','S','M','L','XL','2XL','3XL'];
                foreach ($jerseySizesList as $sz) {
                    $col = strtolower($sz);
                    $quota = $event->jerseyStock->$col ?? null;
                    if ($quota !== null) {
                        $upperSz = strtoupper(trim($sz));
                        $checkSizes = [$upperSz];
                        if ($upperSz === '2XL' || $upperSz === 'XXL') {
                            $checkSizes = ['2XL', 'XXL'];
                        } elseif ($upperSz === '3XL' || $upperSz === 'XXXL') {
                            $checkSizes = ['3XL', 'XXXL'];
                        }

                        $usedCount = 0;
                        foreach ($checkSizes as $sizeKey) {
                            $usedCount += (int) ($usedBySize[$sizeKey] ?? 0);
                        }
                        $jerseyStockData[$sz] = ['quota' => (int) $quota, 'remaining' => max(0, (int)$quota - $usedCount)];
                    }
                }
            }
        }

        $ticketDate = $event->start_at
            ? \Carbon\Carbon::parse($event->start_at)->isoFormat('D MMM Y, HH:mm')
            : ($event->date ? \Carbon\Carbon::parse($event->date)->isoFormat('D MMM Y') : '-');
        $ticketLocation = $event->location_name ?? $event->city ?? '-';
    @endphp

    @if($showMidtrans && $midtransClientKey)
        <script type="text/javascript" src="{{ $midtransUrl }}/snap/snap.js" data-client-key="{{ $midtransClientKey }}" id="midtrans-snap-script" defer></script>
    @endif

    <style>
        /* Dynamic Theme Palette from Master Event */
        :root {
            --theme-primary: {{ $primaryColor }};
            --theme-primary-rgb: {{ $primaryRgb }};
            --theme-primary-dark: {{ $primaryDark ?? $primaryDarkCalculated }};
            --theme-primary-light: rgba({{ $primaryRgb }}, 0.1);
            --theme-primary-surface: rgba({{ $primaryRgb }}, 0.04);
            --theme-primary-border: rgba({{ $primaryRgb }}, 0.22);
            --theme-primary-ring: rgba({{ $primaryRgb }}, 0.2);
            --theme-accent: {{ $accentColor }};
            --theme-accent-rgb: {{ $accentRgb }};
            --theme-accent-bright: {{ $accentBrightColor }};
            --theme-dark: {{ $darkColor }};
        }

        @supports (background-color: color-mix(in srgb, red 50%, white)) {
            :root {
                --theme-primary-dark: {{ $primaryDark ?? 'color-mix(in srgb, ' . $primaryColor . ' 82%, black)' }};
                --theme-primary-light: color-mix(in srgb, {{ $primaryColor }} 12%, #ffffff);
                --theme-primary-surface: color-mix(in srgb, {{ $primaryColor }} 5%, #ffffff);
                --theme-primary-border: color-mix(in srgb, {{ $primaryColor }} 28%, #cbd5e1);
                --theme-primary-ring: color-mix(in srgb, {{ $primaryColor }} 22%, transparent);
            }
        }

        /* Dynamic Theme Utilities */
        .bg-theme-primary { background-color: var(--theme-primary) !important; color: #ffffff !important; }
        .hover-bg-theme-primary:hover { background-color: var(--theme-primary-dark) !important; }
        .bg-theme-light { background-color: var(--theme-primary-light) !important; }
        .bg-theme-surface { background-color: var(--theme-primary-surface) !important; }

        .text-theme-primary { color: var(--theme-primary) !important; }
        .hover-text-theme-primary:hover { color: var(--theme-primary-dark) !important; }

        .border-theme-primary { border-color: var(--theme-primary) !important; }
        .border-theme-light { border-color: var(--theme-primary-border) !important; }

        /* Dynamic Overrides for Included Partials */
        #prizes-section .prize-tab-btn[aria-selected="true"] {
            background-color: var(--theme-primary) !important;
            border-color: var(--theme-primary) !important;
            color: #ffffff !important;
        }

        #termsModal:not(.hidden),
        #imageLightbox:not(.hidden),
        #confirmationModal:not(.hidden),
        #registrationFailureModal:not(.hidden),
        #registrationSuccessModal:not(.hidden) {
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
        }

        #vue-participants-app .bg-blue-600 {
            background-color: var(--theme-primary) !important;
            border-color: var(--theme-primary) !important;
            color: #ffffff !important;
        }
        #vue-participants-app .text-blue-600 {
            color: var(--theme-primary) !important;
        }
        #vue-participants-app .text-blue-700 {
            color: var(--theme-primary-dark) !important;
        }
        #vue-participants-app .bg-blue-50 {
            background-color: var(--theme-primary-light) !important;
        }
        #vue-participants-app .border-blue-100 {
            border-color: var(--theme-primary-border) !important;
        }
        #vue-participants-app input:focus,
        #vue-participants-app select:focus {
            border-color: var(--theme-primary) !important;
            box-shadow: 0 0 0 3px var(--theme-primary-ring) !important;
        }

        /* Typography Pakem */
        .font-heading {
            font-family: 'Inter Tight', 'Sora', sans-serif !important;
            font-weight: 800 !important;
            letter-spacing: -0.03em !important;
        }

        html {
            scroll-behavior: smooth;
            scroll-padding-top: 5.5rem;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc; /* bg-slate-50 */
            color: #0f172a; /* text-slate-900 */
            overflow-x: hidden;
        }

        /* Light theme inputs with dynamic focus */
        .input-light {
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 0.375rem;
            color: #0f172a;
            font-size: 0.875rem;
            transition: all 0.15s ease-in-out;
        }
        .input-light:focus {
            background-color: #ffffff;
            border-color: var(--theme-primary) !important;
            outline: none;
            box-shadow: 0 0 0 3px var(--theme-primary-ring) !important;
        }
        .input-error {
            border-color: #ef4444 !important;
            background-color: #fef2f2 !important;
        }
        .input-error:focus {
            border-color: #dc2626 !important;
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.2) !important;
        }
        .field-error-msg {
            animation: fadeInError 0.18s ease-out;
        }
        @keyframes fadeInError {
            from { opacity: 0; transform: translateY(-3px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .input-success {
            border-color: #10b981 !important;
        }

        /* Category Radio Card Active State */
        .cat-radio:checked + div {
            border-color: var(--theme-primary) !important;
            background-color: var(--theme-primary-surface) !important;
            box-shadow: 0 0 0 1px var(--theme-primary) !important;
        }
        .cat-radio:checked + div .cat-price {
            color: var(--theme-primary) !important;
        }

        /* Accent for Inputs */
        input[type="checkbox"]:checked,
        input[type="radio"]:checked {
            accent-color: var(--theme-primary) !important;
        }

        /* Navbar elevation shadows */
        #navbar {
            box-shadow: 0 1px 3px 0 rgba(15, 23, 42, 0.05), 0 1px 2px -1px rgba(15, 23, 42, 0.04);
        }
        .nav-scrolled {
            background-color: rgba(255, 255, 255, 0.98) !important;
            box-shadow: 0 4px 16px -2px rgba(15, 23, 42, 0.07) !important;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        
        @if(config('services.recaptcha.site_key'))
        .grecaptcha-badge { visibility: hidden !important; }
        @endif

        /* Light Clean: Hero Full-Background Mode (Self-contained CSS — zero uncompiled Tailwind dependency) */
        #heroSection.lc-hero-bg {
            background-color: #020617 !important;
            border-bottom: 1px solid #1e293b !important;
        }
        #heroSection.lc-hero-bg .lc-hero-bg-scrim {
            position: absolute;
            inset: 0;
            z-index: 2;
            pointer-events: none;
            background: rgba(2, 6, 23, 0.80);
        }
        @media (min-width: 1024px) {
            #heroSection.lc-hero-bg .lc-hero-bg-scrim {
                background: linear-gradient(
                    90deg,
                    rgba(2, 6, 23, 0.92) 0%,
                    rgba(2, 6, 23, 0.82) 52%,
                    rgba(2, 6, 23, 0.50) 100%
                );
            }
        }
        #heroSection.lc-hero-bg .lc-hero-bg-content {
            max-width: 48rem;
            width: 100%;
        }
        #heroSection.lc-hero-bg .lc-hero-title {
            color: #ffffff !important;
            text-shadow: 0 2px 14px rgba(2, 6, 23, 0.65);
        }
        #heroSection.lc-hero-bg .lc-hero-desc,
        #heroSection.lc-hero-bg .lc-hero-desc * {
            color: #f1f5f9 !important;
        }
        #heroSection.lc-hero-bg .lc-hero-facts {
            background-color: #0f172a !important;
            border: 1px solid #334155 !important;
            box-shadow: 0 8px 24px rgba(2, 6, 23, 0.45);
        }
        #heroSection.lc-hero-bg .lc-fact-label {
            color: #cbd5e1 !important;
        }
        #heroSection.lc-hero-bg .lc-fact-val {
            color: #ffffff !important;
        }
        #heroSection.lc-hero-bg .lc-fact-accent {
            color: var(--theme-accent-bright) !important;
        }
        #heroSection.lc-hero-bg .lc-hero-btn-secondary {
            background-color: #0f172a !important;
            border-color: #475569 !important;
            color: #ffffff !important;
        }
        #heroSection.lc-hero-bg .lc-hero-btn-secondary:hover {
            background-color: #1e293b !important;
            border-color: #64748b !important;
        }
        #heroSection .lc-hero-status.is-open {
            background-color: rgba(var(--theme-accent-rgb), 0.12);
            border-color: rgba(var(--theme-accent-rgb), 0.45);
            color: var(--theme-accent);
        }
        #heroSection.lc-hero-bg .lc-hero-status {
            background-color: #0f172a !important;
            border-color: #334155 !important;
            color: #f8fafc !important;
        }
        #heroSection.lc-hero-bg .lc-hero-status.is-open {
            border-color: var(--theme-accent-bright) !important;
            color: var(--theme-accent-bright) !important;
        }
        #heroSection.lc-hero-bg .lc-hero-status.is-soon {
            border-color: #f59e0b !important;
            color: #fcd34d !important;
        }
        #heroSection.lc-hero-bg .lc-hero-countdown-wrap {
            border-top-color: rgba(148, 163, 184, 0.28) !important;
        }
        #heroSection.lc-hero-bg .lc-hero-countdown-label {
            color: #e2e8f0 !important;
        }
        #heroSection.lc-hero-bg .lc-hero-countdown-box {
            background-color: #0f172a !important;
            border-color: #334155 !important;
        }
        #heroSection.lc-hero-bg .lc-hero-countdown-num {
            color: #ffffff !important;
        }
        #heroSection .lc-hero-countdown-sec {
            color: var(--theme-accent) !important;
        }
        #heroSection.lc-hero-bg .lc-hero-countdown-sec {
            color: var(--theme-accent-bright) !important;
        }
        #heroSection.lc-hero-bg .lc-hero-countdown-unit {
            color: #cbd5e1 !important;
        }
        #heroSection.lc-hero-bg .lc-hero-quota-strip {
            background-color: #0f172a !important;
            border-color: #334155 !important;
        }
        #heroSection .lc-hero-quota-dot {
            background-color: var(--theme-accent) !important;
        }
        #heroSection.lc-hero-bg .lc-hero-quota-dot {
            background-color: var(--theme-accent-bright) !important;
        }
        #heroSection .lc-fact-accent {
            color: var(--theme-accent) !important;
        }
        #heroSection.lc-hero-bg .lc-hero-quota-text {
            color: #f8fafc !important;
        }

        /* Light Clean: Centered Benefit Cards Grid (Self-contained responsive CSS) */
        .lc-benefits-flex {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 1.25rem;
        }
        .lc-benefit-card {
            width: 100%;
        }
        @media (min-width: 640px) {
            .lc-benefit-card {
                width: calc(50% - 0.625rem);
            }
        }
        @media (min-width: 1024px) {
            .lc-benefit-card {
                width: calc(33.3333% - 0.8334rem);
            }
        }
        @media (min-width: 1280px) {
            .lc-benefit-card {
                width: calc(25% - 0.9375rem);
            }
        }
    </style>
</head>
<body class="antialiased flex flex-col min-h-screen overflow-x-hidden max-w-full">

    @if(!$isRegOpen && !$isNaturallyClosed)
    <!-- Maintenance / Coming Soon Screen -->
    <div class="fixed inset-0 z-[100] bg-white overflow-y-auto custom-scrollbar flex flex-col items-center justify-center p-6 text-center">
        <div class="max-w-xl mx-auto w-full">
            @if($event->logo_image)
                <img src="{{ asset('storage/' . $event->logo_image) }}" class="h-20 w-auto mx-auto mb-6">
            @else
                <div class="w-16 h-16 rounded-md bg-theme-primary text-white font-heading text-2xl flex items-center justify-center mx-auto mb-6 shadow-sm">
                    {{ substr($event->name, 0, 1) }}
                </div>
            @endif

            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200 uppercase tracking-wider mb-4">
                Pendaftaran Belum Dibuka
            </span>

            <h1 class="text-3xl sm:text-4xl font-heading text-slate-900 mb-4">{{ $event->name }}</h1>
            <div class="text-slate-600 text-sm leading-relaxed mb-8 max-w-md mx-auto space-y-2">
                {!! $event->short_description ?: 'Pendaftaran event ini akan segera dibuka. Siapkan diri Anda untuk mengamankan slot.' !!}
            </div>

            <div class="bg-slate-50 border border-slate-200 rounded-lg p-6 mb-8 text-left space-y-3">
                <div class="flex justify-between items-center text-sm">
                    <span class="text-slate-500">Tanggal Pelaksanaan</span>
                    <span class="font-bold text-slate-900">{{ $event->start_at ? $event->start_at->format('d F Y') : '-' }}</span>
                </div>
                <div class="flex justify-between items-center text-sm">
                    <span class="text-slate-500">Lokasi Venue</span>
                    <span class="font-bold text-slate-900">{{ $event->location_name ?? 'To Be Announced' }}</span>
                </div>
                @if($event->registration_open_at)
                <div class="flex justify-between items-center text-sm border-t border-slate-200 pt-3">
                    <span class="text-slate-500">Jadwal Buka</span>
                    <span class="font-bold text-theme-primary">{{ $event->registration_open_at->format('d M Y, H:i') }} WIB</span>
                </div>
                @endif
            </div>

            <div class="flex flex-col sm:flex-row gap-3 justify-center">                
                <a href="{{ url('/') }}" class="px-6 py-2.5 rounded-md border border-slate-300 text-slate-700 hover:bg-slate-100 font-bold text-sm transition">
                    Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>
    @endif

    <!-- Main Navigation Bar -->
    <header class="fixed top-0 inset-x-0 z-50 transition duration-200 bg-white/95 backdrop-blur-md shadow-xs sm:shadow-sm" id="navbar">
        <div class="max-w-7xl 2xl:max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 xl:px-10">
            <div class="flex items-center justify-between h-16 sm:h-20 gap-3 lg:gap-6 xl:gap-8">
                <!-- Brand / Logo -->
                <a href="#top" class="flex items-center gap-2.5 sm:gap-3 shrink-0 group">
                    @if($event->logo_image)
                        <img src="{{ asset('storage/' . $event->logo_image) }}" alt="{{ $event->name }}" class="h-9 sm:h-11 w-auto object-contain shrink-0">
                    @else
                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-md bg-theme-primary text-white font-heading text-lg flex items-center justify-center shadow-sm shrink-0 group-hover:opacity-95 transition">
                            {{ substr($event->name, 0, 1) }}
                        </div>
                        <span class="font-heading text-base sm:text-lg xl:text-xl text-slate-900 uppercase tracking-tight truncate max-w-[150px] sm:max-w-[220px] lg:max-w-[180px] xl:max-w-xs shrink-0 group-hover:text-theme-primary transition">
                            {{ $event->name }}
                        </span>
                    @endif
                </a>

                <!-- Desktop Menu -->
                <nav class="hidden lg:flex items-center justify-center flex-1 mx-2 lg:mx-4 xl:mx-8 gap-1 lg:gap-1.5 xl:gap-2.5 2xl:gap-4">
                    <a href="#about" class="px-2.5 lg:px-3 xl:px-3.5 py-1.5 xl:py-2 rounded-md text-xs xl:text-sm font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 hover-text-theme-primary transition duration-150 whitespace-nowrap">
                        Tentang
                    </a>
                    <a href="#categories" class="px-2.5 lg:px-3 xl:px-3.5 py-1.5 xl:py-2 rounded-md text-xs xl:text-sm font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 hover-text-theme-primary transition duration-150 whitespace-nowrap">
                        Kategori
                    </a>
                    @if($showBenefitsSection)
                        <a href="#benefits" class="px-2.5 lg:px-3 xl:px-3.5 py-1.5 xl:py-2 rounded-md text-xs xl:text-sm font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 hover-text-theme-primary transition duration-150 whitespace-nowrap">
                            Benefit Peserta
                        </a>
                    @endif
                    @if($showMedalSection)
                        <a href="#medal" class="px-2.5 lg:px-3 xl:px-3.5 py-1.5 xl:py-2 rounded-md text-xs xl:text-sm font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 hover-text-theme-primary transition duration-150 whitespace-nowrap">
                            Medali
                        </a>
                    @endif
                    @if(!empty($gpxDataList))
                        <a href="#route" class="px-2.5 lg:px-3 xl:px-3.5 py-1.5 xl:py-2 rounded-md text-xs xl:text-sm font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 hover-text-theme-primary transition duration-150 whitespace-nowrap">
                            Rute & Elevasi
                        </a>
                    @endif
                    @if($showVenueSection)
                        <a href="#venue" class="px-2.5 lg:px-3 xl:px-3.5 py-1.5 xl:py-2 rounded-md text-xs xl:text-sm font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 hover-text-theme-primary transition duration-150 whitespace-nowrap">
                            Lokasi
                        </a>
                    @endif
                    @if($hasCustomSection)
                        <a href="#custom-info" class="px-2.5 lg:px-3 xl:px-3.5 py-1.5 xl:py-2 rounded-md text-xs xl:text-sm font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 hover-text-theme-primary transition duration-150 whitespace-nowrap">
                            {{ Str::limit($event->premium_amenities['custom_section']['title'] ?? 'Info Tambahan', 16) }}
                        </a>
                    @endif
                    @if($hasRundown)
                        <a href="#info" class="px-2.5 lg:px-3 xl:px-3.5 py-1.5 xl:py-2 rounded-md text-xs xl:text-sm font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 hover-text-theme-primary transition duration-150 whitespace-nowrap">
                            Rundown
                        </a>
                    @endif
                    @if($hasFaq)
                        <a href="#faq" class="px-2.5 lg:px-3 xl:px-3.5 py-1.5 xl:py-2 rounded-md text-xs xl:text-sm font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 hover-text-theme-primary transition duration-150 whitespace-nowrap">
                            FAQ
                        </a>
                    @endif
                    @if(($hasPaidParticipants ?? false) && $event->show_participant_list)
                        <a href="#participants-list" class="px-2.5 lg:px-3 xl:px-3.5 py-1.5 xl:py-2 rounded-md text-xs xl:text-sm font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 hover-text-theme-primary transition duration-150 whitespace-nowrap">
                            Daftar Peserta
                        </a>
                    @endif
                </nav>

                <!-- Actions -->
                <div class="hidden sm:flex items-center gap-2 xl:gap-3 shrink-0">                    
                    @if($isRegOpen)
                        <a href="#register" class="px-4 xl:px-5 py-2 xl:py-2.5 rounded-md bg-theme-primary hover-bg-theme-primary text-white text-xs font-bold transition shadow-sm whitespace-nowrap">
                            Daftar Sekarang
                        </a>
                    @elseif($isNaturallyClosed)
                        <a href="#register" class="px-4 xl:px-5 py-2 xl:py-2.5 rounded-md bg-red-600 hover:bg-red-700 text-white text-xs font-bold transition shadow-sm whitespace-nowrap">
                            Slot Penuh
                        </a>
                    @else
                        <span class="px-3 xl:px-4 py-2 rounded-md bg-slate-100 text-slate-400 text-xs font-bold border border-slate-200 whitespace-nowrap">
                            Pendaftaran Tutup
                        </span>
                    @endif
                </div>

                <!-- Mobile Menu Button -->
                <button type="button" id="mobileMenuBtn" aria-label="Buka Menu" class="lg:hidden p-2 rounded-md text-slate-600 hover:bg-slate-100 focus:outline-none">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
            </div>
        </div>

        <!-- Mobile Drawer -->
        <div id="mobileMenu" class="hidden lg:hidden border-t border-slate-200 bg-white px-4 py-4 space-y-3 shadow-lg">
            <a href="#about" class="block text-sm font-semibold text-slate-700 p-2 hover:bg-slate-50 rounded-md">Tentang Event</a>
            <a href="#categories" class="block text-sm font-semibold text-slate-700 p-2 hover:bg-slate-50 rounded-md">{{ $categoryLabels['nav_label'] }}</a>
            @if($showBenefitsSection)
                <a href="#benefits" class="block text-sm font-semibold text-slate-700 p-2 hover:bg-slate-50 rounded-md">Benefit Peserta</a>
            @endif
            @if($showMedalSection)
                <a href="#medal" class="block text-sm font-semibold text-slate-700 p-2 hover:bg-slate-50 rounded-md">Medali Finisher</a>
            @endif
            @if(!empty($gpxDataList))
                <a href="#route" class="block text-sm font-semibold text-slate-700 p-2 hover:bg-slate-50 rounded-md">Rute & Elevasi</a>
            @endif
            @if($showVenueSection)
                <a href="#venue" class="block text-sm font-semibold text-slate-700 p-2 hover:bg-slate-50 rounded-md">Lokasi &amp; Venue</a>
            @endif
            @if($hasCustomSection)
                <a href="#custom-info" class="block text-sm font-semibold text-slate-700 p-2 hover:bg-slate-50 rounded-md">
                    {{ $event->premium_amenities['custom_section']['title'] ?? 'Info Tambahan' }}
                </a>
            @endif
            @if($hasRundown)
                <a href="#info" class="block text-sm font-semibold text-slate-700 p-2 hover:bg-slate-50 rounded-md">Rundown Acara</a>
            @endif
            @if($hasFaq)
                <a href="#faq" class="block text-sm font-semibold text-slate-700 p-2 hover:bg-slate-50 rounded-md">FAQ</a>
            @endif
            @if(($hasPaidParticipants ?? false) && $event->show_participant_list)
                <a href="#participants-list" class="block text-sm font-semibold text-slate-700 p-2 hover:bg-slate-50 rounded-md">Daftar Peserta</a>
            @endif
            @if($isRegOpen)
                <div class="pt-2 border-t border-slate-100 flex flex-col gap-2">
                    <a href="#register" class="block text-center py-2.5 rounded-md bg-theme-primary hover-bg-theme-primary text-white text-xs font-bold">
                        Daftar Individu / Multi
                    </a>
                </div>
            @endif
        </div>
    </header>

    <main id="top" class="flex-grow pt-0">
        <!-- Hero Section -->
        <section id="heroSection" class="relative pt-24 pb-16 md:pt-32 md:pb-24 {{ $heroBgMode ? 'lc-hero-bg' : 'bg-white border-b border-slate-200' }} overflow-hidden">
            @if($heroBgMode)
                <!-- Hero Full Background Image (Option: hero_layout = background) -->
                <div class="absolute inset-0 overflow-hidden pointer-events-none select-none z-0" id="heroSliderTrack" aria-hidden="true">
                    @foreach($heroBgImages as $sIdx => $sImg)
                        <div class="hero-slide-item absolute inset-0 transition-opacity duration-1000 ease-in-out {{ $sIdx === 0 ? 'opacity-100 z-1' : 'opacity-0 z-0' }}" data-hero-slide-index="{{ $sIdx }}">
                            <img src="{{ $sImg }}" alt="{{ $event->name }}" class="w-full h-full object-cover object-center {{ $sIdx === 0 ? 'scale-100' : 'scale-105' }} transition-transform duration-7000 ease-out" @if($sIdx === 0) fetchpriority="high" @else loading="lazy" @endif>
                        </div>
                    @endforeach
                </div>
                <!-- High-contrast dark scrim overlay -->
                <div class="lc-hero-bg-scrim" aria-hidden="true"></div>
            @elseif($useHeroSlider)
                <!-- Hero Background Slider (Active when hero images > 1) -->
                <div class="absolute inset-0 overflow-hidden pointer-events-none select-none z-0" id="heroSliderTrack" aria-hidden="true">
                    @foreach($heroSliderImages as $sIdx => $sImg)
                        <div class="hero-slide-item absolute inset-0 transition-opacity duration-1000 ease-in-out {{ $sIdx === 0 ? 'opacity-100 z-1' : 'opacity-0 z-0' }}" data-hero-slide-index="{{ $sIdx }}">
                            <img src="{{ $sImg }}" alt="{{ $event->name }}" class="w-full h-full object-cover object-center {{ $sIdx === 0 ? 'scale-100' : 'scale-105' }} transition-transform duration-7000 ease-out" @if($sIdx === 0) fetchpriority="high" @else loading="lazy" @endif>
                        </div>
                    @endforeach
                </div>

                <!-- Gradient Scrim: Solid white on left, gentle fade on right for maximum clarity -->
                <div class="absolute inset-0 bg-gradient-to-r from-white via-white/95 to-white/70 lg:to-white/40 pointer-events-none z-0"></div>
                <div class="absolute inset-0 bg-gradient-to-t from-white via-white/20 to-white/40 pointer-events-none z-0"></div>
            @endif

            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
                <div class="{{ $heroBgMode ? 'block' : 'grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center' }}">
                    
                    <!-- Left Hero Details -->
                    <div class="{{ $heroBgMode ? 'lc-hero-bg-content' : 'lg:col-span-7' }} space-y-5">
                        <!-- H1 Heading: Direct, Bold, Clean (No Pill Chips Above) -->
                        <h1 class="lc-hero-title text-3xl sm:text-5xl lg:text-6xl font-heading text-slate-900 tracking-tight leading-[1.08] font-extrabold">
                            {{ strtoupper($event->name) }}
                        </h1>

                        <!-- Description -->
                        <div class="lc-hero-desc text-base sm:text-lg text-slate-600 leading-relaxed max-w-2xl">
                            {!! $event->short_description ?: 'Bergabunglah dalam event lari resmi yang kompetitif dan aman di rute terbaik.' !!}
                        </div>

                        <!-- Structured Event Facts Bar (Anti-AI Slop, No Pills) -->
                        <div class="lc-hero-facts grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4 py-3.5 border-y border-slate-200/90 my-5 bg-white/75 rounded-lg px-4 shadow-2xs">
                            <div>
                                <span class="lc-fact-label block text-[11px] font-bold text-slate-400 uppercase tracking-wider">Tanggal</span>
                                <span class="lc-fact-val text-xs sm:text-sm font-bold text-slate-900">{{ $event->start_at ? $event->start_at->translatedFormat('d F Y') : 'Segera Diumumkan' }}</span>
                            </div>
                            <div>
                                <span class="lc-fact-label block text-[11px] font-bold text-slate-400 uppercase tracking-wider">Lokasi</span>
                                <span class="lc-fact-val text-xs sm:text-sm font-bold text-slate-900 truncate block" title="{{ $event->location_name }}">{{ $event->location_name ?: 'Indonesia' }}</span>
                            </div>
                            <div>
                                <span class="lc-fact-label block text-[11px] font-bold text-slate-400 uppercase tracking-wider">Flag Off</span>
                                <span class="lc-fact-val text-xs sm:text-sm font-bold text-slate-900">{{ $event->start_at ? $event->start_at->format('H:i') . ' WIB' : 'TBA' }}</span>
                            </div>
                            <div>
                                <span class="lc-fact-label block text-[11px] font-bold text-slate-400 uppercase tracking-wider">Kategori</span>
                                <span class="lc-fact-accent text-xs sm:text-sm font-bold text-theme-primary">{{ $categories->count() }} Pilihan Jarak</span>
                            </div>
                        </div>

                        <!-- CTA Row & Clean Status Indicator -->
                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            @if($isRegOpen)
                                <a href="#register" class="px-8 py-3.5 rounded-md bg-theme-primary hover-bg-theme-primary text-white font-bold text-sm transition shadow-sm flex items-center gap-2">
                                    <span>Daftar Sekarang</span>
                                    <i class="fas fa-arrow-right text-xs"></i>
                                </a>
                            @elseif($isNaturallyClosed)
                                <a href="#register" class="px-8 py-3.5 rounded-md bg-red-600 hover:bg-red-700 text-white font-bold text-sm transition shadow-sm">
                                    Cek Ketersediaan Slot
                                </a>
                            @else
                                <button disabled class="px-7 py-3.5 rounded-md bg-slate-200 text-slate-500 font-bold text-sm cursor-not-allowed">
                                    {{ $isAllCategoriesSoldOut ? 'Slot Penuh' : 'Pendaftaran Ditutup' }}
                                </button>
                            @endif
                         
                            <a href="#about" class="lc-hero-btn-secondary px-5 py-3.5 rounded-md border border-slate-200 bg-white/80 hover:bg-white text-slate-700 hover:text-slate-900 font-semibold text-sm transition shadow-2xs">
                                Pelajari Acara
                            </a>

                            <span class="lc-hero-status {{ $isRegOpen ? 'is-open' : ($isComingSoon ? 'is-soon bg-amber-50 text-amber-700 border-amber-200' : 'bg-slate-100 text-slate-600 border-slate-200') }} text-xs font-semibold px-2.5 py-1.5 rounded-md border">
                                {{ $isRegOpen ? 'Pendaftaran Dibuka' : ($isComingSoon ? 'Segera Dibuka' : ($isAllCategoriesSoldOut ? 'Slot Penuh' : 'Pendaftaran Ditutup')) }}
                            </span>
                        </div>

                        <!-- Countdown Timer Container + Optional Quota Closure Strip (Opsi A) -->
                        @if($countdownTarget || $showQuotaCloseNotice)
                        <div class="lc-hero-countdown-wrap pt-5 border-t border-slate-200/80">
                            @if($countdownTarget)
                            <span class="lc-hero-countdown-label block text-xs font-bold uppercase text-slate-500 tracking-wider mb-2.5">
                                {{ $countdownLabel }}
                            </span>
                            <div class="grid grid-cols-4 gap-2 sm:gap-4 max-w-md">
                                <div class="lc-hero-countdown-box bg-white border border-slate-200 rounded-lg p-3 text-center shadow-sm">
                                    <span class="lc-hero-countdown-num block text-2xl sm:text-3xl font-heading text-slate-900 font-mono tabular-nums" id="cd-days">00</span>
                                    <span class="lc-hero-countdown-unit text-[11px] font-semibold text-slate-500 uppercase">Hari</span>
                                </div>
                                <div class="lc-hero-countdown-box bg-white border border-slate-200 rounded-lg p-3 text-center shadow-sm">
                                    <span class="lc-hero-countdown-num block text-2xl sm:text-3xl font-heading text-slate-900 font-mono tabular-nums" id="cd-hours">00</span>
                                    <span class="lc-hero-countdown-unit text-[11px] font-semibold text-slate-500 uppercase">Jam</span>
                                </div>
                                <div class="lc-hero-countdown-box bg-white border border-slate-200 rounded-lg p-3 text-center shadow-sm">
                                    <span class="lc-hero-countdown-num block text-2xl sm:text-3xl font-heading text-slate-900 font-mono tabular-nums" id="cd-minutes">00</span>
                                    <span class="lc-hero-countdown-unit text-[11px] font-semibold text-slate-500 uppercase">Menit</span>
                                </div>
                                <div class="lc-hero-countdown-box bg-white border border-slate-200 rounded-lg p-3 text-center shadow-sm">
                                    <span class="lc-hero-countdown-sec block text-2xl sm:text-3xl font-heading text-theme-primary font-mono tabular-nums" id="cd-seconds">00</span>
                                    <span class="lc-hero-countdown-unit text-[11px] font-semibold text-slate-500 uppercase">Detik</span>
                                </div>
                            </div>
                            @endif

                            @if($showQuotaCloseNotice)
                            <div class="lc-hero-quota-strip {{ $countdownTarget ? 'mt-3' : '' }} flex items-center gap-2.5 rounded-md bg-slate-100 border border-slate-200 px-3.5 py-2.5 max-w-md">
                                <span class="lc-hero-quota-dot w-2 h-2 rounded-full bg-theme-primary shrink-0"></span>
                                <p class="lc-hero-quota-text text-xs font-semibold text-slate-700 leading-snug">
                                    Pendaftaran ditutup sewaktu-waktu jika kuota sudah terpenuhi / habis.
                                </p>
                            </div>
                            @endif
                        </div>
                        @endif
                    </div>

                    <!-- Right Hero Visual Card (hidden when image is used as full background) -->
                    @unless($heroBgMode)
                    <div class="lg:col-span-5">
                        @if($useHeroSlider)
                            <!-- Slider Interactive Showcase & Controls -->
                            <div class="bg-white/95 backdrop-blur-md border border-slate-200 rounded-lg p-4 sm:p-5 shadow-sm space-y-4">
                                <!-- Active Photo Preview with Lightbox trigger -->
                                <div class="aspect-[16/10] sm:aspect-[4/3] rounded-md overflow-hidden bg-slate-100 border border-slate-100 relative cursor-pointer group" onclick="openCurrentHeroLightbox()" title="Klik untuk memperbesar foto">
                                    <img id="heroActiveSlideImg" src="{{ $heroSliderImages[0] }}" alt="{{ $event->name }}" class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105">
                                    <div class="absolute bottom-2.5 right-2.5 bg-slate-900/80 hover:bg-slate-900 text-white w-7 h-7 rounded-md flex items-center justify-center text-xs opacity-0 group-hover:opacity-100 transition shadow-sm pointer-events-none">
                                        <i class="fas fa-search-plus text-[10px]"></i>
                                    </div>
                                    <div class="absolute top-2.5 left-2.5 bg-white/95 border border-slate-200 px-2.5 py-0.5 rounded text-[11px] font-bold text-slate-800 shadow-sm pointer-events-none">
                                        Official Race Visual
                                    </div>
                                </div>

                                <!-- Slider Controls & Indicators -->
                                <div class="flex items-center justify-between pt-0.5">
                                    <div class="flex items-center gap-1.5">
                                        <button type="button" id="heroPrevBtn" class="w-8 h-8 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 flex items-center justify-center text-xs transition shadow-2xs cursor-pointer" aria-label="Foto Sebelumnya">
                                            <i class="fas fa-chevron-left text-[10px]"></i>
                                        </button>
                                        <button type="button" id="heroNextBtn" class="w-8 h-8 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 flex items-center justify-center text-xs transition shadow-2xs cursor-pointer" aria-label="Foto Berikutnya">
                                            <i class="fas fa-chevron-right text-[10px]"></i>
                                        </button>
                                        <span id="heroSlideCounter" class="text-xs font-mono font-bold text-slate-600 ml-2">01 / {{ sprintf('%02d', count($heroSliderImages)) }}</span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        @foreach($heroSliderImages as $hDotIdx => $hDotImg)
                                            <button type="button" class="hero-dot-btn h-2 rounded-full transition-all duration-200 cursor-pointer {{ $hDotIdx === 0 ? 'bg-theme-primary w-6' : 'bg-slate-300 hover:bg-slate-400 w-2' }}" data-hero-dot-index="{{ $hDotIdx }}" aria-label="Slide {{ $hDotIdx + 1 }}"></button>
                                        @endforeach
                                    </div>
                                </div>

                                <!-- Fast Telemetry Summary Bar -->
                                <div class="grid grid-cols-3 gap-2 p-3 bg-slate-50 rounded-md border border-slate-100 text-center">
                                    <div>
                                        <span class="block text-[10px] text-slate-400 uppercase font-semibold">Kategori</span>
                                        <span class="text-xs sm:text-sm font-heading text-slate-900 font-bold">{{ $categories->count() }} Pilihan</span>
                                    </div>
                                    <div class="border-x border-slate-200">
                                        <span class="block text-[10px] text-slate-400 uppercase font-semibold">Flag Off</span>
                                        <span class="text-xs sm:text-sm font-heading text-slate-900 font-bold">{{ $event->start_at ? $event->start_at->format('H:i') : 'TBA' }} WIB</span>
                                    </div>
                                    <div>
                                        <span class="block text-[10px] text-slate-400 uppercase font-semibold">Status Slot</span>
                                        <span class="text-xs sm:text-sm font-heading text-theme-primary font-bold">{{ $isRegOpen ? 'Terbuka' : 'Tutup' }}</span>
                                    </div>
                                </div>
                            </div>
                        @else
                            <!-- Single Visual Card -->
                            <div class="bg-white border border-slate-200 rounded-lg p-3 shadow-sm relative">
                                <div class="aspect-[4/3] rounded-md overflow-hidden bg-slate-100 border border-slate-100 relative {{ $event->hero_image ? 'cursor-pointer group' : '' }}" @if($event->hero_image) onclick="openLightbox('{{ asset('storage/' . $event->hero_image) }}')" title="Klik untuk memperbesar" @endif>
                                    @if($event->hero_image)
                                        <img src="{{ asset('storage/' . $event->hero_image) }}" alt="{{ $event->name }}" class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105">
                                        <div class="absolute bottom-3 right-3 bg-slate-900/80 hover:bg-slate-900 text-white w-8 h-8 rounded-md flex items-center justify-center text-xs opacity-0 group-hover:opacity-100 transition shadow-sm pointer-events-none">
                                            <i class="fas fa-search-plus text-[11px]"></i>
                                        </div>
                                    @else
                                        <div class="w-full h-full flex items-center justify-center text-slate-400 font-bold bg-slate-100">
                                            Foto Resmi Event
                                        </div>
                                    @endif
                                    <div class="absolute top-3 left-3 bg-white/95 border border-slate-200 px-3 py-1 rounded text-xs font-bold text-slate-800 shadow-sm pointer-events-none">
                                        Official Race
                                    </div>
                                </div>

                                <!-- Fast telemetry summary bar -->
                                <div class="grid grid-cols-3 gap-3 p-4 bg-slate-50 rounded-md border border-slate-200 mt-3 text-center">
                                    <div>
                                        <span class="block text-[11px] text-slate-500 uppercase font-semibold">Kategori</span>
                                        <span class="text-lg font-heading text-slate-900">{{ $categories->count() }} Pilihan</span>
                                    </div>
                                    <div class="border-x border-slate-200">
                                        <span class="block text-[11px] text-slate-500 uppercase font-semibold">Flag Off</span>
                                        <span class="text-lg font-heading text-slate-900">{{ $event->start_at ? $event->start_at->format('H:i') : 'TBA' }} WIB</span>
                                    </div>
                                    <div>
                                        <span class="block text-[11px] text-slate-500 uppercase font-semibold">Peserta</span>
                                        <span class="text-lg font-heading text-theme-primary">Terbuka</span>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                    @endunless

                </div>
            </div>
        </section>

        <!-- Section: Tentang Event -->
        <section id="about" class="py-20 bg-slate-50 border-b border-slate-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                @if(count($galleryUrls) > 0)
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
                    <!-- Left: Profil & Visi Event -->
                    <div class="lg:col-span-7 space-y-4">
                        <span class="text-xs font-bold uppercase tracking-wider text-theme-primary">Profil & Visi Event</span>
                        <h2 class="text-3xl sm:text-4xl font-heading text-slate-900 mt-1">Tentang {{ $event->name }}</h2>
                        <div class="text-slate-600 text-sm sm:text-base leading-relaxed mt-4 prose prose-slate max-w-none">
                            {!! $event->full_description ?: $event->short_description ?: 'Event lari ini didesain untuk menghadirkan pengalaman kompetisi yang adil, jalur aman terarah, serta fasilitas pelari yang lengkap dan berkualitas tinggi.' !!}
                        </div>
                    </div>

                    <!-- Right: Event Galeri (Mobile-safe, touch-friendly) -->
                    <div class="lg:col-span-5 w-full">
                        <div class="bg-white border border-slate-200 rounded-lg p-3 sm:p-4 shadow-sm space-y-3">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                                <div class="flex items-center gap-2">
                                    <span class="w-6 h-6 rounded bg-theme-light text-theme-primary flex items-center justify-center text-xs">
                                        <i class="fas fa-images"></i>
                                    </span>
                                    <h3 class="text-xs sm:text-sm font-bold text-slate-900 uppercase tracking-wider">Galeri Event</h3>
                                </div>
                                <span class="text-[11px] font-mono text-slate-500 font-semibold" id="aboutGalleryCounter">1 / {{ count($galleryUrls) }}</span>
                            </div>

                            <!-- Main Featured Image with Click-to-Zoom Lightbox -->
                            <div class="relative w-full aspect-[4/3] sm:aspect-[16/10] overflow-hidden rounded-md bg-slate-100 border border-slate-100 group">
                                <img id="aboutGalleryMainImg" 
                                     src="{{ $galleryUrls[0] }}" 
                                     alt="Galeri {{ $event->name }}" 
                                     class="w-full h-full object-cover transition-all duration-300 cursor-zoom-in group-hover:scale-105"
                                     onclick="openLightbox(this.src)"
                                     loading="lazy">
                                
                                <!-- Zoom overlay badge -->
                                <button type="button" 
                                        onclick="openLightbox(document.getElementById('aboutGalleryMainImg').src)"
                                        class="absolute top-2.5 right-2.5 px-2.5 py-1 rounded bg-slate-900/75 hover:bg-slate-900 text-white text-[11px] font-medium backdrop-blur-sm shadow transition flex items-center gap-1.5"
                                        title="Perbesar Foto">
                                    <i class="fas fa-search-plus text-xs"></i>
                                    <span class="hidden sm:inline">Perbesar</span>
                                </button>

                                @if(count($galleryUrls) > 1)
                                <!-- Prev / Next Navigation Controls -->
                                <button type="button" 
                                        id="aboutGalleryPrev"
                                        class="absolute left-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-slate-900/70 hover:bg-slate-900 text-white flex items-center justify-center text-xs transition shadow-md focus:outline-none"
                                        aria-label="Foto Sebelumnya">
                                    <i class="fas fa-chevron-left text-xs"></i>
                                </button>
                                <button type="button" 
                                        id="aboutGalleryNext"
                                        class="absolute right-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-slate-900/70 hover:bg-slate-900 text-white flex items-center justify-center text-xs transition shadow-md focus:outline-none"
                                        aria-label="Foto Berikutnya">
                                    <i class="fas fa-chevron-right text-xs"></i>
                                </button>
                                @endif
                            </div>

                            @if(count($galleryUrls) > 1)
                            <!-- Thumbnails Strip (Touch friendly, overflow-x scroll on mobile) -->
                            <div class="flex items-center gap-2 overflow-x-auto pb-1 pt-0.5 custom-scrollbar" id="aboutGalleryThumbs">
                                @foreach($galleryUrls as $gIdx => $gUrl)
                                    <button type="button"
                                            class="about-gallery-thumb-btn shrink-0 w-14 h-11 sm:w-16 sm:h-12 rounded overflow-hidden border-2 transition-all duration-150 {{ $gIdx === 0 ? 'border-theme-primary ring-1 ring-theme-primary/30' : 'border-slate-200 opacity-60 hover:opacity-100 hover:border-slate-400' }}"
                                            onclick="switchAboutGalleryImage({{ $gIdx }})"
                                            data-idx="{{ $gIdx }}"
                                            aria-label="Lihat Foto {{ $gIdx + 1 }}">
                                        <img src="{{ $gUrl }}" alt="Thumb {{ $gIdx + 1 }}" class="w-full h-full object-cover">
                                    </button>
                                @endforeach
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
                @else
                <div class="max-w-3xl">
                    <span class="text-xs font-bold uppercase tracking-wider text-theme-primary">Profil & Visi Event</span>
                    <h2 class="text-3xl sm:text-4xl font-heading text-slate-900 mt-1">Tentang {{ $event->name }}</h2>
                    <div class="text-slate-600 text-sm sm:text-base leading-relaxed mt-4 prose prose-slate max-w-none">
                        {!! $event->full_description ?: $event->short_description ?: 'Event lari ini didesain untuk menghadirkan pengalaman kompetisi yang adil, jalur aman terarah, serta fasilitas pelari yang lengkap dan berkualitas tinggi.' !!}
                    </div>
                </div>
                @endif
            </div>
        </section>

        <!-- Section: Kategori Lomba -->
        <section id="categories" class="py-20 bg-white border-b border-slate-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                @if(count($categories) === 1)
                <div class="text-center mb-10 max-w-2xl mx-auto">
                    <span class="text-xs font-bold uppercase tracking-wider text-theme-primary">{{ $categoryLabels['eyebrow'] }}</span>
                    <h2 class="text-3xl sm:text-4xl font-heading text-slate-900 mt-1">{{ $categoryLabels['heading'] }}</h2>
                    <p class="text-slate-600 text-sm mt-2">{{ $categoryLabels['subtitle'] }}</p>
                </div>
                @else
                <div class="flex flex-col md:flex-row md:items-end justify-between mb-12 gap-4">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-theme-primary">{{ $categoryLabels['eyebrow'] }}</span>
                        <h2 class="text-3xl sm:text-4xl font-heading text-slate-900 mt-1">{{ $categoryLabels['heading'] }}</h2>
                        <p class="text-slate-600 text-sm mt-2">{{ $categoryLabels['subtitle'] }}</p>
                    </div>
                    @if($isRegOpen)
                    <a href="#register" class="text-xs font-bold text-theme-primary hover-text-theme-primary transition">
                        Daftar Kategori Sekarang &rarr;
                    </a>
                    @endif
                </div>
                @endif

                <div class="{{ count($categories) === 1 ? 'max-w-md mx-auto' : (count($categories) === 2 ? 'grid grid-cols-1 md:grid-cols-2 max-w-4xl mx-auto gap-6' : 'grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6') }}">
                    @foreach($categories as $cat)
                    @php
                        $nowCategoryPrice = now();
                        $priceRegular = (int) ($cat->price_regular ?? 0);
                        $priceEarly = (int) ($cat->price_early ?? 0);
                        $priceLate = (int) ($cat->price_late ?? 0);
                        $displayPrice = $priceRegular;
                        if ($cat->early_bird_end_at && $nowCategoryPrice->lte($cat->early_bird_end_at) && $priceEarly > 0) {
                            $displayPrice = $priceEarly;
                        } elseif ($cat->late_bird_start_at && $nowCategoryPrice->gte($cat->late_bird_start_at) && $priceLate > 0) {
                            $displayPrice = $priceLate;
                        }
                    @endphp
                    <div class="bg-white border border-slate-200 rounded-lg p-6 shadow-sm hover:border-theme-primary transition flex flex-col justify-between">
                        <div>
                            <div class="flex justify-between items-start mb-4">
                                @if(($cat->distance_km ?? 0) > 0)
                                    <span class="px-2.5 py-1 rounded text-xs font-heading bg-slate-900 text-white">
                                        {{ $cat->distance_km }} KM
                                    </span>
                                @else
                                    <span></span>
                                @endif
                                @if($displayPrice > 0)
                                    <div class="text-right">
                                        @if($displayPrice !== $priceRegular && $priceRegular > 0)
                                            <span class="text-xs text-slate-400 line-through block font-mono">
                                                Rp {{ number_format($priceRegular, 0, ',', '.') }}
                                            </span>
                                        @endif
                                        <span class="text-lg font-heading text-theme-primary font-mono cat-price">
                                            Rp {{ number_format($displayPrice, 0, ',', '.') }}
                                        </span>
                                    </div>
                                @endif
                            </div>

                            <h3 class="text-xl font-heading text-slate-900 mb-2">{{ $cat->name }}</h3>
                            <p class="text-xs text-slate-500 mb-6">
                                Start: {{ $cat->start_time ? \Carbon\Carbon::parse($cat->start_time)->format('H:i') . ' WIB' : ($event->start_at ? $event->start_at->format('H:i') . ' WIB' : 'TBA') }}
                            </p>

                            <div class="space-y-2 border-t border-slate-100 pt-4 text-xs text-slate-600">
                                @if(($cat->cot_hours ?? 0) > 0)
                                <div class="flex justify-between">
                                    <span>Cut Off Time (COT)</span>
                                    <span class="font-bold text-slate-900 font-mono">{{ $cat->cot_hours }} Jam</span>
                                </div>
                                @endif
                                @if($cat->min_age !== null || $cat->max_age !== null)
                                <div class="flex justify-between">
                                    <span>Syarat Usia</span>
                                    <span class="font-bold text-slate-900 font-mono">@if($cat->min_age !== null && $cat->max_age !== null){{ $cat->min_age }}-{{ $cat->max_age }} Thn @elseif($cat->min_age !== null)Min. {{ $cat->min_age }} Thn @else Maks. {{ $cat->max_age }} Thn @endif</span>
                                </div>
                                @endif
                            </div>
                        </div>

                        <div class="mt-6 pt-4 border-t border-slate-100">
                            @if($isRegOpen)
                                <a href="#register" class="w-full block text-center py-2.5 rounded-md bg-theme-primary hover-bg-theme-primary text-white font-bold text-xs transition shadow-sm">
                                    Pilih {{ $cat->name }}
                                </a>
                            @else
                                <button disabled class="w-full py-2.5 rounded-md bg-slate-100 text-slate-400 font-bold text-xs cursor-not-allowed">
                                    Tutup
                                </button>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </section>

        @if($showBenefitsSection)
        <!-- Section: Benefit untuk Peserta (Dinamis sesuai Master Event) -->
        <section id="benefits" class="py-20 bg-slate-50 border-b border-slate-200 scroll-mt-16 relative">
            <span id="racepack" class="absolute -top-16 sr-only"></span>
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-2xl mx-auto mb-12 sm:mb-14">
                    <span class="text-xs font-bold uppercase tracking-wider text-theme-primary">Fasilitas & Kelengkapan Lari</span>
                    <h2 class="text-3xl sm:text-4xl font-heading text-slate-900 mt-1">{{ $benefitTitle }}</h2>
                    <p class="text-slate-600 text-sm mt-2">{{ $benefitDesc }}</p>
                </div>

                @if(!empty($benefitItems))
                @php
                    $benefitCount = count($benefitItems);
                    $gridColClass = 'xl:grid-cols-6';
                    if ($benefitCount === 1) $gridColClass = 'sm:grid-cols-1 lg:grid-cols-1 xl:grid-cols-1 max-w-md mx-auto';
                    elseif ($benefitCount === 2) $gridColClass = 'lg:grid-cols-2 xl:grid-cols-2 max-w-2xl mx-auto';
                    elseif ($benefitCount === 3) $gridColClass = 'xl:grid-cols-3';
                    elseif ($benefitCount === 4) $gridColClass = 'xl:grid-cols-4';
                    elseif ($benefitCount === 5) $gridColClass = 'xl:grid-cols-5';
                @endphp

                <!-- Highlight Benefit Cards (Dinamis dari Master Event) - centered, orphan rows stay centered -->
                <div class="lc-benefits-flex {{ ($jerseyAmenityEnabled || $rpcAmenityEnabled || $showDocCard) ? 'mb-10' : '' }}">
                    @foreach($benefitItems as $bItem)
                        @php
                            $bIcon = !empty($bItem['icon']) ? $bItem['icon'] : 'fas fa-award';
                            $bTitle = $bItem['title'] ?? ($bItem['name'] ?? '');
                            $bDesc = $bItem['description'] ?? '';
                            $bTag = $bItem['tag'] ?? '';
                            $isMedalBenefit = stripos($bTitle, 'medali') !== false || stripos($bIcon, 'medal') !== false;
                        @endphp
                        <div class="lc-benefit-card bg-white border border-slate-200 rounded-lg p-5 shadow-sm hover:border-theme-primary transition duration-150 flex flex-col justify-between text-center">
                            <div>
                                <div class="w-10 h-10 rounded-md bg-theme-light text-theme-primary flex items-center justify-center mb-3.5 mx-auto">
                                    <i class="{{ $bIcon }} text-base"></i>
                                </div>
                                <h3 class="text-base font-heading text-slate-900 mb-1.5">{{ $bTitle }}</h3>
                                @if($bDesc)
                                <p class="text-xs text-slate-600 leading-relaxed">
                                    {{ $bDesc }}
                                </p>
                                @endif
                            </div>
                            @if($bTag || ($isMedalBenefit && $showMedalSection))
                            <div class="pt-4 mt-4 border-t border-slate-100 flex flex-col items-center justify-center gap-1.5">
                                <span class="text-[11px] font-bold text-theme-primary uppercase">{{ $bTag ?: 'Benefit Resmi' }}</span>
                                @if($isMedalBenefit && $showMedalSection)
                                    <a href="#medal" class="text-[11px] font-bold text-slate-500 hover:text-theme-primary transition flex items-center gap-1">
                                        <span>Lihat Medali</span>
                                        <i class="fas fa-arrow-down text-[10px]"></i>
                                    </a>
                                @endif
                            </div>
                            @endif
                        </div>
                    @endforeach
                </div>
                @endif

                @if($showJerseyCard || $rpcAmenityEnabled || $showDocCard)
                @php
                    $hasRightExtras = $rpcAmenityEnabled || $showDocCard;
                @endphp
                <!-- Showcase Jersey, RPC & Dokumen Tambahan (Dinamis dari Master Event) -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    @if($showJerseyCard)
                    <!-- Jersey Showcase Card -->
                    <div class="{{ $hasRightExtras ? 'lg:col-span-5' : 'lg:col-span-6 lg:col-start-4' }} bg-white border border-slate-200 rounded-lg p-6 shadow-sm">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <span class="text-xs font-bold text-theme-primary uppercase">Desain Perlengkapan</span>
                                <h3 class="text-xl font-heading text-slate-900">Official Running Jersey</h3>
                            </div>
                            <button type="button" onclick="openLightbox('{{ $event->jersey_chart_url }}')" class="text-xs font-bold text-theme-primary hover:underline">
                                Panduan Ukuran
                            </button>
                        </div>
                        <p class="text-xs text-slate-600 mb-4 leading-relaxed">
                            Desain resmi jersey perlombaan untuk peserta terdaftar. Klik gambar untuk memperbesar tampilan atau cek panduan ukuran.
                        </p>
                        <div class="aspect-square rounded-md bg-slate-100 border border-slate-200 overflow-hidden relative cursor-pointer" onclick="openLightbox('{{ asset('storage/' . $event->jersey_image) }}')">
                            <img src="{{ asset('storage/' . $event->jersey_image) }}" alt="Official Jersey" class="w-full h-full object-contain p-4 hover:scale-105 transition duration-300">
                        </div>
                    </div>
                    @endif

                    @if($hasRightExtras)
                    <!-- Additional Entitlements & Documents -->
                    <div class="{{ $showJerseyCard ? 'lg:col-span-7' : 'lg:col-span-12' }} grid grid-cols-1 {{ ($rpcAmenityEnabled && $showDocCard) ? 'sm:grid-cols-2' : '' }} gap-4">
                        @if($rpcAmenityEnabled)
                        <div class="bg-white border border-slate-200 rounded-lg p-5 shadow-sm">
                            <div class="w-9 h-9 rounded-md bg-slate-100 text-slate-700 flex items-center justify-center mb-3">
                                <i class="fas fa-box-open text-sm"></i>
                            </div>
                            <h4 class="text-sm font-heading text-slate-900 mb-1">Pengambilan Race Pack (RPC)</h4>
                            @if($event->rpc_location_name || $event->rpc_location_address)
                                @if($event->rpc_location_name)
                                    <p class="text-xs font-semibold text-slate-800">{{ $event->rpc_location_name }}</p>
                                @endif
                                @if($event->rpc_location_address)
                                    <p class="text-xs text-slate-600 leading-relaxed mt-1">{{ $event->rpc_location_address }}</p>
                                @endif
                            @else
                                <p class="text-xs text-slate-600 leading-relaxed">
                                    Pengambilan paket perlengkapan dilakukan sesuai jadwal dengan membawa kartu identitas resmi (KTP/SIM) dan E-Ticket terdaftar.
                                </p>
                            @endif
                        </div>
                        @endif

                        @if($showDocCard)
                        <div class="bg-theme-light border border-theme-light rounded-lg p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <span class="text-xs font-bold text-theme-primary uppercase">Dokumen Peserta</span>
                                <h4 class="text-sm font-heading text-slate-900 mt-0.5">{{ $docTitle }}</h4>
                                <p class="text-xs text-slate-600 mt-1">{{ $docDesc }}</p>
                            </div>
                            <a href="{{ $docUrl }}" target="_blank" download class="shrink-0 px-4 py-2 rounded-md bg-white border border-slate-300 hover:bg-slate-50 text-slate-800 text-xs font-bold transition flex items-center justify-center gap-2">
                                <i class="fas fa-download text-xs text-slate-500"></i>
                                <span>Unduh Formulir</span>
                            </a>
                        </div>
                        @endif
                    </div>
                    @endif
                </div>
                @endif
            </div>
        </section>
        @endif

        @if($showMedalSection)
        <!-- Section: Medali Finisher Resmi -->
        <section id="medal" class="py-20 bg-white border-b border-slate-200 scroll-mt-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-2xl mx-auto mb-12 sm:mb-14">
                    <span class="text-xs font-bold uppercase tracking-wider text-theme-primary">Finisher Reward</span>
                    <h2 class="text-3xl sm:text-4xl font-heading text-slate-900 mt-1">Medali Finisher Resmi</h2>
                    <p class="text-slate-600 text-sm mt-2">Apresiasi tertinggi bagi setiap pelari yang menaklukkan rute dan berhasil melintasi garis finis sebelum batas waktu Cut Off Time (COT).</p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                    
                    <!-- Left: Medal Image Showcase Card -->
                    <div class="lg:col-span-5 w-full">
                        <div class="bg-slate-50 border border-slate-200 rounded-lg p-6 sm:p-8 text-center shadow-sm relative group overflow-hidden">
                            <div class="relative aspect-square max-w-sm mx-auto flex items-center justify-center cursor-zoom-in" onclick="openLightbox('{{ asset('storage/' . $event->medal_image) }}')">
                                <img src="{{ asset('storage/' . $event->medal_image) }}" 
                                     alt="Medali Finisher {{ $event->name }}" 
                                     class="w-full h-full object-contain p-2 group-hover:scale-105 transition-transform duration-300 drop-shadow-xl"
                                     loading="lazy">
                                
                                <!-- Zoom Badge -->
                                <button type="button" 
                                        onclick="openLightbox('{{ asset('storage/' . $event->medal_image) }}')" 
                                        class="absolute top-2 right-2 px-2.5 py-1 rounded bg-slate-900/80 hover:bg-slate-900 text-white text-[11px] font-medium backdrop-blur-sm shadow flex items-center gap-1.5 transition">
                                    <i class="fas fa-search-plus text-xs"></i>
                                    <span class="hidden sm:inline">Perbesar</span>
                                </button>
                            </div>

                            <div class="mt-4 pt-4 border-t border-slate-200/80 flex items-center justify-between">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded text-xs font-bold bg-theme-light text-theme-primary border border-theme-light">
                                    <i class="fas fa-award text-xs"></i>
                                    Finisher Official Medal
                                </span>
                                <span class="text-xs font-mono text-slate-500 font-semibold">{{ $event->start_at ? $event->start_at->format('Y') : date('Y') }} Edition</span>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Features & Specs -->
                    <div class="lg:col-span-7 space-y-6">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-theme-primary">Desain & Kualitas</span>
                            <h3 class="text-2xl sm:text-3xl font-heading text-slate-900 mt-1">Bukti Nyata Pencapaian Anda</h3>
                            <p class="text-slate-600 text-sm leading-relaxed mt-3">
                                Medali penamat dirancang secara tematik dengan detail artistik khas event, material padat berkualitas, dan lapisan warna tahan pudar sebagai kenang-kenangan bersejarah perjuangan lari Anda.
                            </p>
                        </div>

                        <!-- 4 Spec Cards -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="bg-white border border-slate-200 rounded-lg p-4 shadow-sm flex items-start gap-3.5">
                                <div class="w-9 h-9 rounded-md bg-theme-light text-theme-primary flex items-center justify-center shrink-0 text-sm">
                                    <i class="fas fa-cube"></i>
                                </div>
                                <div>
                                    <h4 class="text-sm font-heading text-slate-900">Material Zinc Alloy 3D</h4>
                                    <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">Cetak timbul presisi dengan bobot kokoh dan sentuhan logam halus.</p>
                                </div>
                            </div>

                            <div class="bg-white border border-slate-200 rounded-lg p-4 shadow-sm flex items-start gap-3.5">
                                <div class="w-9 h-9 rounded-md bg-theme-light text-theme-primary flex items-center justify-center shrink-0 text-sm">
                                    <i class="fas fa-ribbon"></i>
                                </div>
                                <div>
                                    <h4 class="text-sm font-heading text-slate-900">Pita Leher Sublimasi</h4>
                                    <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">Pita tenun lembut bermotif resmi yang nyaman dan tahan keringat.</p>
                                </div>
                            </div>

                            <div class="bg-white border border-slate-200 rounded-lg p-4 shadow-sm flex items-start gap-3.5">
                                <div class="w-9 h-9 rounded-md bg-theme-light text-theme-primary flex items-center justify-center shrink-0 text-sm">
                                    <i class="fas fa-stopwatch"></i>
                                </div>
                                <div>
                                    <h4 class="text-sm font-heading text-slate-900">Kualifikasi Finisher COT</h4>
                                    <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">Dianugerahkan di garis finish bagi peserta resmi dalam batas waktu.</p>
                                </div>
                            </div>

                            <div class="bg-white border border-slate-200 rounded-lg p-4 shadow-sm flex items-start gap-3.5">
                                <div class="w-9 h-9 rounded-md bg-theme-light text-theme-primary flex items-center justify-center shrink-0 text-sm">
                                    <i class="fas fa-certificate"></i>
                                </div>
                                <div>
                                    <h4 class="text-sm font-heading text-slate-900">Hasil & E-Certificate</h4>
                                    <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">Terhubung langsung dengan rekapitulasi waktu resmi lomba.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Important Note Notice -->
                        <div class="p-4 rounded-lg bg-slate-50 border border-slate-200 flex items-start gap-3">
                            <div class="w-7 h-7 rounded-md bg-slate-200 text-slate-700 flex items-center justify-center shrink-0 text-xs mt-0.5">
                                <i class="fas fa-info"></i>
                            </div>
                            <p class="text-xs text-slate-600 leading-relaxed">
                                <strong class="text-slate-800">Ketentuan Medali:</strong> Medali finisher hanya diserahkan secara langsung di area race village pasca-finish. Panitia tidak melayani pengiriman medali untuk peserta yang tidak memulai lari (DNS) atau tidak menyelesaikan rute (DNF).
                            </p>
                        </div>
                    </div>

                </div>
            </div>
        </section>
        @endif

        @if(!empty($gpxDataList))
        <!-- Section: Rute Lomba & Profil Elevasi (GPX) -->
        <section id="route" class="py-20 bg-slate-50 border-b border-slate-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                
                <!-- Section Header -->
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-theme-primary">Navigasi Lomba</span>
                        <h2 class="text-3xl font-heading text-slate-900 mt-1">Rute Resmi & Profil Elevasi</h2>
                        <p class="text-slate-600 text-sm mt-1.5 max-w-2xl">
                            Jalur lomba terverifikasi dengan profil ketinggian presisi untuk membantu strategi pacing dan kesiapan fisik Anda.
                        </p>
                    </div>

                    <!-- Category Switcher Tabs & Database GPX Link -->
                    <div class="shrink-0 flex flex-wrap items-center gap-2">
                        @if(count($gpxDataList) > 1)
                            <div class="inline-flex p-1 bg-white border border-slate-200 rounded-md shadow-sm gap-1" id="gpx-category-tabs">
                                @foreach($gpxDataList as $gIdx => $gData)
                                    <button type="button" 
                                            onclick="switchGpxCategory({{ $gIdx }})"
                                            data-gpx-tab-idx="{{ $gIdx }}"
                                            class="gpx-tab-btn px-3 py-1.5 text-xs font-bold rounded-md transition cursor-pointer {{ $gIdx === 0 ? 'bg-theme-primary text-white shadow-sm' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                                        {{ $gData['category_name'] }}
                                    </button>
                                @endforeach
                            </div>
                        @endif

                        @if(!empty($gpxDataList[0]['detail_url']))
                            <a href="{{ $gpxDataList[0]['detail_url'] }}" 
                               id="btn-header-gpx-detail"
                               target="_blank"
                               class="px-3.5 py-1.5 rounded-md bg-white border border-slate-300 hover:border-theme-primary hover-text-theme-primary text-slate-700 text-xs font-bold transition shadow-sm flex items-center gap-1.5 whitespace-nowrap">
                                <i class="fas fa-database text-[11px] text-theme-primary"></i>
                                <span>Database GPX</span>
                                <i class="fas fa-arrow-up-right-from-square text-[10px] text-slate-400"></i>
                            </a>
                        @endif
                    </div>
                </div>

                @foreach($gpxDataList as $gIdx => $gData)
                <div id="gpx-tab-content-{{ $gIdx }}" class="gpx-tab-pane space-y-6 {{ $gIdx > 0 ? 'hidden' : '' }}">
                    
                    <!-- Telemetry Metrics Grid (4 Cards) -->
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                        <div class="bg-white border border-slate-200 rounded-lg p-4 sm:p-5 shadow-sm">
                            <div class="flex items-center justify-between text-slate-500 mb-2">
                                <span class="text-xs font-bold uppercase tracking-wider">Jarak Tempuh</span>
                                <div class="w-7 h-7 rounded-md bg-theme-light text-theme-primary flex items-center justify-center">
                                    <i class="fas fa-route text-xs"></i>
                                </div>
                            </div>
                            <div class="flex items-baseline gap-1.5">
                                <span class="text-2xl sm:text-3xl font-heading font-black text-slate-900 font-mono">{{ $gData['distance_formatted'] }}</span>
                                <span class="text-xs font-bold text-slate-500">KM</span>
                            </div>
                            <span class="block text-xs text-slate-500 mt-1">Kategori {{ $gData['category_name'] }}</span>
                        </div>

                        <div class="bg-white border border-slate-200 rounded-lg p-4 sm:p-5 shadow-sm">
                            <div class="flex items-center justify-between text-slate-500 mb-2">
                                <span class="text-xs font-bold uppercase tracking-wider">Elevasi Naik</span>
                                <div class="w-7 h-7 rounded-md bg-emerald-50 text-emerald-600 flex items-center justify-center">
                                    <i class="fas fa-arrow-trend-up text-xs"></i>
                                </div>
                            </div>
                            <div class="flex items-baseline gap-1.5">
                                <span class="text-2xl sm:text-3xl font-heading font-black text-emerald-600 font-mono">+{{ $gData['elevation_gain_m'] }}</span>
                                <span class="text-xs font-bold text-slate-500">m</span>
                            </div>
                            <span class="block text-xs text-slate-500 mt-1">Total Tanjakan (Gain)</span>
                        </div>

                        <div class="bg-white border border-slate-200 rounded-lg p-4 sm:p-5 shadow-sm">
                            <div class="flex items-center justify-between text-slate-500 mb-2">
                                <span class="text-xs font-bold uppercase tracking-wider">Elevasi Turun</span>
                                <div class="w-7 h-7 rounded-md bg-blue-50 text-blue-600 flex items-center justify-center">
                                    <i class="fas fa-arrow-trend-down text-xs"></i>
                                </div>
                            </div>
                            <div class="flex items-baseline gap-1.5">
                                <span class="text-2xl sm:text-3xl font-heading font-black text-blue-600 font-mono">-{{ $gData['elevation_loss_m'] }}</span>
                                <span class="text-xs font-bold text-slate-500">m</span>
                            </div>
                            <span class="block text-xs text-slate-500 mt-1">Total Turunan (Loss)</span>
                        </div>

                        <div class="bg-white border border-slate-200 rounded-lg p-4 sm:p-5 shadow-sm">
                            <div class="flex items-center justify-between text-slate-500 mb-2">
                                <span class="text-xs font-bold uppercase tracking-wider">Karakter Rute</span>
                                <div class="w-7 h-7 rounded-md bg-amber-50 text-amber-600 flex items-center justify-center">
                                    <i class="fas fa-mountain text-xs"></i>
                                </div>
                            </div>
                            <div class="flex items-baseline gap-1.5">
                                <span class="text-2xl sm:text-3xl font-heading font-black text-slate-900 uppercase font-mono">{{ $gData['route_type'] }}</span>
                            </div>
                            <span class="block text-xs text-slate-500 mt-1">Elevasi: {{ $gData['min_elevation'] }}m - {{ $gData['max_elevation'] }}m dpl</span>
                        </div>
                    </div>

                    <!-- Elevation Profile Vector SVG Card (Instant 0KB) -->
                    <div class="bg-white border border-slate-200 rounded-lg p-5 sm:p-6 shadow-sm space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                            <div class="flex items-center gap-2">
                                <div class="w-6 h-6 rounded bg-theme-light text-theme-primary flex items-center justify-center">
                                    <i class="fas fa-chart-area text-xs"></i>
                                </div>
                                <h3 class="text-sm font-bold text-slate-900">Profil Topografi & Kontur Ketinggian</h3>
                            </div>
                            <div class="flex items-center gap-3 text-xs font-mono text-slate-500">
                                <span>Min: <strong class="text-slate-800 font-bold">{{ $gData['min_elevation'] }}m</strong></span>
                                <span>Max: <strong class="text-slate-800 font-bold">{{ $gData['max_elevation'] }}m</strong></span>
                                <span>Gain: <strong class="text-emerald-600 font-bold">+{{ $gData['elevation_gain_m'] }}m</strong></span>
                            </div>
                        </div>

                        <!-- Pure Vector SVG -->
                        <div class="relative w-full h-32 sm:h-36 select-none bg-slate-50 rounded-md border border-slate-100 p-2 overflow-hidden">
                            <svg viewBox="0 0 800 140" preserveAspectRatio="none" class="w-full h-full block">
                                <defs>
                                    <linearGradient id="gpxElevGrad-{{ $gIdx }}" x1="0%" y1="0%" x2="0%" y2="100%">
                                        <stop offset="0%" stop-color="var(--theme-primary, #059669)" stop-opacity="0.32" />
                                        <stop offset="100%" stop-color="var(--theme-primary, #059669)" stop-opacity="0.02" />
                                    </linearGradient>
                                </defs>
                                <path d="{{ $gData['area_path'] }}" fill="url(#gpxElevGrad-{{ $gIdx }})" />
                                <path d="{{ $gData['line_path'] }}" fill="none" stroke="var(--theme-primary, #059669)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </div>

                        <div class="flex items-center justify-between text-[11px] font-mono text-slate-400 px-1">
                            <span>Titik Start (0 KM)</span>
                            <span>Separuh Rute ({{ number_format($gData['distance_km'] / 2, 1) }} KM)</span>
                            <span>Garis Finish ({{ $gData['distance_formatted'] }} KM)</span>
                        </div>
                    </div>

                    <!-- Lazy Loaded Interactive Leaflet Map Card -->
                    <div class="bg-white border border-slate-200 rounded-lg overflow-hidden shadow-sm">
                        <!-- Map Header & Action Toolbar -->
                        <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-2">
                                <div class="w-6 h-6 rounded bg-slate-200 text-slate-700 flex items-center justify-center">
                                    <i class="fas fa-map-marked-alt text-xs"></i>
                                </div>
                                <div>
                                    <span class="block text-xs font-bold text-slate-900">Peta Interaktif Jalur (GPX)</span>
                                    <span class="block text-[11px] text-slate-500">Kategori: {{ $gData['category_name'] }}</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 flex-wrap">
                                @if(!empty($gData['detail_url']))
                                    <a href="{{ $gData['detail_url'] }}" 
                                       target="_blank" 
                                       class="px-3 py-1.5 rounded-md border border-slate-300 hover:border-theme-primary bg-white hover:bg-slate-50 text-slate-700 hover-text-theme-primary text-xs font-bold transition flex items-center gap-1.5 shadow-sm"
                                       title="Buka rute ini di Database GPX RuangLari untuk navigasi GPS live, flyover 3D & PacePro">
                                        <i class="fas fa-arrow-up-right-from-square text-[11px] text-theme-primary"></i>
                                        <span>Buka di Database GPX</span>
                                    </a>
                                @endif
                                @if($gData['download_url'])
                                    <a href="{{ $gData['download_url'] }}" 
                                       download 
                                       class="px-3 py-1.5 rounded-md border border-slate-300 hover:border-theme-primary bg-white hover:bg-slate-50 text-slate-700 hover-text-theme-primary text-xs font-bold transition flex items-center gap-1.5 shadow-sm">
                                        <i class="fas fa-download text-[11px]"></i>
                                        <span>Unduh GPX</span>
                                    </a>
                                @endif
                            </div>
                        </div>

                        <!-- Map Canvas Container (Lazy Loaded On-Demand) -->
                        <div class="relative w-full h-[420px] bg-slate-900" id="gpx-map-container-{{ $gIdx }}">
                            
                            <!-- Placeholder Before Auto-load / User Click -->
                            <div id="gpx-placeholder-{{ $gIdx }}" class="absolute inset-0 z-10 flex flex-col items-center justify-center p-6 text-center bg-slate-900 text-white">
                                <div class="w-14 h-14 rounded-full bg-slate-800 border border-slate-700 text-theme-primary flex items-center justify-center mb-4 shadow-lg">
                                    <i class="fas fa-map-location-dot text-2xl"></i>
                                </div>
                                <h4 class="text-base font-bold text-white mb-1">Peta Rute {{ $gData['category_name'] }}</h4>
                                <p class="text-xs text-slate-400 max-w-md mb-5 leading-relaxed">
                                    Peta GPS interaktif dimuat otomatis saat rute dibuka untuk menjaga kecepatan browsing dan menghemat kuota data.
                                </p>
                                <div class="flex items-center gap-2 flex-wrap justify-center">
                                    <button type="button" 
                                            onclick="loadGpxMap({{ $gIdx }})" 
                                            id="btn-load-gpx-map-{{ $gIdx }}"
                                            class="px-5 py-2.5 rounded-md bg-theme-primary hover-bg-theme-primary text-white text-xs font-bold transition shadow flex items-center gap-2 cursor-pointer">
                                        <i class="fas fa-play text-xs"></i>
                                        <span>Buka Peta Interaktif</span>
                                    </button>
                                    @if(!empty($gData['detail_url']))
                                        <a href="{{ $gData['detail_url'] }}" 
                                           target="_blank" 
                                           class="px-4 py-2.5 rounded-md bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 hover:text-white text-xs font-bold transition shadow flex items-center gap-2">
                                            <i class="fas fa-database text-xs text-theme-primary"></i>
                                            <span>Buka di Database GPX</span>
                                        </a>
                                    @endif
                                </div>
                            </div>

                            <!-- Actual Map DOM element -->
                            <div id="gpx-live-map-{{ $gIdx }}" class="w-full h-full z-0"></div>
                        </div>
                    </div>

                </div>
                @endforeach

            </div>
        </section>
        @endif

        @if($showVenueSection)
        <!-- Section: Venue & Lokasi (Dinamis sesuai toggle Venue & RPC di Master Event) -->
        <section id="venue" class="py-20 bg-white border-b border-slate-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                    
                    <!-- Venue / RPC Info Panel -->
                    <div class="lg:col-span-5 space-y-6">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-theme-primary">Informasi Lokasi</span>
                            <h2 class="text-3xl font-heading text-slate-900 mt-1">
                                @if($rpcAmenityEnabled && $venueAmenityEnabled)
                                    Pengambilan Race Pack &amp; Venue
                                @elseif($rpcAmenityEnabled)
                                    Pengambilan Race Pack (RPC)
                                @else
                                    Lokasi &amp; Venue Acara
                                @endif
                            </h2>
                            <p class="text-slate-600 text-sm mt-2">
                                @if($rpcAmenityEnabled)
                                    Pastikan membawa identitas diri (KTP/SIM) dan bukti E-Ticket saat pengambilan race pack collection (RPC).
                                @else
                                    Informasi titik kumpul, lokasi start, dan akses menuju venue perlombaan.
                                @endif
                            </p>
                        </div>

                        <div class="bg-slate-50 border border-slate-200 rounded-lg p-6 space-y-4">
                            @if($rpcAmenityEnabled)
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-md bg-theme-light text-theme-primary flex items-center justify-center shrink-0 mt-0.5">
                                    <i class="fas fa-box text-xs"></i>
                                </div>
                                <div>
                                    <span class="block text-xs font-bold uppercase text-slate-500">Lokasi RPC</span>
                                    <span class="text-sm font-bold text-slate-900">{{ $event->rpc_location_name ?: ($event->location_name ?? 'To Be Announced') }}</span>
                                    <p class="text-xs text-slate-500 mt-0.5">{{ $event->rpc_location_address ?: ($event->location_address ?? '') }}</p>
                                </div>
                            </div>

                            <div class="flex items-start gap-3 border-t border-slate-200 pt-3">
                                <div class="w-8 h-8 rounded-md bg-theme-light text-theme-primary flex items-center justify-center shrink-0 mt-0.5">
                                    <i class="fas fa-clock text-xs"></i>
                                </div>
                                <div>
                                    <span class="block text-xs font-bold uppercase text-slate-500">Jadwal Pengambilan</span>
                                    <span class="text-sm font-bold text-slate-900">H-1 Sebelum Hari Lomba</span>
                                    <p class="text-xs text-slate-500 mt-0.5">10:00 - 20:00 WIB</p>
                                </div>
                            </div>
                            @endif

                            @if($venueAmenityEnabled)
                            <div class="flex items-start gap-3 {{ $rpcAmenityEnabled ? 'border-t border-slate-200 pt-3' : '' }}">
                                <div class="w-8 h-8 rounded-md bg-theme-light text-theme-primary flex items-center justify-center shrink-0 mt-0.5">
                                    <i class="fas fa-flag-checkered text-xs"></i>
                                </div>
                                <div>
                                    <span class="block text-xs font-bold uppercase text-slate-500">Titik Kumpul &amp; Start</span>
                                    <span class="text-sm font-bold text-slate-900">{{ $event->location_name ?? 'Lokasi Utama Acara' }}</span>
                                    <p class="text-xs text-slate-500 mt-0.5">{{ $event->location_address ?? '' }}</p>
                                </div>
                            </div>

                            @if($venueParkingInfo !== '')
                            <div class="flex items-start gap-3 border-t border-slate-200 pt-3">
                                <div class="w-8 h-8 rounded-md bg-theme-light text-theme-primary flex items-center justify-center shrink-0 mt-0.5">
                                    <i class="fas fa-parking text-xs"></i>
                                </div>
                                <div>
                                    <span class="block text-xs font-bold uppercase text-slate-500">Parkir &amp; Akses Venue</span>
                                    <p class="text-xs text-slate-600 mt-0.5 leading-relaxed">{!! nl2br(e($venueParkingInfo)) !!}</p>
                                </div>
                            </div>
                            @endif
                            @endif

                            @if($event->location_lat && $event->location_lng)
                            <div class="pt-2">
                                <a href="https://www.google.com/maps/dir/?api=1&destination={{ $event->location_lat }},{{ $event->location_lng }}" target="_blank" class="w-full py-2.5 rounded-md bg-white border border-slate-300 hover:bg-slate-100 text-slate-800 text-xs font-bold transition flex items-center justify-center gap-2">
                                    <i class="fas fa-directions text-theme-primary"></i>
                                    <span>Petunjuk Arah Google Maps</span>
                                </a>
                            </div>
                            @endif
                        </div>
                    </div>

                    <!-- Map Container -->
                    <div class="lg:col-span-7">
                        <div class="bg-white border border-slate-200 rounded-lg overflow-hidden shadow-sm h-[400px] relative">
                            @if($event->map_embed_url)
                                <iframe src="{{ $event->map_embed_url }}" class="w-full h-full border-0" allowfullscreen="" loading="lazy"></iframe>
                            @elseif($event->location_lat && $event->location_lng)
                                <iframe src="https://maps.google.com/maps?q={{ $event->location_lat }},{{ $event->location_lng }}&hl=id&z=15&output=embed" class="w-full h-full border-0" allowfullscreen="" loading="lazy"></iframe>
                            @else
                                <div class="w-full h-full bg-slate-100 flex flex-col items-center justify-center p-6 text-center text-slate-400">
                                    <i class="fas fa-map-marked-alt text-4xl mb-3 text-slate-300"></i>
                                    <span class="text-sm font-bold text-slate-600">{{ $event->location_name ?? 'Peta Lokasi' }}</span>
                                    <span class="text-xs text-slate-500 mt-1 max-w-sm">{{ $event->location_address ?? 'Titik peta akan diperbarui oleh panitia penyelenggara.' }}</span>
                                </div>
                            @endif
                        </div>
                    </div>

                </div>
            </div>
        </section>
        @endif

        <!-- Section: Hadiah Pemenang -->
        @include('events.partials.prizes-section', ['categories' => $categories, 'isDark' => false, 'variant' => 'light-clean'])

        <!-- Section: Custom Section (e.g. Free Shuttle / Info Tambahan) -->
        @include('events.partials.custom-section', ['event' => $event, 'isDark' => false, 'variant' => 'light-clean'])

        @if($showInfoSection)
        <!-- Section: Info, Rundown, What To Bring & FAQ (Dinamis dari Master Event) -->
        <section id="info" class="py-20 bg-slate-50 border-b border-slate-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
                @if($hasRundown || $hasFaq)
                <div class="{{ ($hasRundown && $hasFaq) ? 'grid grid-cols-1 lg:grid-cols-12 gap-12' : 'max-w-4xl mx-auto' }}">
                    
                    @if($hasRundown)
                    <!-- Rundown Column -->
                    <div class="{{ $hasFaq ? 'lg:col-span-5' : 'w-full' }} space-y-6">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-theme-primary">Rundown Kegiatan</span>
                            <h2 class="text-2xl sm:text-3xl font-heading text-slate-900 mt-1">Jadwal Race Day</h2>
                            <p class="text-slate-600 text-xs sm:text-sm mt-1">Waktu dapat disesuaikan dengan pengumuman panitia di area lomba.</p>
                        </div>

                        <div class="bg-white border border-slate-200 rounded-lg p-5 divide-y divide-slate-100 shadow-sm text-sm">
                            @foreach($dynamicRundowns as $item)
                                @php
                                    $isHighlight = !empty($item['is_highlight']);
                                @endphp
                                <div class="py-3 flex justify-between items-center {{ $isHighlight ? 'bg-theme-surface border border-theme-light -mx-5 px-5 rounded my-1' : '' }}">
                                    <div class="flex flex-col">
                                        <span class="font-bold {{ $isHighlight ? 'text-theme-primary font-mono' : 'text-slate-900' }}">{{ $item['time'] ?? '' }}</span>
                                        @if(!empty($item['description']))
                                            <span class="text-[11px] text-slate-500 mt-0.5">{{ $item['description'] }}</span>
                                        @endif
                                    </div>
                                    <span class="{{ $isHighlight ? 'font-bold text-slate-900' : 'text-slate-600' }} text-xs text-right max-w-[55%]">{{ $item['title'] ?? '' }}</span>
                                </div>
                            @endforeach
                        </div>

                        <!-- Race Rules Button -->
                        @if($event->terms_and_conditions)
                        <div>
                            <button type="button" onclick="openTermsModal()" class="w-full py-3 rounded-md border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-bold transition flex items-center justify-center gap-2">
                                <i class="fas fa-file-shield text-slate-500"></i>
                                <span>Lihat Peraturan &amp; Syarat Ketentuan Lomba</span>
                            </button>
                        </div>
                        @endif
                    </div>
                    @endif

                    @if($hasFaq)
                    <!-- FAQ Column -->
                    <div class="{{ $hasRundown ? 'lg:col-span-7' : 'w-full' }} space-y-6" id="faq">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-theme-primary">Pertanyaan Umum</span>
                            <h2 class="text-2xl sm:text-3xl font-heading text-slate-900 mt-1">Frequently Asked Questions</h2>
                            <p class="text-slate-600 text-xs sm:text-sm mt-1">Jawaban cepat atas pertanyaan seputar pendaftaran dan hari lomba.</p>
                        </div>

                        <div class="space-y-3">
                            @foreach($faqs as $f)
                            <div class="bg-white border border-slate-200 rounded-lg overflow-hidden shadow-sm">
                                <button type="button" class="w-full px-5 py-4 text-left font-bold text-slate-900 text-sm flex justify-between items-center hover:bg-slate-50 transition" onclick="toggleFaq(this)">
                                    <span>{{ $f['question'] }}</span>
                                    <i class="fas fa-chevron-down text-slate-400 text-xs transition duration-200"></i>
                                </button>
                                <div class="px-5 pb-4 text-xs text-slate-600 leading-relaxed hidden border-t border-slate-100 pt-3">
                                    {!! nl2br(e($f['answer'])) !!}
                                </div>
                            </div>
                            @endforeach
                        </div>

                        @if(!$hasRundown && $event->terms_and_conditions)
                        <div class="pt-2">
                            <button type="button" onclick="openTermsModal()" class="w-full py-3 rounded-md border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-bold transition flex items-center justify-center gap-2">
                                <i class="fas fa-file-shield text-slate-500"></i>
                                <span>Lihat Peraturan &amp; Syarat Ketentuan Lomba</span>
                            </button>
                        </div>
                        @endif
                    </div>
                    @endif

                </div>
                @endif

                @if($hasWhatToBring)
                <div class="{{ ($hasRundown || $hasFaq) ? '' : 'max-w-4xl mx-auto' }} bg-white border border-slate-200 rounded-lg p-6 shadow-sm">
                    <span class="text-xs font-bold uppercase tracking-wider text-theme-primary">Persiapan Peserta</span>
                    <h3 class="text-xl font-heading text-slate-900 mt-1 mb-4">Perlengkapan yang Perlu Dibawa</h3>
                    <ul class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 text-sm text-slate-700">
                        @foreach($whatToBringItems as $wtbItem)
                            <li class="flex items-start gap-2.5 bg-slate-50 border border-slate-200 rounded-md px-3.5 py-2.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-theme-primary mt-2 shrink-0"></span>
                                <span class="text-xs font-medium text-slate-800 leading-relaxed">{{ $wtbItem }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
                @endif
            </div>
        </section>
        @endif

        <!-- Section: Daftar Peserta (Jika Diaktifkan) -->
        @if(($hasPaidParticipants ?? false) && $event->show_participant_list)
        <section id="participants-list" class="py-20 bg-white border-b border-slate-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-2xl mx-auto mb-10">
                    <span class="text-xs font-bold uppercase tracking-wider text-theme-primary">Komunitas & Runner</span>
                    <h2 class="text-3xl font-heading text-slate-900 mt-1">Daftar Peserta Terdaftar</h2>
                    <p class="text-slate-600 text-sm mt-1">Data pelari yang telah menyelesaikan proses registrasi dan pembayaran terkonfirmasi.</p>
                </div>
                
                <div id="vue-participants-app" class="bg-slate-50 border border-slate-200 rounded-lg p-6 shadow-sm">
                    @include('events.partials.participants-table-light')
                </div>
            </div>
        </section>
        @endif

        <!-- Section: Formulir Pendaftaran (Utama) -->
        <section id="register" class="py-20 bg-slate-50 border-b border-slate-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                
                <div class="mb-10 text-center max-w-2xl mx-auto">
                    <span class="text-xs font-bold uppercase tracking-wider text-theme-primary">Registrasi Resmi</span>
                    <h2 class="text-3xl sm:text-4xl font-heading text-slate-900 mt-1">Formulir Pendaftaran</h2>
                    <p class="text-slate-600 text-sm mt-2">
                        Isi data penanggung jawab dan peserta sesuai kartu identitas (KTP/SIM). Mendukung pendaftaran perorangan maupun banyak peserta sekaligus.
                    </p>
                </div>

                @if(!$isRegOpen)
                    <div class="max-w-2xl mx-auto bg-white border border-slate-200 rounded-lg p-10 text-center shadow-sm">
                        <div class="w-14 h-14 rounded-md bg-red-50 text-red-600 flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-lock text-xl"></i>
                        </div>
                        <h3 class="text-2xl font-heading text-slate-900 mb-2">{{ $isAllCategoriesSoldOut ? 'Kuota Pendaftaran Penuh' : 'Pendaftaran Ditutup' }}</h3>
                        <p class="text-slate-600 text-sm leading-relaxed mb-6">
                            {{ $isAllCategoriesSoldOut ? 'Mohon maaf, seluruh slot peserta untuk event ini telah habis terjual. Pantau pembaruan info di media sosial resmi.' : 'Mohon maaf, kuota peserta telah terpenuhi atau batas waktu registrasi telah berakhir. Pantau pembaruan info di media sosial resmi.' }}
                        </p>
                        <a href="{{ url('/') }}" class="px-6 py-2.5 rounded-md bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs transition">
                            Cari Event Lari Lainnya
                        </a>
                    </div>
                @else
                    
                    <!-- Alert Status Banner -->
                    @if(request('payment') === 'pending')
                    <div id="pendingPaymentAlert" class="max-w-5xl mx-auto mb-8 bg-amber-50 border border-amber-300 text-amber-900 rounded-lg p-5 shadow-sm scroll-mt-28">
                        <div class="flex items-start gap-4">
                            <div class="w-8 h-8 rounded-md bg-amber-200 text-amber-800 flex items-center justify-center shrink-0">
                                <i class="fas fa-hourglass-half text-sm"></i>
                            </div>
                            <div class="flex-1">
                                <h4 class="font-bold text-sm">Menunggu Penyelesaian Pembayaran</h4>
                                <p class="text-xs text-amber-800 mt-0.5">
                                    Anda memiliki transaksi yang belum selesai. Jika popup pembayaran sebelumnya tertutup, Anda dapat melanjutkannya tanpa perlu mengisi ulang data.
                                </p>
                                <div class="mt-3">
                                    <a href="{{ route('events.payments.continue', $event->slug) }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-md bg-amber-400 hover:bg-amber-300 text-black font-bold text-xs transition shadow-sm">
                                        <span>Lanjutkan Pembayaran Sebelumnya</span>
                                        <i class="fas fa-arrow-right text-xs"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    @elseif(request('payment') === 'success')
                    <div class="max-w-5xl mx-auto mb-8 bg-emerald-50 border border-emerald-300 text-emerald-900 rounded-lg p-5 shadow-sm">
                        <div class="flex items-center gap-4">
                            <div class="w-8 h-8 rounded-md bg-emerald-200 text-emerald-800 flex items-center justify-center shrink-0">
                                <i class="fas fa-check text-sm"></i>
                            </div>
                            <div>
                                <h4 class="font-bold text-sm">Pembayaran Berhasil Dikonfirmasi</h4>
                                <p class="text-xs text-emerald-800 mt-0.5">
                                    Terima kasih telah mendaftar. E-Ticket dan detail kepesertaan telah dikirimkan ke email PIC Anda.
                                </p>
                            </div>
                        </div>
                    </div>
                    @endif

                    @if(isset($errors) && $errors->any())
                    <div class="max-w-5xl mx-auto mb-8 bg-red-50 border border-red-300 text-red-900 rounded-lg p-5 shadow-sm">
                        <h4 class="font-bold text-xs uppercase tracking-wider mb-2">Mohon Periksa Kembali Isian Formulir:</h4>
                        <ul class="list-disc pl-5 space-y-1 text-xs text-red-800">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                    <!-- Main Form -->
                    <form action="{{ route('events.register.store', ['slug' => $event->slug]) }}" method="POST" id="registrationForm" novalidate class="max-w-7xl mx-auto">
                        @csrf

                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                            
                            <!-- Left: PIC and Participants (8 cols) -->
                            <div class="lg:col-span-8 space-y-8">
                                
                                <!-- Step 1: Data PIC (hidden in 1-form direct mode; auto-synced from participant #1) -->
                                <div id="picStepCard" class="{{ $isSingleParticipantOnly ? 'hidden' : 'bg-white border border-slate-200 rounded-lg p-6 shadow-sm' }}">
                                    <div class="border-b border-slate-100 pb-3 mb-5 flex items-center justify-between">
                                        <div class="flex items-center gap-2.5">
                                            <span class="w-7 h-7 rounded-md bg-theme-primary text-white font-heading text-xs flex items-center justify-center">1</span>
                                            <h3 class="text-base font-heading text-slate-900">Data Penanggung Jawab (PIC)</h3>
                                        </div>
                                        <span class="text-xs text-slate-400">Penerima E-Ticket & Notifikasi</span>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                        <div>
                                            <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Nama Lengkap PIC</label>
                                            <input type="text" name="pic_name" value="{{ old('pic_name') }}" {{ $isSingleParticipantOnly ? '' : 'required' }} class="input-light w-full px-3 py-2.5" placeholder="Sesuai KTP">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Email PIC</label>
                                            <input type="email" name="pic_email" value="{{ old('pic_email') }}" {{ $isSingleParticipantOnly ? '' : 'required' }} class="input-light w-full px-3 py-2.5" placeholder="email@contoh.com">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">No. WhatsApp PIC</label>
                                            <input type="text" name="pic_phone" value="{{ old('pic_phone') }}" {{ $isSingleParticipantOnly ? '' : 'required' }} minlength="10" maxlength="15" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '')" class="input-light w-full px-3 py-2.5" placeholder="0812xxxxxxxx">
                                        </div>
                                    </div>
                                </div>

                                <!-- Step 2: Data Peserta Multi (or Step 1 in 1-form direct mode) -->
                                <div class="bg-white border border-slate-200 rounded-lg p-6 shadow-sm">
                                    <div class="border-b border-slate-100 pb-3 mb-5 flex flex-wrap items-center justify-between gap-3">
                                        <div class="flex items-center gap-2.5">
                                            <span class="w-7 h-7 rounded-md bg-theme-primary text-white font-heading text-xs flex items-center justify-center">{{ $isSingleParticipantOnly ? '1' : '2' }}</span>
                                            <h3 class="text-base font-heading text-slate-900">{{ $isSingleParticipantOnly ? 'Data Pendaftar' : 'Data Peserta Lomba' }}</h3>
                                        </div>
                                        @if($isSingleParticipantOnly)
                                            <span class="text-xs text-slate-500">Penerima E-Ticket &amp; Notifikasi</span>
                                        @else
                                            <button type="button" id="addParticipantTop" class="px-3.5 py-1.5 rounded-md bg-theme-light border border-theme-light text-theme-primary hover-bg-theme-primary hover:text-white text-xs font-bold transition flex items-center gap-1.5">
                                                <i class="fas fa-plus text-[10px]"></i>
                                                <span>Tambah Peserta</span>
                                            </button>
                                        @endif
                                    </div>

                                    <!-- Participants Wrapper -->
                                    <div id="participantsWrapper" class="space-y-6">
                                        
                                        <!-- Participant Card Template #1 -->
                                        <div class="participant-item {{ $isSingleParticipantOnly ? '' : 'bg-slate-50 border border-slate-200 rounded-lg p-5 transition hover:border-slate-300' }}" data-index="0">
                                            
                                            @if(!$isSingleParticipantOnly)
                                            <!-- Participant Top Bar -->
                                            <div class="flex flex-wrap items-center justify-between border-b border-slate-200 pb-3 mb-4 gap-2">
                                                <div class="flex items-center gap-2">
                                                    <span class="px-2 py-0.5 rounded bg-slate-900 text-white text-[11px] font-heading participant-title">
                                                        PESERTA #1
                                                    </span>
                                                    <button type="button" class="copy-pic-btn text-[10px] font-bold px-2 py-1 rounded bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 transition" onclick="copyFromPic(this)">
                                                        Isi Data PIC
                                                    </button>
                                                    <button type="button" class="copy-prev-btn text-[10px] font-bold px-2 py-1 rounded bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 transition hidden" onclick="copyFromPrev(this)">
                                                        Salin Peserta Sebelumnya
                                                    </button>
                                                </div>
                                                <button type="button" class="remove-participant text-xs font-bold text-red-600 hover:text-red-800 transition hidden">
                                                    Hapus Peserta
                                                </button>
                                            </div>
                                            @endif

                                            <div class="space-y-4">
                                                <!-- Category Selection -->
                                                <div>
                                                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">{{ $categoryLabels['form_label'] }}</label>
                                                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5">
                                                        @foreach($categories as $cat)
                                                        @php
                                                            $nowRadioPrice = now();
                                                            $pRegular = (int) ($cat->price_regular ?? 0);
                                                            $pEarly = (int) ($cat->price_early ?? 0);
                                                            $pLate = (int) ($cat->price_late ?? 0);
                                                            $pDisplay = $pRegular;
                                                            if ($cat->early_bird_end_at && $nowRadioPrice->lte($cat->early_bird_end_at) && $pEarly > 0) {
                                                                $pDisplay = $pEarly;
                                                            } elseif ($cat->late_bird_start_at && $nowRadioPrice->gte($cat->late_bird_start_at) && $pLate > 0) {
                                                                $pDisplay = $pLate;
                                                            }
                                                            $catSoldOut = !empty($categorySoldOutMap[$cat->id]);
                                                            $catShouldCheck = !$catSoldOut && ($firstAvailableCategoryId !== null ? ((int) $cat->id === (int) $firstAvailableCategoryId) : $loop->first);
                                                        @endphp
                                                        <label class="{{ $catSoldOut ? 'cursor-not-allowed opacity-60 select-none' : 'cursor-pointer' }} relative block">
                                                            <input type="radio" name="participants[0][category_id]" value="{{ $cat->id }}" class="cat-radio peer sr-only" data-price="{{ $pDisplay }}" data-min-age="{{ $cat->min_age ?? '' }}" data-max-age="{{ $cat->max_age ?? '' }}" data-cat-name="{{ $cat->name }}" required {{ $catSoldOut ? 'disabled' : '' }} {{ $catShouldCheck ? 'checked' : '' }}>
                                                            <div class="p-3 {{ $catSoldOut ? 'bg-slate-100 border-slate-200' : 'bg-white border-slate-300 hover:border-slate-400' }} border rounded-md transition">
                                                                <div class="flex justify-between items-center gap-2">
                                                                    <span class="font-bold text-xs {{ $catSoldOut ? 'text-slate-500' : 'text-slate-900' }}">{{ $cat->name }}</span>
                                                                    @if($catSoldOut)
                                                                        <span class="text-[10px] font-bold uppercase text-rose-600">HABIS</span>
                                                                    @elseif($pDisplay > 0)
                                                                        <span class="text-xs font-mono font-bold text-theme-primary cat-price">Rp {{ number_format($pDisplay/1000, 0) }}k</span>
                                                                    @endif
                                                                </div>
                                                                @php
                                                                    $catMetaParts = [];
                                                                    if (($cat->distance_km ?? 0) > 0) $catMetaParts[] = $cat->distance_km . 'K';
                                                                    if (($cat->cot_hours ?? 0) > 0) $catMetaParts[] = 'COT ' . $cat->cot_hours . ' Jam';
                                                                    if ($cat->min_age !== null && $cat->max_age !== null) $catMetaParts[] = 'Usia ' . $cat->min_age . '-' . $cat->max_age . ' Thn';
                                                                    elseif ($cat->min_age !== null) $catMetaParts[] = 'Min. ' . $cat->min_age . ' Thn';
                                                                    elseif ($cat->max_age !== null) $catMetaParts[] = 'Maks. ' . $cat->max_age . ' Thn';
                                                                @endphp
                                                                @if(!empty($catMetaParts))
                                                                    <span class="text-[10px] text-slate-500 block mt-0.5">{{ implode(' • ', $catMetaParts) }}</span>
                                                                @endif
                                                            </div>
                                                        </label>
                                                        @endforeach
                                                    </div>
                                                </div>

                                                @if($showKtpOcr)
                                                <!-- Auto-Fill Identity Card Upload (KTP / KIA / SIM via GPT-4 Vision) -->
                                                <div class="id-ocr-box bg-white border border-slate-200 rounded-md p-3.5">
                                                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                                        <div class="min-w-0">
                                                            <div class="text-xs font-bold text-slate-900">Isi Otomatis dari Foto KTP / KIA / SIM</div>
                                                            <p class="text-[11px] text-slate-600 mt-0.5 leading-snug">Unggah foto kartu identitas untuk mengisi nama, NIK, tanggal lahir, jenis kelamin, dan alamat secara otomatis. Foto tidak disimpan di server.</p>
                                                        </div>
                                                        <label class="id-ocr-trigger shrink-0 inline-flex items-center justify-center px-3.5 py-2 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer transition duration-150 self-start sm:self-center">
                                                            <span class="id-ocr-btn-label">Upload Foto KTP/KIA/SIM</span>
                                                            <input type="file" accept="image/*" class="sr-only id-ocr-input" onchange="handleParticipantIdOcr(this)">
                                                        </label>
                                                    </div>
                                                    <div class="id-ocr-status hidden mt-2.5 text-xs rounded-md px-3 py-2"></div>
                                                </div>
                                                @endif

                                                <!-- Names and Gender -->
                                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                                    <div class="sm:col-span-2">
                                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Nama Peserta <span class="text-rose-600">*</span></label>
                                                        <input type="text" name="participants[0][name]" required class="input-light w-full px-3 py-2 text-sm" placeholder="Nama lengkap sesuai identitas">
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Jenis Kelamin <span class="text-rose-600">*</span></label>
                                                        <select name="participants[0][gender]" required class="input-light w-full px-3 py-2 text-sm">
                                                            <option value="">Pilih</option>
                                                            <option value="male">Laki-laki</option>
                                                            <option value="female">Perempuan</option>
                                                        </select>
                                                    </div>
                                                </div>

                                                <!-- Contact Info -->
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                    <div>
                                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Email Peserta <span class="text-rose-600">*</span></label>
                                                        <input type="email" name="participants[0][email]" required class="input-light w-full px-3 py-2 text-sm participant-email" placeholder="email@peserta.com">
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">No. WhatsApp / HP <span class="text-rose-600">*</span></label>
                                                        <input type="text" name="participants[0][phone]" required minlength="10" maxlength="15" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '')" class="input-light w-full px-3 py-2 text-sm" placeholder="0812xxxxxxxx">
                                                    </div>
                                                </div>

                                                @if($showIdCard || $showDob)
                                                <!-- NIK & Date of Birth -->
                                                <div class="grid grid-cols-1 {{ ($showIdCard && $showDob) ? 'sm:grid-cols-2' : '' }} gap-3">
                                                    @if($showIdCard)
                                                    <div>
                                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">
                                                            NIK (KTP / KIA)
                                                            @if($idCardRequired)<span class="text-rose-600">*</span>@else <span class="font-normal text-slate-500 normal-case">(Opsional)</span>@endif
                                                        </label>
                                                        <input type="text" name="participants[0][id_card]" {{ $idCardRequired ? 'required' : '' }} minlength="16" maxlength="16" inputmode="numeric" pattern="[0-9]{16}" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 16)" class="input-light w-full px-3 py-2 text-sm font-mono" placeholder="{{ $idCardRequired ? '16 digit NIK (KTP / KIA)' : '16 digit NIK (Opsional)' }}">
                                                    </div>
                                                    @endif
                                                    @if($showDob)
                                                    <div>
                                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">
                                                            Tanggal Lahir
                                                            @if($dobRequired)<span class="text-rose-600">*</span>@else <span class="font-normal text-slate-500 normal-case">(Opsional)</span>@endif
                                                        </label>
                                                        <input type="date" name="participants[0][date_of_birth]" {{ $dobRequired ? 'required' : '' }} class="input-light w-full px-3 py-2 text-sm">
                                                    </div>
                                                    @endif
                                                </div>
                                                @endif

                                                @if($showAddress)
                                                <!-- Address -->
                                                <div>
                                                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">
                                                        Alamat Lengkap
                                                        @if($addressRequired)<span class="text-rose-600">*</span>@else <span class="font-normal text-slate-500 normal-case">(Opsional)</span>@endif
                                                    </label>
                                                    <textarea name="participants[0][address]" {{ $addressRequired ? 'required' : '' }} maxlength="500" rows="2" class="input-light w-full px-3 py-2 text-sm" placeholder="{{ $addressRequired ? 'Alamat domisili lengkap' : 'Alamat domisili lengkap (Opsional)' }}"></textarea>
                                                </div>
                                                @endif

                                                @if($showEmergency)
                                                <!-- Emergency Contact -->
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                    <div>
                                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">
                                                            Nama Kontak Darurat
                                                            @if($emergencyRequired)<span class="text-rose-600">*</span>@else <span class="font-normal text-slate-500 normal-case">(Opsional)</span>@endif
                                                        </label>
                                                        <input type="text" name="participants[0][emergency_contact_name]" {{ $emergencyRequired ? 'required' : '' }} class="input-light w-full px-3 py-2 text-sm" placeholder="Nama keluarga/rekan">
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">
                                                            No. Kontak Darurat
                                                            @if($emergencyRequired)<span class="text-rose-600">*</span>@else <span class="font-normal text-slate-500 normal-case">(Opsional)</span>@endif
                                                        </label>
                                                        <input type="text" name="participants[0][emergency_contact_number]" {{ $emergencyRequired ? 'required' : '' }} minlength="10" maxlength="15" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '')" class="input-light w-full px-3 py-2 text-sm" placeholder="08xxxxxxxxxx">
                                                    </div>
                                                </div>
                                                @endif

                                                @include('events.partials.dynamic-extra-fields', ['mode' => 'light', 'fieldCfg' => $fieldCfg])

                                                @if($showJersey || $showBloodType || $showTargetTime)
                                                <!-- Jersey Size, Blood Type & Target Time -->
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-start">
                                                    @if($showJersey)
                                                    <div>
                                                        <div class="flex justify-between items-center mb-1">
                                                            <label class="text-xs font-bold text-slate-700 uppercase">
                                                                Ukuran Jersey
                                                                @if($jerseyRequired)<span class="text-rose-600">*</span>@else <span class="font-normal text-slate-500 normal-case">(Opsional)</span>@endif
                                                            </label>
                                                            <button type="button" onclick="openLightbox('{{ $event->jersey_chart_url }}')" class="text-[11px] font-bold text-theme-primary hover:underline">
                                                                Panduan Ukuran
                                                            </button>
                                                        </div>
                                                        @php
                                                            $sizes = $event->jersey_sizes ?? ['XS','S','M','L','XL','2XL','3XL'];
                                                        @endphp
                                                        <select name="participants[0][jersey_size]" {{ $jerseyRequired ? 'required' : '' }} class="input-light w-full px-3 py-2 text-sm">
                                                            <option value="">-- Pilih Ukuran Jersey --</option>
                                                            @foreach($sizes as $sz)
                                                                @php
                                                                    $stk = $jerseyStockData[$sz] ?? null;
                                                                    $isOut = $stk !== null && $stk['remaining'] <= 0;
                                                                    $isLow = $stk !== null && $stk['remaining'] > 0 && $stk['remaining'] <= 5;
                                                                    $label = $sz;
                                                                    if ($isOut) $label .= ' - HABIS';
                                                                    elseif ($isLow) $label .= ' - Sisa ' . $stk['remaining'];
                                                                @endphp
                                                                <option value="{{ $sz }}" {{ $isOut ? 'disabled' : '' }}>{{ $label }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    @endif

                                                    @if($showBloodType)
                                                    <div>
                                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">
                                                            Golongan Darah
                                                            @if($bloodTypeRequired)<span class="text-rose-600">*</span>@else <span class="font-normal text-slate-500 normal-case">(Opsional)</span>@endif
                                                        </label>
                                                        <select name="participants[0][blood_type]" {{ $bloodTypeRequired ? 'required' : '' }} class="input-light w-full px-3 py-2 text-sm">
                                                            <option value="">-- Pilih Golongan Darah --</option>
                                                            <option value="A">A</option>
                                                            <option value="B">B</option>
                                                            <option value="AB">AB</option>
                                                            <option value="O">O</option>
                                                        </select>
                                                    </div>
                                                    @endif

                                                    @if($showTargetTime)
                                                    <div>
                                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">
                                                            Target Waktu
                                                            @if($targetTimeRequired)<span class="text-rose-600">*</span>@else <span class="font-normal text-slate-500 normal-case">(Opsional)</span>@endif
                                                        </label>
                                                        <input type="text" name="participants[0][target_time]" {{ $targetTimeRequired ? 'required' : '' }} placeholder="01:30:00 (JJ:MM:DD)" class="input-light w-full px-3 py-2 text-sm font-mono">
                                                    </div>
                                                    @endif
                                                </div>
                                                @endif

                                                @if($showStravaField)
                                                <div>
                                                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">
                                                        Tautan Aktivitas Strava
                                                        @if($stravaRequired)<span class="text-rose-600">*</span>@else <span class="font-normal text-slate-500 normal-case">(Opsional)</span>@endif
                                                    </label>
                                                    <input type="url" name="participants[0][strava_url]" {{ $stravaRequired ? 'required' : '' }} placeholder="https://www.strava.com/activities/..." class="input-light w-full px-3 py-2 text-sm">
                                                </div>
                                                @endif

                                                <!-- Add-ons (If available) -->
                                                @php
                                                    $eventAddonsList = $event->addons_with_quota ?? [];
                                                @endphp
                                                @if(!empty($eventAddonsList))
                                                <div class="border-t border-slate-200 pt-3">
                                                    <label class="block text-xs font-bold text-slate-700 uppercase mb-2">Pilihan Add-On Tambahan</label>
                                                    <div class="space-y-2">
                                                        @foreach($eventAddonsList as $addon)
                                                        @php
                                                            $aIdx = $addon['index'];
                                                            $isSoldOut = !empty($addon['is_sold_out']);
                                                            $hasQuota = ($addon['quota'] ?? null) !== null;
                                                        @endphp
                                                        <label class="flex items-center justify-between p-2.5 rounded-md border transition {{ $isSoldOut ? 'bg-slate-50 border-slate-200 opacity-60 cursor-not-allowed select-none' : 'bg-white border-slate-200 hover:border-theme-primary cursor-pointer' }}">
                                                            <div class="flex items-center gap-2.5">
                                                                <input type="checkbox" name="participants[0][addons][{{ $aIdx }}][selected]" value="1" class="addon-checkbox w-4 h-4 rounded text-theme-primary border-slate-300 {{ $isSoldOut ? 'cursor-not-allowed' : '' }}" data-price="{{ $addon['price'] ?? 0 }}" {{ $isSoldOut ? 'disabled' : '' }}>
                                                                <input type="hidden" name="participants[0][addons][{{ $aIdx }}][name]" value="{{ $addon['name'] }}" {{ $isSoldOut ? 'disabled' : '' }}>
                                                                <input type="hidden" name="participants[0][addons][{{ $aIdx }}][price]" value="{{ $addon['price'] ?? 0 }}" {{ $isSoldOut ? 'disabled' : '' }}>
                                                                <div class="flex flex-col">
                                                                    <span class="text-xs font-bold {{ $isSoldOut ? 'text-slate-500' : 'text-slate-800' }}">{{ $addon['name'] }}</span>
                                                                    @if($hasQuota)
                                                                        <span class="text-[10px] font-semibold {{ $isSoldOut ? 'text-rose-600' : 'text-slate-500' }}">
                                                                            {{ $isSoldOut ? 'Stok Habis' : 'Sisa kuota: ' . $addon['remaining'] }}
                                                                        </span>
                                                                    @endif
                                                                </div>
                                                            </div>
                                                            <div class="flex items-center gap-2">
                                                                @if($isSoldOut)
                                                                    <span class="text-[10px] font-bold text-rose-600 bg-rose-50 border border-rose-200 px-1.5 py-0.5 rounded">Habis</span>
                                                                @endif
                                                                @if(($addon['price'] ?? 0) > 0)
                                                                    <span class="text-xs font-mono font-bold {{ $isSoldOut ? 'text-slate-400' : 'text-theme-primary' }}">+Rp {{ number_format($addon['price'] ?? 0, 0, ',', '.') }}</span>
                                                                @endif
                                                            </div>
                                                        </label>
                                                        @endforeach
                                                    </div>
                                                </div>
                                                @endif

                                            </div>
                                        </div>

                                    </div>

                                    @if(!$isSingleParticipantOnly)
                                    <!-- Bottom Add Participant Button -->
                                    <div class="pt-5 flex justify-center">
                                        <button type="button" id="addParticipantBottom" class="px-5 py-2.5 rounded-md border border-theme-primary text-theme-primary hover:bg-theme-light text-xs font-bold transition flex items-center gap-2">
                                            <i class="fas fa-user-plus text-xs"></i>
                                            <span>Tambah Peserta Lainnya</span>
                                        </button>
                                    </div>
                                    @endif

                                </div>

                            </div>

                            <!-- Right: Sticky Order Summary & Payment (4 cols) -->
                            <div class="lg:col-span-4 sticky top-24">
                                <div class="bg-white border border-slate-200 rounded-lg p-6 shadow-sm space-y-6">
                                    
                                    <h3 class="text-base font-heading text-slate-900 border-b border-slate-100 pb-3 flex items-center justify-between">
                                        <span>Ringkasan Transaksi</span>
                                        <span class="text-xs font-normal text-slate-400" id="participantCountBadge">1 Peserta</span>
                                    </h3>

                                    <!-- Coupon Input -->
                                    <div id="couponContainer" data-can-show="{{ ($event->hasActiveCoupons() || request()->filled('coupon') || request()->filled('code') || request()->filled('coupon_code')) ? '1' : '0' }}" class="{{ (!$event->hasActiveCoupons() && !request()->filled('coupon') && !request()->filled('code') && !request()->filled('coupon_code')) ? 'hidden' : '' }}">
                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Kode Promo</label>
                                        <div class="flex gap-2">
                                            <input type="text" id="coupon_code" value="{{ request('coupon') ?? request('coupon_code') ?? request('code') ?? '' }}" placeholder="KODE..." class="input-light flex-1 px-3 py-2 text-sm uppercase font-mono font-bold">
                                            <button type="button" id="applyCouponBtn" class="px-4 py-2 rounded-md bg-theme-primary hover-bg-theme-primary text-white font-bold text-xs transition shadow-sm">
                                                Pakai
                                            </button>
                                        </div>
                                        <div id="couponMessage" class="mt-1.5 text-xs font-medium"></div>
                                        <input type="hidden" name="coupon_code" id="coupon_code_hidden" value="{{ request('coupon') ?? request('coupon_code') ?? request('code') ?? '' }}">
                                    </div>

                                    <!-- Summary Calculation Rows -->
                                    <div id="paymentSummarySection" class="space-y-2.5 border-t border-slate-100 pt-4 text-xs">
                                        <div class="flex justify-between text-slate-600">
                                            <span>Subtotal Kategori</span>
                                            <span id="subtotalDisplay" class="font-mono text-slate-900 font-bold">Rp 0</span>
                                        </div>
                                        <div id="discountRow" class="flex justify-between text-lime-700 hidden">
                                            <span>Potongan Diskon</span>
                                            <span id="discountDisplay" class="font-mono font-bold">-Rp 0</span>
                                        </div>
                                        @if(($event->platform_fee ?? 0) > 0)
                                        <div id="platformFeeRow" class="flex justify-between text-slate-600">
                                            <span>Biaya Layanan</span>
                                            <span id="platformFeeDisplay" class="font-mono text-slate-900 font-bold">Rp 0</span>
                                        </div>
                                        @endif
                                        <div class="border-t border-slate-200 pt-3 flex justify-between items-end">
                                            <span class="font-heading text-slate-900 text-sm">TOTAL PEMBAYARAN</span>
                                            <span id="totalDisplay" class="text-2xl font-heading text-theme-primary font-mono tabular-nums">Rp 0</span>
                                        </div>
                                    </div>

                                    <!-- Payment Gateway Selector -->
                                    <div id="paymentGatewaySection" class="border-t border-slate-100 pt-4 space-y-2.5">
                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Metode Pembayaran</label>
                                        
                                        @if($showMidtrans)
                                        <label class="flex items-center gap-3 p-3 rounded-md border border-slate-200 hover:border-theme-primary cursor-pointer transition bg-slate-50">
                                            <input type="radio" name="payment_method" value="midtrans" class="w-4 h-4 text-theme-primary" {{ $showMidtrans && !$showMoota ? 'checked' : '' }} required>
                                            <div class="flex-1">
                                                <span class="block text-xs font-bold text-slate-900">Pembayaran Otomatis</span>
                                                <span class="text-[11px] text-slate-500">QRIS, Virtual Account, E-Wallet (Midtrans)</span>
                                            </div>
                                        </label>
                                        @endif

                                        @if($showMoota)
                                        <label class="flex items-center gap-3 p-3 rounded-md border border-slate-200 hover:border-theme-primary cursor-pointer transition bg-slate-50">
                                            <input type="radio" name="payment_method" value="moota" class="w-4 h-4 text-theme-primary" {{ !$showMidtrans && $showMoota ? 'checked' : '' }} required>
                                            <div class="flex-1">
                                                <span class="block text-xs font-bold text-slate-900">Transfer Bank Otomatis</span>
                                                <span class="text-[11px] text-slate-500">BCA, Mandiri, BRI, BNI (Moota)</span>
                                            </div>
                                        </label>
                                        @endif

                                        @if($showCOD)
                                        <label class="flex items-center gap-3 p-3 rounded-md border border-slate-200 hover:border-theme-primary cursor-pointer transition bg-slate-50">
                                            <input type="radio" name="payment_method" value="cod" class="w-4 h-4 text-theme-primary" {{ !$showMidtrans && !$showMoota && $showCOD ? 'checked' : '' }} required>
                                            <div class="flex-1">
                                                <span class="block text-xs font-bold text-slate-900">Pembayaran Tunai (COD / Offline)</span>
                                                <span class="text-[11px] text-slate-500">Bayar saat pengambilan race pack</span>
                                            </div>
                                        </label>
                                        @endif

                                        @if($showManualTransfer)
                                        <label class="flex items-center gap-3 p-3 rounded-md border border-slate-200 hover:border-theme-primary cursor-pointer transition bg-slate-50">
                                            <input type="radio" name="payment_method" value="manual_transfer" class="w-4 h-4 text-theme-primary" {{ !$showMidtrans && !$showMoota && !$showCOD && $showManualTransfer ? 'checked' : '' }} required>
                                            <div class="flex-1">
                                                <span class="block text-xs font-bold text-slate-900">Transfer Rekening EO</span>
                                                <span class="text-[11px] text-slate-500">Transfer langsung ke rekening EO dengan 3 digit kode unik verifikasi</span>
                                            </div>
                                        </label>
                                        @endif
                                    </div>

                                    <!-- Free Registration / 100% Coupon Notice -->
                                    <div id="freePaymentNoticeSection" class="hidden border-t border-slate-100 pt-4">
                                        <div class="bg-slate-50 border border-slate-200 rounded-md p-3 text-xs text-slate-700">
                                            <span class="block font-bold text-slate-900 mb-0.5">Pendaftaran Bebas Biaya (Gratis)</span>
                                            <span class="text-slate-500 text-[11px] leading-relaxed">Kupon diskon 100% atau pendaftaran gratis aktif. Tidak ada biaya pendaftaran maupun biaya layanan yang perlu dibayarkan.</span>
                                        </div>
                                    </div>

                                    @include('events.themes.partials.approval-checklist', ['event' => $event, 'variant' => 'light', 'wrapperClass' => 'mt-3'])

                                    @if($event->terms_and_conditions)
                                    <div class="border-t border-slate-100 pt-4">
                                        <label class="flex items-start gap-2.5 cursor-pointer">
                                            <input type="checkbox" name="terms_agreed" required class="mt-0.5 w-4 h-4 rounded text-theme-primary border-slate-300">
                                            <span class="text-xs text-slate-600 leading-tight">
                                                Saya menyetujui seluruh <button type="button" onclick="openTermsModal()" class="text-theme-primary underline font-semibold">Syarat & Ketentuan</button> yang berlaku pada event ini.
                                            </span>
                                        </label>
                                    </div>
                                    @endif

                                    <input type="hidden" name="g-recaptcha-response" id="recaptchaToken">

                                    <button type="submit" id="submitBtn" class="w-full py-3.5 rounded-md bg-theme-primary hover-bg-theme-primary text-white font-bold text-sm transition shadow-sm flex items-center justify-center gap-2">
                                        <span>Lanjut Pembayaran</span>
                                        <i class="fas fa-chevron-right text-xs"></i>
                                    </button>

                                    <div class="text-center pt-2">
                                        <button type="button" onclick="window.resetRegistrationForm()" class="text-xs text-slate-400 hover:text-slate-600 transition">
                                            Reset Formulir & Kosongkan Isian
                                        </button>
                                    </div>

                                </div>
                            </div>

                        </div>
                    </form>
                @endif

            </div>
        </section>

        <!-- Section: Sponsor Carousel -->
        @include('events.partials.sponsor-carousel', [
            'gradientFrom' => 'from-slate-50',
            'titleColor' => 'text-slate-400',
            'containerClass' => 'bg-white border-y border-slate-200',
            'sectionClass' => 'py-16 relative z-10'
        ])
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 py-12 text-slate-600 text-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row justify-between items-center gap-6">
                <div>
                    <span class="font-heading text-slate-900 text-base uppercase">{{ $event->name }}</span>
                    <p class="text-slate-400 mt-1">Platform registrasi event resmi diselenggarakan oleh {{ $event->organizer_name ?? 'Panitia Event' }}.</p>
                </div>
                <div class="flex flex-wrap items-center gap-6 font-semibold">
                    <a href="#about" class="hover-text-theme-primary transition">Tentang</a>
                    <a href="#categories" class="hover-text-theme-primary transition">Kategori</a>
                    @if($showVenueSection)
                        <a href="#venue" class="hover-text-theme-primary transition">Lokasi</a>
                    @endif
                    <a href="#register" class="hover-text-theme-primary transition">Pendaftaran</a>
                    @if($event->terms_and_conditions)
                    <button type="button" onclick="openTermsModal()" class="hover-text-theme-primary transition">Syarat & Ketentuan</button>
                    @endif
                </div>
            </div>
            <div class="mt-8 pt-8 border-t border-slate-100 flex flex-col sm:flex-row justify-between items-center text-slate-400 text-[11px] gap-2">
                <span>&copy; {{ date('Y') }} {{ $event->name }}. All rights reserved.</span>
                <span>Powered by RuangLari Event Technology</span>
            </div>
        </div>
    </footer>

    <!-- MODAL: Confirmation Review Before Submit -->
    <div id="confirmationModal" class="fixed inset-0 z-[100] hidden items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-950/75 transition-opacity" onclick="closeConfirmationModal()"></div>
        <div class="relative bg-white rounded-lg w-full max-w-lg shadow-xl overflow-hidden z-10 border border-slate-200">
            <div class="bg-theme-primary text-white px-5 py-4 flex items-center justify-between">
                <h3 class="font-heading text-sm uppercase">Konfirmasi Data Pendaftaran</h3>
                <button type="button" onclick="closeConfirmationModal()" class="text-white hover:text-slate-200 text-lg">&times;</button>
            </div>
            <div class="p-6 space-y-4 max-h-[70vh] overflow-y-auto custom-scrollbar">
                <p id="confModalIntro" class="text-xs text-slate-600 leading-relaxed">
                    Mohon periksa data Anda sebelum dialihkan ke sistem pembayaran. Pastikan NIK, gender, dan ukuran jersey telah sesuai.
                </p>

                <div class="bg-slate-50 border border-slate-200 rounded-md p-3 text-xs space-y-1.5">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Nama PIC</span>
                        <span class="font-bold text-slate-900" id="confPicName">-</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">No. WhatsApp</span>
                        <span class="font-mono text-slate-900" id="confPicPhone">-</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Email</span>
                        <span class="text-slate-900" id="confPicEmail">-</span>
                    </div>
                </div>

                <div class="space-y-2">
                    <span class="text-xs font-bold text-slate-700 uppercase">Daftar Peserta (<span id="confCountBadge">1</span>)</span>
                    <div id="confParticipantsList" class="space-y-2 max-h-48 overflow-y-auto"></div>
                </div>

                <div id="confTotalRow" class="bg-theme-light border border-theme-light rounded-md p-3 flex justify-between items-center text-xs">
                    <span class="font-bold text-slate-900">Total Pembayaran</span>
                    <span class="font-mono font-heading text-theme-primary text-lg" id="confTotal">Gratis</span>
                </div>
            </div>
            <div class="p-4 bg-slate-50 border-t border-slate-200 flex justify-end gap-2">
                <button type="button" onclick="closeConfirmationModal()" class="px-4 py-2 rounded-md border border-slate-300 text-slate-700 text-xs font-bold hover:bg-slate-100 transition">
                    Ubah Data
                </button>
                <button type="button" id="confirmSubmitBtn" class="px-5 py-2 rounded-md bg-theme-primary hover-bg-theme-primary text-white text-xs font-bold transition shadow-sm">
                    Lanjut Bayar
                </button>
            </div>
        </div>
    </div>

    @php
        $eventRequiresApproval = !empty($event->premium_amenities['requires_approval']);
        $successTicketsData = null;
        if (isset($successTransaction) && $successTransaction && in_array((string) $successTransaction->payment_status, ['paid', 'settlement', 'capture'], true)) {
            $eligibleSuccessParticipants = $eventRequiresApproval
                ? $successTransaction->participants->filter(fn ($p) => (int) ($p->isApproved ?? 0) === 1)->values()
                : $successTransaction->participants;

            if ($eligibleSuccessParticipants->isNotEmpty()) {
                $successTicketsData = [
                    'transaction_id' => $successTransaction->id,
                    'ref' => $successTransaction->public_ref ?? $successTransaction->id,
                    'event_id' => $event->id,
                    'event_name' => $event->name,
                    'event_date' => $ticketDate,
                    'event_location' => $ticketLocation,
                    'participants' => $eligibleSuccessParticipants->map(function($p) use ($successTransaction) {
                        $qrCode = 'TICKET-' . $p->id . '-' . $successTransaction->id;
                        return [
                            'id' => $p->id,
                            'participant_name' => $p->name,
                            'jersey_size_label' => $p->jersey_size ?? '-',
                            'category_label' => $p->category->name ?? ($p->package->name ?? '-'),
                            'bib' => $p->bib_number ?? null,
                            'qr_data' => $qrCode,
                            'qr_url' => 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=' . urlencode($qrCode),
                        ];
                    })->values()->toArray(),
                ];
            }
        }
    @endphp

    <!-- MODAL: Approval Pending (Menunggu Persetujuan EO - Tanpa E-Ticket) -->
    <div id="registrationApprovalPendingModal" class="fixed inset-0 z-[100] hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="approvalPendingTitle">
        <div class="fixed inset-0 bg-slate-950/75" onclick="closeApprovalPendingModal()"></div>
        <div class="relative bg-white rounded-lg w-full max-w-md shadow-xl overflow-hidden z-10 border border-slate-200">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 id="approvalPendingTitle" class="font-heading text-sm text-slate-900 uppercase">Pendaftaran Menunggu Persetujuan</h3>
                <button type="button" onclick="closeApprovalPendingModal()" class="w-8 h-8 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center" aria-label="Tutup">&times;</button>
            </div>
            <div class="p-6 space-y-4">
                <div class="p-4 rounded-md bg-amber-50 border border-amber-200 text-xs text-slate-800 space-y-1.5 leading-relaxed">
                    <p class="font-bold text-slate-900 text-sm">Data pendaftaran Anda telah kami terima.</p>
                    <p>Saat ini pendaftaran sedang menunggu proses verifikasi dan persetujuan (approval) dari panitia EO.</p>
                    <p><strong>Email konfirmasi dan E-Ticket belum diterbitkan</strong> dan akan dikirim otomatis ke email Anda setelah pendaftaran disetujui panitia.</p>
                </div>
                <div id="approvalPendingRefWrap" class="hidden flex items-center justify-between px-3 py-2 rounded-md bg-slate-50 border border-slate-200 text-xs">
                    <span class="text-slate-500">Kode Registrasi</span>
                    <span id="approvalPendingRefValue" class="font-mono font-bold text-slate-900">-</span>
                </div>
                <button type="button" onclick="closeApprovalPendingModal()" class="w-full py-2.5 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition">
                    Mengerti
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL: Success E-Ticket Generator -->
    <div id="registrationSuccessModal" class="fixed inset-0 z-[100] hidden items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/70 backdrop-blur-sm" id="registrationSuccessModalBackdrop"></div>
        <div class="relative bg-white rounded-lg w-full max-w-lg shadow-2xl overflow-hidden z-10 border border-slate-200" id="registrationSuccessContainer"
            data-event-id="{{ $event->id }}"
            data-event-name="{{ $event->name }}"
            data-event-date="{{ $ticketDate }}"
            data-event-location="{{ $ticketLocation }}"
            @if($event->logo_image) data-event-logo="{{ asset('storage/' . $event->logo_image) }}" @endif
            @if($successTicketsData) data-server-tickets="{{ json_encode($successTicketsData) }}" @endif
        >
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-heading text-sm text-slate-900 uppercase">Pendaftaran Berhasil</h3>
                <button type="button" id="registrationSuccessCloseBtn" class="w-8 h-8 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center">&times;</button>
            </div>
            <div class="p-6 space-y-4">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-md bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                        <i class="fas fa-check text-base"></i>
                    </div>
                    <div>
                        <h4 class="font-bold text-sm text-slate-900">Terima kasih atas pendaftaran Anda.</h4>
                        <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">
                            Konfirmasi tiket telah dikirim ke email penanggung jawab. Anda dapat mengunduh E-Ticket digital di bawah ini.
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-between border border-slate-200 rounded-md px-3 py-2 bg-slate-50 text-xs">
                    <div>
                        <span class="text-slate-500">Peserta:</span>
                        <span id="eticketParticipantLabel" class="font-bold text-slate-900 ml-1">-</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" id="eticketPrevBtn" class="w-6 h-6 rounded border border-slate-300 text-slate-700 hover:bg-slate-100 disabled:opacity-30">&larr;</button>
                        <span class="text-slate-600 font-mono"><span id="eticketParticipantIndex">1</span>/<span id="eticketParticipantTotal">1</span></span>
                        <button type="button" id="eticketNextBtn" class="w-6 h-6 rounded border border-slate-300 text-slate-700 hover:bg-slate-100 disabled:opacity-30">&rarr;</button>
                    </div>
                </div>

                <div class="border border-slate-200 rounded-md bg-slate-50 p-2 overflow-hidden">
                    <canvas id="registrationSuccessEticketCanvas" width="900" height="450" class="w-full h-auto rounded"></canvas>
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="button" id="downloadEticketBtn" class="flex-1 py-2.5 rounded-md bg-theme-primary hover-bg-theme-primary text-white text-xs font-bold transition shadow-sm">
                        Unduh E-Ticket (PNG)
                    </button>
                    <button type="button" id="closeNowBtn" class="px-5 py-2.5 rounded-md border border-slate-300 text-slate-700 text-xs font-bold hover:bg-slate-50 transition">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL: Failure Message -->
    <div id="registrationFailureModal" class="fixed inset-0 z-[100] hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="failureModalTitle">
        <div class="fixed inset-0 bg-slate-950/75 transition-opacity" id="registrationFailureModalBackdrop" onclick="closeFailureModal()"></div>
        <div class="relative bg-white rounded-lg w-full max-w-md shadow-xl overflow-hidden z-10 border border-slate-200 p-6 text-center">
            <button type="button" onclick="closeFailureModal()" class="absolute top-3 right-3 w-8 h-8 rounded-md hover:bg-slate-100 text-slate-400 hover:text-slate-700 text-lg flex items-center justify-center transition" aria-label="Tutup">&times;</button>
            <div class="w-12 h-12 rounded-md bg-red-100 text-red-600 flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-exclamation-triangle text-lg"></i>
            </div>
            <h3 id="failureModalTitle" class="font-heading text-base text-slate-900 mb-2">Pendaftaran Belum Berhasil</h3>
            <div id="registrationFailureMessage" class="text-xs text-slate-700 leading-relaxed mb-6 max-h-48 overflow-y-auto custom-scrollbar text-left bg-red-50/70 p-3 rounded border border-red-100">
                Terjadi kendala saat memproses pendaftaran Anda.
            </div>
            <button type="button" id="closeFailureNowBtn" onclick="closeFailureModal()" class="w-full py-2.5 rounded-md bg-theme-primary hover-bg-theme-primary text-white text-xs font-bold transition shadow-sm">
                Tutup dan Periksa Kembali
            </button>
        </div>
    </div>

    <!-- MODAL: Terms and Conditions -->
    @if($event->terms_and_conditions)
    <div id="termsModal" class="fixed inset-0 z-[100] hidden items-center justify-center p-4 sm:p-6 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="termsModalTitle">
        <div class="fixed inset-0 bg-slate-950/75 transition-opacity" onclick="closeTermsModal()"></div>
        <div class="relative bg-white rounded-lg w-full max-w-2xl shadow-lg overflow-hidden z-10 border border-slate-200 my-auto mx-auto flex flex-col max-h-[90vh]">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50 shrink-0">
                <h3 id="termsModalTitle" class="font-heading text-sm font-bold text-slate-900 uppercase">Syarat & Ketentuan Lomba</h3>
                <button type="button" onclick="closeTermsModal()" class="w-8 h-8 rounded-md hover:bg-slate-200 text-slate-500 hover:text-slate-800 text-lg flex items-center justify-center transition" aria-label="Tutup">&times;</button>
            </div>
            <div class="p-6 overflow-y-auto text-xs text-slate-600 space-y-3 leading-relaxed custom-scrollbar prose prose-sm max-w-none">
                {!! $event->terms_and_conditions !!}
            </div>
            <div class="p-4 bg-slate-50 border-t border-slate-200 flex justify-end shrink-0">
                <button type="button" onclick="closeTermsModal()" class="px-5 py-2.5 rounded-md bg-theme-primary hover-bg-theme-primary text-white text-xs font-bold transition shadow-sm">
                    Saya Mengerti
                </button>
            </div>
        </div>
    </div>
    @endif

    <!-- MODAL: Lightbox for Jersey & Charts -->
    <div id="imageLightbox" class="fixed inset-0 z-[120] hidden items-center justify-center p-4 bg-black/80" onclick="closeLightbox()">
        <div class="relative max-w-3xl max-h-[90vh]" onclick="event.stopPropagation()">
            <button type="button" onclick="closeLightbox()" class="absolute -top-10 right-0 text-white hover:text-slate-300 text-2xl font-bold">&times;</button>
            <img id="lightboxImg" src="" alt="Preview" class="max-w-full max-h-[85vh] rounded-md object-contain shadow-2xl bg-white p-2">
        </div>
    </div>

    <!-- Include Moota Modal Partial -->
    @include('events.partials.moota-payment-modal', [
        'modalPanelClass' => 'bg-white text-slate-900 border border-slate-200 rounded-lg',
        'modalTitleClass' => 'text-slate-900 font-heading',
        'modalAccentClass' => 'text-theme-primary',
        'modalCloseClass' => 'bg-theme-primary text-white hover-bg-theme-primary rounded-md',
    ])

    <!-- Floating WhatsApp Helpdesk Button -->
    @include('events.partials.floating-whatsapp', ['event' => $event])

    <!-- Scripts Section -->
    @if(($hasPaidParticipants ?? false) && $event->show_participant_list)
        <script src="https://unpkg.com/vue@3/dist/vue.global.prod.js"></script>
        <script>
            (function() {
                if (typeof Vue !== 'undefined') {
                    const { createApp } = Vue;
                    const vueApp = createApp({});
                    if (typeof ParticipantsTableComponent !== 'undefined') {
                        vueApp.component('participants-table', ParticipantsTableComponent);
                    }
                    const mountEl = document.getElementById('vue-participants-app');
                    if (mountEl) vueApp.mount(mountEl);
                }
            })();
        </script>
    @endif

    <script>
        // Global Theme Primary Color
        window.THEME_PRIMARY_COLOR = '{{ $primaryColor }}';

        // Global Lightbox
        window.openLightbox = function(url) {
            const lb = document.getElementById('imageLightbox');
            const img = document.getElementById('lightboxImg');
            if(lb && img && url) {
                img.src = url;
                lb.classList.remove('hidden');
                lb.classList.add('flex');
                document.body.classList.add('overflow-hidden');
            }
        };
        window.closeLightbox = function() {
            const lb = document.getElementById('imageLightbox');
            if(lb) {
                lb.classList.add('hidden');
                lb.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
            }
        };

        // Hero Background Slider Controller
        (function() {
            const slides = document.querySelectorAll('.hero-slide-item');
            if (!slides || slides.length <= 1) return;

            let currentSlide = 0;
            const totalSlides = slides.length;
            const counterEl = document.getElementById('heroSlideCounter');
            const previewImg = document.getElementById('heroActiveSlideImg');
            const dotBtns = document.querySelectorAll('.hero-dot-btn');
            const prevBtn = document.getElementById('heroPrevBtn');
            const nextBtn = document.getElementById('heroNextBtn');
            const heroSection = document.getElementById('heroSection');

            const heroImagesData = @json($heroSliderImages ?? []);

            window.openCurrentHeroLightbox = function() {
                if (heroImagesData && heroImagesData[currentSlide] && window.openLightbox) {
                    window.openLightbox(heroImagesData[currentSlide]);
                }
            };

            function showSlide(index) {
                if (index < 0) index = totalSlides - 1;
                if (index >= totalSlides) index = 0;
                currentSlide = index;

                slides.forEach((slide, idx) => {
                    const img = slide.querySelector('img');
                    if (idx === currentSlide) {
                        slide.classList.remove('opacity-0', 'z-0');
                        slide.classList.add('opacity-100', 'z-1');
                        if (img) {
                            img.classList.remove('scale-105');
                            img.classList.add('scale-100');
                        }
                    } else {
                        slide.classList.remove('opacity-100', 'z-1');
                        slide.classList.add('opacity-0', 'z-0');
                        if (img) {
                            img.classList.remove('scale-100');
                            img.classList.add('scale-105');
                        }
                    }
                });

                if (counterEl) {
                    counterEl.textContent = String(currentSlide + 1).padStart(2, '0') + ' / ' + String(totalSlides).padStart(2, '0');
                }

                if (previewImg && heroImagesData[currentSlide]) {
                    previewImg.style.opacity = '0.5';
                    previewImg.src = heroImagesData[currentSlide];
                    setTimeout(() => { previewImg.style.opacity = '1'; }, 150);
                }

                dotBtns.forEach((dot, idx) => {
                    if (idx === currentSlide) {
                        dot.classList.add('bg-theme-primary', 'w-6');
                        dot.classList.remove('bg-slate-300', 'w-2');
                    } else {
                        dot.classList.remove('bg-theme-primary', 'w-6');
                        dot.classList.add('bg-slate-300', 'w-2');
                    }
                });
            }

            if (prevBtn) {
                prevBtn.addEventListener('click', () => {
                    showSlide(currentSlide - 1);
                    resetAutoSlide();
                });
            }

            if (nextBtn) {
                nextBtn.addEventListener('click', () => {
                    showSlide(currentSlide + 1);
                    resetAutoSlide();
                });
            }

            dotBtns.forEach(dot => {
                dot.addEventListener('click', () => {
                    const idx = parseInt(dot.getAttribute('data-hero-dot-index'), 10);
                    if (!isNaN(idx)) {
                        showSlide(idx);
                        resetAutoSlide();
                    }
                });
            });

            let autoSlideInterval = setInterval(() => {
                showSlide(currentSlide + 1);
            }, 6000);

            function resetAutoSlide() {
                clearInterval(autoSlideInterval);
                autoSlideInterval = setInterval(() => {
                    showSlide(currentSlide + 1);
                }, 6000);
            }

            if (heroSection) {
                heroSection.addEventListener('mouseenter', () => clearInterval(autoSlideInterval));
                heroSection.addEventListener('mouseleave', () => resetAutoSlide());
            }
        })();

        // About Section Gallery Controller
        (function() {
            const galleryImages = @json($galleryUrls ?? []);
            if (!Array.isArray(galleryImages) || galleryImages.length <= 1) return;

            let currentIndex = 0;
            const mainImg = document.getElementById('aboutGalleryMainImg');
            const counter = document.getElementById('aboutGalleryCounter');
            const prevBtn = document.getElementById('aboutGalleryPrev');
            const nextBtn = document.getElementById('aboutGalleryNext');
            const thumbs = document.querySelectorAll('.about-gallery-thumb-btn');

            window.switchAboutGalleryImage = function(index) {
                if (index < 0) index = galleryImages.length - 1;
                if (index >= galleryImages.length) index = 0;
                currentIndex = index;

                if (mainImg) {
                    mainImg.style.opacity = '0.4';
                    mainImg.src = galleryImages[currentIndex];
                    setTimeout(() => { mainImg.style.opacity = '1'; }, 120);
                }
                if (counter) {
                    counter.textContent = `${currentIndex + 1} / ${galleryImages.length}`;
                }

                thumbs.forEach((thumb, idx) => {
                    if (idx === currentIndex) {
                        thumb.classList.add('border-theme-primary', 'ring-1', 'ring-theme-primary/30');
                        thumb.classList.remove('border-slate-200', 'opacity-60');
                        thumb.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
                    } else {
                        thumb.classList.remove('border-theme-primary', 'ring-1', 'ring-theme-primary/30');
                        thumb.classList.add('border-slate-200', 'opacity-60');
                    }
                });
            };

            if (prevBtn) {
                prevBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    window.switchAboutGalleryImage(currentIndex - 1);
                });
            }
            if (nextBtn) {
                nextBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    window.switchAboutGalleryImage(currentIndex + 1);
                });
            }
        })();

        // Global Terms Modal
        window.openTermsModal = function() {
            const modal = document.getElementById('termsModal');
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.classList.add('overflow-hidden');
            }
        };
        window.closeTermsModal = function() {
            const modal = document.getElementById('termsModal');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
            }
        };

        // Close Modals on ESC Key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                if (typeof window.closeTermsModal === 'function') window.closeTermsModal();
                if (typeof window.closeLightbox === 'function') window.closeLightbox();
            }
        });

        // Navigation Scroll Behavior
        window.addEventListener('scroll', function() {
            const nav = document.getElementById('navbar');
            if (window.scrollY > 15) {
                nav.classList.add('nav-scrolled');
            } else {
                nav.classList.remove('nav-scrolled');
            }
        });

        // Mobile Menu Toggle
        const mobBtn = document.getElementById('mobileMenuBtn');
        const mobMenu = document.getElementById('mobileMenu');
        if (mobBtn && mobMenu) {
            mobBtn.addEventListener('click', () => {
                mobMenu.classList.toggle('hidden');
            });
            mobMenu.querySelectorAll('a').forEach(a => {
                a.addEventListener('click', () => mobMenu.classList.add('hidden'));
            });
        }

        // FAQ Toggle
        window.toggleFaq = function(btn) {
            const body = btn.nextElementSibling;
            const icon = btn.querySelector('.fa-chevron-down');
            if(body) {
                body.classList.toggle('hidden');
                if(icon) {
                    icon.style.transform = body.classList.contains('hidden') ? 'rotate(0deg)' : 'rotate(180deg)';
                }
            }
        };

        // Live Countdown
        @if($countdownTarget)
        (function() {
            const target = {{ $countdownTarget->timestamp * 1000 }};
            function updateCd() {
                const now = new Date().getTime();
                const dist = target - now;
                if (dist <= 0) {
                    const daysEl = document.getElementById('cd-days');
                    if (daysEl) daysEl.innerText = '00';
                    return;
                }
                const d = Math.floor(dist / (1000 * 60 * 60 * 24));
                const h = Math.floor((dist % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const m = Math.floor((dist % (1000 * 60 * 60)) / (1000 * 60));
                const s = Math.floor((dist % (1000 * 60)) / 1000);

                const dEl = document.getElementById('cd-days');
                const hEl = document.getElementById('cd-hours');
                const mEl = document.getElementById('cd-minutes');
                const sEl = document.getElementById('cd-seconds');

                if (dEl) dEl.innerText = String(d).padStart(2, '0');
                if (hEl) hEl.innerText = String(h).padStart(2, '0');
                if (mEl) mEl.innerText = String(m).padStart(2, '0');
                if (sEl) sEl.innerText = String(s).padStart(2, '0');
            }
            setInterval(updateCd, 1000);
            updateCd();
        })();
        @endif

        // Copy Helpers
        window.copyFromPic = function(btn) {
            const item = btn.closest('.participant-item');
            if (!item) return;

            const isFirst = item.getAttribute('data-index') === '0';
            if (isFirst && typeof window.resetP1Customized === 'function') {
                window.resetP1Customized();
            }

            const picName = document.querySelector('input[name="pic_name"]')?.value || '';
            const picEmail = document.querySelector('input[name="pic_email"]')?.value || '';
            const picPhone = document.querySelector('input[name="pic_phone"]')?.value || '';

            if (picName) {
                const nameInp = item.querySelector('input[name*="[name]"]');
                if (nameInp) {
                    nameInp.value = picName;
                    nameInp.dispatchEvent(new Event('input', { bubbles: true }));
                }
            }
            if (picEmail) {
                const emailInp = item.querySelector('input[name*="[email]"]');
                if (emailInp) {
                    emailInp.value = picEmail;
                    emailInp.dispatchEvent(new Event('input', { bubbles: true }));
                }
            }
            if (picPhone) {
                const phoneInp = item.querySelector('input[name*="[phone]"]');
                if (phoneInp) {
                    phoneInp.value = picPhone.replace(/[^0-9]/g, '');
                    phoneInp.dispatchEvent(new Event('input', { bubbles: true }));
                }
            }
        };

        window.copyFromPrev = function(btn) {
            const currentItem = btn.closest('.participant-item');
            const currentIndex = parseInt(currentItem.dataset.index);
            if (currentIndex > 0) {
                const prevItem = document.querySelector(`.participant-item[data-index="${currentIndex - 1}"]`);
                if (prevItem) {
                    const fields = ['emergency_contact_name', 'emergency_contact_number', 'address'];
                    fields.forEach(f => {
                        const prevEl = prevItem.querySelector(`[name*="[${f}]"]`);
                        const curEl = currentItem.querySelector(`[name*="[${f}]"]`);
                        if (prevEl && curEl && prevEl.value) {
                            curEl.value = prevEl.value;
                        }
                    });
                }
            }
        };

        // GPT-4 Vision Auto-Fill from Indonesian KTP / KIA / SIM photo
        window.handleParticipantIdOcr = async function(inputEl) {
            if (!inputEl || !inputEl.files || !inputEl.files[0]) return;

            const file = inputEl.files[0];
            const item = inputEl.closest('.participant-item');
            const box = inputEl.closest('.id-ocr-box');
            const statusEl = box ? box.querySelector('.id-ocr-status') : null;
            const btnLabel = box ? box.querySelector('.id-ocr-btn-label') : null;
            const triggerEl = box ? box.querySelector('.id-ocr-trigger') : null;

            const setStatus = (type, text) => {
                if (!statusEl) return;
                statusEl.classList.remove('hidden');
                if (type === 'loading') {
                    statusEl.className = 'id-ocr-status mt-2.5 text-xs rounded-md px-3 py-2 bg-slate-100 border border-slate-300 text-slate-800 font-medium flex items-center gap-2';
                    statusEl.innerHTML = '<i class="fas fa-spinner fa-spin text-slate-700"></i><span>' + text + '</span>';
                } else if (type === 'success') {
                    statusEl.className = 'id-ocr-status mt-2.5 text-xs rounded-md px-3 py-2 bg-lime-50 border border-lime-400 text-slate-900 font-medium';
                    statusEl.textContent = text;
                } else {
                    statusEl.className = 'id-ocr-status mt-2.5 text-xs rounded-md px-3 py-2 bg-rose-50 border border-rose-300 text-rose-800 font-medium';
                    statusEl.textContent = text;
                }
            };

            const prepareImageBlob = (rawFile) => new Promise((resolve) => {
                if (!rawFile.type || !rawFile.type.startsWith('image/')) {
                    resolve(rawFile);
                    return;
                }
                const img = new Image();
                const objUrl = URL.createObjectURL(rawFile);
                img.onload = function() {
                    URL.revokeObjectURL(objUrl);
                    const maxSide = 1600;
                    let w = img.naturalWidth || img.width;
                    let h = img.naturalHeight || img.height;
                    if (!w || !h) {
                        resolve(rawFile);
                        return;
                    }
                    if (w <= maxSide && h <= maxSide && rawFile.size <= 1800000 && /^image\/(jpeg|png|webp)$/i.test(rawFile.type)) {
                        resolve(rawFile);
                        return;
                    }
                    const scale = Math.min(1, maxSide / Math.max(w, h));
                    w = Math.round(w * scale);
                    h = Math.round(h * scale);
                    const canvas = document.createElement('canvas');
                    canvas.width = w;
                    canvas.height = h;
                    const ctx = canvas.getContext('2d');
                    if (!ctx) {
                        resolve(rawFile);
                        return;
                    }
                    ctx.drawImage(img, 0, 0, w, h);
                    canvas.toBlob(function(blob) {
                        resolve(blob || rawFile);
                    }, 'image/jpeg', 0.86);
                };
                img.onerror = function() {
                    URL.revokeObjectURL(objUrl);
                    resolve(rawFile);
                };
                img.src = objUrl;
            });

            if (file.size > 12 * 1024 * 1024) {
                setStatus('error', 'Ukuran file terlalu besar (maksimal 12 MB). Silakan pilih foto yang lebih kecil.');
                inputEl.value = '';
                return;
            }

            if (btnLabel) btnLabel.textContent = 'Membaca...';
            if (triggerEl) triggerEl.classList.add('opacity-60', 'pointer-events-none');
            setStatus('loading', 'AI sedang membaca data KTP / KIA / SIM Anda...');

            try {
                const preparedBlob = await prepareImageBlob(file);
                const fd = new FormData();
                fd.append('image', preparedBlob, 'identity-card.jpg');

                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                    || document.querySelector('input[name="_token"]')?.value
                    || '';

                const res = await fetch("{{ route('ocr.ktp') }}", {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: fd
                });

                const json = await res.json().catch(() => null);
                if (!res.ok || !json || !json.success || !json.data) {
                    const errMsg = (json && json.message)
                        ? json.message
                        : (res.status === 429
                            ? 'Terlalu banyak percobaan pemindaian. Tunggu 1 menit lalu coba lagi.'
                            : 'Gagal membaca foto identitas. Pastikan foto jelas dan tidak silau, atau isi secara manual.');
                    setStatus('error', errMsg);
                    return;
                }

                const d = json.data;
                const filledLabels = [];

                const applyVal = (selector, value, label) => {
                    if (!value || !item) return;
                    const el = item.querySelector(selector);
                    if (!el) return;
                    if (el.tagName === 'SELECT') {
                        const hasOpt = Array.from(el.options).some(opt => opt.value === value);
                        if (!hasOpt) return;
                    }
                    el.value = value;
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                    el.classList.add('ring-2', 'ring-lime-400');
                    setTimeout(() => el.classList.remove('ring-2', 'ring-lime-400'), 1600);
                    filledLabels.push(label);
                };

                applyVal('input[name*="[name]"]', d.name, 'Nama');
                applyVal('input[name*="[id_card]"]', d.nik ? String(d.nik).replace(/[^0-9]/g, '').slice(0, 16) : '', 'NIK');
                applyVal('input[name*="[date_of_birth]"]', d.date_of_birth, 'Tanggal Lahir');
                applyVal('select[name*="[gender]"]', d.gender, 'Jenis Kelamin');
                applyVal('textarea[name*="[address]"], input[name*="[address]"]', d.address, 'Alamat');
                applyVal('select[name*="[blood_type]"]', d.blood_type, 'Gol. Darah');

                // Auto-fill PIC name if this is Peserta #1 and PIC name is still blank
                if (item && item.dataset.index === '0' && d.name) {
                    const picNameEl = document.querySelector('input[name="pic_name"]');
                    if (picNameEl && !picNameEl.value.trim()) {
                        picNameEl.value = d.name;
                    }
                }

                const docLabel = d.document_type ? d.document_type : 'kartu identitas';
                if (filledLabels.length > 0) {
                    setStatus('success', `Berhasil membaca ${docLabel}: ${filledLabels.join(', ')}. Mohon periksa kembali data sebelum mendaftar.`);
                } else {
                    setStatus('error', `Foto ${docLabel} terbaca, namun tidak ada kolom aktif yang cocok untuk diisi otomatis.`);
                }
            } catch (err) {
                console.error('[ID OCR] Error:', err);
                setStatus('error', 'Koneksi terganggu saat membaca foto. Silakan coba lagi atau isi data secara manual.');
            } finally {
                if (btnLabel) btnLabel.textContent = 'Upload Foto KTP/KIA/SIM';
                if (triggerEl) triggerEl.classList.remove('opacity-60', 'pointer-events-none');
                inputEl.value = '';
            }
        };

        // Realtime Mirroring: Data PIC <-> Peserta #1
        (function() {
            const isSingleParticipantOnly = {{ $isSingleParticipantOnly ? 'true' : 'false' }};

            window.syncSingleParticipantToPic = function() {
                if (!isSingleParticipantOnly) return;
                const picName = document.querySelector('input[name="pic_name"]');
                const picEmail = document.querySelector('input[name="pic_email"]');
                const picPhone = document.querySelector('input[name="pic_phone"]');
                const p1Item = document.querySelector('.participant-item[data-index="0"]');
                if (!p1Item) return;
                const p1Name = p1Item.querySelector('input[name="participants[0][name]"]');
                const p1Email = p1Item.querySelector('input[name="participants[0][email]"]');
                const p1Phone = p1Item.querySelector('input[name="participants[0][phone]"]');
                if (picName && p1Name) picName.value = p1Name.value.trim();
                if (picEmail && p1Email) picEmail.value = p1Email.value.trim();
                if (picPhone && p1Phone) picPhone.value = p1Phone.value.replace(/[^0-9]/g, '');
            };

            function initPicMirroring() {
                const picName = document.querySelector('input[name="pic_name"]');
                const picEmail = document.querySelector('input[name="pic_email"]');
                const picPhone = document.querySelector('input[name="pic_phone"]');

                const p1Item = document.querySelector('.participant-item[data-index="0"]');
                if (!p1Item || !picName || !picEmail || !picPhone) return;

                const p1Name = p1Item.querySelector('input[name="participants[0][name]"]');
                const p1Email = p1Item.querySelector('input[name="participants[0][email]"]');
                const p1Phone = p1Item.querySelector('input[name="participants[0][phone]"]');

                if (!p1Name || !p1Email || !p1Phone) return;

                if (isSingleParticipantOnly) {
                    const bindReverse = (el) => {
                        el.addEventListener('input', window.syncSingleParticipantToPic);
                        el.addEventListener('change', window.syncSingleParticipantToPic);
                        el.addEventListener('paste', () => setTimeout(window.syncSingleParticipantToPic, 10));
                    };
                    bindReverse(p1Name);
                    bindReverse(p1Email);
                    bindReverse(p1Phone);
                    window.syncSingleParticipantToPic();
                    return;
                }

                const isCustomized = {
                    name: false,
                    email: false,
                    phone: false
                };

                let isSyncing = false;

                // Cek nilai awal (misalnya dari old() atau autofill)
                if (p1Name.value.trim() !== '' && p1Name.value !== picName.value) {
                    isCustomized.name = true;
                }
                if (p1Email.value.trim() !== '' && p1Email.value !== picEmail.value) {
                    isCustomized.email = true;
                }
                if (p1Phone.value.trim() !== '' && p1Phone.value !== picPhone.value) {
                    isCustomized.phone = true;
                }

                function mirror(fieldKey, sourceEl, targetEl) {
                    if (isSyncing) return;
                    // Jangan timpa jika user sudah mengubah manual dan tidak kosong
                    if (isCustomized[fieldKey] && targetEl.value.trim() !== '') return;

                    isSyncing = true;
                    targetEl.value = sourceEl.value;
                    if (fieldKey === 'phone') {
                        targetEl.value = targetEl.value.replace(/[^0-9]/g, '');
                    }
                    targetEl.dispatchEvent(new Event('input', { bubbles: true }));
                    isSyncing = false;
                }

                function bindPicSource(fieldKey, sourceEl, targetEl) {
                    const handleSync = function() {
                        mirror(fieldKey, sourceEl, targetEl);
                    };
                    sourceEl.addEventListener('input', handleSync);
                    sourceEl.addEventListener('change', handleSync);
                    sourceEl.addEventListener('paste', function() {
                        setTimeout(handleSync, 10);
                    });
                }

                function bindP1Target(fieldKey, sourceEl, targetEl) {
                    const handleManualEdit = function() {
                        if (isSyncing) return;
                        if (targetEl.value.trim() === '') {
                            // Jika dikosongkan, reset agar mirroring aktif kembali
                            isCustomized[fieldKey] = false;
                        } else if (targetEl.value !== sourceEl.value) {
                            // User mengetik manual nilai yang berbeda dari PIC
                            isCustomized[fieldKey] = true;
                        }
                    };
                    targetEl.addEventListener('input', handleManualEdit);
                    targetEl.addEventListener('change', handleManualEdit);
                }

                bindPicSource('name', picName, p1Name);
                bindPicSource('email', picEmail, p1Email);
                bindPicSource('phone', picPhone, p1Phone);

                bindP1Target('name', picName, p1Name);
                bindP1Target('email', picEmail, p1Email);
                bindP1Target('phone', picPhone, p1Phone);

                window.resetP1Customized = function() {
                    isCustomized.name = false;
                    isCustomized.email = false;
                    isCustomized.phone = false;
                };

                // Sinkronisasi awal saat muat halaman jika PIC sudah terisi namun Peserta 1 kosong
                if (picName.value && !p1Name.value) mirror('name', picName, p1Name);
                if (picEmail.value && !p1Email.value) mirror('email', picEmail, p1Email);
                if (picPhone.value && !p1Phone.value) mirror('phone', picPhone, p1Phone);
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initPicMirroring);
            } else {
                initPicMirroring();
            }
        })();

        window.resetRegistrationForm = function() {
            if (!confirm('Kosongkan semua data yang telah diisi pada formulir?')) return;
            const form = document.getElementById('registrationForm');
            if (form) form.reset();
            window.location.reload();
        };

        // Form Calculation & Multi-Participant Logic
        (function() {
            const form = document.getElementById('registrationForm');
            if (!form) return;
            form.setAttribute('novalidate', 'true');

            const participantsWrapper = document.getElementById('participantsWrapper');
            const addBtnTop = document.getElementById('addParticipantTop');
            const addBtnBottom = document.getElementById('addParticipantBottom');
            const subtotalDisplay = document.getElementById('subtotalDisplay');
            const totalDisplay = document.getElementById('totalDisplay');
            const discountRow = document.getElementById('discountRow');
            const discountDisplay = document.getElementById('discountDisplay');
            const platformFeeDisplay = document.getElementById('platformFeeDisplay');
            const participantCountBadge = document.getElementById('participantCountBadge');

            const platformFee = {{ (float) ($event->platform_fee ?? 0) }};
            const manualTransferWaiveFee = {{ ! empty($event->payment_config['manual_transfer_waive_fee']) ? 'true' : 'false' }};
            const promoBuyX = {{ (int) ($event->promo_buy_x ?? 0) }};
            const eventId = {{ $event->id }};
            const eventSlug = "{{ $event->slug }}";

            let participantCount = 1;
            let appliedCoupon = null;
            let discountAmount = 0;

            const formatRp = (num) => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(num));

            const template = participantsWrapper.querySelector('.participant-item').cloneNode(true);

            function resetCoupon() {
                if (appliedCoupon || discountAmount > 0) {
                    appliedCoupon = null;
                    discountAmount = 0;
                    const codeEl = document.getElementById('coupon_code');
                    const codeHidden = document.getElementById('coupon_code_hidden');
                    const msgEl = document.getElementById('couponMessage');
                    if (codeEl) codeEl.value = '';
                    if (codeHidden) codeHidden.value = '';
                    if (msgEl) msgEl.innerHTML = '';
                }
            }

            let currentCalculatedSubtotal = 0;
            let currentCalculatedGrandTotal = 0;

            function updateCalc() {
                let categorySubtotal = 0;
                let addonsTotal = 0;
                let count = 0;

                const categoryCounts = new Map();
                const categoryPrices = new Map();

                document.querySelectorAll('.participant-item').forEach(item => {
                    const checkedRadio = item.querySelector('input[type="radio"].cat-radio:checked');
                    if (checkedRadio) {
                        count++;
                        const catId = checkedRadio.value;
                        const price = parseFloat(checkedRadio.getAttribute('data-price') || 0);
                        categoryCounts.set(catId, (categoryCounts.get(catId) || 0) + 1);
                        categoryPrices.set(catId, price);
                    }

                    item.querySelectorAll('.addon-checkbox:checked').forEach(cb => {
                        addonsTotal += parseFloat(cb.getAttribute('data-price') || 0);
                    });
                });

                categoryCounts.forEach((qty, catId) => {
                    const price = categoryPrices.get(catId) || 0;
                    let paidQty = qty;
                    if (promoBuyX > 0) {
                        const bundle = promoBuyX + 1;
                        const freeCount = Math.floor(qty / bundle);
                        paidQty = qty - freeCount;
                    }
                    categorySubtotal += (price * paidQty);
                });

                const subtotal = categorySubtotal + addonsTotal;
                currentCalculatedSubtotal = subtotal;

                const is100Discount = (appliedCoupon && appliedCoupon.type === 'percent' && parseFloat(appliedCoupon.value) >= 100) || (discountAmount >= subtotal && subtotal > 0);
                const selectedPaymentMethod = document.querySelector('input[name="payment_method"]:checked')?.value || '';
                const isManualFeeWaived = manualTransferWaiveFee && selectedPaymentMethod === 'manual_transfer';
                const totalFee = (is100Discount || (subtotal - discountAmount <= 0) || isManualFeeWaived) ? 0 : (count * platformFee);
                let grandTotal = is100Discount ? 0 : (subtotal + totalFee - discountAmount);
                if (grandTotal < 0) grandTotal = 0;
                currentCalculatedGrandTotal = grandTotal;

                if (subtotalDisplay) subtotalDisplay.textContent = formatRp(subtotal);
                if (platformFeeDisplay) platformFeeDisplay.textContent = formatRp(totalFee);
                if (totalDisplay) totalDisplay.textContent = grandTotal > 0 ? formatRp(grandTotal) : 'Gratis';

                const summarySec = document.getElementById('paymentSummarySection');
                const feeRow = document.getElementById('platformFeeRow');
                const couponContainerEl = document.getElementById('couponContainer');
                if (feeRow) feeRow.classList.toggle('hidden', totalFee <= 0);
                if (summarySec) summarySec.classList.toggle('hidden', subtotal <= 0 && grandTotal <= 0);
                if (couponContainerEl) {
                    const canShowCoupon = couponContainerEl.dataset.canShow === '1';
                    couponContainerEl.classList.toggle('hidden', !canShowCoupon || (subtotal <= 0 && !appliedCoupon));
                }

                if (participantCountBadge) {
                    participantCountBadge.textContent = count + ' Peserta';
                }

                if (discountRow && discountDisplay) {
                    if (discountAmount > 0) {
                        discountRow.classList.remove('hidden');
                        discountDisplay.textContent = '- ' + formatRp(discountAmount);
                    } else {
                        discountRow.classList.add('hidden');
                        discountDisplay.textContent = '-Rp 0';
                    }
                }

                // Dynamic UI for Payment Gateway and Submit Button when grandTotal is 0
                const paymentSec = document.getElementById('paymentGatewaySection');
                const freeNoticeSec = document.getElementById('freePaymentNoticeSection');
                const submitBtnEl = document.getElementById('submitBtn');
                const submitBtnSpan = submitBtnEl ? submitBtnEl.querySelector('span') : null;

                if (grandTotal <= 0) {
                    if (paymentSec) paymentSec.classList.add('hidden');
                    if (freeNoticeSec) freeNoticeSec.classList.remove('hidden');
                    form.querySelectorAll('input[name="payment_method"]').forEach(r => r.removeAttribute('required'));
                    if (submitBtnSpan) submitBtnSpan.textContent = 'Selesaikan Pendaftaran (Gratis)';
                } else {
                    if (paymentSec) paymentSec.classList.remove('hidden');
                    if (freeNoticeSec) freeNoticeSec.classList.add('hidden');
                    form.querySelectorAll('input[name="payment_method"]').forEach(r => r.setAttribute('required', 'required'));
                    if (submitBtnSpan) submitBtnSpan.textContent = 'Lanjut Pembayaran';
                }
            }

            // Fast, rate-limited live pre-check for unique fields (NIK / Phone / Email)
            const uniqueCheckUrl = "{{ route('events.register.check-unique', ['slug' => $event->slug]) }}";
            const uniqueRules = {
                id_card: {{ !empty($regRulesCfg['unique_id_card']) ? 'true' : 'false' }},
                phone: {{ !empty($regRulesCfg['unique_phone']) ? 'true' : 'false' }},
                email: {{ !empty($regRulesCfg['unique_email']) ? 'true' : 'false' }},
                show_id_card: {{ $showIdCard ? 'true' : 'false' }}
            };
            const uniqueEmailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            const uniqueResultCache = new Map();
            const uniqueInputTimers = new WeakMap();
            const uniqueInputControllers = new WeakMap();

            const canonicalizeUniqueIdCard = (v) => String(v || '').trim().toLowerCase().replace(/[\s\-]+/g, '');
            const canonicalizeUniquePhone = (v) => {
                const d = String(v || '').replace(/[^0-9]/g, '');
                if (!d) return '';
                return d.startsWith('0') ? '62' + d.slice(1) : d;
            };
            const canonicalizeUniqueEmail = (v) => String(v || '').trim().toLowerCase();

            function getUniqueFieldType(input) {
                const name = input?.getAttribute('name') || '';
                if (name.includes('[id_card]')) return 'id_card';
                if (name.includes('[phone]')) return 'phone';
                if (name.includes('[email]')) return 'email';
                return null;
            }

            function setUniqueFeedback(input, state, message) {
                if (!input || !input.parentElement) return;
                const container = input.parentElement;
                let fb = container.querySelector('.unique-check-feedback');

                if (state === 'clear') {
                    delete input.dataset.uniqueInvalid;
                    delete input.dataset.uniqueErrorMsg;
                    if (fb) fb.remove();
                    return;
                }

                if (!fb) {
                    fb = document.createElement('p');
                    fb.className = 'unique-check-feedback mt-1 text-[11px] leading-snug';
                    if (input.nextSibling) {
                        container.insertBefore(fb, input.nextSibling);
                    } else {
                        container.appendChild(fb);
                    }
                }

                if (state === 'checking') {
                    delete input.dataset.uniqueInvalid;
                    delete input.dataset.uniqueErrorMsg;
                    fb.removeAttribute('role');
                    fb.className = 'unique-check-feedback mt-1 text-[11px] text-slate-600 leading-snug';
                    fb.textContent = 'Memeriksa ketersediaan...';
                } else if (state === 'available') {
                    delete input.dataset.uniqueInvalid;
                    delete input.dataset.uniqueErrorMsg;
                    input.classList.remove('input-error');
                    fb.removeAttribute('role');
                    fb.className = 'unique-check-feedback mt-1 text-[11px] text-slate-600 font-medium leading-snug';
                    fb.textContent = 'Tersedia';
                } else if (state === 'taken') {
                    input.dataset.uniqueInvalid = '1';
                    input.dataset.uniqueErrorMsg = message || 'Data ini sudah terdaftar pada event ini.';
                    input.classList.add('input-error');
                    const existingFieldErr = container.querySelector('.field-error-msg');
                    if (existingFieldErr) existingFieldErr.remove();
                    fb.setAttribute('role', 'alert');
                    fb.className = 'unique-check-feedback mt-1 text-xs text-rose-600 font-semibold leading-snug';
                    fb.textContent = input.dataset.uniqueErrorMsg;
                }
            }

            function hasLocalDuplicate(input, field, canonical) {
                const shouldCheckLocal = field === 'id_card'
                    || (field === 'phone' && uniqueRules.phone)
                    || (field === 'email' && uniqueRules.email);
                if (!shouldCheckLocal || !canonical) return false;

                const selector = field === 'id_card'
                    ? 'input[name*="[id_card]"]'
                    : (field === 'phone' ? 'input[name*="[phone]"]' : 'input[name*="[email]"]');
                const allInputs = form.querySelectorAll('.participant-item ' + selector);
                for (const other of allInputs) {
                    if (other === input) continue;
                    const otherCanon = field === 'id_card'
                        ? canonicalizeUniqueIdCard(other.value)
                        : (field === 'phone' ? canonicalizeUniquePhone(other.value) : canonicalizeUniqueEmail(other.value));
                    if (otherCanon && otherCanon === canonical) {
                        return true;
                    }
                }
                return false;
            }

            async function runUniqueFieldCheck(input, triggerSource) {
                const field = getUniqueFieldType(input);
                if (!field) return;

                const enabledForField = (field === 'email' && uniqueRules.email)
                    || (field === 'phone' && uniqueRules.phone)
                    || (field === 'id_card' && uniqueRules.show_id_card);
                if (!enabledForField) return;

                const rawValue = (input.value || '').trim();
                if (!rawValue || rawValue === '-') {
                    setUniqueFeedback(input, 'clear');
                    return;
                }

                let canonical = '';
                if (field === 'email') {
                    if (!uniqueEmailPattern.test(rawValue)) {
                        setUniqueFeedback(input, 'clear');
                        return;
                    }
                    canonical = canonicalizeUniqueEmail(rawValue);
                } else if (field === 'phone') {
                    const digits = rawValue.replace(/[^0-9]/g, '');
                    if (digits.length < 10 || digits.length > 15) {
                        setUniqueFeedback(input, 'clear');
                        return;
                    }
                    canonical = canonicalizeUniquePhone(rawValue);
                } else if (field === 'id_card') {
                    const digits = rawValue.replace(/[^0-9]/g, '');
                    if (digits.length !== 16) {
                        if (triggerSource === 'blur' && digits.length > 0) {
                            setUniqueFeedback(input, 'taken', `NIK harus tepat 16 digit angka (saat ini ${digits.length} digit).`);
                        } else {
                            setUniqueFeedback(input, 'clear');
                        }
                        return;
                    }
                    canonical = digits;
                }

                // Instant client-side check for duplicates across multiple participants in this form
                if (hasLocalDuplicate(input, field, canonical)) {
                    const labelMap = {
                        id_card: 'NIK',
                        phone: 'No. HP',
                        email: 'Email'
                    };
                    setUniqueFeedback(input, 'taken', `${labelMap[field]} sudah digunakan peserta lain dalam formulir ini.`);
                    return;
                }

                const item = input.closest('.participant-item');
                const catRadio = item ? item.querySelector('input[type="radio"].cat-radio:checked') : null;
                const categoryId = catRadio ? parseInt(catRadio.value, 10) : null;

                if (field === 'id_card' && !uniqueRules.id_card && !categoryId) {
                    setUniqueFeedback(input, 'clear');
                    return;
                }

                const cacheKey = `${field}|${canonical}|${(field === 'id_card' && !uniqueRules.id_card) ? (categoryId || '') : ''}`;
                if (uniqueResultCache.has(cacheKey)) {
                    const cached = uniqueResultCache.get(cacheKey);
                    if (cached.skipped) {
                        setUniqueFeedback(input, 'clear');
                    } else if (cached.available) {
                        setUniqueFeedback(input, 'available');
                    } else {
                        setUniqueFeedback(input, 'taken', cached.message);
                    }
                    return;
                }

                const prevController = uniqueInputControllers.get(input);
                if (prevController) prevController.abort();
                const controller = new AbortController();
                uniqueInputControllers.set(input, controller);

                setUniqueFeedback(input, 'checking');

                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                    || form.querySelector('input[name="_token"]')?.value
                    || '';

                try {
                    const res = await fetch(uniqueCheckUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({
                            field: field,
                            value: rawValue,
                            category_id: categoryId
                        }),
                        signal: controller.signal
                    });

                    // Graceful fallback on rate-limit or server/network issue: never falsely block submit
                    if (!res.ok) {
                        setUniqueFeedback(input, 'clear');
                        return;
                    }

                    const data = await res.json().catch(() => null);
                    if (!data || typeof data.available !== 'boolean') {
                        setUniqueFeedback(input, 'clear');
                        return;
                    }

                    // Ensure value wasn't modified while request was in flight
                    const currentCanonical = field === 'id_card'
                        ? canonicalizeUniqueIdCard(input.value)
                        : (field === 'phone' ? canonicalizeUniquePhone(input.value) : canonicalizeUniqueEmail(input.value));
                    if (currentCanonical !== canonical) return;

                    uniqueResultCache.set(cacheKey, data);
                    if (data.skipped) {
                        setUniqueFeedback(input, 'clear');
                    } else if (data.available) {
                        setUniqueFeedback(input, 'available');
                    } else {
                        setUniqueFeedback(input, 'taken', data.message);
                    }
                } catch (err) {
                    if (err && err.name === 'AbortError') return;
                    setUniqueFeedback(input, 'clear');
                }
            }

            function scheduleUniqueFieldCheck(input, triggerSource) {
                const existingTimer = uniqueInputTimers.get(input);
                if (existingTimer) clearTimeout(existingTimer);

                if (triggerSource === 'blur' || triggerSource === 'category') {
                    runUniqueFieldCheck(input, triggerSource);
                    return;
                }

                setUniqueFeedback(input, 'clear');
                const timer = setTimeout(() => {
                    runUniqueFieldCheck(input, 'input');
                }, 550);
                uniqueInputTimers.set(input, timer);
            }

            function attachUniqueCheckListeners(context) {
                const selectors = [];
                if (uniqueRules.email) selectors.push('input[name*="[email]"]');
                if (uniqueRules.phone) selectors.push('input[name*="[phone]"]');
                if (uniqueRules.show_id_card) selectors.push('input[name*="[id_card]"]');
                if (selectors.length === 0) return;

                context.querySelectorAll(selectors.join(', ')).forEach(input => {
                    if (input.dataset.uniqueBound === '1') return;
                    input.dataset.uniqueBound = '1';
                    input.addEventListener('input', () => scheduleUniqueFieldCheck(input, 'input'));
                    input.addEventListener('blur', () => scheduleUniqueFieldCheck(input, 'blur'));
                    input.addEventListener('change', () => scheduleUniqueFieldCheck(input, 'blur'));
                });

                if (uniqueRules.show_id_card && !uniqueRules.id_card) {
                    context.querySelectorAll('input[type="radio"].cat-radio').forEach(radio => {
                        if (radio.dataset.uniqueCatBound === '1') return;
                        radio.dataset.uniqueCatBound = '1';
                        radio.addEventListener('change', () => {
                            const item = radio.closest('.participant-item');
                            const idInput = item ? item.querySelector('input[name*="[id_card]"]') : null;
                            if (idInput && idInput.value.trim()) {
                                scheduleUniqueFieldCheck(idInput, 'category');
                            }
                        });
                    });
                }
            }

            function attachListeners(context) {
                context.querySelectorAll('input[type="radio"], input.addon-checkbox').forEach(input => {
                    input.addEventListener('change', () => {
                        resetCoupon();
                        updateCalc();
                    });
                });
                attachUniqueCheckListeners(context);
            }

            document.querySelectorAll('input[name="payment_method"]').forEach(input => {
                input.addEventListener('change', updateCalc);
            });

            function addParticipant() {
                resetCoupon();
                const clone = template.cloneNode(true);
                const idx = participantCount++;

                clone.setAttribute('data-index', idx);
                clone.querySelector('.participant-title').textContent = `PESERTA #${idx + 1}`;

                // Show remove button & copy prev
                const removeBtn = clone.querySelector('.remove-participant');
                if (removeBtn) removeBtn.classList.remove('hidden');

                const copyPrev = clone.querySelector('.copy-prev-btn');
                if (copyPrev) copyPrev.classList.remove('hidden');

                // Update input names
                clone.querySelectorAll('input, select, textarea').forEach(el => {
                    const name = el.getAttribute('name');
                    if (name) {
                        el.setAttribute('name', name.replace(/participants\[\d+\]/, `participants[${idx}]`));
                    }
                    if (el.type === 'radio') {
                        // Keep radios grouped per participant, selecting first non-disabled category
                        const firstEnabledRadio = el.closest('.grid')?.querySelector('input[type="radio"]:not(:disabled)');
                        el.checked = firstEnabledRadio ? (el === firstEnabledRadio) : false;
                    } else if (el.type === 'checkbox') {
                        el.checked = false;
                    } else if (el.tagName === 'SELECT') {
                        el.selectedIndex = 0;
                    } else if (el.type === 'file') {
                        el.value = '';
                    } else if (el.type !== 'hidden') {
                        el.value = '';
                    }
                });

                const ocrStatus = clone.querySelector('.id-ocr-status');
                if (ocrStatus) {
                    ocrStatus.className = 'id-ocr-status hidden mt-2.5 text-xs rounded-md px-3 py-2';
                    ocrStatus.textContent = '';
                }
                const ocrBtnLabel = clone.querySelector('.id-ocr-btn-label');
                if (ocrBtnLabel) {
                    ocrBtnLabel.textContent = 'Upload Foto KTP/KIA/SIM';
                }

                clone.querySelectorAll('.unique-check-feedback').forEach(el => el.remove());
                clone.querySelectorAll('input').forEach(el => {
                    delete el.dataset.uniqueBound;
                    delete el.dataset.uniqueCatBound;
                    delete el.dataset.uniqueInvalid;
                    delete el.dataset.uniqueErrorMsg;
                    el.classList.remove('input-error');
                });

                removeBtn?.addEventListener('click', function() {
                    clone.remove();
                    resetCoupon();
                    updateCalc();
                });

                participantsWrapper.appendChild(clone);
                attachListeners(clone);
                updateCalc();

                setTimeout(() => {
                    clone.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }, 80);
            }

            if (addBtnTop) addBtnTop.addEventListener('click', addParticipant);
            if (addBtnBottom) addBtnBottom.addEventListener('click', addParticipant);

            attachListeners(document);
            updateCalc();

            // Coupon Logic
            const couponBtn = document.getElementById('applyCouponBtn');
            if (couponBtn) {
                couponBtn.addEventListener('click', () => {
                    const code = (document.getElementById('coupon_code').value || '').trim();
                    const msgEl = document.getElementById('couponMessage');
                    if (!code) {
                        if (msgEl) msgEl.innerHTML = '<span class="text-red-500">Masukkan kode promo.</span>';
                        return;
                    }

                    // Compute current subtotal using calculated category + addons
                    const currentSubtotal = currentCalculatedSubtotal > 0 ? currentCalculatedSubtotal : (() => {
                        let sub = 0;
                        document.querySelectorAll('.participant-item').forEach(item => {
                            const checkedRadio = item.querySelector('input[type="radio"].cat-radio:checked');
                            if (checkedRadio) {
                                sub += parseFloat(checkedRadio.getAttribute('data-price') || 0);
                            }
                        });
                        return sub;
                    })();

                    if (currentSubtotal <= 0) {
                        if (msgEl) msgEl.innerHTML = '<span class="text-red-500">Pilih kategori peserta terlebih dahulu.</span>';
                        return;
                    }

                    const originalText = couponBtn.innerHTML;
                    couponBtn.innerHTML = '...';
                    couponBtn.disabled = true;

                    fetch(`{{ route('events.register.coupon', $event->slug) }}`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            event_id: eventId,
                            coupon_code: code,
                            total_amount: currentSubtotal
                        })
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            appliedCoupon = data.coupon;
                            const is100 = data.is_100_percent || (data.coupon.type === 'percent' && parseFloat(data.coupon.value) >= 100);
                            discountAmount = is100 ? currentSubtotal : parseFloat(data.discount_amount || 0);
                            document.getElementById('coupon_code_hidden').value = data.coupon.code;
                            if (msgEl) msgEl.innerHTML = '<span class="text-emerald-600 font-bold">Kupon berhasil digunakan!</span>';
                            updateCalc();
                        } else {
                            discountAmount = 0;
                            document.getElementById('coupon_code_hidden').value = '';
                            if (msgEl) msgEl.innerHTML = `<span class="text-red-500">${data.message || 'Kupon tidak valid.'}</span>`;
                            updateCalc();
                        }
                    })
                    .catch(err => {
                        console.error(err);
                        if (msgEl) msgEl.innerHTML = '<span class="text-red-500">Gagal memvalidasi kupon.</span>';
                    })
                    .finally(() => {
                        couponBtn.innerHTML = originalText;
                        couponBtn.disabled = false;
                    });
                });
            }

            // Modal Helpers
            let isConfirmed = false;

            window.closeConfirmationModal = function() {
                const modal = document.getElementById('confirmationModal');
                if (modal) {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                }
                document.body.classList.remove('overflow-hidden');
            };

            window.closeFailureModal = function() {
                const failModal = document.getElementById('registrationFailureModal');
                if (failModal) {
                    failModal.classList.add('hidden');
                    failModal.classList.remove('flex');
                }
                document.body.classList.remove('overflow-hidden');

                // If any invalid input exists, focus it smoothly
                const firstErr = form.querySelector('.input-error');
                if (firstErr) {
                    setTimeout(() => {
                        firstErr.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        firstErr.focus();
                    }, 60);
                }
            };

            window.openFailureModal = function(contentHtml) {
                const failModal = document.getElementById('registrationFailureModal');
                const failMsg = document.getElementById('registrationFailureMessage');
                if (failModal) {
                    if (failMsg && contentHtml) {
                        failMsg.innerHTML = contentHtml;
                    }
                    failModal.classList.remove('hidden');
                    failModal.classList.add('flex');
                    document.body.classList.add('overflow-hidden');
                } else {
                    alert((contentHtml || 'Terjadi kendala pada pendaftaran.').replace(/<[^>]*>?/gm, ' '));
                }
            };

            // Event listeners for failure modal close
            const failCloseBtn = document.getElementById('closeFailureNowBtn');
            const failBackdropEl = document.getElementById('registrationFailureModalBackdrop');
            if (failCloseBtn) failCloseBtn.addEventListener('click', window.closeFailureModal);
            if (failBackdropEl) failBackdropEl.addEventListener('click', window.closeFailureModal);

            // Escape key listener for all modals
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    window.closeConfirmationModal();
                    window.closeFailureModal();
                    if (typeof closeTermsModal === 'function') closeTermsModal();
                    if (typeof closeLightbox === 'function') closeLightbox();
                }
            });

            // Comprehensive Client-side Form Validation with Visible Inline Messages
            function showFieldError(input, msg, globalMsg = null) {
                if (!input) return;

                input.classList.add('input-error');

                // Determine target container and insert position
                let container = null;
                let insertAfter = null;

                if (input.classList.contains('cat-radio')) {
                    const grid = input.closest('.grid');
                    if (grid) {
                        container = grid.parentElement;
                        insertAfter = grid;
                    }
                } else if (input.name === 'payment_method') {
                    const paymentWrapper = input.closest('.space-y-2\\.5') || input.closest('div');
                    if (paymentWrapper) {
                        container = paymentWrapper;
                        insertAfter = null;
                    }
                } else if (input.name === 'terms_agreed' || input.classList.contains('approval-checklist-checkbox')) {
                    const lbl = input.closest('label');
                    if (lbl) {
                        container = lbl.parentElement;
                        insertAfter = lbl;
                    }
                } else {
                    container = input.parentElement;
                    insertAfter = input;
                }

                if (!container) container = input.parentElement;

                const existingUniqueFb = container.querySelector('.unique-check-feedback');
                if (existingUniqueFb) existingUniqueFb.remove();

                let errEl = container.querySelector('.field-error-msg');
                if (!errEl) {
                    errEl = document.createElement('p');
                    errEl.className = 'field-error-msg text-xs text-rose-600 font-semibold mt-1.5 flex items-center gap-1.5';
                    if (insertAfter && insertAfter.nextSibling) {
                        container.insertBefore(errEl, insertAfter.nextSibling);
                    } else {
                        container.appendChild(errEl);
                    }
                }

                errEl.innerHTML = `<i class="fas fa-exclamation-circle text-[11px] shrink-0"></i><span>${msg}</span>`;

                if (!firstErrorInput) {
                    firstErrorInput = input;
                    firstErrorMessage = globalMsg || msg;
                }
                errorCount++;
            }

            function clearFieldError(input) {
                if (!input) return;
                if (input.dataset?.uniqueInvalid !== '1') {
                    input.classList.remove('input-error');
                }

                let container = null;
                if (input.classList.contains('cat-radio')) {
                    container = input.closest('.grid')?.parentElement;
                } else if (input.name === 'payment_method') {
                    container = input.closest('.space-y-2\\.5') || input.closest('div');
                } else if (input.name === 'terms_agreed' || input.classList.contains('approval-checklist-checkbox')) {
                    container = input.closest('label')?.parentElement;
                } else {
                    container = input.parentElement;
                }

                const err = container?.querySelector('.field-error-msg');
                if (err) err.remove();

                if (!form.querySelector('.field-error-msg')) {
                    const banner = document.getElementById('formValidationBanner');
                    if (banner) banner.remove();
                }
            }

            function clearAllFieldErrors() {
                form.querySelectorAll('.input-error').forEach(el => el.classList.remove('input-error'));
                form.querySelectorAll('.field-error-msg').forEach(el => el.remove());
                const banner = document.getElementById('formValidationBanner');
                if (banner) banner.remove();
            }

            // Real-time error highlight removal on input
            form.addEventListener('input', function(e) {
                if (e.target) clearFieldError(e.target);
            });
            form.addEventListener('change', function(e) {
                if (e.target) clearFieldError(e.target);
            });

            let firstErrorInput = null;
            let firstErrorMessage = '';
            let errorCount = 0;

            // Comprehensive Client-side Form Validation
            function validateRegistrationForm() {
                if (typeof window.syncSingleParticipantToPic === 'function') {
                    window.syncSingleParticipantToPic();
                }
                clearAllFieldErrors();
                firstErrorInput = null;
                firstErrorMessage = '';
                errorCount = 0;

                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                const singleFormMode = {{ $isSingleParticipantOnly ? 'true' : 'false' }};

                // 1. Validate PIC Data (skipped visually in 1-form direct mode since participant #1 validates & mirrors to PIC)
                if (!singleFormMode) {
                    const picNameInput = form.querySelector('[name="pic_name"]');
                    const picEmailInput = form.querySelector('[name="pic_email"]');
                    const picPhoneInput = form.querySelector('[name="pic_phone"]');

                    if (picNameInput) {
                        const val = picNameInput.value.trim();
                        if (!val) {
                            showFieldError(picNameInput, 'Nama PIC wajib diisi.', 'Nama PIC wajib diisi.');
                        } else if (val.length < 2) {
                            showFieldError(picNameInput, 'Nama PIC minimal 2 karakter.', 'Nama PIC minimal 2 karakter.');
                        }
                    }

                    if (picEmailInput) {
                        const val = picEmailInput.value.trim();
                        if (!val) {
                            showFieldError(picEmailInput, 'Email PIC wajib diisi.', 'Email PIC wajib diisi.');
                        } else if (!emailRegex.test(val)) {
                            showFieldError(picEmailInput, 'Format email PIC tidak valid.', 'Format email PIC tidak valid.');
                        }
                    }

                    if (picPhoneInput) {
                        const rawVal = picPhoneInput.value.trim();
                        const digits = rawVal.replace(/[^0-9]/g, '');
                        if (!digits) {
                            showFieldError(picPhoneInput, 'Nomor WhatsApp PIC wajib diisi.', 'Nomor WhatsApp PIC wajib diisi.');
                        } else if (digits.length < 10) {
                            showFieldError(picPhoneInput, 'Nomor WhatsApp PIC minimal 10 digit angka.', 'Nomor WhatsApp PIC minimal 10 digit angka.');
                        } else if (digits.length > 15) {
                            showFieldError(picPhoneInput, 'Nomor WhatsApp PIC maksimal 15 digit angka.', 'Nomor WhatsApp PIC maksimal 15 digit angka.');
                        }
                    }
                }

                // 2. Validate Participants Data
                const participantItems = form.querySelectorAll('.participant-item');
                if (participantItems.length === 0) {
                    window.openFailureModal('Minimal harus ada 1 peserta lomba.');
                    return false;
                }

                const participantEmails = [];
                const participantPhones = [];
                const participantNikList = [];

                participantItems.forEach((item, index) => {
                    const participantNum = index + 1;
                    const labelPrefix = `Peserta #${participantNum}: `;

                    // Category
                    const catChecked = item.querySelector('input[type="radio"].cat-radio:checked');
                    if (!catChecked) {
                        const firstCatRadio = item.querySelector('input[type="radio"].cat-radio');
                        showFieldError(firstCatRadio, 'Silakan pilih salah satu ' + @js(strtolower($categoryLabels['heading'])) + '.', `${labelPrefix}Pilih salah satu ` + @js(strtolower($categoryLabels['heading'])) + '.');
                    }

                    // Name
                    const nameInput = item.querySelector('input[name*="[name]"]');
                    if (nameInput) {
                        const val = nameInput.value.trim();
                        if (!val) {
                            showFieldError(nameInput, 'Nama lengkap peserta wajib diisi.', `${labelPrefix}Nama lengkap wajib diisi.`);
                        } else if (val.length < 2) {
                            showFieldError(nameInput, 'Nama lengkap minimal 2 karakter.', `${labelPrefix}Nama lengkap minimal 2 karakter.`);
                        }
                    }

                    // Gender
                    const genderSelect = item.querySelector('select[name*="[gender]"], input[name*="[gender]"]:checked');
                    const genderVal = genderSelect ? genderSelect.value : '';
                    if (!genderVal) {
                        const selectEl = item.querySelector('select[name*="[gender]"]');
                        showFieldError(selectEl, 'Jenis kelamin wajib dipilih.', `${labelPrefix}Jenis kelamin wajib dipilih.`);
                    }

                    // Email
                    const emailInput = item.querySelector('input[name*="[email]"]');
                    if (emailInput) {
                        const val = canonicalizeUniqueEmail(emailInput.value);
                        if (!val) {
                            showFieldError(emailInput, 'Email peserta wajib diisi.', `${labelPrefix}Email peserta wajib diisi.`);
                        } else if (!emailRegex.test(val)) {
                            showFieldError(emailInput, 'Format email tidak valid.', `${labelPrefix}Format email tidak valid.`);
                        } else if (uniqueRules.email && participantEmails.includes(val)) {
                            showFieldError(emailInput, 'Email sudah digunakan peserta lain dalam pendaftaran ini.', `${labelPrefix}Email sudah digunakan peserta lain dalam pendaftaran ini.`);
                        } else if (emailInput.dataset.uniqueInvalid === '1') {
                            const msg = emailInput.dataset.uniqueErrorMsg || 'Email ini sudah terdaftar pada event ini.';
                            showFieldError(emailInput, msg, `${labelPrefix}${msg}`);
                        } else if (uniqueRules.email) {
                            participantEmails.push(val);
                        }
                    }

                    // Phone
                    const phoneInput = item.querySelector('input[name*="[phone]"]');
                    if (phoneInput) {
                        const digits = phoneInput.value.trim().replace(/[^0-9]/g, '');
                        const canonPhone = canonicalizeUniquePhone(phoneInput.value);
                        if (!digits) {
                            showFieldError(phoneInput, 'Nomor WhatsApp/HP wajib diisi.', `${labelPrefix}Nomor WhatsApp/HP wajib diisi.`);
                        } else if (digits.length < 10) {
                            showFieldError(phoneInput, 'Nomor WhatsApp minimal 10 digit angka.', `${labelPrefix}Nomor WhatsApp minimal 10 digit angka.`);
                        } else if (digits.length > 15) {
                            showFieldError(phoneInput, 'Nomor WhatsApp maksimal 15 digit angka.', `${labelPrefix}Nomor WhatsApp maksimal 15 digit angka.`);
                        } else if (uniqueRules.phone && canonPhone && participantPhones.includes(canonPhone)) {
                            showFieldError(phoneInput, 'No. HP sudah digunakan peserta lain dalam pendaftaran ini.', `${labelPrefix}No. HP sudah digunakan peserta lain dalam pendaftaran ini.`);
                        } else if (phoneInput.dataset.uniqueInvalid === '1') {
                            const msg = phoneInput.dataset.uniqueErrorMsg || 'No. HP ini sudah terdaftar pada event ini.';
                            showFieldError(phoneInput, msg, `${labelPrefix}${msg}`);
                        } else if (uniqueRules.phone && canonPhone) {
                            participantPhones.push(canonPhone);
                        }
                    }

                    // ID Card / NIK
                    const idCardInput = item.querySelector('input[name*="[id_card]"]');
                    if (idCardInput && (idCardInput.hasAttribute('required') || idCardInput.value.trim())) {
                        const val = idCardInput.value.trim().replace(/[^0-9]/g, '');
                        if (!val) {
                            showFieldError(idCardInput, 'NIK (16 digit) wajib diisi.', `${labelPrefix}NIK (16 digit) wajib diisi.`);
                        } else if (val.length !== 16) {
                            showFieldError(idCardInput, `NIK harus tepat 16 digit angka (saat ini ${val.length} digit).`, `${labelPrefix}NIK harus tepat 16 digit angka.`);
                        } else if (participantNikList.includes(val)) {
                            showFieldError(idCardInput, `NIK "${val}" sudah digunakan peserta lain.`, `${labelPrefix}NIK "${val}" sudah digunakan peserta lain.`);
                        } else if (idCardInput.dataset.uniqueInvalid === '1') {
                            const msg = idCardInput.dataset.uniqueErrorMsg || 'NIK ini sudah terdaftar pada event ini.';
                            showFieldError(idCardInput, msg, `${labelPrefix}${msg}`);
                        } else {
                            participantNikList.push(val);
                        }
                    }

                    // Date of Birth
                    const dobInput = item.querySelector('input[name*="[date_of_birth]"]');
                    if (dobInput && (dobInput.hasAttribute('required') || dobInput.value.trim())) {
                        const val = dobInput.value.trim();
                        if (!val) {
                            showFieldError(dobInput, 'Tanggal lahir wajib diisi.', `${labelPrefix}Tanggal lahir wajib diisi.`);
                        } else {
                            const dobDate = new Date(val);
                            const today = new Date();
                            today.setHours(0, 0, 0, 0);
                            if (isNaN(dobDate.getTime()) || dobDate >= today) {
                                showFieldError(dobInput, 'Tanggal lahir harus sebelum hari ini.', `${labelPrefix}Tanggal lahir harus sebelum hari ini.`);
                            } else if (catChecked) {
                                const minAgeAttr = catChecked.getAttribute('data-min-age');
                                const maxAgeAttr = catChecked.getAttribute('data-max-age');
                                const catNameAttr = catChecked.getAttribute('data-cat-name') || 'kategori ini';
                                const minAge = minAgeAttr !== null && minAgeAttr !== '' ? parseInt(minAgeAttr, 10) : null;
                                const maxAge = maxAgeAttr !== null && maxAgeAttr !== '' ? parseInt(maxAgeAttr, 10) : null;
                                if (minAge !== null || maxAge !== null) {
                                    const refStr = "{{ $event->start_at ? $event->start_at->format('Y-m-d') : now()->format('Y-m-d') }}";
                                    const [by, bm, bd] = val.split('-').map(Number);
                                    const [ry, rm, rd] = refStr.split('-').map(Number);
                                    let age = ry - by;
                                    if (rm < bm || (rm === bm && rd < bd)) age--;
                                    if (age < 0) age = 0;
                                    if (minAge !== null && age < minAge) {
                                        showFieldError(dobInput, `Usia peserta (${age} tahun) kurang dari batas minimal ${catNameAttr} (${minAge} tahun).`, `${labelPrefix}Usia peserta (${age} tahun) kurang dari batas minimal ${catNameAttr} (${minAge} tahun).`);
                                    } else if (maxAge !== null && age > maxAge) {
                                        showFieldError(dobInput, `Usia peserta (${age} tahun) melebihi batas maksimal ${catNameAttr} (${maxAge} tahun).`, `${labelPrefix}Usia peserta (${age} tahun) melebihi batas maksimal ${catNameAttr} (${maxAge} tahun).`);
                                    }
                                }
                            }
                        }
                    }

                    // Address
                    const addressInput = item.querySelector('textarea[name*="[address]"], input[name*="[address]"]');
                    if (addressInput && (addressInput.hasAttribute('required') || addressInput.value.trim())) {
                        const val = addressInput.value.trim();
                        if (!val) {
                            showFieldError(addressInput, 'Alamat lengkap domisili wajib diisi.', `${labelPrefix}Alamat lengkap domisili wajib diisi.`);
                        } else if (val.length < 5) {
                            showFieldError(addressInput, 'Alamat lengkap minimal 5 karakter.', `${labelPrefix}Alamat lengkap minimal 5 karakter.`);
                        }
                    }

                    // Emergency Contact Name
                    const emNameInput = item.querySelector('input[name*="[emergency_contact_name]"]');
                    if (emNameInput && (emNameInput.hasAttribute('required') || emNameInput.value.trim())) {
                        const val = emNameInput.value.trim();
                        if (!val) {
                            showFieldError(emNameInput, 'Nama kontak darurat wajib diisi.', `${labelPrefix}Nama kontak darurat wajib diisi.`);
                        } else if (val.length < 2) {
                            showFieldError(emNameInput, 'Nama kontak darurat minimal 2 karakter.', `${labelPrefix}Nama kontak darurat minimal 2 karakter.`);
                        }
                    }

                    // Emergency Contact Number
                    const emNumInput = item.querySelector('input[name*="[emergency_contact_number]"]');
                    if (emNumInput && (emNumInput.hasAttribute('required') || emNumInput.value.trim())) {
                        const rawVal = emNumInput.value.trim();
                        const digits = rawVal.replace(/[^0-9]/g, '');
                        if (!digits) {
                            showFieldError(emNumInput, 'Nomor kontak darurat wajib diisi.', `${labelPrefix}Nomor kontak darurat wajib diisi.`);
                        } else if (digits.length < 10) {
                            showFieldError(emNumInput, 'Nomor kontak darurat minimal 10 digit angka.', `${labelPrefix}Nomor kontak darurat minimal 10 digit angka.`);
                        } else if (digits.length > 15) {
                            showFieldError(emNumInput, 'Nomor kontak darurat maksimal 15 digit angka.', `${labelPrefix}Nomor kontak darurat maksimal 15 digit angka.`);
                        }
                    }

                    // Jersey Size
                    const jerseySelect = item.querySelector('select[name*="[jersey_size]"]');
                    if (jerseySelect && jerseySelect.hasAttribute('required')) {
                        const val = jerseySelect.value.trim();
                        if (!val) {
                            showFieldError(jerseySelect, 'Ukuran jersey wajib dipilih.', `${labelPrefix}Ukuran jersey wajib dipilih.`);
                        }
                    }

                    // Blood Type
                    const bloodSelect = item.querySelector('select[name*="[blood_type]"]');
                    if (bloodSelect && bloodSelect.hasAttribute('required') && !bloodSelect.value.trim()) {
                        showFieldError(bloodSelect, 'Golongan darah wajib dipilih.', `${labelPrefix}Golongan darah wajib dipilih.`);
                    }

                    // Target Time
                    const targetTimeInput = item.querySelector('input[name*="[target_time]"]');
                    if (targetTimeInput && (targetTimeInput.hasAttribute('required') || targetTimeInput.value.trim())) {
                        const val = targetTimeInput.value.trim();
                        if (!val) {
                            showFieldError(targetTimeInput, 'Target waktu lari wajib diisi.', `${labelPrefix}Target waktu lari wajib diisi.`);
                        } else if (!/^(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d$/.test(val)) {
                            showFieldError(targetTimeInput, 'Format target waktu harus JJ:MM:DD (contoh: 01:30:00).', `${labelPrefix}Format target waktu harus JJ:MM:DD.`);
                        }
                    }

                    // Strava URL
                    const stravaInput = item.querySelector('input[name*="[strava_url]"]');
                    if (stravaInput && (stravaInput.hasAttribute('required') || stravaInput.value.trim())) {
                        const val = stravaInput.value.trim();
                        if (!val) {
                            showFieldError(stravaInput, 'Tautan aktivitas Strava wajib diisi.', `${labelPrefix}Tautan aktivitas Strava wajib diisi.`);
                        } else if (!/^https?:\/\/.+/i.test(val)) {
                            showFieldError(stravaInput, 'Tautan Strava harus diawali http:// atau https://.', `${labelPrefix}Format tautan Strava tidak valid.`);
                        }
                    }

                    // Dynamic Extra Fields (BIB Name, Emergency Relation, Medical History)
                    const bibNameInput = item.querySelector('input[name*="[bib_name]"]');
                    if (bibNameInput && bibNameInput.hasAttribute('required') && !bibNameInput.value.trim()) {
                        showFieldError(bibNameInput, 'Nama di BIB wajib diisi.', `${labelPrefix}Nama di BIB wajib diisi.`);
                    }

                    const emRelSelect = item.querySelector('select[name*="[emergency_contact_relation]"]');
                    if (emRelSelect && emRelSelect.hasAttribute('required') && !emRelSelect.value.trim()) {
                        showFieldError(emRelSelect, 'Hubungan kontak darurat wajib dipilih.', `${labelPrefix}Hubungan kontak darurat wajib dipilih.`);
                    }

                    const medHistInput = item.querySelector('input[name*="[medical_history]"]');
                    if (medHistInput && medHistInput.hasAttribute('required') && !medHistInput.value.trim()) {
                        showFieldError(medHistInput, 'Riwayat penyakit / kondisi medis wajib diisi.', `${labelPrefix}Riwayat penyakit / kondisi medis wajib diisi.`);
                    }
                });

                // 3. Payment Method (Only required if grand total > 0)
                if (currentCalculatedGrandTotal > 0) {
                    const paymentRadios = form.querySelectorAll('input[name="payment_method"]');
                    if (paymentRadios.length > 0) {
                        const checkedPm = form.querySelector('input[name="payment_method"]:checked');
                        if (!checkedPm) {
                            showFieldError(paymentRadios[0], 'Silakan pilih salah satu metode pembayaran.', 'Silakan pilih metode pembayaran.');
                        }
                    }
                }

                // 4. Terms & Approval Checklist Agreement
                const approvalCheckboxes = form.querySelectorAll('input.approval-checklist-checkbox[required]');
                approvalCheckboxes.forEach(function(cb) {
                    if (!cb.checked) {
                        showFieldError(cb, 'Poin persetujuan ini wajib dicentang.', 'Semua poin persetujuan pendaftaran wajib dicentang.');
                    }
                });

                const termsCheckbox = form.querySelector('input[name="terms_agreed"]');
                if (termsCheckbox && termsCheckbox.hasAttribute('required') && !termsCheckbox.checked) {
                    showFieldError(termsCheckbox, 'Anda harus menyetujui Syarat & Ketentuan lomba.', 'Anda harus menyetujui Syarat & Ketentuan lomba.');
                }

                if (firstErrorInput) {
                    // Show a summary banner in checkout card above submit button
                    const submitBtn = document.getElementById('submitBtn');
                    let banner = document.getElementById('formValidationBanner');
                    if (!banner && submitBtn && submitBtn.parentElement) {
                        banner = document.createElement('div');
                        banner.id = 'formValidationBanner';
                        banner.className = 'p-3 mb-3 rounded-md bg-rose-50 border border-rose-200 text-rose-700 text-xs flex items-start gap-2 shadow-sm animate-fadeIn';
                        submitBtn.parentElement.insertBefore(banner, submitBtn);
                    }
                    if (banner) {
                        banner.innerHTML = `<i class="fas fa-exclamation-circle text-rose-500 mt-0.5 shrink-0"></i><div><strong class="font-bold block">Mohon periksa kolom yang ditandai merah:</strong><span class="text-rose-600">${firstErrorMessage}</span></div>`;
                    }

                    firstErrorInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    setTimeout(() => {
                        try {
                            firstErrorInput.focus({ preventScroll: true });
                        } catch(err) {
                            firstErrorInput.focus();
                        }
                    }, 120);

                    return false;
                }

                return true;
            }

            form.addEventListener('submit', function(e) {
                if (isConfirmed) return;

                e.preventDefault();

                // Run Strict Pre-Submit Client-Side Validation
                if (!validateRegistrationForm()) {
                    return;
                }

                // Populate Confirmation Review
                const picName = form.querySelector('[name="pic_name"]')?.value || '';
                const picPhone = form.querySelector('[name="pic_phone"]')?.value || '';
                const picEmail = form.querySelector('[name="pic_email"]')?.value || '';

                document.getElementById('confPicName').textContent = picName || '-';
                document.getElementById('confPicPhone').textContent = picPhone || '-';
                document.getElementById('confPicEmail').textContent = picEmail || '-';

                const listContainer = document.getElementById('confParticipantsList');
                listContainer.innerHTML = '';

                const items = document.querySelectorAll('.participant-item');
                document.getElementById('confCountBadge').textContent = items.length + ' Peserta';

                items.forEach((item, i) => {
                    const pName = item.querySelector('input[name*="[name]"]')?.value || '-';
                    const pNik = item.querySelector('input[name*="[id_card]"]')?.value || '-';
                    const pSize = item.querySelector('select[name*="[jersey_size]"]')?.value || '-';
                    const catRadio = item.querySelector('input[type="radio"].cat-radio:checked');
                    let catName = '-';
                    if (catRadio) {
                        catName = catRadio.closest('label').querySelector('.font-bold')?.textContent || '-';
                    }

                    // Selected Addons
                    const checkedAddonElements = item.querySelectorAll('input.addon-checkbox:checked');
                    let addonsHtml = '';
                    if (checkedAddonElements.length > 0) {
                        const badges = [];
                        checkedAddonElements.forEach(cb => {
                            const lbl = cb.closest('label');
                            const aName = lbl?.querySelector('input[name*="[name]"]')?.value || lbl?.querySelector('.text-xs.font-bold')?.textContent?.trim() || 'Addon';
                            const aPrice = parseFloat(cb.dataset.price || '0');
                            const priceText = aPrice > 0 ? ` (+Rp ${aPrice.toLocaleString('id-ID')})` : '';
                            badges.push(`<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">+ ${aName}${priceText}</span>`);
                        });
                        addonsHtml = `<div class="mt-1.5 flex flex-wrap gap-1 items-center"><span class="text-[10px] font-bold text-slate-500">Addon:</span> ${badges.join('')}</div>`;
                    }

                    const row = document.createElement('div');
                    row.className = 'bg-white border border-slate-200 rounded p-2.5 text-xs flex justify-between items-start gap-2';
                    row.innerHTML = `
                        <div class="min-w-0 flex-1">
                            <span class="font-bold text-slate-900 block truncate">${i + 1}. ${pName}</span>
                            <span class="text-[11px] text-slate-500 block">NIK: ${pNik} • Jersey: ${pSize}</span>
                            ${addonsHtml}
                        </div>
                        <span class="font-bold text-theme-primary text-xs shrink-0 text-right">${catName}</span>
                    `;
                    listContainer.appendChild(row);
                });

                const confTotalEl = document.getElementById('confTotal');
                const confTotalRow = document.getElementById('confTotalRow');
                if (confTotalEl) {
                    confTotalEl.textContent = currentCalculatedGrandTotal > 0 ? formatRp(currentCalculatedGrandTotal) : 'Gratis';
                }
                if (confTotalRow) {
                    confTotalRow.classList.toggle('hidden', currentCalculatedGrandTotal <= 0 && currentCalculatedSubtotal <= 0);
                }

                // Update confirmation modal text based on grand total & EO approval setting
                const eventRequiresApproval = {{ !empty($event->premium_amenities['requires_approval']) ? 'true' : 'false' }};
                const confIntro = document.getElementById('confModalIntro');
                const confConfirmBtn = document.getElementById('confirmSubmitBtn');
                if (currentCalculatedGrandTotal <= 0) {
                    if (eventRequiresApproval && !appliedCoupon) {
                        if (confIntro) confIntro.textContent = 'Pendaftaran Anda memerlukan verifikasi & persetujuan (approval) panitia EO. Email konfirmasi dan E-Ticket baru akan dikirim setelah pendaftaran disetujui.';
                    } else {
                        if (confIntro) confIntro.textContent = 'Pendaftaran Anda bebas biaya (kupon 100% / gratis). Data pendaftaran akan langsung disetujui setelah Anda menekan tombol konfirmasi.';
                    }
                    if (confConfirmBtn) confConfirmBtn.textContent = 'Konfirmasi Pendaftaran';
                } else {
                    if (confIntro) confIntro.textContent = 'Mohon periksa data Anda sebelum dialihkan ke sistem pembayaran. Pastikan NIK, gender, dan ukuran jersey telah sesuai.';
                    if (confConfirmBtn) confConfirmBtn.textContent = 'Lanjut Bayar';
                }

                // Open Confirmation Modal
                const confModal = document.getElementById('confirmationModal');
                if (confModal) {
                    confModal.classList.remove('hidden');
                    confModal.classList.add('flex');
                    document.body.classList.add('overflow-hidden');
                }
            });

            // Confirm Submit Click
            const confirmBtn = document.getElementById('confirmSubmitBtn');
            if (confirmBtn) {
                confirmBtn.addEventListener('click', function() {
                    isConfirmed = true;
                    closeConfirmationModal();
                    processSubmission();
                });
            }

            function processSubmission() {
                if (typeof window.syncSingleParticipantToPic === 'function') {
                    window.syncSingleParticipantToPic();
                }
                const btn = document.getElementById('submitBtn');
                const originalText = btn ? btn.innerHTML : '';
                if (btn) {
                    btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Memproses...';
                    btn.disabled = true;
                }

                // Pre-cache participant info from DOM immediately into localStorage before network dispatch (skip when EO approval is required)
                if (!{{ !empty($event->premium_amenities['requires_approval']) ? 'true' : 'false' }}) {
                    try {
                        const preCached = [];
                        document.querySelectorAll('.participant-item').forEach(item => {
                            const n = item.querySelector('input[name*="[name]"]')?.value?.trim();
                            const sz = item.querySelector('select[name*="[jersey_size]"]')?.value;
                            const catRadio = item.querySelector('input[type="radio"].cat-radio:checked');
                            const catLabel = catRadio ? (catRadio.closest('label')?.querySelector('.font-bold')?.textContent?.trim() || '') : '';
                            const ph = item.querySelector('input[name*="[phone]"]')?.value;
                            const idc = item.querySelector('input[name*="[id_card]"]')?.value;
                            if (n) {
                                preCached.push({
                                    participant_name: n,
                                    jersey_size_label: sz || '-',
                                    category_label: catLabel || '-',
                                    phone: ph || '',
                                    id_card: idc || ''
                                });
                            }
                        });
                        if (preCached.length > 0) {
                            const prePayload = {
                                participants: preCached,
                                event_id: eventId,
                                pic_phone: form.querySelector('[name="pic_phone"]')?.value || '',
                                pic_name: form.querySelector('[name="pic_name"]')?.value || '',
                            };
                            localStorage.setItem('ruanglari_last_ticket_' + eventId, JSON.stringify(prePayload));
                            localStorage.setItem('ruanglari_last_ticket_latest', JSON.stringify(prePayload));
                        }
                    } catch(err) {}
                }

                const executeRequest = () => {
                    const formData = new FormData(form);
                    const tokenEl = document.getElementById('recaptchaToken');
                    if (tokenEl && tokenEl.value) {
                        formData.set('g-recaptcha-response', tokenEl.value);
                    }

                    fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json'
                        },
                        body: formData
                    })
                    .then(async r => {
                        let data;
                        try {
                            data = await r.json();
                        } catch(parseErr) {
                            data = { success: false, message: 'Respon server tidak valid (' + r.status + ').' };
                        }

                        if (!r.ok || !data.success) {
                            let errorList = [];
                            if (data.errors && typeof data.errors === 'object') {
                                Object.entries(data.errors).forEach(([field, msgs]) => {
                                    const arr = Array.isArray(msgs) ? msgs : [msgs];
                                    arr.forEach(msg => errorList.push(msg));

                                    // Map Laravel dot notation to form input name
                                    const parts = field.split('.');
                                    let fieldName = parts[0];
                                    for (let i = 1; i < parts.length; i++) {
                                        fieldName += `[${parts[i]}]`;
                                    }
                                    const invalidEl = form.querySelector(`[name="${fieldName}"]`);
                                    if (invalidEl) {
                                        showFieldError(invalidEl, arr[0], arr[0]);
                                    }
                                });
                            }

                            let formattedMsg = '';
                            if (errorList.length > 0) {
                                formattedMsg = '<ul class="list-disc pl-4 space-y-1">' + errorList.map(e => `<li>${e}</li>`).join('') + '</ul>';
                            } else {
                                formattedMsg = data.message || 'Terjadi kesalahan pada proses registrasi.';
                            }

                            window.openFailureModal(formattedMsg);

                            if (btn) {
                                btn.disabled = false;
                                btn.innerHTML = originalText;
                                isConfirmed = false;
                            }
                            return;
                        }

                        // Cache participant info for E-ticket ONLY if not waiting for EO approval
                        if (data.requires_approval || data.payment_status === 'pending') {
                            try {
                                localStorage.removeItem('ruanglari_last_ticket_' + eventId);
                                localStorage.removeItem('ruanglari_last_ticket_latest');
                            } catch(e) {}
                        } else {
                        try {
                            let participantsData = [];
                            if (Array.isArray(data.participants) && data.participants.length > 0) {
                                participantsData = data.participants.map(p => ({
                                    id: p.id,
                                    participant_name: p.participant_name || p.name || '-',
                                    jersey_size_label: p.jersey_size_label || p.jersey_size || '-',
                                    category_label: p.category_label || p.category || '-',
                                    qr_data: p.qr_data || (p.id ? `TICKET-${p.id}-${data.transaction_id || ''}` : ''),
                                    qr_url: p.qr_url || (p.qr_data ? `https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=${encodeURIComponent(p.qr_data)}` : (p.id ? `https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=TICKET-${p.id}-${data.transaction_id || ''}` : ''))
                                }));
                            } else {
                                document.querySelectorAll('.participant-item').forEach(item => {
                                    const n = item.querySelector('input[name*="[name]"]')?.value?.trim();
                                    const sz = item.querySelector('select[name*="[jersey_size]"]')?.value;
                                    const catRadio = item.querySelector('input[type="radio"].cat-radio:checked');
                                    const catLabel = catRadio ? (catRadio.closest('label')?.querySelector('.font-bold')?.textContent?.trim() || '') : '';
                                    const ph = item.querySelector('input[name*="[phone]"]')?.value;
                                    const idc = item.querySelector('input[name*="[id_card]"]')?.value;
                                    if (n) {
                                        participantsData.push({
                                            participant_name: n,
                                            jersey_size_label: sz || '-',
                                            category_label: catLabel || '-',
                                            phone: ph || '',
                                            id_card: idc || ''
                                        });
                                    }
                                });
                            }

                            const cachePayload = {
                                participants: participantsData,
                                registration_id: data.registration_id || null,
                                transaction_id: data.transaction_id || null,
                                event_id: eventId,
                                pic_phone: form.querySelector('[name="pic_phone"]')?.value || '',
                                pic_name: form.querySelector('[name="pic_name"]')?.value || ''
                            };
                            localStorage.setItem('ruanglari_last_ticket_' + eventId, JSON.stringify(cachePayload));
                            localStorage.setItem('ruanglari_last_ticket_latest', JSON.stringify(cachePayload));
                        } catch(e) {}
                        }

                        // 1. Midtrans Snap
                        if (data.success && data.snap_token) {
                            const runSnapPay = () => {
                                snap.pay(data.snap_token, {
                                    onSuccess: function(result) {
                                        const txId = (data.transaction_id || (result && result.transaction_id) || '');
                                        const refId = (data.registration_id || (result && result.order_id) || '');
                                        window.location.href = `{{ route("events.show", $event->slug) }}?payment=success&tx=` + encodeURIComponent(txId) + `&ref=` + encodeURIComponent(refId);
                                    },
                                    onPending: function(result) {
                                        const txId = (data.transaction_id || '');
                                        const refId = (data.registration_id || '');
                                        window.location.href = `{{ route("events.show", $event->slug) }}?payment=pending&tx=` + encodeURIComponent(txId) + `&ref=` + encodeURIComponent(refId);
                                    },
                                    onError: function() {
                                        alert('Pembayaran tidak berhasil diselesaikan.');
                                        if (btn) { btn.disabled = false; btn.innerHTML = originalText; isConfirmed = false; }
                                    },
                                    onClose: function() {
                                        window.location.href = `{{ route("events.show", $event->slug) }}?payment=pending&tx=` + encodeURIComponent(data.transaction_id || '') + `&ref=` + encodeURIComponent(data.registration_id || '');
                                    }
                                });
                            };

                            if (typeof window.snap !== 'undefined' && typeof window.snap.pay === 'function') {
                                runSnapPay();
                            } else {
                                const snapEl = document.getElementById('midtrans-snap-script');
                                if (snapEl) {
                                    snapEl.addEventListener('load', runSnapPay, { once: true });
                                    setTimeout(() => {
                                        if (typeof window.snap === 'undefined' && data.payment_url) {
                                            window.location.href = data.payment_url;
                                        }
                                    }, 3500);
                                } else if (data.payment_url) {
                                    window.location.href = data.payment_url;
                                }
                            }
                            return;
                        }

                        // 2. Moota Payment
                        if (data.success && data.payment_gateway === 'moota') {
                            if (window.RuangLariMoota && typeof window.RuangLariMoota.open === 'function' && data.transaction_id) {
                                if (btn) { btn.disabled = false; btn.innerHTML = originalText; isConfirmed = false; }
                                window.RuangLariMoota.open({
                                    transaction_id: data.transaction_id,
                                    registration_id: data.registration_id,
                                    final_amount: data.final_amount,
                                    unique_code: data.unique_code,
                                    phone: form.querySelector('[name="pic_phone"]')?.value || '',
                                    name: form.querySelector('[name="pic_name"]')?.value || '',
                                });
                                return;
                            }
                            if (data.redirect_url) {
                                window.location.href = data.redirect_url;
                                return;
                            }
                        }

                        // 3. Direct Success (Free / COD / Completed)
                        if (data.success) {
                            if (data.redirect_url) {
                                window.location.href = data.redirect_url;
                            } else {
                                window.location.href = `{{ route("events.show", $event->slug) }}?payment=success&tx=` + encodeURIComponent(data.transaction_id || '') + `&ref=` + encodeURIComponent(data.registration_id || '');
                            }
                            return;
                        }
                    })
                    .catch(err => {
                        console.error(err);
                        alert('Gagal menghubungi server. Silakan coba kembali.');
                        if (btn) { btn.disabled = false; btn.innerHTML = originalText; isConfirmed = false; }
                    });
                };

                @if(config('services.recaptcha.site_key'))
                    if (typeof grecaptcha !== 'undefined') {
                        grecaptcha.ready(function() {
                            grecaptcha.execute('{{ config('services.recaptcha.site_key') }}', {action: 'event_register'})
                            .then(function(token) {
                                const el = document.getElementById('recaptchaToken');
                                if (el) el.value = token;
                                executeRequest();
                            })
                            .catch(function(err) {
                                console.error('reCAPTCHA error:', err);
                                executeRequest();
                            });
                        });
                    } else {
                        executeRequest();
                    }
                @else
                    executeRequest();
                @endif
            }
        })();

        @if(!empty($regRulesCfg['waiting_room_enabled']) && !(auth()->check() && ((auth()->user()->role ?? null) === 'admin' || (int) auth()->id() === (int) $event->user_id)))
        // Lightweight Waiting Room active-slot heartbeat (every 2.5 min while tab is visible)
        (function() {
            const wrHeartbeatUrl = @json(route('api.events.waiting-room.status', $event->slug));
            setInterval(function() {
                if (document.visibilityState !== 'visible') return;
                fetch(wrHeartbeatUrl, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    cache: 'no-store'
                }).catch(function() {});
            }, 150000);
        })();
        @endif

        // E-Ticket Canvas Modal Handling on Success
        (function() {
            const successModal = document.getElementById('registrationSuccessModal');
            if (!successModal) return;

            const closeBtn = document.getElementById('registrationSuccessCloseBtn');
            const closeNowBtn = document.getElementById('closeNowBtn');
            const downloadBtn = document.getElementById('downloadEticketBtn');
            const canvas = document.getElementById('registrationSuccessEticketCanvas');
            const prevBtn = document.getElementById('eticketPrevBtn');
            const nextBtn = document.getElementById('eticketNextBtn');
            const participantLabel = document.getElementById('eticketParticipantLabel');
            const participantIndexEl = document.getElementById('eticketParticipantIndex');
            const participantTotalEl = document.getElementById('eticketParticipantTotal');
            const container = document.getElementById('registrationSuccessContainer');

            let cachedParticipants = [];
            let currentParticipantIdx = 0;
            let ticketNumber = '';
            const qrCache = {};

            function loadTicketCache() {
                try {
                    let serverTicketsRaw = container?.dataset.serverTickets;
                    if (serverTicketsRaw) {
                        if (serverTicketsRaw.includes('&quot;') || serverTicketsRaw.includes('&amp;')) {
                            const txt = document.createElement('textarea');
                            txt.innerHTML = serverTicketsRaw;
                            serverTicketsRaw = txt.value;
                        }
                        const parsed = JSON.parse(serverTicketsRaw);
                        ticketNumber = parsed.ref || parsed.registration_id || parsed.transaction_id || ticketNumber || '';
                        if (Array.isArray(parsed.participants) && parsed.participants.length > 0) {
                            cachedParticipants = parsed.participants;
                            return true;
                        }
                    }

                    const eventId = container?.dataset.eventId || '{{ $event->id }}';
                    let raw = localStorage.getItem('ruanglari_last_ticket_' + eventId);
                    if (!raw) {
                        raw = localStorage.getItem('ruanglari_last_ticket_latest');
                    }
                    if (raw) {
                        const parsed = JSON.parse(raw);
                        ticketNumber = parsed.registration_id || parsed.transaction_id || ticketNumber || '';
                        if (Array.isArray(parsed.participants) && parsed.participants.length > 0) {
                            cachedParticipants = parsed.participants;
                            return true;
                        }
                    }
                } catch(e) {
                    console.warn('loadTicketCache error:', e);
                }
                return false;
            }

            async function hydrateTicketFromServer() {
                try {
                    const urlParams = new URLSearchParams(window.location.search);
                    const tx = urlParams.get('tx') || urlParams.get('order_id') || '';
                    const ref = urlParams.get('ref') || urlParams.get('registration_id') || '';
                    const orderId = urlParams.get('order_id') || '';

                    const fetchUrl = new URL('{{ route("api.events.success-ticket", ["slug" => $event->slug]) }}', window.location.origin);
                    if (tx) fetchUrl.searchParams.set('tx', tx);
                    if (ref) fetchUrl.searchParams.set('ref', ref);
                    if (orderId) fetchUrl.searchParams.set('order_id', orderId);

                    const r = await fetch(fetchUrl.toString(), {
                        headers: { 'Accept': 'application/json' },
                        credentials: 'same-origin'
                    });
                    if (!r.ok) return false;
                    const res = await r.json().catch(() => null);
                    if (res && res.success && Array.isArray(res.participants) && res.participants.length > 0) {
                        cachedParticipants = res.participants;
                        ticketNumber = res.registration_id || res.transaction_id || ticketNumber || '';

                        const eventId = container?.dataset.eventId || '{{ $event->id }}';
                        const cachePayload = {
                            participants: cachedParticipants,
                            registration_id: ticketNumber,
                            transaction_id: res.transaction_id,
                            event_id: eventId
                        };
                        try {
                            localStorage.setItem('ruanglari_last_ticket_' + eventId, JSON.stringify(cachePayload));
                            localStorage.setItem('ruanglari_last_ticket_latest', JSON.stringify(cachePayload));
                        } catch(e) {}
                        return true;
                    }
                } catch(err) {
                    console.warn('hydrateTicketFromServer error:', err);
                }
                return false;
            }

            function drawLoadingTicket() {
                if (!canvas) return;
                const ctx = canvas.getContext('2d');
                if (!ctx) return;

                const eventName = container?.dataset.eventName || '{{ $event->name }}';
                const eventDate = container?.dataset.eventDate || '{{ $ticketDate }}';
                const eventLocation = container?.dataset.eventLocation || '{{ $ticketLocation }}';
                const primaryColor = window.THEME_PRIMARY_COLOR || '{{ $primaryColor }}';

                const w = canvas.width;
                const h = canvas.height;
                ctx.clearRect(0, 0, w, h);

                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, w, h);

                ctx.fillStyle = primaryColor;
                ctx.fillRect(0, 0, w, 24);

                ctx.strokeStyle = '#cbd5e1';
                ctx.lineWidth = 2;
                ctx.strokeRect(1, 1, w - 2, h - 2);

                ctx.fillStyle = '#0f172a';
                ctx.font = '800 28px "Inter Tight", sans-serif';
                ctx.fillText(eventName.toUpperCase(), 40, 80);

                ctx.fillStyle = '#64748b';
                ctx.font = '600 13px "Plus Jakarta Sans", sans-serif';
                ctx.fillText('WAKTU & TANGGAL PELAKSANAAN', 40, 125);
                ctx.fillStyle = '#0f172a';
                ctx.font = '700 16px "Plus Jakarta Sans", sans-serif';
                ctx.fillText(eventDate, 40, 148);

                ctx.fillStyle = '#64748b';
                ctx.font = '600 13px "Plus Jakarta Sans", sans-serif';
                ctx.fillText('LOKASI VENUE', 40, 190);
                ctx.fillStyle = '#0f172a';
                ctx.font = '700 16px "Plus Jakarta Sans", sans-serif';
                ctx.fillText(eventLocation, 40, 213);

                ctx.fillStyle = '#f8fafc';
                ctx.fillRect(40, 255, w - 80, 140);
                ctx.strokeStyle = '#e2e8f0';
                ctx.strokeRect(40, 255, w - 80, 140);

                ctx.fillStyle = '#64748b';
                ctx.font = '600 14px "Plus Jakarta Sans", sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText('Menyiapkan E-Ticket resmi Anda...', w / 2, 330);
                ctx.textAlign = 'left';

                if (participantLabel) participantLabel.textContent = 'Memuat data...';
            }

            function drawTicket(idx) {
                if (!canvas) return;
                const ctx = canvas.getContext('2d');
                if (!ctx) return;

                const eventName = container?.dataset.eventName || '{{ $event->name }}';
                const eventDate = container?.dataset.eventDate || '{{ $ticketDate }}';
                const eventLocation = container?.dataset.eventLocation || '{{ $ticketLocation }}';
                const primaryColor = window.THEME_PRIMARY_COLOR || '{{ $primaryColor }}';

                let pName = '-';
                let pSize = '-';
                let pCat = '-';
                let pId = null;
                let pQrData = '';
                let pQrUrl = '';

                if (cachedParticipants.length > 0) {
                    const p = cachedParticipants[idx] || cachedParticipants[0];
                    pName = p.participant_name || p.name || '-';
                    pSize = p.jersey_size_label || p.jersey_size || '-';
                    pCat = p.category_label || p.category || '-';
                    pId = p.id || null;
                    const resolvedTxId = p.transaction_id || ticketNumber || '';
                    pQrData = p.qr_data || (pId ? `TICKET-${pId}-${resolvedTxId}` : (ticketNumber ? `TICKET-${ticketNumber}` : 'TICKET-RL'));
                    pQrUrl = p.qr_url || `https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=${encodeURIComponent(pQrData)}`;
                } else {
                    pQrData = ticketNumber ? `TICKET-${ticketNumber}` : 'TICKET-RL';
                    pQrUrl = `https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=${encodeURIComponent(pQrData)}`;
                }

                if (participantLabel) participantLabel.textContent = pName;
                if (participantIndexEl) participantIndexEl.textContent = String(idx + 1);
                if (participantTotalEl) participantTotalEl.textContent = String(cachedParticipants.length || 1);

                if (prevBtn) prevBtn.style.display = cachedParticipants.length > 1 ? '' : 'none';
                if (nextBtn) nextBtn.style.display = cachedParticipants.length > 1 ? '' : 'none';

                const w = canvas.width;
                const h = canvas.height;
                ctx.clearRect(0, 0, w, h);

                // Ticket Background
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, w, h);

                // Top Primary Header Bar
                ctx.fillStyle = primaryColor;
                ctx.fillRect(0, 0, w, 24);

                // Outer border
                ctx.strokeStyle = '#cbd5e1';
                ctx.lineWidth = 2;
                ctx.strokeRect(1, 1, w - 2, h - 2);

                // Dotted Cut Separator
                const cutX = w * 0.68;
                ctx.strokeStyle = '#94a3b8';
                ctx.setLineDash([8, 6]);
                ctx.beginPath();
                ctx.moveTo(cutX, 36);
                ctx.lineTo(cutX, h - 36);
                ctx.stroke();
                ctx.setLineDash([]);

                // Left Section: Event Info
                ctx.fillStyle = '#0f172a';
                ctx.font = '800 28px "Inter Tight", sans-serif';
                ctx.fillText(eventName.toUpperCase(), 40, 80);

                ctx.fillStyle = '#64748b';
                ctx.font = '600 13px "Plus Jakarta Sans", sans-serif';
                ctx.fillText('WAKTU & TANGGAL PELAKSANAAN', 40, 125);

                ctx.fillStyle = '#0f172a';
                ctx.font = '700 16px "Plus Jakarta Sans", sans-serif';
                ctx.fillText(eventDate, 40, 148);

                ctx.fillStyle = '#64748b';
                ctx.font = '600 13px "Plus Jakarta Sans", sans-serif';
                ctx.fillText('LOKASI VENUE', 40, 190);

                ctx.fillStyle = '#0f172a';
                ctx.font = '700 16px "Plus Jakarta Sans", sans-serif';
                ctx.fillText(eventLocation, 40, 213);

                // Participant Box
                ctx.fillStyle = '#f8fafc';
                ctx.fillRect(40, 255, cutX - 80, 140);
                ctx.strokeStyle = '#e2e8f0';
                ctx.strokeRect(40, 255, cutX - 80, 140);

                ctx.fillStyle = '#64748b';
                ctx.font = '600 12px "Plus Jakarta Sans", sans-serif';
                ctx.fillText('NAMA PESERTA', 60, 285);

                ctx.fillStyle = '#0f172a';
                ctx.font = '800 20px "Plus Jakarta Sans", sans-serif';
                ctx.fillText(pName, 60, 312);

                ctx.fillStyle = '#64748b';
                ctx.font = '600 12px "Plus Jakarta Sans", sans-serif';
                ctx.fillText('KATEGORI', 60, 350);

                ctx.fillStyle = primaryColor;
                ctx.font = '700 16px "Plus Jakarta Sans", sans-serif';
                ctx.fillText(pCat, 60, 375);

                // Right Section: Stub
                ctx.fillStyle = '#10b981';
                ctx.font = '800 20px "Plus Jakarta Sans", sans-serif';
                ctx.fillText('CONFIRMED', cutX + 35, 70);

                ctx.fillStyle = '#64748b';
                ctx.font = '600 11px "Plus Jakarta Sans", sans-serif';
                ctx.fillText('JERSEY', cutX + 35, 102);
                ctx.fillStyle = primaryColor;
                ctx.font = '800 18px "Plus Jakarta Sans", sans-serif';
                ctx.fillText(pSize, cutX + 35, 124);

                ctx.fillStyle = '#64748b';
                ctx.font = '600 11px "Plus Jakarta Sans", sans-serif';
                ctx.fillText('NO. REGISTRASI', cutX + 135, 102);
                ctx.fillStyle = '#0f172a';
                var regVal = String(ticketNumber || 'VERIFIED');
                var regFontSz = 12;
                ctx.font = '700 ' + regFontSz + 'px "JetBrains Mono", monospace';
                while (regFontSz > 8 && ctx.measureText(regVal).width > (w - (cutX + 135) - 20)) {
                    regFontSz--;
                    ctx.font = '700 ' + regFontSz + 'px "JetBrains Mono", monospace';
                }
                ctx.fillText(regVal, cutX + 135, 124);

                // QR Code Card Container
                const cardX = 654;
                const cardY = 142;
                const cardW = 205;
                const cardH = 210;

                ctx.fillStyle = '#f8fafc';
                ctx.fillRect(cardX, cardY, cardW, cardH);
                ctx.strokeStyle = '#e2e8f0';
                ctx.lineWidth = 1;
                ctx.strokeRect(cardX, cardY, cardW, cardH);

                // QR Code Image & Label
                const qrSize = 130;
                const qrX = cardX + (cardW - qrSize) / 2;
                const qrY = cardY + 12;
                const cardCenterX = cardX + cardW / 2;
                const currentTicketIdx = idx;

                if (qrCache[pQrUrl] && qrCache[pQrUrl].complete) {
                    try {
                        ctx.fillStyle = '#ffffff';
                        ctx.fillRect(qrX, qrY, qrSize, qrSize);
                        ctx.drawImage(qrCache[pQrUrl], qrX, qrY, qrSize, qrSize);
                    } catch(e) {
                        console.warn('Canvas drawImage error:', e);
                    }
                } else {
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(qrX, qrY, qrSize, qrSize);
                    ctx.fillStyle = '#94a3b8';
                    ctx.font = '600 10px "Plus Jakarta Sans", sans-serif';
                    ctx.textAlign = 'center';
                    ctx.fillText('MEMUAT QR...', cardCenterX, qrY + 68);
                    ctx.textAlign = 'left';

                    const img = new Image();
                    img.crossOrigin = 'anonymous';
                    img.onload = function() {
                        qrCache[pQrUrl] = img;
                        if (currentParticipantIdx === currentTicketIdx) {
                            ctx.fillStyle = '#ffffff';
                            ctx.fillRect(qrX, qrY, qrSize, qrSize);
                            try {
                                ctx.drawImage(img, qrX, qrY, qrSize, qrSize);
                            } catch(e) {
                                console.warn('Canvas drawImage error:', e);
                            }
                        }
                    };
                    img.onerror = function() {
                        if (currentParticipantIdx === currentTicketIdx) {
                            ctx.fillStyle = '#f1f5f9';
                            ctx.fillRect(qrX, qrY, qrSize, qrSize);
                            ctx.fillStyle = '#64748b';
                            ctx.font = '700 10px "JetBrains Mono", monospace';
                            ctx.textAlign = 'center';
                            ctx.fillText('QR OFFLINE', cardCenterX, qrY + 68);
                            ctx.textAlign = 'left';
                        }
                    };
                    img.src = pQrUrl;
                }

                // QR Code Subtitle text (Matches Email QR Code)
                ctx.fillStyle = '#0f172a';
                ctx.font = '700 10px "JetBrains Mono", monospace';
                ctx.textAlign = 'center';
                ctx.fillText(pQrData, cardCenterX, cardY + 162);

                ctx.fillStyle = '#64748b';
                ctx.font = '600 9px "Plus Jakarta Sans", sans-serif';
                ctx.fillText('SCAN DI RACE PACK COLLECTION', cardCenterX, cardY + 180);

                ctx.fillStyle = '#94a3b8';
                ctx.font = '500 10px "Plus Jakarta Sans", sans-serif';
                ctx.fillText('Official Digital E-Ticket', cardCenterX, 380);
                ctx.textAlign = 'left';

                // Instructions footer
                ctx.fillStyle = '#94a3b8';
                ctx.font = '500 11px "Plus Jakarta Sans", sans-serif';
                ctx.fillText('Tunjukkan E-Ticket ini saat Race Pack Collection (RPC).', 40, 425);
            }

            async function openSuccessModal() {
                successModal.classList.remove('hidden');
                successModal.classList.add('flex');

                const hasCache = loadTicketCache();
                if (hasCache && cachedParticipants.length > 0) {
                    drawTicket(0);
                } else {
                    drawLoadingTicket();
                    const hydrated = await hydrateTicketFromServer();
                    if (hydrated && cachedParticipants.length > 0) {
                        drawTicket(0);
                    } else {
                        loadTicketCache();
                        drawTicket(0);
                    }
                }
            }

            function closeSuccessModal() {
                successModal.classList.add('hidden');
                successModal.classList.remove('flex');
                try {
                    const u = new URL(window.location.href);
                    u.searchParams.delete('payment');
                    u.searchParams.delete('tx');
                    u.searchParams.delete('ref');
                    u.searchParams.delete('order_id');
                    u.searchParams.delete('status_code');
                    u.searchParams.delete('transaction_status');
                    window.history.replaceState({}, '', u.toString());
                } catch(e) {}
            }

            closeBtn?.addEventListener('click', closeSuccessModal);
            closeNowBtn?.addEventListener('click', closeSuccessModal);

            prevBtn?.addEventListener('click', () => {
                if (cachedParticipants.length > 1) {
                    currentParticipantIdx = (currentParticipantIdx - 1 + cachedParticipants.length) % cachedParticipants.length;
                    drawTicket(currentParticipantIdx);
                }
            });

            nextBtn?.addEventListener('click', () => {
                if (cachedParticipants.length > 1) {
                    currentParticipantIdx = (currentParticipantIdx + 1) % cachedParticipants.length;
                    drawTicket(currentParticipantIdx);
                }
            });

            downloadBtn?.addEventListener('click', async function() {
                if (!canvas) return;
                if (!cachedParticipants.length) {
                    await hydrateTicketFromServer();
                }
                const p = cachedParticipants[currentParticipantIdx] || cachedParticipants[0] || {};
                const pQrData = p.qr_data || (p.id ? `TICKET-${p.id}-${p.transaction_id || ticketNumber || ''}` : (ticketNumber ? `TICKET-${ticketNumber}` : 'TICKET-RL'));
                const pQrUrl = p.qr_url || `https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=${encodeURIComponent(pQrData)}`;

                const triggerDownload = () => {
                    const link = document.createElement('a');
                    link.download = 'eticket-' + '{{ Str::slug($event->name) }}' + '-' + (currentParticipantIdx + 1) + '.png';
                    link.href = canvas.toDataURL('image/png');
                    link.click();
                };

                if (pQrUrl && (!qrCache[pQrUrl] || !qrCache[pQrUrl].complete)) {
                    const img = new Image();
                    img.crossOrigin = 'anonymous';
                    img.onload = function() {
                        qrCache[pQrUrl] = img;
                        drawTicket(currentParticipantIdx);
                        triggerDownload();
                    };
                    img.onerror = triggerDownload;
                    img.src = pQrUrl;
                } else {
                    triggerDownload();
                }
            });

            window.openApprovalPendingModal = function(refText) {
                const modalEl = document.getElementById('registrationApprovalPendingModal');
                if (!modalEl) return;
                const refWrap = document.getElementById('approvalPendingRefWrap');
                const refVal = document.getElementById('approvalPendingRefValue');
                if (refText && refWrap && refVal) {
                    refVal.textContent = refText;
                    refWrap.classList.remove('hidden');
                }
                modalEl.classList.remove('hidden');
                modalEl.classList.add('flex');
                document.body.classList.add('overflow-hidden');
            };

            window.closeApprovalPendingModal = function() {
                const modalEl = document.getElementById('registrationApprovalPendingModal');
                if (!modalEl) return;
                modalEl.classList.add('hidden');
                modalEl.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
                try {
                    const cleanUrl = new URL(window.location.href);
                    ['payment', 'tx', 'ref'].forEach(k => cleanUrl.searchParams.delete(k));
                    window.history.replaceState({}, '', cleanUrl.toString());
                } catch(e) {}
            };

            // Check URL param payment=success or payment=approval_pending
            const urlParams = new URLSearchParams(window.location.search);
            const paymentParam = String(urlParams.get('payment') || '').toLowerCase();
            const statusParam = String(urlParams.get('transaction_status') || '').toLowerCase();
            const isApprovalPendingUrl = paymentParam === 'approval_pending' || paymentParam === 'cod_pending';
            const isNonSuccessPayment = ['pending', 'approval_pending', 'cod_pending', 'failed', 'expired', 'cancel', 'deny'].includes(paymentParam)
                || ['pending', 'expire', 'cancel', 'deny', 'failure'].includes(statusParam);
            const isSuccessUrl = !isNonSuccessPayment && (
                paymentParam === 'success'
                || ['settlement', 'capture', 'success'].includes(statusParam)
                || urlParams.get('status_code') === '200'
            );

            if (isApprovalPendingUrl) {
                try {
                    localStorage.removeItem('ruanglari_last_ticket_' + (container?.dataset.eventId || ''));
                    localStorage.removeItem('ruanglari_last_ticket_latest');
                } catch(e) {}
                window.openApprovalPendingModal(urlParams.get('ref') || '');
            } else if (isSuccessUrl) {
                openSuccessModal();
            }
        })();

        // ==========================================
        // GPX INTERACTIVE MAP & LAZY LOADER MODULE
        // ==========================================
        window.activeGpxIdx = 0;
        window.gpxMaps = {};
        window.isLeafletLoaded = false;
        window.isLeafletLoading = false;
        window.gpxDataList = {!! json_encode(array_map(function($g) {
            return [
                'id' => $g['id'],
                'category_name' => $g['category_name'],
                'distance_formatted' => $g['distance_formatted'],
                'gpx_url' => $g['gpx_url'],
                'detail_url' => $g['detail_url'],
                'coordinates' => $g['coordinates'] ?? [],
            ];
        }, $gpxDataList)) !!};

        window.switchGpxCategory = function(targetIdx) {
            window.activeGpxIdx = targetIdx;
            
            // Switch tabs styling
            document.querySelectorAll('.gpx-tab-btn').forEach(btn => {
                const bIdx = parseInt(btn.getAttribute('data-gpx-tab-idx'), 10);
                if (bIdx === targetIdx) {
                    btn.classList.add('bg-theme-primary', 'text-white', 'shadow-sm');
                    btn.classList.remove('text-slate-600', 'hover:text-slate-900', 'hover:bg-slate-100');
                } else {
                    btn.classList.remove('bg-theme-primary', 'text-white', 'shadow-sm');
                    btn.classList.add('text-slate-600', 'hover:text-slate-900', 'hover:bg-slate-100');
                }
            });

            // Update header Database GPX button URL if present
            const headerDbBtn = document.getElementById('btn-header-gpx-detail');
            if (headerDbBtn && window.gpxDataList && window.gpxDataList[targetIdx] && window.gpxDataList[targetIdx].detail_url) {
                headerDbBtn.href = window.gpxDataList[targetIdx].detail_url;
            }

            // Switch content panes
            document.querySelectorAll('.gpx-tab-pane').forEach((pane, idx) => {
                if (idx === targetIdx) {
                    pane.classList.remove('hidden');
                    if (window.gpxMaps[targetIdx]) {
                        setTimeout(() => {
                            window.gpxMaps[targetIdx].invalidateSize();
                        }, 100);
                    } else {
                        window.loadGpxMap(targetIdx);
                    }
                } else {
                    pane.classList.add('hidden');
                }
            });
        };

        window.ensureLeafletLibraries = function() {
            return new Promise((resolve, reject) => {
                if (window.isLeafletLoaded && window.L && window.L.GPX) {
                    return resolve();
                }

                if (window.isLeafletLoading) {
                    const checkInterval = setInterval(() => {
                        if (window.isLeafletLoaded && window.L && window.L.GPX) {
                            clearInterval(checkInterval);
                            resolve();
                        }
                    }, 50);
                    return;
                }

                window.isLeafletLoading = true;

                // 1. Inject Leaflet CSS
                if (!document.getElementById('leaflet-css-cdn')) {
                    const link = document.createElement('link');
                    link.id = 'leaflet-css-cdn';
                    link.rel = 'stylesheet';
                    link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
                    document.head.appendChild(link);
                }

                // 2. Inject Leaflet JS
                const loadLeafletJs = new Promise((resJs, rejJs) => {
                    if (window.L) return resJs();
                    const s = document.createElement('script');
                    s.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
                    s.async = true;
                    s.onload = resJs;
                    s.onerror = rejJs;
                    document.head.appendChild(s);
                });

                loadLeafletJs.then(() => {
                    if (window.L && window.L.GPX) {
                        window.isLeafletLoaded = true;
                        window.isLeafletLoading = false;
                        return resolve();
                    }

                    const gpxScript = document.createElement('script');
                    gpxScript.src = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet-gpx/1.7.0/gpx.min.js';
                    gpxScript.async = true;
                    gpxScript.onload = () => {
                        window.isLeafletLoaded = true;
                        window.isLeafletLoading = false;
                        resolve();
                    };
                    gpxScript.onerror = () => {
                        window.isLeafletLoading = false;
                        reject(new Error('Gagal memuat plugin Leaflet GPX.'));
                    };
                    document.head.appendChild(gpxScript);
                }).catch((err) => {
                    window.isLeafletLoading = false;
                    reject(err);
                });
            });
        };

        window.loadGpxMap = function(idx) {
            const dataItem = (window.gpxDataList && window.gpxDataList[idx]) ? window.gpxDataList[idx] : null;
            if (!dataItem) return;

            const placeholder = document.getElementById('gpx-placeholder-' + idx);
            const loadBtn = document.getElementById('btn-load-gpx-map-' + idx);
            const mapDom = document.getElementById('gpx-live-map-' + idx);

            if (!mapDom) return;

            if (loadBtn) {
                loadBtn.disabled = true;
                loadBtn.innerHTML = '<i class="fas fa-spinner fa-spin text-xs"></i> <span>Memuat Peta...</span>';
            }

            window.ensureLeafletLibraries().then(() => {
                if (placeholder) {
                    placeholder.classList.add('hidden');
                }

                if (window.gpxMaps[idx]) {
                    window.gpxMaps[idx].invalidateSize();
                    return;
                }

                const themeColor = getComputedStyle(document.documentElement).getPropertyValue('--theme-primary').trim() || '#059669';

                // Initialize Leaflet Map
                const map = L.map(mapDom, {
                    scrollWheelZoom: false, // Prevent scroll trapping on mobile
                    zoomControl: true,
                }).setView([-6.2, 106.8], 12);

                // Add CartoDB Voyager tiles (clean light tiles)
                L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
                    maxZoom: 19,
                    subdomains: ['a', 'b', 'c', 'd'],
                    attribution: '&copy; CARTO &copy; OpenStreetMap'
                }).addTo(map);

                window.gpxMaps[idx] = map;

                let hasRenderedTrack = false;

                // 1. Try rendering polyline directly from coordinates (instant & 100% reliable)
                if (Array.isArray(dataItem.coordinates) && dataItem.coordinates.length > 1) {
                    const latlngs = [];
                    dataItem.coordinates.forEach(pt => {
                        let lat = null, lng = null;
                        if (Array.isArray(pt)) {
                            lat = parseFloat(pt[0]);
                            lng = parseFloat(pt[1]);
                        } else if (typeof pt === 'object' && pt !== null) {
                            lat = parseFloat(pt.lat || pt.latitude);
                            lng = parseFloat(pt.lng || pt.lon || pt.longitude);
                        }
                        if (!isNaN(lat) && !isNaN(lng)) {
                            latlngs.push([lat, lng]);
                        }
                    });

                    if (latlngs.length > 1) {
                        const polyline = L.polyline(latlngs, {
                            color: themeColor,
                            weight: 5,
                            opacity: 0.95,
                            lineCap: 'round',
                            lineJoin: 'round'
                        }).addTo(map);

                        // Start Marker
                        L.circleMarker(latlngs[0], {
                            radius: 7,
                            fillColor: '#10B981',
                            color: '#ffffff',
                            weight: 2.5,
                            opacity: 1,
                            fillOpacity: 1
                        }).bindTooltip('Start (0 KM)', { permanent: false }).addTo(map);

                        // Finish Marker
                        L.circleMarker(latlngs[latlngs.length - 1], {
                            radius: 7,
                            fillColor: '#EF4444',
                            color: '#ffffff',
                            weight: 2.5,
                            opacity: 1,
                            fillOpacity: 1
                        }).bindTooltip('Finish (' + (dataItem.distance_formatted || '') + ' KM)', { permanent: false }).addTo(map);

                        map.fitBounds(polyline.getBounds(), { padding: [35, 35] });
                        hasRenderedTrack = true;
                    }
                }

                // 2. Fallback to L.GPX if coordinates not available
                if (!hasRenderedTrack && dataItem.gpx_url) {
                    new L.GPX(dataItem.gpx_url, {
                        async: true,
                        marker_options: {
                            startIconUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet-gpx/1.7.0/pin-icon-start.png',
                            endIconUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet-gpx/1.7.0/pin-icon-end.png',
                            shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet-gpx/1.7.0/pin-shadow.png'
                        },
                        polyline_options: {
                            color: themeColor,
                            weight: 5,
                            opacity: 0.95,
                            lineCap: 'round',
                            lineJoin: 'round'
                        }
                    }).on('loaded', function(e) {
                        map.fitBounds(e.target.getBounds(), { padding: [35, 35] });
                    }).on('error', function() {
                        console.warn('GPX file could not be parsed directly:', dataItem.gpx_url);
                    }).addTo(map);
                }

                setTimeout(() => map.invalidateSize(), 200);

                window.addEventListener('resize', () => {
                    map.invalidateSize();
                });
            }).catch(err => {
                console.error(err);
                if (loadBtn) {
                    loadBtn.disabled = false;
                    loadBtn.innerHTML = '<i class="fas fa-triangle-exclamation text-xs"></i> <span>Gagal Memuat. Coba Lagi</span>';
                }
            });
        };

        // Auto-load on scroll intersection (Load saat dibuka / saat section terlihat)
        document.addEventListener('DOMContentLoaded', function() {
            // Auto scroll to pending payment alert if ?payment=pending
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('payment') === 'pending') {
                const scrollToPending = function() {
                    const pendingAlert = document.getElementById('pendingPaymentAlert');
                    if (pendingAlert) {
                        pendingAlert.scrollIntoView({
                            behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
                            block: 'center'
                        });
                    }
                };
                setTimeout(scrollToPending, 300);
                window.addEventListener('load', function() {
                    setTimeout(scrollToPending, 150);
                });
            }

            const routeSec = document.getElementById('route');
            if (routeSec && 'IntersectionObserver' in window) {
                const routeObs = new IntersectionObserver((entries, obs) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            window.loadGpxMap(window.activeGpxIdx || 0);
                            obs.disconnect();
                        }
                    });
                }, { rootMargin: '150px 0px' });
                routeObs.observe(routeSec);
            }

            // Also trigger on click navbar anchor #route
            document.querySelectorAll('a[href="#route"]').forEach(a => {
                a.addEventListener('click', () => {
                    setTimeout(() => window.loadGpxMap(window.activeGpxIdx || 0), 100);
                });
            });
        });
    </script>
</body>
</html>
