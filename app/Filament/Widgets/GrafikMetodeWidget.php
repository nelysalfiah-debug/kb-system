<?php

namespace App\Filament\Widgets;

use App\Models\Kunjungan;
use Filament\Widgets\ChartWidget;

class GrafikMetodeWidget extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Metode KB tahun ini';

    protected ?string $maxHeight = '260px';

    protected function getData(): array
    {
        $jumlah = Kunjungan::with('metode')
            ->whereYear('tanggal_kunjungan', now()->year)
            ->get()
            ->countBy(fn ($k) => $k->metode?->nama ?? 'Tidak dicatat')
            ->sortDesc();

        return [
            'datasets' => [[
                'data' => $jumlah->values()->all(),
                'backgroundColor' => ['#0d9488', '#2563eb', '#d97706', '#db2777', '#7c3aed', '#64748b', '#65a30d'],
            ]],
            'labels' => $jumlah->keys()->all(),
        ];
    }

    protected function getOptions(): array
    {
        return ['scales' => ['x' => ['display' => false], 'y' => ['display' => false]]];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
