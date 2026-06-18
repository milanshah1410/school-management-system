<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IDCardController extends Controller
{
    public function students(Request $request): JsonResponse
    {
        $students = Student::with(['user', 'schoolClass', 'section'])
            ->when($request->class_id, fn($q, $c) => $q->where('class_id', $c))
            ->when($request->search, function ($q, $s) {
                $q->whereHas('user', fn($uq) => $uq->where('name', 'like', "%$s%"))
                  ->orWhere('admission_number', 'like', "%$s%");
            })
            ->where('status', 'active')
            ->paginate($request->input('per_page', 30));

        return $this->success($students);
    }

    public function studentCard(int $id): JsonResponse
    {
        $student = Student::with(['user', 'schoolClass', 'section', 'academicYear'])->find($id);
        if (! $student) return $this->notFound('Student not found.');

        return $this->success([
            'id'               => $student->id,
            'admission_number' => $student->admission_number,
            'roll_number'      => $student->roll_number,
            'name'             => $student->user?->name,
            'email'            => $student->user?->email,
            'phone'            => $student->user?->phone,
            'date_of_birth'    => $student->date_of_birth,
            'blood_group'      => $student->blood_group,
            'class'            => $student->schoolClass?->name,
            'section'          => $student->section?->name,
            'academic_year'    => $student->academicYear?->name,
            'photo'            => null,
        ]);
    }

    public function teachers(Request $request): JsonResponse
    {
        $teachers = Teacher::with(['user', 'subjects'])
            ->when($request->search, fn($q, $s) => $q->whereHas('user', fn($uq) => $uq->where('name', 'like', "%$s%")))
            ->where('status', 'active')
            ->paginate($request->input('per_page', 30));

        return $this->success($teachers);
    }

    public function teacherCard(int $id): JsonResponse
    {
        $teacher = Teacher::with(['user', 'subjects'])->find($id);
        if (! $teacher) return $this->notFound('Teacher not found.');

        return $this->success([
            'id'              => $teacher->id,
            'employee_code'   => $teacher->employee_code,
            'name'            => $teacher->user?->name,
            'email'           => $teacher->user?->email,
            'phone'           => $teacher->user?->phone,
            'designation'     => $teacher->designation,
            'qualification'   => $teacher->qualification,
            'blood_group'     => $teacher->blood_group,
            'joining_date'    => $teacher->joining_date,
            'subjects'        => $teacher->subjects?->pluck('name'),
            'photo'           => null,
        ]);
    }
}
