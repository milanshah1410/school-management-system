<?php

namespace Database\Seeders;

use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;

class LeaveSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::whereHas('roles', fn($q) => $q->where('name', 'super_admin'))->first();

        // ── Leave Types ───────────────────────────────────────────────
        $casual  = LeaveType::create(['name' => 'Casual Leave',    'allowed_days_per_year' => 12, 'is_paid' => true,  'description' => 'Casual leave for personal work',    'applies_to' => 'all',     'status' => 'active']);
        $sick    = LeaveType::create(['name' => 'Sick Leave',      'allowed_days_per_year' => 10, 'is_paid' => true,  'description' => 'Leave for medical reasons',          'applies_to' => 'all',     'status' => 'active']);
        $earned  = LeaveType::create(['name' => 'Earned Leave',    'allowed_days_per_year' => 15, 'is_paid' => true,  'description' => 'Earned/privilege leave',             'applies_to' => 'teacher', 'status' => 'active']);
        $maternity = LeaveType::create(['name' => 'Maternity Leave', 'allowed_days_per_year' => 90, 'is_paid' => true, 'description' => 'Maternity leave for female staff', 'applies_to' => 'all',    'status' => 'active']);
        $halfDay = LeaveType::create(['name' => 'Half Day Leave',  'allowed_days_per_year' => 10, 'is_paid' => true,  'description' => 'Half day absence leave',             'applies_to' => 'all',     'status' => 'active']);
        $unpaid  = LeaveType::create(['name' => 'Leave Without Pay','allowed_days_per_year' => 30, 'is_paid' => false, 'description' => 'Leave without salary',              'applies_to' => 'all',     'status' => 'active']);

        // ── Sample Leave Applications for Teachers ─────────────────────
        $teachers = Teacher::with('user')->get();
        if ($teachers->isEmpty()) return;

        $applications = [
            [
                'from_date'   => '2024-08-12',
                'to_date'     => '2024-08-13',
                'total_days'  => 2,
                'reason'      => 'Medical emergency — fever and viral infection',
                'leave_type'  => $sick,
                'status'      => 'approved',
            ],
            [
                'from_date'   => '2024-09-20',
                'to_date'     => '2024-09-20',
                'total_days'  => 1,
                'reason'      => 'Personal work — bank appointment',
                'leave_type'  => $casual,
                'status'      => 'approved',
            ],
            [
                'from_date'   => '2024-10-07',
                'to_date'     => '2024-10-09',
                'total_days'  => 3,
                'reason'      => 'Family function — sister\'s wedding ceremony',
                'leave_type'  => $casual,
                'status'      => 'approved',
            ],
            [
                'from_date'   => '2024-11-05',
                'to_date'     => '2024-11-05',
                'total_days'  => 1,
                'reason'      => 'Medical checkup appointment',
                'leave_type'  => $sick,
                'status'      => 'approved',
            ],
            [
                'from_date'   => '2024-12-23',
                'to_date'     => '2024-12-24',
                'total_days'  => 2,
                'reason'      => 'Travelling home for Christmas',
                'leave_type'  => $casual,
                'status'      => 'approved',
            ],
            [
                'from_date'   => '2025-01-10',
                'to_date'     => '2025-01-10',
                'total_days'  => 1,
                'reason'      => 'Attending school workshop in another branch',
                'leave_type'  => $earned,
                'status'      => 'pending',
            ],
            [
                'from_date'   => '2025-02-05',
                'to_date'     => '2025-02-07',
                'total_days'  => 3,
                'reason'      => 'Higher education seminar and workshop',
                'leave_type'  => $earned,
                'status'      => 'pending',
            ],
            [
                'from_date'   => '2024-07-22',
                'to_date'     => '2024-07-22',
                'total_days'  => 1,
                'reason'      => 'Half day for doctor visit',
                'leave_type'  => $halfDay,
                'status'      => 'approved',
                'period'      => 'half_day_morning',
            ],
            [
                'from_date'   => '2024-09-15',
                'to_date'     => '2024-09-15',
                'total_days'  => 1,
                'reason'      => 'Rejected — no prior notice given',
                'leave_type'  => $casual,
                'status'      => 'rejected',
                'approval_remarks' => 'Leave rejected due to insufficient prior notice',
            ],
            [
                'from_date'   => '2025-01-20',
                'to_date'     => '2025-01-20',
                'total_days'  => 1,
                'reason'      => 'Attending parent-teacher committee meeting',
                'leave_type'  => $casual,
                'status'      => 'pending',
            ],
        ];

        foreach ($applications as $i => $app) {
            $teacher = $teachers[$i % $teachers->count()];

            LeaveApplication::create([
                'user_id'          => $teacher->user_id,
                'leave_type_id'    => $app['leave_type']->id,
                'from_date'        => $app['from_date'],
                'to_date'          => $app['to_date'],
                'total_days'       => $app['total_days'],
                'leave_period'     => $app['period'] ?? 'full_day',
                'reason'           => $app['reason'],
                'status'           => $app['status'],
                'approved_by'      => in_array($app['status'], ['approved', 'rejected']) ? $admin?->id : null,
                'approval_remarks' => $app['approval_remarks'] ?? null,
                'approved_at'      => in_array($app['status'], ['approved', 'rejected']) ? now()->subDays(rand(1, 30)) : null,
            ]);
        }
    }
}
