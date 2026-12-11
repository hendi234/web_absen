<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Form Izin - {{ $request->employes->user->name ?? 'Karyawan' }}</title>
    <style>
        /* 1. HAPUS * { margin: 0; padding: 0; } KARENA MEMBUAT PDF MEPET UJUNG */

        body {
            font-family: 'Calibri', 'Segoe UI', Arial, sans-serif;
            font-size: 11pt;
            background: white;
            /* 2. Tambahkan padding sebagai batas aman di dalam halaman */
            padding: 20px 30px; 
        }
        
        @page {
            margin: 1.5cm; /* Ini akan memberikan jarak kertas 1.5cm dari semua sisi */
        }
        
        /* Default untuk Portrait (vertikal) */
        .watermark-absolute {
            position: absolute;
            top: 42%;
            left: 50%;
            width: 55%;
            max-width: 400px;
            transform: translate(-50%, -50%) rotate(-25deg);
            pointer-events: none;
            z-index: -100;
            opacity: 0.35;
        }

        /* Untuk Landscape (horizontal) */
        @media (orientation: landscape) {
            .watermark-absolute {
                top: 50%;
                left: 50%;
                width: 40%;
                max-width: 500px;
                transform: translate(-50%, -50%) rotate(-20deg);
                opacity: 0.4;
            }
        }

        .watermark-absolute img {
            width: 100%;
            height: auto;
        }
        
        .header {
            position: relative;
            text-align: center;
            margin-bottom: 25px;
            min-height: 80px;
        }
        
        .logo-left {
            position: absolute;
            left: 0;
            top: 0;
            width: 100px;
            height: auto;
        }
        
        .form-title {
            font-size: 18pt;
            font-weight: bold;
            margin: 0;
            line-height: 1.2;
            padding-top: 15px;
        }
        
        .top-wrapper {
            width: 100%;
            overflow: auto;
            margin-bottom: 20px;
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
            padding: 6px 8px;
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
            margin: 15px 0 10px 0;
            font-weight: bold;
            font-size: 11pt;
        }
        
        .izin-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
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

        .note {
            font-size: 9pt;
            font-style: italic;
            margin-top: 15px;
            margin-bottom: 10px;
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

    // Ambil status asli DB murni tanpa terganggu Accessor model
    $db_manager_status = $request->getRawOriginal('manager_status');
    $db_hrd_status = $request->getRawOriginal('hrd_status');
    $db_status = $request->getRawOriginal('status');

    // Validasi ketat penentu stempel approved keluar
    $isFullyApproved = (
        (strtolower($db_status) === 'approved') || 
        (strtolower($db_manager_status) === 'approved' && strtolower($db_hrd_status) === 'approved')
    );
    
    $approvedWatermark = null;
    if ($isFullyApproved) {
        $approvedPaths = [
            public_path('images/approved.png'),
            public_path('approved.png'),
        ];
        foreach ($approvedPaths as $path) {
            if (file_exists($path)) {
                $imageData = file_get_contents($path);
                if ($imageData !== false) {
                    $approvedWatermark = 'data:image/png;base64,' . base64_encode($imageData);
                    break;
                }
            }
        }
    }
?>

@if($isFullyApproved && !is_null($approvedWatermark))
<div class="watermark-absolute">
    <img src="{{ $approvedWatermark }}" alt="APPROVED">
</div>
@endif

<div class="header">
    @if($logoBase64)
        <img class="logo-left" src="{{ $logoBase64 }}" alt="Logo">
    @endif
    <div class="form-title">FORM IZIN</div>
</div>

<div class="top-wrapper">
    <table class="karyawan-table">
        <tr><td colspan="2" class="section-header">DATA KARYAWAN</td></tr>
        <tr><td class="label-cell">Nama</td><td>{{ $request->employes->user->name ?? '-' }}</td></tr>
        <tr><td class="label-cell">Jabatan</td><td>{{ $request->employes->position ?? '-' }}</td></tr>
        <tr><td class="label-cell">Divisi</td><td>{{ $request->employes->division->name ?? '-' }}</td></tr>
    </table>
    <table class="hrd-table">
        <tr><td colspan="2" class="section-header">CATATAN HRD</td></tr>
        <tr><td class="label-cell">Mulai bergabung</td><td>{{ $request->employes->created_at?->format('d-m-Y') ?? '-' }}</td></tr>
        <tr><td class="label-cell">Jumlah Cuti Bersama</td><td>{{ $request->cuti_bersama ?? 0 }} hari</td></tr>
        <tr><td class="label-cell">Cuti Tahunan</td><td>{{ $request->cuti_tahunan ?? 0 }} hari</td></tr>
        <tr><td class="label-cell">Sisa Jatah Cuti</td><td><strong>{{ $request->sisa_cuti ?? 0 }}</strong> hari</td></tr>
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
        <tr>
            <td style="text-align:center;" rowspan="4">1</td>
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

        <tr>
            <td style="text-align:center;">2</td>
            <td>Pulang kerja lebih awal</td>
            <td></td>
            <td style="text-align:center;">@if($cleanLeaveType == 'pulang_cepat') {{ $cleanReason }} @endif</td>
            <td style="text-align:center;">@if($cleanLeaveType == 'pulang_cepat') {{ $startDate }} @endif</td>
            <td style="text-align:center;">@if($cleanLeaveType == 'pulang_cepat') {{ $timeDisplay }} @endif</td>
        </tr>

        <tr>
            <td style="text-align:center;">3</td>
            <td>Terlambat ke kantor</td>
            <td></td>
            <td style="text-align:center;">@if($cleanLeaveType == 'terlambat') {{ $cleanReason }} @endif</td>
            <td style="text-align:center;">@if($cleanLeaveType == 'terlambat') {{ $startDate }} @endif</td>
            <td style="text-align:center;">@if($cleanLeaveType == 'terlambat') Jam {{ $timeStart }} @endif</td>
        </tr>

        <tr>
            <td style="text-align:center;">4</td>
            <td>Lain-Lain</td>
            <td></td>
            <td style="text-align:center;">@if($cleanLeaveType == 'lain_lain') {{ $cleanReason }} @endif</td>
            <td style="text-align:center;">@if($cleanLeaveType == 'lain_lain') {{ $startDate }} @endif</td>
            <td style="text-align:center;">@if($cleanLeaveType == 'lain_lain' && $timeStart) Jam {{ $timeStart }} @endif</td>
         </tr>
    </tbody>
</table>

</body>
</html>