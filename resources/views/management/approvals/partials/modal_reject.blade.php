{{-- ============================================ --}}
{{-- MODAL KONFIRMASI - APPROVE / REJECT / RESET --}}
{{-- ============================================ --}}

@php
    // ⭐ DEKLARASIKAN VARIABEL DI SINI
    if (!isset($currentStatusValue)) {
        if ($currentLevel === 'admin') {
            $currentStatusValue = $request->hrd_status ?? 'pending';
        } elseif ($currentLevel === 'owner') {
            $currentStatusValue = $request->owner_status ?? 'pending';
        } else {
            $statusField = $currentLevel . '_status';
            $currentStatusValue = $request->{$statusField} ?? 'pending';
        }
    }
@endphp

{{-- ============================================ --}}
{{-- MODAL APPROVE --}}
{{-- ============================================ --}}
<div id="approveModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm hidden">
    <div class="bg-white rounded-3xl p-6 lg:p-8 max-w-md w-full mx-4 shadow-2xl transform transition-all duration-300 scale-95 opacity-0" id="approveModalContent">
        <div class="text-center">
            <div class="w-20 h-20 mx-auto rounded-full bg-gradient-to-br from-emerald-400 to-green-500 flex items-center justify-center shadow-lg shadow-emerald-500/30 mb-4">
                <span class="material-symbols-outlined text-4xl text-white">check_circle</span>
            </div>
            
            <h2 class="text-2xl font-black text-slate-800">Konfirmasi Approve</h2>
            <p class="text-slate-500 text-sm mt-2">
                Apakah Anda yakin ingin menyetujui request ini di level <strong class="text-slate-700">{{ ucfirst($currentLevel) }}</strong>?
            </p>
            
            <div class="mt-4 p-3 bg-slate-50 rounded-xl text-left text-sm">
                <div class="flex justify-between py-1 border-b border-slate-100">
                    <span class="text-slate-500">Pemohon</span>
                    <span class="font-medium text-slate-700">{{ $request->employes->user->name ?? '-' }}</span>
                </div>
                <div class="flex justify-between py-1 border-b border-slate-100">
                    <span class="text-slate-500">Divisi</span>
                    <span class="font-medium text-slate-700">{{ $request->employes->division->name ?? '-' }}</span>
                </div>
                <div class="flex justify-between py-1">
                    <span class="text-slate-500">Tipe</span>
                    <span class="font-medium text-slate-700">{{ ucfirst($request->type) }}</span>
                </div>
            </div>
        </div>

        <div class="flex gap-3 mt-6">
            <button onclick="closeApproveModal()" class="flex-1 px-6 py-3 bg-slate-100 text-slate-600 font-bold rounded-xl hover:bg-slate-200 transition-all duration-300">
                Batal
            </button>
            <form action="{{ route('admin.approvals.approve', $request->id) }}" method="POST" class="flex-1">
                @csrf
                @method('PUT')
                <input type="hidden" name="level" value="{{ $currentLevel }}">
                <button type="submit" class="w-full px-6 py-3 bg-gradient-to-r from-emerald-500 to-green-500 hover:from-emerald-600 hover:to-green-600 text-white font-bold rounded-xl transition-all duration-300 hover:scale-105 shadow-lg shadow-emerald-500/25">
                    <span class="flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-base">check_circle</span>
                        Ya, Approve
                    </span>
                </button>
            </form>
        </div>
    </div>
</div>

