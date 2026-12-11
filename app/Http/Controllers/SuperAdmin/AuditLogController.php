<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class AuditLogController extends Controller
{
    public function index()
    {
        if (View::exists('superadmin.audit-log.index')) {
            return view('superadmin.audit-log.index');
        }

        return view('placeholder');
    }

    public function show($id)
    {
        if (View::exists('superadmin.audit-log.show')) {
            return view('superadmin.audit-log.show', compact('id'));
        }

        return view('placeholder');
    }
}
