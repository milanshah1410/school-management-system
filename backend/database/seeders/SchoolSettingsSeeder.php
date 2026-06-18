<?php

namespace Database\Seeders;

use App\Models\SchoolSetting;
use Illuminate\Database\Seeder;

class SchoolSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['key' => 'school_name', 'value' => 'Greenwood International School', 'type' => 'string', 'group' => 'general'],
            ['key' => 'school_tagline', 'value' => 'Excellence in Education', 'type' => 'string', 'group' => 'general'],
            ['key' => 'school_email', 'value' => 'info@greenwood.edu', 'type' => 'string', 'group' => 'general'],
            ['key' => 'school_phone', 'value' => '+91 9876543210', 'type' => 'string', 'group' => 'general'],
            ['key' => 'school_address', 'value' => '123, Education Street, Knowledge City', 'type' => 'string', 'group' => 'general'],
            ['key' => 'school_city', 'value' => 'Mumbai', 'type' => 'string', 'group' => 'general'],
            ['key' => 'school_state', 'value' => 'Maharashtra', 'type' => 'string', 'group' => 'general'],
            ['key' => 'school_country', 'value' => 'India', 'type' => 'string', 'group' => 'general'],
            ['key' => 'school_pincode', 'value' => '400001', 'type' => 'string', 'group' => 'general'],
            ['key' => 'school_website', 'value' => 'https://greenwood.edu', 'type' => 'string', 'group' => 'general'],
            ['key' => 'academic_year_start_month', 'value' => '6', 'type' => 'integer', 'group' => 'academic'],
            ['key' => 'working_days_per_week', 'value' => '6', 'type' => 'integer', 'group' => 'academic'],
            ['key' => 'attendance_time', 'value' => '09:00', 'type' => 'string', 'group' => 'academic'],
            ['key' => 'currency_symbol', 'value' => '₹', 'type' => 'string', 'group' => 'finance'],
            ['key' => 'currency_code', 'value' => 'INR', 'type' => 'string', 'group' => 'finance'],
            ['key' => 'library_fine_per_day', 'value' => '5', 'type' => 'integer', 'group' => 'library'],
            ['key' => 'max_book_issue_days', 'value' => '14', 'type' => 'integer', 'group' => 'library'],
            ['key' => 'date_format', 'value' => 'DD/MM/YYYY', 'type' => 'string', 'group' => 'general'],
            ['key' => 'time_format', 'value' => '12', 'type' => 'string', 'group' => 'general'],
            ['key' => 'timezone', 'value' => 'Asia/Kolkata', 'type' => 'string', 'group' => 'general'],
        ];

        foreach ($settings as $setting) {
            SchoolSetting::firstOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
