<?php

namespace App\Filament\Resources\PaymentReceipts\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class PaymentReceiptForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('organization_id')
                    ->required(),
                Select::make('invoice_id')
                    ->relationship('invoice', 'title')
                    ->required(),
                Select::make('user_id')
                    ->relationship('user', 'name'),
                TextInput::make('file_path')
                    ->required(),
                TextInput::make('file_hash')
                    ->required(),
                TextInput::make('claimed_amount_toman')
                    ->required()
                    ->numeric(),
                TextInput::make('reference'),
                TextInput::make('status')
                    ->required()
                    ->default('pending'),
                TextInput::make('reviewed_by'),
                Textarea::make('review_note')
                    ->columnSpanFull(),
                DateTimePicker::make('reviewed_at'),
            ]);
    }
}
