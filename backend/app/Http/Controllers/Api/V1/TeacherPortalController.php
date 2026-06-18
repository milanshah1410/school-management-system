<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Homework;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Teacher;
use App\Models\Timetable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TeacherPortalController extends Controller
{
    private function teacher(Request $request): ?Teacher
    {
        return Teacher::where('user_id', $request->user()->id)->first();
    }

    public function dashboard(Request $request): JsonResponse
    {
        $teacher = $this->teacher($request);
        if (! $teacher) {
            return $this->success(['error' => 'Teacher profile not found']);
        }

        $classIds = Timetable::where('teacher_id', $teacher->id)
            ->distinct()->pluck('class_id');

        $totalStudents = Student::whereIn('class_id', $classIds)->where('status', 'active')->count();

        $today = now()->toDateString();
        $todayAttendanceMarked = StudentAttendance::where('date', $today)
            ->whereIn('class_id', $classIds)->exists();

        $homeworkCount = Homework::where('teacher_id', $teacher->id)->count();

        $pendingLeaves = DB::table('leave_applications')
            ->where('user_id', $request->user()->id)
            ->where('status', 'pending')
            ->count();

        return $this->success([
            'teacher' => [
                'id'            => $teacher->id,
                'name'          => $request->user()->name,
                'employee_code' => $teacher->employee_code,
                'designation'   => $teacher->designation,
                'department'    => $teacher->department,
            ],
            'stats' => [
                'my_classes'              => $classIds->count(),
                'total_students'          => $totalStudents,
                'today_attendance_marked' => $todayAttendanceMarked,
                'homework_created'        => $homeworkCount,
                'pending_leaves'          => $pendingLeaves,
            ],
        ]);
    }

    public function myClasses(Request $request): JsonResponse
    {
        $teacher = $this->teacher($request);
        if (! $teacher) {
            return $this->success([]);
        }

        $classes = Timetable::where('teacher_id', $teacher->id)
            ->with(['schoolClass', 'section'])
            ->select('class_id', 'section_id')
            ->distinct()
            ->get()
            ->map(fn ($t) => [
                'class_id'    => $t->class_id,
                'section_id'  => $t->section_id,
                'class_name'  => $t->schoolClass?->name,
                'section_name'=> $t->section?->name,
                'label'       => ($t->schoolClass?->name ?? '') . ' ' . ($t->section?->name ?? ''),
                'student_count' => Student::where('class_id', $t->class_id)
                    ->where('section_id', $t->section_id)
                    ->where('status', 'active')->count(),
            ])->unique('class_id');

        return $this->success(array_values($classes->toArray()));
    }

    public function myStudents(Request $request): JsonResponse
    {
        $teacher = $this->teacher($request);
        if (! $teacher) {
            return $this->success(['data' => [], 'pagination' => []]);
        }

        $classIds = Timetable::where('teacher_id', $teacher->id)
            ->distinct()->pluck('class_id');

        $query = Student::whereIn('class_id', $classIds)
            ->where('status', 'active')
            ->with(['user', 'class', 'section']);

        if ($request->filled('class_id')) {
            $query->where('class_id', $request->class_id);
        }
        if ($request->filled('search')) {
            $q = $request->search;
            $query->where(function ($wq) use ($q) {
                $wq->where('admission_number', 'like', "%$q%")
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%$q%"));
            });
        }

        $students = $query->paginate($request->input('per_page', 20));
        return $this->success($students);
    }

    public function myTimetable(Request $request): JsonResponse
    {
        $teacher = $this->teacher($request);
        if (! $teacher) {
            return $this->success([]);
        }

        $timetable = Timetable::where('teacher_id', $teacher->id)
            ->with(['schoolClass', 'section', 'subject', 'period'])
            ->orderBy('day_of_week')
            ->orderBy('period_number')
            ->get()
            ->groupBy('day_of_week')
            ->map(fn ($slots) => $slots->map(fn ($s) => [
                'id'           => $s->id,
                'period'       => $s->period_number,
                'start_time'   => $s->period?->start_time ?? $s->start_time,
                'end_time'     => $s->period?->end_time ?? $s->end_time,
                'subject'      => $s->subject?->name,
                'class'        => $s->schoolClass?->name,
                'section'      => $s->section?->name,
            ]));

        return $this->success($timetable);
    }

    public function myHomework(Request $request): JsonResponse
    {
        $teacher = $this->teacher($request);
        if (! $teacher) {
            return $this->success(['data' => [], 'pagination' => []]);
        }

        $query = Homework::where('teacher_id', $teacher->id)
            ->with(['class', 'section', 'subject'])
            ->latest();

        $homework = $query->paginate($request->input('per_page', 15));
        return $this->success($homework);
    }

    public function todayAttendance(Request $request): JsonResponse
    {
        $teacher = $this->teacher($request);
        if (! $teacher) {
            return $this->success([]);
        }

        $classId   = $request->input('class_id');
        $sectionId = $request->input('section_id');
        $date      = $request->input('date', now()->toDateString());

        $students = Student::where('class_id', $classId)
            ->where('section_id', $sectionId)
            ->where('status', 'active')
            ->with('user')
            ->get();

        $existing = StudentAttendance::where('date', $date)
            ->where('class_id', $classId)
            ->pluck('status', 'student_id');

        $list = $students->map(fn ($s) => [
            'student_id'   => $s->id,
            'name'         => $s->user?->name,
            'roll_number'  => $s->roll_number,
            'status'       => $existing[$s->id] ?? 'present',
        ]);

        return $this->success($list);
    }

    public function markAttendance(Request $request): JsonResponse
    {
        $records = $request->input('records', []);
        $classId = $request->input('class_id');
        $sectionId = $request->input('section_id');
        $date    = $request->input('date', now()->toDateString());

        foreach ($records as $rec) {
            StudentAttendance::updateOrCreate(
                ['student_id' => $rec['student_id'], 'date' => $date],
                [
                    'class_id'   => $classId,
                    'section_id' => $sectionId,
                    'status'     => $rec['status'] ?? 'present',
                    'marked_by'  => $request->user()->id,
                ]
            );
        }

        return $this->success(['message' => 'Attendance saved', 'count' => count($records)]);
    }

    public function myLeaves(Request $request): JsonResponse
    {
        $leaves = DB::table('leave_applications')
            ->join('leave_types', 'leave_applications.leave_type_id', '=', 'leave_types.id')
            ->where('leave_applications.user_id', $request->user()->id)
            ->select(
                'leave_applications.*',
                'leave_types.name as leave_type_name'
            )
            ->latest('leave_applications.created_at')
            ->paginate($request->input('per_page', 15));

        return $this->success($leaves);
    }

    public function applyLeave(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'leave_type_id' => 'required|integer',
            'start_date'    => 'required|date',
            'end_date'      => 'required|date|after_or_equal:start_date',
            'reason'        => 'required|string',
        ]);

        $id = DB::table('leave_applications')->insertGetId([
            'user_id'       => $request->user()->id,
            'leave_type_id' => $validated['leave_type_id'],
            'start_date'    => $validated['start_date'],
            'end_date'      => $validated['end_date'],
            'reason'        => $validated['reason'],
            'status'        => 'pending',
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        return $this->success(['id' => $id, 'message' => 'Leave applied successfully']);
    }
}
