<!-- codingan izin -->
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Form Izin - {{ $request->employes->user->name ?? 'Karyawan' }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Calibri', 'Segoe UI', Arial, sans-serif;
            font-size: 11pt; /* sedikit kecil agar hemat ruang */
            margin: 1.2cm;   /* margin diperkecil */
            background: white;
        }
        /* Header dengan logo besar di kiri dan judul di tengah */
        .header {
            position: relative;
            text-align: center;
            margin-bottom: 15px;
            min-height: 100px;
        }
        .logo-left {
            position: absolute;
            left: 0;
            top: 0;
            width: 100px;
            height: auto;
        }
        .form-title {
            font-size: 18pt; /* sedikit kecil agar tidak terlalu dominan */
            font-weight: bold;
            margin: 0;
            line-height: 1.2;
            padding-top: 20px;
        }
        .top-wrapper {
            width: 100%;
            overflow: auto;
            margin-bottom: 15px;
        }
        .karyawan-table, .hrd-table {
            width: 48%;
            border-collapse: collapse;
            float: left;
            font-size: 10pt;
        }
        .hrd-table {
            margin-left: 4%;
        }
        .karyawan-table td, .karyawan-table th,
        .hrd-table td, .hrd-table th {
            border: 1px solid #000;
            padding: 5px 8px; /* padding lebih kecil */
            vertical-align: top;
        }
        .section-header {
            background-color: #e0e0e0;
            font-weight: bold;
            text-align: center;
        }
        .label-cell {
            font-weight: bold;
            width: 40%;
        }
        .izin-intro {
            clear: both;
            text-align: left;
            margin: 10px 0 8px 0;
            font-weight: bold;
            font-size: 11pt;
        }
        .izin-table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0;
            font-size: 10pt;
        }
        .izin-table th, .izin-table td {
            border: 1px solid #000;
            padding: 6px 5px;
            vertical-align: middle;
        }
        .izin-table th {
            background-color: #e0e0e0;
            text-align: center;
            font-weight: bold;
        }
        .note {
            font-size: 9pt;
            font-style: italic;
            margin-top: 5px;
        }
        .signature-table {
            width: 100%;
            margin-top: 20px;
            border-collapse: collapse;
            font-size: 10pt;
        }
        .signature-table td {
            border: none;
            text-align: center;
            vertical-align: top;
            padding: 5px;
        }
        .sign-line {
            border-top: 1px solid #000;
            width: 80%;
            margin: 20px auto 5px auto;
        }
        /* Pastikan semua muat dalam satu halaman */
        body {
            page-break-after: avoid;
            page-break-inside: avoid;
        }
    </style>
</head>
<body>

<?php
    $startDate = $request->start_date?->format('d-m-Y') ?? '';
    $endDate = $request->end_date?->format('d-m-Y') ?? '';
    $dateDisplay = '';
    if ($startDate) {
        $dateDisplay = $startDate;
        if ($endDate && $endDate != $startDate) {
            $dateDisplay .= ' s/d ' . $endDate;
        }
    }
    $timeStart = $request->time_start ? \Carbon\Carbon::parse($request->time_start)->format('H:i') : '';
    $timeEnd = $request->time_end ? \Carbon\Carbon::parse($request->time_end)->format('H:i') : '';
    $timeDisplay = '';
    if ($timeStart) {
        $timeDisplay = $timeStart;
        if ($timeEnd) {
            $timeDisplay .= ' s.d ' . $timeEnd;
        }
    }
    $cleanLeaveType = str_replace('?', '', $request->leave_type ?? '');
    $cleanReason = str_replace('?', '', $request->reason ?? '');

    // Konversi logo ke base64
    $logoPaths = [
        public_path('images/arthur.png'),
        public_path('images/artur.png'),
        base_path('public/images/arthur.png'),
        base_path('public/images/artur.png'),
    ];
    $logoBase64 = null;
    foreach ($logoPaths as $path) {
        if (file_exists($path)) {
            $imageData = file_get_contents($path);
            if ($imageData !== false) {
                $logoBase64 = 'data:image/png;base64,' . base64_encode($imageData);
                break;
            }
        }
    }
?>

<div class="header">
    @if($logoBase64)
        <img class="logo-left" src="{{ $logoBase64 }}" alt="Logo">
    @endif
    <div class="form-title">FORM IZIN</div>
</div>

