<?php

namespace App\Filament\Resources\SeoFindings;

use App\Filament\Resources\SeoFindings\Pages\CreateSeoFinding;
use App\Filament\Resources\SeoFindings\Pages\EditSeoFinding;
use App\Filament\Resources\SeoFindings\Pages\ListSeoFindings;
use App\Filament\Resources\SeoFindings\Schemas\SeoFindingForm;
use App\Filament\Resources\SeoFindings\Tables\SeoFindingsTable;
use App\Models\SeoFinding;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class SeoFindingResource extends Resource
{
    protected static ?string $model = SeoFinding::class;
    protected static string|\UnitEnum|null $navigationGroup = 'ابزارها';

    protected static ?string $modelLabel = 'یافتهٔ سئو';

    protected static ?string $pluralModelLabel = 'یافته‌های سئو';


    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return SeoFindingForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SeoFindingsTable::configure($table);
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
            'index' => ListSeoFindings::route('/'),
            'create' => CreateSeoFinding::route('/create'),
            'edit' => EditSeoFinding::route('/{record}/edit'),
        ];
    }
}
