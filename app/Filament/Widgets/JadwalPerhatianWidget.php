<?php

namespace App\Filament\Widgets;

use App\Models\JadwalKontrol;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class JadwalPerhatianWidget extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Jadwal yang perlu diperhatikan')
            ->description('Sudah lewat atau jatuh tempo dalam 7 hari, dan belum tercatat datang.')
            ->query(
                JadwalKontrol::query()
                    ->with(['peserta', 'kunjunganAsal.metode'])
                    ->whereHas('peserta')
                    ->whereHas('kunjunganAsal')
                    ->where('status', JadwalKontrol::STATUS_MENUNGGU)
                    ->whereDate('tanggal_jadwal', '<=', today()->addDays(7))
            )
            ->defaultSort('tanggal_jadwal', 'desc')
            ->columns([
                TextColumn::make('peserta.nama')->label('Peserta'),
                TextColumn::make('peserta.no_hp')->label('No. HP')->placeholder('-'),
                TextColumn::make('kunjunganAsal.metode.nama')->label('Metode')->placeholder('-'),
                TextColumn::make('tanggal_jadwal')->label('Jadwal kembali')->date('d-m-Y')->sortable(),
                TextColumn::make('keadaan')
                    ->label('Keadaan')
                    ->badge()
                    ->state(fn (JadwalKontrol $record) => $record->tanggal_jadwal->lt(today()) ? 'Lewat jadwal' : 'Segera')
                    ->color(fn (string $state) => $state === 'Lewat jadwal' ? 'danger' : 'info'),
            ])
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->emptyStateHeading('Tidak ada jadwal yang perlu diperhatikan');
    }
}
