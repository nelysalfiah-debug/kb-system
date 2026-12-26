<?php

namespace App\Observers;

use App\Models\JadwalKontrol;
use App\Models\Kunjungan;
use App\Models\MetodeKb;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class KunjunganObserver
{
    /**
     * Batas toleransi (hari) setelah tanggal jadwal. Datang lebih lambat dari ini
     * dianggap terlambat. Nilai 7 hari juga dipakai sebagai label pada analisis
     * prediksi keterlambatan.
     */
    public const TOLERANSI_HARI = 7;

    /**
     * Sebelum disimpan: jika tanggal kembali kosong, hitung otomatis dari
     * interval metode KB (mis. Cyclo, Gestin, Depo). Bidan tetap boleh mengisi manual.
     */
    public function creating(Kunjungan $kunjungan): void
    {
        if ($kunjungan->tanggal_kembali === null && $kunjungan->metode_kb_id) {
            $interval = MetodeKb::whereKey($kunjungan->metode_kb_id)->value('interval_hari');

            if ($interval) {
                $kunjungan->tanggal_kembali = Carbon::parse($kunjungan->tanggal_kunjungan)->addDays((int) $interval);
            }
        }
    }

    /**
     * Setelah disimpan:
     * 1) tutup jadwal "menunggu" milik peserta ini (datang tepat waktu atau terlambat),
     * 2) buat jadwal kontrol baru jika kunjungan ini punya tanggal kembali.
     */
    public function created(Kunjungan $kunjungan): void
    {
        DB::transaction(function () use ($kunjungan) {
            $jadwalLama = JadwalKontrol::where('peserta_id', $kunjungan->peserta_id)
                ->where('status', JadwalKontrol::STATUS_MENUNGGU)
                ->where('kunjungan_asal_id', '!=', $kunjungan->id)
                ->orderByDesc('tanggal_jadwal')
                ->first();

            if ($jadwalLama) {
                $batas = $jadwalLama->tanggal_jadwal->copy()->addDays(self::TOLERANSI_HARI);
                $terlambat = $kunjungan->tanggal_kunjungan->copy()->startOfDay()->gt($batas->startOfDay());

                $jadwalLama->update([
                    'status' => $terlambat ? JadwalKontrol::STATUS_TERLAMBAT : JadwalKontrol::STATUS_DATANG,
                    'kunjungan_realisasi_id' => $kunjungan->id,
                ]);
            }

            if ($kunjungan->tanggal_kembali) {
                JadwalKontrol::create([
                    'peserta_id' => $kunjungan->peserta_id,
                    'kunjungan_asal_id' => $kunjungan->id,
                    'tanggal_jadwal' => $kunjungan->tanggal_kembali,
                    'status' => JadwalKontrol::STATUS_MENUNGGU,
                ]);
            }
        });
    }
}
