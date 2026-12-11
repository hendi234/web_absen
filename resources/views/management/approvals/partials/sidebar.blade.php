<div class="animate-item transform -translate-x-8 opacity-0 transition-all duration-500 ease-out lg:col-span-1" style="transition-delay: 0.1s">
    <div class="bg-white rounded-2xl lg:rounded-3xl p-5 lg:p-6 shadow-sm hover:shadow-xl transition-all duration-300 hover:-translate-y-2">
        <div class="text-center">
            <div class="w-24 h-24 mx-auto rounded-full bg-gradient-to-br from-blue-500 to-cyan-400 flex items-center justify-center shadow-lg">
                <span class="text-white text-3xl font-black">{{ strtoupper(substr($request->employes->user->name ?? '', 0, 1)) }}</span>
            </div>
            <h2 class="text-xl font-bold text-slate-800 mt-4">{{ $request->employes->user->name ?? '-' }}</h2>
            <p class="text-sm text-slate-500">{{ $request->employes->position ?? '-' }}</p>
            <p class="text-xs text-slate-400 mt-1">NIP: {{ $request->employes->user->nip ?? '-' }}</p>
            
            @php
                $pemohonRole = $request->employes->user->id_roles ?? 0;
                $pemohonDivision = $request->employes->division->name ?? '';
                $isOperational = strtoupper($pemohonDivision) === 'OPERATIONAL';
                $roleLabel = $pemohonRole == 2 ? 'Karyawan' : ($pemohonRole == 3 ? 'Manager' : '-');
                $roleColor = $pemohonRole == 2 ? 'bg-blue-100 text-blue-700' : 'bg-purple-100 text-purple-700';
                
                if ($pemohonRole == 2 && $isOperational) {
                    $divisionBadge = 'bg-blue-100 text-blue-700';
                    $divisionLabel = 'Divisi OPERATIONAL';
                } elseif ($pemohonRole == 2 && !$isOperational) {
                    $divisionBadge = 'bg-green-100 text-green-700';
                    $divisionLabel = 'Divisi ' . $pemohonDivision;
                } else {
                    $divisionBadge = 'bg-purple-100 text-purple-700';
                    $divisionLabel = 'Divisi ' . $pemohonDivision;
                }
            @endphp
            <div class="mt-2 flex flex-wrap justify-center gap-1">
                <span class="text-xs px-3 py-1 rounded-full {{ $roleColor }}">
                    {{ $roleLabel }}
                </span>
                <span class="text-xs px-3 py-1 rounded-full {{ $divisionBadge }}">
                    {{ $divisionLabel }}
                </span>
            </div>

            {{-- Info Alur Approval --}}
            @if($pemohonRole == 2)
                <div class="mt-2 text-xs px-3 py-1 rounded-full 
                    {{ $isOperational ? 'bg-blue-50 text-blue-600 border border-blue-200' : 'bg-green-50 text-green-600 border border-green-200' }}">
                    @if($isOperational)
                        🔄 Alur: Manager OPERATIONAL → Admin
                    @else
                        🔄 Alur: Admin (Langsung)
                    @endif
                </div>
            @endif
        </div>

        <div class="mt-5 space-y-2 text-sm">
            <div class="flex justify-between py-2 border-b border-slate-100">
                <span class="text-slate-500">Divisi</span>
                <span class="font-medium text-slate-700">{{ $request->employes->division->name ?? '-' }}</span>
            </div>
            <div class="flex justify-between py-2 border-b border-slate-100">
                <span class="text-slate-500">Cabang</span>
                <span class="font-medium text-slate-700">{{ $request->employes->cabang->name ?? '-' }}</span>
            </div>
            <div class="flex justify-between py-2 border-b border-slate-100">
                <span class="text-slate-500">Tipe</span>
                <span class="font-medium text-slate-700">{{ ucfirst($request->type) }}</span>
            </div>
            <div class="flex justify-between py-2 border-b border-slate-100">
                <span class="text-slate-500">Tanggal Request</span>
                <span class="font-medium text-slate-700">{{ $request->created_at ? $request->created_at->translatedFormat('d M Y H:i') : '-' }}</span>
            </div>
            
            {{-- Status Final --}}
            <div class="flex justify-between py-2 border-b border-slate-100">
                <span class="text-slate-500">Status Final</span>
                <span class="font-medium text-slate-700">
                    @if($request->status == 'approved')
                        <span class="text-emerald-600">✅ Disetujui</span>
                    @elseif($request->status == 'rejected')
                        <span class="text-red-600">❌ Ditolak</span>
                    @else
                        <span class="text-yellow-600">⏳ Menunggu</span>
                    @endif
                </span>
            </div>

            {{-- Progress Approval --}}
            <div class="py-2 border-b border-slate-100">
                <span class="text-slate-500 block mb-2">Progress Approval</span>
                <div class="space-y-1.5">
                    @php
                        $pemohonRole = $request->employes->user->id_roles ?? 0;
                        $pemohonDivision = $request->employes->division->name ?? '';
                        $isOperational = strtoupper($pemohonDivision) === 'OPERATIONAL';
                        $isPemohonStaff = $pemohonRole == 2;
                        $isPemohonManager = $pemohonRole == 3;
                        
                        // ⭐ TENTUKAN LEVEL BERDASARKAN DIVISI
                        if ($isPemohonStaff && $isOperational) {
                            // Staff OPERATIONAL → Manager + Admin
                            $levels = [
                                'manager' => ['label' => 'Manager OPERATIONAL', 'icon' => '👔'],
                                'admin' => ['label' => 'Admin', 'icon' => '👤'],
                            ];
                        } elseif ($isPemohonStaff && !$isOperational) {
                            // ⭐ Staff NON-OPERATIONAL → HANYA ADMIN (TANPA MANAGER)
                            $levels = [
                                'admin' => ['label' => 'Admin', 'icon' => '👤'],
                            ];
                        } elseif ($isPemohonManager) {
                            // Manager → Admin + Owner
                            $levels = [
                                'admin' => ['label' => 'Admin', 'icon' => '👤'],
                                'owner' => ['label' => 'Owner', 'icon' => '👑'],
                            ];
                        } else {
                            $levels = [
                                'manager' => ['label' => 'Manager', 'icon' => '👔'],
                                'admin' => ['label' => 'Admin', 'icon' => '👤'],
                            ];
                        }
                    @endphp
                    
                    @foreach($levels as $key => $level)
                        @php
                            if ($key === 'admin') {
                                $status = $request->hrd_status ?? 'pending';
                            } else {
                                $status = $request->{$key . '_status'} ?? 'pending';
                            }
                            $isApproved = $status == 'approved';
                            $isRejected = $status == 'rejected';
                        @endphp
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-slate-500">{{ $level['icon'] }} {{ $level['label'] }}</span>
                            <span class="font-medium {{ $isApproved ? 'text-emerald-600' : ($isRejected ? 'text-red-600' : 'text-yellow-600') }}">
                                @if($isApproved) ✅ Approved
                                @elseif($isRejected) ❌ Rejected
                                @else ⏳ Pending @endif
                            </span>
                        </div>
                    @endforeach
                </div>
                
                @if($request->status == 'pending')
                    <p class="text-xs text-slate-400 mt-2">
                        ⏳ Menunggu 
                        @if($isPemohonStaff && $isOperational)
                            Manager OPERATIONAL dan Admin
                        @elseif($isPemohonStaff && !$isOperational)
                            Admin
                        @else
                            Admin dan Owner
                        @endif
                        menyetujui
                    </p>
                @endif
            </div>
        </div>

        <div class="mt-5">
            <a href="{{ route('admin.approvals.index', ['level' => request('level', 'manager'), 'tab' => request('tab', 'manager')]) }}" 
               class="w-full block text-center px-4 py-2.5 bg-slate-100 text-slate-600 font-bold rounded-xl hover:bg-slate-200 transition-all duration-300 text-sm">
                <span class="material-symbols-outlined text-sm align-middle mr-1">arrow_back</span>
                Kembali
            </a>
        </div>
    </div>
</div>