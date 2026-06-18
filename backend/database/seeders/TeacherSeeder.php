<?php

namespace Database\Seeders;

use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TeacherSeeder extends Seeder
{
    public function run(): void
    {
        $teachers = [
            ['name' => 'Rajesh Kumar',    'email' => 'rajesh.kumar@school.com',    'gender' => 'male',   'specialization' => 'Mathematics',    'qualification' => 'M.Sc. Mathematics',  'experience_years' => 12, 'basic_salary' => 45000],
            ['name' => 'Priya Sharma',    'email' => 'priya.sharma@school.com',    'gender' => 'female', 'specialization' => 'Science',         'qualification' => 'M.Sc. Physics',      'experience_years' => 8,  'basic_salary' => 40000],
            ['name' => 'Amit Singh',      'email' => 'amit.singh@school.com',      'gender' => 'male',   'specialization' => 'English',         'qualification' => 'M.A. English',       'experience_years' => 10, 'basic_salary' => 38000],
            ['name' => 'Sunita Patel',    'email' => 'sunita.patel@school.com',    'gender' => 'female', 'specialization' => 'Social Studies',  'qualification' => 'M.A. History',       'experience_years' => 7,  'basic_salary' => 36000],
            ['name' => 'Vikram Mehta',    'email' => 'vikram.mehta@school.com',    'gender' => 'male',   'specialization' => 'Hindi',           'qualification' => 'M.A. Hindi',         'experience_years' => 15, 'basic_salary' => 42000],
            ['name' => 'Meera Joshi',     'email' => 'meera.joshi@school.com',     'gender' => 'female', 'specialization' => 'Computer Science','qualification' => 'M.Tech CSE',         'experience_years' => 5,  'basic_salary' => 35000],
            ['name' => 'Deepak Verma',    'email' => 'deepak.verma@school.com',    'gender' => 'male',   'specialization' => 'Mathematics',    'qualification' => 'B.Ed., M.Sc. Maths', 'experience_years' => 9,  'basic_salary' => 38000],
            ['name' => 'Kavita Rao',      'email' => 'kavita.rao@school.com',      'gender' => 'female', 'specialization' => 'Science',         'qualification' => 'M.Sc. Chemistry',    'experience_years' => 6,  'basic_salary' => 36000],
            ['name' => 'Suresh Nair',     'email' => 'suresh.nair@school.com',     'gender' => 'male',   'specialization' => 'English',         'qualification' => 'M.A. English Lit.',  'experience_years' => 11, 'basic_salary' => 40000],
            ['name' => 'Anita Gupta',     'email' => 'anita.gupta@school.com',     'gender' => 'female', 'specialization' => 'Social Studies',  'qualification' => 'M.A. Geography',     'experience_years' => 4,  'basic_salary' => 33000],
        ];

        $phones = ['9876543210', '9876543211', '9876543212', '9876543213', '9876543214', '9876543215', '9876543216', '9876543217', '9876543218', '9876543219'];
        $dobs = ['1985-03-15', '1988-07-22', '1982-11-10', '1990-04-05', '1978-09-18', '1993-01-30', '1984-06-25', '1991-12-08', '1981-05-14', '1995-03-20'];
        $year = date('Y');

        foreach ($teachers as $i => $data) {
            $user = User::create([
                'name'               => $data['name'],
                'email'              => $data['email'],
                'password'           => Hash::make('password'),
                'phone'              => $phones[$i],
                'status'             => 'active',
                'user_type'          => 'teacher',
                'email_verified_at'  => now(),
            ]);
            $user->assignRole('teacher');

            Teacher::create([
                'user_id'          => $user->id,
                'employee_code'    => 'TCH' . $year . str_pad($i + 1, 4, '0', STR_PAD_LEFT),
                'joining_date'     => '2020-06-01',
                'date_of_birth'    => $dobs[$i],
                'gender'           => $data['gender'],
                'blood_group'      => ['A+', 'B+', 'O+', 'AB+', 'A-', 'B-', 'O-', 'AB+', 'A+', 'B+'][$i],
                'nationality'      => 'Indian',
                'city'             => 'Mumbai',
                'state'            => 'Maharashtra',
                'qualification'    => $data['qualification'],
                'experience_years' => $data['experience_years'],
                'specialization'   => $data['specialization'],
                'basic_salary'     => $data['basic_salary'],
                'status'           => 'active',
            ]);
        }
    }
}
