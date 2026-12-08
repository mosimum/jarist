<?php

namespace App\Filament\Resources\Sites\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class SiteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('organization_id')
                    ->relationship('organization', 'name')
                    ->required(),
                Select::make('project_id')
                    ->relationship('project', 'name')
                    ->required(),
                TextInput::make('name')
                    ->required(),
                TextInput::make('url')
                    ->url()
                    ->required(),
                TextInput::make('platform')
                    ->required()
                    ->default('wordpress'),
                TextInput::make('status')
                    ->required()
                    ->default('disconnected'),
                TextInput::make('health_score')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('connector_key'),
                Textarea::make('connector_secret')
                    ->columnSpanFull(),
                Textarea::make('meta')
                    ->columnSpanFull(),
                DateTimePicker::make('last_checked_at'),
                DateTimePicker::make('connected_at'),
            ]);
    }
}
