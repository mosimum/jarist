<?php

namespace App\Filament\Resources\BrandKits;

use App\Filament\Resources\BrandKits\Pages\CreateBrandKit;
use App\Filament\Resources\BrandKits\Pages\EditBrandKit;
use App\Filament\Resources\BrandKits\Pages\ListBrandKits;
use App\Filament\Resources\BrandKits\Schemas\BrandKitForm;
use App\Filament\Resources\BrandKits\Tables\BrandKitsTable;
use App\Models\BrandKit;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class BrandKitResource extends Resource
{
    protected static ?string $model = BrandKit::class;
    protected static string|\UnitEnum|null $navigationGroup = 'ابزارها';

    protected static ?string $modelLabel = 'کیت برند';

    protected static ?string $pluralModelLabel = 'کیت‌های برند';


    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return BrandKitForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BrandKitsTable::configure($table);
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
            'index' => ListBrandKits::route('/'),
            'create' => CreateBrandKit::route('/create'),
            'edit' => EditBrandKit::route('/{record}/edit'),
        ];
    }
}
