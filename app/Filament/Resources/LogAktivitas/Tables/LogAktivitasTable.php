<?php

namespace App\Filament\Resources\LogAktivitas\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class LogAktivitasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('waktu')->label('Waktu')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('user.name')->label('Pengguna')->placeholder('-'),
                TextColumn::make('aksi')->label('Aksi')->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'tambah' => 'success',
                        'ubah' => 'warning',
                        'hapus' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('tabel')->label('Tabel')->searchable(),
                TextColumn::make('record_id')->label('ID data')->placeholder('-'),
            ])
            ->defaultSort('waktu', 'desc')
            ->filters([
                SelectFilter::make('aksi')->options(['tambah' => 'Tambah', 'ubah' => 'Ubah', 'hapus' => 'Hapus']),
                SelectFilter::make('tabel')->options(['peserta' => 'peserta', 'kunjungan' => 'kunjungan']),
            ]);
    }
}
