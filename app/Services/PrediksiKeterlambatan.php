<?php

namespace App\Services;

use App\Models\JadwalKontrol;
use App\Models\Kunjungan;

/**
 * Menyusun data latih dari jadwal kontrol yang sudah tertutup (datang / terlambat),
 * melatih Naive Bayes, lalu memprediksi risiko keterlambatan untuk jadwal yang masih menunggu.
 *
 * Fitur diambil dari kunjungan yang MENGHASILKAN jadwal (kunjungan asal):
 *   jenis KB, wilayah, kunjungan ke berapa, berat badan, tekanan darah atas,
 *   dan apakah kunjungan asal itu sendiri datang terlambat.
 * Label: terlambat = datang lebih dari 7 hari setelah tanggal jadwal.
 */
class PrediksiKeterlambatan
{
    public const MIN_DATA = 20;
    public const MIN_PER_KELAS = 3;

    public const LABEL_FITUR = [
        'jenis' => 'Jenis KB',
        'wilayah' => 'Wilayah',
        'kunj' => 'Kunjungan ke',
        'bb' => 'Berat badan (kg)',
        'td' => 'Tekanan darah atas',
        'prev_late' => 'Kunjungan ini datang terlambat',
    ];

    private static ?self $instans = null;

    private ?NaiveBayesKategorik $model = null;

    private bool $sudahMelatih = false;

    /** @var array{jumlah:int,terlambat:int,tepat:int} */
    private array $ringkasanLatih = ['jumlah' => 0, 'terlambat' => 0, 'tepat' => 0];

    public static function instance(): self
    {
        return self::$instans ??= new self();
    }

    public static function reset(): void
    {
        self::$instans = null;
    }

    // ---------- pengelompokan fitur (fungsi murni, mudah diuji) ----------

    public static function kelompokWilayah(?string $wilayah): string
    {
        $w = mb_strtolower(trim((string) $wilayah));

        if ($w === '') {
            return 'lainnya';
        }
        if (str_contains($w, 'tanjung') || str_contains($w, 'tj')) {
            return 'tanjung raya';
        }
        if (str_contains($w, 'batin')) {
            return 'batin lalang';
        }

        return 'lainnya';
    }

    public static function binKunjungan(int $urutan): string
    {
        return match (true) {
            $urutan <= 1 => '1',
            $urutan === 2 => '2',
            default => '3+',
        };
    }

    public static function binBb(null|int|float|string $bb): string
    {
        if ($bb === null || $bb === '') {
            return 'kosong';
        }

        $nilai = (float) $bb;

        return match (true) {
            $nilai <= 50 => '<=50',
            $nilai <= 60 => '51-60',
            default => '>60',
        };
    }

    public static function binTd(null|int|float|string $sistolik): string
    {
        if ($sistolik === null || $sistolik === '') {
            return 'kosong';
        }

        $nilai = (float) $sistolik;

        return match (true) {
            $nilai <= 119 => 'normal',
            $nilai <= 139 => 'pra',
            default => 'tinggi',
        };
    }

    // ---------- pembentukan fitur dari database ----------

    /** @return array<string,string>|null null jika kunjungan tidak punya metode KB */
    public function fiturDari(Kunjungan $asal): ?array
    {
        $metode = $asal->metode?->nama;

        if ($metode === null) {
            return null;
        }

        $tanggal = $asal->tanggal_kunjungan->toDateString();

        $urutan = Kunjungan::where('peserta_id', $asal->peserta_id)
            ->where(function ($q) use ($tanggal, $asal) {
                $q->whereDate('tanggal_kunjungan', '<', $tanggal)
                    ->orWhere(fn ($q2) => $q2->whereDate('tanggal_kunjungan', $tanggal)->where('id', '<=', $asal->id));
            })
            ->count();

        $terlambat = JadwalKontrol::where('kunjungan_realisasi_id', $asal->id)
            ->where('status', JadwalKontrol::STATUS_TERLAMBAT)
            ->exists();

        return [
            'jenis' => $metode,
            'wilayah' => self::kelompokWilayah($asal->peserta?->wilayah),
            'kunj' => self::binKunjungan($urutan),
            'bb' => self::binBb($asal->bb),
            'td' => self::binTd($asal->td_sistolik),
            'prev_late' => $terlambat ? '1' : '0',
        ];
    }

    /** @return array{0:list<array<string,string>>,1:list<int>} */
    public function dataLatih(): array
    {
        $sampel = [];
        $label = [];

        $jadwal = JadwalKontrol::with(['kunjunganAsal.metode', 'kunjunganAsal.peserta'])
            ->whereIn('status', [JadwalKontrol::STATUS_DATANG, JadwalKontrol::STATUS_TERLAMBAT])
            ->get();

        foreach ($jadwal as $j) {
            $asal = $j->kunjunganAsal;
            $fitur = $asal ? $this->fiturDari($asal) : null;

            if ($fitur === null) {
                continue;
            }

            $sampel[] = $fitur;
            $label[] = $j->status === JadwalKontrol::STATUS_TERLAMBAT ? 1 : 0;
        }

        return [$sampel, $label];
    }

    // ---------- model ----------

    private function latih(): void
    {
        if ($this->sudahMelatih) {
            return;
        }

        $this->sudahMelatih = true;
        [$sampel, $label] = $this->dataLatih();

        $terlambat = array_sum($label);
        $tepat = count($label) - $terlambat;
        $this->ringkasanLatih = ['jumlah' => count($label), 'terlambat' => $terlambat, 'tepat' => $tepat];

        if (count($label) >= self::MIN_DATA && min($terlambat, $tepat) >= self::MIN_PER_KELAS) {
            $this->model = (new NaiveBayesKategorik(1.0))->fit($sampel, $label);
        }
    }

    public function tersedia(): bool
    {
        $this->latih();

        return $this->model !== null;
    }

    /** @return array{jumlah:int,terlambat:int,tepat:int,ambang:?float,tersedia:bool} */
    public function ringkasan(): array
    {
        $this->latih();

        return $this->ringkasanLatih + [
            'ambang' => $this->model?->proporsiTerlambat(),
            'tersedia' => $this->model !== null,
        ];
    }

    /**
     * Prediksi untuk satu jadwal kontrol.
     *
     * @return array{peluang:float,berisiko:bool,ambang:float,fitur:array<string,string>,detail:array}|null
     */
    public function prediksi(JadwalKontrol $jadwal): ?array
    {
        $this->latih();

        if ($this->model === null) {
            return null;
        }

        $asal = $jadwal->kunjunganAsal;
        $fitur = $asal ? $this->fiturDari($asal) : null;

        if ($fitur === null) {
            return null;
        }

        $detail = $this->model->jelaskan($fitur);
        $peluang = $detail['peluang'][1];
        $ambang = $this->model->proporsiTerlambat();

        return [
            'peluang' => $peluang,
            'berisiko' => $peluang >= $ambang,
            'ambang' => $ambang,
            'fitur' => $fitur,
            'detail' => $detail,
        ];
    }

    /** @return list<int> id jadwal "menunggu" yang diprediksi berisiko terlambat */
    public function idBerisiko(): array
    {
        $this->latih();

        if ($this->model === null) {
            return [];
        }

        $hasil = [];
        $menunggu = JadwalKontrol::with(['kunjunganAsal.metode', 'kunjunganAsal.peserta'])
            ->where('status', JadwalKontrol::STATUS_MENUNGGU)->get();

        foreach ($menunggu as $j) {
            $p = $this->prediksi($j);
            if ($p !== null && $p['berisiko']) {
                $hasil[] = $j->id;
            }
        }

        return $hasil;
    }
}
