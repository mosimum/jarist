<?php

namespace App\Filament\Resources\Organizations\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class OrganizationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('slug')
                    ->required(),
                Select::make('owner_id')
                    ->relationship('owner', 'name'),
                TextInput::make('type')
                    ->required()
                    ->default('personal'),
                TextInput::make('status')
                    ->required()
                    ->default('active'),
                TextInput::make('credit_balance')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('plan_key'),
                Textarea::make('settings')
                    ->columnSpanFull(),
            ]);
    }
}
