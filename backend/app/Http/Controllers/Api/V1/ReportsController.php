<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ExamMark;
use App\Models\FeePayment;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentFee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportsController extends Controller
{
    // ── Attendance report ─────────────────────────────────────────────
    public function attendance(Request $request): JsonResponse
    {
        $request->validate([
            'from_date' => 'required|date',
            'to_date'   => 'required|date|after_or_equal:from_date',
        ]);

        $query = StudentAttendance::selectRaw('
                student_id,
                COUNT(*) as total_days,
                SUM(CASE WHEN status = "present" THEN 1 ELSE 0 END) as present_days,
                SUM(CASE WHEN status = "absent" THEN 1 ELSE 0 END) as absent_days,
                SUM(CASE WHEN status = "late" THEN 1 ELSE 0 END) as late_days
            ')
            ->whereBetween('date', [$request->from_date, $request->to_date])
            ->when($request->class_id, fn($q) => $q->where('class_id', $request->class_id))
            ->groupBy('student_id')
            ->with('student:id,admission_number,user_id')
            ->paginate($request->input('per_page', 50));

        // Class-level summary
        $summary = StudentAttendance::selectRaw('
                class_id,
                COUNT(DISTINCT date) as total_school_days,
                ROUND(AVG(CASE WHEN status = "present" THEN 100 ELSE 0 END), 1) as avg_attendance_pct
            ')
            ->whereBetween('date', [$request->from_date, $request->to_date])
            ->when($request->class_id, fn($q) => $q->where('class_id', $request->class_id))
            ->groupBy('class_id')
            ->with('schoolClass:id,name,numeric_name')
            ->get();

        return $this->success([
            'records' => $query,
            'summary' => $summary,
        ]);
    }

    // ── Fee collection report ──────────────────────────────────────────
    public function feeCollection(Request $request): JsonResponse
    {
        $year  = $request->input('year',  now()->year);
        $month = $request->input('month');

        $payments = FeePayment::selectRaw('
                YEAR(payment_date) as year,
                MONTH(payment_date) as month,
                COUNT(*) as transactions,
                SUM(amount) as total_amount,
                payment_method,
                status
            ')
            ->whereYear('payment_date', $year)
            ->when($month, fn($q) => $q->whereMonth('payment_date', $month))
            ->where('status', 'success')
            ->groupBy('year', 'month', 'payment_method', 'status')
            ->orderBy('month')
            ->get();

        $outstanding = \Illuminate\Support\Facades\DB::table('student_fees')
            ->join('students', 'students.id', '=', 'student_fees.student_id')
            ->join('school_classes', 'school_classes.id', '=', 'students.class_id')
            ->selectRaw('students.class_id, school_classes.name as class_name, school_classes.numeric_name, COUNT(*) as students, SUM(student_fees.balance_amount) as total_outstanding')
            ->where('student_fees.status', '!=', 'paid')
            ->where('student_fees.balance_amount', '>', 0)
            ->when($request->class_id, fn($q) => $q->where('students.class_id', $request->class_id))
            ->groupBy('students.class_id', 'school_classes.name', 'school_classes.numeric_name')
            ->get();

        $monthlyChart = FeePayment::selectRaw('MONTH(payment_date) as month, SUM(amount) as total')
            ->whereYear('payment_date', $year)
            ->where('status', 'success')
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('total', 'month')
            ->toArray();

        return $this->success([
            'payments'     => $payments,
            'outstanding'  => $outstanding,
            'monthly_chart'=> array_map(fn($m) => $monthlyChart[$m] ?? 0, range(1, 12)),
            'year'         => $year,
            'total_collected' => FeePayment::whereYear('payment_date', $year)->where('status', 'success')->sum('amount'),
            'total_outstanding' => StudentFee::where('balance_amount', '>', 0)->sum('balance_amount'),
        ]);
    }

    // ── Exam results report ────────────────────────────────────────────
    public function examResults(Request $request): JsonResponse
    {
        $request->validate(['exam_id' => 'required|exists:exams,id']);

        $results = ExamMark::selectRaw('
                student_id,
                SUM(marks_obtained) as total_marks,
                COUNT(*) as subjects_appeared,
                SUM(CASE WHEN is_absent = 1 THEN 1 ELSE 0 END) as absent_count
            ')
            ->where('exam_id', $request->exam_id)
            ->with(['student:id,admission_number,class_id,user_id'])
            ->groupBy('student_id')
            ->get();

        // Grade distribution
        $gradeDistribution = ExamMark::selectRaw('
                CASE
                    WHEN (marks_obtained / (SELECT max_marks FROM exam_schedules WHERE id = exam_schedule_id) * 100) >= 91 THEN "A+"
                    WHEN (marks_obtained / (SELECT max_marks FROM exam_schedules WHERE id = exam_schedule_id) * 100) >= 81 THEN "A"
                    WHEN (marks_obtained / (SELECT max_marks FROM exam_schedules WHERE id = exam_schedule_id) * 100) >= 71 THEN "B+"
                    WHEN (marks_obtained / (SELECT max_marks FROM exam_schedules WHERE id = exam_schedule_id) * 100) >= 61 THEN "B"
                    WHEN (marks_obtained / (SELECT max_marks FROM exam_schedules WHERE id = exam_schedule_id) * 100) >= 51 THEN "C"
                    WHEN (marks_obtained / (SELECT max_marks FROM exam_schedules WHERE id = exam_schedule_id) * 100) >= 35 THEN "D"
                    ELSE "F"
                END as grade,
                COUNT(*) as count
            ')
            ->where('exam_id', $request->exam_id)
            ->whereNotNull('marks_obtained')
            ->where('is_absent', false)
            ->groupBy('grade')
            ->get();

        return $this->success([
            'results'            => $results,
            'grade_distribution' => $gradeDistribution,
            'total_students'     => $results->count(),
            'passed'             => $results->filter(fn($r) => $r->absent_count < $r->subjects_appeared)->count(),
        ]);
    }

    // ── Student enrollment report ──────────────────────────────────────
    public function students(Request $request): JsonResponse
    {
        $byClass = Student::selectRaw('class_id, status, COUNT(*) as count')
            ->groupBy('class_id', 'status')
            ->with('schoolClass:id,name,numeric_name')
            ->get()
            ->groupBy('class_id');

        $byGender = Student::selectRaw('gender, COUNT(*) as count')
            ->whereIn('status', ['active'])
            ->groupBy('gender')
            ->pluck('count', 'gender');

        $newAdmissions = Student::selectRaw('MONTH(admission_date) as month, COUNT(*) as count')
            ->whereYear('admission_date', now()->year)
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('count', 'month')
            ->toArray();

        return $this->success([
            'by_class'       => $byClass,
            'by_gender'      => $byGender,
            'total_active'   => Student::where('status', 'active')->count(),
            'total_inactive' => Student::where('status', 'inactive')->count(),
            'new_this_year'  => Student::whereYear('admission_date', now()->year)->count(),
            'new_admissions_chart' => array_map(fn($m) => $newAdmissions[$m] ?? 0, range(1, 12)),
        ]);
    }

    // ── Teacher attendance report ──────────────────────────────────────
    public function teacherAttendance(Request $request): JsonResponse
    {
        $request->validate([
            'from_date' => 'required|date',
            'to_date'   => 'required|date|after_or_equal:from_date',
        ]);

        $records = \App\Models\TeacherAttendance::selectRaw('
                teacher_id,
                COUNT(*) as total_days,
                SUM(CASE WHEN status = "present" THEN 1 ELSE 0 END) as present_days,
                SUM(CASE WHEN status = "absent" THEN 1 ELSE 0 END) as absent_days,
                SUM(CASE WHEN status = "leave" THEN 1 ELSE 0 END) as leave_days
            ')
            ->whereBetween('date', [$request->from_date, $request->to_date])
            ->groupBy('teacher_id')
            ->with('teacher.user:id,name,email')
            ->get();

        return $this->success($records);
    }
}
