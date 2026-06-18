<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ParentProfile;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ParentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $parents = ParentProfile::with(['user'])
            ->when($request->search, function ($q, $s) {
                $q->where(function ($sq) use ($s) {
                    $sq->where('father_name', 'like', "%$s%")
                       ->orWhere('mother_name', 'like', "%$s%")
                       ->orWhereHas('user', fn($uq) => $uq->where('name', 'like', "%$s%")
                           ->orWhere('email', 'like', "%$s%"));
                });
            })
            ->latest()
            ->paginate($request->input('per_page', 20));

        // Attach children to each parent
        $parents->getCollection()->transform(function ($parent) {
            $parent->setAttribute(
                'students',
                $parent->user?->studentsAsParent()->with(['user:id,name', 'schoolClass:id,name'])->get() ?? collect()
            );
            return $parent;
        });

        return $this->success($parents);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name'        => 'required|string|max:191',
            'email'       => 'required|email|unique:users,email',
            'phone'       => 'nullable|string|max:20',
            'father_name' => 'nullable|string|max:191',
            'mother_name' => 'nullable|string|max:191',
        ]);

        $parent = DB::transaction(function () use ($request) {
            $user = User::create([
                'name'     => $request->name,
                'email'    => $request->email,
                'phone'    => $request->phone,
                'password' => Hash::make($request->input('password', 'Parent@123')),
            ]);
            $user->assignRole('parent');

            return ParentProfile::create(array_merge(
                $request->only([
                    'father_name', 'father_phone', 'father_occupation',
                    'mother_name', 'mother_phone', 'mother_occupation',
                    'annual_income', 'address', 'city', 'state', 'pincode',
                ]),
                ['user_id' => $user->id]
            ));
        });

        return $this->created($parent->load('user'));
    }

    public function show(int $id): JsonResponse
    {
        $parent = ParentProfile::with('user')->find($id);
        if (! $parent) return $this->notFound('Parent not found.');

        $parent->setAttribute(
            'students',
            $parent->user?->studentsAsParent()->with(['user', 'schoolClass', 'section'])->get() ?? collect()
        );

        return $this->success($parent);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $parent = ParentProfile::find($id);
        if (! $parent) return $this->notFound('Parent not found.');

        $parent->update($request->only([
            'father_name', 'father_phone', 'father_occupation',
            'mother_name', 'mother_phone', 'mother_occupation',
            'annual_income', 'address', 'city', 'state', 'pincode',
        ]));

        if ($request->has('name') || $request->has('phone')) {
            $parent->user?->update($request->only(['name', 'phone']));
        }

        return $this->success($parent->fresh('user'));
    }

    public function destroy(int $id): JsonResponse
    {
        $parent = ParentProfile::find($id);
        if (! $parent) return $this->notFound('Parent not found.');
        $parent->user?->delete();
        $parent->delete();
        return $this->success(null, 'Parent deleted.');
    }

    public function linkChild(Request $request, int $id): JsonResponse
    {
        $request->validate(['student_id' => 'required|exists:students,id']);

        $parent = ParentProfile::find($id);
        if (! $parent) return $this->notFound('Parent not found.');

        $parent->user?->studentsAsParent()->syncWithoutDetaching([
            $request->student_id => ['relation' => $request->input('relation', 'parent'), 'is_primary' => true],
        ]);

        return $this->success(null, 'Student linked to parent.');
    }

    public function unlinkChild(int $parentId, int $studentId): JsonResponse
    {
        $parent = ParentProfile::find($parentId);
        if (! $parent) return $this->notFound('Parent not found.');
        $parent->user?->studentsAsParent()->detach($studentId);
        return $this->success(null, 'Student unlinked.');
    }

    public function stats(): JsonResponse
    {
        $total = ParentProfile::count();
        $withChildren = ParentProfile::whereHas('user', fn($q) =>
            $q->whereExists(fn($sq) =>
                $sq->from('student_parents')->whereColumn('student_parents.parent_id', 'users.id')
            )
        )->count();

        return $this->success([
            'total_parents'    => $total,
            'with_children'    => $withChildren,
            'without_children' => $total - $withChildren,
        ]);
    }
}
