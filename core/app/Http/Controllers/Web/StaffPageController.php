<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Tables\ActivityTable;
use App\Tables\StaffTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffPageController extends Controller
{
    public function index(): View
    {
        return view('staff.index', [
            'roles' => Role::query()->with('permissions:id,slug')->withCount('users')->orderBy('id')->get(),
            'labels' => array_map(fn ($p) => $p[0], config('crm.permissions')),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function table(Request $request): JsonResponse
    {
        return (new StaffTable($request))->json();
    }

    public function activity(Request $request): JsonResponse
    {
        return (new ActivityTable($request))->json();
    }

    public function create(): View
    {
        return view('staff.form', ['s' => null, 'roles' => Role::query()->orderBy('id')->get()]);
    }

    public function edit(User $user): View
    {
        return view('staff.form', ['s' => $user, 'roles' => Role::query()->orderBy('id')->get()]);
    }

    public function createRole(): View
    {
        return view('staff.role', ['r' => null, 'groups' => $this->permissionGroups(), 'has' => []]);
    }

    public function editRole(Role $role): View
    {
        $all = Permission::query()->pluck('slug')->all();

        return view('staff.role', [
            'r' => $role,
            'groups' => $this->permissionGroups(),
            'has' => $role->isAdmin() ? $all : $role->permissions()->pluck('slug')->all(),
        ]);
    }

    private function permissionGroups(): array
    {
        return Permission::query()->orderBy('sort_order')->get()->groupBy('group')->all();
    }
}
