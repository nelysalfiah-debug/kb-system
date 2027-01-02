<?php

namespace App\Services;

use App\Models\JadwalKontrol;
use App\Models\Kunjungan;

/**
 * Menyusun data latih dari jadwal kontrol yang sudah tertutup (datang / terlambat),
 * melatih Naive Bayes, lalu memprediksi risiko keterlambatan untuk jadwal yang masih menunggu.
 *
 * Fitur diambil dari kunjungan yang MENGHASILKAN jadwal (kunjungan asal):
 *   jenis KB, kunjungan ke berapa, dan apakah kunjungan asal itu sendiri datang terlambat.
 * Label: terlambat = datang lebih dari 7 hari setelah tanggal jadwal.
 *
 * Catatan: panggil PrediksiKeterlambatan::reset() setelah kunjungan/jadwal berubah
 * (mis. di KunjunganObserver atau JadwalKontrolObserver) agar model tidak stale.
 */
class PrediksiKeterlambatan
{
    public const MIN_DATA = 20;
    public const MIN_PER_KELAS = 3;

    public const LABEL_FITUR = [
        'jenis' => 'Jenis KB',
        'kunj' => 'Kunjungan ke',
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

    public static function binKunjungan(int $urutan): string
    {
        return match (true) {
            $urutan <= 1 => '1',
            $urutan === 2 => '2',
            default => '3+',
        };
    }

    // ---------- pembentukan fitur dari database ----------

    /**
     * Fitur untuk satu kunjungan asal. Dipakai untuk prediksi satu jadwal.
     *
     * @return array<string,string>|null null jika kunjungan tidak punya metode KB
     */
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
            'kunj' => self::binKunjungan($urutan),
            'prev_late' => $terlambat ? '1' : '0',
        ];
    }

    /**
     * Hitung fitur untuk banyak kunjungan asal sekaligus.
     * Menggantikan N+1 (2 query per kunjungan) menjadi 3 query total.
     *
     * @param  list<int>  $asalIds
     * @return array<int, array<string,string>|null>  map id kunjungan asal => fitur
     */
    private function precomputeFitur(array $asalIds): array
    {
        if ($asalIds === []) {
            return [];
        }

        $asals = Kunjungan::with('metode')
            ->whereIn('id', $asalIds)
            ->get()
            ->keyBy('id');

        if ($asals->isEmpty()) {
            return [];
        }

        $pesertaIds = $asals->pluck('peserta_id')->unique()->values()->all();

        // Urutan kunjungan per peserta (tanggal lalu id), sesuai logika fiturDari().
        $semuaKunjungan = Kunjungan::whereIn('peserta_id', $pesertaIds)
            ->orderBy('tanggal_kunjungan')
            ->orderBy('id')
            ->get(['id', 'peserta_id'])
            ->groupBy('peserta_id');

        $urutan = [];
        foreach ($pesertaIds as $pid) {
            $no = 0;
            foreach ($semuaKunjungan->get($pid, collect()) as $k) {
                $urutan[$k->id] = ++$no;
            }
        }

        // prev_late: kunjungan yang memenuhi jadwal terlambat.
        $terlambatSet = JadwalKontrol::whereIn('kunjungan_realisasi_id', $asalIds)
            ->where('status', JadwalKontrol::STATUS_TERLAMBAT)
            ->pluck('kunjungan_realisasi_id')
            ->flip()
            ->all();

        $hasil = [];
        foreach ($asalIds as $id) {
            $asal = $asals->get($id);

            if (! $asal || ! $asal->metode) {
                $hasil[$id] = null;

                continue;
            }

            $hasil[$id] = [
                'jenis' => $asal->metode->nama,
                'kunj' => self::binKunjungan($urutan[$id] ?? 0),
                'prev_late' => isset($terlambatSet[$id]) ? '1' : '0',
            ];
        }

        return $hasil;
    }

    /** @return array{0:list<array<string,string>>,1:list<int>} */
    public function dataLatih(): array
    {
        $sampel = [];
        $label = [];

        $jadwal = JadwalKontrol::whereIn('status', [
            JadwalKontrol::STATUS_DATANG,
            JadwalKontrol::STATUS_TERLAMBAT,
        ])
            ->whereNotNull('kunjungan_realisasi_id')
            ->get();

        $asalIds = $jadwal->pluck('kunjungan_asal_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $fiturMap = $this->precomputeFitur($asalIds);

        foreach ($jadwal as $j) {
            $fitur = $fiturMap[$j->kunjungan_asal_id] ?? null;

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

        $menunggu = JadwalKontrol::where('status', JadwalKontrol::STATUS_MENUNGGU)->get();

        $asalIds = $menunggu->pluck('kunjungan_asal_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $fiturMap = $this->precomputeFitur($asalIds);
        $ambang = $this->model->proporsiTerlambat();

        $hasil = [];
        foreach ($menunggu as $j) {
            $fitur = $fiturMap[$j->kunjungan_asal_id] ?? null;

            if ($fitur === null) {
                continue;
            }

            $peluang = $this->model->jelaskan($fitur)['peluang'][1];

            if ($peluang >= $ambang) {
                $hasil[] = $j->id;
            }
        }

        return $hasil;
    }
}