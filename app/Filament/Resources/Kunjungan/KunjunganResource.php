<?php

namespace App\Filament\Resources\Kunjungan;

use App\Filament\Resources\Kunjungan\Pages\CreateKunjungan;
use App\Filament\Resources\Kunjungan\Pages\EditKunjungan;
use App\Filament\Resources\Kunjungan\Pages\ListKunjungan;
use App\Filament\Resources\Kunjungan\Schemas\KunjunganForm;
use App\Filament\Resources\Kunjungan\Tables\KunjunganTable;
use App\Models\Kunjungan;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class KunjunganResource extends Resource
{
    protected static ?string $model = Kunjungan::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string|UnitEnum|null $navigationGroup = 'Pelayanan';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'kunjungan';

    protected static ?string $pluralModelLabel = 'Kunjungan';

    protected static ?string $navigationLabel = 'Kunjungan';

    public static function form(Schema $schema): Schema
    {
        return KunjunganForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return KunjunganTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKunjungan::route('/'),
            'create' => CreateKunjungan::route('/create'),
            'edit' => EditKunjungan::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
