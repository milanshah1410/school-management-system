<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Teacher extends Model
{
    use SoftDeletes, LogsActivity;

    protected $fillable = [
        'user_id', 'employee_code', 'joining_date', 'date_of_birth', 'gender',
        'blood_group', 'religion', 'nationality', 'aadhar_number', 'address',
        'city', 'state', 'pincode', 'qualification', 'experience_years',
        'specialization', 'basic_salary', 'bank_name', 'bank_account_number',
        'bank_ifsc_code', 'status',
    ];

    protected function casts(): array
    {
        return [
            'joining_date' => 'date',
            'date_of_birth' => 'date',
            'basic_salary' => 'decimal:2',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(TeacherAttendance::class);
    }

    public function payrolls(): HasMany
    {
        return $this->hasMany(Payroll::class, 'user_id', 'user_id');
    }

    public function documents(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }
}
