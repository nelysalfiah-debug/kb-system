<?php

namespace App\Filament\Resources\MetodeKb\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MetodeKbTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')->label('Metode')->searchable()->sortable(),
                TextColumn::make('kategori')->label('Kategori')->badge(),
                TextColumn::make('kode_kartu')->label('Kode kartu')->placeholder('-'),
                TextColumn::make('interval_hari')->label('Interval (hari)')->placeholder('-'),
            ])
            ->defaultSort('nama')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
