<?php

namespace App\Filament\Resources\PaymentCards;

use App\Filament\Resources\PaymentCards\Pages\CreatePaymentCard;
use App\Filament\Resources\PaymentCards\Pages\EditPaymentCard;
use App\Filament\Resources\PaymentCards\Pages\ListPaymentCards;
use App\Filament\Resources\PaymentCards\Schemas\PaymentCardForm;
use App\Filament\Resources\PaymentCards\Tables\PaymentCardsTable;
use App\Models\PaymentCard;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PaymentCardResource extends Resource
{
    protected static ?string $model = PaymentCard::class;
    protected static string|\UnitEnum|null $navigationGroup = 'مالی';

    protected static ?string $modelLabel = 'کارت';

    protected static ?string $pluralModelLabel = 'کارت‌های کارت‌به‌کارت';


    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return PaymentCardForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PaymentCardsTable::configure($table);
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
            'index' => ListPaymentCards::route('/'),
            'create' => CreatePaymentCard::route('/create'),
            'edit' => EditPaymentCard::route('/{record}/edit'),
        ];
    }
}
