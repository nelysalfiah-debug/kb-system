<?php

namespace App\Filament\Resources\Peserta;

use App\Filament\Resources\Peserta\Pages\CreatePeserta;
use App\Filament\Resources\Peserta\Pages\EditPeserta;
use App\Filament\Resources\Peserta\Pages\ListPeserta;
use App\Filament\Resources\Peserta\RelationManagers\DokumenRelationManager;
use App\Filament\Resources\Peserta\RelationManagers\KunjunganRelationManager;
use App\Filament\Resources\Peserta\Schemas\PesertaForm;
use App\Filament\Resources\Peserta\Tables\PesertaTable;
use App\Models\Peserta;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class PesertaResource extends Resource
{
    protected static ?string $model = Peserta::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static string|UnitEnum|null $navigationGroup = 'Pelayanan';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'peserta';

    protected static ?string $pluralModelLabel = 'Peserta KB';

    protected static ?string $navigationLabel = 'Peserta KB';

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return PesertaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PesertaTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            KunjunganRelationManager::class,
            DokumenRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPeserta::route('/'),
            'create' => CreatePeserta::route('/create'),
            'edit' => EditPeserta::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
