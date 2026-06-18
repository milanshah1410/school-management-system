<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PickupPoint extends Model
{
    protected $fillable = [
        'route_id', 'name', 'landmark', 'pickup_time', 'drop_time',
        'latitude', 'longitude', 'sort_order', 'status',
    ];

    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class);
    }
}
