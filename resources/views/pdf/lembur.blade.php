<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Perintah Lembur - {{ $request->employes->user->name ?? 'Karyawan' }}</title>
    <style>
        * {
            box-sizing: border-box;
            color: #000000;
        }

        @page {
            margin: 1.2cm 1.5cm;
        }

        body {
            font-family: 'Calibri', 'Segoe UI', Arial, sans-serif;
            font-size: 10.5pt;
            background: white;
            padding: 10px;
        }

        .excel-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .excel-table td, .excel-table th {
            border: 1px solid #000000;
            vertical-align: middle;
            padding: 4px 6px;
            height: 24px;
        }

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

        .meta-label {
            font-weight: normal;
            border-right: none !important;
        }
        .meta-colon {
            text-align: center;
            width: 20px;
            border-left: none !important;
            border-right: none !important;
        }
        .meta-value {
            border-left: none !important;
        }

        .instruction-row td {
            font-weight: bold;
            font-size: 10.5pt;
            padding: 8px 6px;
            text-align: left;
        }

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

        .sig-title-row td {
            vertical-align: top;
            height: 24px;
            font-size: 9.5pt;
            padding-top: 4px;
            text-align: center;
            font-weight: bold;
        }
        .sig-space-row td {
            height: 55px;
            position: relative;
        }
        .sig-name-row td {
            vertical-align: middle;
            font-size: 9.5pt;
            padding-top: 3px;
            padding-bottom: 3px;
            height: 24px;
            text-align: center;
        }
        
        .font-bold {
            font-weight: bold;
        }
        .font-italic {
            font-weight: normal;
            font-style: italic;
            font-size: 8.5pt;
        }

        /* Desain Letak Stempel */
        .stamp-approved-atasan {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 80px;
            height: auto;
            transform: translate(-50%, -50%) rotate(-8deg);
            opacity: 0.9;
            z-index: 99;
        }

        .stamp-approved-hrd {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 75px;
            height: auto;
            transform: translate(-50%, -50%) rotate(-8deg);
            opacity: 0.85;
            z-index: 99;
        }

        .stamp-approved-gm {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 85px;
            height: auto;
            transform: translate(-50%, -50%) rotate(-8deg);
            opacity: 0.9;
            z-index: 99;
        }

        body {
            page-break-after: avoid;
            page-break-inside: avoid;
        }
    </style>
</head>
<body>

<?php
    // Logo Perusahaan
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

    // Gambar Stempel APPROVED
    $approvedPaths = [
        public_path('images/approved.png'),
        public_path('approved.png'),
        base_path('public/images/approved.png'),
        base_path('public/approved.png'),
    ];
    $approvedWatermark = null;
    foreach ($approvedPaths as $path) {
        if (file_exists($path)) {
            $imageData = @file_get_contents($path);
            if ($imageData !== false) {
                $approvedWatermark = 'data:image/png;base64,' . base64_encode($imageData);
                break;
            }
        }
    }

    $createdDate = $request->created_at?->format('d-m-Y') ?? date('d-m-Y');
    $employeeName = $request->employes->user->name ?? '-';

    // AMBIL NAMA HRD (ADMIN - Role 1)
    $hrdName = '';
    $adminUser = \App\Models\User::where('id_roles', 1)->first();
    if ($adminUser) {
        $hrdName = $adminUser->name;
    }

    // AMBIL NAMA OWNER (Role 4)
    $ownerName = $request->ownerApprover->user->name ?? '';
    if (empty($ownerName)) {
        $ownerUser = \App\Models\User::where('id_roles', 4)->first();
        if ($ownerUser) {
            $ownerName = $ownerUser->name;
        }
    }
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
            <td class="text-left">{{ $request->reason ?? '' }}</td>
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

        <tr class="sig-title-row">
            <td colspan="2" rowspan="2" style="vertical-align: top; padding-top: 6px;">Diajukan oleh,</td>
            <td colspan="2" style="vertical-align: top; padding-top: 6px;">Disetujui oleh,</td>
            <td colspan="3" style="vertical-align: top; padding-top: 6px;">Diketahui oleh,</td>
        </tr>

        <tr class="sig-title-row">
            <td colspan="2" class="font-bold">ATASAN<br><span class="font-italic">(Spv. / Manager)</span></td>
            <td class="font-bold">HRD</td>
            <td colspan="2" class="font-bold">GM/Direktur<br><span class="font-italic">(bila perlu)</span></td>
        </tr>

        <tr class="sig-space-row">
            <td colspan="2"></td>
            
            <td colspan="2">
                @if($request->isManagerApproved() && !is_null($approvedWatermark))
                    <img class="stamp-approved-atasan" src="{{ $approvedWatermark }}" alt="APPROVED">
                @endif
            </td>
            
            <td>
                @if($request->isHrdApproved() && !is_null($approvedWatermark))
                    <img class="stamp-approved-hrd" src="{{ $approvedWatermark }}" alt="APPROVED">
                @endif
            </td>
            
            <td colspan="2">
                @if($request->isOwnerApproved() && !is_null($approvedWatermark))
                    <img class="stamp-approved-gm" src="{{ $approvedWatermark }}" alt="APPROVED">
                @endif
            </td>
        </tr>

        // Di bagian sig-name-row
        <tr class="sig-name-row">
            <td colspan="2">Nama : {{ $request->creator->name ?? $employeeName }}</td>
            <td colspan="2">
                Nama : 
                @php
                    $managerName = '';
                    
                    // Coba ambil dari relasi managerApprover
                    if ($request->managerApprover && $request->managerApprover->user) {
                        $managerName = $request->managerApprover->user->name;
                    }
                    
                    // Jika masih kosong, cari Manager dari divisi yang sama
                    if (empty($managerName) && $request->employes && $request->employes->division_id) {
                        $manager = \App\Models\Employe::where('division_id', $request->employes->division_id)
                            ->whereHas('user', function($q) {
                                $q->where('id_roles', 3); // Role Manager
                            })
                            ->first();
                        if ($manager && $manager->user) {
                            $managerName = $manager->user->name;
                        }
                    }
                    
                    // Jika masih kosong, cari user dengan role Manager
                    if (empty($managerName)) {
                        $managerUser = \App\Models\User::where('id_roles', 3)->first();
                        if ($managerUser) {
                            $managerName = $managerUser->name;
                        }
                    }
                @endphp
                {{ $managerName ?: '-' }}
                
                @if(!empty($managerName))
                    <span style="font-size: 8pt; font-weight: normal;"><br>(MANAGER)</span>
                @endif
            </td>
            
            <td style="font-weight: bold;">
                Nama : {{ $hrdName ?: '-' }}
                @if(!empty($hrdName))
                    <span style="font-size: 8pt; font-weight: normal;"><br>(ADMIN)</span>
                @endif
            </td>
            
            <td colspan="2" style="font-weight: bold;">
                Nama : {{ $ownerName ?: '-' }}
                @if(!empty($ownerName))
                    <span style="font-size: 8pt; font-weight: normal;"><br>(OWNER)</span>
                @endif
            </td>
        </tr>
    </table>

</body>
</html>