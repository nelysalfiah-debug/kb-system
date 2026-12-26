<?php

namespace App\Filament\Resources\Peserta\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Riwayat kunjungan peserta (hanya baca). Kunjungan baru dicatat di menu Kunjungan. */
class KunjunganRelationManager extends RelationManager
{
    protected static string $relationship = 'kunjungan';

    protected static ?string $title = 'Riwayat Kunjungan';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('tanggal_kunjungan')
            ->columns([
                TextColumn::make('tanggal_kunjungan')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('metode.nama')->label('Metode')->badge()->placeholder('-'),
                TextColumn::make('bb')->label('BB')->suffix(' kg')->placeholder('-'),
                TextColumn::make('tekanan_darah')->label('Tekanan darah')->placeholder('-'),
                TextColumn::make('tanggal_kembali')->label('Tanggal kembali')->date('d M Y')->placeholder('-'),
                TextColumn::make('bidan.name')->label('Bidan')->placeholder('-'),
            ])
            ->defaultSort('tanggal_kunjungan', 'desc');
    }
}
