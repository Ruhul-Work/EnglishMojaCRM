<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\Role;
use App\Support\Present;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    private const COLORS = ['dark', 'green', 'blue', 'orange', 'red', 'lime'];

    public function store(Request $request): JsonResponse
    {
        $v = $this->validated($request, null);
        $slug = Str::slug($v['name']) ?: 'role';
        if (Role::query()->where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        $role = DB::transaction(function () use ($v, $slug) {
            $role = Role::create(['name' => $v['name'], 'slug' => $slug, 'description' => $v['description'] ?? null, 'color' => $v['color'] ?? 'green']);
            $role->permissions()->sync($this->permissionIds($v));

            return $role;
        });
        ActivityLog::record('নতুন রোল — '.$role->name);

        return response()->json(['role' => Present::role($role->load('permissions'))], 201);
    }

    public function update(Request $request, Role $role): JsonResponse
    {
        $v = $this->validated($request, $role);
        DB::transaction(function () use ($role, $v) {
            $role->update(['name' => $v['name'], 'description' => $v['description'] ?? null, 'color' => $v['color'] ?? $role->color]);
            if (! $role->isAdmin()) {
                $role->permissions()->sync($this->permissionIds($v));
            }
        });
        ActivityLog::record('রোল ও পারমিশন পরিবর্তন — '.$role->name);

        return response()->json(['role' => Present::role($role->fresh('permissions'))]);
    }

    public function destroy(Role $role): JsonResponse
    {
        if ($role->is_system) {
            $this->fail('role', 'সিস্টেম রোল মুছে ফেলা যায় না।');
        }
        if ($role->users()->exists()) {
            $this->fail('role', 'এই রোলে স্টাফ আছেন। আগে তাদের অন্য রোলে সরান।');
        }
        $name = $role->name;
        $role->delete();
        ActivityLog::record('রোল মুছে ফেলা — '.$name);

        return response()->json(['ok' => true]);
    }

    /** @return list<int> */
    private function permissionIds(array $v): array
    {
        return Permission::query()->whereIn('slug', $v['permissions'] ?? [])->pluck('id')->all();
    }

    private function validated(Request $request, ?Role $role): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('roles', 'name')->ignore($role?->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'color' => ['nullable', Rule::in(self::COLORS)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,slug'],
        ]);
    }
}
