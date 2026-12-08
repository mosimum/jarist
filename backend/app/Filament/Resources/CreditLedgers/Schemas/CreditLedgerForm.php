<?php

namespace App\Filament\Resources\CreditLedgers\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class CreditLedgerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('organization_id')
                    ->relationship('organization', 'name')
                    ->required(),
                TextInput::make('project_id'),
                TextInput::make('type')
                    ->required(),
                TextInput::make('amount')
                    ->required()
                    ->numeric(),
                TextInput::make('balance_after')
                    ->numeric(),
                TextInput::make('reason')
                    ->required(),
                TextInput::make('reference_type'),
                TextInput::make('reference_id'),
                TextInput::make('created_by'),
                TextInput::make('idempotency_key'),
                Textarea::make('meta')
                    ->columnSpanFull(),
            ]);
    }
}
