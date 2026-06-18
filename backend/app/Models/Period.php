<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Period extends Model
{
    protected $fillable = ['name', 'start_time', 'end_time', 'is_break', 'sort_order', 'status'];

    protected function casts(): array
    {
        return ['is_break' => 'boolean'];
    }

    public function timetables(): HasMany
    {
        return $this->hasMany(Timetable::class);
    }
}
