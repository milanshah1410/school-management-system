<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamType;
use App\Models\ExamSchedule;
use App\Models\ExamMark;
use App\Models\GradeScale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExaminationController extends Controller
{
    public function examTypes(): JsonResponse
    {
        return $this->success(ExamType::all());
    }

    public function storeExamType(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:191|unique:exam_types,name',
        ]);

        $type = ExamType::create($request->only(['name', 'description']));
        return $this->created($type);
    }

    public function destroyExamType(int $id): JsonResponse
    {
        $type = ExamType::find($id);
        if (! $type) return $this->notFound('Exam type not found.');
        $type->delete();
        return $this->success(null, 'Exam type deleted successfully.');
    }

    public function index(Request $request): JsonResponse
    {
        $exams = Exam::with(['examType', 'academicYear'])
            ->when($request->academic_year_id, fn($q) => $q->where('academic_year_id', $request->academic_year_id))
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate($request->input('per_page', 20));

        return $this->success($exams);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'exam_type_id' => 'required|exists:exam_types,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'name' => 'required|string|max:191',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        $exam = Exam::create($request->only([
            'exam_type_id', 'academic_year_id', 'term_id', 'name',
            'start_date', 'end_date', 'description', 'status',
        ]));

        return $this->created($exam->load(['examType', 'academicYear']));
    }

    public function show(int $id): JsonResponse
    {
        $exam = Exam::with(['examType', 'academicYear', 'schedules.subject', 'schedules.schoolClass'])->find($id);
        return $exam ? $this->success($exam) : $this->notFound('Exam not found.');
    }

    public function storeSchedule(Request $request, int $examId): JsonResponse
    {
        $request->validate([
            'class_id' => 'required|exists:school_classes,id',
            'subject_id' => 'required|exists:subjects,id',
            'exam_date' => 'required|date',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'max_marks' => 'required|integer|min:1',
            'pass_marks' => 'required|integer|min:1',
        ]);

        $schedule = ExamSchedule::create(array_merge(
            $request->only(['class_id', 'section_id', 'subject_id', 'exam_date', 'start_time', 'end_time', 'max_marks', 'pass_marks', 'venue']),
            ['exam_id' => $examId]
        ));

        return $this->created($schedule->load(['subject', 'schoolClass']));
    }

    public function enterMarks(Request $request, int $examId): JsonResponse
    {
        $request->validate([
            'exam_schedule_id' => 'required|exists:exam_schedules,id',
            'marks' => 'required|array|min:1',
            'marks.*.student_id' => 'required|exists:students,id',
            'marks.*.marks_obtained' => 'nullable|numeric|min:0',
            'marks.*.is_absent' => 'nullable|boolean',
        ]);

        foreach ($request->marks as $mark) {
            ExamMark::updateOrCreate(
                [
                    'exam_id' => $examId,
                    'exam_schedule_id' => $request->exam_schedule_id,
                    'student_id' => $mark['student_id'],
                ],
                [
                    'subject_id' => ExamSchedule::find($request->exam_schedule_id)->subject_id,
                    'marks_obtained' => $mark['marks_obtained'] ?? null,
                    'is_absent' => $mark['is_absent'] ?? false,
                    'remarks' => $mark['remarks'] ?? null,
                    'entered_by' => $request->user()->id,
                ]
            );
        }

        return $this->success(null, 'Marks entered successfully.');
    }

    public function studentResult(Request $request): JsonResponse
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'exam_id' => 'required|exists:exams,id',
        ]);

        $marks = ExamMark::with(['subject', 'exam'])
            ->where('student_id', $request->student_id)
            ->where('exam_id', $request->exam_id)
            ->get();

        $totalObtained = $marks->whereNull('is_absent')->sum('marks_obtained');
        $totalMax = $marks->count() * 100;
        $percentage = $totalMax > 0 ? round(($totalObtained / $totalMax) * 100, 2) : 0;

        $grade = GradeScale::where('min_percentage', '<=', $percentage)
            ->where('max_percentage', '>=', $percentage)
            ->first();

        return $this->success([
            'marks' => $marks,
            'total_obtained' => $totalObtained,
            'total_max' => $totalMax,
            'percentage' => $percentage,
            'grade' => $grade?->grade,
            'grade_point' => $grade?->grade_point,
        ]);
    }
}
