<?php

namespace App\Filament\Resources\ToolRegistries\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ToolRegistryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('key')
                    ->required(),
                TextInput::make('workspace')
                    ->required(),
                TextInput::make('name')
                    ->required(),
                Textarea::make('description')
                    ->columnSpanFull(),
                TextInput::make('permission'),
                TextInput::make('risk')
                    ->required()
                    ->default('low'),
                Toggle::make('requires_approval')
                    ->required(),
                Toggle::make('supports_rollback')
                    ->required(),
                TextInput::make('estimated_credits')
                    ->required()
                    ->numeric()
                    ->default(1),
                Textarea::make('schema')
                    ->columnSpanFull(),
                Toggle::make('enabled')
                    ->required(),
            ]);
    }
}
