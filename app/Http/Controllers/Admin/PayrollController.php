<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PayrollController extends Controller
{
    public function index()
    {
        return view('placeholder');
    }

    public function store(Request $request)
    {
        return redirect()->route('admin.payroll.index')->with('info', 'Fitur ini sedang dikerjakan.');
    }

    public function hitung($id)
    {
        return redirect()->route('admin.payroll.index')->with('info', 'Fitur ini sedang dikerjakan.');
    }

    public function submitApproval($id)
    {
        return redirect()->route('admin.payroll.index')->with('info', 'Fitur ini sedang dikerjakan.');
    }
}
