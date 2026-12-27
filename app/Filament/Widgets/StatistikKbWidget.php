<?php

namespace App\Filament\Widgets;

use App\Models\JadwalKontrol;
use App\Models\Kunjungan;
use App\Models\Peserta;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatistikKbWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $menunggu = JadwalKontrol::where('status', JadwalKontrol::STATUS_MENUNGGU);

        return [
            Stat::make('Peserta KB', Peserta::count())
                ->description('Peserta terdaftar'),
            Stat::make('Kunjungan bulan ini', Kunjungan::whereMonth('tanggal_kunjungan', now()->month)
                ->whereYear('tanggal_kunjungan', now()->year)->count())
                ->description(now()->translatedFormat('F Y')),
            Stat::make('Jadwal 7 hari ke depan', (clone $menunggu)
                ->whereBetween('tanggal_jadwal', [today(), today()->addDays(7)])->count())
                ->description('Menunggu kedatangan')
                ->color('info'),
            Stat::make('Lewat jadwal', (clone $menunggu)->whereDate('tanggal_jadwal', '<', today())->count())
                ->description('Belum datang')
                ->color('danger'),
        ];
    }
}
