<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;

class ProfileController extends Controller
{
    /**
     * Mendapatkan prefix role berdasarkan id_roles (1-6)
     */
    private function getRolePrefix(): string
    {
        $roleId = (int) (Auth::user()->id_roles ?? Auth::user()->role_id ?? 5);

        return match ($roleId) {
            1 => 'superadmin',
            2 => 'admin',
            3 => 'management',
            4 => 'atasan',
            5 => 'karyawan',
            6 => 'finance',
            default => 'karyawan',
        };
    }

    /**
     * Menyesuaikan nama view dengan fallback
     */
    private function resolveView(string $viewName, array $data = [])
    {
        $role = $this->getRolePrefix();

        // 🔥 URUTAN PRIORITAS PENGECEKAN VIEW
        $candidates = [
            "profile.{$viewName}",           // 1. Cek folder luar (resources/views/profile/)
            "{$role}.profile.{$viewName}",   // 2. Cek folder role (cth: resources/views/atasan/profile/)
            "{$role}.profil.{$viewName}",    // 3. Cek folder role (cth: resources/views/atasan/profil/)
            "{$role}.{$viewName}",           // 4. Cek langsung di folder role (cth: resources/views/atasan/)
            "shared.profile.{$viewName}",    // 5. Fallback terakhir (jika masih ada sisa file lama)
        ];

        foreach ($candidates as $candidate) {
            if (View::exists($candidate)) {
                return view($candidate, $data);
            }
        }

        // Jika file view benar-benar tidak ada, tampilkan error 404 yang jelas
        abort(404, "File View Profile tidak ditemukan di folder resources/views/.");
    }

    public function index()
    {
        $user = Auth::user();
        return $this->resolveView('index', compact('user'));
    }

    public function edit()
    {
        $user = Auth::user();
        return $this->resolveView('edit', compact('user'));
    }

    public function update(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $rules = [
            'name'  => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:20',
        ];

        // Jika Role 4 (Atasan) atau Role 5 (Karyawan), tambahkan validasi rekening
        if (in_array((int)($user->id_roles ?? $user->role_id), [4, 5])) {
            $rules['no_rekening'] = 'nullable|string|max:50';
            $rules['nama_bank'] = 'nullable|string|max:50';
        }

        if ($request->hasFile('avatar')) {
            $rules['avatar'] = 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048';
        }
        if ($request->hasFile('avatar_url')) {
            $rules['avatar_url'] = 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048';
        }

        $validated = $request->validate($rules);

        $updateData = [
            'name'  => $validated['name'],
            'email' => $validated['email'],
        ];

        if (isset($validated['phone'])) {
            $updateData['phone'] = $validated['phone'];
        }

        $file = $request->file('avatar') ?? $request->file('avatar_url');
        if ($file) {
            if ($user->avatar_url && Storage::disk('public')->exists('karyawan/' . $user->avatar_url)) {
                Storage::disk('public')->delete('karyawan/' . $user->avatar_url);
            }

            $filename = time() . '_' . $file->hashName();
            $file->storeAs('karyawan', $filename, 'public');
            $updateData['avatar_url'] = $filename;
        }

        $user->update($updateData);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password'     => 'required|min:6|confirmed',
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Password saat ini tidak cocok.']);
        }

        $user->update([
            'password' => Hash::make($request->new_password)
        ]);

        return back()->with('success', 'Password berhasil diubah.');
    }

    public function deleteAvatar(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if ($user->avatar_url && Storage::disk('public')->exists('karyawan/' . $user->avatar_url)) {
            Storage::disk('public')->delete('karyawan/' . $user->avatar_url);
        }

        $user->update([
            'avatar_url' => null
        ]);

        // Jika request berasal dari AJAX/Fetch, kembalikan JSON
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Foto profil berhasil dihapus.'
            ]);
        }

        return back()->with('success', 'Foto profil berhasil dihapus.');
    }
}
