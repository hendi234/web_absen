<div class="animate-item transform translate-y-8 opacity-0 transition-all duration-500 ease-out" style="transition-delay: 0.2s">
    <div class="bg-white rounded-2xl lg:rounded-3xl p-5 lg:p-6 shadow-sm hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
        <h3 class="text-lg font-bold text-slate-800 mb-4 flex items-center gap-2">
            <span class="material-symbols-outlined text-blue-500">description</span>
            Detail Request
        </h3>

        <div class="space-y-4">
            @if($request->reason)
            <div class="p-4 bg-slate-50 rounded-xl">
                <p class="text-xs text-slate-400">Alasan</p>
                <p class="text-sm font-semibold text-slate-800">{{ $request->reason }}</p>
            </div>
            @endif

            @if($request->isIzin())
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="p-4 bg-slate-50 rounded-xl">
                    <p class="text-xs text-slate-400">Jenis Izin</p>
                    <p class="text-sm font-semibold text-slate-800">{{ $request->getFormattedLeaveTypeAttribute() }}</p>
                </div>
                <div class="p-4 bg-slate-50 rounded-xl">
                    <p class="text-xs text-slate-400">Tanggal Mulai</p>
                    <p class="text-sm font-semibold text-slate-800">{{ $request->start_date ? Carbon\Carbon::parse($request->start_date)->translatedFormat('d M Y') : '-' }}</p>
                </div>
                <div class="p-4 bg-slate-50 rounded-xl">
                    <p class="text-xs text-slate-400">Tanggal Selesai</p>
                    <p class="text-sm font-semibold text-slate-800">{{ $request->end_date ? Carbon\Carbon::parse($request->end_date)->translatedFormat('d M Y') : '-' }}</p>
                </div>
                <div class="p-4 bg-slate-50 rounded-xl">
                    <p class="text-xs text-slate-400">Cuti Bersama</p>
                    <p class="text-sm font-semibold text-slate-800">{{ $request->cuti_bersama ?? '-' }}</p>
                </div>
                <div class="p-4 bg-slate-50 rounded-xl">
                    <p class="text-xs text-slate-400">Cuti Tahunan</p>
                    <p class="text-sm font-semibold text-slate-800">{{ $request->cuti_tahunan ?? '-' }}</p>
                </div>
                <div class="p-4 bg-slate-50 rounded-xl">
                    <p class="text-xs text-slate-400">Sisa Cuti</p>
                    <p class="text-sm font-semibold text-slate-800">{{ $request->sisa_cuti ?? '-' }}</p>
                </div>
            </div>
            @endif

            @if($request->isLembur())
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="p-4 bg-slate-50 rounded-xl">
                    <p class="text-xs text-slate-400">Tanggal Lembur</p>
                    <p class="text-sm font-semibold text-slate-800">{{ $request->overtime_date ? Carbon\Carbon::parse($request->overtime_date)->translatedFormat('d M Y') : '-' }}</p>
                </div>
                <div class="p-4 bg-slate-50 rounded-xl">
                    <p class="text-xs text-slate-400">Jam Mulai</p>
                    <p class="text-sm font-semibold text-slate-800">{{ $request->time_start ?? '-' }}</p>
                </div>
                <div class="p-4 bg-slate-50 rounded-xl">
                    <p class="text-xs text-slate-400">Jam Selesai</p>
                    <p class="text-sm font-semibold text-slate-800">{{ $request->time_end ?? '-' }}</p>
                </div>
                <div class="p-4 bg-slate-50 rounded-xl">
                    <p class="text-xs text-slate-400">Durasi Lembur</p>
                    <p class="text-sm font-semibold text-slate-800">{{ $request->overtime_duration ?? '-' }}</p>
                </div>
            </div>
            @endif

            @if($request->isKas())
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="p-4 bg-slate-50 rounded-xl">
                    <p class="text-xs text-slate-400">Jumlah</p>
                    <p class="text-sm font-semibold text-slate-800">Rp {{ number_format($request->amount ?? 0, 0, ',', '.') }}</p>
                </div>
                <div class="p-4 bg-slate-50 rounded-xl">
                    <p class="text-xs text-slate-400">Tanggal Transaksi</p>
                    <p class="text-sm font-semibold text-slate-800">{{ $request->transaction_date ? Carbon\Carbon::parse($request->transaction_date)->translatedFormat('d M Y') : '-' }}</p>
                </div>
                <div class="p-4 bg-slate-50 rounded-xl md:col-span-2">
                    <p class="text-xs text-slate-400">Kategori</p>
                    <p class="text-sm font-semibold text-slate-800">{{ $request->kas_category ?? '-' }}</p>
                </div>
            </div>
            @endif

            @if($request->hasLocation())
            <div class="p-4 bg-slate-50 rounded-xl">
                <p class="text-xs text-slate-400">Lokasi</p>
                <div class="mt-1">
                    <p class="text-sm text-slate-800">{{ $request->location_name ?? $request->location_address ?? '-' }}</p>
                    @if($request->google_maps_link)
                    <a href="{{ $request->google_maps_link }}" target="_blank" class="text-sm text-blue-600 hover:underline flex items-center gap-1 mt-1">
                        <span class="material-symbols-outlined text-sm">map</span>
                        Lihat di Maps
                    </a>
                    @endif
                </div>
            </div>
            @endif

            @if($request->hasPhotos())
            <div class="p-4 bg-slate-50 rounded-xl">
                <p class="text-xs text-slate-400 mb-2">Foto ({{ $request->photos_count }})</p>
                <div class="flex flex-wrap gap-2">
                    @foreach($request->photo_urls as $photo)
                    <a href="{{ $photo }}" target="_blank" class="block">
                        <img src="{{ $photo }}" alt="Foto" class="w-20 h-20 object-cover rounded-lg border border-slate-200 hover:shadow-lg transition">
                    </a>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>
</div>