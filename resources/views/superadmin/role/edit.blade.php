@extends('layouts.superadmin')

@section('title', 'Edit Role')

@section('content')

@if($errors->any())
    <div class="transition-all mb-4 p-3 bg-red-50 border border-red-200 rounded-xl text-red-700 text-sm">
        <ul class="list-disc list-inside">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="space-y-4 lg:space-y-6">

    {{-- Header --}}
    <div class="transition-all">
        <div class="flex items-center gap-3">
            <a href="{{ route('superadmin.roles.index') }}" class="p-1.5 rounded-lg hover:bg-slate-100 transition-all duration-300 hover:rotate-12">
                <span class="material-symbols-outlined text-xl">arrow_back</span>
            </a>
            <div>
                <h1 class="text-2xl lg:text-3xl font-black text-slate-800">Edit Role</h1>
                <p class="text-slate-500 text-sm mt-0.5">Perbarui data role <span class="font-semibold text-slate-700">"{{ $role->name }}"</span></p>
            </div>
        </div>
    </div>

    {{-- Form --}}
    <div class="transition-all">
        <div class="bg-white rounded-2xl lg:rounded-3xl p-5 lg:p-6 shadow-sm hover:shadow-xl transition-all duration-300">
            
            <form action="{{ route('superadmin.roles.update', $role->id) }}" method="POST" class="space-y-5">
                @csrf
                @method('PUT')

                {{-- Field Nama Role --}}
                <div class="group">
                    <label class="block text-sm font-bold text-slate-700 mb-2">
                        Nama Role <span class="text-red-500">*</span>
                    </label>
                    <input type="text" 
                           name="name" 
                           value="{{ old('name', $role->name) }}"
                           placeholder="Contoh: Super Admin, Manager, Staff"
                           class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-blue-500 focus:ring-blue-500 bg-white transition-all duration-300 group-hover:shadow-md group-hover:border-blue-300 @error('name') border-red-500 @enderror">
                    <p class="text-xs text-slate-400 mt-1">Nama role akan digunakan untuk mengidentifikasi hak akses</p>
                    @error('name')
                        <p class="text-xs text-red-500 mt-1 animate-shake">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Field Guard Name --}}
                <div class="group">
                    <label class="block text-sm font-bold text-slate-700 mb-2">Guard Name</label>
                    <input type="text" 
                           name="guard_name" 
                           value="{{ old('guard_name', $role->guard_name ?? 'web') }}"
                           placeholder="web"
                           class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-blue-500 focus:ring-blue-500 bg-white transition-all duration-300 group-hover:shadow-md group-hover:border-blue-300 @error('guard_name') border-red-500 @enderror">
                    <p class="text-xs text-slate-400 mt-1">Default: web. Biarkan kosong jika tidak yakin</p>
                    @error('guard_name')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Field Deskripsi --}}
                <div class="group">
                    <label class="block text-sm font-bold text-slate-700 mb-2">Deskripsi</label>
                    <textarea name="desc" 
                              rows="3" 
                              placeholder="Deskripsi role (opsional)"
                              class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-blue-500 focus:ring-blue-500 bg-white transition-all duration-300 group-hover:shadow-md group-hover:border-blue-300 @error('desc') border-red-500 @enderror">{{ old('desc', $role->desc) }}</textarea>
                    <p class="text-xs text-slate-400 mt-1">Tambahkan deskripsi singkat untuk role ini</p>
                    @error('desc')
                        <p class="text-xs text-red-500 mt-1 animate-shake">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Info Jumlah User --}}
                <div class="p-4 bg-gradient-to-r from-blue-50 to-cyan-50 rounded-xl border border-blue-100">
                    <p class="text-xs text-slate-600 flex items-start gap-2">
                        <span class="material-symbols-outlined text-sm text-blue-500 mt-0.5">people</span>
                        <span>Role ini digunakan oleh <strong>{{ $role->users()->count() }}</strong> user. Perubahan nama role tidak akan mempengaruhi user yang sudah memiliki role ini.</span>
                    </p>
                </div>

                {{-- Tombol Aksi --}}
                <div class="flex flex-wrap gap-3 pt-2">
                    <button type="submit" class="group relative overflow-hidden px-6 py-3 bg-gradient-to-r from-blue-600 to-cyan-500 text-white font-bold rounded-xl hover:shadow-lg transition-all duration-300">
                        <span class="absolute inset-0 bg-white/20 transform -translate-x-full group-hover:translate-x-0 transition-transform duration-300"></span>
                        <span class="material-symbols-outlined text-base align-middle mr-1 relative z-10">save</span>
                        <span class="align-middle relative z-10">Update Role</span>
                    </button>
                    <a href="{{ route('superadmin.roles.index') }}" class="px-6 py-3 bg-slate-100 text-slate-600 font-bold rounded-xl hover:bg-slate-200 transition-all duration-300">
                        <span class="material-symbols-outlined text-base align-middle mr-1">close</span>
                        <span class="align-middle">Batal</span>
                    </a>
                </div>

            </form>

        </div>
    </div>

</div>

@push('scripts')
<script>
</script>
@endpush

@push('styles')
<style>
    .translate-y-8 { transform: translateY(2rem); }
    .-translate-x-8 { transform: translateX(-2rem); }
    .translate-y-0 { transform: translateY(0); }
    .translate-x-0 { transform: translateX(0); }
    .opacity-0 { opacity: 0; }
    .opacity-100 { opacity: 1; }
    .hover\:scale-105:hover { transform: scale(1.05); }
    .hover\:scale-110:hover { transform: scale(1.1); }
    .animate-shake { animation: shake 0.3s ease-in-out; }
    body::before {
        content: '';
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 3px;
        background: linear-gradient(90deg, transparent, #3b82f6, #06b6d4, transparent);
        z-index: 9999;
        pointer-events: none;
    }
</style>
@endpush
@endsection