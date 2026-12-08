<?php

namespace App\Filament\Resources\ModelUsages;

use App\Filament\Resources\ModelUsages\Pages\CreateModelUsage;
use App\Filament\Resources\ModelUsages\Pages\EditModelUsage;
use App\Filament\Resources\ModelUsages\Pages\ListModelUsages;
use App\Filament\Resources\ModelUsages\Schemas\ModelUsageForm;
use App\Filament\Resources\ModelUsages\Tables\ModelUsagesTable;
use App\Models\ModelUsage;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ModelUsageResource extends Resource
{
    protected static ?string $model = ModelUsage::class;
    protected static string|\UnitEnum|null $navigationGroup = 'ایجنت';

    protected static ?string $modelLabel = 'مصرف مدل';

    protected static ?string $pluralModelLabel = 'مصرف مدل';


    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return ModelUsageForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ModelUsagesTable::configure($table);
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
            'index' => ListModelUsages::route('/'),
            'create' => CreateModelUsage::route('/create'),
            'edit' => EditModelUsage::route('/{record}/edit'),
        ];
    }
}
