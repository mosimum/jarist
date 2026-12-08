<?php

namespace App\Filament\Resources\WorkflowRuns;

use App\Filament\Resources\WorkflowRuns\Pages\CreateWorkflowRun;
use App\Filament\Resources\WorkflowRuns\Pages\EditWorkflowRun;
use App\Filament\Resources\WorkflowRuns\Pages\ListWorkflowRuns;
use App\Filament\Resources\WorkflowRuns\Schemas\WorkflowRunForm;
use App\Filament\Resources\WorkflowRuns\Tables\WorkflowRunsTable;
use App\Models\WorkflowRun;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class WorkflowRunResource extends Resource
{
    protected static ?string $model = WorkflowRun::class;
    protected static string|\UnitEnum|null $navigationGroup = 'ابزارها';

    protected static ?string $modelLabel = 'اجرای ورک‌فلو';

    protected static ?string $pluralModelLabel = 'اجراهای ورک‌فلو';


    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return WorkflowRunForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WorkflowRunsTable::configure($table);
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
            'index' => ListWorkflowRuns::route('/'),
            'create' => CreateWorkflowRun::route('/create'),
            'edit' => EditWorkflowRun::route('/{record}/edit'),
        ];
    }
}
