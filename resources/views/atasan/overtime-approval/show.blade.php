@extends('layouts.app')

@section('title', 'Review Pengajuan Lembur')

@section('content')
@php
$emp = $overtimeRequest->employe;
$user = $emp?->user;
$status = $overtimeRequest->status ?? 'pending';

$isPaid = ($overtimeRequest->compensation_type ?? 'paid') === 'paid';
$typeLabel = $overtimeRequest->overtime_type_label
?? match($overtimeRequest->overtime_type ?? 'after_shift') {
'before_shift' => 'Sebelum Shift',
'after_shift' => 'Sesudah Shift',
'holiday' => 'Hari Libur',
'weekend' => 'Akhir Pekan',
default => ucfirst(str_replace('_', ' ', $overtimeRequest->overtime_type ?? 'Lembur')),
};

$statusBadge = match($status) {
'approved' => ['bg' => 'bg-emerald-100 text-emerald-800 border-emerald-200', 'dot' => 'bg-emerald-500', 'label' =>
'Disetujui'],
'rejected' => ['bg' => 'bg-rose-100 text-rose-800 border-rose-200', 'dot' => 'bg-rose-500', 'label' => 'Ditolak'],
'cancelled' => ['bg' => 'bg-slate-100 text-slate-700 border-slate-200', 'dot' => 'bg-slate-400', 'label' =>
'Dibatalkan'],
default => ['bg' => 'bg-amber-100 text-amber-800 border-amber-200', 'dot' => 'bg-amber-500', 'label' => 'Menunggu
Persetujuan'],
};

$viewerUser = auth()->user();
$viewerRole = $viewerUser?->role ?? '';
$hasResetRoute = \Illuminate\Support\Facades\Route::has('atasan.overtime-approval.reset');
$canResetRequest = in_array($viewerRole, ['admin', 'super_admin'], true) && $hasResetRoute;

$dateFormatted = $overtimeRequest->overtime_date
? \Carbon\Carbon::parse($overtimeRequest->overtime_date)->locale('id')->translatedFormat('l, d F Y')
: '-';

$startTimeFormatted = $overtimeRequest->start_time
? \Carbon\Carbon::parse($overtimeRequest->start_time)->format('H:i')
: '-';

$endTimeFormatted = $overtimeRequest->end_time
? \Carbon\Carbon::parse($overtimeRequest->end_time)->format('H:i')
: '-';

$netHours = (float) ($overtimeRequest->net_overtime_hours ?? $overtimeRequest->overtime_hours ?? 0);
$breakHours = (float) ($overtimeRequest->break_hours ?? 0);
$estimatedPay = $overtimeRequest->estimated_pay ?? null;

$avatarUrl = $emp?->photo_url
?? ($user?->avatar_url ?? null)
?? 'https://ui-avatars.com/api/?name=' . urlencode($emp?->name ?? $user?->name ?? 'Karyawan') .
'&background=0d9488&color=fff';

$approveRouteUrl = route('atasan.overtime-approval.approve', $overtimeRequest);
$rejectRouteUrl = route('atasan.overtime-approval.reject', $overtimeRequest);
$resetRouteUrl = $hasResetRoute ? route('atasan.overtime-approval.reset', $overtimeRequest) : '';
@endphp

<div x-data="overtimeReviewPage()" data-approve-url="{{ $approveRouteUrl }}" data-reject-url="{{ $rejectRouteUrl }}"
    data-reset-url="{{ $resetRouteUrl }}" class="min-h-screen bg-slate-50/70 pb-24 md:pb-12">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 space-y-6">

        {{-- Top Breadcrumb & Back --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('atasan.overtime-approval.index') }}"
                class="inline-flex items-center gap-2 text-sm font-medium text-slate-600 hover:text-teal-700 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                <span>Kembali ke Daftar Persetujuan Lembur</span>
            </a>

            <span
                class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold border {{ $statusBadge['bg'] }}">
                <span class="w-2 h-2 rounded-full {{ $statusBadge['dot'] }}"></span>
                {{ $statusBadge['label'] }}
            </span>
        </div>

        {{-- Flash Messages --}}
        @if(session('success'))
        <div
            class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        </div>
        @endif

        @if(session('error'))
        <div
            class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800 flex items-center gap-2.5">
            <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>{{ session('error') }}</span>
        </div>
        @endif

        @if($errors->any())
        <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
            <p class="font-semibold mb-1">Periksa kembali input Anda:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        {{-- Hero Header Card --}}
        <div
            class="rounded-2xl bg-gradient-to-r from-teal-700 via-teal-600 to-cyan-700 text-white shadow-sm overflow-hidden">
            <div class="p-6 sm:p-7 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                <div class="flex items-start sm:items-center gap-4">
                    <img src="{{ $avatarUrl }}" alt="{{ $emp?->name ?? $user?->name ?? 'Karyawan' }}"
                        class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl object-cover ring-2 ring-white/30 bg-white/10 shrink-0">
                    <div>
                        <div class="flex flex-wrap items-center gap-2 text-xs font-medium text-teal-100 mb-1">
                            <span>Pengajuan Lembur #{{ $overtimeRequest->id }}</span>
                            <span>•</span>
                            <span>{{ $typeLabel }}</span>
                            <span>•</span>
                            <span>{{ $isPaid ? 'Lembur Berbayar (Uang)' : 'Kompensasi Libur / Ekstra' }}</span>
                        </div>
                        <h1 class="text-xl sm:text-2xl font-bold tracking-tight">
                            {{ $emp?->name ?? $user?->name ?? 'Karyawan' }}
                        </h1>
                        <p class="text-sm text-teal-100/90 mt-0.5">
                            {{ $emp?->position ?? $emp?->jabatan ?? 'Karyawan' }}
                            @if($emp?->division?->name)
                            • Divisi {{ $emp->division->name }}
                            @endif
                            @if($emp?->branch?->name ?? $emp?->cabang?->name ?? null)
                            • Cabang {{ $emp?->branch?->name ?? $emp?->cabang?->name }}
                            @endif
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 lg:min-w-[360px]">
                    <div class="rounded-xl bg-white/10 backdrop-blur-xs px-4 py-3 border border-white/15">
                        <p class="text-[11px] uppercase tracking-wider text-teal-100">Durasi Bersih</p>
                        <p class="text-lg font-bold mt-0.5">{{ number_format($netHours, 1) }} Jam</p>
                    </div>
                    <div class="rounded-xl bg-white/10 backdrop-blur-xs px-4 py-3 border border-white/15">
                        <p class="text-[11px] uppercase tracking-wider text-teal-100">Waktu Lembur</p>
                        <p class="text-lg font-bold mt-0.5">{{ $startTimeFormatted }} - {{ $endTimeFormatted }}</p>
                    </div>
                    <div
                        class="col-span-2 sm:col-span-1 rounded-xl bg-white/10 backdrop-blur-xs px-4 py-3 border border-white/15">
                        <p class="text-[11px] uppercase tracking-wider text-teal-100">Tanggal</p>
                        <p class="text-sm font-semibold mt-1 truncate">
                            {{ $overtimeRequest->overtime_date ?
                            \Carbon\Carbon::parse($overtimeRequest->overtime_date)->locale('id')->translatedFormat('d M
                            Y') : '-' }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Main Grid Content --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            {{-- Left 2 Columns: Detail Lembur & Alasan --}}
            <div class="lg:col-span-2 space-y-6">

                {{-- Rincian Waktu & Perhitungan --}}
                <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs p-5 sm:p-6">
                    <h2 class="text-base font-bold text-slate-800 mb-4">Rincian Waktu & Perhitungan Lembur</h2>

                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-100">
                            <dt class="text-xs font-medium text-slate-500">Tanggal Lembur</dt>
                            <dd class="mt-1 font-semibold text-slate-800">{{ $dateFormatted }}</dd>
                        </div>

                        <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-100">
                            <dt class="text-xs font-medium text-slate-500">Rentang Jam Lembur</dt>
                            <dd class="mt-1 font-semibold text-slate-800">{{ $startTimeFormatted }} s/d {{
                                $endTimeFormatted }} WIB</dd>
                        </div>

                        <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-100">
                            <dt class="text-xs font-medium text-slate-500">Jenis Lembur</dt>
                            <dd class="mt-1 font-semibold text-slate-800">{{ $typeLabel }}</dd>
                        </div>

                        <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-100">
                            <dt class="text-xs font-medium text-slate-500">Istirahat Lembur</dt>
                            <dd class="mt-1 font-semibold text-slate-800">{{ number_format($breakHours, 1) }} Jam</dd>
                        </div>

                        <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-100">
                            <dt class="text-xs font-medium text-slate-500">Total Jam Lembur Bersih</dt>
                            <dd class="mt-1 font-semibold text-teal-700">{{ number_format($netHours, 1) }} Jam</dd>
                        </div>

                        <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-100">
                            <dt class="text-xs font-medium text-slate-500">Skema Kompensasi</dt>
                            <dd class="mt-1 font-semibold text-slate-800">
                                {{ $isPaid ? 'Lembur Berbayar (Uang)' : 'Kompensasi Libur / Ekstra' }}
                                @if(!is_null($estimatedPay) && $isPaid)
                                <span class="block text-xs font-medium text-emerald-700 mt-0.5">
                                    Estimasi: Rp {{ number_format((float) $estimatedPay, 0, ',', '.') }}
                                </span>
                                @endif
                            </dd>
                        </div>
                    </dl>
                </div>

                {{-- Alasan & Catatan Pekerjaan --}}
                <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-4">
                    <h2 class="text-base font-bold text-slate-800">Alasan & Uraian Pekerjaan Lembur</h2>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Alasan /
                            Keperluan</p>
                        <div
                            class="rounded-xl bg-slate-50 border border-slate-100 p-4 text-sm text-slate-700 leading-relaxed whitespace-pre-line">
                            {{ $overtimeRequest->reason ?? $overtimeRequest->notes ?? 'Tidak ada keterangan alasan yang
                            dicantumkan.' }}
                        </div>
                    </div>

                    @if(!empty($overtimeRequest->work_output) || !empty($overtimeRequest->task_description))
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Target / Hasil
                            Pekerjaan</p>
                        <div
                            class="rounded-xl bg-slate-50 border border-slate-100 p-4 text-sm text-slate-700 leading-relaxed whitespace-pre-line">
                            {{ $overtimeRequest->work_output ?? $overtimeRequest->task_description }}
                        </div>
                    </div>
                    @endif

                    @if(!empty($overtimeRequest->approval_note) || !empty($overtimeRequest->rejection_reason) ||
                    !empty($overtimeRequest->note))
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Catatan Approver
                            / Penolakan</p>
                        <div
                            class="rounded-xl bg-amber-50/70 border border-amber-200/80 p-4 text-sm text-slate-800 leading-relaxed whitespace-pre-line">
                            {{ $overtimeRequest->approval_note ?? $overtimeRequest->rejection_reason ??
                            $overtimeRequest->note }}
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Right Column: Riwayat & Panel Aksi --}}
            <div class="space-y-6">

                {{-- Panel Keputusan Approval --}}
                <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs p-5 sm:p-6">
                    <h2 class="text-base font-bold text-slate-800 mb-1">Keputusan Persetujuan</h2>
                    <p class="text-xs text-slate-500 mb-4">
                        Pastikan jam lembur dan kebutuhan pekerjaan sudah sesuai sebelum menetapkan status.
                    </p>

                    @if($status === 'pending')
                    <div class="space-y-3">
                        <button type="button" @click="openModal('approve')"
                            class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 transition shadow-xs cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Setujui Pengajuan Lembur</span>
                        </button>

                        <button type="button" @click="openModal('reject')"
                            class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:ring-offset-2 transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                            <span>Tolak Pengajuan Lembur</span>
                        </button>
                    </div>
                    @else
                    <div class="rounded-xl p-4 border {{ $statusBadge['bg'] }} text-xs space-y-1">
                        <p class="font-bold text-sm">Status saat ini: {{ $statusBadge['label'] }}</p>
                        @if($overtimeRequest->approved_at ?? $overtimeRequest->updated_at ?? null)
                        <p class="opacity-90">
                            Diperbarui pada: {{ \Carbon\Carbon::parse($overtimeRequest->approved_at ??
                            $overtimeRequest->updated_at)->locale('id')->translatedFormat('d M Y H:i') }}
                        </p>
                        @endif
                    </div>
                    @endif

                    @if($canResetRequest && $status !== 'pending')
                    <div class="mt-4 pt-4 border-t border-slate-100">
                        <button type="button" @click="openModal('reset')"
                            class="w-full inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            <span>Reset Status ke Pending</span>
                        </button>
                    </div>
                    @endif
                </div>

                {{-- Metadata Pengajuan --}}
                <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-3 text-sm">
                    <h2 class="text-base font-bold text-slate-800 mb-2">Informasi Pengajuan</h2>

                    <div class="flex items-center justify-between py-2 border-b border-slate-100">
                        <span class="text-slate-500">ID Pengajuan</span>
                        <span class="font-semibold text-slate-800">#{{ $overtimeRequest->id }}</span>
                    </div>

                    <div class="flex items-center justify-between py-2 border-b border-slate-100">
                        <span class="text-slate-500">Tanggal Diajukan</span>
                        <span class="font-semibold text-slate-800">
                            {{ $overtimeRequest->created_at ?
                            \Carbon\Carbon::parse($overtimeRequest->created_at)->locale('id')->translatedFormat('d M Y
                            H:i') : '-' }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between py-2">
                        <span class="text-slate-500">Approver / Peninjau</span>
                        <span class="font-semibold text-slate-800 text-right">
                            {{ $overtimeRequest->approver?->name ?? $overtimeRequest->approvedBy?->name ?? '-' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Sticky Action Bar Mobile --}}
    @if($status === 'pending')
    <div
        class="md:hidden fixed bottom-0 inset-x-0 z-30 bg-white/95 backdrop-blur-xs border-t border-slate-200 px-4 py-3 flex items-center gap-3 shadow-lg">
        <button type="button" @click="openModal('reject')"
            class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl text-sm font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 transition">
            <span>Tolak</span>
        </button>
        <button type="button" @click="openModal('approve')"
            class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 transition">
            <span>Setujui</span>
        </button>
    </div>
    @endif

    {{-- Modal Konfirmasi Aksi --}}
    <div x-show="modalOpen" x-cloak x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4"
        @keydown.escape.window="closeModal()">
        <div x-show="modalOpen" x-transition.scale.origin.center @click.outside="closeModal()"
            class="w-full max-w-md rounded-2xl bg-white shadow-xl border border-slate-200 overflow-hidden">

            <form :action="formAction" method="POST">
                @csrf
                @if($canResetRequest)
                <template x-if="actionType === 'reset'">
                    <input type="hidden" name="_method" value="PATCH">
                </template>
                @endif

                <div class="p-5 sm:p-6 space-y-4">
                    <div class="flex items-start gap-3">
                        <div :class="{
                            'bg-teal-100 text-teal-700': actionType === 'approve',
                            'bg-rose-100 text-rose-700': actionType === 'reject',
                            'bg-slate-100 text-slate-700': actionType === 'reset'
                        }" class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 font-bold">
                            <span
                                x-text="actionType === 'approve' ? '✓' : (actionType === 'reject' ? '!' : '↺')"></span>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-900" x-text="modalTitle"></h3>
                            <p class="text-xs text-slate-500 mt-0.5" x-text="modalDescription"></p>
                        </div>
                    </div>

                    <div x-show="actionType !== 'reset'">
                        <label for="approval_note" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            <span
                                x-text="actionType === 'reject' ? 'Alasan Penolakan (Wajib diisi)' : 'Catatan Persetujuan (Opsional)'"></span>
                        </label>
                        <textarea id="approval_note" name="note" rows="3" x-model="note"
                            :required="actionType === 'reject'"
                            :placeholder="actionType === 'reject' ? 'Tuliskan alasan penolakan pengajuan lembur...' : 'Tambahkan catatan jika diperlukan...'"
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500"></textarea>
                    </div>
                </div>

                <div class="bg-slate-50 px-5 py-3.5 flex items-center justify-end gap-2.5 border-t border-slate-100">
                    <button type="button" @click="closeModal()"
                        class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-200 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" :class="{
                                'bg-teal-600 hover:bg-teal-700 focus:ring-teal-500': actionType === 'approve',
                                'bg-rose-600 hover:bg-rose-700 focus:ring-rose-500': actionType === 'reject',
                                'bg-slate-700 hover:bg-slate-800 focus:ring-slate-500': actionType === 'reset'
                            }"
                        class="px-4 py-2 rounded-xl text-xs font-semibold text-white transition focus:outline-none focus:ring-2 focus:ring-offset-2 cursor-pointer">
                        <span x-text="submitLabel"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function overtimeReviewPage() {
        const rootEl = document.querySelector('[data-approve-url]');

        return {
            modalOpen: false,
            actionType: 'approve',
            note: '',
            approveUrl: rootEl ? rootEl.getAttribute('data-approve-url') || '' : '',
            rejectUrl: rootEl ? rootEl.getAttribute('data-reject-url') || '' : '',
            resetUrl: rootEl ? rootEl.getAttribute('data-reset-url') || '' : '',

            get formAction() {
                if (this.actionType === 'reject') return this.rejectUrl;
                if (this.actionType === 'reset') return this.resetUrl;
                return this.approveUrl;
            },

            get modalTitle() {
                if (this.actionType === 'reject') return 'Tolak Pengajuan Lembur';
                if (this.actionType === 'reset') return 'Reset Status ke Pending';
                return 'Setujui Pengajuan Lembur';
            },

            get modalDescription() {
                if (this.actionType === 'reject') return 'Pengajuan akan ditandai sebagai ditolak dan dicatat beserta alasannya.';
                if (this.actionType === 'reset') return 'Status pengajuan akan dikembalikan menjadi menunggu persetujuan.';
                return 'Pengajuan lembur akan disetujui sesuai rincian jam yang tercatat.';
            },

            get submitLabel() {
                if (this.actionType === 'reject') return 'Konfirmasi Tolak';
                if (this.actionType === 'reset') return 'Ya, Reset Status';
                return 'Ya, Setujui';
            },

            openModal(type) {
                this.actionType = type;
                this.note = '';
                this.modalOpen = true;
            },

            closeModal() {
                this.modalOpen = false;
            }
        };
    }
</script>
@endsection