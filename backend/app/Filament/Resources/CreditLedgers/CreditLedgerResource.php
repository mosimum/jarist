<?php

namespace App\Filament\Resources\CreditLedgers;

use App\Filament\Resources\CreditLedgers\Pages\CreateCreditLedger;
use App\Filament\Resources\CreditLedgers\Pages\EditCreditLedger;
use App\Filament\Resources\CreditLedgers\Pages\ListCreditLedgers;
use App\Filament\Resources\CreditLedgers\Schemas\CreditLedgerForm;
use App\Filament\Resources\CreditLedgers\Tables\CreditLedgersTable;
use App\Models\CreditLedger;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CreditLedgerResource extends Resource
{
    protected static ?string $model = CreditLedger::class;
    protected static string|\UnitEnum|null $navigationGroup = 'مالی';

    protected static ?string $modelLabel = 'گردش اعتبار';

    protected static ?string $pluralModelLabel = 'دفتر اعتبار';


    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return CreditLedgerForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CreditLedgersTable::configure($table);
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
            'index' => ListCreditLedgers::route('/'),
            'create' => CreateCreditLedger::route('/create'),
            'edit' => EditCreditLedger::route('/{record}/edit'),
        ];
    }
}
