<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PacerAddon extends Model
{
    public const MAX_PER_RATE = 5;

    public const UNITS = [
        'per_race' => 'Per Lomba',
        'per_hour' => 'Per Jam',
    ];

    // Label templates only — prices are set by the pacer or proposed by the runner.
    public const SYSTEM_PRESETS = [
        ['name' => 'Dokumentasi Foto', 'unit' => 'per_race', 'suggested_price' => 0],
        ['name' => 'Dokumentasi Foto (Per Jam)', 'unit' => 'per_hour', 'suggested_price' => 0],
        ['name' => 'Dokumentasi Video', 'unit' => 'per_race', 'suggested_price' => 0],
    ];

    protected $fillable = [
        'pacer_id',
        'pacer_rate_id',
        'name',
        'unit',
        'price',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function pacer(): BelongsTo
    {
        return $this->belongsTo(Pacer::class);
    }

    public function rate(): BelongsTo
    {
        return $this->belongsTo(PacerRate::class, 'pacer_rate_id');
    }

    public function unitLabel(): string
    {
        return self::UNITS[$this->unit] ?? 'Per Lomba';
    }
}
