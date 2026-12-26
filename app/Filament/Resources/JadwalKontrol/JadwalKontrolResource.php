<?php

namespace App\Filament\Resources\JadwalKontrol;

use App\Filament\Resources\JadwalKontrol\Pages\ListJadwalKontrol;
use App\Filament\Resources\JadwalKontrol\Tables\JadwalKontrolTable;
use App\Models\JadwalKontrol;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use UnitEnum;

class JadwalKontrolResource extends Resource
{
    protected static ?string $model = JadwalKontrol::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static string|UnitEnum|null $navigationGroup = 'Pelayanan';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'jadwal kontrol';

    protected static ?string $pluralModelLabel = 'Jadwal Kontrol';

    protected static ?string $navigationLabel = 'Jadwal Kontrol';

    /** Jadwal dibuat otomatis saat kunjungan disimpan, jadi tidak dibuat manual. */
    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $jumlah = JadwalKontrol::where('status', JadwalKontrol::STATUS_MENUNGGU)
            ->whereDate('tanggal_jadwal', '<', today())->count();

        return $jumlah > 0 ? (string) $jumlah : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function table(Table $table): Table
    {
        return JadwalKontrolTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJadwalKontrol::route('/'),
        ];
    }
}
