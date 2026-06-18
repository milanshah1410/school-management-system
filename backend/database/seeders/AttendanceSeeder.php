<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Models\User;
use Illuminate\Database\Seeder;

class AttendanceSeeder extends Seeder
{
    public function run(): void
    {
        $year    = AcademicYear::where('is_current', true)->first();
        $admin   = User::whereHas('roles', fn($q) => $q->where('name', 'super_admin'))->first();
        $students = Student::with(['schoolClass', 'section'])->get();
        $teachers = Teacher::all();

        // Generate last 30 working days (Mon-Fri only)
        $workingDays = [];
        $date = now()->subDays(1);
        while (count($workingDays) < 30) {
            if (!in_array($date->dayOfWeek, [0, 6])) { // Skip Sunday(0) and Saturday(6)
                $workingDays[] = $date->format('Y-m-d');
            }
            $date->subDay();
        }

        // Student attendance — 92% average presence
        $statuses = ['present', 'present', 'present', 'present', 'present', 'present', 'present', 'present', 'present', 'present', 'absent', 'late']; // ~83% present, ~8% absent, ~8% late

        foreach ($students as $student) {
            foreach ($workingDays as $day) {
                $status = $statuses[array_rand($statuses)];
                StudentAttendance::create([
                    'student_id'       => $student->id,
                    'class_id'         => $student->class_id,
                    'section_id'       => $student->section_id,
                    'academic_year_id' => $year->id,
                    'date'             => $day,
                    'status'           => $status,
                    'remarks'          => $status === 'absent' ? 'Not informed' : null,
                    'marked_by'        => $admin?->id,
                ]);
            }
        }

        // Teacher attendance — 95% average presence
        $teacherStatuses = ['present', 'present', 'present', 'present', 'present', 'present', 'present', 'present', 'present', 'present', 'present', 'present', 'present', 'present', 'present', 'present', 'present', 'present', 'present', 'absent'];

        foreach ($teachers as $teacher) {
            foreach ($workingDays as $day) {
                $status = $teacherStatuses[array_rand($teacherStatuses)];
                TeacherAttendance::create([
                    'teacher_id' => $teacher->id,
                    'date'       => $day,
                    'status'     => $status,
                    'check_in'   => $status === 'present' ? '08:' . str_pad(rand(0, 20), 2, '0', STR_PAD_LEFT) : null,
                    'check_out'  => $status === 'present' ? '16:' . str_pad(rand(30, 59), 2, '0', STR_PAD_LEFT) : null,
                    'marked_by'  => $admin?->id,
                ]);
            }
        }
    }
}
