<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Division;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DivisionController extends Controller
{
    public function index()
    {
        $divisions = Division::withCount('employes')->orderBy('id', 'desc')->paginate(10);
        return view('admin.divisions.index', compact('divisions'));
    }

    public function create()
    {
        return view('admin.divisions.create');
    }

    public function store(Request $request)
    {
        $request->validate(['name' => 'required|string|max:255|unique:divisions,name']);

        Division::create([
            'name' => $request->name,
            'is_lapangan' => $request->has('is_lapangan') ? true : false,
            'is_bd' => $request->has('is_bd') ? true : false,
        ]);

        $routePrefix = Auth::user()->id_roles == 1 ? 'superadmin.' : 'admin.';
        return redirect()->route($routePrefix . 'divisions.index')->with('success', 'Divisi berhasil ditambahkan.');
    }

    public function show(Division $division)
    {
        return view('admin.divisions.show', compact('division'));
    }

    public function edit(Division $division)
    {
        return view('admin.divisions.edit', compact('division'));
    }

    public function update(Request $request, Division $division)
    {
        $request->validate(['name' => 'required|string|max:255|unique:divisions,name,' . $division->id]);

        $division->update([
            'name' => $request->name,
            'is_lapangan' => $request->has('is_lapangan') ? true : false,
            'is_bd' => $request->has('is_bd') ? true : false,
        ]);

        $routePrefix = Auth::user()->id_roles == 1 ? 'superadmin.' : 'admin.';
        return redirect()->route($routePrefix . 'divisions.index')->with('success', 'Divisi berhasil diperbarui.');
    }

    public function destroy(Division $division)
    {
        $routePrefix = Auth::user()->id_roles == 1 ? 'superadmin.' : 'admin.';
        $jumlahKaryawan = $division->employes()->count();

        if ($jumlahKaryawan > 0) {
            return redirect()
                ->route($routePrefix . 'divisions.index')
                ->with('error', "Divisi \"{$division->name}\" tidak dapat dihapus karena masih digunakan oleh {$jumlahKaryawan} karyawan.");
        }

        try {
            $division->delete();

            return redirect()
                ->route($routePrefix . 'divisions.index')
                ->with('success', 'Divisi berhasil dihapus.');
        } catch (QueryException $e) {
            return redirect()
                ->route($routePrefix . 'divisions.index')
                ->with('error', "Divisi \"{$division->name}\" tidak dapat dihapus karena masih terkait dengan data lain.");
        }
    }
}
