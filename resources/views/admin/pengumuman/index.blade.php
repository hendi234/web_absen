@extends('layouts.app')

@php
$routePrefix = auth()->user()->id_roles == 1 ? 'superadmin.' : 'admin.';
$totalData = $pengumuman->total();
$aktifCount = $pengumuman->getCollection()->where('status_aktif', 1)->count();
$nonaktifCount = $pengumuman->getCollection()->where('status_aktif', 0)->count();
@endphp

@section('content')
<div class="w-full space-y-6">

    <!-- HERO BANNER -->
    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 p-6 md:p-7 text-white shadow-md">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-start md:items-center gap-4">
                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/15 backdrop-blur-sm">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                    </svg>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">
                            Kabar & Pengumuman
                        </h1>
                        <span
                            class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50 backdrop-blur-sm">
                            INFORMASI
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-emerald-100">
                        Kelola informasi, pengumuman resmi, dan motivasi perusahaan untuk seluruh karyawan.
                    </p>
                </div>
            </div>

            <div class="shrink-0">
                <a href="{{ route($routePrefix . 'pengumuman.create') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-emerald-800 shadow-sm hover:bg-emerald-50 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    Tambah Pengumuman
                </a>
            </div>
        </div>
    </div>

    <!-- FLASH MESSAGES -->
    @if(session('success'))
    <div
        class="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800 shadow-sm">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20"
            fill="currentColor">
            <path fill-rule="evenodd"
                d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                clip-rule="evenodd" />
        </svg>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    @if($errors->any())
    <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 shadow-sm">
        <ul class="list-inside list-disc space-y-1">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- SUMMARY CARDS -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="flex items-center justify-between rounded-2xl border border-blue-100 bg-blue-50/40 p-5 shadow-sm">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">TOTAL PENGUMUMAN</p>
                <p class="mt-2 text-3xl font-extrabold text-gray-800">{{ $totalData }}</p>
                <p class="mt-1 text-xs text-gray-500">Seluruh konten terdaftar</p>
            </div>
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z" />
                </svg>
            </div>
        </div>

        <div
            class="flex items-center justify-between rounded-2xl border border-emerald-100 bg-emerald-50/40 p-5 shadow-sm">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">STATUS AKTIF</p>
                <p class="mt-2 text-3xl font-extrabold text-gray-800">{{ $aktifCount }}</p>
                <p class="mt-1 text-xs text-gray-500">Tayang di halaman ini</p>
            </div>
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-sm">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>

        <div class="flex items-center justify-between rounded-2xl border border-amber-100 bg-amber-50/40 p-5 shadow-sm">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">NONAKTIF / DRAFT</p>
                <p class="mt-2 text-3xl font-extrabold text-gray-800">{{ $nonaktifCount }}</p>
                <p class="mt-1 text-xs text-gray-500">Disembunyikan di halaman ini</p>
            </div>
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-500 text-white shadow-sm">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
    </div>

    <!-- SECTION HEADER & FILTER BAR -->
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span>
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-gray-800">DAFTAR PENGUMUMAN</h2>
            </div>
            <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">
                {{ $totalData }} data &bull; Halaman {{ $pengumuman->currentPage() }}
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-gray-200/80 bg-white p-3.5 shadow-sm">
            <select id="filterKategori"
                class="rounded-xl border border-gray-200 bg-gray-50/70 px-3.5 py-2 text-xs font-semibold text-gray-700 focus:border-emerald-500 focus:bg-white focus:outline-none">
                <option value="">Semua Kategori</option>
                <option value="MOTIVASI">Motivasi</option>
                <option value="INFO">Info</option>
                <option value="PENGUMUMAN">Pengumuman</option>
            </select>

            <select id="filterStatus"
                class="rounded-xl border border-gray-200 bg-gray-50/70 px-3.5 py-2 text-xs font-semibold text-gray-700 focus:border-emerald-500 focus:bg-white focus:outline-none">
                <option value="">Semua Status</option>
                <option value="aktif">Aktif</option>
                <option value="nonaktif">Nonaktif</option>
            </select>

            <div class="relative flex-1 min-w-[200px]">
                <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-gray-400">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </span>
                <input type="text" id="searchInput" placeholder="Cari judul atau isi pengumuman..."
                    class="w-full rounded-xl border border-gray-200 bg-gray-50/70 py-2 pl-10 pr-4 text-xs text-gray-700 placeholder-gray-400 focus:border-emerald-500 focus:bg-white focus:outline-none">
            </div>
        </div>
    </div>

    <!-- DATA TABLE CARD -->
    <div class="overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm" id="pengumumanTable">
                <thead class="bg-emerald-800 text-[11px] font-bold uppercase tracking-wider text-white">
                    <tr>
                        <th class="px-5 py-3.5 w-14">NO</th>
                        <th class="px-5 py-3.5">PENGUMUMAN</th>
                        <th class="px-5 py-3.5">TARGET PENERIMA</th>
                        <th class="px-5 py-3.5">KATEGORI</th>
                        <th class="px-5 py-3.5">PUBLIKASI</th>
                        <th class="px-5 py-3.5">STATUS</th>
                        <th class="px-5 py-3.5 text-center w-36">AKSI</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">
                    @forelse($pengumuman as $item)
                    <tr class="pengumuman-row hover:bg-emerald-50/30 transition"
                        data-kategori="{{ strtoupper($item->kategori) }}"
                        data-status="{{ $item->status_aktif ? 'aktif' : 'nonaktif' }}"
                        data-search="{{ strtolower($item->judul . ' ' . $item->isi) }}">

                        <td class="px-5 py-4 align-top font-semibold text-gray-500">
                            {{ $pengumuman->firstItem() + $loop->index }}
                        </td>

                        <td class="px-5 py-4 align-top">
                            <div class="flex items-start gap-3.5">
                                @if($item->gambar)
                                <a href="{{ route($routePrefix . 'pengumuman.edit', $item->id) }}"
                                    class="shrink-0 overflow-hidden rounded-xl border border-gray-200">
                                    <img src="{{ asset('storage/' . $item->gambar) }}" alt="Gambar pengumuman"
                                        class="h-14 w-20 object-cover hover:scale-105 transition duration-200">
                                </a>
                                @endif

                                <div class="min-w-0 flex-1">
                                    <a href="{{ route($routePrefix . 'pengumuman.edit', $item->id) }}"
                                        class="font-bold text-gray-800 hover:text-emerald-700 transition line-clamp-1">
                                        {{ $item->judul }}
                                    </a>
                                    <p class="mt-1 text-xs text-gray-500 line-clamp-2 leading-relaxed">
                                        {{ \Illuminate\Support\Str::limit($item->isi, 95) }}
                                    </p>

                                    @if($item->link_video || $item->file_pdf)
                                    <div class="mt-2.5 flex flex-wrap items-center gap-2">
                                        @if($item->link_video)
                                        <a href="{{ $item->link_video }}" target="_blank"
                                            class="inline-flex items-center gap-1 rounded-md bg-red-50 px-2.5 py-1 text-[11px] font-bold text-red-600 border border-red-100 hover:bg-red-100 transition">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
                                                fill="currentColor" class="w-3.5 h-3.5">
                                                <path
                                                    d="M19.615 3.184c-3.604-.246-11.631-.245-15.23 0-3.897.266-4.356 2.62-4.385 8.816.029 6.185.484 8.549 4.385 8.816 3.6.245 11.626.246 15.23 0 3.897-.266 4.356-2.62 4.385-8.816-.029-6.185-.484-8.549-4.385-8.816zm-10.615 12.816v-8l8 3.993-8 4.007z" />
                                            </svg>
                                            Video
                                        </a>
                                        @endif

                                        @if($item->file_pdf)
                                        <a href="{{ asset('storage/' . $item->file_pdf) }}" target="_blank"
                                            class="inline-flex items-center gap-1 rounded-md bg-blue-50 px-2.5 py-1 text-[11px] font-bold text-blue-600 border border-blue-100 hover:bg-blue-100 transition">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
                                                fill="currentColor" class="w-3.5 h-3.5">
                                                <path
                                                    d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-5 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z" />
                                            </svg>
                                            PDF
                                        </a>
                                        @endif
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </td>

                        <td class="px-5 py-4 align-top">
                            <div class="flex flex-col gap-1 text-xs">
                                <span
                                    class="inline-flex w-fit items-center rounded-md bg-gray-100 px-2 py-0.5 font-bold text-gray-700 capitalize">
                                    {{ $item->target_role ?? 'semua' }}
                                </span>
                                <span class="text-gray-500 leading-snug">
                                    Divisi:
                                    <strong class="font-medium text-gray-700">
                                        @if($item->divisions->isEmpty())
                                        Semua
                                        @else
                                        {{ $item->divisions->pluck('name')->join(', ') }}
                                        @endif
                                    </strong>
                                </span>
                            </div>
                        </td>

                        <td class="px-5 py-4 align-top">
                            @php
                            $badgeStyle = match(strtoupper($item->kategori)) {
                            'MOTIVASI' => 'bg-purple-50 text-purple-700 border-purple-200',
                            'INFO' => 'bg-sky-50 text-sky-700 border-sky-200',
                            default => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            };
                            @endphp
                            <span
                                class="inline-flex items-center rounded-lg border px-2.5 py-1 text-[11px] font-bold whitespace-nowrap {{ $badgeStyle }}">
                                {{ $item->kategori }}
                            </span>
                        </td>

                        <td class="px-5 py-4 align-top text-xs font-medium text-gray-600 whitespace-nowrap">
                            {{ $item->tanggal_publikasi ? $item->tanggal_publikasi->format('d M Y, H:i') : '-' }}
                        </td>

                        <td class="px-5 py-4 align-top">
                            @if($item->status_aktif)
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800 whitespace-nowrap">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                                Aktif
                            </span>
                            @else
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-3 py-1 text-xs font-bold text-gray-600 whitespace-nowrap">
                                <span class="h-1.5 w-1.5 rounded-full bg-gray-400"></span>
                                Nonaktif
                            </span>
                            @endif
                        </td>

                        <td class="px-5 py-4 align-top">
                            <div class="flex items-center justify-center gap-2">
                                <a href="{{ route($routePrefix . 'pengumuman.edit', $item->id) }}"
                                    class="rounded-xl border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 shadow-xs hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700 transition">
                                    Edit
                                </a>

                                <form action="{{ route($routePrefix . 'pengumuman.destroy', $item->id) }}" method="POST"
                                    class="delete-form">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="rounded-xl border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-bold text-red-600 hover:bg-red-100 transition">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-5 py-12 text-center">
                            <div
                                class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-400 mb-3">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                                </svg>
                            </div>
                            <p class="text-sm font-bold text-gray-700">Belum ada pengumuman</p>
                            <p class="mt-1 text-xs text-gray-500">Klik tombol <strong class="text-emerald-700">+ Tambah
                                    Pengumuman</strong> untuk membuat informasi baru.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- PAGINATION -->
    <div class="mt-4">
        {{ $pengumuman->links() }}
    </div>

