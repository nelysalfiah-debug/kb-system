<?php

namespace App\Filament\Widgets;

use App\Models\JadwalKontrol;
use App\Models\Kunjungan;
use App\Models\Peserta;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatistikKbWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $menunggu = JadwalKontrol::where('status', JadwalKontrol::STATUS_MENUNGGU);
        $bulanIni = Kunjungan::whereYear('tanggal_kunjungan', now()->year)
            ->whereMonth('tanggal_kunjungan', now()->month)->count();

        return [
            Stat::make('Peserta KB', Peserta::count())
                ->description('Peserta terdaftar')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('primary'),
            Stat::make('Kunjungan bulan ini', $bulanIni)
                ->description(now()->translatedFormat('F Y'))
                ->descriptionIcon('heroicon-m-clipboard-document-check')
                ->color('success'),
            Stat::make('Jadwal 7 hari ke depan', (clone $menunggu)
                ->whereDate('tanggal_jadwal', '>=', today())
                ->whereDate('tanggal_jadwal', '<=', today()->addDays(7))->count())
                ->description('Menunggu kedatangan')
                ->descriptionIcon('heroicon-m-calendar-days')
                ->color('info'),
            Stat::make('Lewat jadwal', (clone $menunggu)->whereDate('tanggal_jadwal', '<', today())->count())
                ->description('Belum tercatat datang')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color('danger'),
        ];
    }
}
