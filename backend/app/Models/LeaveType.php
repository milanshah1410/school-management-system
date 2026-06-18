<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeaveType extends Model
{
    protected $fillable = ['name', 'allowed_days_per_year', 'is_paid', 'description', 'applies_to', 'status'];

    protected function casts(): array
    {
        return ['is_paid' => 'boolean'];
    }

    public function applications(): HasMany
    {
        return $this->hasMany(LeaveApplication::class);
    }
}
