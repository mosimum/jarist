<?php

namespace App\Filament\Resources\WorkflowRuns\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class WorkflowRunForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('workflow_id')
                    ->relationship('workflow', 'name')
                    ->required(),
                TextInput::make('organization_id')
                    ->required(),
                TextInput::make('status')
                    ->required()
                    ->default('queued'),
                TextInput::make('trigger')
                    ->required()
                    ->default('manual'),
                Textarea::make('input')
                    ->columnSpanFull(),
                Textarea::make('output')
                    ->columnSpanFull(),
                Textarea::make('error')
                    ->columnSpanFull(),
                DateTimePicker::make('started_at'),
                DateTimePicker::make('finished_at'),
            ]);
    }
}