{{-- ============================================ --}}
{{-- MODAL REJECT --}}
{{-- ============================================ --}}
<div id="rejectModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm hidden">
    <div class="bg-white rounded-3xl p-6 lg:p-8 max-w-md w-full mx-4 shadow-2xl transform transition-all duration-300 scale-95 opacity-0" id="rejectModalContent">
        <div class="text-center">
            <div class="w-20 h-20 mx-auto rounded-full bg-gradient-to-br from-red-400 to-red-500 flex items-center justify-center shadow-lg shadow-red-500/30 mb-4">
                <span class="material-symbols-outlined text-4xl text-white">block</span>
            </div>
            
            <h2 class="text-2xl font-black text-slate-800">Konfirmasi Reject</h2>
            <p class="text-slate-500 text-sm mt-2">
                Apakah Anda yakin ingin menolak request ini di level <strong class="text-slate-700">{{ ucfirst($currentLevel) }}</strong>?
            </p>
            
            <div class="mt-4 p-3 bg-slate-50 rounded-xl text-left text-sm">
                <div class="flex justify-between py-1 border-b border-slate-100">
                    <span class="text-slate-500">Pemohon</span>
                    <span class="font-medium text-slate-700">{{ $request->employes->user->name ?? '-' }}</span>
                </div>
                <div class="flex justify-between py-1 border-b border-slate-100">
                    <span class="text-slate-500">Divisi</span>
                    <span class="font-medium text-slate-700">{{ $request->employes->division->name ?? '-' }}</span>
                </div>
                <div class="flex justify-between py-1">
                    <span class="text-slate-500">Tipe</span>
                    <span class="font-medium text-slate-700">{{ ucfirst($request->type) }}</span>
                </div>
            </div>

            <div class="mt-4 text-left">
                <label class="block text-sm font-bold text-slate-700 mb-2">Alasan Penolakan</label>
                <textarea name="reason" rows="3" placeholder="Masukkan alasan penolakan..." class="w-full border rounded-xl px-4 py-3 focus:border-red-500 focus:ring-red-500 text-sm" required></textarea>
            </div>
        </div>

        <div class="flex gap-3 mt-6">
            <button onclick="closeRejectModal()" class="flex-1 px-6 py-3 bg-slate-100 text-slate-600 font-bold rounded-xl hover:bg-slate-200 transition-all duration-300">
                Batal
            </button>
            <form action="{{ route('admin.approvals.reject', $request->id) }}" method="POST" class="flex-1">
                @csrf
                @method('PUT')
                <input type="hidden" name="level" value="{{ $currentLevel }}">
                <button type="submit" class="w-full px-6 py-3 bg-gradient-to-r from-red-500 to-red-600 hover:from-red-600 hover:to-red-700 text-white font-bold rounded-xl transition-all duration-300 hover:scale-105 shadow-lg shadow-red-500/25">
                    <span class="flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-base">block</span>
                        Ya, Tolak
                    </span>
                </button>
            </form>
        </div>
    </div>
</div>

{{-- ============================================ --}}
{{-- MODAL RESET --}}
{{-- ============================================ --}}
<div id="resetModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm hidden">
    <div class="bg-white rounded-3xl p-6 lg:p-8 max-w-md w-full mx-4 shadow-2xl transform transition-all duration-300 scale-95 opacity-0" id="resetModalContent">
        <div class="text-center">
            <div class="w-20 h-20 mx-auto rounded-full bg-gradient-to-br from-yellow-400 to-orange-500 flex items-center justify-center shadow-lg shadow-yellow-500/30 mb-4">
                <span class="material-symbols-outlined text-4xl text-white">refresh</span>
            </div>
            
            <h2 class="text-2xl font-black text-slate-800">Konfirmasi Reset</h2>
            <p class="text-slate-500 text-sm mt-2">
                Apakah Anda yakin ingin mereset approval di level <strong class="text-slate-700">{{ ucfirst($currentLevel) }}</strong>?
            </p>
            <p class="text-xs text-amber-600 mt-2 bg-amber-50 p-2 rounded-lg">
                ⚠️ Status akan kembali ke <strong>Pending</strong> dan perlu di-approve ulang.
            </p>
            
            <div class="mt-4 p-3 bg-slate-50 rounded-xl text-left text-sm">
                <div class="flex justify-between py-1 border-b border-slate-100">
                    <span class="text-slate-500">Pemohon</span>
                    <span class="font-medium text-slate-700">{{ $request->employes->user->name ?? '-' }}</span>
                </div>
                <div class="flex justify-between py-1 border-b border-slate-100">
                    <span class="text-slate-500">Status Saat Ini</span>
                    <span class="font-medium {{ $currentStatusValue == 'approved' ? 'text-green-600' : 'text-red-600' }}">
                        {{ $currentStatusValue == 'approved' ? '✅ Approved' : '❌ Rejected' }}
                    </span>
                </div>
                <div class="flex justify-between py-1">
                    <span class="text-slate-500">Level</span>
                    <span class="font-medium text-slate-700">{{ ucfirst($currentLevel) }}</span>
                </div>
            </div>
        </div>

        <div class="flex gap-3 mt-6">
            <button onclick="closeResetModal()" class="flex-1 px-6 py-3 bg-slate-100 text-slate-600 font-bold rounded-xl hover:bg-slate-200 transition-all duration-300">
                Batal
            </button>
            <form action="{{ route('admin.approvals.reset', $request->id) }}" method="POST" class="flex-1">
                @csrf
                @method('PUT')
                <input type="hidden" name="level" value="{{ $currentLevel }}">
                <input type="hidden" name="tab" value="{{ request('tab', 'manager') }}">
                <button type="submit" class="w-full px-6 py-3 bg-gradient-to-r from-yellow-500 to-orange-500 hover:from-yellow-600 hover:to-orange-600 text-white font-bold rounded-xl transition-all duration-300 hover:scale-105 shadow-lg shadow-yellow-500/25">
                    <span class="flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-base">refresh</span>
                        Ya, Reset
                    </span>
                </button>
            </form>
        </div>
    </div>
