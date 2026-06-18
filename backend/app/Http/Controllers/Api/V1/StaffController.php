<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class StaffController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $staff = Staff::with('user')
            ->when($request->search, fn($q, $s) => $q->whereHas('user', fn($uq) => $uq->where('name', 'like', "%$s%"))->orWhere('employee_code', 'like', "%$s%"))
            ->when($request->department, fn($q, $d) => $q->where('department', $d))
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate($request->input('per_page', 20));

        return $this->success($staff);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name'        => 'required|string|max:191',
            'email'       => 'required|email|unique:users,email',
            'designation' => 'required|string|max:100',
            'department'  => 'nullable|string|max:100',
            'joining_date'=> 'required|date',
        ]);

        $staff = DB::transaction(function () use ($request) {
            $user = User::create([
                'name'      => $request->name,
                'email'     => $request->email,
                'phone'     => $request->phone,
                'password'  => Hash::make($request->input('password', 'Staff@123')),
                'user_type' => 'staff',
                'status'    => 'active',
            ]);
            $user->assignRole('staff');

            $year = date('Y');
            $count = Staff::withTrashed()->count() + 1;
            $code = 'EMP' . $year . str_pad($count, 4, '0', STR_PAD_LEFT);

            return Staff::create(array_merge(
                $request->only([
                    'designation', 'department', 'joining_date', 'date_of_birth',
                    'gender', 'blood_group', 'address', 'basic_salary',
                    'bank_account_number', 'bank_ifsc_code',
                ]),
                ['user_id' => $user->id, 'employee_code' => $code, 'status' => 'active']
            ));
        });

        return $this->created($staff->load('user'));
    }

    public function show(int $id): JsonResponse
    {
        $staff = Staff::with('user')->find($id);
        if (! $staff) return $this->notFound('Staff not found.');
        return $this->success($staff);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $staff = Staff::with('user')->find($id);
        if (! $staff) return $this->notFound('Staff not found.');

        if ($request->has('name') || $request->has('phone')) {
            $staff->user?->update($request->only(['name', 'phone']));
        }

        $staff->update($request->only([
            'designation', 'department', 'date_of_birth', 'gender',
            'blood_group', 'address', 'basic_salary',
            'bank_account_number', 'bank_ifsc_code', 'status',
        ]));

        return $this->success($staff->fresh('user'));
    }

    public function destroy(int $id): JsonResponse
    {
        $staff = Staff::find($id);
        if (! $staff) return $this->notFound('Staff not found.');
        $staff->update(['status' => 'inactive']);
        $staff->delete();
        return $this->success(null, 'Staff member removed.');
    }

    public function departments(): JsonResponse
    {
        $departments = Staff::selectRaw('department, COUNT(*) as count')
            ->whereNotNull('department')
            ->groupBy('department')
            ->pluck('count', 'department');

        return $this->success($departments);
    }

    public function stats(): JsonResponse
    {
        return $this->success([
            'total'   => Staff::count(),
            'active'  => Staff::where('status', 'active')->count(),
            'by_department' => Staff::selectRaw('department, COUNT(*) as count')
                ->whereNotNull('department')
                ->groupBy('department')
                ->pluck('count', 'department'),
        ]);
    }
}
