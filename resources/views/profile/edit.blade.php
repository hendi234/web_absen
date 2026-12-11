@extends('layouts.app')

@section('title', 'Edit Profil')

@section('content')

@if(session('success'))
<div id="success-toast" class="fixed top-4 left-4 right-4 md:left-auto md:right-6 md:top-6 md:max-w-sm z-[9999]
           bg-gradient-to-r from-[#0F6A3A] to-emerald-600 text-white rounded-2xl shadow-2xl
           p-3.5 sm:p-4 flex items-center gap-3 animate-slide-down-toast">
    <div class="w-9 h-9 rounded-full bg-white/20 flex items-center justify-center shrink-0">
        <span class="material-symbols-outlined text-white text-lg">check_circle</span>
    </div>
    <div class="flex-1 min-w-0">
        <p class="text-[11px] font-bold uppercase tracking-wider opacity-90">Berhasil</p>
        <p class="text-xs sm:text-sm font-medium break-words">{{ session('success') }}</p>
    </div>
    <button type="button" onclick="document.getElementById('success-toast').remove()"
        class="text-white/70 hover:text-white transition shrink-0 cursor-pointer p-1">
        <span class="material-symbols-outlined text-lg">close</span>
    </button>
</div>
@endif

{{-- Toast Dinamis (JS) --}}
<div id="dynamic-toast" class="hidden fixed top-4 left-4 right-4 md:left-auto md:right-6 md:top-6 md:max-w-sm z-[9999]
           rounded-2xl shadow-2xl p-3.5 sm:p-4 items-center gap-3 transition-all duration-300">
    <div id="dynamic-toast-icon-wrap"
        class="w-9 h-9 rounded-full bg-white/20 flex items-center justify-center shrink-0">
        <span id="dynamic-toast-icon" class="material-symbols-outlined text-white text-lg">check_circle</span>
    </div>
    <div class="flex-1 min-w-0">
        <p id="dynamic-toast-title" class="text-[11px] font-bold uppercase tracking-wider opacity-90">Berhasil</p>
        <p id="dynamic-toast-message" class="text-xs sm:text-sm font-medium break-words"></p>
    </div>
    <button type="button" onclick="hideDynamicToast()"
        class="text-white/70 hover:text-white transition shrink-0 cursor-pointer p-1">
        <span class="material-symbols-outlined text-lg">close</span>
    </button>
</div>

@if(isset($errors) && $errors->any())
<div
    class="animate-fade-in mb-4 p-3.5 bg-rose-50 border border-rose-200 rounded-2xl text-rose-800 text-xs sm:text-sm relative z-20 shadow-2xs">
    <div class="flex items-center gap-2 font-bold mb-1">
        <span class="material-symbols-outlined text-rose-600 text-lg">error</span>
        <span>Terjadi kesalahan:</span>
    </div>
    <ul class="list-disc list-inside space-y-0.5 text-xs lg:text-sm pl-2">
        @foreach($errors->all() as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

@php
$hasAvatar = !empty($user->avatar_url);
$avatarUrl = $hasAvatar ? asset('storage/karyawan/' . $user->avatar_url) : '';
$hasAvatarStr = $hasAvatar ? 'true' : 'false';
$initialChar = strtoupper(mb_substr($user->name ?? 'U', 0, 1));
@endphp

<div class="-mx-4 -mt-4 md:mx-0 md:mt-0 bg-[#f8fafc] min-h-screen relative overflow-x-clip pb-28 md:pb-12">

    {{-- HEADER ATAS MELENGKUNG KHUSUS MOBILE --}}
    <div
        class="block md:hidden bg-gradient-to-br from-[#0F6A3A] via-emerald-700 to-teal-700 rounded-b-[2rem] pt-5 pb-14 px-4 shadow-md">
        <div class="animate-fade-in flex items-center justify-between gap-2">
            <a href="{{ route('profile.index') }}"
                class="w-9 h-9 rounded-xl bg-white/15 hover:bg-white/25 border border-white/20 text-white transition flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-lg">arrow_back</span>
            </a>

            <div class="text-center min-w-0">
                <h1 class="text-base font-extrabold text-white tracking-tight leading-tight truncate">Edit Profil</h1>
            </div>

            <button type="button" onclick="openDeleteModal()" aria-label="Opsi foto profil"
                class="w-9 h-9 rounded-xl bg-white/15 hover:bg-white/25 border border-white/20 text-white transition flex items-center justify-center shrink-0 cursor-pointer">
                <span class="material-symbols-outlined text-lg">info</span>
            </button>
        </div>
    </div>

    {{-- KONTEN UTAMA --}}
    <div class="relative z-10 px-4 md:px-0 -mt-9 md:mt-0 max-w-7xl mx-auto space-y-4 md:space-y-6">

        {{-- HEADER BANNER DESKTOP --}}
        <div class="hidden md:block animate-fade-in">
            <div
                class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#0F6A3A] via-emerald-700 to-teal-700 text-white p-6 shadow-md flex items-center justify-between gap-4">
                <div class="pointer-events-none absolute -right-10 -top-12 w-48 h-48 rounded-full bg-white/10 blur-xl">
                </div>
                <div
                    class="pointer-events-none absolute right-32 -bottom-16 w-40 h-40 rounded-full bg-teal-300/15 blur-lg">
                </div>

                <div class="relative z-10 flex items-center gap-4">
                    <a href="{{ route('profile.index') }}"
                        class="w-11 h-11 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-white transition-all duration-300 hover:scale-105 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-xl">arrow_back</span>
                    </a>
                    <div>
                        <div
                            class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/15 border border-white/20 text-[11px] font-bold text-emerald-50 mb-1">
                            <span class="material-symbols-outlined text-[14px]">manage_accounts</span>
                            <span>Pengaturan Profil</span>
                        </div>
                        <h1 class="text-2xl lg:text-3xl font-extrabold text-white tracking-tight leading-tight">Edit
                            Profil</h1>
                        <p class="text-emerald-50/90 text-xs lg:text-sm mt-0.5">Perbarui informasi akun, foto tampilan,
                            dan keamanan kata sandi Anda.</p>
                    </div>
                </div>

                <a href="{{ route('profile.index') }}"
                    class="relative z-10 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white text-[#0F6A3A] hover:bg-emerald-50 text-xs font-extrabold shadow-xs transition">
                    <span class="material-symbols-outlined text-[16px]">person</span>
                    <span>Kembali ke Profil</span>
                </a>
            </div>
        </div>

        <form id="editProfileForm" action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data"
            class="grid grid-cols-1 lg:grid-cols-3 gap-4 md:gap-6">
            @csrf
            @method('PUT')

            {{-- KOLOM KIRI: KARTU AVATAR --}}
            <div class="lg:col-span-1 animate-fade-in" style="animation-delay: 0.05s;">
                <div
                    class="bg-white rounded-2xl md:rounded-3xl overflow-hidden shadow-sm border border-slate-200/80 hover:shadow-lg transition-all duration-300">
                    <div
                        class="hidden md:block h-24 bg-gradient-to-r from-emerald-600 via-teal-600 to-[#0F6A3A] relative">
                    </div>

                    <div class="p-5 md:px-6 md:pb-6 md:-mt-12 text-center">
                        <div class="relative inline-block mx-auto group">
                            <label for="avatar_url" class="cursor-pointer block">
                                <img src="{{ $avatarUrl }}" id="avatarPreview" alt="{{ $user->name }}"
                                    onerror="this.style.display='none'; document.getElementById('avatarFallback').style.display='flex';"
                                    class="w-24 h-24 md:w-32 md:h-32 rounded-full object-cover shadow-md border-4 border-emerald-50 md:border-white transition-all duration-300 group-hover:scale-105 {{ $hasAvatar ? '' : 'hidden' }}">

                                <div id="avatarFallback"
                                    class="w-24 h-24 md:w-32 md:h-32 rounded-full bg-gradient-to-br from-[#0F6A3A] to-emerald-600 items-center justify-center text-white text-2xl md:text-4xl font-black shadow-md border-4 border-emerald-50 md:border-white transition-all duration-300 group-hover:scale-105 {{ $hasAvatar ? 'hidden' : 'flex' }}">
                                    {{ $initialChar }}
                                </div>

                                <div
                                    class="hidden md:flex absolute inset-0 rounded-full bg-slate-900/45 opacity-0 group-hover:opacity-100 transition-all duration-300 flex-col items-center justify-center text-white pointer-events-none">
                                    <span class="material-symbols-outlined text-2xl">photo_camera</span>
                                    <span class="text-[11px] font-bold mt-0.5">Ubah Foto</span>
                                </div>
                            </label>

                            <button type="button" id="deleteAvatarBtn" onclick="openDeleteModal()"
                                class="absolute -top-1 -right-1 w-8 h-8 rounded-full bg-rose-500 hover:bg-rose-600 text-white shadow-md items-center justify-center transition-all duration-300 hover:scale-110 z-10 cursor-pointer {{ $hasAvatar ? 'flex' : 'hidden' }}"
                                title="Hapus Foto">
                                <span class="material-symbols-outlined text-sm">delete</span>
                            </button>
                        </div>

                        <h2 class="text-base md:text-lg font-extrabold text-slate-800 mt-3 break-words">{{ $user->name
                            }}</h2>
                        <p class="text-xs font-medium text-slate-500 truncate">{{ $user->email }}</p>

                        <div class="mt-4">
                            <label for="avatar_url"
                                class="cursor-pointer inline-flex items-center justify-center gap-1.5 w-full sm:w-auto px-4 py-2.5 min-h-[42px] bg-gradient-to-r from-[#0F6A3A] to-emerald-600 hover:from-[#0b502b] hover:to-emerald-700 rounded-xl text-xs sm:text-sm font-bold text-white shadow-xs transition-all duration-300 active:scale-[0.99] md:hover:scale-[1.02]">
                                <span class="material-symbols-outlined text-base">upload</span>
                                <span>Pilih Foto Baru</span>
                            </label>
                            <input type="file" name="avatar_url" id="avatar_url"
                                accept="image/png,image/jpeg,image/webp" class="hidden">
                            <p id="selectedFileName"
                                class="hidden text-[11px] font-semibold text-[#0F6A3A] mt-1.5 truncate"></p>
                            <p class="text-[11px] text-slate-400 mt-1.5">*Hanya untuk foto tampilan, tidak mengubah ID
                                Card.</p>
                        </div>

                        <div
                            class="mt-4 md:mt-5 p-3 md:p-3.5 bg-amber-50/80 rounded-xl md:rounded-2xl text-left border border-amber-200/80">
                            <p class="text-xs font-extrabold text-amber-800 flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-sm text-amber-600">info</span>
                                <span>Ketentuan Foto</span>
                            </p>
                            <p class="text-[11px] text-amber-900/80 font-medium mt-1">Format: JPG, PNG, atau WebP.
                                Ukuran maks 2MB.</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- KOLOM KANAN: BLOK INFORMASI AKUN & KEAMANAN --}}
            <div class="lg:col-span-2 space-y-4 md:space-y-6 animate-fade-in" style="animation-delay: 0.1s;">

                {{-- Blok 1: Informasi Akun --}}
                <div
                    class="bg-white rounded-2xl md:rounded-3xl p-4 sm:p-5 lg:p-6 shadow-sm border border-slate-200/80 hover:shadow-lg transition-all duration-300">
                    <div class="flex items-center justify-between gap-2 mb-4 md:mb-5 pb-3 border-b border-emerald-100">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div
                                class="w-9 h-9 rounded-xl bg-emerald-100 flex items-center justify-center text-[#0F6A3A] shrink-0">
                                <span class="material-symbols-outlined text-lg">badge</span>
                            </div>
                            <div class="min-w-0">
                                <h2 class="text-sm sm:text-base lg:text-lg font-extrabold text-slate-800 truncate">
                                    Informasi Akun</h2>
                                <p class="text-[11px] sm:text-xs text-slate-400">Nama lengkap dikunci &amp; hanya dapat
                                    diubah Admin</p>
                            </div>
                        </div>
                        <span
                            class="hidden sm:inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200/70 text-[11px] font-bold shrink-0">
                            <span class="material-symbols-outlined text-[14px]">verified</span>
                            <span>Akun Aktif</span>
                        </span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 sm:gap-4 lg:gap-5">
                        <div>
                            <label
                                class="block text-[11px] sm:text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-1.5">
                                Nama Lengkap <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative">
                                <input type="text" name="name" value="{{ old('name', $user->name) }}" readonly
                                    class="w-full px-3.5 py-2.5 lg:px-4 lg:py-3 min-h-[44px] rounded-xl border border-slate-200 bg-slate-100/80 text-slate-600 font-bold cursor-not-allowed text-xs sm:text-sm pr-10">
                                <span
                                    class="material-symbols-outlined absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-lg">lock</span>
                            </div>
                        </div>

                        <div>
                            <label
                                class="block text-[11px] sm:text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-1.5">
                                Email <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative">
                                <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                                    class="w-full px-3.5 py-2.5 lg:px-4 lg:py-3 min-h-[44px] rounded-xl border border-slate-200 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20 bg-slate-50/40 focus:bg-white text-slate-800 font-semibold text-xs sm:text-sm transition-all duration-200 outline-none">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Blok 2: Ganti Password --}}
                <div
                    class="bg-white rounded-2xl md:rounded-3xl p-4 sm:p-5 lg:p-6 shadow-sm border border-slate-200/80 hover:shadow-lg transition-all duration-300">
                    <div class="flex items-center gap-2.5 mb-4 md:mb-5 pb-3 border-b border-teal-100">
                        <div
                            class="w-9 h-9 rounded-xl bg-teal-100 flex items-center justify-center text-teal-700 shrink-0">
                            <span class="material-symbols-outlined text-lg">lock_reset</span>
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-sm sm:text-base lg:text-lg font-extrabold text-slate-800">Ganti Password
                                (Opsional)</h2>
                            <p class="text-[11px] sm:text-xs text-slate-400">Kosongkan kolom di bawah jika tidak ingin
                                mengubah kata sandi</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 sm:gap-4 lg:gap-5">
                        <div>
                            <label
                                class="block text-[11px] sm:text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-1.5">
                                Password Baru
                            </label>
                            <div class="relative">
                                <input type="password" name="password" id="password" autocomplete="new-password"
                                    placeholder="Masukkan password baru"
                                    class="w-full px-3.5 py-2.5 lg:px-4 lg:py-3 min-h-[44px] rounded-xl border border-slate-200 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20 bg-slate-50/50 focus:bg-white text-slate-800 text-xs sm:text-sm transition-all duration-200 pr-10 outline-none">
                                <button type="button" onclick="togglePassword('password', this)"
                                    aria-label="Tampilkan atau sembunyikan password"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 flex items-center justify-center text-slate-400 hover:text-emerald-700 transition cursor-pointer">
                                    <span class="material-symbols-outlined text-lg">visibility</span>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label
                                class="block text-[11px] sm:text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-1.5">
                                Konfirmasi Password Baru
                            </label>
                            <div class="relative">
                                <input type="password" name="password_confirmation" id="password_confirmation"
                                    autocomplete="new-password" placeholder="Ulangi password baru"
                                    class="w-full px-3.5 py-2.5 lg:px-4 lg:py-3 min-h-[44px] rounded-xl border border-slate-200 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20 bg-slate-50/50 focus:bg-white text-slate-800 text-xs sm:text-sm transition-all duration-200 pr-10 outline-none">
                                <button type="button" onclick="togglePassword('password_confirmation', this)"
                                    aria-label="Tampilkan atau sembunyikan konfirmasi password"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 flex items-center justify-center text-slate-400 hover:text-emerald-700 transition cursor-pointer">
                                    <span class="material-symbols-outlined text-lg">visibility</span>
                                </button>
                            </div>
                            <p id="passwordMatchText" class="text-[11px] font-semibold mt-1.5 hidden"></p>
                        </div>
                    </div>

                    {{-- Tombol Aksi --}}
                    <div
                        class="flex flex-col sm:flex-row gap-2.5 sm:gap-3 pt-5 mt-5 md:pt-6 md:mt-6 border-t border-slate-100">
                        <button type="submit"
                            class="w-full sm:w-auto px-6 py-3 min-h-[44px] bg-gradient-to-r from-[#0F6A3A] to-emerald-600 hover:from-[#0b502b] hover:to-emerald-700 text-white font-bold rounded-xl shadow-xs hover:shadow-md transition-all duration-300 active:scale-[0.99] md:hover:scale-[1.02] flex items-center justify-center gap-2 text-xs sm:text-sm cursor-pointer">
                            <span class="material-symbols-outlined text-lg">save</span>
                            <span>Simpan Perubahan</span>
                        </button>
                        <a href="{{ route('profile.index') }}"
                            class="w-full sm:w-auto px-6 py-3 min-h-[44px] bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200/80 font-bold rounded-xl transition-all duration-300 text-center flex items-center justify-center gap-1.5 text-xs sm:text-sm">
                            <span class="material-symbols-outlined text-lg">close</span>
                            <span>Batal</span>
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- HIDDEN FORM UNTUK HAPUS AVATAR --}}
<form id="deleteAvatarForm" action="{{ route('profile.avatar.delete') }}" method="POST" class="hidden">
    @csrf
    @method('DELETE')