<div class="top-wrapper">
    <table class="karyawan-table">
        <tr><td colspan="2" class="section-header">DATA KARYAWAN</th></tr>
        <tr><td class="label-cell">Nama</th><td>{{ $request->employes->user->name ?? '-' }}</th></tr>
        <tr><td class="label-cell">Jabatan</th><td>{{ $request->employes->position ?? '-' }}</th></tr>
        <tr><td class="label-cell">Divisi</th><td>{{ $request->employes->division->name ?? '-' }}</th></tr>
    </table>
    <table class="hrd-table">
        <tr><td colspan="2" class="section-header">CATATAN HRD</th></tr>
        <tr><td class="label-cell">Mulai bergabung</th><td>{{ $request->employes->created_at?->format('d-m-Y') ?? '-' }}</th></tr>
        <tr><td class="label-cell">Jumlah Cuti Bersama</th><td>{{ $request->cuti_bersama ?? 0 }} hari</th></tr>
        <tr><td class="label-cell">Cuti Tahunan</th><td>{{ $request->cuti_tahunan ?? 0 }} hari</th></tr>
        <tr><td class="label-cell">Sisa Jatah Cuti</th><td><strong>{{ $request->sisa_cuti ?? 0 }}</strong> hari</th></tr>
    </table>
</div>

<p class="izin-intro">Dengan ini mengajukan izin :</p>

<table class="izin-table">
    <thead>
        <tr>
            <th width="5%">No</th>
            <th width="20%">Status Izin</th>
            <th width="25%">Keterangan</th>
            <th width="10%">Keterangan</th>
            <th width="20%">Hari / Tgl</th>
            <th width="20%">Waktu / Jam</th>
        </tr>
    </thead>
    <tbody>
        <!-- Baris 1: Tidak masuk kantor (rowspan 4) -->
        <tr>
            <td rowspan="4" style="text-align:center;">1</td>
            <td rowspan="4">Tidak masuk kantor</td>
            <td>Off Bulanan</td>
            <td style="text-align:center;">@if($cleanLeaveType == 'off_bulanan') {{ $cleanReason }} @endif</td>
            <td style="text-align:center;">@if($cleanLeaveType == 'off_bulanan') {{ $dateDisplay }} @endif</td>
            <td style="text-align:center;"></td>
        </tr>
        <tr>
            <td>Cuti Tahunan</td>
            <td style="text-align:center;">@if($cleanLeaveType == 'cuti_tahunan') {{ $cleanReason }} @endif</td>
            <td style="text-align:center;">@if($cleanLeaveType == 'cuti_tahunan') {{ $dateDisplay }} @endif</td>
            <td style="text-align:center;"></td>
        </tr>
        <tr>
            <td>Dinas Luar</td>
            <td style="text-align:center;">@if($cleanLeaveType == 'dinas') {{ $cleanReason }} @endif</td>
            <td style="text-align:center;">@if($cleanLeaveType == 'dinas') {{ $dateDisplay }} @endif</td>
            <td style="text-align:center;"></td>
        </tr>
        <tr>
            <td>Keperluan Pribadi</td>
            <td style="text-align:center;">@if($cleanLeaveType == 'pribadi') {{ $cleanReason }} @endif</td>
            <td style="text-align:center;">@if($cleanLeaveType == 'pribadi') {{ $dateDisplay }} @endif</td>
            <td style="text-align:center;"></td>
        </tr>

        <!-- Baris 2 -->
        <tr>
            <td style="text-align:center;">2</td>
            <td>Pulang kerja lebih awal</td>
            <td></td>
            <td style="text-align:center;">@if($cleanLeaveType == 'pulang_cepat') {{ $cleanReason }} @endif</td>
            <td style="text-align:center;">@if($cleanLeaveType == 'pulang_cepat') {{ $startDate }} @endif</td>
            <td style="text-align:center;">@if($cleanLeaveType == 'pulang_cepat') {{ $timeDisplay }} @endif</td>
        </tr>

        <!-- Baris 3 -->
        <tr>
            <td style="text-align:center;">3</td>
            <td>Terlambat ke kantor</td>
            <td></td>
            <td style="text-align:center;">@if($cleanLeaveType == 'terlambat') {{ $cleanReason }} @endif</td>
            <td style="text-align:center;">@if($cleanLeaveType == 'terlambat') {{ $startDate }} @endif</td>
            <td style="text-align:center;">@if($cleanLeaveType == 'terlambat') Jam {{ $timeStart }} @endif</td>
        </tr>

        <!-- Baris 4 -->
        <tr>
            <td style="text-align:center;">4</td>
            <td>Lain-Lain</td>
            <td></td>
            <td style="text-align:center;">@if($cleanLeaveType == 'lain_lain') {{ $cleanReason }} @endif</td>
            <td style="text-align:center;">@if($cleanLeaveType == 'lain_lain') {{ $startDate }} @endif</td>
            <td style="text-align:center;">@if($cleanLeaveType == 'lain_lain' && $timeStart) Jam {{ $timeStart }} @endif</td>
         </tr>

        @if($cleanLeaveType == 'lain_lain' && $cleanReason)
        <tr>
            <td colspan="6"><em>Keterangan tambahan: {{ $cleanReason }}</em></td>
        </tr>
        @endif
    </tbody>
