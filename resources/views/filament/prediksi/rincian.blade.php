@php
    $f = fn ($x) => number_format($x, 4, ',', '.');
    $tampil = fn ($nama, $nilai) => $nama === 'prev_late' ? ($nilai === '1' ? 'Ya' : 'Tidak') : $nilai;
    $garis = 'border:1px solid rgba(128,128,128,.45);padding:6px 10px;';
@endphp

@if (! $hasil)
    <p>
        Perhitungan belum bisa ditampilkan. Penyebabnya bisa karena data latih belum cukup
        ({{ $ringkasan['jumlah'] }} jadwal selesai) atau kunjungan asal jadwal ini belum memiliki metode KB.
    </p>
@else
    @php $d = $hasil['detail']; @endphp

    <p style="margin-bottom:10px;">
        <strong>{{ $jadwal->peserta->nama }}</strong>,
        jadwal kunjungan ulang {{ $jadwal->tanggal_jadwal->translatedFormat('j F Y') }}.
    </p>

    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;font-size:.9rem;">
            <thead>
                <tr>
                    <th style="{{ $garis }}text-align:left;">Ciri</th>
                    <th style="{{ $garis }}text-align:left;">Nilai</th>
                    <th style="{{ $garis }}text-align:right;">P(ciri | tepat waktu)</th>
                    <th style="{{ $garis }}text-align:right;">P(ciri | terlambat)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="{{ $garis }}" colspan="2"><em>Peluang awal (prior)</em></td>
                    <td style="{{ $garis }}text-align:right;">{{ $f($d['prior'][0]) }}</td>
                    <td style="{{ $garis }}text-align:right;">{{ $f($d['prior'][1]) }}</td>
                </tr>
                @foreach ($hasil['fitur'] as $nama => $nilai)
                    <tr>
                        <td style="{{ $garis }}">{{ $label[$nama] ?? $nama }}</td>
                        <td style="{{ $garis }}">{{ $tampil($nama, $nilai) }}</td>
                        <td style="{{ $garis }}text-align:right;">{{ $f($d['likelihood'][$nama][0]) }}</td>
                        <td style="{{ $garis }}text-align:right;">{{ $f($d['likelihood'][$nama][1]) }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td style="{{ $garis }}" colspan="2"><strong>Skor (prior × semua kemungkinan)</strong></td>
                    <td style="{{ $garis }}text-align:right;">{{ number_format($d['skor'][0], 8, ',', '.') }}</td>
                    <td style="{{ $garis }}text-align:right;">{{ number_format($d['skor'][1], 8, ',', '.') }}</td>
                </tr>
                <tr>
                    <td style="{{ $garis }}" colspan="2"><strong>Peluang setelah dinormalkan</strong></td>
                    <td style="{{ $garis }}text-align:right;">{{ number_format($d['peluang'][0] * 100, 1, ',', '.') }}%</td>
                    <td style="{{ $garis }}text-align:right;"><strong>{{ number_format($d['peluang'][1] * 100, 1, ',', '.') }}%</strong></td>
                </tr>
            </tbody>
        </table>
    </div>

    <p style="margin-top:12px;">
        Peluang terlambat = skor terlambat ÷ (skor terlambat + skor tepat waktu) =
        <strong>{{ number_format($hasil['peluang'] * 100, 1, ',', '.') }}%</strong>.
        Ambang keputusan adalah {{ number_format($hasil['ambang'] * 100, 1, ',', '.') }}% (proporsi terlambat di data latih),
        sehingga peserta ini dinilai
        <strong>{{ $hasil['berisiko'] ? 'berisiko terlambat' : 'berisiko rendah' }}</strong>.
    </p>

    <p style="margin-top:8px;font-size:.85rem;opacity:.8;">
        Ini saran awal berdasarkan pola data register, bukan keputusan klinis.
        Dihitung dengan penghalusan Laplace (alpha = 1) dari {{ $ringkasan['jumlah'] }} jadwal yang sudah selesai.
    </p>
@endif
