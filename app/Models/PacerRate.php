<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PacerRate extends Model
{
    public const MIN_PRICE = 100000;

    public const MAX_PRICE = 10000000;

    public const PRICING_TYPES = [
        'distance' => 'Per Jarak',
        'hourly' => 'Per Jam (Latihan)',
        'race_package' => 'Paket Lomba',
    ];

    public const DISTANCE_CODES = [
        '5k' => '5K',
        '10k' => '10K',
        'hm' => 'Half Marathon (21K)',
        'fm' => 'Full Marathon (42K)',
        'custom' => 'Jarak Kustom',
    ];

    protected $fillable = [
        'pacer_id',
        'label',
        'pricing_type',
        'distance_code',
        'distance_km',
        'duration_minutes',
        'price',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'distance_km' => 'decimal:2',
            'duration_minutes' => 'integer',
            'price' => 'decimal:2',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function pacer(): BelongsTo
    {
        return $this->belongsTo(Pacer::class);
    }

    public function addons(): HasMany
    {
        return $this->hasMany(PacerAddon::class)->orderBy('id');
    }

    public function activeAddons(): HasMany
    {
        return $this->hasMany(PacerAddon::class)->where('is_active', true)->orderBy('id');
    }

    public function pricingTypeLabel(): string
    {
        return self::PRICING_TYPES[$this->pricing_type] ?? 'Paket';
    }

    public function unitSummary(): string
    {
        if ($this->pricing_type === 'hourly') {
            $mins = (int) ($this->duration_minutes ?: 60);

            return $mins % 60 === 0 ? ($mins / 60).' jam' : $mins.' menit';
        }

        if ($this->pricing_type === 'distance') {
            if ($this->distance_code === 'custom' && $this->distance_km) {
                return rtrim(rtrim((string) $this->distance_km, '0'), '.').' KM';
            }

            return strtoupper((string) ($this->distance_code ?: 'Jarak'));
        }

        return 'Paket Lomba';
    }
}
