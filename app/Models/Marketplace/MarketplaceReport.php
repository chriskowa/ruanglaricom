<?php

namespace App\Models\Marketplace;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class MarketplaceReport extends Model
{
    protected $table = 'marketplace_reports';

    public const REASONS = [
        'scam' => 'Indikasi penipuan / minta transfer mencurigakan',
        'stolen_photo' => 'Foto curian / tidak asli',
        'fake_item' => 'Barang palsu / tidak sesuai deskripsi',
        'unresponsive' => 'Nomor tidak aktif / tidak merespons',
        'other' => 'Lainnya',
    ];

    public const STATUSES = [
        'pending' => 'Menunggu Tinjauan',
        'reviewed' => 'Sedang Dicek',
        'confirmed_fraud' => 'Penipuan Terkonfirmasi',
        'dismissed' => 'Tidak Terbukti',
    ];

    protected $fillable = [
        'product_id',
        'seller_id',
        'reporter_user_id',
        'reporter_contact',
        'reported_phone',
        'reason',
        'details',
        'status',
        'admin_note',
        'reviewed_by',
        'reviewed_at',
        'ip_address',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(MarketplaceProduct::class, 'product_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public static function normalizeWaPhone(?string $phone): ?string
    {
        if (! is_string($phone) || trim($phone) === '') {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $phone);
        if (! $digits || strlen($digits) < 8) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }

        return $digits;
    }

    public static function hasConfirmedFraud(?int $sellerId, ?string $normalizedPhone = null): bool
    {
        if (! Schema::hasTable('marketplace_reports')) {
            return false;
        }

        return self::query()
            ->where('status', 'confirmed_fraud')
            ->where(function ($q) use ($sellerId, $normalizedPhone) {
                if ($sellerId) {
                    $q->orWhere('seller_id', $sellerId);
                }
                if ($normalizedPhone) {
                    $q->orWhere('reported_phone', $normalizedPhone);
                }
            })
            ->exists();
    }

    public function getReasonLabelAttribute(): string
    {
        return self::REASONS[$this->reason] ?? $this->reason;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
