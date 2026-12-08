<?php

namespace App\Filament\Resources\Plans\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PlanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('key')
                    ->required(),
                TextInput::make('name')
                    ->required(),
                TextInput::make('tool'),
                Textarea::make('description')
                    ->columnSpanFull(),
                TextInput::make('price_toman')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('period')
                    ->required()
                    ->default('monthly'),
                TextInput::make('credits')
                    ->required()
                    ->numeric()
                    ->default(0),
                Textarea::make('features')
                    ->columnSpanFull(),
                Textarea::make('limits')
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->required(),
                Toggle::make('is_featured')
                    ->required(),
                TextInput::make('sort')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }
}
