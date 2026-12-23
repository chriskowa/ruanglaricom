<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RunLinkReport extends Model
{
    protected $table = 'runlink_reports';

    public const REASONS = [
        'not_running' => 'Tidak berkaitan dengan lari / running',
        'scam' => 'Penipuan / Scam',
        'phishing' => 'Link mencurigakan / Phishing',
        'copyright' => 'Pelanggaran hak cipta',
        'broken_file' => 'File rusak / tidak sesuai deskripsi',
        'inappropriate' => 'Konten tidak pantas / ilegal',
        'other' => 'Lainnya',
    ];

    protected $fillable = [
        'runlink_page_id',
        'product_id',
        'reporter_id',
        'reason',
        'details',
        'status',
        'handled_by',
        'handled_at',
        'resolution_note',
    ];

    protected function casts(): array
    {
        return [
            'handled_at' => 'datetime',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(RunLinkPage::class, 'runlink_page_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(RunLinkDigitalProduct::class, 'product_id')->withTrashed();
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function reasonLabel(): string
    {
        return self::REASONS[$this->reason] ?? $this->reason;
    }
}
