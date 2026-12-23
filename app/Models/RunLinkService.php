<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RunLinkService extends Model
{
    use SoftDeletes;

    protected $table = 'runlink_services';

    public const CATEGORIES = [
        'shoe_care' => 'Cuci & Perawatan Sepatu Lari',
        'repair' => 'Reparasi / Reglue Sepatu',
        'massage_physio' => 'Sport Massage & Fisioterapi',
        'photography' => 'Fotografi / Video Race',
        'laundry_gear' => 'Laundry Jersey & Gear Lari',
        'nutrition' => 'Nutrisi & Katering Pelari',
        'gait_fitting' => 'Gait Analysis / Fitting',
        'event_support' => 'Support Event & Komunitas',
        'other' => 'Lainnya (Terkait Lari)',
    ];

    public const SERVICE_MODES = [
        'drop_off' => 'Drop-off di Lokasi',
        'pickup_delivery' => 'Pick-up & Delivery',
        'home_service' => 'Home Service',
        'online' => 'Online / Remote',
    ];

    public const BOOKING_MODES = [
        'direct' => 'Pesan Langsung (Escrow)',
        'request' => 'Ajukan Dulu (Konfirmasi Jadwal & Harga)',
    ];

    protected $fillable = [
        'user_id',
        'slug',
        'title',
        'summary',
        'description',
        'category',
        'service_mode',
        'service_area',
        'thumbnail_path',
        'booking_mode',
        'is_active',
        'moderation_status',
        'moderation_note',
        'moderation_meta',
        'moderated_by',
        'moderated_at',
        'orders_count',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'moderation_meta' => 'array',
            'moderated_at' => 'datetime',
            'orders_count' => 'integer',
            'is_featured' => 'boolean',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    public function packages(): HasMany
    {
        return $this->hasMany(RunLinkServicePackage::class, 'service_id')->orderBy('sort_order')->orderBy('price');
    }

    public function activePackages(): HasMany
    {
        return $this->hasMany(RunLinkServicePackage::class, 'service_id')->where('is_active', true)->orderBy('sort_order')->orderBy('price');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(RunLinkServiceOrder::class, 'service_id');
    }

    public function isPubliclyVisible(): bool
    {
        return (bool) $this->is_active && $this->moderation_status === 'approved';
    }

    public function startingPrice(): ?int
    {
        $pkgs = $this->relationLoaded('activePackages') ? $this->activePackages : $this->activePackages()->get();
        $min = $pkgs->min('price');

        return $min !== null ? (int) round((float) $min) : null;
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? 'Jasa Lari';
    }

    public function serviceModeLabel(): string
    {
        return self::SERVICE_MODES[$this->service_mode] ?? 'Drop-off';
    }

    public function bookingModeLabel(): string
    {
        return self::BOOKING_MODES[$this->booking_mode] ?? 'Pesan Langsung';
    }

    public function moderationBadgeClass(): string
    {
        return match ($this->moderation_status) {
            'approved' => 'bg-lime-950 text-lime-300 border-lime-800',
            'pending' => 'bg-amber-950 text-amber-300 border-amber-800',
            'suspended', 'rejected' => 'bg-rose-950 text-rose-300 border-rose-800',
            default => 'bg-slate-900 text-slate-300 border-slate-700',
        };
    }

    public function moderationLabel(): string
    {
        return match ($this->moderation_status) {
            'approved' => 'Tayang',
            'pending' => 'Menunggu Review',
            'suspended' => 'Ditangguhkan',
            'rejected' => 'Ditolak',
            default => strtoupper((string) $this->moderation_status),
        };
    }
}
