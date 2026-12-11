<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class DashboardController extends Controller
{
    public function index()
    {
        if (View::exists('finance.dashboard')) {
            return view('finance.dashboard');
        }

        return view('placeholder');
    }
}
