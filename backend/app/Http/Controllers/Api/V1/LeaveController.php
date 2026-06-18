<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeaveController extends Controller
{
    // ── Leave Types ──────────────────────────────────────────────────

    public function leaveTypes(): JsonResponse
    {
        return $this->success(LeaveType::where('status', 'active')->get());
    }

    public function storeLeaveType(Request $request): JsonResponse
    {
        $request->validate([
            'name'                 => 'required|string|max:100|unique:leave_types,name',
            'allowed_days_per_year'=> 'required|integer|min:1',
        ]);

        $type = LeaveType::create(array_merge(
            $request->only(['name', 'allowed_days_per_year', 'is_paid', 'description', 'applies_to']),
            ['status' => 'active']
        ));

        return $this->created($type);
    }

    public function destroyLeaveType(int $id): JsonResponse
    {
        $type = LeaveType::find($id);
        if (! $type) return $this->notFound('Leave type not found.');
        $type->delete();
        return $this->success(null, 'Leave type deleted.');
    }

    // ── Leave Applications ───────────────────────────────────────────

    public function index(Request $request): JsonResponse
    {
        $applications = LeaveApplication::with(['user', 'leaveType', 'approvedBy'])
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->when($request->user_id, fn($q, $u) => $q->where('user_id', $u))
            ->when($request->search, fn($q, $s) => $q->whereHas('user', fn($u) => $u->where('name', 'like', "%$s%")))
            ->latest()
            ->paginate($request->input('per_page', 20));

        return $this->success($applications);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'leave_type_id' => 'required|exists:leave_types,id',
            'from_date'     => 'required|date|after_or_equal:today',
            'to_date'       => 'required|date|after_or_equal:from_date',
            'reason'        => 'required|string|max:500',
        ]);

        $from = Carbon::parse($request->from_date);
        $to   = Carbon::parse($request->to_date);
        $totalDays = $from->diffInWeekdays($to) + 1;

        $application = LeaveApplication::create([
            'user_id'        => $request->user()->id,
            'leave_type_id'  => $request->leave_type_id,
            'from_date'      => $request->from_date,
            'to_date'        => $request->to_date,
            'total_days'     => $totalDays,
            'leave_period'   => $request->input('leave_period', 'full_day'),
            'reason'         => $request->reason,
            'status'         => 'pending',
        ]);

        return $this->created($application->load(['leaveType']));
    }

    public function approve(Request $request, int $id): JsonResponse
    {
        $application = LeaveApplication::find($id);
        if (! $application) return $this->notFound('Application not found.');
        if ($application->status !== 'pending') {
            return $this->error('Application has already been processed.');
        }

        $application->update([
            'status'           => 'approved',
            'approved_by'      => $request->user()->id,
            'approval_remarks' => $request->remarks,
            'approved_at'      => now(),
        ]);

        return $this->success($application->fresh(['user', 'leaveType', 'approvedBy']), 'Application approved.');
    }

    public function reject(Request $request, int $id): JsonResponse
    {
        $application = LeaveApplication::find($id);
        if (! $application) return $this->notFound('Application not found.');
        if ($application->status !== 'pending') {
            return $this->error('Application has already been processed.');
        }

        $request->validate(['remarks' => 'required|string|max:255']);

        $application->update([
            'status'           => 'rejected',
            'approved_by'      => $request->user()->id,
            'approval_remarks' => $request->remarks,
            'approved_at'      => now(),
        ]);

        return $this->success($application->fresh(['user', 'leaveType', 'approvedBy']), 'Application rejected.');
    }

    public function destroy(int $id): JsonResponse
    {
        $application = LeaveApplication::find($id);
        if (! $application) return $this->notFound('Application not found.');
        if ($application->status !== 'pending') {
            return $this->error('Cannot delete a processed application.');
        }
        $application->delete();
        return $this->success(null, 'Application deleted.');
    }

    // ── Stats ────────────────────────────────────────────────────────

    public function stats(): JsonResponse
    {
        return $this->success([
            'pending'  => LeaveApplication::where('status', 'pending')->count(),
            'approved' => LeaveApplication::where('status', 'approved')
                ->whereYear('from_date', now()->year)->count(),
            'rejected' => LeaveApplication::where('status', 'rejected')
                ->whereYear('from_date', now()->year)->count(),
        ]);
    }
}
