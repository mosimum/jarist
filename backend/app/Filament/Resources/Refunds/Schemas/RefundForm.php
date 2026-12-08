<?php

namespace App\Filament\Resources\Refunds\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class RefundForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('organization_id')
                    ->required(),
                TextInput::make('invoice_id'),
                TextInput::make('payment_transaction_id'),
                TextInput::make('amount_toman')
                    ->required()
                    ->numeric(),
                TextInput::make('status')
                    ->required()
                    ->default('pending'),
                TextInput::make('reason')
                    ->required(),
                TextInput::make('created_by'),
                DateTimePicker::make('processed_at'),
            ]);
    }
}
