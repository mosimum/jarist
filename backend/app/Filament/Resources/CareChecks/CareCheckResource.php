<?php

namespace App\Filament\Resources\CareChecks;

use App\Filament\Resources\CareChecks\Pages\CreateCareCheck;
use App\Filament\Resources\CareChecks\Pages\EditCareCheck;
use App\Filament\Resources\CareChecks\Pages\ListCareChecks;
use App\Filament\Resources\CareChecks\Schemas\CareCheckForm;
use App\Filament\Resources\CareChecks\Tables\CareChecksTable;
use App\Models\CareCheck;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CareCheckResource extends Resource
{
    protected static ?string $model = CareCheck::class;
    protected static string|\UnitEnum|null $navigationGroup = 'ابزارها';

    protected static ?string $modelLabel = 'پایش';

    protected static ?string $pluralModelLabel = 'پایش‌ها';


    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return CareCheckForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CareChecksTable::configure($table);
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
            'index' => ListCareChecks::route('/'),
            'create' => CreateCareCheck::route('/create'),
            'edit' => EditCareCheck::route('/{record}/edit'),
        ];
    }
}
