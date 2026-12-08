<?php

namespace App\Filament\Resources\MetaChanges;

use App\Filament\Resources\MetaChanges\Pages\CreateMetaChange;
use App\Filament\Resources\MetaChanges\Pages\EditMetaChange;
use App\Filament\Resources\MetaChanges\Pages\ListMetaChanges;
use App\Filament\Resources\MetaChanges\Schemas\MetaChangeForm;
use App\Filament\Resources\MetaChanges\Tables\MetaChangesTable;
use App\Models\MetaChange;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class MetaChangeResource extends Resource
{
    protected static ?string $model = MetaChange::class;
    protected static string|\UnitEnum|null $navigationGroup = 'ابزارها';

    protected static ?string $modelLabel = 'تغییر متا';

    protected static ?string $pluralModelLabel = 'تغییرات متا';


    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return MetaChangeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MetaChangesTable::configure($table);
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
            'index' => ListMetaChanges::route('/'),
            'create' => CreateMetaChange::route('/create'),
            'edit' => EditMetaChange::route('/{record}/edit'),
        ];
    }
}
