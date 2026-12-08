<?php

namespace App\Filament\Resources\SiteChecks\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class SiteCheckForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('organization_id')
                    ->required(),
                TextInput::make('project_id')
                    ->required(),
                TextInput::make('site_id')
                    ->required(),
                TextInput::make('run_id'),
                TextInput::make('type')
                    ->required(),
                TextInput::make('status')
                    ->required()
                    ->default('queued'),
                TextInput::make('score')
                    ->required()
                    ->numeric()
                    ->default(0),
                Textarea::make('results')
                    ->columnSpanFull(),
                Textarea::make('issues')
                    ->columnSpanFull(),
                DateTimePicker::make('checked_at'),
            ]);
    }
}
