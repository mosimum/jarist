<?php

namespace App\Filament\Resources\Workflows\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class WorkflowForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('organization_id')
                    ->required(),
                Select::make('project_id')
                    ->relationship('project', 'name'),
                Select::make('template_id')
                    ->relationship('template', 'name'),
                TextInput::make('name')
                    ->required(),
                Textarea::make('description')
                    ->columnSpanFull(),
                TextInput::make('scope')
                    ->required()
                    ->default('account'),
                TextInput::make('status')
                    ->required()
                    ->default('draft'),
                TextInput::make('trigger_type')
                    ->required()
                    ->default('manual'),
                Textarea::make('trigger_config')
                    ->columnSpanFull(),
                TextInput::make('current_version')
                    ->required()
                    ->numeric()
                    ->default(1),
                DateTimePicker::make('last_run_at'),
            ]);
    }
}
