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
        $this->assertStringContainsString("register('/sw.js')", $rendered);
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
        $response->assertSee("register('/sw.js')", false);
        $response->assertSee('data-theme-cycle-btn', false);
    }

    public function test_service_worker_is_present_and_restricted_to_static_assets(): void
    {
        $swPath = public_path('sw.js');
        $this->assertFileExists($swPath);

        $sw = file_get_contents($swPath);
        $this->assertStringContainsString('web-absen-assets-v1', $sw);
        foreach (['/build/', '/fonts/', '/js/', '/vendor/', '/face-api-model/', '/images/'] as $prefix) {
            $this->assertStringContainsString($prefix, $sw);
        }
        $this->assertStringContainsString("request.method !== 'GET'", $sw);
        $this->assertStringContainsString("request.mode === 'navigate'", $sw);
        $this->assertStringContainsString("'/keep-alive'", $sw);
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
}
