<?php

namespace App\Filament\Resources\CareChecks\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class CareCheckForm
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
                TextInput::make('type')
                    ->required(),
                TextInput::make('status')
                    ->required()
                    ->default('ok'),
                TextInput::make('message'),
                Textarea::make('details')
                    ->columnSpanFull(),
                DateTimePicker::make('checked_at'),
            ]);
    }
}
