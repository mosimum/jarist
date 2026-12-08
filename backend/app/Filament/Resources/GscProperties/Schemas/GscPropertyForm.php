<?php

namespace App\Filament\Resources\GscProperties\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class GscPropertyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('organization_id')
                    ->required(),
                Select::make('project_id')
                    ->relationship('project', 'name')
                    ->required(),
                TextInput::make('site_id'),
                TextInput::make('property')
                    ->required(),
                DateTimePicker::make('token_expires_at'),
                TextInput::make('status')
                    ->required()
                    ->default('pending'),
                DateTimePicker::make('last_synced_at'),
            ]);
    }
}
