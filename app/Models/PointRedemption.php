<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointRedemption extends Model
{
    public const RATE_IDR = 10;

    public const MIN_REDEEM_POINTS = 100;

    public const DEFAULTS = [
        'submit_event' => 100,
        'submit_event_daily_limit' => 3,
        'submit_gpx' => 10,
        'submit_gpx_daily_limit' => 3,
        'create_thread' => 50,
        'join_thread' => 10,
        'upload_recap' => 20,
        'rate_idr' => self::RATE_IDR,
        'min_redeem' => self::MIN_REDEEM_POINTS,
    ];

    /**
     * Load live point contribution and redemption settings from AppSettings with safe defaults.
     *
     * @return array<string, int>
     */
    public static function config(): array
    {
        $out = self::DEFAULTS;
        foreach (self::DEFAULTS as $key => $default) {
            try {
                $val = AppSettings::get('points_'.$key, $default);
                $out[$key] = is_numeric($val) ? max(0, (int) $val) : $default;
            } catch (\Throwable $e) {
                $out[$key] = $default;
            }
        }
        $out['rate_idr'] = max(1, $out['rate_idr']);
        $out['min_redeem'] = max(1, $out['min_redeem']);

        return $out;
    }

    public static function reward(string $key): int
    {
        return self::config()[$key] ?? (self::DEFAULTS[$key] ?? 0);
    }

    /**
     * Check whether user has remaining daily quota for a rewarded activity (0 = unlimited).
     */
    public static function withinDailyLimit(int $limit, int $todayCount): bool
    {
        return $limit === 0 || $todayCount < $limit;
    }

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
