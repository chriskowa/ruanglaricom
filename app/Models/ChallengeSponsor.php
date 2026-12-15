<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ChallengeSponsor extends Model
{
    public const TIER_UTAMA = 'utama';

    public const TIER_PENDUKUNG = 'pendukung';

    public const TIER_MITRA = 'mitra';

    protected $fillable = [
        'challenge_id',
        'name',
        'logo_url',
        'tier',
        'website_url',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function challenge(): BelongsTo
    {
        return $this->belongsTo(Challenge::class);
    }

    public function getTierLabelAttribute(): string
    {
        return match ($this->tier) {
            self::TIER_UTAMA => 'Sponsor Utama',
            self::TIER_PENDUKUNG => 'Sponsor Pendukung',
            default => 'Mitra',
        };
    }

    public function getResolvedLogoUrlAttribute(): ?string
    {
        if (! $this->logo_url) {
            return null;
        }
        if (Str::startsWith($this->logo_url, ['http://', 'https://', '/'])) {
            return $this->logo_url;
        }

        return asset('storage/'.$this->logo_url);
    }
}
