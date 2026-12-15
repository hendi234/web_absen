<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Pengumuman;
use App\Services\ImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class PengumumanController extends Controller
{
    public function __construct(
        protected ImageService $imageService
    ) {}

    public function index()
    {
        $pengumuman = Pengumuman::with('divisions')->latest()->paginate(10);
        return view('admin.pengumuman.index', compact('pengumuman'));
    }

    public function create()
    {
        $divisions = Division::where('name', '!=', 'Admin')->orderBy('name')->get();
        return view('admin.pengumuman.create', compact('divisions'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'judul' => 'required|string|max:255',
            'kategori' => 'required|in:MOTIVASI,INFO,PENGUMUMAN',
            'isi' => 'required|string',
            'target_role' => 'required|string|in:semua,karyawan,manager',
            'status_aktif' => 'required|boolean',
            'tanggal_publikasi' => 'nullable|date',
            'link_video' => 'nullable|url|max:500',
            'gambar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'file_pdf' => 'nullable|file|mimes:pdf|max:5120',
            'target_division_ids' => 'nullable|array',
            'target_division_ids.*' => 'integer|exists:divisions,id',
        ]);

        $divisionIds = $validated['target_division_ids'] ?? [];
        unset($validated['target_division_ids'], $validated['gambar'], $validated['file_pdf']);

        if ($request->hasFile('gambar')) {
            $validated['gambar'] = $this->imageService->storeOptimizedUploadedImage(
                $request->file('gambar'),
                'pengumuman',
                1280,
                82
            );
        }

        if ($request->hasFile('file_pdf')) {
            $validated['file_pdf'] = $request->file('file_pdf')->store('pengumuman', 'public');
        }

        $pengumuman = Pengumuman::create($validated);
        $pengumuman->divisions()->sync($divisionIds);

        $routePrefix = Auth::user()->id_roles == 1 ? 'superadmin.' : 'admin.';
        return redirect()->route($routePrefix . 'pengumuman.index')->with('success', 'Pengumuman berhasil ditambahkan.');
    }

    public function edit(Pengumuman $pengumuman)
    {
        $pengumuman->load('divisions');
        $divisions = Division::where('name', '!=', 'Admin')->orderBy('name')->get();
        return view('admin.pengumuman.edit', compact('pengumuman', 'divisions'));
    }

    public function update(Request $request, Pengumuman $pengumuman)
    {
        $validated = $request->validate([
            'judul' => 'required|string|max:255',
            'kategori' => 'required|in:MOTIVASI,INFO,PENGUMUMAN',
            'isi' => 'required|string',
            'target_role' => 'required|string|in:semua,karyawan,manager',
            'status_aktif' => 'required|boolean',
            'tanggal_publikasi' => 'nullable|date',
            'link_video' => 'nullable|url|max:500',
            'gambar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'file_pdf' => 'nullable|file|mimes:pdf|max:5120',
            'hapus_gambar' => 'nullable|boolean',
            'hapus_file_pdf' => 'nullable|boolean',
            'target_division_ids' => 'nullable|array',
            'target_division_ids.*' => 'integer|exists:divisions,id',
        ]);

        $divisionIds = $validated['target_division_ids'] ?? [];
        $hapusGambar = (bool) ($validated['hapus_gambar'] ?? false);
        $hapusPdf = (bool) ($validated['hapus_file_pdf'] ?? false);
        unset(
            $validated['target_division_ids'],
            $validated['gambar'],
            $validated['file_pdf'],
            $validated['hapus_gambar'],
            $validated['hapus_file_pdf']
        );

        if ($request->hasFile('gambar')) {
            if ($pengumuman->gambar && Storage::disk('public')->exists($pengumuman->gambar)) {
                Storage::disk('public')->delete($pengumuman->gambar);
            }
            $validated['gambar'] = $this->imageService->storeOptimizedUploadedImage(
                $request->file('gambar'),
                'pengumuman',
                1280,
                82
            );
        } elseif ($hapusGambar) {
            if ($pengumuman->gambar && Storage::disk('public')->exists($pengumuman->gambar)) {
                Storage::disk('public')->delete($pengumuman->gambar);
            }
            $validated['gambar'] = null;
        }

        if ($request->hasFile('file_pdf')) {
            if ($pengumuman->file_pdf && Storage::disk('public')->exists($pengumuman->file_pdf)) {
                Storage::disk('public')->delete($pengumuman->file_pdf);
            }
            $validated['file_pdf'] = $request->file('file_pdf')->store('pengumuman', 'public');
        } elseif ($hapusPdf) {
            if ($pengumuman->file_pdf && Storage::disk('public')->exists($pengumuman->file_pdf)) {
                Storage::disk('public')->delete($pengumuman->file_pdf);
            }
            $validated['file_pdf'] = null;
        }

        $pengumuman->update($validated);
        $pengumuman->divisions()->sync($divisionIds);

        $routePrefix = Auth::user()->id_roles == 1 ? 'superadmin.' : 'admin.';
        return redirect()->route($routePrefix . 'pengumuman.index')->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function destroy(Pengumuman $pengumuman)
    {
        if ($pengumuman->gambar && Storage::disk('public')->exists($pengumuman->gambar)) {
            Storage::disk('public')->delete($pengumuman->gambar);
        }
        if ($pengumuman->file_pdf && Storage::disk('public')->exists($pengumuman->file_pdf)) {
            Storage::disk('public')->delete($pengumuman->file_pdf);
        }

        $pengumuman->divisions()->detach();
        $pengumuman->delete();

        $routePrefix = Auth::user()->id_roles == 1 ? 'superadmin.' : 'admin.';
        return redirect()->route($routePrefix . 'pengumuman.index')->with('success', 'Pengumuman berhasil dihapus.');
    }
}
