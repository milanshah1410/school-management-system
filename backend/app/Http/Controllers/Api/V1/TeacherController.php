<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class TeacherController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Teacher::with(['user']);

        if ($search = $request->input('search')) {
            $query->whereHas('user', fn($q) => $q->where('name', 'like', "%$search%")
                ->orWhere('email', 'like', "%$search%"))
                ->orWhere('employee_code', 'like', "%$search%");
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        return $this->success($query->latest()->paginate($request->input('per_page', 20)));
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:191',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|string|max:20',
            'gender' => 'required|in:male,female,other',
            'joining_date' => 'required|date',
        ]);

        return DB::transaction(function () use ($request) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => Hash::make($request->password ?? 'password123'),
                'status' => 'active',
                'user_type' => 'teacher',
            ]);
            $user->assignRole('teacher');

            $employeeCode = 'TCH' . date('Y') . str_pad(Teacher::withTrashed()->count() + 1, 4, '0', STR_PAD_LEFT);

            $teacher = Teacher::create(array_merge(
                $request->only([
                    'joining_date', 'date_of_birth', 'gender', 'blood_group', 'religion',
                    'nationality', 'aadhar_number', 'address', 'city', 'state', 'pincode',
                    'qualification', 'experience_years', 'specialization', 'basic_salary',
                    'bank_name', 'bank_account_number', 'bank_ifsc_code',
                ]),
                ['user_id' => $user->id, 'employee_code' => $employeeCode, 'status' => 'active']
            ));

            return $this->created($teacher->load('user'));
        });
    }

    public function show(int $id): JsonResponse
    {
        $teacher = Teacher::with(['user'])->find($id);
        return $teacher ? $this->success($teacher) : $this->notFound('Teacher not found.');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $teacher = Teacher::with('user')->find($id);
        if (! $teacher) {
            return $this->notFound('Teacher not found.');
        }

        return DB::transaction(function () use ($request, $teacher) {
            if ($request->hasAny(['name', 'email', 'phone'])) {
                $teacher->user->update($request->only(['name', 'email', 'phone']));
            }
            $teacher->update($request->only([
                'qualification', 'experience_years', 'specialization', 'basic_salary',
                'bank_name', 'bank_account_number', 'status',
            ]));
            return $this->success($teacher->fresh('user'));
        });
    }

    public function destroy(int $id): JsonResponse
    {
        $teacher = Teacher::find($id);
        if (! $teacher) {
            return $this->notFound('Teacher not found.');
        }
        $teacher->update(['status' => 'inactive']);
        $teacher->delete();
        return $this->success(null, 'Teacher deleted successfully.');
    }
}
