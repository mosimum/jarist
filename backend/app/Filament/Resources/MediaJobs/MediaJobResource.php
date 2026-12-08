<?php

namespace App\Filament\Resources\MediaJobs;

use App\Filament\Resources\MediaJobs\Pages\CreateMediaJob;
use App\Filament\Resources\MediaJobs\Pages\EditMediaJob;
use App\Filament\Resources\MediaJobs\Pages\ListMediaJobs;
use App\Filament\Resources\MediaJobs\Schemas\MediaJobForm;
use App\Filament\Resources\MediaJobs\Tables\MediaJobsTable;
use App\Models\MediaJob;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class MediaJobResource extends Resource
{
    protected static ?string $model = MediaJob::class;
    protected static string|\UnitEnum|null $navigationGroup = 'رسانه';

    protected static ?string $modelLabel = 'جاب رسانه';

    protected static ?string $pluralModelLabel = 'جاب‌های رسانه';


    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return MediaJobForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MediaJobsTable::configure($table);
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
            'index' => ListMediaJobs::route('/'),
            'create' => CreateMediaJob::route('/create'),
            'edit' => EditMediaJob::route('/{record}/edit'),
        ];
    }
}
