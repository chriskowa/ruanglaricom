<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointRedemption extends Model
{
    public const RATE_IDR = 10;

    public const MIN_REDEEM_POINTS = 100;

    protected $fillable = [
        'user_id',
        'points_used',
        'rate_idr',
        'amount_idr',
        'wallet_transaction_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'points_used' => 'integer',
            'rate_idr' => 'integer',
            'amount_idr' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function walletTransaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class);
    }
}
