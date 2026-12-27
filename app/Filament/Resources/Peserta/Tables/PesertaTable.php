<?php

namespace App\Filament\Resources\Peserta\Tables;

use App\Filament\Resources\Peserta\RelationManagers\DokumenRelationManager;
use App\Filament\Resources\Peserta\RelationManagers\KunjunganRelationManager;
use App\Models\Peserta;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class PesertaTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode_peserta')->label('Kode')->searchable()->sortable(),
                TextColumn::make('nama')->label('Nama')->searchable()->sortable(),
                TextColumn::make('umur')->label('Umur')->suffix(' th')->placeholder('-'),
                TextColumn::make('wilayah')->label('Wilayah')->searchable()->placeholder('-'),
                TextColumn::make('no_hp')->label('No. HP')->placeholder('-'),
                TextColumn::make('kunjungan_count')->label('Kunjungan')->counts('kunjungan')->sortable(),
            ])
            ->defaultSort('kode_peserta')
            ->filters([
                SelectFilter::make('wilayah')->options(fn () => Peserta::query()
                    ->whereNotNull('wilayah')->distinct()->orderBy('wilayah')->pluck('wilayah', 'wilayah')->all()),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('cetak_riwayat')
                    ->label('Cetak riwayat')
                    ->icon('heroicon-o-printer')
                    ->url(fn (Peserta $record) => route('cetak.riwayat', $record))
                    ->openUrlInNewTab(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            KunjunganRelationManager::class,
            DokumenRelationManager::class,
        ];
    }
}
