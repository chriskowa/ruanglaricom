<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PacerBookingAddon extends Model
{
    protected $fillable = [
        'pacer_booking_id',
        'pacer_addon_id',
        'name',
        'unit',
        'price',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(PacerBooking::class, 'pacer_booking_id');
    }

    public function addon(): BelongsTo
    {
        return $this->belongsTo(PacerAddon::class, 'pacer_addon_id');
    }
}
