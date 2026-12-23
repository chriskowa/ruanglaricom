<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RunLinkServicePackage extends Model
{
    protected $table = 'runlink_service_packages';

    protected $fillable = [
        'service_id',
        'name',
        'description',
        'price',
        'duration_label',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(RunLinkService::class, 'service_id');
    }
}
