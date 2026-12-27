<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul')</title>
    <style>
        body { font: 11pt/1.4 "Times New Roman", serif; color: #000; background: #fff; margin: 24px; }
        header { position: relative; border-bottom: 3px double #000; padding: 0 90px 8px; margin-bottom: 16px; text-align: center; font-weight: bold; }
        header img { position: absolute; left: 0; top: 0; width: 80px; }
        h1 { font-size: 15pt; margin: 0; }
        h2 { font-size: 12pt; margin: 18px 0 6px; }
        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }
        tr { break-inside: avoid; }
        .data th, .data td { border: 1px solid #000; padding: 4px 6px; text-align: left; vertical-align: top; }
        .angka { text-align: right !important; }
        .identitas td { padding: 1px 6px 1px 0; }
        .ttd { margin: 32px 0 0 auto; width: 240px; text-align: center; break-inside: avoid; }
        button { margin-bottom: 16px; padding: 6px 16px; }
        @page { size: A4 @yield('orientasi', 'portrait'); margin: 14mm; }
        @media print { body { margin: 0; } button { display: none; } }
    </style>
</head>
<body>
    <button type="button" onclick="window.print()">Cetak atau simpan PDF</button>
    <header>
        {{-- Logo opsional: taruh berkas resmi dari bidan di public/logo-kop.png --}}
        @if (file_exists(public_path('logo-kop.png')))
            <img src="{{ asset('logo-kop.png') }}" alt="Logo">
        @endif
        <h1>BIDAN PRAKTEK MANDIRI</h1>
        <div>Bd. Eni Sumarni, S.Keb</div>
        <div>No. SIPB: 503/DPMPTSP-SIPB/2022/015</div>
        <div>Jl. Batin Lalang Lingkungan Pulau Payung RT 01/RW 05</div>
        <div>HP. 082354287323</div>
    </header>
    @yield('isi')
    <div class="ttd">
        {{ $praktik?->kota ? $praktik->kota.', ' : '' }}{{ now()->translatedFormat('d F Y') }}<br>
        Bidan<br><br><br><br>
        (..............................)
    </div>
</body>
</html>
