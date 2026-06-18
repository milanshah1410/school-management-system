<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Event;
use App\Models\FeePayment;
use App\Models\Notice;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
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
            'total_parents' => User::where('user_type', 'parent')->count(),
            'total_staff' => \App\Models\Staff::where('status', 'active')->count(),
            'total_classes' => SchoolClass::where('status', 'active')->count(),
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

        $monthlyFeeData = FeePayment::selectRaw('MONTH(payment_date) as month, SUM(amount) as total')
            ->whereYear('payment_date', now()->year)
            ->where('status', 'success')
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('total', 'month')
            ->toArray();

        $monthlyFeeChart = array_map(fn($m) => $monthlyFeeData[$m] ?? 0, range(1, 12));

        return $this->success([
            'stats' => $stats,
            'recent_notices' => $recentNotices,
            'upcoming_events' => $upcomingEvents,
            'charts' => [
                'monthly_fee_collection' => $monthlyFeeChart,
            ],
        ]);
    }
}
