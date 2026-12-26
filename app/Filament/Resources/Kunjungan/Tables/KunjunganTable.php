<?php

namespace App\Filament\Resources\Kunjungan\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class KunjunganTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tanggal_kunjungan')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('peserta.nama')->label('Peserta')->searchable(),
                TextColumn::make('metode.nama')->label('Metode')->badge()->placeholder('-'),
                TextColumn::make('bb')->label('BB')->suffix(' kg')->placeholder('-'),
                TextColumn::make('tekanan_darah')->label('Tekanan darah')->placeholder('-'),
                TextColumn::make('tanggal_kembali')->label('Kembali')->date('d M Y')->placeholder('-'),
                TextColumn::make('jadwalBerikutnya.status')->label('Jadwal')->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'datang' => 'success',
                        'terlambat' => 'warning',
                        'batal' => 'gray',
                        default => 'info',
                    })
                    ->placeholder('-'),
                TextColumn::make('bidan.name')->label('Bidan')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('pencatat.name')->label('Dicatat oleh')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('tanggal_kunjungan', 'desc')
            ->filters([
                SelectFilter::make('metode_kb_id')->label('Metode')->relationship('metode', 'nama'),
                Filter::make('bulan_ini')
                    ->label('Bulan ini')
                    ->toggle()
                    ->query(fn (Builder $query) => $query
                        ->whereMonth('tanggal_kunjungan', now()->month)
                        ->whereYear('tanggal_kunjungan', now()->year)),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
