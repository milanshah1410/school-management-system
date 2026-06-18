<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HomeworkController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $yearId = $request->academic_year_id
            ?? AcademicYear::where('is_current', true)->value('id');

        $homework = Homework::with(['schoolClass', 'subject', 'teacher'])
            ->when($yearId, fn($q) => $q->where('academic_year_id', $yearId))
            ->when($request->class_id, fn($q, $c) => $q->where('class_id', $c))
            ->when($request->subject_id, fn($q, $s) => $q->where('subject_id', $s))
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->latest('assigned_date')
            ->paginate($request->input('per_page', 20));

        return $this->success($homework);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'class_id'   => 'required|exists:school_classes,id',
            'subject_id' => 'required|exists:subjects,id',
            'title'      => 'required|string|max:255',
            'due_date'   => 'required|date',
        ]);

        $yearId = $request->academic_year_id
            ?? AcademicYear::where('is_current', true)->value('id');

        $hw = Homework::create(array_merge(
            $request->only(['class_id', 'section_id', 'subject_id', 'title', 'description', 'assigned_date', 'due_date', 'max_marks', 'submission_required']),
            [
                'teacher_id'       => $request->user()->id,
                'academic_year_id' => $yearId,
                'status'           => $request->input('status', 'active'),
                'assigned_date'    => $request->input('assigned_date', today()),
            ]
        ));

        return $this->created($hw->load(['schoolClass', 'subject', 'teacher']));
    }

    public function show(int $id): JsonResponse
    {
        $hw = Homework::with(['schoolClass', 'subject', 'teacher', 'submissions'])->find($id);
        return $hw ? $this->success($hw) : $this->notFound('Homework not found.');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $hw = Homework::find($id);
        if (! $hw) return $this->notFound('Homework not found.');

        $hw->update($request->only([
            'class_id', 'section_id', 'subject_id', 'title',
            'description', 'due_date', 'max_marks', 'submission_required', 'status',
        ]));

        return $this->success($hw->fresh(['schoolClass', 'subject']));
    }

    public function destroy(int $id): JsonResponse
    {
        $hw = Homework::find($id);
        if (! $hw) return $this->notFound('Homework not found.');
        $hw->delete();
        return $this->success(null, 'Homework deleted.');
    }

    public function submissions(int $id): JsonResponse
    {
        $hw = Homework::find($id);
        if (! $hw) return $this->notFound('Homework not found.');

        $submissions = HomeworkSubmission::with(['student'])
            ->where('homework_id', $id)
            ->get();

        return $this->success($submissions);
    }

    public function stats(Request $request): JsonResponse
    {
        $yearId = AcademicYear::where('is_current', true)->value('id');

        return $this->success([
            'total'    => Homework::when($yearId, fn($q) => $q->where('academic_year_id', $yearId))->count(),
            'active'   => Homework::where('status', 'active')->count(),
            'overdue'  => Homework::where('status', 'active')->where('due_date', '<', today())->count(),
            'pending_submissions' => HomeworkSubmission::where('status', 'submitted')->count(),
        ]);
    }
}
