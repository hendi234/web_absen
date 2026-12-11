<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Employe;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class FaceRegistrationController extends Controller
{
    public function showRegisterFace(Request $request)
    {
        /** @var User|null $user */
        $user = Auth::user();

        /** @var Employe|null $employe */
        $employe = $user?->employe;

        $viewName = view()->exists('karyawan.profile.register-face')
            ? 'karyawan.profile.register-face'
            : 'profile.register-face';

        return view($viewName, [
            'user' => $user,
            'employe' => $employe,
        ]);
    }

    public function storeRegisterFace(Request $request)
    {
        $request->validate([
            'face_descriptor' => ['required', 'string'],
            'avatar_url'      => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
            'redirect_to'     => ['nullable', 'string'],
        ]);

        /** @var User|null $user */
        $user = Auth::user();

        /** @var Employe|null $employe */
        $employe = $user?->employe;

        if (!$employe) {
            return back()->with('error', 'Data pegawai tidak ditemukan.');
        }

        $decodedDescriptor = json_decode($request->input('face_descriptor'), true);
        if (!is_array($decodedDescriptor) || count($decodedDescriptor) === 0) {
            return back()->with('error', 'Data descriptor wajah tidak valid. Silakan scan ulang wajah Anda.');
        }

        $employeUpdate = [
            'face_descriptor' => json_encode($decodedDescriptor),
        ];

        if ($request->hasFile('avatar_url')) {
            // 1. Simpan file khusus registrasi/verifikasi wajah (tidak diubah saat user edit foto profil)
            $facePath = $request->file('avatar_url')->store('faces', 'public');
            $employeUpdate['avatar_url'] = $facePath;

            // 2. Salin ke folder profil (karyawan/) agar masuk ke foto profil tanpa mengganggu data wajah
            $profileFilename = time() . '_profile_' . basename($facePath);
            $faceBytes = Storage::disk('public')->get($facePath);
            if ($faceBytes !== null) {
                Storage::disk('public')->put('karyawan/' . $profileFilename, $faceBytes);

                if ($user) {
                    if ($user->avatar_url && Storage::disk('public')->exists('karyawan/' . $user->avatar_url)) {
                        Storage::disk('public')->delete('karyawan/' . $user->avatar_url);
                    }

                    $userUpdate = ['avatar_url' => $profileFilename];
                    if (Schema::hasColumn('users', 'avatar')) {
                        $userUpdate['avatar'] = 'karyawan/' . $profileFilename;
                    }
                    $user->update($userUpdate);
                }
            }
        }

        $employe->update($employeUpdate);

        $roleId = (int) ($user?->id_roles ?? $user?->role_id ?? 4);
        $defaultHome = $roleId === 3 && Route::has('atasan.dashboard')
            ? route('atasan.dashboard')
            : (Route::has('karyawan.dashboard') ? route('karyawan.dashboard') : url('/dashboard'));

        $redirectTo = $request->input('redirect_to');
        $safeRedirect = ($redirectTo && str_starts_with($redirectTo, url('/')))
            ? $redirectTo
            : $defaultHome;

        return redirect($safeRedirect)->with('success', 'Registrasi wajah berhasil disimpan.');
    }

    public function index(Request $request)
    {
        return $this->showRegisterFace($request);
    }

    public function create(Request $request)
    {
        return $this->showRegisterFace($request);
    }

    public function store(Request $request)
    {
        return $this->storeRegisterFace($request);
    }
}
