<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\ExamSchedule;
use App\Models\ExamType;
use App\Models\GradeScale;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;

class ExaminationSeeder extends Seeder
{
    public function run(): void
    {
        $year    = AcademicYear::where('is_current', true)->first();
        $admin   = User::whereHas('roles', fn($q) => $q->where('name', 'super_admin'))->first();
        $classes = SchoolClass::with('sections')->get();
        $subjects = Subject::all();

        // ── Grade Scales ─────────────────────────────────────────────
        $gradeScales = [
            ['name' => 'Outstanding',  'min_percentage' => 91,  'max_percentage' => 100, 'grade' => 'A+', 'grade_point' => '10', 'remarks' => 'Outstanding Performance'],
            ['name' => 'Excellent',    'min_percentage' => 81,  'max_percentage' => 90,  'grade' => 'A',  'grade_point' => '9',  'remarks' => 'Excellent Performance'],
            ['name' => 'Very Good',    'min_percentage' => 71,  'max_percentage' => 80,  'grade' => 'B+', 'grade_point' => '8',  'remarks' => 'Very Good Performance'],
            ['name' => 'Good',         'min_percentage' => 61,  'max_percentage' => 70,  'grade' => 'B',  'grade_point' => '7',  'remarks' => 'Good Performance'],
            ['name' => 'Satisfactory', 'min_percentage' => 51,  'max_percentage' => 60,  'grade' => 'C',  'grade_point' => '6',  'remarks' => 'Satisfactory Performance'],
            ['name' => 'Passing',      'min_percentage' => 35,  'max_percentage' => 50,  'grade' => 'D',  'grade_point' => '5',  'remarks' => 'Needs Improvement'],
            ['name' => 'Fail',         'min_percentage' => 0,   'max_percentage' => 34,  'grade' => 'F',  'grade_point' => '0',  'remarks' => 'Failed'],
        ];
        foreach ($gradeScales as $gs) {
            GradeScale::create($gs);
        }

        // ── Exam Types ───────────────────────────────────────────────
        $ut1Type    = ExamType::create(['name' => 'Unit Test',    'description' => 'Periodic unit test (25 marks)', 'status' => 'active']);
        $halfType   = ExamType::create(['name' => 'Half Yearly', 'description' => 'Half yearly examination (80 marks)', 'status' => 'active']);
        $annualType = ExamType::create(['name' => 'Annual Exam', 'description' => 'Annual final examination (100 marks)', 'status' => 'active']);
        ExamType::create(['name' => 'Practical', 'description' => 'Practical/lab examination (20 marks)', 'status' => 'active']);

        // ── Exams ────────────────────────────────────────────────────
        $ut1 = Exam::create([
            'exam_type_id'     => $ut1Type->id,
            'academic_year_id' => $year->id,
            'name'             => 'Unit Test 1 (2024-25)',
            'start_date'       => '2024-07-15',
            'end_date'         => '2024-07-22',
            'description'      => 'First unit test for the academic year 2024-25',
            'status'           => 'completed',
        ]);

        $half = Exam::create([
            'exam_type_id'     => $halfType->id,
            'academic_year_id' => $year->id,
            'name'             => 'Half Yearly Examination (2024-25)',
            'start_date'       => '2024-10-01',
            'end_date'         => '2024-10-15',
            'description'      => 'Half yearly examination covering Term 1 syllabus',
            'status'           => 'completed',
        ]);

        $annual = Exam::create([
            'exam_type_id'     => $annualType->id,
            'academic_year_id' => $year->id,
            'name'             => 'Annual Examination (2024-25)',
            'start_date'       => '2025-03-01',
            'end_date'         => '2025-03-18',
            'description'      => 'Annual examination for the complete academic year',
            'status'           => 'scheduled',
        ]);

        // ── Schedules + Marks for completed exams ────────────────────
        foreach ([$ut1, $half] as $examIdx => $exam) {
            $maxMarks  = $examIdx === 0 ? 25 : 80;
            $passMarks = $examIdx === 0 ? 9  : 28;
            $examDates = $examIdx === 0
                ? ['2024-07-15', '2024-07-16', '2024-07-17', '2024-07-18', '2024-07-19', '2024-07-22']
                : ['2024-10-01', '2024-10-02', '2024-10-03', '2024-10-04', '2024-10-05', '2024-10-07'];

            foreach ($classes as $cls) {
                foreach ($subjects->take(6) as $subjIdx => $subject) {
                    $schedule = ExamSchedule::create([
                        'exam_id'    => $exam->id,
                        'class_id'   => $cls->id,
                        'section_id' => null,
                        'subject_id' => $subject->id,
                        'exam_date'  => $examDates[$subjIdx % count($examDates)],
                        'start_time' => '09:00',
                        'end_time'   => $examIdx === 0 ? '10:30' : '12:00',
                        'max_marks'  => $maxMarks,
                        'pass_marks' => $passMarks,
                        'venue'      => 'Room ' . (101 + $cls->numeric_name - 6),
                    ]);

                    // Enter marks for all students in this class
                    $students = Student::where('class_id', $cls->id)->get();
                    foreach ($students as $student) {
                        // Generate realistic marks (most students 60-95%, some failing)
                        $isAbsent = rand(1, 20) === 1; // 5% absent
                        $isFail   = rand(1, 10) === 1; // 10% fail

                        if ($isAbsent) {
                            $marks = null;
                        } elseif ($isFail) {
                            $marks = round(rand(0, $passMarks - 1) + rand(0, 9) / 10, 1);
                        } else {
                            $minGood = intval($maxMarks * 0.55);
                            $marks = round(rand($minGood, $maxMarks) + rand(0, 9) / 10, 1);
                        }

                        ExamMark::create([
                            'exam_id'          => $exam->id,
                            'exam_schedule_id' => $schedule->id,
                            'student_id'       => $student->id,
                            'subject_id'       => $subject->id,
                            'marks_obtained'   => $marks,
                            'is_absent'        => $isAbsent,
                            'entered_by'       => $admin?->id,
                        ]);
                    }
                }
            }
        }

        // ── Annual exam schedules only (no marks yet) ────────────────
        foreach ($classes as $cls) {
            $annualDates = ['2025-03-01', '2025-03-03', '2025-03-05', '2025-03-07', '2025-03-10', '2025-03-12'];
            foreach ($subjects->take(6) as $subjIdx => $subject) {
                ExamSchedule::create([
                    'exam_id'    => $annual->id,
                    'class_id'   => $cls->id,
                    'section_id' => null,
                    'subject_id' => $subject->id,
                    'exam_date'  => $annualDates[$subjIdx % count($annualDates)],
                    'start_time' => '09:00',
                    'end_time'   => '12:00',
                    'max_marks'  => 100,
                    'pass_marks' => 35,
                    'venue'      => 'Room ' . (101 + $cls->numeric_name - 6),
                ]);
            }
        }
    }
}
