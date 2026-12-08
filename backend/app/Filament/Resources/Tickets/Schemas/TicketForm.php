<?php

namespace App\Filament\Resources\Tickets\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class TicketForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('organization_id')
                    ->required(),
                TextInput::make('project_id'),
                TextInput::make('user_id'),
                TextInput::make('number')
                    ->required(),
                TextInput::make('subject')
                    ->required(),
                TextInput::make('category')
                    ->required()
                    ->default('general'),
                TextInput::make('priority')
                    ->required()
                    ->default('normal'),
                TextInput::make('status')
                    ->required()
                    ->default('open'),
                TextInput::make('sla'),
                DateTimePicker::make('first_response_at'),
                DateTimePicker::make('resolved_at'),
                DateTimePicker::make('closed_at'),
            ]);
    }
}
