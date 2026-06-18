<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\StudentAttendance;
use App\Models\TeacherAttendance;
use App\Models\StaffAttendance;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    public function markStudents(Request $request): JsonResponse
    {
        $request->validate([
            'class_id' => 'required|exists:school_classes,id',
            'section_id' => 'nullable|exists:sections,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'date' => 'required|date',
            'attendances' => 'required|array|min:1',
            'attendances.*.student_id' => 'required|exists:students,id',
            'attendances.*.status' => 'required|in:present,absent,leave,half_day,late',
            'attendances.*.remarks' => 'nullable|string|max:255',
        ]);

        $date = $request->date;
        $markedBy = $request->user()->id;

        DB::transaction(function () use ($request, $date, $markedBy) {
            foreach ($request->attendances as $att) {
                StudentAttendance::updateOrCreate(
                    ['student_id' => $att['student_id'], 'date' => $date],
                    [
                        'class_id' => $request->class_id,
                        'section_id' => $request->section_id,
                        'academic_year_id' => $request->academic_year_id,
                        'status' => $att['status'],
                        'remarks' => $att['remarks'] ?? null,
                        'marked_by' => $markedBy,
                    ]
                );
            }
        });

        return $this->success(null, 'Attendance marked successfully.');
    }

    public function getStudentAttendance(Request $request): JsonResponse
    {
        $request->validate([
            'class_id' => 'required|exists:school_classes,id',
            'date' => 'required|date',
        ]);

        $attendances = StudentAttendance::with('student.user')
            ->where('class_id', $request->class_id)
            ->when($request->section_id, fn($q) => $q->where('section_id', $request->section_id))
            ->where('date', $request->date)
            ->get();

        $students = Student::with('user')
            ->where('class_id', $request->class_id)
            ->when($request->section_id, fn($q) => $q->where('section_id', $request->section_id))
            ->where('status', 'active')
            ->get()
            ->map(function ($student) use ($attendances) {
                $attendance = $attendances->firstWhere('student_id', $student->id);
                return [
                    'student_id' => $student->id,
                    'name' => $student->user->name,
                    'roll_number' => $student->roll_number,
                    'status' => $attendance?->status ?? 'not_marked',
                    'remarks' => $attendance?->remarks,
                ];
            });

        return $this->success($students);
    }

    public function studentMonthlyReport(Request $request): JsonResponse
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'month' => 'required|integer|min:1|max:12',
            'year' => 'required|integer|min:2000',
        ]);

        $attendances = StudentAttendance::where('student_id', $request->student_id)
            ->whereYear('date', $request->year)
            ->whereMonth('date', $request->month)
            ->get();

        $summary = [
            'total_days' => $attendances->count(),
            'present' => $attendances->where('status', 'present')->count(),
            'absent' => $attendances->where('status', 'absent')->count(),
            'leave' => $attendances->where('status', 'leave')->count(),
            'half_day' => $attendances->where('status', 'half_day')->count(),
            'late' => $attendances->where('status', 'late')->count(),
        ];

        $summary['attendance_percentage'] = $summary['total_days'] > 0
            ? round(($summary['present'] / $summary['total_days']) * 100, 2)
            : 0;

        return $this->success(['summary' => $summary, 'records' => $attendances]);
    }

    public function markTeacherAttendance(Request $request): JsonResponse
    {
        $request->validate([
            'teacher_id' => 'required|exists:teachers,id',
            'date' => 'required|date',
            'status' => 'required|in:present,absent,leave,half_day,late',
            'check_in' => 'nullable|date_format:H:i',
            'check_out' => 'nullable|date_format:H:i',
        ]);

        $attendance = TeacherAttendance::updateOrCreate(
            ['teacher_id' => $request->teacher_id, 'date' => $request->date],
            [
                'status' => $request->status,
                'check_in' => $request->check_in,
                'check_out' => $request->check_out,
                'remarks' => $request->remarks,
                'marked_by' => $request->user()->id,
            ]
        );

        return $this->success($attendance);
    }

    public function markStaffAttendance(Request $request): JsonResponse
    {
        $request->validate([
            'date'       => 'required|date',
            'attendances' => 'required|array|min:1',
            'attendances.*.staff_id' => 'required|exists:staff,id',
            'attendances.*.status'   => 'required|in:present,absent,leave,half_day,late',
            'attendances.*.check_in' => 'nullable|date_format:H:i',
            'attendances.*.check_out'=> 'nullable|date_format:H:i',
            'attendances.*.remarks'  => 'nullable|string|max:255',
        ]);

        $date     = $request->date;
        $markedBy = $request->user()->id;

        DB::transaction(function () use ($request, $date, $markedBy) {
            foreach ($request->attendances as $att) {
                StaffAttendance::updateOrCreate(
                    ['staff_id' => $att['staff_id'], 'date' => $date],
                    [
                        'status'    => $att['status'],
                        'check_in'  => $att['check_in'] ?? null,
                        'check_out' => $att['check_out'] ?? null,
                        'remarks'   => $att['remarks'] ?? null,
                        'marked_by' => $markedBy,
                    ]
                );
            }
        });

        return $this->success(null, 'Staff attendance marked successfully.');
    }

    public function getStaffAttendance(Request $request): JsonResponse
    {
        $request->validate([
            'date' => 'required|date',
        ]);

        $attendances = StaffAttendance::with('staff.user')
            ->where('date', $request->date)
            ->when($request->department, fn($q, $d) => $q->whereHas('staff', fn($sq) => $sq->where('department', $d)))
            ->get();

        return $this->success($attendances);
    }

    public function staffMonthlyReport(Request $request): JsonResponse
    {
        $request->validate([
            'staff_id' => 'required|exists:staff,id',
            'month'    => 'required|integer|min:1|max:12',
            'year'     => 'required|integer|min:2000',
        ]);

        $attendances = StaffAttendance::where('staff_id', $request->staff_id)
            ->whereYear('date', $request->year)
            ->whereMonth('date', $request->month)
            ->get();

        $summary = [
            'total_days' => $attendances->count(),
            'present'    => $attendances->where('status', 'present')->count(),
            'absent'     => $attendances->where('status', 'absent')->count(),
            'leave'      => $attendances->where('status', 'leave')->count(),
            'half_day'   => $attendances->where('status', 'half_day')->count(),
            'late'       => $attendances->where('status', 'late')->count(),
        ];

        $summary['attendance_percentage'] = $summary['total_days'] > 0
            ? round(($summary['present'] / $summary['total_days']) * 100, 2)
            : 0;

        return $this->success(['summary' => $summary, 'records' => $attendances]);
    }
}
