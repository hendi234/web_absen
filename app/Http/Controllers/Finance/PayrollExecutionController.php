<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PayrollExecutionController extends Controller
{
    public function index()
    {
        return view('placeholder');
    }

    public function show($id)
    {
        return view('placeholder');
    }

    public function executeTransfer(Request $request, $id)
    {
        return redirect()->route('finance.payroll.index')->with('info', 'Fitur eksekusi transfer sedang dikerjakan.');
    }
}
