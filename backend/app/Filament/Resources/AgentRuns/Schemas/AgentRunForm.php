<?php

namespace App\Filament\Resources\AgentRuns\Schemas;

use App\Enums\RunStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class AgentRunForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('organization_id')
                    ->required(),
                Select::make('project_id')
                    ->relationship('project', 'name'),
                Select::make('thread_id')
                    ->relationship('thread', 'title'),
                TextInput::make('user_id'),
                TextInput::make('workspace')
                    ->required(),
                TextInput::make('title')
                    ->required(),
                Select::make('status')
                    ->options(RunStatus::class)
                    ->default('queued')
                    ->required(),
                TextInput::make('progress')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('estimated_credits')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('cost_credits')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('idempotency_key'),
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