</form>

<div id="editProfileConfig" class="hidden" data-has-avatar="{{ $hasAvatarStr }}" data-avatar-url="{{ $avatarUrl }}">
</div>

{{-- MODAL KONFIRMASI HAPUS FOTO --}}
<div id="deleteModal" class="hidden fixed inset-0 z-[9999] items-center justify-center p-4">
    <div id="deleteModalBackdrop"
        class="absolute inset-0 bg-black/50 backdrop-blur-sm opacity-0 transition-opacity duration-300"
        onclick="closeDeleteModal()"></div>
    <div id="deleteModalContent"
        class="relative bg-white rounded-3xl shadow-2xl max-w-sm w-full p-5 sm:p-6 transform scale-90 opacity-0 transition-all duration-300 border border-slate-100">
        <div class="flex justify-center mb-4">
            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-rose-100 flex items-center justify-center">
                <span class="material-symbols-outlined text-rose-500 text-3xl sm:text-4xl">delete_forever</span>
            </div>
        </div>
        <h3 class="text-lg sm:text-xl font-black text-slate-800 text-center mb-1.5">Hapus Foto Profil?</h3>
        <p class="text-xs sm:text-sm text-slate-500 text-center mb-5 leading-relaxed">
            Foto profil akan <span class="font-bold text-rose-500">dihapus permanen</span>.
        </p>
        <div class="flex flex-col gap-2">
            <button type="button" id="confirmDeleteBtn" onclick="executeDeleteAvatar()"
                class="w-full py-3 min-h-[44px] bg-gradient-to-r from-rose-500 to-red-600 text-white font-bold rounded-xl shadow-md transition-all cursor-pointer flex items-center justify-center gap-2 text-xs sm:text-sm">
                <span class="material-symbols-outlined text-base">delete</span>
                <span>Ya, Hapus Foto</span>
            </button>
            <button type="button" id="cancelDeleteBtn" onclick="closeDeleteModal()"
                class="w-full py-3 min-h-[44px] bg-slate-100 text-slate-700 font-semibold rounded-xl transition-all cursor-pointer text-xs sm:text-sm">
                Batal
            </button>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    const configEl = document.getElementById('editProfileConfig');
    const initiallyHasAvatar = configEl && configEl.dataset.hasAvatar === 'true';
    const initialAvatarUrl = configEl ? (configEl.dataset.avatarUrl || '') : '';
    let dynamicToastTimer = null;

    window.hideDynamicToast = function () {
        const toast = document.getElementById('dynamic-toast');
        if (!toast) return;
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(-16px)';
        setTimeout(() => {
            toast.classList.add('hidden');
            toast.classList.remove('flex');
            toast.style.opacity = '';
            toast.style.transform = '';
        }, 250);
    };

    window.showProfileToast = function (message, type = 'success') {
        const toast = document.getElementById('dynamic-toast');
        const title = document.getElementById('dynamic-toast-title');
        const msg = document.getElementById('dynamic-toast-message');
        const icon = document.getElementById('dynamic-toast-icon');
        if (!toast || !title || !msg || !icon) return;

        if (dynamicToastTimer) clearTimeout(dynamicToastTimer);

        toast.classList.remove(
            'hidden',
            'bg-gradient-to-r', 'from-[#0F6A3A]', 'to-emerald-600', 'text-white',
            'bg-rose-600', 'border', 'border-rose-500'
        );
        toast.classList.add('flex', 'text-white', 'animate-slide-down-toast');

        if (type === 'error') {
            toast.classList.add('bg-rose-600');
            title.textContent = 'Gagal';
            icon.textContent = 'error';
        } else {
            toast.classList.add('bg-gradient-to-r', 'from-[#0F6A3A]', 'to-emerald-600');
            title.textContent = 'Berhasil';
            icon.textContent = 'check_circle';
        }

        msg.textContent = message;
        dynamicToastTimer = setTimeout(() => {
            window.hideDynamicToast();
        }, 3500);
    };

    document.getElementById('avatar_url')?.addEventListener('change', function (e) {
        const file = e.target.files?.[0];
        if (!file) return;

        const fileNameEl = document.getElementById('selectedFileName');
        if (fileNameEl) {
            fileNameEl.textContent = `Dipilih: ${file.name}`;
            fileNameEl.classList.remove('hidden');
        }

        const reader = new FileReader();
        reader.onload = function (ev) {
            const preview = document.getElementById('avatarPreview');
            const fallback = document.getElementById('avatarFallback');
            const deleteBtn = document.getElementById('deleteAvatarBtn');
            if (preview && fallback && ev.target?.result) {
                preview.src = ev.target.result;
                preview.style.display = 'block';
                preview.classList.remove('hidden');
                fallback.style.display = 'none';
                fallback.classList.remove('flex');
                fallback.classList.add('hidden');
            }
            if (deleteBtn) {
                deleteBtn.classList.remove('hidden');
                deleteBtn.classList.add('flex');
            }
        };
        reader.readAsDataURL(file);
    });

    function checkPasswordMatch() {
        const pass = document.getElementById('password')?.value || '';
        const confirmPass = document.getElementById('password_confirmation')?.value || '';
        const hint = document.getElementById('passwordMatchText');
        if (!hint) return;

        if (!pass && !confirmPass) {
            hint.classList.add('hidden');
            hint.textContent = '';
            return;
        }

        hint.classList.remove('hidden');
        if (pass === confirmPass) {
            hint.textContent = 'Password baru cocok.';
            hint.className = 'text-[11px] font-semibold mt-1.5 text-emerald-700';
        } else {
            hint.textContent = 'Konfirmasi password belum sama.';
            hint.className = 'text-[11px] font-semibold mt-1.5 text-rose-600';
        }
    }

    document.getElementById('password')?.addEventListener('input', checkPasswordMatch);
    document.getElementById('password_confirmation')?.addEventListener('input', checkPasswordMatch);

    window.openDeleteModal = function () {
        const modal = document.getElementById('deleteModal');
        const backdrop = document.getElementById('deleteModalBackdrop');
        const content = document.getElementById('deleteModalContent');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        requestAnimationFrame(() => {
            backdrop.classList.remove('opacity-0');
            backdrop.classList.add('opacity-100');
            content.classList.remove('scale-90', 'opacity-0');
            content.classList.add('scale-100', 'opacity-100');
        });
        document.body.style.overflow = 'hidden';
    };

    window.closeDeleteModal = function () {
        const modal = document.getElementById('deleteModal');
        const backdrop = document.getElementById('deleteModalBackdrop');
        const content = document.getElementById('deleteModalContent');
        backdrop.classList.remove('opacity-100');
        backdrop.classList.add('opacity-0');
        content.classList.remove('scale-100', 'opacity-100');
        content.classList.add('scale-90', 'opacity-0');
        setTimeout(() => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }, 300);
    };

    window.executeDeleteAvatar = function () {
        const form = document.getElementById('deleteAvatarForm');
        if (!form) return;

        const confirmBtn = document.getElementById('confirmDeleteBtn');
        const cancelBtn = document.getElementById('cancelDeleteBtn');
        const originalHTML = confirmBtn.innerHTML;
        confirmBtn.disabled = true;
        if (cancelBtn) cancelBtn.disabled = true;
        confirmBtn.innerHTML = '<span class="material-symbols-outlined text-base animate-spin">progress_activity</span><span>Menghapus...</span>';

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ||
            form.querySelector('input[name="_token"]')?.value;

        fetch(form.action, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: new FormData(form)
        })
            .then(response => {
                const contentType = response.headers.get("content-type");
                if (!contentType || !contentType.includes("application/json")) {
                    throw new TypeError("Server tidak merespon dalam format JSON. Kemungkinan terjadi error 404/500.");
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    const preview = document.getElementById('avatarPreview');
                    const fallback = document.getElementById('avatarFallback');
                    const deleteBtn = document.getElementById('deleteAvatarBtn');
                    const fileInput = document.getElementById('avatar_url');
                    const fileNameEl = document.getElementById('selectedFileName');

                    if (preview) {
                        preview.src = '';
                        preview.style.display = 'none';
                        preview.classList.add('hidden');
                    }
                    if (fallback) {
                        fallback.style.display = 'flex';
                        fallback.classList.remove('hidden');
                        fallback.classList.add('flex');
                    }
                    if (deleteBtn) {
                        deleteBtn.classList.add('hidden');
                        deleteBtn.classList.remove('flex');
                    }
                    if (fileInput) {
                        fileInput.value = '';
                    }
                    if (fileNameEl) {
                        fileNameEl.textContent = '';
                        fileNameEl.classList.add('hidden');
                    }

                    window.closeDeleteModal();
                    window.showProfileToast(data.message || 'Foto profil berhasil dihapus.', 'success');
                } else {
                    throw new Error(data.message || 'Gagal menghapus foto');
                }
            })
            .catch(error => {
                console.error('❌ Error:', error);
                window.closeDeleteModal();
                window.showProfileToast(error.message || 'Terjadi kesalahan pada server', 'error');
            })
            .finally(() => {
                confirmBtn.disabled = false;
                if (cancelBtn) cancelBtn.disabled = false;
                confirmBtn.innerHTML = originalHTML;
            });
    };

    window.togglePassword = function (fieldId, btnEl) {
        const field = document.getElementById(fieldId);
        if (!field) return;
        const isPassword = field.getAttribute('type') === 'password';
        field.setAttribute('type', isPassword ? 'text' : 'password');
        const icon = btnEl?.querySelector('.material-symbols-outlined');
        if (icon) {
            icon.textContent = isPassword ? 'visibility_off' : 'visibility';
        }
    };

    document.addEventListener('DOMContentLoaded', function () {
        const toast = document.getElementById('success-toast');
        if (toast) {
            setTimeout(function () {
                toast.style.transition = 'all 0.4s ease';
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(-20px)';
                setTimeout(function () {
                    toast.remove();
                }, 400);
            }, 4000);
        }
    });
</script>
@endpush