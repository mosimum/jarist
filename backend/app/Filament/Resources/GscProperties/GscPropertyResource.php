<?php

namespace App\Filament\Resources\GscProperties;

use App\Filament\Resources\GscProperties\Pages\CreateGscProperty;
use App\Filament\Resources\GscProperties\Pages\EditGscProperty;
use App\Filament\Resources\GscProperties\Pages\ListGscProperties;
use App\Filament\Resources\GscProperties\Schemas\GscPropertyForm;
use App\Filament\Resources\GscProperties\Tables\GscPropertiesTable;
use App\Models\GscProperty;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class GscPropertyResource extends Resource
{
    protected static ?string $model = GscProperty::class;
    protected static string|\UnitEnum|null $navigationGroup = 'ابزارها';

    protected static ?string $modelLabel = 'Search Console';

    protected static ?string $pluralModelLabel = 'Search Console';


    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return GscPropertyForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return GscPropertiesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGscProperties::route('/'),
            'create' => CreateGscProperty::route('/create'),
            'edit' => EditGscProperty::route('/{record}/edit'),
        ];
    }
}
