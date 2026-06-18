<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamSchedule extends Model
{
    protected $fillable = [
        'exam_id', 'class_id', 'section_id', 'subject_id',
        'exam_date', 'start_time', 'end_time', 'max_marks', 'pass_marks', 'venue',
    ];

    protected function casts(): array
    {
        return ['exam_date' => 'date'];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function marks(): HasMany
    {
        return $this->hasMany(ExamMark::class);
    }
}
