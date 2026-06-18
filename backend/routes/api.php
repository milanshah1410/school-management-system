<?php

use App\Http\Controllers\Api\V1\AcademicYearController;
use App\Http\Controllers\Api\V1\TeacherPortalController;
use App\Http\Controllers\Api\V1\StudentPortalController;
use App\Http\Controllers\Api\V1\ParentPortalController;
use App\Http\Controllers\Api\V1\AttendanceController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ClassController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\AccountingController;
use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\CertificateController;
use App\Http\Controllers\Api\V1\CommunicationController;
use App\Http\Controllers\Api\V1\DocumentController;
use App\Http\Controllers\Api\V1\IDCardController;
use App\Http\Controllers\Api\V1\ParentController;
use App\Http\Controllers\Api\V1\StaffController;
use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\ExaminationController;
use App\Http\Controllers\Api\V1\FeeController;
use App\Http\Controllers\Api\V1\HomeworkController;
use App\Http\Controllers\Api\V1\HostelController;
use App\Http\Controllers\Api\V1\InventoryController;
use App\Http\Controllers\Api\V1\LeaveController;
use App\Http\Controllers\Api\V1\LibraryController;
use App\Http\Controllers\Api\V1\NoticeController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\PayrollController;
use App\Http\Controllers\Api\V1\RbacController;
use App\Http\Controllers\Api\V1\ReportsController;
use App\Http\Controllers\Api\V1\SettingsController;
use App\Http\Controllers\Api\V1\StudentController;
use App\Http\Controllers\Api\V1\SubjectController;
use App\Http\Controllers\Api\V1\TeacherController;
use App\Http\Controllers\Api\V1\TimetableController;
use App\Http\Controllers\Api\V1\TransportController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // Auth - public endpoints
    Route::post('/auth/login', [AuthController::class, 'login']);

    // Authenticated routes
    Route::middleware('auth:sanctum')->group(function () {

        // Auth management
        Route::prefix('auth')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/me', [AuthController::class, 'me']);
            Route::put('/profile', [AuthController::class, 'updateProfile']);
            Route::post('/change-password', [AuthController::class, 'changePassword']);
            Route::post('/refresh', [AuthController::class, 'refreshToken']);
            Route::get('/login-history', [AuthController::class, 'loginHistory']);
        });

        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index']);

        // Academic Years
        Route::apiResource('/academic-years', AcademicYearController::class);
        Route::patch('/academic-years/{id}/set-current', [AcademicYearController::class, 'setCurrent']);
        Route::get('/academic-years/{id}/terms', [AcademicYearController::class, 'terms']);

        // Classes & Sections
        Route::apiResource('/classes', ClassController::class);
        Route::get('/classes/{id}/sections', [ClassController::class, 'sections']);
        Route::post('/classes/{id}/sections', [ClassController::class, 'storeSection']);

        // Subjects
        Route::get('/subject-groups', [SubjectController::class, 'groups']);
        Route::apiResource('/subjects', SubjectController::class);

        // Students
        Route::get('/students/export', [StudentController::class, 'export']);
        Route::post('/students/promote', [StudentController::class, 'promote']);
        Route::apiResource('/students', StudentController::class);

        // Teachers
        Route::apiResource('/teachers', TeacherController::class);

        // Attendance
        Route::prefix('/attendance')->group(function () {
            Route::post('/students', [AttendanceController::class, 'markStudents']);
            Route::get('/students', [AttendanceController::class, 'getStudentAttendance']);
            Route::get('/students/monthly-report', [AttendanceController::class, 'studentMonthlyReport']);
            Route::post('/teachers', [AttendanceController::class, 'markTeacherAttendance']);
            Route::post('/staff', [AttendanceController::class, 'markStaffAttendance']);
            Route::get('/staff', [AttendanceController::class, 'getStaffAttendance']);
            Route::get('/staff/monthly-report', [AttendanceController::class, 'staffMonthlyReport']);
        });

        // Examinations
        Route::get('/exam-types', [ExaminationController::class, 'examTypes']);
        Route::post('/exam-types', [ExaminationController::class, 'storeExamType']);
        Route::delete('/exam-types/{id}', [ExaminationController::class, 'destroyExamType']);
        Route::apiResource('/exams', ExaminationController::class);
        Route::post('/exams/{id}/schedules', [ExaminationController::class, 'storeSchedule']);
        Route::post('/exams/{id}/marks', [ExaminationController::class, 'enterMarks']);
        Route::get('/results/student', [ExaminationController::class, 'studentResult']);

        // Fees
        Route::prefix('/fees')->group(function () {
            Route::get('/categories', [FeeController::class, 'categories']);
            Route::post('/categories', [FeeController::class, 'storeCategory']);
            Route::delete('/categories/{id}', [FeeController::class, 'destroyCategory']);
            Route::get('/structures', [FeeController::class, 'structures']);
            Route::post('/structures', [FeeController::class, 'storeStructure']);
            Route::get('/student-fees', [FeeController::class, 'studentFees']);
            Route::post('/student-fees/{id}/pay', [FeeController::class, 'recordPayment']);
            Route::get('/outstanding', [FeeController::class, 'outstandingReport']);
        });

        // Notices
        Route::apiResource('/notices', NoticeController::class);

        // Timetable
        Route::get('/timetable/periods', [TimetableController::class, 'periods']);
        Route::post('/timetable/periods', [TimetableController::class, 'storePeriod']);
        Route::put('/timetable/periods/{id}', [TimetableController::class, 'updatePeriod']);
        Route::delete('/timetable/periods/{id}', [TimetableController::class, 'destroyPeriod']);
        Route::get('/timetable', [TimetableController::class, 'index']);
        Route::post('/timetable', [TimetableController::class, 'store']);
        Route::delete('/timetable/{id}', [TimetableController::class, 'destroy']);

        // Library
        Route::get('/library/stats', [LibraryController::class, 'stats']);
        Route::get('/library/categories', [LibraryController::class, 'categories']);
        Route::post('/library/categories', [LibraryController::class, 'storeCategory']);
        Route::delete('/library/categories/{id}', [LibraryController::class, 'destroyCategory']);
        Route::get('/library/authors', [LibraryController::class, 'authors']);
        Route::post('/library/authors', [LibraryController::class, 'storeAuthor']);
        Route::apiResource('/library/books', LibraryController::class, ['only' => ['index', 'store', 'show', 'update', 'destroy']]);
        Route::get('/library/issues', [LibraryController::class, 'issues']);
        Route::post('/library/issues', [LibraryController::class, 'issueBook']);
        Route::post('/library/issues/{id}/return', [LibraryController::class, 'returnBook']);

        // Transport
        Route::get('/transport/stats', [TransportController::class, 'stats']);
        Route::get('/transport/routes', [TransportController::class, 'routes']);
        Route::post('/transport/routes', [TransportController::class, 'storeRoute']);
        Route::put('/transport/routes/{id}', [TransportController::class, 'updateRoute']);
        Route::delete('/transport/routes/{id}', [TransportController::class, 'destroyRoute']);
        Route::get('/transport/vehicles', [TransportController::class, 'vehicles']);
        Route::post('/transport/vehicles', [TransportController::class, 'storeVehicle']);
        Route::put('/transport/vehicles/{id}', [TransportController::class, 'updateVehicle']);
        Route::delete('/transport/vehicles/{id}', [TransportController::class, 'destroyVehicle']);
        Route::get('/transport/drivers', [TransportController::class, 'drivers']);
        Route::post('/transport/drivers', [TransportController::class, 'storeDriver']);
        Route::put('/transport/drivers/{id}', [TransportController::class, 'updateDriver']);
        Route::delete('/transport/drivers/{id}', [TransportController::class, 'destroyDriver']);
        Route::get('/transport/pickup-points', [TransportController::class, 'pickupPoints']);
        Route::post('/transport/pickup-points', [TransportController::class, 'storePickupPoint']);
        Route::put('/transport/pickup-points/{id}', [TransportController::class, 'updatePickupPoint']);
        Route::delete('/transport/pickup-points/{id}', [TransportController::class, 'destroyPickupPoint']);
        Route::get('/transport/student-allocations', [TransportController::class, 'studentAllocations']);
        Route::post('/transport/student-allocations', [TransportController::class, 'allocateStudent']);
        Route::delete('/transport/student-allocations/{studentId}', [TransportController::class, 'deallocateStudent']);

        // Events & Calendar
        Route::get('/events/calendar', [EventController::class, 'calendar']);
        Route::get('/events/holidays', [EventController::class, 'holidays']);
        Route::post('/events/holidays', [EventController::class, 'storeHoliday']);
        Route::delete('/events/holidays/{id}', [EventController::class, 'destroyHoliday']);
        Route::apiResource('/events', EventController::class, ['only' => ['index', 'store', 'update', 'destroy']]);

        // Leave Management
        Route::get('/leave/stats', [LeaveController::class, 'stats']);
        Route::get('/leave/types', [LeaveController::class, 'leaveTypes']);
        Route::post('/leave/types', [LeaveController::class, 'storeLeaveType']);
        Route::delete('/leave/types/{id}', [LeaveController::class, 'destroyLeaveType']);
        Route::get('/leave/applications', [LeaveController::class, 'index']);
        Route::post('/leave/applications', [LeaveController::class, 'store']);
        Route::patch('/leave/applications/{id}/approve', [LeaveController::class, 'approve']);
        Route::patch('/leave/applications/{id}/reject', [LeaveController::class, 'reject']);
        Route::delete('/leave/applications/{id}', [LeaveController::class, 'destroy']);

        // Homework
        Route::get('/homework/stats', [HomeworkController::class, 'stats']);
        Route::get('/homework/{id}/submissions', [HomeworkController::class, 'submissions']);
        Route::apiResource('/homework', HomeworkController::class, ['only' => ['index', 'store', 'show', 'update', 'destroy']]);

        // Reports
        Route::get('/reports/attendance', [ReportsController::class, 'attendance']);
        Route::get('/reports/fee-collection', [ReportsController::class, 'feeCollection']);
        Route::get('/reports/exam-results', [ReportsController::class, 'examResults']);
        Route::get('/reports/students', [ReportsController::class, 'students']);
        Route::get('/reports/teacher-attendance', [ReportsController::class, 'teacherAttendance']);

        // Hostel
        Route::get('/hostel/stats', [HostelController::class, 'stats']);
        Route::get('/hostel/rooms', [HostelController::class, 'rooms']);
        Route::post('/hostel/rooms', [HostelController::class, 'storeRoom']);
        Route::put('/hostel/rooms/{id}', [HostelController::class, 'updateRoom']);
        Route::delete('/hostel/rooms/{id}', [HostelController::class, 'destroyRoom']);
        Route::get('/hostel/allocations', [HostelController::class, 'allocations']);
        Route::post('/hostel/allocations', [HostelController::class, 'allocate']);
        Route::patch('/hostel/allocations/{id}/deallocate', [HostelController::class, 'deallocate']);
        Route::apiResource('/hostel', HostelController::class, ['only' => ['index', 'store', 'update', 'destroy']]);

        // Payroll
        Route::get('/payroll/stats', [PayrollController::class, 'stats']);
        Route::get('/payroll/structures', [PayrollController::class, 'structures']);
        Route::post('/payroll/structures', [PayrollController::class, 'storeStructure']);
        Route::delete('/payroll/structures/{id}', [PayrollController::class, 'destroyStructure']);
        Route::post('/payroll/generate', [PayrollController::class, 'generate']);
        Route::patch('/payroll/{id}/approve', [PayrollController::class, 'approve']);
        Route::patch('/payroll/{id}/mark-paid', [PayrollController::class, 'markPaid']);
        Route::get('/payroll', [PayrollController::class, 'index']);

        // Accounting
        Route::get('/accounting/summary', [AccountingController::class, 'summary']);
        Route::get('/accounting/income-categories', [AccountingController::class, 'incomeCategories']);
        Route::post('/accounting/income-categories', [AccountingController::class, 'storeIncomeCategory']);
        Route::get('/accounting/incomes', [AccountingController::class, 'incomes']);
        Route::post('/accounting/incomes', [AccountingController::class, 'storeIncome']);
        Route::put('/accounting/incomes/{id}', [AccountingController::class, 'updateIncome']);
        Route::delete('/accounting/incomes/{id}', [AccountingController::class, 'destroyIncome']);
        Route::get('/accounting/expense-categories', [AccountingController::class, 'expenseCategories']);
        Route::post('/accounting/expense-categories', [AccountingController::class, 'storeExpenseCategory']);
        Route::get('/accounting/expenses', [AccountingController::class, 'expenses']);
        Route::post('/accounting/expenses', [AccountingController::class, 'storeExpense']);
        Route::put('/accounting/expenses/{id}', [AccountingController::class, 'updateExpense']);
        Route::delete('/accounting/expenses/{id}', [AccountingController::class, 'destroyExpense']);

        // Certificates
        Route::get('/certificates/stats', [CertificateController::class, 'stats']);
        Route::get('/certificates', [CertificateController::class, 'index']);
        Route::post('/certificates', [CertificateController::class, 'store']);
        Route::get('/certificates/{id}', [CertificateController::class, 'show']);
        Route::delete('/certificates/{id}', [CertificateController::class, 'destroy']);

        // Inventory
        Route::get('/inventory/stats', [InventoryController::class, 'stats']);
        Route::get('/inventory/categories', [InventoryController::class, 'categories']);
        Route::post('/inventory/categories', [InventoryController::class, 'storeCategory']);
        Route::delete('/inventory/categories/{id}', [InventoryController::class, 'destroyCategory']);
        Route::get('/inventory/vendors', [InventoryController::class, 'vendors']);
        Route::post('/inventory/vendors', [InventoryController::class, 'storeVendor']);
        Route::put('/inventory/vendors/{id}', [InventoryController::class, 'updateVendor']);
        Route::delete('/inventory/vendors/{id}', [InventoryController::class, 'destroyVendor']);
        Route::get('/inventory/products', [InventoryController::class, 'products']);
        Route::post('/inventory/products', [InventoryController::class, 'storeProduct']);
        Route::put('/inventory/products/{id}', [InventoryController::class, 'updateProduct']);
        Route::delete('/inventory/products/{id}', [InventoryController::class, 'destroyProduct']);
        Route::get('/inventory/orders', [InventoryController::class, 'orders']);
        Route::post('/inventory/orders', [InventoryController::class, 'storeOrder']);
        Route::post('/inventory/orders/{id}/receive', [InventoryController::class, 'receiveOrder']);

        // RBAC
        Route::get('/rbac/roles', [RbacController::class, 'roles']);
        Route::post('/rbac/roles', [RbacController::class, 'storeRole']);
        Route::put('/rbac/roles/{id}', [RbacController::class, 'updateRole']);
        Route::delete('/rbac/roles/{id}', [RbacController::class, 'destroyRole']);
        Route::get('/rbac/permissions', [RbacController::class, 'permissions']);
        Route::get('/rbac/users', [RbacController::class, 'users']);
        Route::patch('/rbac/users/{id}/role', [RbacController::class, 'assignRole']);

        // Notifications
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::patch('/notifications/mark-all-read', [NotificationController::class, 'markAllRead']);
        Route::patch('/notifications/{id}/mark-read', [NotificationController::class, 'markRead']);
        Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);

        // Audit Logs
        Route::get('/audit-logs/stats', [AuditLogController::class, 'stats']);
        Route::get('/audit-logs', [AuditLogController::class, 'index']);

        // Parents
        Route::get('/parents/stats', [ParentController::class, 'stats']);
        Route::post('/parents/{id}/link-child', [ParentController::class, 'linkChild']);
        Route::delete('/parents/{parentId}/children/{studentId}', [ParentController::class, 'unlinkChild']);
        Route::apiResource('/parents', ParentController::class, ['only' => ['index', 'store', 'show', 'update', 'destroy']]);

        // Documents
        Route::get('/documents/stats', [DocumentController::class, 'stats']);
        Route::get('/documents/by-student/{studentId}', [DocumentController::class, 'byStudent']);
        Route::get('/documents/by-teacher/{teacherId}', [DocumentController::class, 'byTeacher']);
        Route::get('/documents', [DocumentController::class, 'index']);
        Route::post('/documents', [DocumentController::class, 'store']);
        Route::delete('/documents/{id}', [DocumentController::class, 'destroy']);

        // ID Cards
        Route::get('/id-cards/students', [IDCardController::class, 'students']);
        Route::get('/id-cards/students/{id}', [IDCardController::class, 'studentCard']);
        Route::get('/id-cards/teachers', [IDCardController::class, 'teachers']);
        Route::get('/id-cards/teachers/{id}', [IDCardController::class, 'teacherCard']);

        // Communication
        Route::get('/communication/templates', [CommunicationController::class, 'templates']);
        Route::post('/communication/templates', [CommunicationController::class, 'storeTemplate']);
        Route::delete('/communication/templates/{id}', [CommunicationController::class, 'destroyTemplate']);
        Route::post('/communication/send', [CommunicationController::class, 'send']);
        Route::get('/communication/history', [CommunicationController::class, 'history']);

        // Staff
        Route::get('/staff/stats', [StaffController::class, 'stats']);
        Route::get('/staff/departments', [StaffController::class, 'departments']);
        Route::apiResource('/staff', StaffController::class, ['only' => ['index', 'store', 'show', 'update', 'destroy']]);

        // Settings
        Route::get('/settings', [SettingsController::class, 'index']);
        Route::put('/settings', [SettingsController::class, 'update']);

        // Teacher Portal
        Route::prefix('teacher-portal')->group(function () {
            Route::get('/dashboard', [TeacherPortalController::class, 'dashboard']);
            Route::get('/my-classes', [TeacherPortalController::class, 'myClasses']);
            Route::get('/my-students', [TeacherPortalController::class, 'myStudents']);
            Route::get('/my-timetable', [TeacherPortalController::class, 'myTimetable']);
            Route::get('/my-homework', [TeacherPortalController::class, 'myHomework']);
            Route::get('/today-attendance', [TeacherPortalController::class, 'todayAttendance']);
            Route::post('/mark-attendance', [TeacherPortalController::class, 'markAttendance']);
            Route::get('/my-leaves', [TeacherPortalController::class, 'myLeaves']);
            Route::post('/apply-leave', [TeacherPortalController::class, 'applyLeave']);
        });

        // Student Portal
        Route::prefix('student-portal')->group(function () {
            Route::get('/dashboard', [StudentPortalController::class, 'dashboard']);
            Route::get('/my-attendance', [StudentPortalController::class, 'myAttendance']);
            Route::get('/my-timetable', [StudentPortalController::class, 'myTimetable']);
            Route::get('/my-homework', [StudentPortalController::class, 'myHomework']);
            Route::get('/my-results', [StudentPortalController::class, 'myResults']);
            Route::get('/my-fees', [StudentPortalController::class, 'myFees']);
            Route::get('/my-notices', [StudentPortalController::class, 'myNotices']);
        });

        // Parent Portal
        Route::prefix('parent-portal')->group(function () {
            Route::get('/dashboard', [ParentPortalController::class, 'dashboard']);
            Route::get('/children', [ParentPortalController::class, 'children']);
            Route::get('/children/{studentId}/attendance', [ParentPortalController::class, 'childAttendance']);
            Route::get('/children/{studentId}/results', [ParentPortalController::class, 'childResults']);
            Route::get('/children/{studentId}/fees', [ParentPortalController::class, 'childFees']);
            Route::get('/children/{studentId}/homework', [ParentPortalController::class, 'childHomework']);
            Route::get('/notices', [ParentPortalController::class, 'notices']);
        });
    });
});
