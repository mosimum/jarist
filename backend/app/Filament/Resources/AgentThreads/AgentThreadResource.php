<?php

namespace App\Filament\Resources\AgentThreads;

use App\Filament\Resources\AgentThreads\Pages\CreateAgentThread;
use App\Filament\Resources\AgentThreads\Pages\EditAgentThread;
use App\Filament\Resources\AgentThreads\Pages\ListAgentThreads;
use App\Filament\Resources\AgentThreads\Schemas\AgentThreadForm;
use App\Filament\Resources\AgentThreads\Tables\AgentThreadsTable;
use App\Models\AgentThread;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class AgentThreadResource extends Resource
{
    protected static ?string $model = AgentThread::class;
    protected static string|\UnitEnum|null $navigationGroup = 'ایجنت';

    protected static ?string $modelLabel = 'گفت‌وگو';

    protected static ?string $pluralModelLabel = 'گفت‌وگوها';


    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return AgentThreadForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AgentThreadsTable::configure($table);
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
            'index' => ListAgentThreads::route('/'),
            'create' => CreateAgentThread::route('/create'),
            'edit' => EditAgentThread::route('/{record}/edit'),
        ];
    }
}
