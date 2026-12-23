<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class RunLinkPage extends Model
{
    public const TABLE = 'runlink_pages';

    protected $table = self::TABLE;

    public const THEME_PRESETS = [
        'editorial_paper' => [
            'label' => 'Editorial Paper',
            'mode' => 'light',
            'bg' => '#F1F0E9',
            'surface' => '#FBFCF7',
            'surface_alt' => '#E7E8DF',
            'border' => '#CFD5C9',
            'text' => '#101713',
            'muted' => '#4E5B52',
            'accent' => '#294D3B',
            'accent_fg' => '#FBFCF7',
        ],
        'sandstone' => [
            'label' => 'Sandstone Warm',
            'mode' => 'light',
            'bg' => '#F5F0E6',
            'surface' => '#FFFDF9',
            'surface_alt' => '#EBE3D5',
            'border' => '#D6CBB8',
            'text' => '#1E1A15',
            'muted' => '#5C5245',
            'accent' => '#C2410C',
            'accent_fg' => '#FFFDF9',
        ],
        'track_chalk' => [
            'label' => 'Track Chalk',
            'mode' => 'light',
            'bg' => '#F6F7F4',
            'surface' => '#FFFFFF',
            'surface_alt' => '#E9ECE6',
            'border' => '#D0D6CC',
            'text' => '#11181C',
            'muted' => '#475569',
            'accent' => '#DC2626',
            'accent_fg' => '#FFFFFF',
        ],
        'slate_studio' => [
            'label' => 'Slate Studio',
            'mode' => 'light',
            'bg' => '#F1F5F9',
            'surface' => '#FFFFFF',
            'surface_alt' => '#E2E8F0',
            'border' => '#CBD5E1',
            'text' => '#0F172A',
            'muted' => '#475569',
            'accent' => '#0F172A',
            'accent_fg' => '#F8FAFC',
        ],
        'terracotta_sun' => [
            'label' => 'Terracotta Sun',
            'mode' => 'light',
            'bg' => '#FAF4EE',
            'surface' => '#FFFDFB',
            'surface_alt' => '#F2E5D9',
            'border' => '#DFCBB9',
            'text' => '#23160F',
            'muted' => '#66493A',
            'accent' => '#9A3412',
            'accent_fg' => '#FFFFFF',
        ],
        'dark_athletic' => [
            'label' => 'Dark Athletic',
            'mode' => 'dark',
            'bg' => '#080A0D',
            'surface' => '#11161D',
            'surface_alt' => '#18202A',
            'border' => '#243040',
            'text' => '#F8FAFC',
            'muted' => '#CBD5E1',
            'accent' => '#CCFF00',
            'accent_fg' => '#080A0D',
        ],
        'forest_signal' => [
            'label' => 'Forest Signal',
            'mode' => 'dark',
            'bg' => '#0F1F18',
            'surface' => '#172C23',
            'surface_alt' => '#203B2F',
            'border' => '#2D5241',
            'text' => '#F4F7F2',
            'muted' => '#C9D8CD',
            'accent' => '#D5FF58',
            'accent_fg' => '#0F1F18',
        ],
        'midnight_carbon' => [
            'label' => 'Midnight Carbon',
            'mode' => 'dark',
            'bg' => '#0C0F14',
            'surface' => '#161B24',
            'surface_alt' => '#1F2633',
            'border' => '#2E3748',
            'text' => '#F1F5F9',
            'muted' => '#CBD5E1',
            'accent' => '#F97316',
            'accent_fg' => '#0C0F14',
        ],
        'crimson_pace' => [
            'label' => 'Crimson Pace',
            'mode' => 'dark',
            'bg' => '#120B0D',
            'surface' => '#1D1216',
            'surface_alt' => '#2A1A20',
            'border' => '#3D262E',
            'text' => '#FAF5F6',
            'muted' => '#D6C3C9',
            'accent' => '#E63946',
            'accent_fg' => '#FFFFFF',
        ],
        'ocean_endurance' => [
            'label' => 'Ocean Endurance',
            'mode' => 'dark',
            'bg' => '#0A131A',
            'surface' => '#11202C',
            'surface_alt' => '#182D3D',
            'border' => '#244156',
            'text' => '#F1F7FB',
            'muted' => '#C1D4E3',
            'accent' => '#38BDF8',
            'accent_fg' => '#08131A',
        ],
    ];

    public const DEFAULT_SECTIONS = [
        ['key' => 'pb', 'label' => 'Statistik PB Lari', 'enabled' => true],
        ['key' => 'links', 'label' => 'Tautan Kustom', 'enabled' => true],
        ['key' => 'services', 'label' => 'Layanan & Jasa Berpaket', 'enabled' => true],
        ['key' => 'digital_products', 'label' => 'Produk Digital & Template', 'enabled' => true],
        ['key' => 'marketplace', 'label' => 'Produk Marketplace', 'enabled' => true],
        ['key' => 'coach_programs', 'label' => 'Program Latihan Coach', 'enabled' => true],
        ['key' => 'pacer', 'label' => 'Jasa Pacer', 'enabled' => true],
        ['key' => 'socials', 'label' => 'Media Sosial', 'enabled' => true],
    ];

    public const DEFAULT_RESERVED_USERNAMES = [
        'admin', 'administrator', 'api', 'app', 'auth', 'blog', 'booking', 'bookings',
        'coach', 'coaches', 'community', 'contact', 'dashboard', 'eo', 'event', 'events',
        'explore', 'help', 'home', 'inbox', 'jadwal-lari', 'journal', 'login', 'logout',
        'marketplace', 'notification', 'notifications', 'official', 'pacer', 'pacers',
        'privacy', 'profile', 'register', 'report', 'reports', 'runconnect', 'runlink',
        'runner', 'runners', 'ruanglari', 'search', 'settings', 'shop', 'store', 'support',
        'terms', 'tools', 'wallet',
    ];

    public const BUTTON_STYLES = [
        'solid' => 'Solid',
        'outline' => 'Outline',
        'soft' => 'Halus (Rounded)',
    ];

    public const HEADING_FONTS = [
        'inter_tight' => 'Inter Tight',
        'sora' => 'Sora',
        'space_grotesk' => 'Space Grotesk',
    ];

    public const BG_TYPES = [
        'theme' => 'Ikut Tema',
        'solid' => 'Warna Solid',
        'gradient' => 'Gradien',
        'image' => 'Foto / Pola',
    ];

    public const BG_IMAGE_MODES = [
        'cover' => 'Penuh (Cover)',
        'contain' => 'Pas / Utuh (Fit)',
        'repeat' => 'Berulang (Tile / Pola)',
    ];

    public const BG_GRADIENT_ANGLES = [
        '180deg' => 'Atas ke Bawah',
        '135deg' => 'Diagonal',
        '90deg' => 'Kiri ke Kanan',
        'radial' => 'Radial (Tengah ke Tepi)',
    ];

    public const SUBDOMAIN_MAP_CACHE_KEY = 'runlink:subdomains:map:v3';

    // Permanently reserved infrastructure, DNS (from Cloudflare), brand, and anti-phishing subdomains
    public const DEFAULT_RESERVED_SUBDOMAINS = [
        'app', 'chris', 'mail', 'mailserver', 'ftp', 'rsend', 'send', 'www',
        'cpanel', 'webmail', 'whm', 'autodiscover', 'autoconfig', 'ns1', 'ns2',
        'mx', 'smtp', 'imap', 'pop', 'pop3', 'dns', 'cdn', 'assets', 'static',
        'media', 'img', 'images', 'files', 'staging', 'dev', 'test', 'beta',
        'alpha', 'status', 'docs', 'help', 'support', 'official', 'security',
        'admin', 'administrator', 'api', 'auth', 'login', 'logout', 'register',
        'account', 'billing', 'checkout', 'pay', 'payment', 'midtrans', 'wallet',
        'bank', 'bca', 'bri', 'bni', 'mandiri', 'cimb', 'bsi', 'qris', 'gopay',
        'ovo', 'dana', 'shopeepay', 'eo', 'event', 'events', 'coach', 'coaches',
        'pacer', 'pacers', 'marketplace', 'shop', 'store', 'blog', 'journal',
        'runlink', 'runconnect', 'runner', 'runners', 'ruanglari', 'jadwal-lari',
    ];

    protected $fillable = [
        'user_id',
        'is_enabled',
        'admin_disabled',
        'admin_disabled_reason',
        'admin_disabled_at',
        'admin_disabled_by',
        'is_featured',
        'username_changed_at',
        'custom_subdomain',
        'subdomain_status',
        'subdomain_note',
        'subdomain_requested_at',
        'subdomain_reviewed_by',
        'subdomain_reviewed_at',
        'headline',
        'bio',
        'cover_image',
        'theme_preset',
        'accent_color',
        'button_style',
        'heading_font',
        'header_layout',
        'bg_type',
        'bg_color',
        'bg_color_end',
        'bg_gradient_angle',
        'bg_image',
        'bg_image_mode',
        'bg_overlay_opacity',
        'sections_config',
        'social_links',
        'seo_title',
        'seo_description',
        'view_count',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'admin_disabled' => 'boolean',
            'admin_disabled_at' => 'datetime',
            'is_featured' => 'boolean',
            'username_changed_at' => 'datetime',
            'subdomain_requested_at' => 'datetime',
            'subdomain_reviewed_at' => 'datetime',
            'sections_config' => 'array',
            'social_links' => 'array',
            'bg_overlay_opacity' => 'integer',
            'view_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function disabledByAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_disabled_by');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(RunLinkReport::class, 'runlink_page_id');
    }

    public static function getOrCreateForUser(User $user): self
    {
        return self::firstOrCreate(
            ['user_id' => $user->id],
            [
                'is_enabled' => true,
                'admin_disabled' => false,
                'theme_preset' => 'editorial_paper',
                'button_style' => 'solid',
                'heading_font' => 'inter_tight',
                'header_layout' => 'center',
                'bio' => $user->bio ? Str::limit(strip_tags((string) $user->bio), 240, '') : null,
                'sections_config' => self::DEFAULT_SECTIONS,
                'social_links' => array_filter([
                    'instagram' => $user->instagram_url,
                    'strava' => $user->strava_url,
                    'tiktok' => $user->tiktok_url,
                    'facebook' => $user->facebook_url,
                ]),
            ]
        );
    }

    public function isPubliclyVisible(): bool
    {
        return (bool) $this->is_enabled
            && ! (bool) $this->admin_disabled
            && (bool) (AppSettings::get('runlink_global_enabled', true));
    }

    public function resolvedTheme(): array
    {
        $preset = self::THEME_PRESETS[$this->theme_preset] ?? self::THEME_PRESETS['editorial_paper'];
        if (! empty($this->accent_color) && preg_match('/^#[0-9a-fA-F]{6}$/', $this->accent_color)) {
            $preset['accent'] = strtoupper($this->accent_color);
            $preset['accent_fg'] = self::pickContrastingText($preset['accent']);
        }

        return $preset;
    }

    /**
     * @return array{mode:string,css:string,overlay_alpha:float,is_custom:bool}
     */
    public function resolvedBackground(): array
    {
        $theme = $this->resolvedTheme();
        $baseBg = $theme['bg'];
        $type = in_array($this->bg_type, array_keys(self::BG_TYPES), true) ? $this->bg_type : 'theme';
        $c1 = (! empty($this->bg_color) && preg_match('/^#[0-9a-fA-F]{6}$/', $this->bg_color))
            ? strtoupper($this->bg_color)
            : $baseBg;
        $c2 = (! empty($this->bg_color_end) && preg_match('/^#[0-9a-fA-F]{6}$/', $this->bg_color_end))
            ? strtoupper($this->bg_color_end)
            : '#101713';

        if ($type === 'solid') {
            return [
                'mode' => 'solid',
                'css' => "background-color: {$c1};",
                'overlay_alpha' => 0.0,
                'is_custom' => true,
            ];
        }

        if ($type === 'gradient') {
            $angle = array_key_exists($this->bg_gradient_angle ?? '', self::BG_GRADIENT_ANGLES)
                ? $this->bg_gradient_angle
                : '135deg';
            $grad = $angle === 'radial'
                ? "radial-gradient(circle at center, {$c1} 0%, {$c2} 100%)"
                : "linear-gradient({$angle}, {$c1} 0%, {$c2} 100%)";

            return [
                'mode' => 'gradient',
                'css' => "background-color: {$c1}; background-image: {$grad};",
                'overlay_alpha' => 0.0,
                'is_custom' => true,
            ];
        }

        if ($type === 'image' && ! empty($this->bg_image)) {
            $url = e(asset('storage/'.$this->bg_image));
            $mode = array_key_exists($this->bg_image_mode ?? '', self::BG_IMAGE_MODES)
                ? $this->bg_image_mode
                : 'cover';
            $sizeRepeat = match ($mode) {
                'contain' => 'background-size: contain; background-repeat: no-repeat; background-position: center;',
                'repeat' => 'background-size: auto; background-repeat: repeat; background-position: top left;',
                default => 'background-size: cover; background-repeat: no-repeat; background-position: center;',
            };
            $opacity = max(0, min(80, (int) ($this->bg_overlay_opacity ?? 35)));

            return [
                'mode' => 'image',
                'css' => "background-color: {$c1}; background-image: url('{$url}'); {$sizeRepeat}",
                'overlay_alpha' => round($opacity / 100, 2),
                'is_custom' => true,
            ];
        }

        return [
            'mode' => 'theme',
            'css' => "background-color: {$baseBg};",
            'overlay_alpha' => 0.0,
            'is_custom' => false,
        ];
    }

    public static function pickContrastingText(string $hex): string
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6) {
            return '#FFFFFF';
        }
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        $luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;

        return $luminance > 0.58 ? '#101713' : '#FFFFFF';
    }

    /**
     * @return list<array{key:string,label:string,enabled:bool}>
     */
    public function orderedSections(): array
    {
        $defaultsByKey = collect(self::DEFAULT_SECTIONS)->keyBy('key');
        $saved = is_array($this->sections_config) ? $this->sections_config : [];
        $seen = [];
        $result = [];

        foreach ($saved as $row) {
            $key = (string) ($row['key'] ?? '');
            if (! $defaultsByKey->has($key) || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $result[] = [
                'key' => $key,
                'label' => $defaultsByKey[$key]['label'],
                'enabled' => (bool) ($row['enabled'] ?? true),
            ];
        }

        foreach (self::DEFAULT_SECTIONS as $def) {
            if (! isset($seen[$def['key']])) {
                $result[] = $def;
            }
        }

        return $result;
    }

    /**
     * @return list<string>
     */
    public static function reservedUsernames(): array
    {
        $custom = (string) AppSettings::get('runlink_reserved_usernames', '');
        $extra = array_filter(array_map(
            fn ($v) => strtolower(trim($v)),
            preg_split('/[\r\n,]+/', $custom) ?: []
        ));

        return array_values(array_unique(array_merge(self::DEFAULT_RESERVED_USERNAMES, $extra)));
    }

    /**
     * @return list<string>
     */
    public static function reservedSubdomains(): array
    {
        return array_values(array_unique(array_merge(
            self::DEFAULT_RESERVED_SUBDOMAINS,
            self::reservedUsernames()
        )));
    }

    /**
     * Check whether a custom subdomain is already used or pending across RunLink pages, Communities, and Events.
     */
    public static function isSubdomainTaken(string $subdomain, ?int $ignorePageId = null, ?int $ignoreCommunityId = null, ?int $ignoreEventId = null): bool
    {
        $clean = strtolower(trim($subdomain));
        if ($clean === '') {
            return true;
        }

        $pageExists = self::query()
            ->whereRaw('LOWER(custom_subdomain) = ?', [$clean])
            ->when($ignorePageId !== null, fn ($q) => $q->where('id', '!=', $ignorePageId))
            ->exists();

        if ($pageExists) {
            return true;
        }

        $communityExists = Community::query()
            ->whereRaw('LOWER(custom_subdomain) = ?', [$clean])
            ->when($ignoreCommunityId !== null, fn ($q) => $q->where('id', '!=', $ignoreCommunityId))
            ->exists();

        if ($communityExists) {
            return true;
        }

        try {
            return Event::query()
                ->whereRaw('LOWER(custom_subdomain) = ?', [$clean])
                ->when($ignoreEventId !== null, fn ($q) => $q->where('id', '!=', $ignoreEventId))
                ->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Cached map of approved custom subdomains for RunLink pages, Communities, and Events.
     * Format: [ 'slug' => ['type' => 'runlink'|'community'|'event', 'identifier' => 'username-or-slug'] ].
     * Works safely across file, database, and redis cache stores.
     *
     * @return array<string, array{type:string,identifier:string}>
     */
    public static function approvedSubdomainMap(): array
    {
        try {
            return Cache::remember(self::SUBDOMAIN_MAP_CACHE_KEY, 600, function () {
                $map = [];

                $runlinkRows = self::query()
                    ->join('users', 'users.id', '=', 'runlink_pages.user_id')
                    ->where('runlink_pages.subdomain_status', 'approved')
                    ->where('runlink_pages.admin_disabled', false)
                    ->where('runlink_pages.is_enabled', true)
                    ->whereNotNull('runlink_pages.custom_subdomain')
                    ->whereNotNull('users.username')
                    ->get(['runlink_pages.custom_subdomain', 'users.username']);

                foreach ($runlinkRows as $row) {
                    $sub = strtolower((string) $row->custom_subdomain);
                    $map[$sub] = [
                        'type' => 'runlink',
                        'identifier' => (string) $row->username,
                    ];
                }

                try {
                    $communityRows = Community::query()
                        ->where('subdomain_status', 'approved')
                        ->whereNotNull('custom_subdomain')
                        ->whereNotNull('slug')
                        ->where(fn ($q) => $q->whereNull('status')->orWhere('status', 'active'))
                        ->get(['custom_subdomain', 'slug']);

                    foreach ($communityRows as $row) {
                        $sub = strtolower((string) $row->custom_subdomain);
                        if (! isset($map[$sub])) {
                            $map[$sub] = [
                                'type' => 'community',
                                'identifier' => (string) $row->slug,
                            ];
                        }
                    }
                } catch (\Throwable $e) {
                    // Graceful fallback if community subdomain columns aren't migrated yet
                }

                try {
                    $eventRows = Event::query()
                        ->where('subdomain_status', 'approved')
                        ->where('is_active', true)
                        ->whereNotNull('custom_subdomain')
                        ->whereNotNull('slug')
                        ->get(['custom_subdomain', 'slug']);

                    foreach ($eventRows as $row) {
                        $sub = strtolower((string) $row->custom_subdomain);
                        if (! isset($map[$sub])) {
                            $map[$sub] = [
                                'type' => 'event',
                                'identifier' => (string) $row->slug,
                            ];
                        }
                    }
                } catch (\Throwable $e) {
                    // Graceful fallback if event subdomain columns aren't migrated yet
                }

                return $map;
            });
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function forgetSubdomainMapCache(): void
    {
        Cache::forget(self::SUBDOMAIN_MAP_CACHE_KEY);
        Cache::forget('runlink:subdomains:map:v2');
        Cache::forget('runlink:subdomains:map');
    }

    public function hasApprovedSubdomain(): bool
    {
        return $this->subdomain_status === 'approved' && ! empty($this->custom_subdomain);
    }

    public function canonicalPublicUrl(string $username): string
    {
        $host = request()?->getHost() ?? 'ruanglari.com';
        $isProdDomain = str_ends_with($host, 'ruanglari.com') || str_ends_with($host, 'ruanglari.id');
        if ($this->hasApprovedSubdomain() && $isProdDomain) {
            $base = str_ends_with($host, '.id') ? 'ruanglari.id' : 'ruanglari.com';

            return 'https://'.$this->custom_subdomain.'.'.$base;
        }

        return route('runlink.show', $username);
    }

    public function subdomainStatusLabel(): string
    {
        return match ($this->subdomain_status) {
            'pending' => 'Menunggu Approval Admin',
            'approved' => 'Aktif',
            'rejected' => 'Ditolak',
            'revoked' => 'Dicabut Admin',
            default => 'Belum Diajukan',
        };
    }

    public function subdomainBadgeClass(): string
    {
        return match ($this->subdomain_status) {
            'approved' => 'bg-lime-950 text-lime-300 border-lime-800',
            'pending' => 'bg-amber-950 text-amber-300 border-amber-800',
            'rejected', 'revoked' => 'bg-rose-950 text-rose-300 border-rose-800',
            default => 'bg-slate-800 text-slate-300 border-slate-700',
        };
    }
}
