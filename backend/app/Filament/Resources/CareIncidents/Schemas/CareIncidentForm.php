<?php

namespace App\Filament\Resources\CareIncidents\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CareIncidentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('organization_id')
                    ->required(),
                TextInput::make('project_id')
                    ->required(),
                TextInput::make('site_id'),
                TextInput::make('title')
                    ->required(),
                TextInput::make('severity')
                    ->required()
                    ->default('medium'),
                TextInput::make('status')
                    ->required()
                    ->default('open'),
                Textarea::make('diagnosis')
                    ->columnSpanFull(),
                Textarea::make('evidence')
                    ->columnSpanFull(),
                Textarea::make('action')
                    ->columnSpanFull(),
                TextInput::make('risk')
                    ->required()
                    ->default('low'),
                Toggle::make('rollback_available')
                    ->required(),
                TextInput::make('approval_id'),
                DateTimePicker::make('detected_at'),
                DateTimePicker::make('resolved_at'),
            ]);
    }
}
