<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Event;
use App\Models\FeePayment;
use App\Models\Notice;
use App\Models\ParentProfile;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $currentYear = AcademicYear::where('is_current', true)->first();

        $stats = [
            'total_students' => Student::where('status', 'active')->count(),
            'total_teachers' => Teacher::where('status', 'active')->count(),
            'total_parents'  => ParentProfile::count(),
            'total_staff'    => \App\Models\Staff::where('status', 'active')->count(),
            'total_classes'  => SchoolClass::where('status', 'active')->count(),
            'total_subjects' => Subject::where('status', 'active')->count(),
        ];

        if ($currentYear) {
            $today = today();
            $totalStudents = $stats['total_students'];

            $presentToday = StudentAttendance::where('date', $today)
                ->where('status', 'present')
                ->count();

            $stats['attendance_today'] = $totalStudents > 0
                ? round(($presentToday / $totalStudents) * 100, 1)
                : 0;

            $stats['fee_collected_this_month'] = FeePayment::whereYear('payment_date', now()->year)
                ->whereMonth('payment_date', now()->month)
                ->where('status', 'success')
                ->sum('amount');
        }

        $recentNotices = Notice::where('status', 'published')
            ->where('publish_date', '<=', today())
            ->where(fn($q) => $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', today()))
            ->latest('publish_date')
            ->take(5)
            ->get(['id', 'title', 'publish_date', 'is_pinned']);

        $upcomingEvents = Event::where('status', 'upcoming')
            ->where('start_datetime', '>', now())
            ->orderBy('start_datetime')
            ->take(5)
            ->get(['id', 'title', 'start_datetime', 'type', 'color']);

        // Monthly fee collection: last 6 months
        $monthlyFeeChart = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $monthlyFeeChart[] = [
                'month' => $date->format('M'),
                'total' => (float) FeePayment::whereYear('payment_date', $date->year)
                    ->whereMonth('payment_date', $date->month)
                    ->where('status', 'success')
                    ->sum('amount'),
            ];
        }

        // Student growth: last 6 months enrolment count
        $studentGrowth = [];
        for ($i = 5; $i >= 0; $i--) {
            $date  = now()->subMonths($i);
            $studentGrowth[] = [
                'month' => $date->format('M'),
                'count' => Student::whereYear('created_at', $date->year)
                    ->whereMonth('created_at', $date->month)
                    ->count(),
            ];
        }

        // Gender ratio
        $genderRatio = Student::selectRaw('gender, COUNT(*) as count')
            ->where('status', 'active')
            ->whereNotNull('gender')
            ->groupBy('gender')
            ->get()
            ->map(fn($row) => ['gender' => $row->gender, 'count' => (int) $row->count])
            ->values()
            ->toArray();

        // Monthly attendance % for last 6 months
        $attendanceChart = [];
        for ($i = 5; $i >= 0; $i--) {
            $date  = now()->subMonths($i);
            $total = StudentAttendance::whereYear('date', $date->year)->whereMonth('date', $date->month)->count();
            $pres  = StudentAttendance::whereYear('date', $date->year)->whereMonth('date', $date->month)->where('status', 'present')->count();
            $attendanceChart[] = [
                'month'      => $date->format('M'),
                'percentage' => $total > 0 ? round($pres / $total * 100, 1) : 0,
            ];
        }

        return $this->success([
            'stats'          => $stats,
            'recent_notices' => $recentNotices,
            'upcoming_events'=> $upcomingEvents,
            'charts'         => [
                'monthly_fee_collection' => $monthlyFeeChart,
                'student_growth'         => $studentGrowth,
                'gender_ratio'           => $genderRatio,
                'attendance'             => $attendanceChart,
            ],
        ]);
    }
}
