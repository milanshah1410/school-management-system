<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Hostel extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'type', 'warden_name', 'warden_phone', 'address',
        'total_rooms', 'total_capacity', 'monthly_fee', 'status',
    ];

    protected function casts(): array
    {
        return ['monthly_fee' => 'decimal:2'];
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(HostelRoom::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(HostelAllocation::class);
    }
}
