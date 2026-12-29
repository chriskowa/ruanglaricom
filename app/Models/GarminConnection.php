<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GarminConnection extends Model
{
    protected $hidden = ['access_token', 'refresh_token', 'garmin_id'];

    protected $casts = [
        'access_token' => 'encrypted',
        'refresh_token' => 'encrypted',
        'expires_at' => 'datetime',
    ];
}
