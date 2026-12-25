<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Services\Audit;
use App\Support\Permissions;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function index(): View
    {
        return view('admin.roles.index', [
            'roles' => Role::with('permissions')->withCount('users')->orderBy('id')->get(),
            'permissions' => Permission::orderBy('id')->get(),
            'superOnly' => Permissions::SUPER_ADMIN_ONLY,
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        abort_if($role->name === Role::SUPER_ADMIN, 422, 'The super-admin role always has every permission.');
        $data = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(array_diff(array_keys(Permissions::ALL), Permissions::SUPER_ADMIN_ONLY))],
        ]);

        $before = $role->permissions()->pluck('name')->all();
        $ids = Permission::whereIn('name', $data['permissions'] ?? [])->pluck('id');
        $role->permissions()->sync($ids);
        Audit::log('role.updated', $role, ['permissions' => ['from' => $before, 'to' => $role->permissions()->pluck('name')->all()]]);

        return back()->with('status', "Role {$role->label} updated.");
    }
}
