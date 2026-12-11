<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class KomponenGajiController extends Controller
{
    public function index()
    {
        return view('placeholder');
    }

    public function create()
    {
        return view('placeholder');
    }

    public function store(Request $request)
    {
        return redirect()->route('admin.komponen-gaji.index')->with('info', 'Fitur ini sedang dikerjakan.');
    }

    public function show($id)
    {
        return view('placeholder');
    }

    public function edit($id)
    {
        return view('placeholder');
    }

    public function update(Request $request, $id)
    {
        return redirect()->route('admin.komponen-gaji.index')->with('info', 'Fitur ini sedang dikerjakan.');
    }

    public function destroy($id)
    {
        return redirect()->route('admin.komponen-gaji.index')->with('info', 'Fitur ini sedang dikerjakan.');
    }
}
