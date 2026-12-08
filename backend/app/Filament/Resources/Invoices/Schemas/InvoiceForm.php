<?php

namespace App\Filament\Resources\Invoices\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class InvoiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('organization_id')
                    ->relationship('organization', 'name')
                    ->required(),
                TextInput::make('project_id'),
                TextInput::make('number')
                    ->required(),
                TextInput::make('title')
                    ->required(),
                TextInput::make('amount_toman')
                    ->required()
                    ->numeric(),
                TextInput::make('discount_toman')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('total_toman')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('status')
                    ->required()
                    ->default('open'),
                TextInput::make('source')
                    ->required()
                    ->default('subscription'),
                TextInput::make('payment_reference'),
                Textarea::make('meta')
                    ->columnSpanFull(),
                DateTimePicker::make('due_at'),
                DateTimePicker::make('paid_at'),
                DateTimePicker::make('expires_at'),
            ]);
    }
}
