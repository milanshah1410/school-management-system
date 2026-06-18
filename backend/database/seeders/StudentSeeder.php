<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\House;
use App\Models\ParentProfile;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class StudentSeeder extends Seeder
{
    public function run(): void
    {
        $year    = AcademicYear::where('is_current', true)->first();
        $classes = SchoolClass::with('sections')->orderBy('numeric_name')->get();
        $houses  = House::pluck('id')->toArray();

        // 60 Indian student names (12 per class)
        $maleNames   = ['Arjun Sharma', 'Rahul Verma', 'Karan Singh', 'Rohan Patel', 'Aditya Kumar', 'Siddharth Rao', 'Vivek Nair', 'Akash Mehta', 'Pranav Joshi', 'Rishabh Gupta', 'Ankit Mishra', 'Varun Chauhan', 'Nikhil Das', 'Harsh Agarwal', 'Dev Pandey', 'Raj Malhotra', 'Shiv Tiwari', 'Om Kulkarni', 'Jay Pillai', 'Yash Reddy', 'Tanmay Bose', 'Mihir Iyer', 'Parth Sinha', 'Dhruv Saxena', 'Shubham Yadav', 'Kunal Kapoor', 'Tarun Bansal', 'Rishi Bajaj', 'Manav Ghosh', 'Shreyas Desai'];
        $femaleNames = ['Priya Sharma', 'Anjali Singh', 'Pooja Patel', 'Neha Gupta', 'Ananya Rao', 'Sneha Nair', 'Divya Mehta', 'Riya Kumar', 'Kavya Joshi', 'Simran Kaur', 'Nisha Verma', 'Shreya Das', 'Tanya Agarwal', 'Pallavi Pandey', 'Riddhi Mishra', 'Avni Chauhan', 'Isha Malhotra', 'Mahi Tiwari', 'Kritika Kulkarni', 'Sana Pillai', 'Deepa Reddy', 'Aditi Bose', 'Swati Iyer', 'Megha Sinha', 'Bhavna Saxena', 'Nandini Yadav', 'Komal Kapoor', 'Mansi Bansal', 'Jyoti Bajaj', 'Saloni Ghosh'];

        $bloodGroups = ['A+', 'B+', 'O+', 'AB+', 'A-', 'B-', 'O+', 'A+'];
        $religions   = ['Hindu', 'Muslim', 'Christian', 'Sikh', 'Hindu', 'Hindu', 'Hindu', 'Hindu'];
        $cities      = ['Mumbai', 'Delhi', 'Pune', 'Bangalore', 'Chennai', 'Hyderabad', 'Kolkata', 'Ahmedabad'];
        $states      = ['Maharashtra', 'Delhi', 'Maharashtra', 'Karnataka', 'Tamil Nadu', 'Telangana', 'West Bengal', 'Gujarat'];

        $maleIdx   = 0;
        $femaleIdx = 0;
        $parentIdx = 1;
        $admYear   = 2024;

        foreach ($classes as $cls) {
            $sections = $cls->sections;

            foreach ($sections as $section) {
                // 6 students per section: 3 male, 3 female
                for ($s = 0; $s < 6; $s++) {
                    $isFemale   = $s >= 3;
                    $studentName = $isFemale ? $femaleNames[$femaleIdx++] : $maleNames[$maleIdx++];
                    $gender     = $isFemale ? 'female' : 'male';
                    $bIdx       = ($maleIdx + $femaleIdx) % 8;
                    $rollNum    = str_pad($cls->numeric_name, 2, '0', STR_PAD_LEFT) . $section->name . str_pad($s + 1, 2, '0', STR_PAD_LEFT);

                    // DOB: student age ~ 10 + class number
                    $age    = 10 + $cls->numeric_name - 6;
                    $dobYear = 2024 - $age;
                    $dob    = $dobYear . '-' . str_pad(rand(1, 12), 2, '0', STR_PAD_LEFT) . '-' . str_pad(rand(1, 28), 2, '0', STR_PAD_LEFT);

                    // Student user
                    $emailSlug = strtolower(str_replace(' ', '.', $studentName));
                    $user = User::create([
                        'name'              => $studentName,
                        'email'             => $emailSlug . '@student.school.com',
                        'password'          => Hash::make('password'),
                        'phone'             => '98765' . str_pad($maleIdx + $femaleIdx + 100, 5, '0', STR_PAD_LEFT),
                        'status'            => 'active',
                        'user_type'         => 'student',
                        'email_verified_at' => now(),
                    ]);
                    $user->assignRole('student');

                    $admNumber = 'ADM' . $admYear . str_pad($maleIdx + $femaleIdx, 4, '0', STR_PAD_LEFT);

                    $student = Student::create([
                        'user_id'          => $user->id,
                        'academic_year_id' => $year->id,
                        'class_id'         => $cls->id,
                        'section_id'       => $section->id,
                        'house_id'         => $houses[($maleIdx + $femaleIdx) % count($houses)],
                        'admission_number' => $admNumber,
                        'roll_number'      => $rollNum,
                        'admission_date'   => $admYear . '-04-01',
                        'date_of_birth'    => $dob,
                        'gender'           => $gender,
                        'blood_group'      => $bloodGroups[$bIdx],
                        'religion'         => $religions[$bIdx],
                        'nationality'      => 'Indian',
                        'city'             => $cities[$bIdx],
                        'state'            => $states[$bIdx],
                        'pincode'          => '400' . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT),
                        'address'          => rand(1, 99) . ', ' . ['MG Road', 'Park Street', 'Civil Lines', 'Gandhi Nagar', 'Sector ' . rand(1, 20)][rand(0, 4)],
                        'status'           => 'active',
                    ]);

                    // Create parent user + profile
                    $fatherName = ($isFemale ? $femaleNames[max(0, $femaleIdx - 2)] : $maleNames[max(0, $maleIdx - 2)]);
                    $fatherFirst = explode(' ', $studentName)[1] ?? 'Kumar';
                    $parentEmail = 'parent.' . $emailSlug . '@school.com';

                    $parentUser = User::create([
                        'name'              => 'Mr. ' . $fatherFirst . ' (Parent)',
                        'email'             => $parentEmail,
                        'password'          => Hash::make('password'),
                        'phone'             => '97755' . str_pad($parentIdx, 5, '0', STR_PAD_LEFT),
                        'status'            => 'active',
                        'user_type'         => 'parent',
                        'email_verified_at' => now(),
                    ]);
                    $parentUser->assignRole('parent');

                    ParentProfile::create([
                        'user_id'            => $parentUser->id,
                        'father_name'        => 'Mr. ' . $fatherFirst,
                        'father_phone'       => '97755' . str_pad($parentIdx, 5, '0', STR_PAD_LEFT),
                        'father_occupation'  => ['Business', 'Government Service', 'Private Job', 'Doctor', 'Engineer', 'Lawyer'][rand(0, 5)],
                        'mother_name'        => 'Mrs. ' . $fatherFirst,
                        'mother_phone'       => '97766' . str_pad($parentIdx, 5, '0', STR_PAD_LEFT),
                        'mother_occupation'  => ['Homemaker', 'Teacher', 'Doctor', 'Business', 'Private Job'][rand(0, 4)],
                        'annual_income'      => ['3-5 Lakhs', '5-8 Lakhs', '8-12 Lakhs', '12-20 Lakhs', '20+ Lakhs'][rand(0, 4)],
                        'city'               => $cities[$bIdx],
                        'state'              => $states[$bIdx],
                        'pincode'            => '400' . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT),
                    ]);

                    // Link parent to student
                    DB::table('student_parents')->insert([
                        'student_id' => $student->id,
                        'parent_id'  => $parentUser->id,
                        'relation'   => 'father',
                        'is_primary' => true,
                    ]);

                    $parentIdx++;
                }
            }
        }
    }
}
