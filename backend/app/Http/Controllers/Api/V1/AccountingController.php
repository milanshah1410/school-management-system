<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Income;
use App\Models\IncomeCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountingController extends Controller
{
    // ── Summary / stats ───────────────────────────────────────────────

    public function summary(Request $request): JsonResponse
    {
        $year  = $request->input('year',  now()->year);
        $month = $request->input('month');

        $incomeQuery   = Income::whereYear('income_date', $year);
        $expenseQuery  = Expense::whereYear('expense_date', $year);

        if ($month) {
            $incomeQuery->whereMonth('income_date', $month);
            $expenseQuery->whereMonth('expense_date', $month);
        }

        $totalIncome  = $incomeQuery->sum('amount');
        $totalExpense = $expenseQuery->sum('amount');

        $monthlyIncome  = Income::selectRaw('MONTH(income_date) as month, SUM(amount) as total')
            ->whereYear('income_date', $year)
            ->groupBy('month')->pluck('total', 'month')->toArray();

        $monthlyExpense = Expense::selectRaw('MONTH(expense_date) as month, SUM(amount) as total')
            ->whereYear('expense_date', $year)
            ->groupBy('month')->pluck('total', 'month')->toArray();

        return $this->success([
            'total_income'   => $totalIncome,
            'total_expense'  => $totalExpense,
            'net_balance'    => $totalIncome - $totalExpense,
            'year'           => $year,
            'income_chart'   => array_map(fn($m) => $monthlyIncome[$m] ?? 0,  range(1, 12)),
            'expense_chart'  => array_map(fn($m) => $monthlyExpense[$m] ?? 0, range(1, 12)),
        ]);
    }

    // ── Income ────────────────────────────────────────────────────────

    public function incomes(Request $request): JsonResponse
    {
        $records = Income::with('category')
            ->when($request->year, fn($q, $y) => $q->whereYear('income_date', $y))
            ->when($request->month, fn($q, $m) => $q->whereMonth('income_date', $m))
            ->when($request->category_id, fn($q, $c) => $q->where('income_category_id', $c))
            ->latest('income_date')
            ->paginate($request->input('per_page', 20));

        return $this->success($records);
    }

    public function storeIncome(Request $request): JsonResponse
    {
        $request->validate([
            'title'       => 'required|string|max:255',
            'amount'      => 'required|numeric|min:0.01',
            'income_date' => 'required|date',
        ]);

        $income = Income::create(array_merge(
            $request->only(['income_category_id', 'title', 'amount', 'income_date', 'payment_method', 'reference_number', 'description']),
            ['received_by' => $request->user()->id]
        ));

        return $this->created($income->load('category'));
    }

    public function updateIncome(Request $request, int $id): JsonResponse
    {
        $income = Income::find($id);
        if (! $income) return $this->notFound('Income record not found.');
        $income->update($request->only(['income_category_id', 'title', 'amount', 'income_date', 'payment_method', 'reference_number', 'description']));
        return $this->success($income->fresh('category'));
    }

    public function destroyIncome(int $id): JsonResponse
    {
        $income = Income::find($id);
        if (! $income) return $this->notFound('Income record not found.');
        $income->delete();
        return $this->success(null, 'Income record deleted.');
    }

    public function incomeCategories(): JsonResponse
    {
        return $this->success(IncomeCategory::withCount('incomes')->get());
    }

    public function storeIncomeCategory(Request $request): JsonResponse
    {
        $request->validate(['name' => 'required|string|max:100|unique:income_categories,name']);
        return $this->created(IncomeCategory::create($request->only(['name', 'description'])));
    }

    // ── Expenses ──────────────────────────────────────────────────────

    public function expenses(Request $request): JsonResponse
    {
        $records = Expense::with('category')
            ->when($request->year, fn($q, $y) => $q->whereYear('expense_date', $y))
            ->when($request->month, fn($q, $m) => $q->whereMonth('expense_date', $m))
            ->when($request->category_id, fn($q, $c) => $q->where('expense_category_id', $c))
            ->latest('expense_date')
            ->paginate($request->input('per_page', 20));

        return $this->success($records);
    }

    public function storeExpense(Request $request): JsonResponse
    {
        $request->validate([
            'title'        => 'required|string|max:255',
            'amount'       => 'required|numeric|min:0.01',
            'expense_date' => 'required|date',
        ]);

        $expense = Expense::create(array_merge(
            $request->only(['expense_category_id', 'title', 'amount', 'expense_date', 'payment_method', 'reference_number', 'description']),
            ['paid_by' => $request->user()->id]
        ));

        return $this->created($expense->load('category'));
    }

    public function updateExpense(Request $request, int $id): JsonResponse
    {
        $expense = Expense::find($id);
        if (! $expense) return $this->notFound('Expense record not found.');
        $expense->update($request->only(['expense_category_id', 'title', 'amount', 'expense_date', 'payment_method', 'reference_number', 'description']));
        return $this->success($expense->fresh('category'));
    }

    public function destroyExpense(int $id): JsonResponse
    {
        $expense = Expense::find($id);
        if (! $expense) return $this->notFound('Expense record not found.');
        $expense->delete();
        return $this->success(null, 'Expense record deleted.');
    }

    public function expenseCategories(): JsonResponse
    {
        return $this->success(ExpenseCategory::withCount('expenses')->get());
    }

    public function storeExpenseCategory(Request $request): JsonResponse
    {
        $request->validate(['name' => 'required|string|max:100|unique:expense_categories,name']);
        return $this->created(ExpenseCategory::create($request->only(['name', 'description'])));
    }
}
