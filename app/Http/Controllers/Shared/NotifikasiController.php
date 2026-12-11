<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class NotifikasiController extends Controller
{
    public function index()
    {
        if (View::exists('shared.notifikasi.index')) {
            return view('shared.notifikasi.index');
        }

        return view('placeholder');
    }
}
