<?php

namespace App\Filament\Resources\AgentThreads\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class AgentThreadForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('organization_id')
                    ->required(),
                Select::make('project_id')
                    ->relationship('project', 'name'),
                Select::make('user_id')
                    ->relationship('user', 'name'),
                TextInput::make('workspace')
                    ->required()
                    ->default('general'),
                TextInput::make('mode')
                    ->required()
                    ->default('agent'),
                TextInput::make('title')
                    ->required(),
                Toggle::make('pinned')
                    ->required(),
                Toggle::make('archived')
                    ->required(),
                Textarea::make('meta')
                    ->columnSpanFull(),
                DateTimePicker::make('last_message_at'),
            ]);
    }
}
