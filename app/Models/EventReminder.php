<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventReminder extends Model
{
    protected $fillable = [
        'user_id',
        'event_id',
        'notify_email',
        'notify_push',
        'reminded_open_at',
        'reminded_h7_at',
        'reminded_h1_at',
    ];

    protected function casts(): array
    {
        return [
            'notify_email' => 'boolean',
            'notify_push' => 'boolean',
            'reminded_open_at' => 'datetime',
            'reminded_h7_at' => 'datetime',
            'reminded_h1_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
