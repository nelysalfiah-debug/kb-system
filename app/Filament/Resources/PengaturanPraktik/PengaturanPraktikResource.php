<?php

namespace App\Filament\Resources\PengaturanPraktik;

use App\Filament\Resources\PengaturanPraktik\Pages\ManagePengaturanPraktik;
use App\Filament\Resources\PengaturanPraktik\Schemas\PengaturanPraktikForm;
use App\Filament\Resources\PengaturanPraktik\Tables\PengaturanPraktikTable;
use App\Models\PengaturanPraktik;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class PengaturanPraktikResource extends Resource
{
    protected static ?string $model = PengaturanPraktik::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string|UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?string $modelLabel = 'pengaturan praktik';

    protected static ?string $pluralModelLabel = 'Pengaturan Praktik';

    protected static ?string $navigationLabel = 'Pengaturan Praktik';

    protected static ?string $recordTitleAttribute = 'nama_praktik';

    public static function form(Schema $schema): Schema
    {
        return PengaturanPraktikForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PengaturanPraktikTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePengaturanPraktik::route('/'),
        ];
    }
}
