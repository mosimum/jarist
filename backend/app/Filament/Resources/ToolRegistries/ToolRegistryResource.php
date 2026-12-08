<?php

namespace App\Filament\Resources\ToolRegistries;

use App\Filament\Resources\ToolRegistries\Pages\CreateToolRegistry;
use App\Filament\Resources\ToolRegistries\Pages\EditToolRegistry;
use App\Filament\Resources\ToolRegistries\Pages\ListToolRegistries;
use App\Filament\Resources\ToolRegistries\Schemas\ToolRegistryForm;
use App\Filament\Resources\ToolRegistries\Tables\ToolRegistriesTable;
use App\Models\ToolRegistry;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ToolRegistryResource extends Resource
{
    protected static ?string $model = ToolRegistry::class;
    protected static string|\UnitEnum|null $navigationGroup = 'ایجنت';

    protected static ?string $modelLabel = 'ابزار';

    protected static ?string $pluralModelLabel = 'ابزارها';


    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return ToolRegistryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ToolRegistriesTable::configure($table);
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
            'index' => ListToolRegistries::route('/'),
            'create' => CreateToolRegistry::route('/create'),
            'edit' => EditToolRegistry::route('/{record}/edit'),
        ];
    }
}
