<?php

namespace App\Filament\Resources\PaymentReceipts;

use App\Filament\Resources\PaymentReceipts\Pages\CreatePaymentReceipt;
use App\Filament\Resources\PaymentReceipts\Pages\EditPaymentReceipt;
use App\Filament\Resources\PaymentReceipts\Pages\ListPaymentReceipts;
use App\Filament\Resources\PaymentReceipts\Schemas\PaymentReceiptForm;
use App\Filament\Resources\PaymentReceipts\Tables\PaymentReceiptsTable;
use App\Models\PaymentReceipt;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PaymentReceiptResource extends Resource
{
    protected static ?string $model = PaymentReceipt::class;
    protected static string|\UnitEnum|null $navigationGroup = 'مالی';

    protected static ?string $modelLabel = 'رسید';

    protected static ?string $pluralModelLabel = 'بررسی رسیدها';


    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return PaymentReceiptForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PaymentReceiptsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaymentReceipts::route('/'),
            'create' => CreatePaymentReceipt::route('/create'),
            'edit' => EditPaymentReceipt::route('/{record}/edit'),
        ];
    }
}
