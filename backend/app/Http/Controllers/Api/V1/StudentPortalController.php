<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Homework;
use App\Models\Notice;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentFee;
use App\Models\Timetable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentPortalController extends Controller
{
    private function student(Request $request): ?Student
    {
        return Student::where('user_id', $request->user()->id)
            ->with(['class', 'section', 'user'])
            ->first();
    }

    public function dashboard(Request $request): JsonResponse
    {
        $student = $this->student($request);
        if (! $student) {
            return $this->success(['error' => 'Student profile not found']);
        }

        // Attendance %
        $totalDays = StudentAttendance::where('student_id', $student->id)->count();
        $presentDays = StudentAttendance::where('student_id', $student->id)
            ->where('status', 'present')->count();
        $attendancePct = $totalDays ? round(($presentDays / $totalDays) * 100, 1) : 0;

        // Upcoming exams
        $upcomingExams = DB::table('exam_schedules')
            ->join('exams', 'exam_schedules.exam_id', '=', 'exams.id')
            ->join('subjects', 'exam_schedules.subject_id', '=', 'subjects.id')
            ->where('exam_schedules.class_id', $student->class_id)
            ->where('exam_schedules.exam_date', '>=', now()->toDateString())
            ->select('exam_schedules.exam_date', 'subjects.name as subject', 'exams.name as exam_name')
            ->orderBy('exam_schedules.exam_date')
            ->limit(5)
            ->get();

        // Pending homework
        $pendingHomework = Homework::where('class_id', $student->class_id)
            ->where('due_date', '>=', now()->toDateString())
            ->count();

        // Outstanding fees
        $outstandingFees = StudentFee::where('student_id', $student->id)
            ->where('status', 'unpaid')
            ->sum('amount');

        // Recent notices
        $notices = Notice::where('status', 'published')
            ->latest('published_at')
            ->limit(3)
            ->get(['id', 'title', 'priority', 'published_at']);

        return $this->success([
            'student' => [
                'id'               => $student->id,
                'name'             => $student->user?->name,
                'admission_number' => $student->admission_number,
                'roll_number'      => $student->roll_number,
                'class'            => $student->class?->name,
                'section'          => $student->section?->name,
            ],
            'stats' => [
                'attendance_percentage' => $attendancePct,
                'present_days'          => $presentDays,
                'total_days'            => $totalDays,
                'upcoming_exams'        => count($upcomingExams),
                'pending_homework'      => $pendingHomework,
                'outstanding_fees'      => $outstandingFees,
            ],
            'upcoming_exams' => $upcomingExams,
            'recent_notices' => $notices,
        ]);
    }

    public function myAttendance(Request $request): JsonResponse
    {
        $student = $this->student($request);
        if (! $student) {
            return $this->success(['data' => [], 'pagination' => []]);
        }

        $query = StudentAttendance::where('student_id', $student->id)
            ->orderBy('date', 'desc');

        if ($request->filled('month')) {
            $query->whereMonth('date', $request->month);
        }
        if ($request->filled('year')) {
            $query->whereYear('date', $request->year);
        }

        $attendance = $query->paginate($request->input('per_page', 30));

        // Monthly summary
        $summary = [
            'present'  => StudentAttendance::where('student_id', $student->id)->where('status', 'present')->count(),
            'absent'   => StudentAttendance::where('student_id', $student->id)->where('status', 'absent')->count(),
            'leave'    => StudentAttendance::where('student_id', $student->id)->where('status', 'leave')->count(),
            'half_day' => StudentAttendance::where('student_id', $student->id)->where('status', 'half_day')->count(),
        ];

        return $this->success(['records' => $attendance, 'summary' => $summary]);
    }

    public function myTimetable(Request $request): JsonResponse
    {
        $student = $this->student($request);
        if (! $student) {
            return $this->success([]);
        }

        $timetable = Timetable::where('class_id', $student->class_id)
            ->where('section_id', $student->section_id)
            ->with(['subject', 'teacher.user', 'period'])
            ->orderBy('day_of_week')
            ->orderBy('period_number')
            ->get()
            ->groupBy('day_of_week')
            ->map(fn ($slots) => $slots->map(fn ($s) => [
                'id'         => $s->id,
                'period'     => $s->period_number,
                'start_time' => $s->period?->start_time ?? $s->start_time,
                'end_time'   => $s->period?->end_time ?? $s->end_time,
                'subject'    => $s->subject?->name,
                'teacher'    => $s->teacher?->user?->name,
            ]));

        return $this->success($timetable);
    }

    public function myHomework(Request $request): JsonResponse
    {
        $student = $this->student($request);
        if (! $student) {
            return $this->success(['data' => [], 'pagination' => []]);
        }

        $query = Homework::where('class_id', $student->class_id)
            ->with(['subject', 'teacher.user'])
            ->latest('due_date');

        if ($request->filled('status')) {
            if ($request->status === 'pending') {
                $query->where('due_date', '>=', now()->toDateString());
            } elseif ($request->status === 'overdue') {
                $query->where('due_date', '<', now()->toDateString());
            }
        }

        $homework = $query->paginate($request->input('per_page', 15));
        return $this->success($homework);
    }

    public function myResults(Request $request): JsonResponse
    {
        $student = $this->student($request);
        if (! $student) {
            return $this->success([]);
        }

        $results = DB::table('exam_marks')
            ->join('exam_schedules', 'exam_marks.exam_schedule_id', '=', 'exam_schedules.id')
            ->join('exams', 'exam_schedules.exam_id', '=', 'exams.id')
            ->join('subjects', 'exam_schedules.subject_id', '=', 'subjects.id')
            ->where('exam_marks.student_id', $student->id)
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

    public function myFees(Request $request): JsonResponse
    {
        $student = $this->student($request);
        if (! $student) {
            return $this->success([]);
        }

        $fees = StudentFee::where('student_id', $student->id)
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

    public function myNotices(Request $request): JsonResponse
    {
        $notices = Notice::where('status', 'published')
            ->latest('published_at')
            ->paginate($request->input('per_page', 15));

        return $this->success($notices);
    }
}
