

<?php $__env->startSection('content'); ?>

<?php
$isLapangan = $isLapangan ?? (bool) (Auth::user()->employe?->division?->is_lapangan ?? false);
$timezone = Auth::user()->employe?->cabang?->timezone ?? config('app.timezone');
$serverTimeIso = \Carbon\Carbon::now($timezone)->toIso8601String();
$isSedangBekerja = $isSedangBekerja ?? false;
$adaAbsenHariIni = isset($absenMasukToday) && $absenMasukToday;
$shift = Auth::user()->employe?->shift;
$hasFace = !empty(Auth::user()->employe?->face_descriptor);

$isBlockedByTimeOffHariIni = $isBlockedByTimeOffHariIni ?? false;
$approvedLeaveHariIni = $approvedLeaveHariIni ?? null;
$timeOffLabelHariIni = $approvedLeaveHariIni
? ($approvedLeaveHariIni->leaveType?->name
?? ($approvedLeaveHariIni->leave_type ? strtoupper((string) $approvedLeaveHariIni->leave_type) : 'Cuti / Izin'))
: 'Cuti / Izin';

$timeOffPeriodeHariIni = null;
if ($approvedLeaveHariIni && $approvedLeaveHariIni->start_date) {
$startTgl = \Carbon\Carbon::parse($approvedLeaveHariIni->start_date, $timezone)->translatedFormat('d M Y');
$endRaw = $approvedLeaveHariIni->end_date ?: $approvedLeaveHariIni->start_date;
$endTgl = \Carbon\Carbon::parse($endRaw, $timezone)->translatedFormat('d M Y');
$timeOffPeriodeHariIni = $startTgl === $endTgl ? $startTgl : "{$startTgl} s.d. {$endTgl}";
}

$sessionError = session('error');
$isDuplicateTimeOffError = $sessionError && $isBlockedByTimeOffHariIni
&& (str_contains(strtolower($sessionError), strtolower($timeOffLabelHariIni))
|| str_contains(strtolower($sessionError), 'cuti')
|| str_contains(strtolower($sessionError), 'izin'));

$isSesiBaruHariIni = $isLapangan && $adaAbsenHariIni &&
\Carbon\Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->isToday();
$sudahSelesai = !$isLapangan && $adaAbsenHariIni && !$isSedangBekerja;

