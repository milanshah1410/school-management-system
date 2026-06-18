<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@school.com'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
                'phone' => '9999999999',
                'status' => 'active',
                'user_type' => 'super_admin',
                'email_verified_at' => now(),
            ]
        );
        $superAdmin->assignRole('super_admin');

        $admin = User::firstOrCreate(
            ['email' => 'admin@school.com'],
            [
                'name' => 'School Admin',
                'password' => Hash::make('password'),
                'phone' => '9999999998',
                'status' => 'active',
                'user_type' => 'admin',
                'email_verified_at' => now(),
            ]
        );
        $admin->assignRole('admin');

        $principal = User::firstOrCreate(
            ['email' => 'principal@school.com'],
            [
                'name' => 'Principal',
                'password' => Hash::make('password'),
                'phone' => '9999999997',
                'status' => 'active',
                'user_type' => 'principal',
                'email_verified_at' => now(),
            ]
        );
        $principal->assignRole('principal');
    }
}
