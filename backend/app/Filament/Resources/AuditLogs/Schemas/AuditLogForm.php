<?php

namespace App\Filament\Resources\AuditLogs\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class AuditLogForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('organization_id'),
                TextInput::make('project_id'),
                Select::make('actor_id')
                    ->relationship('actor', 'name'),
                TextInput::make('actor_type')
                    ->required()
                    ->default('user'),
                TextInput::make('action')
                    ->required(),
                TextInput::make('subject_type'),
                TextInput::make('subject_id'),
                Textarea::make('before')
                    ->columnSpanFull(),
                Textarea::make('after')
                    ->columnSpanFull(),
                Textarea::make('meta')
                    ->columnSpanFull(),
                TextInput::make('ip'),
                TextInput::make('user_agent'),
                TextInput::make('request_id'),
            ]);
    }
}
