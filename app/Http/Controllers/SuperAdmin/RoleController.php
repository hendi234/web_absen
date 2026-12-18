<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class RoleController extends Controller
{
    /**
     * Display a listing of roles.
     */
    public function index()
    {
        $roles = Role::withCount('users')->orderBy('id', 'asc')->paginate(10);
        return view('superadmin.role.index', compact('roles'));
    }

    /**
     * Show the form for creating a new role.
     */
    public function create()
    {
        return view('superadmin.role.create');
    }

    /**
     * Store a newly created role in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:roles,name',
            'guard_name' => 'nullable|string|max:255',
        ], [
            'name.required' => 'Nama role wajib diisi',
            'name.unique' => 'Nama role sudah digunakan',
            'name.max' => 'Nama role maksimal 255 karakter',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route('superadmin.roles.create')
                ->withErrors($validator)
                ->withInput();
        }

        $role = Role::create([
            'name' => $request->name,
            'guard_name' => $request->guard_name ?? 'web',
            'desc' => $request->desc ?? '',
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ]);

        return redirect()
            ->route('superadmin.roles.index')
            ->with('success', '✅ Role "' . $role->name . '" berhasil ditambahkan');
    }

    /**
     * Display the specified role.
     */
    public function show(Role $role)
    {
        $role->load('users');
        return view('superadmin.role.show', compact('role'));
    }

    /**
     * Show the form for editing the specified role.
     */
    public function edit(Role $role)
    {
        return view('superadmin.role.edit', compact('role'));
    }

    /**
     * Update the specified role in storage.
     */
    public function update(Request $request, Role $role)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:roles,name,' . $role->id,
            'guard_name' => 'nullable|string|max:255',
        ], [
            'name.required' => 'Nama role wajib diisi',
            'name.unique' => 'Nama role sudah digunakan',
            'name.max' => 'Nama role maksimal 255 karakter',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route('superadmin.roles.edit', $role->id)
                ->withErrors($validator)
                ->withInput();
        }

        $role->update([
            'name' => $request->name,
            'guard_name' => $request->guard_name ?? 'web',
            'desc' => $request->desc ?? '',
            'updated_by' => Auth::id(),
        ]);

        return redirect()
            ->route('superadmin.roles.index')
            ->with('success', '✅ Role "' . $role->name . '" berhasil diperbarui');
    }

    /**
     * Remove the specified role from storage.
     */
    public function destroy(Role $role)
    {
        if ($role->users()->count() > 0) {
            return redirect()
                ->route('superadmin.roles.index')
                ->with('error', '❌ Role "' . $role->name . '" tidak bisa dihapus karena masih memiliki ' . $role->users()->count() . ' user');
        }

        $roleName = $role->name;
        $role->delete();

        return redirect()
            ->route('superadmin.roles.index')
            ->with('success', '✅ Role "' . $roleName . '" berhasil dihapus');
    }

    /**
     * Restore a soft-deleted role.
     */
    public function restore($id)
    {
        $role = Role::withTrashed()->findOrFail($id);
        $role->restore();

        return redirect()
            ->route('superadmin.roles.index')
            ->with('success', '✅ Role "' . $role->name . '" berhasil dipulihkan');
    }

    /**
     * Force delete a role.
     */
    public function forceDelete($id)
    {
        $role = Role::withTrashed()->findOrFail($id);
        $roleName = $role->name;
        $role->forceDelete();

        return redirect()
            ->route('superadmin.roles.index')
            ->with('success', '✅ Role "' . $roleName . '" berhasil dihapus permanen');
    }
}

