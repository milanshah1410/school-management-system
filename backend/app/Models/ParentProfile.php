<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParentProfile extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'father_name', 'father_phone', 'father_occupation',
        'mother_name', 'mother_phone', 'mother_occupation',
        'annual_income', 'address', 'city', 'state', 'pincode',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function students()
    {
        return $this->user?->studentsAsParent() ?? Student::query()->whereNull('id');
    }

    public function getStudentsAttribute()
    {
        return $this->user?->studentsAsParent()->with(['user', 'schoolClass', 'section'])->get() ?? collect();
    }
}
