<?php

namespace App\Http\Controllers\Atasan;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class MonitoringController extends Controller
{
    public function index()
    {
        if (View::exists('atasan.monitoring.index')) {
            return view('atasan.monitoring.index');
        }

        return view('placeholder');
    }

    public function detail($id)
    {
        if (View::exists('atasan.monitoring.detail')) {
            return view('atasan.monitoring.detail', compact('id'));
        }

        return view('placeholder');
    }
}
