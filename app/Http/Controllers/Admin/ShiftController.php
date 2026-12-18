<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ShiftController extends Controller
{
    public function index()
    {
        $shifts = Shift::latest()->get();
        return view('admin.shift.index', compact('shifts'));
    }

    public function create()
    {
        $hari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        return view('admin.shift.create', compact('hari'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_shift' => 'required|string|max:255',
            'jam_masuk' => 'required',
            'jam_pulang' => 'required',
            'hari_kerja' => 'required|array|min:1',
            'toleransi_menit' => 'required|integer|min:0',
            'session_mode' => 'nullable|in:follow_division,single,multi',
        ]);

        Shift::create([
            'nama_shift' => $request->nama_shift,
            'jam_masuk' => $request->jam_masuk,
            'jam_pulang' => $request->jam_pulang,
            'jam_istirahat_mulai' => $request->jam_istirahat_mulai,
            'jam_istirahat_selesai' => $request->jam_istirahat_selesai,
            'pola_kerja' => $request->hari_kerja,
            'toleransi_menit' => $request->toleransi_menit,
            'is_auto_overtime' => $request->has('is_auto_overtime') ? true : false,
            'session_mode' => $request->input('session_mode') ?: Shift::SESSION_MODE_FOLLOW_DIVISION,
        ]);

        $routePrefix = Auth::user()->id_roles == 1 ? 'superadmin.' : 'admin.';
        return redirect()->route($routePrefix . 'shift.index')->with('success', 'Shift berhasil ditambahkan.');
    }

    public function edit(Shift $shift)
    {
        $hari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        return view('admin.shift.edit', compact('shift', 'hari'));
    }

    public function update(Request $request, Shift $shift)
    {
        $request->validate([
            'nama_shift' => 'required|string|max:255',
            'jam_masuk' => 'required',
            'jam_pulang' => 'required',
            'hari_kerja' => 'required|array|min:1',
            'toleransi_menit' => 'required|integer|min:0',
            'session_mode' => 'nullable|in:follow_division,single,multi',
        ]);

        $shift->update([
            'nama_shift' => $request->nama_shift,
            'jam_masuk' => $request->jam_masuk,
            'jam_pulang' => $request->jam_pulang,
            'jam_istirahat_mulai' => $request->jam_istirahat_mulai,
            'jam_istirahat_selesai' => $request->jam_istirahat_selesai,
            'pola_kerja' => $request->hari_kerja,
            'toleransi_menit' => $request->toleransi_menit,
            'is_auto_overtime' => $request->has('is_auto_overtime') ? true : false,
            'session_mode' => $request->input('session_mode') ?: Shift::SESSION_MODE_FOLLOW_DIVISION,
        ]);

        $routePrefix = Auth::user()->id_roles == 1 ? 'superadmin.' : 'admin.';
        return redirect()->route($routePrefix . 'shift.index')->with('success', 'Shift berhasil diperbarui.');
    }

    public function destroy(Shift $shift)
    {
        $shift->delete();
        $routePrefix = Auth::user()->id_roles == 1 ? 'superadmin.' : 'admin.';
        return redirect()->route($routePrefix . 'shift.index')->with('success', 'Shift berhasil dihapus.');
    }
}
