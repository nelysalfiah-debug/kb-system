<?php

namespace App\Filament\Resources\MetodeKb;

use App\Filament\Resources\MetodeKb\Pages\ManageMetodeKb;
use App\Filament\Resources\MetodeKb\Schemas\MetodeKbForm;
use App\Filament\Resources\MetodeKb\Tables\MetodeKbTable;
use App\Models\MetodeKb;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class MetodeKbResource extends Resource
{
    protected static ?string $model = MetodeKb::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';

    protected static string|UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?string $modelLabel = 'metode KB';

    protected static ?string $pluralModelLabel = 'Metode KB';

    protected static ?string $navigationLabel = 'Metode KB';

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return MetodeKbForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MetodeKbTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageMetodeKb::route('/'),
        ];
    }
}
