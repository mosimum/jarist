<?php

namespace App\Filament\Resources\Keywords\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class KeywordForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('organization_id')
                    ->required(),
                TextInput::make('project_id')
                    ->required(),
                TextInput::make('cluster_id'),
                TextInput::make('keyword')
                    ->required(),
                TextInput::make('intent')
                    ->required()
                    ->default('informational'),
                TextInput::make('volume')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('difficulty')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('opportunity')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('cpc')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('source')
                    ->required()
                    ->default('suggest'),
                TextInput::make('position')
                    ->numeric(),
                TextInput::make('status')
                    ->required()
                    ->default('new'),
                Textarea::make('meta')
                    ->columnSpanFull(),
            ]);
    }
}
