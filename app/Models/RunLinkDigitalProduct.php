<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RunLinkDigitalProduct extends Model
{
    use SoftDeletes;

    protected $table = 'runlink_digital_products';

    public const CATEGORIES = [
        'training_plan' => 'Training Plan / Jadwal Lari',
        'spreadsheet' => 'Template Spreadsheet / Log',
        'ebook' => 'E-Book / Panduan PDF',
        'checklist' => 'Checklist Race Day',
        'guide' => 'Panduan Nutrisi / Recovery',
        'bundle' => 'Paket / Bundle',
        'other' => 'Lainnya (Terkait Lari)',
    ];

    public const ALLOWED_EXTENSIONS = ['pdf', 'xlsx', 'xls', 'csv', 'zip', 'epub', 'docx', 'pptx'];

    protected $fillable = [
        'user_id',
        'slug',
        'title',
        'summary',
        'description',
        'category',
        'thumbnail_path',
        'preview_url',
        'file_path',
        'file_original_name',
        'file_mime',
        'file_size_bytes',
        'price',
        'is_active',
        'moderation_status',
        'moderation_note',
        'moderation_meta',
        'moderated_by',
        'moderated_at',
        'sales_count',
        'download_count',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'file_size_bytes' => 'integer',
            'is_active' => 'boolean',
            'moderation_meta' => 'array',
            'moderated_at' => 'datetime',
            'sales_count' => 'integer',
            'download_count' => 'integer',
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

    public function orders(): HasMany
    {
        return $this->hasMany(RunLinkDigitalOrder::class, 'product_id');
    }

    public function isFree(): bool
    {
        return (float) $this->price <= 0.0;
    }

    public function isPubliclyVisible(): bool
    {
        return (bool) $this->is_active && $this->moderation_status === 'approved';
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? 'Produk Digital';
    }

    public function formattedFileSize(): string
    {
        $bytes = (int) $this->file_size_bytes;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', '.').' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0, ',', '.').' KB';
        }

        return $bytes.' B';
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
