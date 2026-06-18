<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Vehicle extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'route_id', 'vehicle_number', 'model', 'capacity', 'registration_number',
        'registration_expiry', 'insurance_expiry', 'fitness_expiry', 'gps_device_id', 'status',
    ];

    protected function casts(): array
    {
        return [
            'registration_expiry' => 'date',
            'insurance_expiry' => 'date',
            'fitness_expiry' => 'date',
        ];
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class);
    }

    public function driver(): HasOne
    {
        return $this->hasOne(Driver::class);
    }
}
