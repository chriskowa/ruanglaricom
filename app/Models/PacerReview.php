<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PacerReview extends Model
{
    protected $fillable = [
        'pacer_booking_id',
        'pacer_id',
        'runner_id',
        'rating',
        'pace_accuracy',
        'drink_support_rating',
        'comment',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'pace_accuracy' => 'integer',
            'drink_support_rating' => 'integer',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(PacerBooking::class, 'pacer_booking_id');
    }

    public function pacer(): BelongsTo
    {
        return $this->belongsTo(Pacer::class);
    }

    public function runner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'runner_id');
    }
}
