<?php

namespace App\Filament\Resources\CareIncidents;

use App\Filament\Resources\CareIncidents\Pages\CreateCareIncident;
use App\Filament\Resources\CareIncidents\Pages\EditCareIncident;
use App\Filament\Resources\CareIncidents\Pages\ListCareIncidents;
use App\Filament\Resources\CareIncidents\Schemas\CareIncidentForm;
use App\Filament\Resources\CareIncidents\Tables\CareIncidentsTable;
use App\Models\CareIncident;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CareIncidentResource extends Resource
{
    protected static ?string $model = CareIncident::class;
    protected static string|\UnitEnum|null $navigationGroup = 'ابزارها';

    protected static ?string $modelLabel = 'رخداد';

    protected static ?string $pluralModelLabel = 'رخدادها';


    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return CareIncidentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CareIncidentsTable::configure($table);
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
            'index' => ListCareIncidents::route('/'),
            'create' => CreateCareIncident::route('/create'),
            'edit' => EditCareIncident::route('/{record}/edit'),
        ];
    }
}
