<?php

namespace App\Filament\Resources\BrandMockupTemplates;

use App\Filament\Resources\BrandMockupTemplates\Pages\CreateBrandMockupTemplate;
use App\Filament\Resources\BrandMockupTemplates\Pages\EditBrandMockupTemplate;
use App\Filament\Resources\BrandMockupTemplates\Pages\ListBrandMockupTemplates;
use App\Models\BrandMockupTemplate;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BrandMockupTemplateResource extends Resource
{
    protected static ?string $model = BrandMockupTemplate::class;

    protected static ?string $modelLabel = 'قالب موکاپ';

    protected static ?string $pluralModelLabel = 'قالب‌های موکاپ';

    protected static string|\UnitEnum|null $navigationGroup = 'برندینگ';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('نام قالب')->required(),
            Select::make('type')
                ->label('نوع')
                ->options([
                    'card' => 'کارت ویزیت',
                    'stationery' => 'ست اداری',
                    'cup' => 'لیوان',
                    'flag' => 'پرچم',
                    'tote' => 'ساک / بسته',
                    'sign' => 'تابلو',
                ])
                ->required(),
            FileUpload::make('base_path')
                ->label('عکس پایه (واقعی)')
                ->disk('public')
                ->directory('brand-mockups/base')
                ->image()
                ->required(),
            Textarea::make('corners')
                ->label('چهار گوشهٔ سطح لوگو')
                ->helperText('آرایهٔ JSON: [[x1,y1],[x2,y2],[x3,y3],[x4,y4]] به ترتیب بالا-چپ، بالا-راست، پایین-راست، پایین-چپ (پیکسل عکس).')
                ->rows(3)
                ->required()
                ->formatStateUsing(fn ($state) => is_array($state) ? json_encode($state, JSON_UNESCAPED_UNICODE) : $state)
                ->dehydrateStateUsing(fn ($state) => is_string($state) ? json_decode($state, true) : $state),
            Select::make('blend_mode')
                ->label('حالت ترکیب')
                ->options(['multiply' => 'Multiply (طبیعی‌تر)', 'normal' => 'Normal'])
                ->default('multiply'),
            TextInput::make('opacity')->label('شفافیت (%)')->numeric()->minValue(10)->maxValue(100)->default(95),
            Toggle::make('is_active')->label('فعال')->default(true),
            TextInput::make('sort')->label('ترتیب')->numeric()->default(0),
            TextInput::make('source_url')->label('منبع عکس')->url(),
            TextInput::make('license')->label('لایسنس'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            ImageColumn::make('base_path')->label('عکس')->disk('public')->height(60),
            TextColumn::make('name')->label('نام')->searchable(),
            TextColumn::make('type')->label('نوع'),
            IconColumn::make('is_active')->label('فعال')->boolean(),
            TextColumn::make('sort')->label('ترتیب')->sortable(),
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
            'index' => ListBrandMockupTemplates::route('/'),
            'create' => CreateBrandMockupTemplate::route('/create'),
            'edit' => EditBrandMockupTemplate::route('/{record}/edit'),
        ];
    }
}
