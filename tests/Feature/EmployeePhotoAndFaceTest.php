<?php

namespace Tests\Feature;

use App\Models\Cabang;
use App\Models\Division;
use App\Models\Employe;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmployeePhotoAndFaceTest extends TestCase
{
    use DatabaseTransactions;

    /** @var array<int, string> */
    private array $createdPublicPaths = [];

    protected function tearDown(): void
    {
        if (!empty($this->createdPublicPaths)) {
            Storage::disk('public')->delete(array_unique($this->createdPublicPaths));
            $this->createdPublicPaths = [];
        }

        parent::tearDown();
    }

    private function trackPublicPath(?string $path): void
    {
        if ($path !== null && $path !== '') {
            $this->createdPublicPaths[] = $path;
        }
    }

    private function makeDescriptor(float $seed = 0.125): string
    {
        $values = [];
        for ($i = 0; $i < 128; $i++) {
            $values[] = round($seed + ($i * 0.001), 6);
        }

        return json_encode($values);
    }

    private function createBranch(): Cabang
    {
        return Cabang::create([
            'name'         => 'Cabang EmpTest ' . uniqid(),
            'address'      => 'Jl. Test Jakarta',
            'latitude'     => -6.200000,
            'longitude'    => 106.816666,
            'radius_meter' => 100,
            'timezone'     => 'Asia/Jakarta',
        ]);
    }

    private function createDivision(): Division
    {
        return Division::create([
            'name'        => 'Divisi EmpTest ' . uniqid(),
            'is_lapangan' => false,
        ]);
    }

    private function createAdminUser(Cabang $cabang, Division $division): User
    {
        $unique = uniqid('adm_', true);
        $nip = substr(preg_replace('/\D/', '', md5($unique)), 0, 12);

        $emp = Employe::create([
            'name'            => 'Admin HRD Test',
            'nip'             => $nip,
            'email'           => $unique . '@example.test',
            'position'        => 'HRD',
            'education'       => 'S1',
            'join_date'       => '2026-01-01',
            'division_id'     => $division->id,
            'cabang_id'       => $cabang->id,
            'is_office_bound' => true,
            'status'          => 'Aktif',
            'created_by'      => 1,
            'updated_by'      => 1,
        ]);

        return User::create([
            'name'        => 'Admin HRD Test',
            'nip'         => $nip,
            'email'       => $unique . '@example.test',
            'password'    => bcrypt('password'),
            'id_roles'    => 2,
            'role_id'     => 2,
            'id_employes' => $emp->id,
            'division_id' => $division->id,
            'cabang_id'   => $cabang->id,
            'permissions' => User::defaultModulePermissionsForRoleId(2),
        ]);
    }

    private function createTargetEmployee(Cabang $cabang, Division $division, ?string $avatarName = null, ?string $facePath = null, ?string $descriptor = null): Employe
    {
        $unique = uniqid('emp_', true);
        $nip = substr(preg_replace('/\D/', '', md5($unique)), 0, 12);

        $employe = Employe::create([
            'name'            => 'Karyawan Target ' . $unique,
            'nip'             => $nip,
            'email'           => $unique . '@example.test',
            'position'        => 'Staff',
            'education'       => 'S1',
            'join_date'       => '2026-01-01',
            'division_id'     => $division->id,
            'cabang_id'       => $cabang->id,
            'is_office_bound' => true,
            'avatar'          => $facePath,
            'face_descriptor' => $descriptor,
            'status'          => 'Aktif',
            'created_by'      => 1,
            'updated_by'      => 1,
        ]);

        User::create([
            'name'        => $employe->name,
            'nip'         => $nip,
            'email'       => $employe->email,
            'password'    => bcrypt('password'),
            'id_roles'    => 4,
            'role_id'     => 4,
            'id_employes' => $employe->id,
            'division_id' => $division->id,
            'cabang_id'   => $cabang->id,
            'avatar_url'  => $avatarName,
            'permissions' => [],
        ]);

        return $employe->fresh('user');
    }

    public function test_admin_store_employee_saves_photo_to_public_disk_and_face_descriptor_to_employes(): void
    {
        $cabang = $this->createBranch();
        $division = $this->createDivision();
        $admin = $this->createAdminUser($cabang, $division);

        $unique = uniqid('new_', true);
        $nip = substr(preg_replace('/\D/', '', md5($unique)), 0, 12);
        $email = $unique . '@example.test';
        $descriptor = $this->makeDescriptor(0.25);

        $response = $this->actingAs($admin)->post(route('admin.employees.store'), [
            'name'                  => 'Budi Baru',
            'nip'                   => $nip,
            'email'                 => $email,
            'division_id'           => $division->id,
            'cabang_id'             => $cabang->id,
            'position'              => 'Staff IT',
            'is_office_bound'       => '1',
            'join_date'             => '2026-02-01',
            'education'             => 'S1',
            'role_id'               => 4,
            'status'                => 'Aktif',
            'password'              => 'secret123',
            'password_confirmation' => 'secret123',
            'avatar_url'            => UploadedFile::fake()->image('wajah_baru.jpg', 320, 320),
            'face_descriptor'       => $descriptor,
        ]);

        $response->assertRedirect(route('admin.employees.index'));
        $response->assertSessionHas('success');

        $employe = Employe::with('user')->where('nip', $nip)->firstOrFail();
        $user = $employe->user;
        $this->assertNotNull($user);

        $rawAvatar = $user->getRawOriginal('avatar_url');
        $this->trackPublicPath($rawAvatar ? 'karyawan/' . $rawAvatar : null);
        $this->trackPublicPath($employe->avatar);

        // 1. Foto profil tersimpan di storage/app/public/karyawan/ (bukan public/karyawan/)
        $this->assertNotEmpty($rawAvatar);
        $this->assertTrue(Storage::disk('public')->exists('karyawan/' . $rawAvatar));
        $this->assertFalse(Storage::disk('public')->exists('public/karyawan/' . $rawAvatar));
        $this->assertSame($rawAvatar, $user->avatar_url);
        $this->assertNotNull($user->getAvatarUrl());
        $this->assertStringEndsWith('/storage/karyawan/' . $rawAvatar, $user->getAvatarUrl());

        // 2. Foto referensi wajah tersimpan di storage/app/public/faces/ & kolom employes.avatar
        $this->assertNotEmpty($employe->avatar);
        $this->assertStringStartsWith('faces/', $employe->avatar);
        $this->assertTrue(Storage::disk('public')->exists($employe->avatar));

        // 3. face_descriptor tersimpan di tabel employes (array 128 float valid)
        $this->assertNotEmpty($employe->face_descriptor);
        $decoded = json_decode($employe->face_descriptor, true);
        $this->assertIsArray($decoded);
        $this->assertCount(128, $decoded);
        $this->assertEqualsWithDelta(0.25, $decoded[0], 0.00001);
    }

    public function test_admin_update_employee_replaces_photo_cleans_old_files_and_updates_employes_face_descriptor(): void
    {
        $cabang = $this->createBranch();
        $division = $this->createDivision();
        $admin = $this->createAdminUser($cabang, $division);

        $oldAvatar = 'test_old_' . uniqid() . '.jpg';
        $oldFace = 'faces/test_old_' . uniqid() . '.jpg';
        Storage::disk('public')->put('karyawan/' . $oldAvatar, 'old-avatar-bytes');
        Storage::disk('public')->put($oldFace, 'old-face-bytes');
        $this->trackPublicPath('karyawan/' . $oldAvatar);
        $this->trackPublicPath($oldFace);

        $employe = $this->createTargetEmployee($cabang, $division, $oldAvatar, $oldFace, null);
        $newDescriptor = $this->makeDescriptor(0.5);

        $response = $this->actingAs($admin)->put(route('admin.employees.update', $employe->id), [
            'name'            => $employe->name,
            'nip'             => $employe->nip,
            'email'           => $employe->email,
            'division_id'     => $division->id,
            'cabang_id'       => $cabang->id,
            'position'        => 'Senior Staff',
            'is_office_bound' => '1',
            'join_date'       => '2026-01-01',
            'education'       => 'S1',
            'role_id'         => 4,
            'status'          => 'Aktif',
            'avatar_url'      => UploadedFile::fake()->image('wajah_edit.png', 320, 320),
            'face_descriptor' => $newDescriptor,
        ]);

        $response->assertRedirect(route('admin.employees.index'));
        $response->assertSessionHas('success');

        $employe->refresh();
        $employe->load('user');
        $user = $employe->user;

        $newAvatar = $user->getRawOriginal('avatar_url');
        $this->trackPublicPath($newAvatar ? 'karyawan/' . $newAvatar : null);
        $this->trackPublicPath($employe->avatar);

        // File baru tersimpan dengan benar dan bisa diakses via getAvatarUrl()
        $this->assertNotEmpty($newAvatar);
        $this->assertNotSame($oldAvatar, $newAvatar);
        $this->assertTrue(Storage::disk('public')->exists('karyawan/' . $newAvatar));
        $this->assertFalse(Storage::disk('public')->exists('public/karyawan/' . $newAvatar));
        $this->assertNotNull($user->getAvatarUrl());
        $this->assertStringEndsWith('/storage/karyawan/' . $newAvatar, $user->getAvatarUrl());

        // File referensi wajah baru tersimpan di faces/ dan kolom employes.avatar diperbarui
        $this->assertNotEmpty($employe->avatar);
        $this->assertNotSame($oldFace, $employe->avatar);
        $this->assertStringStartsWith('faces/', $employe->avatar);
        $this->assertTrue(Storage::disk('public')->exists($employe->avatar));

        // File lama sudah dibersihkan
        $this->assertFalse(Storage::disk('public')->exists('karyawan/' . $oldAvatar));
        $this->assertFalse(Storage::disk('public')->exists($oldFace));

        // face_descriptor tersimpan ke tabel employes
        $decoded = json_decode($employe->face_descriptor, true);
        $this->assertIsArray($decoded);
        $this->assertCount(128, $decoded);
        $this->assertEqualsWithDelta(0.5, $decoded[0], 0.00001);
        $this->assertFalse(is_dir(storage_path('app/public/public')));
    }

    public function test_admin_update_without_new_photo_preserves_existing_face_descriptor_and_avatar(): void
    {
        $cabang = $this->createBranch();
        $division = $this->createDivision();
        $admin = $this->createAdminUser($cabang, $division);

        $existingAvatar = 'test_keep_' . uniqid() . '.jpg';
        $existingFace = 'faces/test_keep_' . uniqid() . '.jpg';
        Storage::disk('public')->put('karyawan/' . $existingAvatar, 'keep-avatar');
        Storage::disk('public')->put($existingFace, 'keep-face');
        $this->trackPublicPath('karyawan/' . $existingAvatar);
        $this->trackPublicPath($existingFace);

        $existingDescriptor = $this->makeDescriptor(0.33);
        $employe = $this->createTargetEmployee($cabang, $division, $existingAvatar, $existingFace, $existingDescriptor);

        $response = $this->actingAs($admin)->put(route('admin.employees.update', $employe->id), [
            'name'            => 'Nama Diubah',
            'nip'             => $employe->nip,
            'email'           => $employe->email,
            'division_id'     => $division->id,
            'cabang_id'       => $cabang->id,
            'position'        => 'Koordinator',
            'is_office_bound' => '1',
            'join_date'       => '2026-01-01',
            'education'       => 'S1',
            'role_id'         => 4,
            'status'          => 'Aktif',
        ]);

        $response->assertRedirect(route('admin.employees.index'));
        $employe->refresh();
        $employe->load('user');

        $this->assertSame('Nama Diubah', $employe->name);
        $this->assertSame($existingDescriptor, $employe->face_descriptor);
        $this->assertSame($existingFace, $employe->avatar);
        $this->assertSame($existingAvatar, $employe->user->avatar_url);
        $this->assertNotNull($employe->user->getAvatarUrl());
    }

    public function test_admin_rejects_invalid_face_descriptor_without_leaving_orphan_files(): void
    {
        $cabang = $this->createBranch();
        $division = $this->createDivision();
        $admin = $this->createAdminUser($cabang, $division);
        $employe = $this->createTargetEmployee($cabang, $division, null, null, null);

        $beforeKaryawan = Storage::disk('public')->files('karyawan');
        $beforeFaces = Storage::disk('public')->files('faces');

        $response = $this->actingAs($admin)->put(route('admin.employees.update', $employe->id), [
            'name'            => $employe->name,
            'nip'             => $employe->nip,
            'email'           => $employe->email,
            'division_id'     => $division->id,
            'cabang_id'       => $cabang->id,
            'position'        => 'Staff',
            'is_office_bound' => '1',
            'join_date'       => '2026-01-01',
            'education'       => 'S1',
            'role_id'         => 4,
            'status'          => 'Aktif',
            'avatar_url'      => UploadedFile::fake()->image('wajah_invalid.jpg', 320, 320),
            'face_descriptor' => json_encode([0.1, 0.2, 0.3]), // Tidak 128 elemen
        ]);

        $response->assertSessionHasErrors('face_descriptor');
        $employe->refresh();
        $this->assertNull($employe->face_descriptor);
        $this->assertNull($employe->avatar);
        $this->assertSame($beforeKaryawan, Storage::disk('public')->files('karyawan'));
        $this->assertSame($beforeFaces, Storage::disk('public')->files('faces'));
    }

    public function test_edit_and_show_pages_render_face_verification_status_badge(): void
    {
        $cabang = $this->createBranch();
        $division = $this->createDivision();
        $admin = $this->createAdminUser($cabang, $division);
        $employe = $this->createTargetEmployee($cabang, $division, null, null, null);

        $this->actingAs($admin)
            ->get(route('admin.employees.edit', $employe->id))
            ->assertOk()
            ->assertSee('Wajah Belum Terdaftar');

        $this->actingAs($admin)
            ->get(route('admin.employees.show', $employe->id))
            ->assertOk()
            ->assertSee('Wajah Belum Terdaftar');

        $employe->update(['face_descriptor' => $this->makeDescriptor(0.1)]);

        $this->actingAs($admin)
            ->get(route('admin.employees.edit', $employe->id))
            ->assertOk()
            ->assertSee('Wajah Terverifikasi');

        $this->actingAs($admin)
            ->get(route('admin.employees.show', $employe->id))
            ->assertOk()
            ->assertSee('Wajah Terverifikasi');
    }

    public function test_admin_destroy_employee_deletes_avatar_and_face_from_public_disk(): void
    {
        $cabang = $this->createBranch();
        $division = $this->createDivision();
        $admin = $this->createAdminUser($cabang, $division);

        $avatar = 'test_del_' . uniqid() . '.jpg';
        $face = 'faces/test_del_' . uniqid() . '.jpg';
        Storage::disk('public')->put('karyawan/' . $avatar, 'del-avatar');
        Storage::disk('public')->put($face, 'del-face');
        $this->trackPublicPath('karyawan/' . $avatar);
        $this->trackPublicPath($face);

        $employe = $this->createTargetEmployee($cabang, $division, $avatar, $face, $this->makeDescriptor(0.2));

        $response = $this->actingAs($admin)->delete(route('admin.employees.destroy', $employe->id));

        $response->assertRedirect(route('admin.employees.index'));
        $this->assertFalse(Storage::disk('public')->exists('karyawan/' . $avatar));
        $this->assertFalse(Storage::disk('public')->exists($face));
    }
}
