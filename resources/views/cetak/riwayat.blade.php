@extends('cetak.layout')
@section('judul', 'Riwayat pelayanan '.$peserta->kode_peserta)
@section('orientasi', 'landscape')
@section('isi')
    <h2>Riwayat pelayanan KB</h2>
    <table class="identitas">
        <tr><td width="140">Kode peserta</td><td>: {{ $peserta->kode_peserta }}</td></tr>
        <tr><td>Nama</td><td>: {{ $peserta->nama }}</td></tr>
        <tr><td>Umur</td><td>: {{ $peserta->umur ? $peserta->umur.' tahun' : '-' }}</td></tr>
        <tr><td>Alamat</td><td>: {{ $peserta->alamat }}</td></tr>
        <tr><td>No. HP</td><td>: {{ $peserta->no_hp ?: '-' }}</td></tr>
    </table>
    <br>
    <table class="data">
        <thead>
            <tr><th>No</th><th>Tanggal</th><th>Metode</th><th>BB (kg)</th><th>Tensi</th>
                <th>Tindakan</th><th>Tanggal kembali</th><th>Bidan</th></tr>
        </thead>
        <tbody>
        @forelse ($peserta->kunjungan as $k)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $k->tanggal_kunjungan->format('d-m-Y') }}</td>
                <td>{{ $k->metode?->nama ?? '-' }}</td>
                <td>{{ $k->bb ?? '-' }}</td>
                <td>{{ $k->tekanan_darah ?? '-' }}</td>
                <td>{{ $k->pemeriksaan_tindakan ?: '-' }}</td>
                <td>{{ $k->tanggal_kembali?->format('d-m-Y') ?? '-' }}</td>
                <td>{{ $k->bidan?->name ?? '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="8">Belum ada kunjungan.</td></tr>
        @endforelse
        </tbody>
    </table>
@endsection
