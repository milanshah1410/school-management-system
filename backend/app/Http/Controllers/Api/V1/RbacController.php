<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RbacController extends Controller
{
    // ── Roles ─────────────────────────────────────────────────────────

    public function roles(): JsonResponse
    {
        $pivotTable = config('permission.table_names.model_has_roles', 'model_has_roles');

        $roles = Role::with('permissions:id,name')->get()->map(function ($role) use ($pivotTable) {
            $role->users_count = DB::table($pivotTable)->where('role_id', $role->id)->count();
            return $role;
        });

        return $this->success($roles);
    }

    public function storeRole(Request $request): JsonResponse
    {
        $request->validate(['name' => 'required|string|max:100|unique:roles,name']);

        $role = Role::create(['name' => $request->name, 'guard_name' => 'web']);

        if ($request->has('permissions')) {
            $role->syncPermissions($request->permissions);
        }

        return $this->created($role->load('permissions:id,name'));
    }

    public function updateRole(Request $request, int $id): JsonResponse
    {
        $role = Role::find($id);
        if (! $role) return $this->notFound('Role not found.');

        if ($request->has('permissions')) {
            $role->syncPermissions($request->permissions);
        }

        if ($request->has('name') && $request->name !== $role->name) {
            $role->update(['name' => $request->name]);
        }

        return $this->success($role->fresh()->load('permissions:id,name'));
    }

    public function destroyRole(int $id): JsonResponse
    {
        $role = Role::find($id);
        if (! $role) return $this->notFound('Role not found.');
        if ($role->users()->count() > 0) {
            return $this->error('Cannot delete role that has assigned users.');
        }
        $role->delete();
        return $this->success(null, 'Role deleted.');
    }

    // ── Permissions ───────────────────────────────────────────────────

    public function permissions(): JsonResponse
    {
        $permissions = Permission::all()->groupBy(fn($p) => explode('.', $p->name)[0] ?? 'other');
        return $this->success($permissions);
    }

    // ── Users + role assignment ────────────────────────────────────────

    public function users(Request $request): JsonResponse
    {
        $users = User::with('roles:id,name')
            ->when($request->role, fn($q, $r) => $q->role($r))
            ->when($request->search, fn($q, $s) => $q->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%"))
            ->paginate($request->input('per_page', 20));

        return $this->success($users);
    }

    public function assignRole(Request $request, int $userId): JsonResponse
    {
        $request->validate(['role' => 'required|string|exists:roles,name']);

        $user = User::find($userId);
        if (! $user) return $this->notFound('User not found.');

        $user->syncRoles([$request->role]);

        return $this->success($user->fresh()->load('roles:id,name'), 'Role assigned.');
    }
}
