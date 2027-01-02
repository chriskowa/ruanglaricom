<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RunningEventReport extends Model
{
    protected $table = 'running_event_reports';

    public const REASONS = [
        'date_changed' => 'Tanggal / jam berubah',
        'wrong_location' => 'Lokasi / kota tidak sesuai',
        'broken_link' => 'Link pendaftaran mati / salah',
        'cancelled' => 'Event dibatalkan / ditunda',
        'duplicate' => 'Event duplikat',
        'fraud' => 'Indikasi penipuan / info palsu',
        'other' => 'Lainnya',
    ];

    public const STATUSES = [
        'pending' => 'Menunggu Tinjauan',
        'resolved' => 'Sudah Ditindaklanjuti',
        'dismissed' => 'Tidak Valid / Ditutup',
    ];

    protected $fillable = [
        'event_id',
        'reporter_user_id',
        'reporter_contact',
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

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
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
