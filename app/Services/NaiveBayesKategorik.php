<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Naive Bayes untuk fitur kategorik dengan penghalusan Laplace.
 *
 * Kelas: 0 = tepat waktu, 1 = terlambat.
 *
 *   P(C|X) = P(C) x PRODUK_i P(x_i|C) / P(X)
 *   P(x_i|C) = (jumlah x_i pada kelas C + alpha) / (jumlah data kelas C + alpha x K_i)
 *
 * K_i adalah banyaknya kategori yang dikenal pada fitur ke-i. Kelas ini tidak bergantung
 * pada Laravel supaya mudah diuji dan perhitungannya mudah ditelusuri manual.
 */
class NaiveBayesKategorik
{
    /** @var array<int,int> jumlah data per kelas */
    private array $jumlahKelas = [0 => 0, 1 => 0];

    /** @var array<int,array<string,array<string,int>>> [kelas][fitur][nilai] => jumlah */
    private array $hitungan = [0 => [], 1 => []];

    /** @var array<string,array<string,true>> [fitur][nilai] => true */
    private array $kategori = [];

    /** @var list<string> */
    private array $fitur = [];

    private int $total = 0;

    public function __construct(private float $alpha = 1.0)
    {
    }

    /**
     * @param  list<array<string,string>>  $sampel  daftar fitur => nilai per data
     * @param  list<int>  $label  0 atau 1 untuk tiap data
     */
    public function fit(array $sampel, array $label): self
    {
        if (count($sampel) === 0 || count($sampel) !== count($label)) {
            throw new InvalidArgumentException('Data latih kosong atau jumlah label tidak sama dengan jumlah sampel.');
        }

        $this->fitur = array_keys($sampel[0]);
        $this->jumlahKelas = [0 => 0, 1 => 0];
        $this->hitungan = [0 => [], 1 => []];
        $this->kategori = [];
        $this->total = count($sampel);

        foreach ($this->fitur as $nama) {
            $this->hitungan[0][$nama] = [];
            $this->hitungan[1][$nama] = [];
            $this->kategori[$nama] = [];
        }

        foreach ($sampel as $i => $baris) {
            $kelas = (int) $label[$i];
            $this->jumlahKelas[$kelas]++;

            foreach ($this->fitur as $nama) {
                $nilai = (string) $baris[$nama];
                $this->kategori[$nama][$nilai] = true;
                $this->hitungan[$kelas][$nama][$nilai] = ($this->hitungan[$kelas][$nama][$nilai] ?? 0) + 1;
            }
        }

        return $this;
    }

    /** Proporsi kelas terlambat pada data latih (dipakai sebagai ambang keputusan). */
    public function proporsiTerlambat(): float
    {
        return $this->total > 0 ? $this->jumlahKelas[1] / $this->total : 0.0;
    }

    public function jumlahData(): int
    {
        return $this->total;
    }

    /** @return array{0:int,1:int} */
    public function jumlahPerKelas(): array
    {
        return [0 => $this->jumlahKelas[0], 1 => $this->jumlahKelas[1]];
    }

    /**
     * Hitung peluang beserta semua langkah antara (untuk lampiran perhitungan manual).
     *
     * @param  array<string,string>  $baris
     * @return array{
     *   prior: array<int,float>,
     *   likelihood: array<string,array<int,float>>,
     *   skor: array<int,float>,
     *   peluang: array<int,float>
     * }
     */
    public function jelaskan(array $baris): array
    {
        $prior = [];
        $skor = [];
        $likelihood = [];

        foreach ([0, 1] as $kelas) {
            $prior[$kelas] = $this->jumlahKelas[$kelas] / $this->total;
            $skor[$kelas] = $prior[$kelas];
        }

        foreach ($this->fitur as $nama) {
            $nilai = (string) ($baris[$nama] ?? '');
            $k = count($this->kategori[$nama]);

            foreach ([0, 1] as $kelas) {
                $cacah = $this->hitungan[$kelas][$nama][$nilai] ?? 0;
                $p = ($cacah + $this->alpha) / ($this->jumlahKelas[$kelas] + $this->alpha * $k);
                $likelihood[$nama][$kelas] = $p;
                $skor[$kelas] *= $p;
            }
        }

        $jumlahSkor = $skor[0] + $skor[1];
        $peluang = $jumlahSkor > 0
            ? [0 => $skor[0] / $jumlahSkor, 1 => $skor[1] / $jumlahSkor]
            : [0 => 0.5, 1 => 0.5];

        return compact('prior', 'likelihood', 'skor', 'peluang');
    }

    /** Peluang kelas terlambat (kelas 1). */
    public function peluangTerlambat(array $baris): float
    {
        return $this->jelaskan($baris)['peluang'][1];
    }
}
