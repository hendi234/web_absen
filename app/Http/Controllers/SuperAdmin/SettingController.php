<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class SettingController extends Controller
{
    public function index()
    {
        if (View::exists('superadmin.settings.index')) {
            return view('superadmin.settings.index');
        }

        return view('placeholder');
    }
}
