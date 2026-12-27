<?php

namespace App\Http\Controllers;

use App\Models\Peserta;
use App\Models\PengaturanPraktik;
use App\Services\LaporanBulanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CetakController
{
    public function riwayat(Peserta $peserta)
    {
        Gate::authorize('view', $peserta);

        $peserta->load(['kunjungan.metode', 'kunjungan.bidan']);

        return view('cetak.riwayat', [
            'peserta' => $peserta,
            'praktik' => PengaturanPraktik::first(),
        ]);
    }

    public function laporan(Request $request, LaporanBulanan $laporan)
    {
        Gate::authorize('viewAny', Peserta::class);

        $data = $request->validate(['bulan' => ['required', 'date_format:Y-m']]);

        return view('cetak.laporan', [
            'laporan' => $laporan->susun($data['bulan']),
            'praktik' => PengaturanPraktik::first(),
        ]);
    }
}
