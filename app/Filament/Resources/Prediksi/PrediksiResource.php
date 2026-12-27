<?php

namespace App\Filament\Resources\Prediksi;

use App\Filament\Resources\Prediksi\Pages\ListPrediksi;
use App\Filament\Resources\Prediksi\Tables\PrediksiTable;
use App\Models\JadwalKontrol;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PrediksiResource extends Resource
{
    protected static ?string $model = JadwalKontrol::class;

    protected static ?string $slug = 'prediksi-kunjungan-ulang';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static string|UnitEnum|null $navigationGroup = 'Analisis';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'prediksi';

    protected static ?string $pluralModelLabel = 'Prediksi Kunjungan Ulang';

    protected static ?string $navigationLabel = 'Prediksi Kunjungan Ulang';

    public static function canCreate(): bool
    {
        return false;
    }

    /** Yang diprediksi hanya jadwal yang masih menunggu kedatangan peserta. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('status', JadwalKontrol::STATUS_MENUNGGU)
            ->with(['peserta', 'kunjunganAsal.metode', 'kunjunganAsal.peserta']);
    }

    public static function table(Table $table): Table
    {
        return PrediksiTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPrediksi::route('/'),
        ];
    }
}
