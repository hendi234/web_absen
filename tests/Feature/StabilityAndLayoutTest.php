<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class StabilityAndLayoutTest extends TestCase
{
    private function makeInMemoryUser(int $roleId = 4): User
    {
        $user = new User([
            'name'        => 'Tester Stability',
            'email'       => 'stability@example.test',
            'id_roles'    => $roleId,
            'role_id'     => $roleId,
            'permissions' => [],
        ]);
        $user->id = 9900 + $roleId;
        $user->setRelation('role', new Role(['name' => $roleId === 1 ? 'Super Admin' : 'Karyawan']));
        $user->setRelation('employe', null);

        return $user;
    }

    public function test_keep_alive_requires_authentication(): void
    {
        $this->get('/keep-alive')->assertRedirect(route('login'));
        $this->getJson('/keep-alive')->assertStatus(401);
    }

    public function test_keep_alive_returns_ok_and_csrf_token_for_authenticated_user(): void
    {
        $user = $this->makeInMemoryUser(4);

        $response = $this->actingAs($user)->getJson('/keep-alive');

        $response->assertOk()
            ->assertJsonStructure(['ok', 'csrf_token'])
            ->assertJson(['ok' => true]);

        $this->assertNotEmpty($response->json('csrf_token'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_layouts_superadmin_forwards_content_to_layouts_app(): void
    {
        $user = $this->makeInMemoryUser(1);
        $this->actingAs($user);

        $rendered = Blade::render(<<<'BLADE'
@extends('layouts.superadmin')
@section('title', 'Uji Superadmin Alias')
@section('content')
<div id="uji-superadmin-marker">KONTEN_ROLE_TERUSKAN_OK</div>
@endsection
BLADE);

        $this->assertStringContainsString('Uji Superadmin Alias', $rendered);
        $this->assertStringContainsString('KONTEN_ROLE_TERUSKAN_OK', $rendered);
        $this->assertStringContainsString('web_absen_theme', $rendered);
        $this->assertStringContainsString('/keep-alive', $rendered);
        $this->assertStringContainsString("register('/sw.js', { updateViaCache: 'all' })", $rendered);
        $this->assertStringNotContainsString('prefetchOnIntent', $rendered);
    }

    public function test_repaired_role_and_management_views_extend_layouts_app(): void
    {
        $views = [
            'resources/views/superadmin/role/index.blade.php',
            'resources/views/superadmin/role/create.blade.php',
            'resources/views/superadmin/role/edit.blade.php',
            'resources/views/superadmin/role/show.blade.php',
            'resources/views/management/approvals/show.blade.php',
        ];

        foreach ($views as $relativePath) {
            $content = file_get_contents(base_path($relativePath));
            $this->assertNotFalse($content, "Gagal membaca {$relativePath}");
            $this->assertStringContainsString("@extends('layouts.app')", $content, $relativePath);
            $this->assertStringNotContainsString("@extends('layouts.admin')", $content, $relativePath);
        }
    }

    public function test_login_page_includes_dark_mode_prerender_and_sw_registration(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('web_absen_theme', false);
        $response->assertSee('h >= 18 || h < 6', false);
        $response->assertSee("register('/sw.js', { updateViaCache: 'all' })", false);
        $response->assertSee('data-theme-cycle-btn', false);
    }

    public function test_service_worker_is_present_and_restricted_to_static_assets(): void
    {
        $swPath = public_path('sw.js');
        $this->assertFileExists($swPath);

        $sw = file_get_contents($swPath);
        $this->assertStringContainsString('web-absen-assets-v2', $sw);
        $this->assertStringContainsString('web-absen-media-v1', $sw);
        $this->assertStringContainsString('MAX_MEDIA_ENTRIES = 40', $sw);
        foreach (['/build/', '/fonts/', '/js/', '/vendor/', '/face-api-model/', '/images/', '/storage/pengumuman/', '/storage/karyawan/'] as $prefix) {
            $this->assertStringContainsString($prefix, $sw);
        }
        $this->assertStringContainsString("request.method !== 'GET'", $sw);
        $this->assertStringContainsString("request.mode === 'navigate'", $sw);
        $this->assertStringContainsString("'/keep-alive'", $sw);
    }

    public function test_navigation_smoothing_and_lightweight_assets_are_configured(): void
    {
        $appCss = file_get_contents(base_path('resources/css/app.css'));
        $this->assertStringNotContainsString('@view-transition', $appCss);
        $this->assertStringNotContainsString('navigation: auto;', $appCss);

        $logoPath = public_path('images/LOGO_A.png');
        $this->assertFileExists($logoPath);
        $this->assertLessThan(50 * 1024, filesize($logoPath), 'LOGO_A.png harus ringan (< 50 KB)');

        $rekapCtrl = file_get_contents(base_path('app/Http/Controllers/Admin/RekapAbsensiController.php'));
        $this->assertStringNotContainsString('Schema::hasTable', $rekapCtrl);
        $this->assertStringNotContainsString('Schema::hasColumn', $rekapCtrl);

        // Uji kompresi upload gambar pada ImageService memakai GD
        if (function_exists('imagecreatetruecolor') && function_exists('imagepng')) {
            \Illuminate\Support\Facades\Storage::fake('public');
            $uploaded = \Illuminate\Http\UploadedFile::fake()->image('banner.png', 1600, 900);
            $service = app(\App\Services\ImageService::class);
            $storedPath = $service->storeOptimizedUploadedImage($uploaded, 'pengumuman', 1280, 82);

            \Illuminate\Support\Facades\Storage::disk('public')->assertExists($storedPath);
            $this->assertStringStartsWith('pengumuman/', $storedPath);

            $storedBytes = \Illuminate\Support\Facades\Storage::disk('public')->get($storedPath);
            $info = @getimagesizefromstring($storedBytes);
            $this->assertNotFalse($info, 'Gambar hasil kompresi harus valid');
            $this->assertLessThanOrEqual(1280, $info[0]);
            $this->assertLessThanOrEqual(1280, $info[1]);
        }
    }

    public function test_mobile_notifications_safe_area_and_clickable_face_popup_are_configured(): void
    {
        $appLayout = file_get_contents(base_path('resources/views/layouts/app.blade.php'));
        $this->assertStringContainsString('top: max(12px, env(safe-area-inset-top));', $appLayout);
        $this->assertStringContainsString('z-index: 100000;', $appLayout);
        $this->assertStringContainsString('.toast-item.toast-warning', $appLayout);
        $this->assertStringContainsString('.toast-item.toast-info', $appLayout);
        $this->assertStringContainsString('toast-close', $appLayout);

        $bottomNavKaryawan = file_get_contents(base_path('resources/views/components/bottom-nav/karyawan.blade.php'));
        $this->assertStringContainsString('id="autoFacePopup"', $bottomNavKaryawan);
        $this->assertStringContainsString('dark:bg-slate-900', $bottomNavKaryawan);
        $this->assertStringContainsString('href="{{ $registerFaceRoute }}"', $bottomNavKaryawan);

        $appCss = file_get_contents(base_path('resources/css/app.css'));
        $this->assertStringContainsString('html.dark .swal2-popup', $appCss);
    }

    public function test_dual_layout_views_have_mobile_cards_desktop_tables_dark_mode_and_no_duplicate_ids(): void
    {
        $views = [
            'resources/views/admin/rekap-absensi/index.blade.php',
            'resources/views/admin/employees/index.blade.php',
            'resources/views/management/time-off-approval/index.blade.php',
            'resources/views/management/overtime-approval/index.blade.php',
            'resources/views/admin/time-off-monitoring/index.blade.php',
            'resources/views/admin/overtime-monitoring/index.blade.php',
            'resources/views/shared/out-of-radius-approval/index.blade.php',
            'resources/views/atasan/time-off-approval/index.blade.php',
            'resources/views/atasan/overtime-approval/index.blade.php',
        ];

        foreach ($views as $relativePath) {
            $src = file_get_contents(base_path($relativePath));
            $this->assertNotFalse($src, "Gagal membaca {$relativePath}");
            $this->assertStringContainsString('md:hidden', $src, "{$relativePath} wajib punya Mobile Card List");
            $this->assertStringContainsString('hidden md:block', $src, "{$relativePath} wajib punya Desktop Table wrapper");
            $this->assertStringContainsString('dark:bg-slate-800', $src, "{$relativePath} wajib mendukung Dark Mode");
            $this->assertStringContainsString('dark:border-slate-700', $src, "{$relativePath} wajib mendukung Dark Mode border");
            $this->assertStringContainsString('dark:text-slate-100', $src, "{$relativePath} wajib mendukung Dark Mode teks");

            // Pastikan tidak ada atribut id="..." (bukan data-id) duplikat di dalam satu template
            preg_match_all('/(?<![a-zA-Z0-9_-])id="([^"]+)"/', $src, $matches);
            $counts = array_count_values($matches[1] ?? []);
            $duplicates = array_filter($counts, fn ($c) => $c > 1);
            $this->assertEmpty(
                $duplicates,
                "Ditemukan duplikasi atribut id pada {$relativePath}: " . json_encode($duplicates)
            );
        }
    }
}
