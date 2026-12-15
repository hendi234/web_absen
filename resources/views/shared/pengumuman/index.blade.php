@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-slate-50 -mx-4 -mt-4 pb-28 sm:mx-0 sm:mt-0 sm:pb-10 text-slate-800">

    @php
    /** @var \App\Models\User|null $authUser */
    $authUser = auth()->user();
    $idRoles = (int) ($authUser?->id_roles ?? $authUser?->role_id ?? 0);
    $roleName = strtolower(trim($authUser?->role?->name ?? ''));

    $isSuperAdmin = str_contains($roleName, 'super') || in_array($idRoles, [1, 101], true);
    $isAdmin = (!$isSuperAdmin && str_contains($roleName, 'admin')) || $idRoles === 2;
    $isAtasan = (!$isSuperAdmin && !$isAdmin && (str_contains($roleName, 'atasan') || str_contains($roleName, 'manager')
    ||
    str_contains($roleName, 'spv'))) || $idRoles === 3;
    $isManagement = (!$isSuperAdmin && !$isAdmin && !$isAtasan && (str_contains($roleName, 'management') ||
    str_contains($roleName, 'owner') || str_contains($roleName, 'direktur'))) || in_array($idRoles, [5, 105], true);
    $isFinance = (!$isSuperAdmin && !$isAdmin && !$isAtasan && !$isManagement && (str_contains($roleName, 'finance') ||
    str_contains($roleName, 'keuangan'))) || in_array($idRoles, [6, 106], true);

    $dashboardRoute = match (true) {
    $isSuperAdmin && \Illuminate\Support\Facades\Route::has('superadmin.dashboard') => route('superadmin.dashboard'),
    $isAdmin && \Illuminate\Support\Facades\Route::has('admin.dashboard') => route('admin.dashboard'),
    $isAtasan && \Illuminate\Support\Facades\Route::has('atasan.dashboard') => route('atasan.dashboard'),
    $isFinance && \Illuminate\Support\Facades\Route::has('finance.dashboard') => route('finance.dashboard'),
    $isManagement && \Illuminate\Support\Facades\Route::has('management.dashboard') => route('management.dashboard'),
    \Illuminate\Support\Facades\Route::has('karyawan.dashboard') => route('karyawan.dashboard'),
    default => url()->previous(),
    };

    $jumlahPengumuman = $pengumuman->total();
    $backUrl = $dashboardRoute;
    @endphp

    {{-- MOBILE (< sm): HEADER HIJAU KONSISTEN DENGAN HALAMAN LAIN --}} <div
        class="sm:hidden bg-[#0F6A3A] text-white rounded-b-[2rem] pt-5 pb-6 px-4 shadow-md mb-5">
        <div class="flex items-center justify-between gap-2">
            <a href="{{ $backUrl }}"
                class="w-9 h-9 rounded-xl bg-white/15 hover:bg-white/25 flex items-center justify-center transition shrink-0"
                aria-label="Kembali">
                <span class="material-symbols-outlined text-xl">arrow_back</span>
            </a>

            <div class="text-center min-w-0">
                <h1 class="text-base font-extrabold tracking-tight truncate">Kabar &amp; Pengumuman</h1>
                <p class="text-[11px] text-emerald-100/90 font-medium">
                    {{ $jumlahPengumuman }} informasi tersedia
                </p>
            </div>

            <div class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-xl">campaign</span>
            </div>
        </div>
</div>

{{-- TABLET & DESKTOP (>= sm): HEADER BANNER --}}
<div class="hidden sm:block px-4 pt-6 sm:px-6 lg:px-8">
    <div
        class="relative mb-7 overflow-hidden rounded-3xl bg-gradient-to-r from-[#0F6A3A] via-emerald-700 to-teal-600 p-6 text-white shadow-lg sm:p-8">
        <div class="absolute -right-8 -top-12 h-48 w-48 rounded-full bg-white/10"></div>
        <div class="absolute -bottom-20 right-24 h-40 w-40 rounded-full bg-white/10"></div>

        <div class="relative z-10 max-w-2xl">
            <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-2xl border border-white/20 bg-white/15">
                <span class="material-symbols-outlined text-3xl">campaign</span>
            </div>

            <p class="mb-2 text-xs font-bold uppercase tracking-[0.2em] text-emerald-100">
                Informasi Perusahaan
            </p>

            <h1 class="text-2xl font-extrabold leading-tight sm:text-3xl">
                Kabar &amp; Pengumuman
            </h1>

            <p class="mt-3 max-w-xl text-sm leading-relaxed text-emerald-50 sm:text-base">
                Temukan informasi terbaru, berita perusahaan, dan pengumuman penting untuk seluruh karyawan.
            </p>

            <div class="mt-5 inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5">
                <span class="material-symbols-outlined text-xl">article</span>
                <span class="text-sm font-semibold">
                    {{ $jumlahPengumuman }} pengumuman tersedia
                </span>
            </div>
        </div>
    </div>
