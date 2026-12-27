<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Roles;

use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    /**
     * Liste des rôles, avec recherche libre et filtre par permission.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->input('q'));
        $selectedPermissions = array_values(array_filter((array) $request->input('permissions', [])));

        $roles = Role::with('permissions')
            ->withCount('permissions')
            ->when($search !== '', function ($query) use ($search) {
                $query->where('name', 'like', '%' . $search . '%');
            })
            ->when(! empty($selectedPermissions), function ($query) use ($selectedPermissions) {
                $query->whereHas('permissions', function ($permissionQuery) use ($selectedPermissions) {
                    $permissionQuery->whereIn('name', $selectedPermissions);
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $permissions = Permission::orderBy('name')->pluck('name');

        return view('admin.roles.index', compact('roles', 'permissions'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|unique:roles,name',
        ]);

        Role::create(['name' => $request->name]);

        return redirect()->route('roles.index');
    }

    public function update(Request $request, Role $role)
    {
        if (Roles::estSysteme($role->name)) {
            return redirect()->route('roles.index')->with('error', __('trans.role_systeme'));
        }

        $request->validate([
            'name' => 'required|unique:roles,name,' . $role->id,
        ]);

        $role->update(['name' => $request->name]);

        return redirect()->route('roles.index');
    }

    public function destroy(Role $role)
    {
        if (Roles::estSysteme($role->name)) {
            return redirect()->route('roles.index')->with('error', __('trans.role_systeme'));
        }

        $role->delete();

        return redirect()->route('roles.index');
    }
}
