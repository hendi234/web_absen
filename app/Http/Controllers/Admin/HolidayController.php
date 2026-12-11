<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Holiday;
use Illuminate\Support\Facades\View;

class HolidayController extends Controller
{
    public function index()
    {
        $holidays = Holiday::orderBy('tanggal', 'asc')->paginate(15);

        if (View::exists('admin.holiday.index')) {
            return view('admin.holiday.index', compact('holidays'));
        }

        return view('placeholder');
    }

    public function create()
    {
        if (View::exists('admin.holiday.create')) {
            return view('admin.holiday.create');
        }

        return view('placeholder');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_hari_libur' => 'required|string|max:255',
            'tanggal'         => 'required|date',
            'keterangan'      => 'nullable|string',
        ]);

        Holiday::create($request->only('nama_hari_libur', 'tanggal', 'keterangan'));

        return redirect()->route('admin.holiday.index')->with('success', 'Hari libur berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $holiday = Holiday::findOrFail($id);

        if (View::exists('admin.holiday.edit')) {
            return view('admin.holiday.edit', compact('holiday'));
        }

        return view('placeholder');
    }

    public function update(Request $request, $id)
    {
        $holiday = Holiday::findOrFail($id);

        $request->validate([
            'nama_hari_libur' => 'required|string|max:255',
            'tanggal'         => 'required|date',
            'keterangan'      => 'nullable|string',
        ]);

        $holiday->update($request->only('nama_hari_libur', 'tanggal', 'keterangan'));

        return redirect()->route('admin.holiday.index')->with('success', 'Hari libur berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $holiday = Holiday::findOrFail($id);
        $holiday->delete();

        return redirect()->route('admin.holiday.index')->with('success', 'Hari libur berhasil dihapus.');
    }
}