</div>

<script src="{{ asset('vendor/sweetalert2/sweetalert2.all.min.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const deleteForms = document.querySelectorAll('.delete-form');
        deleteForms.forEach(form => {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                Swal.fire({
                    title: 'Apakah Anda yakin?',
                    text: "Pengumuman yang dihapus tidak dapat dikembalikan!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: 'Ya, Hapus!',
                    cancelButtonText: 'Batal',
                    customClass: {
                        popup: 'rounded-2xl',
                        confirmButton: 'rounded-xl px-4 py-2 font-semibold',
                        cancelButton: 'rounded-xl px-4 py-2 font-semibold'
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });
        });

        const searchInput = document.getElementById('searchInput');
        const filterKategori = document.getElementById('filterKategori');
        const filterStatus = document.getElementById('filterStatus');
        const rows = document.querySelectorAll('.pengumuman-row');

        function filterTable() {
            const keyword = searchInput.value.toLowerCase();
            const kategori = filterKategori.value;
            const status = filterStatus.value;

            rows.forEach(row => {
                const matchSearch = row.dataset.search.includes(keyword);
                const matchKategori = !kategori || row.dataset.kategori === kategori;
                const matchStatus = !status || row.dataset.status === status;

                row.style.display = (matchSearch && matchKategori && matchStatus) ? '' : 'none';
            });
        }

        if (searchInput && filterKategori && filterStatus) {
            searchInput.addEventListener('input', filterTable);
            filterKategori.addEventListener('change', filterTable);
            filterStatus.addEventListener('change', filterTable);
        }
    });
</script>
@endsection