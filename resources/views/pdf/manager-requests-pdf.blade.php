<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <title>{{ $title ?? 'Laporan Pengajuan Atasan' }}</title>
    <style>
        @page {
            margin: 1.5cm;
        }
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
        }
        .page-break {
            page-break-before: always;
        }
        .debug-info {
            background: #f0f0f0;
            border: 1px solid #ccc;
            padding: 5px;
            margin-bottom: 10px;
            font-size: 10pt;
        }
    </style>
</head>
<body>
    @foreach($requests as $index => $request)

        @if($request->type === 'izin')
            @include('pdf.izin', ['request' => $request])
        @else
            @include('pdf.lembur', ['request' => $request])
        @endif
        
        @if(!$loop->last)
            <div class="page-break"></div>
        @endif
    @endforeach
</body>
</html>