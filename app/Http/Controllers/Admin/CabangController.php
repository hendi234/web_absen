<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cabang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CabangController extends Controller
{
    public function index()
    {
        $cabangs = Cabang::withCount('employes')->orderBy('id', 'desc')->paginate(10);
        return view('admin.cabang.index', compact('cabangs'));
    }

    public function create()
    {
        return view('admin.cabang.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:cabangs,name',
            'timezone' => 'required|string|max:50',
        ]);

        Cabang::create([
            'name' => $request->name,
            'address' => $request->address,
            'timezone' => $request->timezone,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'radius_meter' => $request->radius_meter ?? 100,
        ]);

        $routePrefix = Auth::user()->id_roles == 1 ? 'superadmin.' : 'admin.';
        return redirect()->route($routePrefix . 'cabang.index')->with('success', 'Cabang berhasil ditambahkan.');
    }

    public function show(Cabang $cabang)
    {
        return view('admin.cabang.show', compact('cabang'));
    }

    public function edit(Cabang $cabang)
    {
        return view('admin.cabang.edit', compact('cabang'));
    }

    public function update(Request $request, Cabang $cabang)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:cabangs,name,' . $cabang->id,
            'timezone' => 'required|string|max:50',
        ]);

        $cabang->update([
            'name' => $request->name,
            'address' => $request->address,
            'timezone' => $request->timezone,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'radius_meter' => $request->radius_meter ?? 100,
        ]);

        $routePrefix = Auth::user()->id_roles == 1 ? 'superadmin.' : 'admin.';
        return redirect()->route($routePrefix . 'cabang.index')->with('success', 'Cabang berhasil diperbarui.');
    }

    public function destroy(Cabang $cabang)
    {
        $routePrefix = Auth::user()->id_roles == 1 ? 'superadmin.' : 'admin.';
        $cabang->delete();
        return redirect()->route($routePrefix . 'cabang.index')->with('success', 'Cabang berhasil dihapus.');
    }
}