</table>

<p class="note">*Tolong dicentang sesuai keperluan</p>

<!-- Tanda tangan -->
<table class="signature-table">
    <tr>
        <td style="width:33%; text-align:center;">
            Pemohon,<br><br><br>
            <div class="sign-line"></div>
            <div style="margin-top:5px; font-weight:bold;">{{ $request->employes->user->name ?? '__________________' }}</div>
            <div>KARYAWAN</div>
        </td>
        <td style="width:33%; text-align:center;">
            Menyetujui,<br><br><br>
            <div class="sign-line"></div>
            <div style="margin-top:5px; font-weight:bold;">{{ $request->managerApprover->user->name ?? '' }}</div>
            <div>ATASAN LANGSUNG</div>
        </td>
        <td style="width:33%; text-align:center;">
            Mengetahui,<br><br><br>
            <div class="sign-line"></div>
            <div style="margin-top:5px; font-weight:bold;">{{ $request->hrdApprover->user->name ?? '' }}</div>
            <div>HRD</div>
        </td>
    </tr>
</table>

</body>
</html>



<!-- codingan lembur -->


<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Perintah Lembur - {{ $request->employes->user->name ?? 'Karyawan' }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Calibri', 'Segoe UI', Arial, sans-serif;
            font-size: 10.5pt;
            margin: 0.8cm 1.2cm; 
            background: white;
            color: #000000;
        }

        /* Container Utama Tabel Grid Excel */
        .excel-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        /* Pengaturan Standar Semua Sel / Kotak */
        .excel-table td, .excel-table th {
            border: 1px solid #000000;
            vertical-align: middle;
            padding: 4px 6px;
            height: 24px;
        }

        /* Header Logo Pojok & Judul Tengah */
        .header-container {
            position: relative;
            text-align: center;
            font-size: 16pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            height: 50px;
        }
        .logo-img {
            position: absolute;
            left: 8px;
            top: 50%;
            transform: translateY(-50%);
            max-width: 42px;
            max-height: 42px;
        }
        .logo-text-fallback {
            position: absolute;
            left: 8px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 9pt;
        }

        /* Meta Info Style (Menghapus sekat vertikal agar menyatu horizontal) */
        .meta-label {
            font-weight: normal;
            border-right: none !important; /* Hapus garis kanan */
        }
        .meta-colon {
            text-align: center;
            width: 20px;
            border-left: none !important;  /* Hapus garis kiri */
            border-right: none !important; /* Hapus garis kanan */
        }
        .meta-value {
            border-left: none !important; /* Hapus garis kiri */
        }

        /* Baris Teks Pengantar */
        .instruction-row td {
            font-weight: bold;
            font-size: 10.5pt;
            padding: 8px 6px;
            text-align: left;
        }

        /* Tabel Utama Data Lembur */
        .excel-table th {
            font-weight: bold;
            background-color: #ffffff;
            text-align: center;
            font-size: 10pt;
        }
        .text-center {
            text-align: center;
        }
        .text-left {
            text-align: left;
            padding-left: 6px;
        }

        /* Kotak Tanda Tangan */
        .sig-title-row td {
            vertical-align: top;
            height: 24px;
            font-size: 9.5pt;
            padding-top: 4px;
        }
        .sig-space-row td {
            height: 55px;
        }
        .sig-name-row td {
            vertical-align: middle;
            font-size: 9.5pt;
            padding-top: 3px;
            padding-bottom: 3px;
            height: 24px;
        }
        
        .font-bold {
            font-weight: bold;
        }
        .font-italic {
            font-weight: normal;
            font-style: italic;
            font-size: 8.5pt;
        }

        /* Proteksi cetak halaman */
        body {
            page-break-after: avoid;
            page-break-inside: avoid;
        }
    </style>
</head>
<body>

<?php
    $logoPaths = [
        public_path('images/arthur.png'),
        public_path('images/artur.png'),
        base_path('public/images/arthur.png'),
        base_path('public/images/artur.png'),
    ];
    $logoBase64 = null;
    foreach ($logoPaths as $path) {
        if (file_exists($path)) {
            $imageData = file_get_contents($path);
            if ($imageData !== false) {
                $logoBase64 = 'data:image/png;base64,' . base64_encode($imageData);
                break;
            }
        }
    }

    $createdDate = $request->created_at?->format('d-m-Y') ?? date('d-m-Y');
    $employeeName = $request->employes->user->name ?? '-';
