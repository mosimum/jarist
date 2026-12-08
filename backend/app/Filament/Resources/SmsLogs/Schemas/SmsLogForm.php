<?php

namespace App\Filament\Resources\SmsLogs\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class SmsLogForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('organization_id'),
                TextInput::make('phone')
                    ->tel()
                    ->required(),
                TextInput::make('template'),
                Textarea::make('message')
                    ->columnSpanFull(),
                TextInput::make('provider')
                    ->required()
                    ->default('faraz'),
                TextInput::make('status')
                    ->required()
                    ->default('pending'),
                TextInput::make('provider_message_id'),
                Textarea::make('error')
                    ->columnSpanFull(),
            ]);
    }
}
