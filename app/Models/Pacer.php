<?php

namespace App\Models;

use App\Enums\PacerStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pacer extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'seo_slug',
        'nickname',
        'category',
        'pace',
        'pace_min',
        'pace_max',
        'pace_min_sec',
        'pace_max_sec',
        'image_url',
        'whatsapp',
        'verified',
        'status',
        'drink_support_agreed_at',
        'terms_agreed_at',
        'reviewed_at',
        'reviewed_by',
        'rejection_note',
        'violation_count',
        'response_time_avg_minutes',
        'booking_count',
        'completed_count',
        'avg_rating',
        'total_races',
        'bio',
        'stats',
        'tags',
        'race_portfolio',
    ];

    protected $appends = ['pace_range'];

    protected function casts(): array
    {
        return [
            'verified' => 'boolean',
            'pace_min_sec' => 'integer',
            'pace_max_sec' => 'integer',
            'drink_support_agreed_at' => 'datetime',
            'terms_agreed_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'violation_count' => 'integer',
            'response_time_avg_minutes' => 'integer',
            'booking_count' => 'integer',
            'completed_count' => 'integer',
            'avg_rating' => 'decimal:2',
            'stats' => 'array',
            'tags' => 'array',
            'race_portfolio' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(PacerBooking::class);
    }

    public function rates(): HasMany
    {
        return $this->hasMany(PacerRate::class)->orderBy('sort_order')->orderBy('price');
    }

    public function activeRates(): HasMany
    {
        return $this->hasMany(PacerRate::class)->where('is_active', true)->orderBy('sort_order')->orderBy('price');
    }

    public function addons(): HasMany
    {
        return $this->hasMany(PacerAddon::class)->orderBy('id');
    }

    public function globalAddons(): HasMany
    {
        return $this->hasMany(PacerAddon::class)->whereNull('pacer_rate_id')->orderBy('id');
    }

    public function activeGlobalAddons(): HasMany
    {
        return $this->hasMany(PacerAddon::class)->whereNull('pacer_rate_id')->where('is_active', true)->orderBy('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(PacerReview::class)->latest();
    }

    public function statusEnum(): PacerStatus
    {
        return PacerStatus::tryFrom((string) $this->status) ?? PacerStatus::PENDING_REVIEW;
    }

    public function isActive(): bool
    {
        return $this->status === PacerStatus::ACTIVE->value;
    }

    public function supportsDrink(): bool
    {
        return $this->drink_support_agreed_at !== null;
    }

    public function getPaceRangeAttribute(): string
    {
        if (! empty($this->pace_min) && ! empty($this->pace_max)) {
            return $this->pace_min === $this->pace_max
                ? (string) $this->pace_min
                : "{$this->pace_min} - {$this->pace_max}";
        }

        return (string) ($this->pace ?: '-');
    }

    public static function parsePaceToSeconds(?string $raw): ?int
    {
        $clean = trim((string) $raw);
        if ($clean === '') {
            return null;
        }

        $clean = str_ireplace('/km', '', $clean);
        $clean = str_replace('.', ':', trim($clean));

        if (! preg_match('/^(\d{1,2})\s*:\s*(\d{1,2})$/', $clean, $m)) {
            return null;
        }

        $min = (int) $m[1];
        $sec = (int) $m[2];

        if ($sec >= 60 || $min < 2 || $min > 15) {
            return null;
        }

        $total = ($min * 60) + $sec;

        return ($total >= 120 && $total <= 900) ? $total : null;
    }

    public static function formatSecondsToPace(int $seconds): string
    {
        $minutes = intdiv(max(0, $seconds), 60);
        $rem = max(0, $seconds) % 60;

        return $minutes.':'.str_pad((string) $rem, 2, '0', STR_PAD_LEFT);
    }

    /**
     * Parse either single pace ("5:00", "08.00") or range ("4:30 - 6:00/km").
     *
     * @return array{min: ?string, max: ?string, min_sec: ?int, max_sec: ?int}
     */
    public static function parsePaceRange(?string $raw): array
    {
        $text = trim((string) $raw);
        if ($text === '') {
            return ['min' => null, 'max' => null, 'min_sec' => null, 'max_sec' => null];
        }

        $parts = preg_split('/\s*(?:-|–|—|s\/d|sd|to)\s*/i', $text);
        $secs = [];
        foreach ($parts as $part) {
            $parsed = static::parsePaceToSeconds($part);
            if ($parsed !== null) {
                $secs[] = $parsed;
            }
        }

        if (empty($secs)) {
            return ['min' => null, 'max' => null, 'min_sec' => null, 'max_sec' => null];
        }

        $minSec = min($secs);
        $maxSec = max($secs);

        return [
            'min' => static::formatSecondsToPace($minSec),
            'max' => static::formatSecondsToPace($maxSec),
            'min_sec' => $minSec,
            'max_sec' => $maxSec,
        ];
    }

    public function startingPrice(): ?int
    {
        if ($this->relationLoaded('activeRates')) {
            $min = $this->activeRates->min('price');

            return $min !== null ? (int) round((float) $min) : null;
        }

        $min = $this->activeRates()->min('price');

        return $min !== null ? (int) round((float) $min) : null;
    }

    /**
     * Resolve official Admin RuangLari WhatsApp number (normalized 62... digits).
     * Used on public pacer profiles so consultations stay inside RuangLari.
     */
    public static function adminWhatsappNumber(): string
    {
        $candidates = [
            AppSettings::get('pacer_admin_whatsapp'),
            AppSettings::get('contact_whatsapp'),
        ];

        $gatewaysRaw = AppSettings::get('whatsapp_gateways');
        if (is_string($gatewaysRaw) && $gatewaysRaw !== '') {
            $decoded = json_decode($gatewaysRaw, true);
            if (is_array($decoded) && ! empty($decoded[0]['name'])) {
                $candidates[] = $decoded[0]['name'];
            }
        }

        foreach ($candidates as $raw) {
            $digits = preg_replace('/\D+/', '', (string) $raw);
            if ($digits === '' || strlen($digits) < 9) {
                continue;
            }
            if (str_starts_with($digits, '0')) {
                $digits = '62'.substr($digits, 1);
            } elseif (! str_starts_with($digits, '62')) {
                $digits = '62'.$digits;
            }

            return $digits;
        }

        return '6287866950667';
    }

    /**
     * Mask phone numbers, social links, @handles, and emails in public-facing text
     * to prevent off-platform transaction solicitation.
     */
    public static function sanitizePublicText(?string $text): string
    {
        $value = trim((string) $text);
        if ($value === '') {
            return '';
        }

        $mask = '[kontak disembunyikan]';

        // Mask external messaging / social URLs and bare domains
        $value = preg_replace(
            '/(?:https?:\/\/)?(?:www\.)?(?:wa\.me|api\.whatsapp\.com|chat\.whatsapp\.com|t\.me|telegram\.me|instagram\.com|instagr\.am|tiktok\.com|facebook\.com|fb\.com|linktr\.ee|bit\.ly)\/\S+/i',
            $mask,
            $value
        ) ?? $value;

        // Mask email addresses
        $value = preg_replace(
            '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i',
            $mask,
            $value
        ) ?? $value;

        // Mask @social handles (not preceded by alphanumeric)
        $value = preg_replace(
            '/(?<![A-Za-z0-9])@[A-Za-z0-9._]{3,32}/',
            $mask,
            $value
        ) ?? $value;

        // Mask Indonesian / international phone numbers (08xx, +62xx, 628xx with spaces/dashes/dots)
        $value = preg_replace(
            '/(?<!\d)(?:\+?62|0)[\s\-.]?8(?:[\s\-.]?\d){7,12}(?!\d)/',
            $mask,
            $value
        ) ?? $value;

        return $value;
    }
}