?>

    <table class="excel-table">
        <colgroup>
            <col style="width: 5%;">
            <col style="width: 23%;">
            <col style="width: 17%;">
            <col style="width: 25%;">
            <col style="width: 15%;">
            <col style="width: 7.5%;">
            <col style="width: 7.5%;">
        </colgroup>

        <tr>
            <td colspan="7" class="header-container">
                @if($logoBase64)
                    <img class="logo-img" src="{{ $logoBase64 }}" alt="Logo">
                @else
                    <span class="logo-text-fallback">ARTHUR TEKNIK</span>
                @endif
                SURAT PERINTAH LEMBUR
            </td>
        </tr>

        <tr>
            <td colspan="2" class="meta-label">NAMA PEMBUAT FORM</td>
            <td class="meta-colon">:</td>
            <td colspan="4" class="meta-value">{{ $employeeName }}</td>
        </tr>
        <tr>
            <td colspan="2" class="meta-label">TGL FORM DIBUAT</td>
            <td class="meta-colon">:</td>
            <td colspan="4" class="meta-value">{{ $createdDate }}</td>
        </tr>
        <tr>
            <td colspan="2" class="meta-label">DIVISI / BAGIAN</td>
            <td class="meta-colon">:</td>
            <td colspan="4" class="meta-value">{{ $request->employes->division->name ?? '-' }}</td>
        </tr>

        <tr class="instruction-row">
            <td colspan="7">Dengan ini memberikan tugas lembur kepada ;</td>
        </tr>

        <tr>
            <th rowspan="2">NO</th>
            <th rowspan="2">NAMA KARYAWAN</th>
            <th rowspan="2">JABATAN</th>
            <th rowspan="2">TUGAS LEMBUR</th>
            <th rowspan="2">HARI/TGL LEMBUR</th>
            <th colspan="2">JAM LEMBUR</th>
        </tr>
        <tr>
            <th>MULAI</th>
            <th>BERAKHIR</th>
        </tr>

        <tr>
            <td class="text-center">1</td>
            <td class="text-left">{{ $employeeName }}</td>
            <td class="text-left">{{ $request->employes->position ?? '-' }}</td>
            <td class="text-left">{{ $request->overtime_task ?? '' }}</td>
            <td class="text-center">{{ $request->overtime_date?->format('d-m-Y') ?? '' }}</td>
            <td class="text-center">{{ $request->time_start ? \Carbon\Carbon::parse($request->time_start)->format('H:i') : '' }}</td>
            <td class="text-center">{{ $request->time_end ? \Carbon\Carbon::parse($request->time_end)->format('H:i') : '' }}</td>
        </tr>
        
        @for ($i = 2; $i <= 5; $i++)
        <tr>
            <td class="text-center">{{ $i }}</td>
            <td></td>
            <td></td>
            <td></td>
            <td></td>
            <td></td>
            <td></td>
        </tr>
        @endfor

        <tr class="sig-title-row" style="height: 24px;">
            <td colspan="2" rowspan="2" style="vertical-align: top; padding-top: 4px;">Diajukan oleh,</td>
            <td colspan="2" style="vertical-align: top; padding-top: 4px;">Disetujui oleh,</td>
            <td colspan="3" style="text-align: center; vertical-align: top; padding-top: 4px;">Diketahui oleh,</td>
        </tr>

        <tr class="sig-title-row" style="height: 24px;">
            <td colspan="2" class="font-bold" style="vertical-align: top;">ATASAN (Spv. / Manager)</td>
            <td class="font-bold" style="vertical-align: top;">HRD</td>
            <td colspan="2" class="font-bold" style="vertical-align: top;">GM/Direktur <span class="font-italic">(bila perlu)</span></td>
        </tr>

        <tr class="sig-space-row">
            <td colspan="2"></td>
            <td colspan="2"></td>
            <td></td>
            <td colspan="2"></td>
        </tr>

        <tr class="sig-name-row">
            <td colspan="2">Nama : {{ $request->creator->name ?? $employeeName }}</td>
            <td colspan="2">Nama : {{ $request->managerApprover->user->name ?? '' }}</td>
            <td>Nama : {{ $request->hrdApprover->user->name ?? '' }}</td>
            <td colspan="2">Nama : {{ $request->gmApprover->user->name ?? '' }}</td>
        </tr>
    </table>

</body>
</html>


