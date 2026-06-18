<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\ParentProfile;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoPortalUsersSeeder extends Seeder
{
    public function run(): void
    {
        // ── Demo Teacher ──────────────────────────────────────────────────────
        $teacherUser = User::firstOrCreate(
            ['email' => 'teacher@school.com'],
            [
                'name'             => 'Demo Teacher',
                'password'         => Hash::make('password'),
                'phone'            => '9000000001',
                'status'           => 'active',
                'user_type'        => 'teacher',
                'email_verified_at'=> now(),
            ]
        );
        $teacherUser->syncRoles(['teacher']);

        if (! Teacher::where('user_id', $teacherUser->id)->exists()) {
            Teacher::create([
                'user_id'          => $teacherUser->id,
                'employee_code'    => 'TCH-DEMO-001',
                'joining_date'     => '2023-06-01',
                'date_of_birth'    => '1990-01-15',
                'gender'           => 'male',
                'blood_group'      => 'O+',
                'nationality'      => 'Indian',
                'city'             => 'Mumbai',
                'state'            => 'Maharashtra',
                'qualification'    => 'M.Sc. Computer Science',
                'experience_years' => 5,
                'specialization'   => 'Computer Science',
                'basic_salary'     => 40000,
                'status'           => 'active',
            ]);
        }

        // ── Demo Student ──────────────────────────────────────────────────────
        $year    = AcademicYear::where('is_current', true)->first();
        $class   = SchoolClass::first();
        $section = Section::where('class_id', $class?->id)->first();

        $studentUser = User::firstOrCreate(
            ['email' => 'student@school.com'],
            [
                'name'             => 'Demo Student',
                'password'         => Hash::make('password'),
                'phone'            => '9000000002',
                'status'           => 'active',
                'user_type'        => 'student',
                'email_verified_at'=> now(),
            ]
        );
        $studentUser->syncRoles(['student']);

        $student = Student::firstOrCreate(
            ['user_id' => $studentUser->id],
            [
                'academic_year_id' => $year?->id,
                'class_id'         => $class?->id,
                'section_id'       => $section?->id,
                'admission_number' => 'ADM-DEMO-001',
                'roll_number'      => 'DEMO01',
                'admission_date'   => '2024-04-01',
                'date_of_birth'    => '2010-05-20',
                'gender'           => 'male',
                'blood_group'      => 'A+',
                'religion'         => 'Hindu',
                'nationality'      => 'Indian',
                'city'             => 'Mumbai',
                'state'            => 'Maharashtra',
                'pincode'          => '400001',
                'address'          => '1, Demo Street',
                'status'           => 'active',
            ]
        );

        // ── Demo Parent ───────────────────────────────────────────────────────
        $parentUser = User::firstOrCreate(
            ['email' => 'parent@school.com'],
            [
                'name'             => 'Demo Parent',
                'password'         => Hash::make('password'),
                'phone'            => '9000000003',
                'status'           => 'active',
                'user_type'        => 'parent',
                'email_verified_at'=> now(),
            ]
        );
        $parentUser->syncRoles(['parent']);

        if (! ParentProfile::where('user_id', $parentUser->id)->exists()) {
            ParentProfile::create([
                'user_id'           => $parentUser->id,
                'father_name'       => 'Mr. Demo',
                'father_phone'      => '9000000003',
                'father_occupation' => 'Business',
                'mother_name'       => 'Mrs. Demo',
                'mother_phone'      => '9000000004',
                'mother_occupation' => 'Homemaker',
                'annual_income'     => '5-8 Lakhs',
                'city'              => 'Mumbai',
                'state'             => 'Maharashtra',
                'pincode'           => '400001',
            ]);
        }

        // Link parent → student (skip if already linked)
        $alreadyLinked = DB::table('student_parents')
            ->where('student_id', $student->id)
            ->where('parent_id', $parentUser->id)
            ->exists();

        if (! $alreadyLinked) {
            DB::table('student_parents')->insert([
                'student_id' => $student->id,
                'parent_id'  => $parentUser->id,
                'relation'   => 'father',
                'is_primary' => true,
            ]);
        }
    }
}
