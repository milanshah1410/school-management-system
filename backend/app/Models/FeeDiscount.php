<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeDiscount extends Model
{
    protected $fillable = [
        'student_id', 'student_fee_id', 'discount_type',
        'discount_value_type', 'discount_value', 'reason', 'approved_by',
    ];

    protected function casts(): array
    {
        return ['discount_value' => 'decimal:2'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function studentFee(): BelongsTo
    {
        return $this->belongsTo(StudentFee::class);
    }
}
