<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Homework;
use App\Models\Notice;
use App\Models\StudentAttendance;
use App\Models\StudentFee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ParentPortalController extends Controller
{
    /** Return children as Students with pivot, verify they belong to this parent. */
    private function children(Request $request)
    {
        return $request->user()
            ->studentsAsParent()
            ->with(['user', 'class', 'section'])
            ->get();
    }

    private function assertChild(Request $request, int $studentId): ?array
    {
        $child = $request->user()
            ->studentsAsParent()
            ->with(['user', 'class', 'section'])
            ->where('students.id', $studentId)
            ->first();

        return $child ? $child->toArray() : null;
    }

    public function dashboard(Request $request): JsonResponse
    {
        $children = $this->children($request);

        $childData = $children->map(function ($child) {
            $totalDays   = StudentAttendance::where('student_id', $child->id)->count();
            $presentDays = StudentAttendance::where('student_id', $child->id)->where('status', 'present')->count();
            $attendancePct = $totalDays ? round(($presentDays / $totalDays) * 100, 1) : 0;

            $outstanding = StudentFee::where('student_id', $child->id)
                ->where('status', 'unpaid')->sum('amount');

            $upcomingExamsCount = DB::table('exam_schedules')
                ->where('class_id', $child->class_id)
                ->where('exam_date', '>=', now()->toDateString())
                ->count();

            return [
                'id'               => $child->id,
                'name'             => $child->user?->name,
                'admission_number' => $child->admission_number,
                'class'            => $child->class?->name,
                'section'          => $child->section?->name,
                'relation'         => $child->pivot->relation ?? 'parent',
                'attendance_pct'   => $attendancePct,
                'outstanding_fees' => $outstanding,
                'upcoming_exams'   => $upcomingExamsCount,
            ];
        });

        $recentNotices = Notice::where('status', 'published')
            ->latest('published_at')->limit(3)->get(['id', 'title', 'priority', 'published_at']);

        return $this->success([
            'total_children' => $children->count(),
            'children'       => $childData,
            'recent_notices' => $recentNotices,
        ]);
    }

    public function children(Request $request): JsonResponse
    {
        $children = $this->children($request)->map(fn ($c) => [
            'id'               => $c->id,
            'name'             => $c->user?->name,
            'email'            => $c->user?->email,
            'admission_number' => $c->admission_number,
            'roll_number'      => $c->roll_number,
            'class'            => $c->class?->name,
            'section'          => $c->section?->name,
            'relation'         => $c->pivot->relation ?? '',
            'gender'           => $c->gender,
            'date_of_birth'    => $c->date_of_birth,
        ]);

        return $this->success($children);
    }

    public function childAttendance(Request $request, int $studentId): JsonResponse
    {
        if (! $this->assertChild($request, $studentId)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $query = StudentAttendance::where('student_id', $studentId)
            ->orderBy('date', 'desc');

        if ($request->filled('month')) {
            $query->whereMonth('date', $request->month);
        }
        if ($request->filled('year')) {
            $query->whereYear('date', $request->year);
        }

        $records = $query->paginate($request->input('per_page', 30));

        $summary = [
            'present'  => StudentAttendance::where('student_id', $studentId)->where('status', 'present')->count(),
            'absent'   => StudentAttendance::where('student_id', $studentId)->where('status', 'absent')->count(),
            'leave'    => StudentAttendance::where('student_id', $studentId)->where('status', 'leave')->count(),
        ];

        return $this->success(['records' => $records, 'summary' => $summary]);
    }

    public function childResults(Request $request, int $studentId): JsonResponse
    {
        if (! $this->assertChild($request, $studentId)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $results = DB::table('exam_marks')
            ->join('exam_schedules', 'exam_marks.exam_schedule_id', '=', 'exam_schedules.id')
            ->join('exams', 'exam_schedules.exam_id', '=', 'exams.id')
            ->join('subjects', 'exam_schedules.subject_id', '=', 'subjects.id')
            ->where('exam_marks.student_id', $studentId)
            ->select(
                'exams.name as exam_name',
                'subjects.name as subject',
                'exam_marks.marks_obtained',
                'exam_marks.total_marks',
                'exam_marks.grade',
                'exam_schedules.exam_date',
                DB::raw('ROUND((exam_marks.marks_obtained / exam_marks.total_marks) * 100, 1) as percentage')
            )
            ->orderBy('exam_schedules.exam_date', 'desc')
            ->paginate($request->input('per_page', 20));

        return $this->success($results);
    }

    public function childFees(Request $request, int $studentId): JsonResponse
    {
        if (! $this->assertChild($request, $studentId)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $fees = StudentFee::where('student_id', $studentId)
            ->with(['feeStructure.feeCategory'])
            ->orderBy('due_date', 'desc')
            ->get()
            ->map(fn ($f) => [
                'id'          => $f->id,
                'category'    => $f->feeStructure?->feeCategory?->name ?? 'Fee',
                'amount'      => $f->amount,
                'paid_amount' => $f->paid_amount,
                'due_date'    => $f->due_date,
                'status'      => $f->status,
            ]);

        $summary = [
            'total'       => $fees->sum('amount'),
            'paid'        => $fees->sum('paid_amount'),
            'outstanding' => $fees->where('status', 'unpaid')->sum('amount'),
        ];

        return $this->success(['fees' => $fees, 'summary' => $summary]);
    }

    public function childHomework(Request $request, int $studentId): JsonResponse
    {
        if (! $this->assertChild($request, $studentId)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $student = $request->user()->studentsAsParent()
            ->where('students.id', $studentId)->first();

        $homework = Homework::where('class_id', $student->class_id)
            ->with(['subject', 'teacher.user'])
            ->latest('due_date')
            ->paginate($request->input('per_page', 15));

        return $this->success($homework);
    }

    public function notices(Request $request): JsonResponse
    {
        $notices = Notice::where('status', 'published')
            ->latest('published_at')
            ->paginate($request->input('per_page', 15));

        return $this->success($notices);
    }
}
