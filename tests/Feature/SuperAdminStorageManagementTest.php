<?php

namespace Tests\Feature;

use App\Models\Employe;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SuperAdminStorageManagementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_non_superadmin_cannot_access_storage_management(): void
    {
        $empId = Employe::query()->value('id');
        $karyawan = User::create([
            'name' => 'Test Karyawan Storage',
            'email' => 'karyawan.storage.' . uniqid() . '@example.com',
            'nip' => 'KST' . random_int(100000, 999999),
            'password' => Hash::make('secret123'),
            'id_roles' => 4,
            'id_employes' => $empId,
            'division_id' => 1,
            'branch_id' => 1,
            'permissions' => [],
        ]);

        $this->actingAs($karyawan)
            ->get(route('superadmin.backup.index'))
            ->assertStatus(403);
    }

    public function test_superadmin_can_preview_and_safely_cleanup_attendance_range_only(): void
    {
        Storage::fake('public');

        // Seed file simulasi di disk fake (tidak menyentuh storage asli)
        Storage::disk('public')->put('absensi_images/2025-01-10/foto1.jpg', str_repeat('a', 1024));
        Storage::disk('public')->put('absensi_images/2025-01-15/foto2.jpg', str_repeat('b', 2048));
        Storage::disk('public')->put('absensi_images/2026-12-10/foto3.jpg', str_repeat('c', 1024));
        Storage::disk('public')->put('karyawan/avatar.jpg', 'protected-avatar');
        Storage::disk('public')->put('faces/face1.jpg', 'protected-face');

        $empId = Employe::query()->value('id');
        $superAdmin = User::create([
            'name' => 'Owner SuperAdmin Storage',
            'email' => 'sa.storage.' . uniqid() . '@example.com',
            'nip' => 'SAS' . random_int(100000, 999999),
            'password' => Hash::make('rahasia123'),
            'id_roles' => 1,
            'id_employes' => $empId,
            'division_id' => 1,
            'branch_id' => 1,
            'permissions' => ['system_settings' => true],
        ]);

        // 1. Halaman index tampil 200
        $this->actingAs($superAdmin)
            ->get(route('superadmin.backup.index'))
            ->assertStatus(200)
            ->assertSee('Manajemen Storage');

        // 2. Preview rentang 2025-01
        $this->actingAs($superAdmin)
            ->postJson(route('superadmin.backup.preview'), [
                'preset' => 'custom',
                'from_month' => '2025-01',
                'to_month' => '2025-01',
            ])
            ->assertStatus(200)
            ->assertJsonPath('preview.folders_count', 2)
            ->assertJsonPath('preview.files_count', 2);

        // 3. Password salah -> ditolak, file tetap ada
        $this->actingAs($superAdmin)
            ->post(route('superadmin.backup.cleanup-attendance'), [
                'preset' => 'custom',
                'from_month' => '2025-01',
                'to_month' => '2025-01',
                'password' => 'salah-password',
                'confirm_word' => 'HAPUS',
            ])
            ->assertRedirect(route('superadmin.backup.index'))
            ->assertSessionHas('error');

        $this->assertTrue(Storage::disk('public')->exists('absensi_images/2025-01-10/foto1.jpg'));

        // 4. Kata konfirmasi bukan HAPUS -> ditolak
        $this->actingAs($superAdmin)
            ->post(route('superadmin.backup.cleanup-attendance'), [
                'preset' => 'custom',
                'from_month' => '2025-01',
                'to_month' => '2025-01',
                'password' => 'rahasia123',
                'confirm_word' => 'BATAL',
            ])
            ->assertRedirect(route('superadmin.backup.index'))
            ->assertSessionHas('error');

        // 5. Password benar + HAPUS -> hanya rentang 2025-01 yang dihapus, data lain & protected utuh
        $this->actingAs($superAdmin)
            ->post(route('superadmin.backup.cleanup-attendance'), [
                'preset' => 'custom',
                'from_month' => '2025-01',
                'to_month' => '2025-01',
                'password' => 'rahasia123',
                'confirm_word' => 'HAPUS',
            ])
            ->assertRedirect(route('superadmin.backup.index'))
            ->assertSessionHas('success');

        $this->assertFalse(Storage::disk('public')->exists('absensi_images/2025-01-10/foto1.jpg'));
        $this->assertFalse(Storage::disk('public')->exists('absensi_images/2025-01-15/foto2.jpg'));
        $this->assertTrue(Storage::disk('public')->exists('absensi_images/2026-12-10/foto3.jpg'));
        $this->assertTrue(Storage::disk('public')->exists('karyawan/avatar.jpg'));
        $this->assertTrue(Storage::disk('public')->exists('faces/face1.jpg'));
    }
}
