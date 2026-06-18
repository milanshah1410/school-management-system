<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\FeeCategory;
use App\Models\FeeStructure;
use App\Models\StudentFee;
use App\Models\FeePayment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FeeController extends Controller
{
    public function categories(Request $request): JsonResponse
    {
        return $this->success(FeeCategory::where('status', 'active')->get());
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $request->validate(['name' => 'required|string|max:191|unique:fee_categories,name']);
        return $this->created(FeeCategory::create($request->only(['name', 'description'])));
    }

    public function destroyCategory(int $id): JsonResponse
    {
        $cat = FeeCategory::find($id);
        if (! $cat) return $this->notFound('Fee category not found.');
        $cat->delete();
        return $this->success(null, 'Category deleted successfully.');
    }

    public function structures(Request $request): JsonResponse
    {
        $query = FeeStructure::with(['feeCategory', 'schoolClass', 'academicYear']);

        if ($request->academic_year_id) {
            $query->where('academic_year_id', $request->academic_year_id);
        }
        if ($request->class_id) {
            $query->where('class_id', $request->class_id);
        }

        return $this->success($query->paginate($request->input('per_page', 20)));
    }

    public function storeStructure(Request $request): JsonResponse
    {
        $request->validate([
            'academic_year_id' => 'required|exists:academic_years,id',
            'class_id' => 'required|exists:school_classes,id',
            'fee_category_id' => 'required|exists:fee_categories,id',
            'name' => 'required|string|max:191',
            'amount' => 'required|numeric|min:0',
            'frequency' => 'required|in:one_time,monthly,quarterly,half_yearly,yearly',
        ]);

        $structure = FeeStructure::create($request->only([
            'academic_year_id', 'class_id', 'fee_category_id', 'name',
            'amount', 'due_day', 'frequency', 'status',
        ]));

        return $this->created($structure->load(['feeCategory', 'schoolClass']));
    }

    public function studentFees(Request $request): JsonResponse
    {
        $query = StudentFee::with(['student.user', 'student.schoolClass', 'feeStructure.feeCategory'])
            ->when($request->student_id, fn($q) => $q->where('student_id', $request->student_id))
            ->when($request->academic_year_id, fn($q) => $q->where('academic_year_id', $request->academic_year_id))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->search, function ($q) use ($request) {
                $q->whereHas('student.user', fn($u) => $u->where('name', 'like', "%{$request->search}%"))
                    ->orWhereHas('student', fn($s) => $s->where('admission_number', 'like', "%{$request->search}%"));
            });

        return $this->success($query->paginate($request->input('per_page', 20)));
    }

    public function recordPayment(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'payment_method' => 'required|in:cash,cheque,online,upi,bank_transfer',
            'transaction_id' => 'nullable|string|max:100',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $studentFee = StudentFee::findOrFail($id);

            if ($request->amount > $studentFee->balance_amount) {
                return $this->error('Payment amount exceeds balance amount.', 422);
            }

            $receiptNumber = 'RCP' . date('Ymd') . strtoupper(Str::random(6));

            $payment = FeePayment::create([
                'student_id' => $studentFee->student_id,
                'student_fee_id' => $studentFee->id,
                'receipt_number' => $receiptNumber,
                'amount' => $request->amount,
                'payment_date' => $request->input('payment_date', now()->toDateString()),
                'payment_method' => $request->payment_method,
                'transaction_id' => $request->transaction_id,
                'payment_gateway' => 'manual',
                'status' => 'success',
                'remarks' => $request->remarks,
                'collected_by' => $request->user()->id,
            ]);

            $newPaidAmount = $studentFee->paid_amount + $request->amount;
            $newBalance = $studentFee->net_amount - $newPaidAmount;

            $studentFee->update([
                'paid_amount' => $newPaidAmount,
                'balance_amount' => $newBalance,
                'status' => $newBalance <= 0 ? 'paid' : 'partial',
            ]);

            return $this->created($payment->load('studentFee'));
        });
    }

    public function outstandingReport(Request $request): JsonResponse
    {
        $query = StudentFee::with(['student.user', 'student.schoolClass', 'feeStructure.feeCategory'])
            ->where('status', '!=', 'paid')
            ->where('balance_amount', '>', 0);

        if ($request->academic_year_id) {
            $query->where('academic_year_id', $request->academic_year_id);
        }
        if ($request->class_id) {
            $query->whereHas('student', fn($q) => $q->where('class_id', $request->class_id));
        }

        return $this->success($query->paginate($request->input('per_page', 20)));
    }
}
