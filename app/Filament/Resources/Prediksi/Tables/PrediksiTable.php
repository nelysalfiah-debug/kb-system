<?php

namespace App\Filament\Resources\Prediksi\Tables;

use App\Models\JadwalKontrol;
use App\Services\PrediksiKeterlambatan;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PrediksiTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tanggal_jadwal')->label('Tanggal jadwal')->date('d M Y')->sortable(),
                TextColumn::make('peserta.nama')->label('Peserta')->searchable(),
                TextColumn::make('kunjunganAsal.metode.nama')->label('Metode')->badge()->placeholder('-'),
                TextColumn::make('peluang')
                    ->label('Peluang terlambat')
                    ->state(fn ($record) => PrediksiKeterlambatan::instance()->prediksi($record)['peluang'] ?? null)
                    ->formatStateUsing(fn ($state) => $state === null ? '-' : number_format($state * 100, 1, ',', '.').'%'),
                TextColumn::make('penilaian')
                    ->label('Penilaian')
                    ->badge()
                    ->state(function ($record): string {
                        $p = PrediksiKeterlambatan::instance()->prediksi($record);

                        return match (true) {
                            $p === null => 'Belum bisa dihitung',
                            $p['berisiko'] => 'Berisiko terlambat',
                            default => 'Risiko rendah',
                        };
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Berisiko terlambat' => 'danger',
                        'Risiko rendah' => 'success',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('tanggal_jadwal')
            ->filters([
                Filter::make('berisiko')
                    ->label('Hanya yang berisiko terlambat')
                    ->toggle()
                    ->query(fn (Builder $query) => $query->whereIn('id', PrediksiKeterlambatan::instance()->idBerisiko())),
            ])
            ->recordActions([
                Action::make('hitung')
                    ->label('Hitung')
                    ->icon('heroicon-o-calculator')
                    ->color('info')
                    ->modalHeading('Perhitungan Naive Bayes')
                    ->modalWidth('3xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->modalContent(fn ($record) => view('filament.prediksi.rincian', [
                        'jadwal' => $record,
                        'hasil' => PrediksiKeterlambatan::instance()->prediksi($record),
                        'ringkasan' => PrediksiKeterlambatan::instance()->ringkasan(),
                        'label' => PrediksiKeterlambatan::LABEL_FITUR,
                    ])),
            ]);
    }
}
