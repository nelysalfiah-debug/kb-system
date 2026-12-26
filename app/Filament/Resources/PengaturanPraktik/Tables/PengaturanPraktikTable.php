<?php

namespace App\Filament\Resources\PengaturanPraktik\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PengaturanPraktikTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama_praktik')->label('Nama praktik'),
                TextColumn::make('kode_faskes')->label('Kode faskes')->placeholder('-'),
                TextColumn::make('kota')->label('Kota')->placeholder('-'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
