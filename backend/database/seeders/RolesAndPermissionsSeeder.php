<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // Dashboard
            'dashboard.view',

            // Academic Years
            'academic_years.view', 'academic_years.create', 'academic_years.edit', 'academic_years.delete',

            // Classes
            'classes.view', 'classes.create', 'classes.edit', 'classes.delete',

            // Sections
            'sections.view', 'sections.create', 'sections.edit', 'sections.delete',

            // Subjects
            'subjects.view', 'subjects.create', 'subjects.edit', 'subjects.delete',

            // Students
            'students.view', 'students.create', 'students.edit', 'students.delete',
            'students.import', 'students.export', 'students.promote',

            // Parents
            'parents.view', 'parents.create', 'parents.edit', 'parents.delete',

            // Teachers
            'teachers.view', 'teachers.create', 'teachers.edit', 'teachers.delete',

            // Staff
            'staff.view', 'staff.create', 'staff.edit', 'staff.delete',

            // Timetable
            'timetable.view', 'timetable.create', 'timetable.edit', 'timetable.delete',

            // Attendance
            'attendance.view', 'attendance.mark', 'attendance.edit', 'attendance.report',

            // Homework
            'homework.view', 'homework.create', 'homework.edit', 'homework.delete', 'homework.evaluate',

            // Examinations
            'exams.view', 'exams.create', 'exams.edit', 'exams.delete',
            'exam_marks.view', 'exam_marks.enter', 'exam_marks.edit',
            'results.view', 'results.publish',

            // Fees
            'fees.view', 'fees.create', 'fees.edit', 'fees.delete',
            'fee_payments.view', 'fee_payments.create',
            'fee_discounts.view', 'fee_discounts.create', 'fee_discounts.approve',

            // Library
            'library.view', 'library.create', 'library.edit', 'library.delete',
            'book_issues.view', 'book_issues.create', 'book_issues.return',

            // Transport
            'transport.view', 'transport.create', 'transport.edit', 'transport.delete',

            // Hostel
            'hostel.view', 'hostel.create', 'hostel.edit', 'hostel.delete',

            // Inventory
            'inventory.view', 'inventory.create', 'inventory.edit', 'inventory.delete',

            // Events & Notices
            'events.view', 'events.create', 'events.edit', 'events.delete',
            'notices.view', 'notices.create', 'notices.edit', 'notices.delete',

            // Leave Management
            'leaves.view', 'leaves.apply', 'leaves.approve', 'leaves.reject',

            // Payroll
            'payroll.view', 'payroll.create', 'payroll.process', 'payroll.delete',

            // Accounting
            'accounting.view', 'accounting.create', 'accounting.edit', 'accounting.delete',

            // Certificates
            'certificates.view', 'certificates.create', 'certificates.delete',

            // Reports
            'reports.view', 'reports.export',

            // Settings
            'settings.view', 'settings.edit',

            // RBAC
            'roles.view', 'roles.create', 'roles.edit', 'roles.delete',
            'permissions.view', 'permissions.assign',

            // Activity / Audit Logs
            'activity_logs.view',

            // Communication
            'communication.view', 'communication.send',

            // Documents
            'documents.view', 'documents.create', 'documents.delete',

            // ID Cards
            'id_cards.view',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $roles = [
            'super_admin' => $permissions,
            'admin' => array_filter($permissions, fn($p) => ! in_array($p, ['roles.delete', 'permissions.assign'])),
            'principal' => [
                'dashboard.view',
                'academic_years.view', 'classes.view', 'sections.view', 'subjects.view',
                'students.view', 'students.export', 'students.promote',
                'teachers.view', 'staff.view', 'parents.view',
                'timetable.view', 'attendance.view', 'attendance.report',
                'homework.view', 'exams.view', 'exam_marks.view', 'results.view', 'results.publish',
                'fees.view', 'fee_payments.view', 'fee_discounts.view', 'fee_discounts.approve',
                'library.view', 'transport.view', 'hostel.view',
                'events.view', 'events.create', 'events.edit',
                'notices.view', 'notices.create', 'notices.edit',
                'leaves.view', 'leaves.approve', 'leaves.reject',
                'payroll.view', 'accounting.view',
                'certificates.view', 'reports.view', 'reports.export',
                'settings.view',
            ],
            'vice_principal' => [
                'dashboard.view',
                'classes.view', 'sections.view', 'subjects.view',
                'students.view', 'teachers.view', 'staff.view', 'parents.view',
                'timetable.view', 'attendance.view', 'attendance.report',
                'homework.view', 'exams.view', 'exam_marks.view', 'results.view',
                'fees.view', 'fee_payments.view',
                'library.view', 'transport.view', 'hostel.view',
                'events.view', 'notices.view',
                'leaves.view', 'leaves.approve',
                'reports.view', 'reports.export',
            ],
            'teacher' => [
                'dashboard.view',
                'students.view', 'parents.view',
                'timetable.view', 'attendance.mark', 'attendance.view',
                'homework.view', 'homework.create', 'homework.edit', 'homework.delete', 'homework.evaluate',
                'exams.view', 'exam_marks.view', 'exam_marks.enter', 'exam_marks.edit',
                'results.view',
                'events.view', 'notices.view',
                'leaves.apply', 'leaves.view',
            ],
            'class_teacher' => [
                'dashboard.view',
                'students.view', 'parents.view',
                'timetable.view', 'attendance.mark', 'attendance.view', 'attendance.report',
                'homework.view', 'homework.create', 'homework.edit', 'homework.evaluate',
                'exams.view', 'exam_marks.view', 'exam_marks.enter',
                'results.view',
                'events.view', 'notices.view',
                'leaves.apply', 'leaves.view',
            ],
            'student' => [
                'dashboard.view',
                'timetable.view', 'attendance.view',
                'homework.view', 'exams.view', 'results.view',
                'fees.view', 'fee_payments.view',
                'library.view',
                'events.view', 'notices.view',
                'leaves.apply',
            ],
            'parent' => [
                'dashboard.view',
                'students.view', 'attendance.view',
                'homework.view', 'exams.view', 'results.view',
                'fees.view', 'fee_payments.view',
                'events.view', 'notices.view',
            ],
            'accountant' => [
                'dashboard.view',
                'fees.view', 'fees.create', 'fees.edit',
                'fee_payments.view', 'fee_payments.create',
                'fee_discounts.view', 'fee_discounts.create',
                'payroll.view', 'payroll.create', 'payroll.process',
                'accounting.view', 'accounting.create', 'accounting.edit',
                'reports.view', 'reports.export',
            ],
            'librarian' => [
                'dashboard.view',
                'students.view', 'teachers.view',
                'library.view', 'library.create', 'library.edit', 'library.delete',
                'book_issues.view', 'book_issues.create', 'book_issues.return',
            ],
            'receptionist' => [
                'dashboard.view',
                'students.view', 'parents.view', 'teachers.view', 'staff.view',
                'events.view', 'notices.view',
            ],
            'transport_manager' => [
                'dashboard.view',
                'students.view',
                'transport.view', 'transport.create', 'transport.edit', 'transport.delete',
            ],
            'staff' => [
                'dashboard.view',
                'events.view', 'notices.view',
                'leaves.apply', 'leaves.view',
            ],
        ];

        foreach ($roles as $roleName => $rolePermissions) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions(array_values(array_filter($rolePermissions)));
        }
    }
}