$hour = now($timezone)->format('H');
if ($hour < 12) { $greeting='Selamat Pagi' ; } elseif ($hour < 18) { $greeting='Selamat Siang' ; } else {
    $greeting='Selamat Malam' ; } ?>  <div
    class="block md:hidden -mx-4 -mt-4 bg-slate-50 min-h-screen pb-6 relative">
    
    <div
        class="bg-gradient-to-br from-[#0F6A3A] via-emerald-700 to-teal-700 rounded-b-[2rem] <?php echo e($shift ? 'pt-6 pb-20' : 'pt-6 pb-8'); ?> px-5 shadow-lg relative">
        <div class="flex justify-center items-center mb-4 relative">
            <div
                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white/15 backdrop-blur-sm border border-white/20 rounded-full whitespace-nowrap">
                <span class="material-symbols-outlined text-yellow-300 text-sm">wb_sunny</span>
                <span class="text-[10px] text-white uppercase tracking-widest font-semibold"><?php echo e($greeting); ?>, <?php echo e(Auth::user()->name); ?></span>
            </div>
        </div>
        <h1 class="text-center text-5xl font-black text-white tracking-tight" id="clock-mobile"><?php echo e(now($timezone)->format('H:i')); ?></h1>
        <p class="text-center text-[11px] text-white/75 uppercase tracking-widest font-medium mt-2"><?php echo e(now($timezone)->translatedFormat('l, d F Y')); ?></p>
        <div class="flex justify-center mt-3">
            <span class="text-[10px] text-white/70 flex items-center gap-1">
                <span class="material-symbols-outlined text-xs animate-bounce">rocket_launch</span>
                <?php echo e($isLapangan ? 'Divisi Lapangan 🛠️' : 'Semangat Kerja 🚀'); ?>

            </span>
        </div>
        <?php if($shift): ?>
        <div class="flex justify-center mt-2">
            <span
                class="px-3 py-1 bg-white/15 border border-white/25 rounded-lg text-[10px] text-white flex items-center gap-1 shadow-sm">
                <span class="material-symbols-outlined text-xs">schedule</span>
                Shift: <strong><?php echo e($shift->nama_shift); ?></strong> (<?php echo e(\Carbon\Carbon::parse($shift->jam_masuk)->format('H:i')); ?> - <?php echo e(\Carbon\Carbon::parse($shift->jam_pulang)->format('H:i')); ?>)
            </span>
        </div>
        <?php endif; ?>

        <?php if($shift): ?>
        <div class="flex items-center justify-center mt-6 px-2">
            <div class="flex flex-col items-center">
                <div
                    class="w-7 h-7 rounded-full flex items-center justify-center border-2 <?php echo e(($isLapangan ? !$isSedangBekerja : ($adaAbsenHariIni || $isSedangBekerja)) ? 'bg-white border-white' : 'bg-white/20 border-white/40'); ?>">
                    <?php if($isLapangan): ?>
                    <?php if(!$isSedangBekerja): ?>
                    <span class="w-2 h-2 rounded-full bg-[#0F6A3A]"></span>
                    <?php else: ?>
                    <span class="material-symbols-outlined text-[#0F6A3A] text-sm font-bold">check</span>
                    <?php endif; ?>
                    <?php else: ?>
                    <?php if($adaAbsenHariIni || $isSedangBekerja): ?>
                    <span class="material-symbols-outlined text-[#0F6A3A] text-sm font-bold">check</span>
                    <?php else: ?>
                    <span class="w-2 h-2 rounded-full bg-white"></span>
                    <?php endif; ?>
                    <?php endif; ?>
                </div>
                <span class="text-[9px] text-white/85 mt-1.5 font-medium"><?php echo e($isLapangan ? 'Standby' : 'Belum'); ?></span>
            </div>
            <div
                class="flex-1 h-[2px] mx-3 mb-5 <?php echo e(($isLapangan ? $isSedangBekerja : ($adaAbsenHariIni || $isSedangBekerja)) ? 'bg-white' : 'bg-white/25'); ?>">
            </div>
            <div class="flex flex-col items-center">
                <div
                    class="w-7 h-7 rounded-full flex items-center justify-center border-2 <?php echo e($isSedangBekerja ? 'bg-white border-white animate-pulse' : ($isLapangan ? 'bg-white/20 border-white/40' : ($adaAbsenHariIni ? 'bg-white border-white' : 'bg-white/20 border-white/40'))); ?>">
                    <?php if($isSedangBekerja): ?>
                    <span class="w-2 h-2 rounded-full bg-[#0F6A3A] animate-ping"></span>
                    <?php elseif(!$isLapangan && $adaAbsenHariIni): ?>
                    <span class="material-symbols-outlined text-[#0F6A3A] text-sm font-bold">check</span>
                    <?php else: ?>
                    <span class="w-2 h-2 rounded-full bg-white/70"></span>
                    <?php endif; ?>
                </div>
                <span class="text-[9px] text-white/85 mt-1.5 font-medium">Masuk</span>
            </div>
            <div class="flex-1 h-[2px] mx-3 mb-5 <?php echo e($sudahSelesai ? 'bg-white' : 'bg-white/25'); ?>"></div>
            <div class="flex flex-col items-center">
                <div
                    class="w-7 h-7 rounded-full flex items-center justify-center border-2 <?php echo e($sudahSelesai ? 'bg-white border-white' : 'bg-white/20 border-white/40'); ?>">
                    <?php if($sudahSelesai): ?>
                    <span class="material-symbols-outlined text-[#0F6A3A] text-sm font-bold">check</span>
                    <?php else: ?>
                    <span class="w-2 h-2 rounded-full bg-white/70"></span>
                    <?php endif; ?>
                </div>
                <span class="text-[9px] text-white/85 mt-1.5 font-medium">Pulang</span>
            </div>
        </div>
        <?php else: ?>
        <div class="mt-8 bg-white rounded-2xl p-2 shadow-lg flex gap-2">
            <?php if(!$hasFace): ?>
            <div
                class="flex-1 bg-slate-100 text-slate-400 rounded-xl py-3 flex items-center justify-center gap-1.5 font-bold text-[11px] cursor-not-allowed">
                <span class="material-symbols-outlined text-base">no_photography</span> Wajah Belum Terdaftar
            </div>
            <div
                class="flex-1 bg-slate-100 text-slate-400 rounded-xl py-3 flex items-center justify-center gap-1.5 font-bold text-[11px] cursor-not-allowed">
                <span class="material-symbols-outlined text-base">no_photography</span> Wajah Belum Terdaftar
            </div>
            <?php elseif($isBlockedByTimeOffHariIni): ?>
            <div
                class="flex-1 bg-gradient-to-r from-indigo-600 to-violet-600 text-white rounded-xl py-3 px-2 flex items-center justify-center gap-1.5 font-bold text-[11px] cursor-not-allowed shadow-sm">
                <span class="material-symbols-outlined text-base">event_available</span> <?php echo e($timeOffLabelHariIni); ?>

            </div>
            <div
                class="flex-1 bg-slate-100 text-slate-500 rounded-xl py-3 px-2 flex items-center justify-center gap-1.5 font-bold text-[11px] cursor-not-allowed">
                <span class="material-symbols-outlined text-base">block</span> Absen Dinonaktifkan
            </div>
            <?php else: ?>
            <?php if($adaAbsenHariIni && !$isLapangan): ?>
            <div
                class="flex-1 bg-slate-100 text-slate-400 rounded-xl py-3 flex items-center justify-center gap-1.5 font-bold text-[11px]">
                <span class="material-symbols-outlined text-base"><?php echo e($sudahSelesai ? 'check_circle' : 'login'); ?></span>
                <?php echo e($sudahSelesai ? 'Selesai' : 'Sudah Masuk'); ?>

            </div>
            <?php else: ?>
            <a href="<?php echo e(route('shared.absensi.form-masuk')); ?>"
                class="flex-1 bg-gradient-to-r from-[#0F6A3A] to-emerald-600 text-white rounded-xl py-3 flex items-center justify-center gap-1.5 font-bold text-[11px] hover:opacity-95 active:scale-95 transition-all">
                <span class="material-symbols-outlined text-base">login</span> Absen Masuk
            </a>
            <?php endif; ?>

            <?php if($isSedangBekerja): ?>
            <a href="<?php echo e(route('shared.absensi.form-keluar')); ?>"
                class="flex-1 bg-gradient-to-r from-orange-500 to-red-500 text-white rounded-xl py-3 flex items-center justify-center gap-1.5 font-bold text-[11px] hover:opacity-95 active:scale-95 transition-all">
                <span class="material-symbols-outlined text-base">logout</span> Absen Pulang
            </a>
            <?php else: ?>
            <div
                class="flex-1 bg-slate-100 text-slate-400 rounded-xl py-3 flex items-center justify-center gap-1.5 font-bold text-[11px]">
                <span class="material-symbols-outlined text-base">logout</span> Absen Pulang
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <?php if($shift): ?>
    <div class="flex flex-col items-center justify-center -mt-14 relative z-10">
        <?php if(!$hasFace): ?>
        <div
            class="w-28 h-28 rounded-full bg-slate-300 shadow-xl border-4 border-white flex flex-col items-center justify-center text-center cursor-not-allowed relative">
            <span class="material-symbols-outlined text-slate-500 text-4xl">no_photography</span>
            <div class="font-black text-slate-600 text-[10px] mt-1 px-2 leading-tight">Wajah Belum<br>Terdaftar</div>
        </div>
        <?php elseif($isBlockedByTimeOffHariIni): ?>
        <div
            class="w-28 h-28 rounded-full bg-gradient-to-br from-indigo-600 via-indigo-700 to-violet-700 text-white shadow-xl border-4 border-white flex flex-col items-center justify-center text-center cursor-not-allowed relative px-2">
            <span class="material-symbols-outlined text-indigo-100 text-3xl">event_available</span>
            <div class="font-black text-white text-[10px] mt-1 leading-tight line-clamp-2"><?php echo e($timeOffLabelHariIni); ?>

            </div>
            <div class="text-[8px] text-indigo-100/90 mt-0.5 font-medium">Disetujui</div>
        </div>
        <?php elseif($sudahSelesai): ?>
        <div
            class="w-28 h-28 rounded-full bg-white shadow-xl border-4 border-white flex flex-col items-center justify-center text-center animate-pulse-slow relative">
            <div class="absolute inset-0 rounded-full border-4 border-[#0F6A3A]/30 animate-ping-slow"></div>
            <span class="material-symbols-outlined text-[#0F6A3A] text-4xl animate-bounce-slow">task_alt</span>
            <div class="font-black text-[#0F6A3A] text-xs mt-1 tracking-wide">SELESAI</div>
            <div class="text-[8px] text-slate-400 mt-0.5">Absen hari ini selesai</div>
        </div>
        <?php elseif(!$isSedangBekerja): ?>
        <a href="<?php echo e(route('shared.absensi.form-masuk')); ?>"
            class="group w-28 h-28 rounded-full bg-white shadow-xl border-4 border-white flex flex-col items-center justify-center text-center hover:scale-105 active:scale-95 transition-all duration-300 relative overflow-hidden">
            <div
                class="absolute inset-0 bg-gradient-to-br from-[#0F6A3A]/0 to-[#0F6A3A]/5 group-hover:to-[#0F6A3A]/15 transition-all">
            </div>
            <span class="material-symbols-outlined text-[#0F6A3A] text-4xl relative z-10">login</span>
            <div class="font-black text-[#0F6A3A] text-xs mt-1 relative z-10"><?php echo e($isSesiBaruHariIni ? 'SESI BARU' :
                'ABSEN MASUK'); ?></div>
            <div class="text-[8px] text-slate-400 mt-0.5 relative z-10">Klik untuk mulai</div>
        </a>
        <?php else: ?>
        <a href="<?php echo e(route('shared.absensi.form-keluar')); ?>"
            class="group w-28 h-28 rounded-full bg-white shadow-xl border-4 border-white flex flex-col items-center justify-center text-center hover:scale-105 active:scale-95 transition-all duration-300 relative overflow-hidden">
            <div
                class="absolute inset-0 bg-gradient-to-br from-orange-500/0 to-orange-500/10 group-hover:to-orange-500/20 transition-all">
            </div>
            <span class="material-symbols-outlined text-orange-500 text-4xl relative z-10">logout</span>
            <div class="font-black text-orange-500 text-xs mt-1 relative z-10">ABSEN PULANG</div>
            <div class="text-[8px] text-slate-400 mt-0.5 relative z-10">Klik untuk selesai</div>
        </a>
        <?php endif; ?>

        <?php if($isLapangan && $isSedangBekerja && !$isBlockedByTimeOffHariIni): ?>
        <a href="<?php echo e(route('shared.absensi.form-masuk')); ?>"
            class="mt-4 px-5 py-2.5 bg-emerald-100 text-emerald-800 rounded-full font-bold text-xs shadow-md hover:bg-emerald-200 transition-all active:scale-95 flex items-center gap-1.5">
            <span class="material-symbols-outlined text-sm">add_circle</span> Absen Masuk
        </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="px-4 <?php echo e($shift ? 'mt-5' : 'mt-6'); ?> space-y-4">
        <?php if(!$hasFace): ?>
        <div class="bg-red-50 border-l-4 border-red-500 p-3 rounded-r-xl shadow-sm">
            <div class="flex items-start gap-2">
                <span class="material-symbols-outlined text-red-500 text-lg mt-0.5">face_retouching_off</span>
                <div>
                    <p class="font-bold text-red-800 text-xs">Absensi Diblokir!</p>
                    <p class="text-[10px] text-red-700 mt-1 leading-relaxed">Wajah Anda belum terdaftar di sistem. Anda
                        tidak dapat melakukan absensi. Silakan hubungi <b>HRD</b> untuk melakukan pendaftaran wajah.</p>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if($isBlockedByTimeOffHariIni): ?>
        <div
            class="bg-gradient-to-r from-indigo-600 via-indigo-700 to-violet-700 text-white p-3.5 rounded-2xl shadow-md">
            <div class="flex items-start gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-white/15 flex items-center justify-center shrink-0 mt-0.5">
                    <span class="material-symbols-outlined text-white text-base">event_available</span>
                </div>
                <div>
                    <p class="font-bold text-white text-xs">Tercatat <?php echo e($timeOffLabelHariIni); ?> Disetujui</p>
                    <p class="text-[10px] text-indigo-100 mt-1 leading-relaxed">
                        Anda sedang dalam masa <b class="text-white"><?php echo e($timeOffLabelHariIni); ?></b> periode
                        <b class="text-white"><?php echo e($timeOffPeriodeHariIni); ?></b>, sehingga tidak perlu melakukan absensi.
                    </p>
                </div>
            </div>
        </div>
        <?php elseif($sessionError && !str_contains(strtolower($sessionError), 'wajah')): ?>
        <div
            class="bg-red-50 border border-red-200 text-red-800 rounded-xl p-3 flex items-start gap-2 text-xs shadow-sm">
            <span class="material-symbols-outlined text-red-500 text-base shrink-0 mt-0.5">error</span>
            <div>
                <p class="font-bold">Perhatian</p>
                <p class="text-red-700 mt-0.5"><?php echo e($sessionError); ?></p>
            </div>
        </div>
        <?php endif; ?>

        <?php if(session('warning')): ?>
        <div
            class="bg-amber-50 border border-amber-200 text-amber-800 rounded-xl p-3 flex items-start gap-2 text-xs shadow-sm">
            <span class="material-symbols-outlined text-amber-500 text-base shrink-0 mt-0.5">warning</span>
            <div>
                <p class="font-bold">Pemberitahuan</p>
                <p class="text-amber-700 mt-0.5"><?php echo e(session('warning')); ?></p>
            </div>
        </div>
        <?php endif; ?>

        <?php if(session('success')): ?>
        <div
            class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-3 flex items-start gap-2 text-xs shadow-sm">
            <span class="material-symbols-outlined text-emerald-600 text-base shrink-0 mt-0.5">check_circle</span>
            <p class="font-medium mt-0.5"><?php echo e(session('success')); ?></p>
        </div>
        <?php endif; ?>

        <?php if(session('info')): ?>
        <div
            class="bg-blue-50 border border-blue-200 text-blue-800 rounded-xl p-3 flex items-start gap-2 text-xs shadow-sm">
            <span class="material-symbols-outlined text-blue-500 text-base shrink-0 mt-0.5">info</span>
            <p class="font-medium mt-0.5"><?php echo e(session('info')); ?></p>
        </div>
        <?php endif; ?>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex justify-between items-center">
                <div>
                    <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                        <span class="material-symbols-outlined text-[#0F6A3A] text-base">history</span> Riwayat Absensi
                    </h3>
                    <p class="text-[10px] text-slate-400 mt-0.5">7 hari terakhir</p>
                </div>
                <?php if(isset($historyAbsensi) && $historyAbsensi->count() > 0): ?>
                <a href="<?php echo e(route('shared.absensi.history')); ?>"
                    class="text-[10px] text-[#0F6A3A] font-semibold hover:underline flex items-center gap-0.5">
                    Lihat semua <span class="material-symbols-outlined text-xs">arrow_forward</span>
                </a>
                <?php endif; ?>
            </div>
            <div class="p-3 space-y-3 max-h-96 overflow-y-auto">
                <?php $__empty_1 = true; $__currentLoopData = $historyAbsensi ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php
                $descStr = (string) ($row->desc ?? '');
                $isTimeOffRow = preg_match('/^\[Time Off:\s*([^\]]+)\](.*)$/i', $descStr, $timeOffMatch);
                $timeOffBadgeText = $isTimeOffRow ? trim($timeOffMatch[1]) : null;
                $timeOffReasonText = $isTimeOffRow ? trim(ltrim((string) ($timeOffMatch[2] ?? ''), " \t\n\r\0\x0B-–—"))
                : null;
                $keteranganTampil = $isTimeOffRow
                ? ($timeOffReasonText !== '' ? "{$timeOffBadgeText} - {$timeOffReasonText}" : $timeOffBadgeText)
                : ($descStr !== '' ? $descStr : 'Tidak ada keterangan');

                $hasAbsenMasukFisik = $row->absenMasuk && $row->absenMasuk->time_attendance;

                $isAutoClosed = false;
                if ($row->absenKeluar) {
                $foto = $row->absenKeluar->foto ?? '';
                $descKeluar = $row->absenKeluar->desc ?? '';
                if ($foto === 'auto_closed_atasan.jpg' || str_contains($descKeluar, 'Belum absen pulang')) {
                $isAutoClosed = true;
                }
                }

                $jamMasukText = $hasAbsenMasukFisik
                ? \Carbon\Carbon::parse($row->absenMasuk->time_attendance)->timezone($timezone)->format('H:i')
                : ($isTimeOffRow ? '--:--' : '-');

                $jamPulangText = ($isTimeOffRow && !$row->absenKeluar?->time_attendance) ? '--:--' : 'Belum absen';
                $jamPulangColor = 'text-slate-400';
                if ($row->absenKeluar && $row->absenKeluar->time_attendance && !$isAutoClosed) {
                $jamPulangText =
                \Carbon\Carbon::parse($row->absenKeluar->time_attendance)->timezone($timezone)->format('H:i');
                $jamPulangColor = 'text-orange-600';
                }

                $durasiText = ($isTimeOffRow && !$row->work_time) ? '-' : '-';
                if ($row->work_time && !$isAutoClosed) {
                $durasiText = $row->work_time;
                }

                $todayStr = \Carbon\Carbon::now($timezone)->format('Y-m-d');
                $rowDateStr = \Carbon\Carbon::parse($row->tanggal)->format('Y-m-d');
                $isToday = ($rowDateStr === $todayStr);
                $hasManualKeluar = $row->absenKeluar && !$isAutoClosed;
                if ($hasManualKeluar) {
                $statusText = 'Selesai';
                $statusBadge = 'bg-green-100 text-green-700';
                } else {
                if ($isToday && $isSedangBekerja) {
                $statusText = 'Sedang Bekerja';
                $statusBadge = 'bg-yellow-100 text-yellow-700';
                } else {
                $statusText = 'Selesai';
                $statusBadge = 'bg-green-100 text-green-700';
                }
                }
                ?>
                <div
                    class="<?php echo e($isTimeOffRow ? 'bg-gradient-to-r from-indigo-50/90 via-sky-50/70 to-teal-50/60 border-indigo-200/90' : 'bg-slate-50 border-slate-100'); ?> rounded-xl p-3 border shadow-xs">
                    <div class="flex justify-between items-center mb-2 gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <div
                                class="w-8 h-8 rounded-full <?php echo e($isTimeOffRow ? 'bg-gradient-to-br from-indigo-600 to-violet-600 text-white shadow-xs' : 'bg-[#0F6A3A]/10 text-[#0F6A3A]'); ?> flex items-center justify-center overflow-hidden shrink-0">
                                <?php if($isTimeOffRow): ?>
                                <span class="material-symbols-outlined text-sm">event_available</span>
                                <?php elseif($row->user && $row->user->avatar_url): ?>
                                <img src="<?php echo e(asset('storage/karyawan/' . $row->user->avatar_url)); ?>"
                                    class="w-full h-full object-cover"
                                    onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <span class="material-symbols-outlined text-sm" style="display: none;">person</span>
                                <?php else: ?>
                                <span class="material-symbols-outlined text-sm">person</span>
                                <?php endif; ?>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-800 truncate"><?php echo e($row->user->name ??
                                    Auth::user()->name); ?></p>
                                <p class="text-[9px] text-slate-500"><?php echo e(\Carbon\Carbon::parse($row->tanggal)->translatedFormat('l, d F Y')); ?></p>
                            </div>
                        </div>
                        <?php if($isTimeOffRow): ?>
                        <span
                            class="text-[9px] px-2.5 py-0.5 rounded-full font-bold bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-xs shrink-0"><?php echo e($timeOffBadgeText); ?></span>
                        <?php else: ?>
                        <span class="text-[9px] px-2 py-0.5 rounded-full font-bold shrink-0 <?php echo e($statusBadge); ?>"><?php echo e($statusText); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if($row->is_out_of_radius): ?>
                    <div class="mt-1">
                        <?php if($row->approval_status === 'pending'): ?>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[9px] font-bold">Menunggu ACC Luar Radius</span>
                        <?php elseif($row->approval_status === 'rejected'): ?>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[9px] font-bold">Luar Radius Ditolak<?php echo e($row->rejection_reason ? ': ' . $row->rejection_reason : ''); ?></span>
                        <?php else: ?>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-teal-100 text-teal-800 text-[9px] font-bold">Luar Radius Disetujui</span>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    <div class="grid grid-cols-3 gap-2 text-[10px] mt-2">
                        <div>
                            <p class="text-slate-400">Jam Masuk</p>
                            <p class="<?php echo e($hasAbsenMasukFisik ? 'text-green-700' : 'text-slate-500'); ?> font-bold"><?php echo e($jamMasukText); ?></p>
                            <?php if($row->status_terlambat_boolean && !$isAutoClosed): ?>
                            <span class="block text-[8px] text-red-600 font-bold leading-tight mt-0.5"><?php echo e($row->status_terlambat_teks); ?></span>
                            <?php endif; ?>
                        </div>
                        <div>
                            <p class="text-slate-400">Jam Pulang</p>
                            <p class="font-bold <?php echo e($jamPulangColor); ?>"><?php echo e($jamPulangText); ?></p>
                            <?php if($row->status_pulang_cepat_boolean && !$isAutoClosed): ?>
                            <span class="block text-[8px] text-yellow-600 font-bold leading-tight mt-0.5"><?php echo e($row->status_pulang_cepat_teks); ?></span>
                            <?php endif; ?>
                        </div>
                        <div>
                            <p class="text-slate-400">Durasi</p>
                            <p class="text-slate-700 font-bold"><?php echo e($durasiText); ?></p>
                        </div>
                    </div>
                    <?php if($isTimeOffRow): ?>
                    <p class="text-[10px] text-indigo-900 mt-2 pt-2 border-t border-indigo-200/60 truncate">
                        <span class="font-semibold text-indigo-700">Keterangan:</span> <?php echo e($keteranganTampil); ?>

                    </p>
                    <?php endif; ?>
                </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <div class="text-center py-10">
                    <span class="material-symbols-outlined text-4xl text-slate-300">event_busy</span>
                    <p class="text-xs text-slate-400 mt-2">Belum ada riwayat absensi</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    </div>

    
    <div class="hidden md:block">
        <div id="main-content" class="opacity-0">
            <section
                class="animate-item transform translate-y-8 opacity-0 transition-all duration-500 ease-out text-center space-y-2 py-6 px-3">
                <div
                    class="inline-flex items-center px-3.5 py-1 bg-gradient-to-r from-[#0F6A3A] via-emerald-600 to-teal-600 text-white rounded-full animate-pulse shadow-md">
                    <span class="material-symbols-outlined text-xs mr-1 animate-spin-slow">wb_sunny</span>
                    <span class="text-[10px] md:text-xs uppercase tracking-widest font-medium"><?php echo e($greeting); ?>, <?php echo e(Auth::user()->name); ?></span>
                </div>
                <h2 class="text-3xl md:text-6xl font-bold text-slate-800" id="clock"><?php echo e(now($timezone)->format('H:i')); ?>

                </h2>
                <p class="text-[11px] md:text-sm text-slate-500 font-medium"><?php echo e(strtoupper(now($timezone)->translatedFormat('l, d F Y'))); ?></p>
                <?php if($shift): ?>
                <div
                    class="mt-2 inline-flex items-center gap-2 px-4 py-1.5 bg-gradient-to-r from-emerald-50 to-teal-50 border border-emerald-200 text-emerald-800 rounded-full text-xs font-semibold shadow-2xs">
                    <span class="material-symbols-outlined text-sm text-emerald-700">schedule</span>
                    Shift: <?php echo e($shift->nama_shift); ?> (<?php echo e(\Carbon\Carbon::parse($shift->jam_masuk)->format('H:i')); ?> - <?php echo e(\Carbon\Carbon::parse($shift->jam_pulang)->format('H:i')); ?>)
                </div>
                <?php endif; ?>
            </section>

            <?php if($isBlockedByTimeOffHariIni): ?>
            <div
                class="max-w-2xl mx-auto mb-6 bg-gradient-to-r from-[#0F6A3A] via-emerald-700 to-teal-700 text-white p-5 rounded-2xl shadow-lg animate-item transform translate-y-8 opacity-0">
                <div class="flex items-start gap-3.5">
                    <div
                        class="w-11 h-11 rounded-xl bg-white/15 border border-white/25 flex items-center justify-center shrink-0 mt-0.5">
                        <span class="material-symbols-outlined text-white text-2xl">event_available</span>
                    </div>
                    <div>
                        <div
                            class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/15 text-[10px] font-semibold uppercase tracking-wider text-emerald-100 mb-1">
                            Status Cuti Aktif
                        </div>
                        <h3 class="text-base font-bold text-white">Tercatat <?php echo e($timeOffLabelHariIni); ?> Disetujui</h3>
                        <p class="text-sm text-emerald-50/95 mt-1 leading-relaxed">
                            Anda sedang dalam masa <b class="text-white"><?php echo e($timeOffLabelHariIni); ?></b> periode
                            <b class="text-white"><?php echo e($timeOffPeriodeHariIni); ?></b>, sehingga Anda tidak perlu melakukan
                            absensi.
                        </p>
                    </div>
                </div>
            </div>
            <?php elseif($sessionError && !str_contains(strtolower($sessionError), 'wajah') && !$isDuplicateTimeOffError): ?>
            <div
                class="max-w-2xl mx-auto mb-4 bg-red-50 border-l-4 border-red-500 p-4 rounded-r-xl shadow-sm animate-item transform translate-y-8 opacity-0">
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-red-500 mt-0.5 text-xl">error</span>
                    <div>
                        <h3 class="text-sm font-bold text-red-800">Perhatian</h3>
                        <p class="text-sm text-red-700 mt-0.5"><?php echo e($sessionError); ?></p>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if(session('warning')): ?>
            <div
                class="max-w-2xl mx-auto mb-4 bg-amber-50 border-l-4 border-amber-500 p-4 rounded-r-xl shadow-sm animate-item transform translate-y-8 opacity-0">
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-amber-500 mt-0.5 text-xl">warning</span>
                    <div>
                        <h3 class="text-sm font-bold text-amber-800">Pemberitahuan</h3>
                        <p class="text-sm text-amber-700 mt-0.5"><?php echo e(session('warning')); ?></p>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if(session('success')): ?>
            <div
                class="max-w-2xl mx-auto mb-4 bg-emerald-50 border-l-4 border-emerald-500 p-4 rounded-r-xl shadow-sm animate-item transform translate-y-8 opacity-0">
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-emerald-600 mt-0.5 text-xl">check_circle</span>
                    <p class="text-sm font-medium text-emerald-800 mt-0.5"><?php echo e(session('success')); ?></p>
                </div>
            </div>
            <?php endif; ?>

            <?php if(session('info')): ?>
            <div
                class="max-w-2xl mx-auto mb-4 bg-blue-50 border-l-4 border-blue-500 p-4 rounded-r-xl shadow-sm animate-item transform translate-y-8 opacity-0">
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-blue-500 mt-0.5 text-xl">info</span>
                    <p class="text-sm font-medium text-blue-800 mt-0.5"><?php echo e(session('info')); ?></p>
                </div>
            </div>
            <?php endif; ?>

            <?php if(!$hasFace): ?>
            <div
                class="max-w-2xl mx-auto mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded-r-xl shadow-sm animate-item transform translate-y-8 opacity-0">
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-red-500 mt-0.5 text-xl">face_retouching_off</span>
                    <div>
                        <h3 class="text-sm font-bold text-red-800">Absensi Diblokir!</h3>
                        <p class="text-sm text-red-700 mt-1 leading-relaxed">Wajah Anda belum terdaftar di sistem. Anda
                            tidak dapat melakukan absensi. Silakan hubungi <b>HRD</b> untuk melakukan pendaftaran wajah.
                        </p>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="animate-item transform translate-y-8 opacity-0 transition-all duration-500 ease-out"
                style="transition-delay: 0.1s">
                <div
                    class="bg-white/90 backdrop-blur-xl rounded-2xl md:rounded-3xl p-3 md:p-6 shadow-md border border-slate-100">
                    <div class="flex justify-between items-center relative max-w-md mx-auto">
                        <div class="absolute top-1/2 left-0 w-full h-[2px] bg-slate-200 -translate-y-1/2"></div>
                        <?php if($isLapangan): ?>
                        <?php
                        $stepStandby = !$isSedangBekerja;
                        $stepBekerja = $isSedangBekerja;
                        $steps = [
                        ['label' => 'Standby', 'active' => $stepStandby, 'completed' => true, 'icon' => 'home'],
                        ['label' => 'Bekerja', 'active' => $stepBekerja, 'completed' => $stepBekerja, 'icon' =>
                        'engineering'],
                        ['label' => 'Selesai Sesi', 'active' => false, 'completed' => $isSesiBaruHariIni &&
                        !$isSedangBekerja, 'icon' => 'check_circle'],
                        ];
                        ?>
                        <?php else: ?>
                        <?php
                        $stepBelum = !$adaAbsenHariIni && !$isSedangBekerja;
                        $stepMasuk = $isSedangBekerja;
                        $stepPulang = $sudahSelesai;
                        $steps = [
                        ['label' => 'Belum', 'active' => $stepBelum, 'completed' => $adaAbsenHariIni ||
                        $isSedangBekerja, 'icon' => ($adaAbsenHariIni || $isSedangBekerja) ? 'check_circle' :
                        'radio_button_checked'],
                        ['label' => 'Masuk', 'active' => $stepMasuk, 'completed' => $adaAbsenHariIni, 'icon' =>
                        $adaAbsenHariIni ? 'check_circle' : 'login'],
                        ['label' => 'Pulang', 'active' => $stepPulang, 'completed' => $sudahSelesai, 'icon' =>
                        $sudahSelesai ? 'check_circle' : 'logout'],
                        ];
                        ?>
                        <?php endif; ?>
                        <?php $__currentLoopData = $steps; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $step): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="flex flex-col items-center relative z-10 flex-1 group">
                            <div
                                class="flex items-center justify-center rounded-full transition-all duration-500 ease-out transform hover:scale-110 w-8 h-8 text-sm sm:w-10 sm:h-10 sm:text-base md:w-14 md:h-14 md:text-xl <?php echo e($step['completed'] ? 'bg-gradient-to-r from-[#0F6A3A] to-emerald-600 text-white shadow-lg ring-2 ring-emerald-300' : ($step['active'] ? 'bg-gradient-to-r from-[#0F6A3A] to-emerald-600 text-white animate-pulse shadow-lg ring-4 ring-emerald-200' : 'bg-slate-100 text-slate-400 border border-slate-200')); ?>">
                                <span class="material-symbols-outlined text-sm md:text-2xl"><?php echo e($step['icon']); ?></span>
                            </div>
                            <span
                                class="mt-2 text-[9px] sm:text-xs md:text-sm text-center font-medium <?php echo e($step['completed'] ? 'text-[#0F6A3A] font-bold' : ($step['active'] ? 'text-[#0F6A3A] font-bold animate-pulse' : 'text-slate-400')); ?>"><?php echo e($step['label']); ?></span>
                        </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
            </div>

            <div class="animate-item transform translate-y-8 opacity-0 transition-all duration-500 ease-out mt-6 md:mt-8 flex flex-col items-center"
                style="transition-delay: 0.2s">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 w-full max-w-2xl px-4 md:px-0">
                    <?php if(!$hasFace): ?>
                    <div
                        class="group relative rounded-3xl p-6 sm:p-8 flex flex-col items-center justify-center text-center transition-all duration-300 overflow-hidden shadow-lg bg-slate-200 text-slate-400 cursor-not-allowed opacity-80">
                        <div class="flex flex-col items-center justify-center relative z-10">
                            <div
                                class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-slate-300 flex items-center justify-center mb-4">
                                <span class="material-symbols-outlined text-4xl sm:text-5xl">no_photography</span>
                            </div>
                            <div class="font-black text-xl sm:text-2xl tracking-wide">ABSEN MASUK</div>
                            <div class="text-xs sm:text-sm opacity-90 mt-2 font-medium text-red-500">Wajah belum
                                terdaftar</div>
                        </div>
                    </div>
                    <?php elseif($isBlockedByTimeOffHariIni): ?>
                    <div
                        class="group relative rounded-3xl p-6 sm:p-8 flex flex-col items-center justify-center text-center transition-all duration-300 overflow-hidden shadow-lg bg-gradient-to-br from-indigo-600 via-indigo-700 to-violet-700 text-white cursor-not-allowed">
                        <div class="flex flex-col items-center justify-center relative z-10">
                            <div
                                class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-white/15 border border-white/25 flex items-center justify-center mb-4 shadow-inner">
                                <span
                                    class="material-symbols-outlined text-4xl sm:text-5xl text-white">event_available</span>
                            </div>
                            <div class="font-black text-xl sm:text-2xl tracking-wide text-white">ABSEN MASUK</div>
                            <div
                                class="mt-2 px-3 py-1 rounded-full bg-white/15 text-xs sm:text-sm font-semibold text-indigo-50">
                                Tercatat <?php echo e($timeOffLabelHariIni); ?></div>
                        </div>
                    </div>
                    <?php else: ?>
                    <a href="<?php echo e(route('shared.absensi.form-masuk')); ?>"
                        class="group relative rounded-3xl p-6 sm:p-8 flex flex-col items-center justify-center text-center transition-all duration-300 overflow-hidden shadow-lg <?php echo e(($adaAbsenHariIni && !$isLapangan) ? 'bg-slate-200 text-slate-400 cursor-not-allowed opacity-80' : 'bg-gradient-to-br from-[#0F6A3A] via-emerald-600 to-teal-700 text-white hover:shadow-emerald-600/35 hover:-translate-y-1 active:scale-95'); ?>">
                        <div class="flex flex-col items-center justify-center relative z-10">
                            <div
                                class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-white/20 flex items-center justify-center mb-4 group-hover:scale-110 transition-transform">
                                <span class="material-symbols-outlined text-4xl sm:text-5xl">login</span>
                            </div>
                            <div class="font-black text-xl sm:text-2xl tracking-wide">ABSEN MASUK</div>
                            <div class="text-xs sm:text-sm opacity-90 mt-2 font-medium">
                                <?php if($adaAbsenHariIni): ?>
                                Sudah Masuk: <?php echo e(\Carbon\Carbon::parse($absenMasukToday->time_attendance)->timezone($timezone)->format('H:i')); ?>

                                <?php else: ?>
                                Klik untuk mulai bekerja
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                    <?php endif; ?>

                    <?php if(!$hasFace): ?>
                    <div
                        class="group relative rounded-3xl p-6 sm:p-8 flex flex-col items-center justify-center text-center transition-all duration-300 overflow-hidden shadow-lg bg-slate-200 text-slate-400 cursor-not-allowed opacity-80">
                        <div class="flex flex-col items-center justify-center relative z-10">
                            <div
                                class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-slate-300 flex items-center justify-center mb-4">
                                <span class="material-symbols-outlined text-4xl sm:text-5xl">no_photography</span>
                            </div>
                            <div class="font-black text-xl sm:text-2xl tracking-wide">ABSEN PULANG</div>
                            <div class="text-xs sm:text-sm opacity-90 mt-2 font-medium text-red-500">Wajah belum
                                terdaftar</div>
                        </div>
                    </div>
                    <?php elseif($isBlockedByTimeOffHariIni): ?>
                    <div
                        class="group relative rounded-3xl p-6 sm:p-8 flex flex-col items-center justify-center text-center transition-all duration-300 overflow-hidden shadow-lg bg-gradient-to-br from-slate-700 via-slate-800 to-indigo-900 text-white cursor-not-allowed">
                        <div class="flex flex-col items-center justify-center relative z-10">
                            <div
                                class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-white/15 border border-white/25 flex items-center justify-center mb-4 shadow-inner">
                                <span
                                    class="material-symbols-outlined text-4xl sm:text-5xl text-indigo-200">block</span>
                            </div>
                            <div class="font-black text-xl sm:text-2xl tracking-wide text-white">ABSEN PULANG</div>
                            <div
                                class="mt-2 px-3 py-1 rounded-full bg-white/15 text-xs sm:text-sm font-semibold text-indigo-100">
                                Tercatat <?php echo e($timeOffLabelHariIni); ?></div>
                        </div>
                    </div>
                    <?php else: ?>
                    <a href="<?php echo e(route('shared.absensi.form-keluar')); ?>"
                        class="group relative rounded-3xl p-6 sm:p-8 flex flex-col items-center justify-center text-center transition-all duration-300 overflow-hidden shadow-lg <?php echo e((!$isSedangBekerja) ? 'bg-slate-200 text-slate-400 cursor-not-allowed opacity-80' : 'bg-gradient-to-br from-orange-500 to-red-600 text-white hover:shadow-orange-500/40 hover:-translate-y-1 active:scale-95'); ?>">
                        <div class="flex flex-col items-center justify-center relative z-10">
                            <div
                                class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-white/20 flex items-center justify-center mb-4 group-hover:scale-110 transition-transform">
                                <span class="material-symbols-outlined text-4xl sm:text-5xl">logout</span>
                            </div>
                            <div class="font-black text-xl sm:text-2xl tracking-wide">ABSEN PULANG</div>
                            <div class="text-xs sm:text-sm opacity-90 mt-2 font-medium">
                                <?php if($isSedangBekerja): ?>
                                Klik untuk selesai sesi
                                <?php elseif($absenKeluarToday): ?>
                                Sudah Pulang: <?php echo e(\Carbon\Carbon::parse($absenKeluarToday->time_attendance)->timezone($timezone)->format('H:i')); ?>

                                <?php else: ?>
                                Belum ada sesi aktif
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="animate-item transform translate-y-8 opacity-0 transition-all duration-500 ease-out mt-8"
                style="transition-delay: 0.4s">
                <div class="bg-white/90 backdrop-blur-xl rounded-2xl shadow-md border border-slate-100 overflow-hidden">
                    <div
                        class="p-4 border-b border-slate-100 bg-gradient-to-r from-emerald-50/60 via-white to-teal-50/40 flex justify-between items-center">
                        <div>
                            <h3 class="font-bold text-slate-800 flex items-center gap-2">
                                <span class="material-symbols-outlined text-[#0F6A3A] text-base">history</span> Riwayat
                                Absensi
                            </h3>
                            <p class="text-[10px] text-slate-400">7 hari terakhir</p>
                        </div>
                        <?php if(isset($historyAbsensi) && $historyAbsensi->count() > 0): ?>
                        <a href="<?php echo e(route('shared.absensi.history')); ?>"
                            class="text-[10px] text-[#0F6A3A] hover:text-emerald-800 font-semibold inline-flex items-center gap-1">
                            Lihat semua <span class="material-symbols-outlined text-xs">arrow_forward</span>
                        </a>
                        <?php endif; ?>
                    </div>
                    <div class="p-4 space-y-3 max-h-96 overflow-y-auto custom-scrollbar">
                        <?php $__empty_1 = true; $__currentLoopData = $historyAbsensi ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php
                        $descStr = (string) ($row->desc ?? '');
                        $isTimeOffRow = preg_match('/^\[Time Off:\s*([^\]]+)\](.*)$/i', $descStr, $timeOffMatch);
                        $timeOffBadgeText = $isTimeOffRow ? trim($timeOffMatch[1]) : null;
                        $timeOffReasonText = $isTimeOffRow ? trim(ltrim((string) ($timeOffMatch[2] ?? ''), "
                        \t\n\r\0\x0B-–—")) : null;
                        $keteranganTampil = $isTimeOffRow
                        ? ($timeOffReasonText !== '' ? "{$timeOffBadgeText} - {$timeOffReasonText}" : $timeOffBadgeText)
                        : ($descStr !== '' ? $descStr : 'Tidak ada keterangan');

                        $hasAbsenMasukFisik = $row->absenMasuk && $row->absenMasuk->time_attendance;

                        $isAutoClosed = false;
                        if ($row->absenKeluar) {
                        $foto = $row->absenKeluar->foto ?? '';
                        $descKeluar = $row->absenKeluar->desc ?? '';
                        if ($foto === 'auto_closed_atasan.jpg' || str_contains($descKeluar, 'Belum absen pulang')) {
                        $isAutoClosed = true;
                        }
                        }

                        $jamMasukText = $hasAbsenMasukFisik
                        ? \Carbon\Carbon::parse($row->absenMasuk->time_attendance)->timezone($timezone)->format('H:i')
                        : ($isTimeOffRow ? '--:--' : 'Belum absen masuk');

                        $jamPulangText = ($isTimeOffRow && !$row->absenKeluar?->time_attendance) ? '--:--' : 'Belum
                        absen pulang';
                        $jamPulangColor = 'text-slate-400';
                        if ($row->absenKeluar && $row->absenKeluar->time_attendance && !$isAutoClosed) {
                        $jamPulangText =
                        \Carbon\Carbon::parse($row->absenKeluar->time_attendance)->timezone($timezone)->format('H:i');
                        $jamPulangColor = 'text-green-700';
                        }

                        $durasiText = ($isTimeOffRow && !$row->work_time) ? '-' : 'Tidak tersedia';
                        if ($row->work_time && !$isAutoClosed) {
                        $durasiText = $row->work_time;
                        }

                        $todayStr = \Carbon\Carbon::now($timezone)->format('Y-m-d');
                        $rowDateStr = \Carbon\Carbon::parse($row->tanggal)->format('Y-m-d');
                        $isToday = ($rowDateStr === $todayStr);
                        $hasManualKeluar = $row->absenKeluar && !$isAutoClosed;
                        if ($hasManualKeluar) {
                        $statusText = 'Selesai';
                        $statusBadge = 'bg-emerald-100 text-emerald-700';
                        } else {
                        if ($isToday && $isSedangBekerja) {
                        $statusText = 'Sedang Bekerja';
                        $statusBadge = 'bg-amber-100 text-amber-700 animate-pulse';
                        } else {
                        $statusText = 'Selesai';
                        $statusBadge = 'bg-emerald-100 text-emerald-700';
                        }
                        }
                        ?>
                        <div
                            class="history-item <?php echo e($isTimeOffRow ? 'bg-gradient-to-r from-indigo-50/90 via-sky-50/70 to-teal-50/60 border-indigo-200/90' : 'bg-white border-slate-200/80'); ?> rounded-2xl border p-4 shadow-xs hover:shadow-md transition-all duration-300">
                            <div class="flex justify-between items-center mb-2 gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div
                                        class="w-10 h-10 rounded-full <?php echo e($isTimeOffRow ? 'bg-gradient-to-br from-indigo-600 to-violet-600 text-white shadow-xs' : 'bg-emerald-50 text-[#0F6A3A]'); ?> flex items-center justify-center overflow-hidden shrink-0">
                                        <?php if($isTimeOffRow): ?>
                                        <span class="material-symbols-outlined text-lg">event_available</span>
                                        <?php elseif($row->user && $row->user->avatar_url): ?>
                                        <img src="<?php echo e(asset('storage/karyawan/' . $row->user->avatar_url)); ?>"
                                            class="w-full h-full object-cover"
                                            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                        <span class="material-symbols-outlined" style="display: none;">person</span>
                                        <?php else: ?>
                                        <span class="material-symbols-outlined">person</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-slate-800 truncate"><?php echo e($row->user->name ??
                                            Auth::user()->name ?? '-'); ?></p>
                                        <p class="text-xs text-slate-500"><?php echo e(\Carbon\Carbon::parse($row->tanggal)->translatedFormat('l, d F Y')); ?></p>
                                    </div>
                                </div>
                                <?php if($isTimeOffRow): ?>
                                <span
                                    class="text-[11px] px-3 py-1 rounded-full font-bold bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-xs shrink-0"><?php echo e($timeOffBadgeText); ?></span>
                                <?php else: ?>
                                <span
                                    class="text-[10px] px-2.5 py-1 rounded-full font-semibold shrink-0 <?php echo e($statusBadge); ?>"><?php echo e($statusText); ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if($row->is_out_of_radius): ?>
                            <div>
                                <?php if($row->approval_status === 'pending'): ?>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">Menunggu ACC Luar Radius</span>
                                <?php elseif($row->approval_status === 'rejected'): ?>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-bold">Luar Radius Ditolak<?php echo e($row->rejection_reason ? ' (' . $row->rejection_reason . ')' : ''); ?></span>
                                <?php else: ?>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-teal-100 text-teal-800 text-[10px] font-bold">Luar Radius Disetujui</span>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs pt-1">
                                <div>
                                    <p class="text-slate-400">Jam Masuk</p>
                                    <p
                                        class="<?php echo e($hasAbsenMasukFisik ? 'text-green-700' : 'text-slate-500'); ?> font-semibold">
                                        <?php echo e($jamMasukText); ?></p>
                                    <?php if($row->status_terlambat_boolean && !$isAutoClosed): ?>
                                    <span class="block text-[9px] text-red-600 font-bold mt-1"><?php echo e($row->status_terlambat_teks); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <p class="text-slate-400">Jam Pulang</p>
                                    <p class="<?php echo e($jamPulangColor); ?> font-semibold"><?php echo e($jamPulangText); ?></p>
                                    <?php if($row->status_pulang_cepat_boolean && !$isAutoClosed): ?>
                                    <span class="block text-[9px] text-yellow-600 font-bold mt-1"><?php echo e($row->status_pulang_cepat_teks); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <p class="text-slate-400">Durasi</p>
                                    <p
                                        class="font-semibold <?php echo e(in_array($durasiText, ['Tidak tersedia', '-']) ? 'text-slate-500' : 'text-slate-700'); ?>">
                                        <?php echo e($durasiText); ?></p>
                                </div>
                                <div>
                                    <p class="text-slate-400">Keterangan</p>
                                    <p
                                        class="<?php echo e($isTimeOffRow ? 'text-indigo-950 font-semibold' : 'text-slate-600'); ?> truncate">
                                        <?php echo e(Str::limit($keteranganTampil, 40)); ?></p>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <div class="text-center py-14">
                            <span class="material-symbols-outlined text-4xl text-slate-300">event_busy</span>
                            <p class="font-medium text-slate-400 mt-2">Belum ada riwayat absensi</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        @keyframes fade-in {
            from {
                opacity: 0;
                transform: translateY(8px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes spin-slow {
            from {
                transform: rotate(0deg);
            }

            to {
                transform: rotate(360deg);
            }
        }

        @keyframes ping-slow {
            0% {
                transform: scale(1);
                opacity: 0.6;
            }

            75%,
            100% {
                transform: scale(1.15);
                opacity: 0;
            }
        }

        @keyframes bounce-slow {

            0%,
            100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-4px);
            }
        }

        @keyframes pulse-slow {

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.03);
            }
        }

        .animate-fade-in {
            animation: fade-in 0.5s ease;
        }

        .animate-spin-slow {
            animation: spin-slow 3s linear infinite;
        }

        .animate-ping-slow {
            animation: ping-slow 2s cubic-bezier(0, 0, 0.2, 1) infinite;
        }

        .animate-bounce-slow {
            animation: bounce-slow 2s ease-in-out infinite;
        }

        .animate-pulse-slow {
            animation: pulse-slow 3s ease-in-out infinite;
        }

        #main-content {
            opacity: 0;
        }

        .animate-item {
            transition: all 0.6s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .translate-y-8 {
            transform: translateY(2rem);
        }

        .translate-y-0 {
            transform: translateY(0);
        }

        .opacity-0 {
            opacity: 0;
        }

        .opacity-100 {
            opacity: 1;
        }

        .custom-scrollbar::-webkit-scrollbar {
            width: 4px;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }
    </style>

    <script>
        const branchTimezone = '<?php echo e($timezone); ?>';
        const serverBaseTime = new Date('<?php echo e($serverTimeIso); ?>').getTime();
        const clientBaseTime = new Date().getTime();
        const timeOffset = clientBaseTime - serverBaseTime;

        function updateClock() {
            var now = new Date(new Date().getTime() - timeOffset);
            var timeString = now.toLocaleTimeString('id-ID', {
                timeZone: branchTimezone,
                hour: '2-digit',
                minute: '2-digit',
                hour12: false
            }).replace(/\./g, ':');
            var clockEl = document.getElementById('clock');
            if (clockEl) clockEl.textContent = timeString;
            var clockMobile = document.getElementById('clock-mobile');
            if (clockMobile) clockMobile.textContent = timeString;
        }
        setInterval(updateClock, 60000);
        updateClock();

        (function () {
            function startStaggeredAnimation() {
                const mainContent = document.getElementById('main-content');
                if (mainContent) mainContent.style.opacity = '1';
                document.querySelectorAll('.animate-item').forEach((item, index) => {
                    const existingDelay = item.style.transitionDelay;
                    if (!existingDelay || existingDelay === '0s') {
                        item.style.transitionDelay = `${index === 0 ? 0.05 : (index * 0.12)}s`;
                    }
                    setTimeout(() => {
                        item.classList.remove('translate-y-8', 'opacity-0');
                        item.classList.add('translate-y-0', 'opacity-100');
                    }, 50);
                });
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', startStaggeredAnimation);
            } else {
                startStaggeredAnimation();
            }
        })();
    </script>
    <?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\hi\web_absen\resources\views/shared/absensi/index.blade.php ENDPATH**/ ?>