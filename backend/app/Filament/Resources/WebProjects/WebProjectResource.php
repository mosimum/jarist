<?php

namespace App\Filament\Resources\WebProjects;

use App\Filament\Resources\WebProjects\Pages\CreateWebProject;
use App\Filament\Resources\WebProjects\Pages\EditWebProject;
use App\Filament\Resources\WebProjects\Pages\ListWebProjects;
use App\Filament\Resources\WebProjects\Schemas\WebProjectForm;
use App\Filament\Resources\WebProjects\Tables\WebProjectsTable;
use App\Models\WebProject;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class WebProjectResource extends Resource
{
    protected static ?string $model = WebProject::class;
    protected static string|\UnitEnum|null $navigationGroup = 'ابزارها';

    protected static ?string $modelLabel = 'پروژهٔ طراحی';

    protected static ?string $pluralModelLabel = 'طراحی سایت';


    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return WebProjectForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WebProjectsTable::configure($table);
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
            'index' => ListWebProjects::route('/'),
            'create' => CreateWebProject::route('/create'),
            'edit' => EditWebProject::route('/{record}/edit'),
        ];
    }
}
