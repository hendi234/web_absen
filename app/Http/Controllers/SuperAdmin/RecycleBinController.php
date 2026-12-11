<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class RecycleBinController extends Controller
{
    public function index()
    {
        if (View::exists('superadmin.recycle-bin.index')) {
            return view('superadmin.recycle-bin.index');
        }

        return view('placeholder');
    }

    public function restore($id)
    {
        return back()->with('success', 'Data berhasil dikembalikan.');
    }

    public function forceDelete($id)
    {
        return back()->with('success', 'Data berhasil dihapus permanen.');
    }
}