</div>

<div class="px-4 sm:px-6 lg:px-8">
    {{-- Notifikasi --}}
    @if (session('success'))
    <div
        class="mb-4 flex items-center gap-2.5 rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 px-3 py-2.5 text-emerald-800 shadow-xs">
        <span class="material-symbols-outlined text-[18px] sm:text-xl shrink-0">check_circle</span>
        <p class="flex-1 min-w-0 text-xs sm:text-[13px] font-medium leading-snug">{{ session('success') }}</p>
        <button type="button" onclick="this.closest('div').remove()"
            class="shrink-0 p-0.5 rounded-lg opacity-65 hover:opacity-100 cursor-pointer"
            aria-label="Tutup notifikasi">
            <span class="material-symbols-outlined text-[16px]">close</span>
        </button>
    </div>
    @endif

    {{-- Judul daftar dan pencarian --}}
    <div class="mb-4 sm:mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="text-sm sm:text-xl font-extrabold text-slate-800">
                Informasi Terbaru
            </h2>
            <p class="mt-0.5 text-xs sm:text-sm text-slate-500">
                Pilih pengumuman untuk membaca selengkapnya.
            </p>
        </div>

        @if ($pengumuman->isNotEmpty())
        <div class="relative w-full sm:max-w-xs">
            <span
                class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-lg sm:text-xl text-slate-400">
                search
            </span>
            <input id="searchPengumuman" type="search" placeholder="Cari pengumuman..." aria-label="Cari pengumuman"
                class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-9 pr-3.5 text-xs sm:text-sm shadow-2xs outline-none transition placeholder:text-slate-400 focus:border-[#0F6A3A] focus:ring-4 focus:ring-emerald-600/10">
        </div>
        @endif
    </div>

    {{-- Daftar pengumuman --}}
    @if ($pengumuman->isEmpty())
    <div class="rounded-3xl border border-dashed border-slate-300 bg-white px-5 py-12 text-center shadow-xs">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-[#0F6A3A]">
            <span class="material-symbols-outlined text-3xl">campaign</span>
        </div>

        <h3 class="mt-4 text-base sm:text-lg font-bold text-slate-800">
            Belum ada pengumuman
        </h3>

        <p class="mx-auto mt-1.5 max-w-md text-xs sm:text-sm leading-relaxed text-slate-500">
            Saat pengumuman perusahaan tersedia dan dipublikasikan, informasinya akan muncul di halaman ini.
        </p>
    </div>
    @else
    <div id="daftarPengumuman" class="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-5 xl:grid-cols-3">

        @foreach ($pengumuman as $item)
        @php
        $kategori = strtoupper($item->kategori ?? 'INFO');

        $tema = match ($kategori) {
        'MOTIVASI' => [
        'gradient' => 'from-violet-600 to-indigo-700',
        'dot' => 'bg-violet-600',
        'icon' => 'lightbulb',
        ],
        'PENGUMUMAN' => [
        'gradient' => 'from-teal-700 to-emerald-800',
        'dot' => 'bg-teal-600',
        'icon' => 'campaign',
        ],
        default => [
        'gradient' => 'from-[#0F6A3A] to-emerald-600',
        'dot' => 'bg-emerald-600',
        'icon' => 'info',
        ],
        };

        $adaVideo = filled($item->link_video);
        $adaPdf = filled($item->file_pdf);

        $tanggal = $item->tanggal_publikasi ?? $item->created_at;
        $ringkasan = \Illuminate\Support\Str::limit(
        trim(strip_tags($item->isi ?? '')),
        125
        );

        $gambarUrl = $item->gambar
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($item->gambar)
        : null;
        @endphp

        <a href="{{ route('shared.pengumuman.show', $item) }}" data-pengumuman-card
            data-search="{{ \Illuminate\Support\Str::lower($item->judul . ' ' . $kategori . ' ' . ($adaVideo ? 'video ' : '') . ($adaPdf ? 'pdf ' : '') . strip_tags($item->isi ?? '')) }}"
            class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm transition duration-300 hover:border-emerald-200 hover:shadow-md">

            {{-- Area gambar --}}
            <div class="relative h-44 sm:h-48 shrink-0 overflow-hidden bg-gradient-to-br {{ $tema['gradient'] }}">

                <div class="absolute inset-0 flex items-center justify-center">
                    <span class="material-symbols-outlined text-5xl sm:text-6xl text-white/30">
                        {{ $tema['icon'] }}
                    </span>
                </div>

                @if ($gambarUrl)
                <img src="{{ $gambarUrl }}" alt="{{ $item->judul }}" loading="lazy"
                    class="absolute inset-0 z-[1] h-full w-full object-cover transition duration-500"
                    onerror="this.style.display='none';">
                @endif

                <div class="absolute inset-0 z-[2] bg-gradient-to-t from-black/80 via-black/30 to-black/20"></div>

                {{-- Baris badge atas (responsif agar tidak menabrak di layar 320px) --}}
                <div class="absolute inset-x-3 top-3 z-[3] flex items-center justify-between gap-1.5">
                    <span
                        class="inline-flex items-center gap-1 rounded-full bg-white/95 px-2.5 py-1 text-[9.5px] sm:text-[10px] font-extrabold uppercase tracking-wide text-slate-800 shadow-xs shrink-0">
                        <span class="h-1.5 w-1.5 rounded-full {{ $tema['dot'] }}"></span>
                        {{ $kategori }}
                    </span>

                    <div class="flex items-center gap-1 shrink-0">
                        @if ($adaVideo)
                        <span
                            class="inline-flex items-center gap-0.5 rounded-full bg-red-600/95 px-2 py-1 text-[9px] sm:text-[10px] font-bold uppercase text-white shadow-xs">
                            <span class="material-symbols-outlined text-[11px]">smart_display</span>
                            Video
                        </span>
                        @endif

                        @if ($adaPdf)
                        <span
                            class="inline-flex items-center gap-0.5 rounded-full bg-blue-600/95 px-2 py-1 text-[9px] sm:text-[10px] font-bold uppercase text-white shadow-xs">
                            <span class="material-symbols-outlined text-[11px]">picture_as_pdf</span>
                            PDF
                        </span>
                        @endif
                    </div>
                </div>

                {{-- Judul & tanggal di bawah gambar --}}
                <div class="absolute inset-x-3.5 bottom-3 z-[3]">
                    <h3 class="line-clamp-2 text-sm sm:text-lg font-extrabold leading-snug text-white drop-shadow-xs">
                        {{ $item->judul }}
                    </h3>
                    <p class="mt-1 flex items-center gap-1 text-[10.5px] sm:text-xs font-medium text-white/90">
                        <span class="material-symbols-outlined text-xs sm:text-sm">calendar_month</span>
                        <span>{{ $tanggal?->translatedFormat('d M Y') ?? 'Tanggal belum tersedia' }}</span>
                    </p>
                </div>
            </div>

            {{-- Isi kartu --}}
            <div class="flex flex-1 flex-col p-3.5 sm:p-5">
                <p class="line-clamp-2 sm:line-clamp-3 flex-1 text-xs sm:text-sm leading-relaxed text-slate-500">
                    {{ $ringkasan !== '' ? $ringkasan : 'Buka pengumuman ini untuk melihat informasi selengkapnya.' }}
                </p>

                <div class="mt-3.5 sm:mt-5 flex items-center justify-between border-t border-slate-100 pt-3">
                    <span class="text-[10.5px] sm:text-xs font-medium text-slate-400 truncate pr-2">
                        PT Arthur Teknik Indoprima
                    </span>

                    <span class="inline-flex items-center gap-1 text-xs sm:text-sm font-bold text-[#0F6A3A] shrink-0">
                        Baca
                        <span
                            class="material-symbols-outlined text-base transition-transform group-hover:translate-x-1">
                            arrow_forward
                        </span>
                    </span>
                </div>
            </div>
        </a>
        @endforeach
    </div>

    {{-- Pesan ketika pencarian tidak cocok --}}
    <div id="hasilKosong"
        class="mt-5 hidden rounded-2xl border border-dashed border-slate-300 bg-white p-7 text-center">
        <span class="material-symbols-outlined text-3xl text-slate-400">search_off</span>
        <p class="mt-2 text-sm font-semibold text-slate-700">Pengumuman tidak ditemukan</p>
        <p class="mt-1 text-xs text-slate-500">Coba gunakan kata kunci yang berbeda.</p>
    </div>

    {{-- Pagination --}}
    <div id="paginationPengumuman" class="mt-6">
        {{ $pengumuman->links() }}
    </div>
    @endif
</div>

</div>

{{-- Pencarian pada daftar halaman saat ini --}}
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const input = document.getElementById('searchPengumuman');
        const cards = document.querySelectorAll('[data-pengumuman-card]');
        const hasilKosong = document.getElementById('hasilKosong');
        const pagination = document.getElementById('paginationPengumuman');

        if (!input) return;

        input.addEventListener('input', function () {
            const keyword = this.value.toLocaleLowerCase('id-ID').trim();
            let jumlahTampil = 0;

            cards.forEach(function (card) {
                const teks = (card.dataset.search || '').toLocaleLowerCase('id-ID');
                const cocok = teks.includes(keyword);

                card.classList.toggle('hidden', !cocok);

                if (cocok) jumlahTampil++;
            });

            if (hasilKosong) {
                hasilKosong.classList.toggle('hidden', jumlahTampil !== 0);
            }

            if (pagination) {
                pagination.classList.toggle('hidden', keyword.length > 0);
            }
        });
    });
</script>
@endsection