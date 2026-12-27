<?php

namespace App\Services;

use App\Models\JadwalKontrol;
use App\Models\Kunjungan;
use App\Observers\KunjunganObserver;
use Carbon\CarbonImmutable;

/** Rekap satu bulan: kunjungan per metode KB dan ketepatan kunjungan ulang. */
class LaporanBulanan
{
    /** @param string $bulan format "YYYY-MM" */
    public function susun(string $bulan): array
    {
        $awal = CarbonImmutable::createFromFormat('!Y-m', $bulan);
        $akhir = $awal->endOfMonth();

        $kunjungan = Kunjungan::with('metode')
            ->whereHas('peserta')
            ->whereDate('tanggal_kunjungan', '>=', $awal->toDateString())
            ->whereDate('tanggal_kunjungan', '<=', $akhir->toDateString())
            ->get();

        // Jadwal yang jatuh tempo pada bulan ini (jadwal dari kunjungan yang dihapus tidak dihitung).
        $jadwal = JadwalKontrol::whereHas('kunjunganAsal')
            ->whereHas('peserta')
            ->whereDate('tanggal_jadwal', '>=', $awal->toDateString())
            ->whereDate('tanggal_jadwal', '<=', $akhir->toDateString())
            ->get();

        $batasLewat = today()->subDays(KunjunganObserver::TOLERANSI_HARI);
        $menunggu = $jadwal->where('status', JadwalKontrol::STATUS_MENUNGGU);
        $belumDatang = $menunggu->filter(fn ($j) => $j->tanggal_jadwal->lt($batasLewat))->count();

        $datang = $jadwal->where('status', JadwalKontrol::STATUS_DATANG)->count();
        $terlambat = $jadwal->where('status', JadwalKontrol::STATUS_TERLAMBAT)->count();

        return [
            'awal' => $awal,
            'jumlah_kunjungan' => $kunjungan->count(),
            'jumlah_peserta' => $kunjungan->unique('peserta_id')->count(),
            'per_metode' => self::rekapMetode(
                $kunjungan->map(fn ($k) => [$k->metode?->nama, $k->status_peserta])->all()
            ),
            'jadwal' => [
                'total' => $jadwal->count(),
                'datang' => $datang,
                'terlambat' => $terlambat,
                'belum_datang' => $belumDatang,
                'menunggu' => $menunggu->count() - $belumDatang,
                'batal' => $jadwal->where('status', JadwalKontrol::STATUS_BATAL)->count(),
                'persen_terlambat' => self::persen($terlambat, $datang + $terlambat),
            ],
        ];
    }

    /**
     * @param  list<array{0:?string,1:string}>  $baris  pasangan [nama metode, status peserta]
     * @return array<string,array{baru:int,ganti_cara:int,ulangan:int,total:int}>
     */
    public static function rekapMetode(array $baris): array
    {
        $rekap = [];

        foreach ($baris as [$metode, $status]) {
            $nama = $metode ?? 'Tidak dicatat';
            $rekap[$nama] ??= ['baru' => 0, 'ganti_cara' => 0, 'ulangan' => 0, 'total' => 0];
            $rekap[$nama][$status]++;
            $rekap[$nama]['total']++;
        }

        ksort($rekap);

        return $rekap;
    }

    /** Null jika belum ada pembagi, supaya tidak tampil "0%" yang menyesatkan. */
    public static function persen(int $bagian, int $total): ?float
    {
        return $total > 0 ? round($bagian / $total * 100, 1) : null;
    }
}
