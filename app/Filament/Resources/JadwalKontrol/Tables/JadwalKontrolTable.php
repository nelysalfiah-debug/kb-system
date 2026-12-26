<?php

namespace App\Filament\Resources\JadwalKontrol\Tables;

use App\Models\JadwalKontrol;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class JadwalKontrolTable
{
    private static function lewatJadwal(JadwalKontrol $record): bool
    {
        return $record->status === JadwalKontrol::STATUS_MENUNGGU && $record->tanggal_jadwal->lt(today());
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tanggal_jadwal')->label('Tanggal jadwal')->date('d M Y')->sortable(),
                TextColumn::make('peserta.nama')->label('Peserta')->searchable(),
                TextColumn::make('peserta.no_hp')->label('No. HP')->placeholder('-'),
                TextColumn::make('kunjunganAsal.metode.nama')->label('Metode')->badge()->placeholder('-'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state, JadwalKontrol $record) => static::lewatJadwal($record)
                        ? 'Lewat jadwal'
                        : ucfirst($state))
                    ->color(fn (string $state, JadwalKontrol $record): string => match (true) {
                        $state === 'datang' => 'success',
                        $state === 'terlambat' => 'warning',
                        $state === 'batal' => 'gray',
                        static::lewatJadwal($record) => 'danger',
                        default => 'info',
                    }),
                TextColumn::make('pengingat_dikirim')->label('Diingatkan')->dateTime('d M H:i')->placeholder('Belum'),
            ])
            ->defaultSort('tanggal_jadwal')
            ->filters([
                SelectFilter::make('status')->options([
                    'menunggu' => 'Menunggu',
                    'datang' => 'Datang',
                    'terlambat' => 'Datang terlambat',
                    'batal' => 'Batal',
                ])->default('menunggu'),
                Filter::make('lewat_jadwal')
                    ->label('Lewat jadwal (belum datang)')
                    ->toggle()
                    ->query(fn (Builder $query) => $query
                        ->where('status', JadwalKontrol::STATUS_MENUNGGU)
                        ->whereDate('tanggal_jadwal', '<', today())),
                Filter::make('tujuh_hari')
                    ->label('7 hari ke depan')
                    ->toggle()
                    ->query(fn (Builder $query) => $query
                        ->where('status', JadwalKontrol::STATUS_MENUNGGU)
                        ->whereBetween('tanggal_jadwal', [today(), today()->addDays(7)])),
            ])
            ->recordActions([
                Action::make('terkirim')
                    ->label('Tandai sudah diingatkan')
                    ->icon('heroicon-o-check')
                    ->requiresConfirmation()
                    ->modalDescription('Catat bahwa peserta sudah diingatkan, misalnya lewat telepon atau SMS.')
                    ->action(fn (JadwalKontrol $record) => $record->update(['pengingat_dikirim' => now()]))
                    ->visible(fn (JadwalKontrol $record) => $record->status === JadwalKontrol::STATUS_MENUNGGU),
                Action::make('batal')
                    ->label('Batalkan')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('Jadwal dibatalkan, misalnya karena peserta berhenti atau pindah.')
                    ->action(fn (JadwalKontrol $record) => $record->update(['status' => JadwalKontrol::STATUS_BATAL]))
                    ->visible(fn (JadwalKontrol $record) => $record->status === JadwalKontrol::STATUS_MENUNGGU),
            ]);
    }
}
