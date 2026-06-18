<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            // System setup (runs first — roles, permissions, admin accounts, settings)
            RolesAndPermissionsSeeder::class,
            AdminUserSeeder::class,
            SchoolSettingsSeeder::class,

            // Academic structure
            AcademicDataSeeder::class,

            // People
            TeacherSeeder::class,
            StudentSeeder::class,

            // Learning data
            AttendanceSeeder::class,
            ExaminationSeeder::class,

            // Finance
            FeeSeeder::class,

            // Communications
            EventNoticeSeeder::class,

            // HR
            LeaveSeeder::class,
        ]);
    }
}
