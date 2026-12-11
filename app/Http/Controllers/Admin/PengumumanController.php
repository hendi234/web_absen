<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengumuman;
use App\Models\Division;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class PengumumanController extends Controller
{
    public function index()
    {
        $pengumuman = Pengumuman::with('divisions')->latest()->paginate(10);
        return view('admin.pengumuman.index', compact('pengumuman'));
    }

    public function create()
    {
        $divisions = Division::where('name', '!=', 'Admin')->get();
        return view('admin.pengumuman.create', compact('divisions'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'judul' => 'required|string|max:255',
            'kategori' => 'required|in:MOTIVASI,INFO,PENGUMUMAN',
            'isi' => 'required|string',
            'target_role' => 'required|string',
            'status_aktif' => 'required|boolean',
        ]);

        Pengumuman::create($validated);

        $routePrefix = Auth::user()->id_roles == 1 ? 'superadmin.' : 'admin.';
        return redirect()->route($routePrefix . 'pengumuman.index')->with('success', 'Pengumuman berhasil ditambahkan.');
    }

    public function edit(Pengumuman $pengumuman)
    {
        $divisions = Division::where('name', '!=', 'Admin')->get();
        return view('admin.pengumuman.edit', compact('pengumuman', 'divisions'));
    }

    public function update(Request $request, Pengumuman $pengumuman)
    {
        $validated = $request->validate([
            'judul' => 'required|string|max:255',
            'kategori' => 'required|in:MOTIVASI,INFO,PENGUMUMAN',
            'isi' => 'required|string',
            'target_role' => 'required|string',
            'status_aktif' => 'required|boolean',
        ]);

        $pengumuman->update($validated);

        $routePrefix = Auth::user()->id_roles == 1 ? 'superadmin.' : 'admin.';
        return redirect()->route($routePrefix . 'pengumuman.index')->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function destroy(Pengumuman $pengumuman)
    {
        $pengumuman->delete();
        $routePrefix = Auth::user()->id_roles == 1 ? 'superadmin.' : 'admin.';
        return redirect()->route($routePrefix . 'pengumuman.index')->with('success', 'Pengumuman berhasil dihapus.');
    }
}
