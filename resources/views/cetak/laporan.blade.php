@extends('cetak.layout')
@section('judul', 'Laporan KB '.$laporan['awal']->translatedFormat('F Y'))
@section('isi')
    <h2>Laporan pelayanan KB bulan {{ $laporan['awal']->translatedFormat('F Y') }}</h2>
    <p>Jumlah kunjungan: {{ $laporan['jumlah_kunjungan'] }}. Jumlah peserta dilayani: {{ $laporan['jumlah_peserta'] }}.</p>

    <h2>Kunjungan per metode KB</h2>
    <table class="data">
        <thead><tr><th>Metode</th><th class="angka">Baru</th><th class="angka">Ganti cara</th>
            <th class="angka">Ulangan</th><th class="angka">Jumlah</th></tr></thead>
        <tbody>
        @forelse ($laporan['per_metode'] as $nama => $r)
            <tr><td>{{ $nama }}</td><td class="angka">{{ $r['baru'] }}</td><td class="angka">{{ $r['ganti_cara'] }}</td>
                <td class="angka">{{ $r['ulangan'] }}</td><td class="angka">{{ $r['total'] }}</td></tr>
        @empty
            <tr><td colspan="5">Tidak ada kunjungan pada bulan ini.</td></tr>
        @endforelse
        </tbody>
    </table>

    @php($j = $laporan['jadwal'])
    <h2>Kunjungan ulang yang dijadwalkan bulan ini</h2>
    <table class="data">
        <tbody>
            <tr><td>Datang (paling lambat 7 hari setelah jadwal)</td><td class="angka">{{ $j['datang'] }}</td></tr>
            <tr><td>Datang terlambat (lebih dari 7 hari)</td><td class="angka">{{ $j['terlambat'] }}</td></tr>
            <tr><td>Belum datang, sudah lewat lebih dari 7 hari</td><td class="angka">{{ $j['belum_datang'] }}</td></tr>
            <tr><td>Masih ditunggu</td><td class="angka">{{ $j['menunggu'] }}</td></tr>
            <tr><td>Batal</td><td class="angka">{{ $j['batal'] }}</td></tr>
            <tr><th>Jumlah jadwal</th><th class="angka">{{ $j['total'] }}</th></tr>
        </tbody>
    </table>
    <p>Persentase terlambat di antara peserta yang sudah datang:
        {{ $j['persen_terlambat'] === null ? '-' : number_format($j['persen_terlambat'], 1, ',', '.').'%' }}</p>
@endsection
