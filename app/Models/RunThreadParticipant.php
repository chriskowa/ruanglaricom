<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RunThreadParticipant extends Model
{
    use HasFactory;

    protected $fillable = [
        'run_thread_id',
        'user_id',
        'status',
        'joined_at',
        'paid_amount',
        'platform_fee',
        'net_amount',
        'payment_status',
        'wallet_transaction_id',
        'checked_in_at',
        'checked_in_by',
    ];

    protected $casts = [
        'joined_at' => 'datetime',
        'checked_in_at' => 'datetime',
        'paid_amount' => 'integer',
        'platform_fee' => 'integer',
        'net_amount' => 'integer',
    ];

    public function runThread()
    {
        return $this->belongsTo(RunThread::class, 'run_thread_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