</div>

{{-- ============================================ --}}
{{-- SCRIPTS --}}
{{-- ============================================ --}}
@push('scripts')
<script>
    // ========== APPROVE MODAL ==========
    function openApproveModal() {
        const modal = document.getElementById('approveModal');
        const content = document.getElementById('approveModalContent');
        if (!modal) return;
        modal.classList.remove('hidden');
        setTimeout(() => {
            content.classList.remove('scale-95', 'opacity-0');
            content.classList.add('scale-100', 'opacity-100');
        }, 50);
    }

    function closeApproveModal() {
        const modal = document.getElementById('approveModal');
        const content = document.getElementById('approveModalContent');
        if (!modal) return;
        content.classList.remove('scale-100', 'opacity-100');
        content.classList.add('scale-95', 'opacity-0');
        setTimeout(() => {
            modal.classList.add('hidden');
        }, 300);
    }

    // ========== REJECT MODAL ==========
    function openRejectModal() {
        const modal = document.getElementById('rejectModal');
        const content = document.getElementById('rejectModalContent');
        if (!modal) return;
        modal.classList.remove('hidden');
        setTimeout(() => {
            content.classList.remove('scale-95', 'opacity-0');
            content.classList.add('scale-100', 'opacity-100');
        }, 50);
    }

    function closeRejectModal() {
        const modal = document.getElementById('rejectModal');
        const content = document.getElementById('rejectModalContent');
        if (!modal) return;
        content.classList.remove('scale-100', 'opacity-100');
        content.classList.add('scale-95', 'opacity-0');
        setTimeout(() => {
            modal.classList.add('hidden');
        }, 300);
    }

    // ========== RESET MODAL ==========
    function openResetModal() {
        const modal = document.getElementById('resetModal');
        const content = document.getElementById('resetModalContent');
        if (!modal) return;
        modal.classList.remove('hidden');
        setTimeout(() => {
            content.classList.remove('scale-95', 'opacity-0');
            content.classList.add('scale-100', 'opacity-100');
        }, 50);
    }

    function closeResetModal() {
        const modal = document.getElementById('resetModal');
        const content = document.getElementById('resetModalContent');
        if (!modal) return;
        content.classList.remove('scale-100', 'opacity-100');
        content.classList.add('scale-95', 'opacity-0');
        setTimeout(() => {
            modal.classList.add('hidden');
        }, 300);
    }

    // Close modal jika klik di luar
    document.addEventListener('click', function(e) {
        const approveModal = document.getElementById('approveModal');
        const rejectModal = document.getElementById('rejectModal');
        const resetModal = document.getElementById('resetModal');
        
        if (approveModal && e.target === approveModal) closeApproveModal();
        if (rejectModal && e.target === rejectModal) closeRejectModal();
        if (resetModal && e.target === resetModal) closeResetModal();
    });

    // Enter key untuk submit di reject modal
    document.getElementById('rejectModal')?.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            const form = this.querySelector('form');
            if (form) form.submit();
        }
    });
</script>
@endpush