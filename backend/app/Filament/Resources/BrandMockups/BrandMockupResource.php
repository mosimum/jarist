<?php

namespace App\Filament\Resources\BrandMockups;

use App\Filament\Resources\BrandMockups\Pages\CreateBrandMockup;
use App\Filament\Resources\BrandMockups\Pages\EditBrandMockup;
use App\Filament\Resources\BrandMockups\Pages\ListBrandMockups;
use App\Models\BrandMockup;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;

class BrandMockupResource extends Resource
{
    protected static ?string $model = BrandMockup::class;

    protected static ?string $modelLabel = 'موکاپ برند';

    protected static ?string $pluralModelLabel = 'موکاپ‌های برند';

    protected static string|\UnitEnum|null $navigationGroup = 'برندینگ';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('نام موکاپ')->required(),
            FileUpload::make('base_path')
                ->label('تصویر پایهٔ ست اداری')
                ->disk('public')
                ->directory('brand-mockups')
                ->image()
                ->required(),
            KeyValue::make('logo_box')
                ->label('مختصات جای لوگو')
                ->keyLabel('کلید')
                ->valueLabel('مقدار')
                ->helperText('مثلاً x=120، y=180، width=220، height=80 (بر حسب پیکسل تصویر)'),
            KeyValue::make('meta')
                ->label('تنظیمات رنگ / بوم'),
            Toggle::make('is_active')->label('فعال')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            ImageColumn::make('base_path')->label('تصویر')->disk('public')->height(50),
            TextColumn::make('name')->label('نام')->searchable(),
            IconColumn::make('is_active')->label('فعال')->boolean(),
            TextColumn::make('created_at')->label('تاریخ')->dateTime()->sortable(),
        ])->recordActions([
            EditAction::make(),
            DeleteAction::make(),
        ])->bulkActions([
            BulkActionGroup::make([DeleteBulkAction::make()]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBrandMockups::route('/'),
            'create' => CreateBrandMockup::route('/create'),
            'edit' => EditBrandMockup::route('/{record}/edit'),
        ];
    }
}
