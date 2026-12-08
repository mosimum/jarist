<?php

namespace App\Filament\Resources\PaymentTransactions\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class PaymentTransactionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('organization_id')
                    ->relationship('organization', 'name')
                    ->required(),
                Select::make('invoice_id')
                    ->relationship('invoice', 'title')
                    ->required(),
                TextInput::make('gateway')
                    ->required()
                    ->default('zarinpal'),
                TextInput::make('authority')
                    ->required(),
                TextInput::make('amount_toman')
                    ->required()
                    ->numeric(),
                TextInput::make('status')
                    ->required()
                    ->default('pending'),
                TextInput::make('ref_id'),
                TextInput::make('card_pan'),
                TextInput::make('fee_toman')
                    ->required()
                    ->numeric()
                    ->default(0),
                Textarea::make('raw')
                    ->columnSpanFull(),
                Textarea::make('meta')
                    ->columnSpanFull(),
                DateTimePicker::make('paid_at'),
            ]);
    }
}
