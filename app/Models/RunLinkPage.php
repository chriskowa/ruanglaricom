<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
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

    protected $fillable = [
        'user_id',
        'is_enabled',
        'admin_disabled',
        'admin_disabled_reason',
        'admin_disabled_at',
        'admin_disabled_by',
        'is_featured',
        'username_changed_at',
        'headline',
        'bio',
        'cover_image',
        'theme_preset',
        'accent_color',
        'button_style',
        'heading_font',
        'header_layout',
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
            'sections_config' => 'array',
            'social_links' => 'array',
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
}
