<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $logs = Activity::with(['causer', 'subject'])
            ->when($request->causer_id, fn($q, $c) => $q->where('causer_id', $c)->where('causer_type', 'App\\Models\\User'))
            ->when($request->event, fn($q, $e) => $q->where('event', $e))
            ->when($request->subject_type, fn($q, $s) => $q->where('subject_type', 'like', "%$s%"))
            ->when($request->from_date, fn($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->to_date, fn($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest()
            ->paginate($request->input('per_page', 30));

        return $this->success($logs);
    }

    public function stats(): JsonResponse
    {
        return $this->success([
            'total_today'   => Activity::whereDate('created_at', today())->count(),
            'total_week'    => Activity::whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
            'total_month'   => Activity::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count(),
            'by_event'      => Activity::selectRaw('event, COUNT(*) as count')
                ->groupBy('event')
                ->orderByDesc('count')
                ->limit(5)
                ->pluck('count', 'event'),
        ]);
    }
}
