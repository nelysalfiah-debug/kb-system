<?php

namespace App\Filament\Widgets;

use App\Models\Kunjungan;
use Filament\Widgets\ChartWidget;

class GrafikKunjunganWidget extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Kunjungan 12 bulan terakhir';

    protected ?string $maxHeight = '260px';

    protected function getData(): array
    {
        $awal = now()->startOfMonth()->subMonthsNoOverflow(11);

        // Dikelompokkan di PHP agar sama hasilnya di MySQL dan SQLite.
        $jumlah = Kunjungan::whereDate('tanggal_kunjungan', '>=', $awal->toDateString())
            ->whereDate('tanggal_kunjungan', '<=', today()->toDateString())
            ->get(['tanggal_kunjungan'])
            ->countBy(fn ($k) => $k->tanggal_kunjungan->format('Y-m'));

        $bulan = collect(range(0, 11))->map(fn ($i) => $awal->copy()->addMonthsNoOverflow($i));

        return [
            'datasets' => [[
                'label' => 'Kunjungan',
                'data' => $bulan->map(fn ($b) => $jumlah->get($b->format('Y-m'), 0))->all(),
                'backgroundColor' => '#0d9488',
                'borderColor' => '#0d9488',
            ]],
            'labels' => $bulan->map(fn ($b) => $b->translatedFormat('M y'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
