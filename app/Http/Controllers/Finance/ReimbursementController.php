<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ReimbursementController extends Controller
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
        return redirect()->route('finance.reimbursement.index')->with('info', 'Fitur ini sedang dikerjakan.');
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
        return redirect()->route('finance.reimbursement.index')->with('info', 'Fitur ini sedang dikerjakan.');
    }

    public function destroy($id)
    {
        return redirect()->route('finance.reimbursement.index')->with('info', 'Fitur ini sedang dikerjakan.');
    }
}
