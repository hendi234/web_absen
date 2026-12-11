<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class BackupController extends Controller
{
    public function index()
    {
        if (View::exists('superadmin.backup.index')) {
            return view('superadmin.backup.index');
        }

        return view('placeholder');
    }
}
