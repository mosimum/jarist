<?php

namespace App\Filament\Resources\SiteChecks;

use App\Filament\Resources\SiteChecks\Pages\CreateSiteCheck;
use App\Filament\Resources\SiteChecks\Pages\EditSiteCheck;
use App\Filament\Resources\SiteChecks\Pages\ListSiteChecks;
use App\Filament\Resources\SiteChecks\Schemas\SiteCheckForm;
use App\Filament\Resources\SiteChecks\Tables\SiteChecksTable;
use App\Models\SiteCheck;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class SiteCheckResource extends Resource
{
    protected static ?string $model = SiteCheck::class;
    protected static string|\UnitEnum|null $navigationGroup = 'ابزارها';

    protected static ?string $modelLabel = 'بررسی سایت';

    protected static ?string $pluralModelLabel = 'بررسی‌های سایت';


    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return SiteCheckForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SiteChecksTable::configure($table);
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
            'index' => ListSiteChecks::route('/'),
            'create' => CreateSiteCheck::route('/create'),
            'edit' => EditSiteCheck::route('/{record}/edit'),
        ];
    }
}
