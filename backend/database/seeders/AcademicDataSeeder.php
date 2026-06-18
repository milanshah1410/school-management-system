<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Term;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Stream;
use App\Models\House;
use App\Models\SubjectGroup;
use App\Models\Subject;
use App\Models\ClassSubject;
use Illuminate\Database\Seeder;

class AcademicDataSeeder extends Seeder
{
    public function run(): void
    {
        // ── Academic Years ────────────────────────────────────────────
        $year = AcademicYear::create([
            'name'       => '2024-2025',
            'start_date' => '2024-04-01',
            'end_date'   => '2025-03-31',
            'is_current' => true,
            'status'     => 'active',
        ]);

        AcademicYear::create([
            'name'       => '2023-2024',
            'start_date' => '2023-04-01',
            'end_date'   => '2024-03-31',
            'is_current' => false,
            'status'     => 'inactive',
        ]);

        // ── Terms ─────────────────────────────────────────────────────
        Term::create(['academic_year_id' => $year->id, 'name' => 'Term 1', 'start_date' => '2024-04-01', 'end_date' => '2024-09-30', 'is_current' => false, 'status' => 'active']);
        $term2 = Term::create(['academic_year_id' => $year->id, 'name' => 'Term 2', 'start_date' => '2024-10-01', 'end_date' => '2025-03-31', 'is_current' => true, 'status' => 'active']);

        // ── Streams ───────────────────────────────────────────────────
        Stream::create(['name' => 'Science', 'status' => 'active']);
        Stream::create(['name' => 'Commerce', 'status' => 'active']);
        Stream::create(['name' => 'Arts', 'status' => 'active']);

        // ── Houses ────────────────────────────────────────────────────
        House::create(['name' => 'Red House',    'color' => '#ef4444']);
        House::create(['name' => 'Blue House',   'color' => '#3b82f6']);
        House::create(['name' => 'Green House',  'color' => '#22c55e']);
        House::create(['name' => 'Yellow House', 'color' => '#eab308']);

        // ── Classes ───────────────────────────────────────────────────
        $classes = [];
        $classData = [
            ['name' => 'Class 6',  'numeric_name' => 6],
            ['name' => 'Class 7',  'numeric_name' => 7],
            ['name' => 'Class 8',  'numeric_name' => 8],
            ['name' => 'Class 9',  'numeric_name' => 9],
            ['name' => 'Class 10', 'numeric_name' => 10],
        ];

        foreach ($classData as $i => $data) {
            $cls = SchoolClass::create(array_merge($data, ['status' => 'active']));
            $classes[] = $cls;

            Section::create(['class_id' => $cls->id, 'name' => 'A', 'capacity' => 40, 'status' => 'active']);
            Section::create(['class_id' => $cls->id, 'name' => 'B', 'capacity' => 40, 'status' => 'active']);
        }

        // ── Subject Groups ────────────────────────────────────────────
        $langGroup = SubjectGroup::create(['name' => 'Languages',    'status' => 'active']);
        $sciGroup  = SubjectGroup::create(['name' => 'Sciences',     'status' => 'active']);
        $mathGroup = SubjectGroup::create(['name' => 'Mathematics',  'status' => 'active']);
        $socGroup  = SubjectGroup::create(['name' => 'Social Studies', 'status' => 'active']);
        $compGroup = SubjectGroup::create(['name' => 'Computer',     'status' => 'active']);

        // ── Subjects ──────────────────────────────────────────────────
        $subjects = [
            Subject::create(['subject_group_id' => $mathGroup->id, 'name' => 'Mathematics',    'code' => 'MATH', 'type' => 'theory', 'full_marks' => 100, 'pass_marks' => 35, 'status' => 'active']),
            Subject::create(['subject_group_id' => $sciGroup->id,  'name' => 'Science',         'code' => 'SCI',  'type' => 'both',   'full_marks' => 100, 'pass_marks' => 35, 'status' => 'active']),
            Subject::create(['subject_group_id' => $langGroup->id, 'name' => 'English',         'code' => 'ENG',  'type' => 'theory', 'full_marks' => 100, 'pass_marks' => 35, 'status' => 'active']),
            Subject::create(['subject_group_id' => $socGroup->id,  'name' => 'Social Studies',  'code' => 'SST',  'type' => 'theory', 'full_marks' => 100, 'pass_marks' => 35, 'status' => 'active']),
            Subject::create(['subject_group_id' => $langGroup->id, 'name' => 'Hindi',           'code' => 'HINDI','type' => 'theory', 'full_marks' => 100, 'pass_marks' => 35, 'status' => 'active']),
            Subject::create(['subject_group_id' => $compGroup->id, 'name' => 'Computer Science','code' => 'COMP', 'type' => 'both',   'full_marks' => 100, 'pass_marks' => 35, 'status' => 'active']),
        ];

        // ── Assign all subjects to every class ────────────────────────
        foreach ($classes as $cls) {
            foreach ($subjects as $subject) {
                ClassSubject::create([
                    'class_id'         => $cls->id,
                    'section_id'       => null,
                    'subject_id'       => $subject->id,
                    'teacher_id'       => null,
                    'academic_year_id' => $year->id,
                ]);
            }
        }
    }
}
