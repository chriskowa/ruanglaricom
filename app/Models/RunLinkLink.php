<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RunLinkLink extends Model
{
    protected $table = 'runlink_links';

    public const TYPES = [
        'link' => 'Tautan',
        'cta' => 'Tombol Utama (CTA)',
        'whatsapp' => 'WhatsApp',
        'community' => 'Komunitas / Grup',
        'affiliate' => 'Rekomendasi / Affiliate',
    ];

    protected $fillable = [
        'user_id',
        'type',
        'title',
        'subtitle',
        'url',
        'thumbnail_path',
        'is_highlighted',
        'sort_order',
        'is_active',
        'starts_at',
        'ends_at',
        'click_count',
    ];

    protected function casts(): array
    {
        return [
            'is_highlighted' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'click_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isLiveNow(): bool
    {
        if (! $this->is_active) {
            return false;
        }
        $now = now();
        if ($this->starts_at && $now->lt($this->starts_at)) {
            return false;
        }
        if ($this->ends_at && $now->gt($this->ends_at)) {
            return false;
        }

        return true;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? 'Tautan';
    }
}
