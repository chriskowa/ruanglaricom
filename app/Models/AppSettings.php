<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSettings extends Model
{
    protected $guarded = [];

    private const LAYOUT_BUNDLE_CACHE_KEY = 'app_settings.layout_bundle_v1';

    private const LAYOUT_BUNDLE_KEYS = [
        'theme_public',
        'theme_dashboard',
        'google_search_console',
        'bing_search_console',
        'google_analytics',
        'google_ads_tag',
        'seo_meta_title_default',
        'seo_meta_description_default',
        'seo_meta_keywords_default',
        'site_title',
        'social_instagram',
        'social_tiktok',
        'social_strava',
        'social_youtube',
    ];

    /** @var array<string, mixed>|null */
    private static ?array $layoutBundleMemo = null;

    /** @var array<string, mixed> */
    private static array $requestMemo = [];

    /**
     * Load all layout/theme/SEO/footer settings in 1 single cache hit (1 SQL query on cold cache)
     * plus in-request static memoization for 0-cost repeated reads.
     *
     * @return array<string, mixed>
     */
    public static function layoutBundle(): array
    {
        if (self::$layoutBundleMemo !== null) {
            return self::$layoutBundleMemo;
        }

        try {
            self::$layoutBundleMemo = \Illuminate\Support\Facades\Cache::remember(
                self::LAYOUT_BUNDLE_CACHE_KEY,
                3600,
                function () {
                    return self::query()
                        ->whereIn('key', self::LAYOUT_BUNDLE_KEYS)
                        ->pluck('value', 'key')
                        ->all();
                }
            );
        } catch (\Throwable $e) {
            self::$layoutBundleMemo = [];
        }

        return self::$layoutBundleMemo;
    }

    public static function clearRuntimeCache(): void
    {
        self::$layoutBundleMemo = null;
        self::$requestMemo = [];
        \Illuminate\Support\Facades\Cache::forget(self::LAYOUT_BUNDLE_CACHE_KEY);
    }

    public static function get($key, $default = null)
    {
        $keyStr = (string) $key;

        if (in_array($keyStr, self::LAYOUT_BUNDLE_KEYS, true)) {
            $bundle = self::layoutBundle();

            return array_key_exists($keyStr, $bundle) && $bundle[$keyStr] !== null
                ? $bundle[$keyStr]
                : $default;
        }

        if (array_key_exists($keyStr, self::$requestMemo)) {
            return self::$requestMemo[$keyStr] !== null ? self::$requestMemo[$keyStr] : $default;
        }

        $value = \Illuminate\Support\Facades\Cache::remember("app_settings.{$keyStr}", 3600, function () use ($keyStr) {
            $setting = self::where('key', $keyStr)->first();

            return $setting ? $setting->value : null;
        });

        self::$requestMemo[$keyStr] = $value;

        return $value !== null ? $value : $default;
    }

    public static function set($key, $value)
    {
        $keyStr = (string) $key;
        \Illuminate\Support\Facades\Cache::forget("app_settings.{$keyStr}");
        unset(self::$requestMemo[$keyStr]);

        if (in_array($keyStr, self::LAYOUT_BUNDLE_KEYS, true)) {
            self::$layoutBundleMemo = null;
            \Illuminate\Support\Facades\Cache::forget(self::LAYOUT_BUNDLE_CACHE_KEY);
        }

        return self::updateOrCreate(
            ['key' => $keyStr],
            ['value' => $value]
        );
    }

    /**
     * Resolve active map provider configuration managed from Admin Settings.
     *
     * @return array{provider: string, osm_style: string, mapbox_token: string, raw_mapbox_token: string}
     */
    public static function mapConfig(): array
    {
        $provider = strtolower(trim((string) self::get('map_provider', 'openstreetmap')));
        if (!in_array($provider, ['openstreetmap', 'mapbox'], true)) {
            $provider = 'openstreetmap';
        }

        $osmStyle = strtolower(trim((string) self::get('map_osm_style', 'liberty')));
        if ($osmStyle === 'carto_voyager') {
            $osmStyle = 'bright';
        } elseif ($osmStyle === 'carto_dark') {
            $osmStyle = 'dark';
        }
        if (!in_array($osmStyle, ['liberty', 'bright', 'positron', 'dark', 'fiord', 'osm'], true)) {
            $osmStyle = 'liberty';
        }

        $rawToken = trim((string) self::get('mapbox_token', ''));
        if ($rawToken === '') {
            $rawToken = trim((string) config('services.mapbox.token', ''));
        }

        return [
            'provider' => $provider,
            'osm_style' => $osmStyle,
            'mapbox_token' => ($provider === 'mapbox' && $rawToken !== '') ? $rawToken : '',
            'raw_mapbox_token' => $rawToken,
        ];
    }

    /**
     * Single source of truth for all RuangLari visual theme presets (Dark & Light).
     *
     * @return array<string, array<string, mixed>>
     */
    public static function themePresets(): array
    {
        return [
            'dark-lime' => [
                'key' => 'dark-lime',
                'name' => 'Midnight Lime',
                'subtitle' => 'Identitas default RuangLari (navy pekat + lime)',
                'mode' => 'dark',
                'dark_fallback' => 'dark-lime',
                'swatches' => ['bg' => '#050A14', 'surface' => '#0D131F', 'border' => '#1E293B', 'accent' => '#C7FF00', 'accent_fg' => '#050A14', 'text' => '#FFFFFF'],
            ],
            'dark-orange' => [
                'key' => 'dark-orange',
                'name' => 'Carbon Signal Orange',
                'subtitle' => 'Sporty hangat, natural pelari & telemetri GPS',
                'mode' => 'dark',
                'dark_fallback' => 'dark-orange',
                'swatches' => ['bg' => '#0A0D12', 'surface' => '#121720', 'border' => '#222B3A', 'accent' => '#F95716', 'accent_fg' => '#FFFFFF', 'text' => '#F8FAFC'],
            ],
            'dark-red' => [
                'key' => 'dark-red',
                'name' => 'Obsidian Track Red',
                'subtitle' => 'Editorial olahraga tajam, selaras brand red',
                'mode' => 'dark',
                'dark_fallback' => 'dark-red',
                'swatches' => ['bg' => '#090B0F', 'surface' => '#12161E', 'border' => '#232A36', 'accent' => '#E63946', 'accent_fg' => '#FFFFFF', 'text' => '#F8FAFC'],
            ],
            'dark-amber' => [
                'key' => 'dark-amber',
                'name' => 'Warm Carbon Amber',
                'subtitle' => 'Endurance premium, dewasa & nyaman dibaca lama',
                'mode' => 'dark',
                'dark_fallback' => 'dark-amber',
                'swatches' => ['bg' => '#0B0C0E', 'surface' => '#14161A', 'border' => '#262A32', 'accent' => '#F59E0B', 'accent_fg' => '#0B0C0E', 'text' => '#FAFAFA'],
            ],
            'dark-mono' => [
                'key' => 'dark-mono',
                'name' => 'Midnight Monochrome',
                'subtitle' => 'Minimalis bersih dengan CTA putih tegas',
                'mode' => 'dark',
                'dark_fallback' => 'dark-mono',
                'swatches' => ['bg' => '#060B14', 'surface' => '#0E1624', 'border' => '#1E2D42', 'accent' => '#FFFFFF', 'accent_fg' => '#060B14', 'text' => '#FFFFFF'],
            ],
            'light-red' => [
                'key' => 'light-red',
                'name' => 'Editorial Light Red',
                'subtitle' => 'Terang bersih dengan aksen merah RuangLari',
                'mode' => 'light',
                'dark_fallback' => 'dark-red',
                'swatches' => ['bg' => '#F8FAFC', 'surface' => '#FFFFFF', 'border' => '#E2E8F0', 'accent' => '#C11E09', 'accent_fg' => '#FFFFFF', 'text' => '#0F172A'],
            ],
            'light-orange' => [
                'key' => 'light-orange',
                'name' => 'Daylight Signal Orange',
                'subtitle' => 'Terang sporty berenergi dengan aksen oranye lari',
                'mode' => 'light',
                'dark_fallback' => 'dark-orange',
                'swatches' => ['bg' => '#F8FAFC', 'surface' => '#FFFFFF', 'border' => '#E2E8F0', 'accent' => '#EA580C', 'accent_fg' => '#FFFFFF', 'text' => '#0F172A'],
            ],
            'light-slate' => [
                'key' => 'light-slate',
                'name' => 'Athletic Light Monochrome',
                'subtitle' => 'Editorial terang minimalis dengan aksen tinta gelap',
                'mode' => 'light',
                'dark_fallback' => 'dark-mono',
                'swatches' => ['bg' => '#F8FAFC', 'surface' => '#FFFFFF', 'border' => '#CBD5E1', 'accent' => '#0F172A', 'accent_fg' => '#FFFFFF', 'text' => '#0F172A'],
            ],
            'editorial-2027' => [
                'key' => 'editorial-2027',
                'name' => 'Editorial 2027 (Paper & Ink)',
                'subtitle' => 'Gaya RuangLari 2027: kanvas paper hangat, ink hutan, lime & Space Grotesk',
                'mode' => 'light',
                'dark_fallback' => 'dark-lime',
                'swatches' => ['bg' => '#F1F0E9', 'surface' => '#FBFCF7', 'border' => '#CFD5C9', 'accent' => '#D5FF58', 'accent_fg' => '#101713', 'text' => '#101713'],
            ],
        ];
    }

    /**
     * Resolve active theme settings stored in AppSettings (1-hit cached bundle).
     *
     * @return array{public: string, dashboard: string}
     */
    public static function themeConfig(): array
    {
        $presets = self::themePresets();
        $bundle = self::layoutBundle();

        $public = (string) ($bundle['theme_public'] ?? 'dark-lime');
        $dashboard = (string) ($bundle['theme_dashboard'] ?? 'dark-lime');

        if (! isset($presets[$public])) {
            $public = 'dark-lime';
        }
        if (! isset($presets[$dashboard])) {
            $dashboard = 'dark-lime';
        }

        return [
            'public' => $public,
            'dashboard' => $dashboard,
        ];
    }

    /**
     * Resolve final theme applied to a specific page with safe Light-mode fallback for legacy dark views.
     *
     * @return array{key: string, requested_key: string, mode: string, meta: array<string, mixed>, is_fallback: bool}
     */
    public static function resolvePageTheme(bool $isDashboard, bool $supportsLightTheme = false): array
    {
        $presets = self::themePresets();
        $config = self::themeConfig();
        $requestedKey = $isDashboard ? $config['dashboard'] : $config['public'];
        $requested = $presets[$requestedKey] ?? $presets['dark-lime'];

        $isFallback = false;
        $applied = $requested;

        if ($requested['mode'] === 'light' && ! $supportsLightTheme) {
            $fallbackKey = (string) ($requested['dark_fallback'] ?? 'dark-lime');
            $applied = $presets[$fallbackKey] ?? $presets['dark-lime'];
            $isFallback = true;
        }

        return [
            'key' => $applied['key'],
            'requested_key' => $requestedKey,
            'mode' => $applied['mode'],
            'meta' => $applied,
            'is_fallback' => $isFallback,
        ];
    }
}
