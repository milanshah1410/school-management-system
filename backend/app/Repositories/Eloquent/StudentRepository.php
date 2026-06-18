<?php

namespace App\Repositories\Eloquent;

use App\Models\Student;
use Illuminate\Pagination\LengthAwarePaginator;

class StudentRepository extends BaseRepository
{
    public function __construct(Student $model)
    {
        parent::__construct($model);
    }

    public function paginate(int $perPage = 20, array $filters = [], array $with = []): LengthAwarePaginator
    {
        $query = $this->model->with($with ?: ['user', 'schoolClass', 'section', 'academicYear']);

        if (! empty($filters['search'])) {
            $query->whereHas('user', fn($q) => $q->where('name', 'like', "%{$filters['search']}%")
                ->orWhere('email', 'like', "%{$filters['search']}%"))
                ->orWhere('admission_number', 'like', "%{$filters['search']}%");
        }

        if (! empty($filters['class_id'])) {
            $query->where('class_id', $filters['class_id']);
        }

        if (! empty($filters['section_id'])) {
            $query->where('section_id', $filters['section_id']);
        }

        if (! empty($filters['academic_year_id'])) {
            $query->where('academic_year_id', $filters['academic_year_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->latest()->paginate($perPage);
    }
}
