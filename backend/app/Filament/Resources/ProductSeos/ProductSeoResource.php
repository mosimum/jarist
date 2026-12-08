<?php

namespace App\Filament\Resources\ProductSeos;

use App\Filament\Resources\ProductSeos\Pages\CreateProductSeo;
use App\Filament\Resources\ProductSeos\Pages\EditProductSeo;
use App\Filament\Resources\ProductSeos\Pages\ListProductSeos;
use App\Filament\Resources\ProductSeos\Schemas\ProductSeoForm;
use App\Filament\Resources\ProductSeos\Tables\ProductSeosTable;
use App\Models\ProductSeo;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ProductSeoResource extends Resource
{
    protected static ?string $model = ProductSeo::class;
    protected static string|\UnitEnum|null $navigationGroup = 'ابزارها';

    protected static ?string $modelLabel = 'محصول';

    protected static ?string $pluralModelLabel = 'محصولات';


    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return ProductSeoForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProductSeosTable::configure($table);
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
            'index' => ListProductSeos::route('/'),
            'create' => CreateProductSeo::route('/create'),
            'edit' => EditProductSeo::route('/{record}/edit'),
        ];
    }
}
