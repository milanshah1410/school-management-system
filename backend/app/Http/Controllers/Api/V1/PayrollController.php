<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Payroll;
use App\Models\SalaryComponent;
use App\Models\SalaryStructure;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PayrollController extends Controller
{
    // ── Salary Structures ────────────────────────────────────────────

    public function structures(): JsonResponse
    {
        return $this->success(SalaryStructure::with('components')->where('status', 'active')->get());
    }

    public function storeStructure(Request $request): JsonResponse
    {
        $request->validate(['name' => 'required|string|max:100|unique:salary_structures,name']);

        $structure = DB::transaction(function () use ($request) {
            $s = SalaryStructure::create([
                'name'        => $request->name,
                'description' => $request->description,
                'status'      => 'active',
            ]);

            foreach ($request->input('components', []) as $comp) {
                SalaryComponent::create([
                    'salary_structure_id' => $s->id,
                    'name'   => $comp['name'],
                    'type'   => $comp['type'],   // earning/deduction
                    'amount' => $comp['amount'],
                    'is_percentage' => $comp['is_percentage'] ?? false,
                ]);
            }

            return $s->load('components');
        });

        return $this->created($structure);
    }

    public function destroyStructure(int $id): JsonResponse
    {
        $s = SalaryStructure::find($id);
        if (! $s) return $this->notFound('Salary structure not found.');
        $s->update(['status' => 'inactive']);
        return $this->success(null, 'Structure deactivated.');
    }

    // ── Payroll list ──────────────────────────────────────────────────

    public function index(Request $request): JsonResponse
    {
        $payrolls = Payroll::with(['user'])
            ->when($request->month, fn($q, $m) => $q->where('month', $m))
            ->when($request->year, fn($q, $y) => $q->where('year', $y))
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->when($request->user_id, fn($q, $u) => $q->where('user_id', $u))
            ->latest()
            ->paginate($request->input('per_page', 20));

        return $this->success($payrolls);
    }

    // ── Generate payroll for a month ─────────────────────────────────

    public function generate(Request $request): JsonResponse
    {
        $request->validate([
            'month' => 'required|integer|between:1,12',
            'year'  => 'required|integer|min:2020',
        ]);

        $teachers = Teacher::with(['user'])->where('status', 'active')->get();

        $generated = [];

        DB::transaction(function () use ($request, $teachers, &$generated) {
            foreach ($teachers as $teacher) {
                $existing = Payroll::where('user_id', $teacher->user_id)
                    ->where('month', $request->month)
                    ->where('year', $request->year)
                    ->first();

                if ($existing) continue;

                $basic = $teacher->basic_salary ?? 30000;

                $payroll = Payroll::create([
                    'user_id'          => $teacher->user_id,
                    'month'            => $request->month,
                    'year'             => $request->year,
                    'basic_salary'     => $basic,
                    'total_allowances' => round($basic * 0.20, 2),
                    'total_deductions' => round($basic * 0.12, 2),
                    'gross_salary'     => round($basic * 1.20, 2),
                    'net_salary'       => round($basic * 1.08, 2),
                    'working_days'     => 26,
                    'present_days'     => 26,
                    'leave_days'       => 0,
                    'status'           => 'draft',
                    'processed_by'     => $request->user()->id,
                ]);

                $generated[] = $payroll->id;
            }
        });

        return $this->success(['generated' => count($generated)], count($generated) . ' payroll records generated.');
    }

    public function approve(Request $request, int $id): JsonResponse
    {
        $payroll = Payroll::find($id);
        if (! $payroll) return $this->notFound('Payroll not found.');
        if ($payroll->status === 'paid') return $this->error('Payroll already paid.');

        $payroll->update([
            'status'       => 'approved',
            'processed_by' => $request->user()->id,
        ]);

        return $this->success($payroll->fresh('user'), 'Payroll approved.');
    }

    public function markPaid(Request $request, int $id): JsonResponse
    {
        $request->validate(['payment_date' => 'required|date']);

        $payroll = Payroll::find($id);
        if (! $payroll) return $this->notFound('Payroll not found.');

        $payroll->update([
            'status'             => 'paid',
            'payment_date'       => $request->payment_date,
            'payment_reference'  => $request->payment_reference,
        ]);

        return $this->success($payroll->fresh('user'), 'Payroll marked as paid.');
    }

    // ── Stats ─────────────────────────────────────────────────────────

    public function stats(): JsonResponse
    {
        $year  = now()->year;
        $month = now()->month;

        return $this->success([
            'this_month_total' => Payroll::where('month', $month)->where('year', $year)->sum('net_salary'),
            'this_month_paid'  => Payroll::where('month', $month)->where('year', $year)->where('status', 'paid')->sum('net_salary'),
            'pending_approval' => Payroll::where('status', 'draft')->count(),
            'total_employees'  => Teacher::where('status', 'active')->count(),
        ]);
    }
}
