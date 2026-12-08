<?php

namespace App\Filament\Resources\AiRoutingRules;

use App\Filament\Resources\AiRoutingRules\Pages\CreateAiRoutingRule;
use App\Filament\Resources\AiRoutingRules\Pages\EditAiRoutingRule;
use App\Filament\Resources\AiRoutingRules\Pages\ListAiRoutingRules;
use App\Filament\Resources\AiRoutingRules\Schemas\AiRoutingRuleForm;
use App\Filament\Resources\AiRoutingRules\Tables\AiRoutingRulesTable;
use App\Models\AiRoutingRule;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class AiRoutingRuleResource extends Resource
{
    protected static ?string $model = AiRoutingRule::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|\UnitEnum|null $navigationGroup = 'هوش مصنوعی';

    protected static ?string $modelLabel = 'قاعدهٔ مسیریابی';

    protected static ?string $pluralModelLabel = 'مسیریابی مدل‌ها';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return AiRoutingRuleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AiRoutingRulesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAiRoutingRules::route('/'),
            'create' => CreateAiRoutingRule::route('/create'),
            'edit' => EditAiRoutingRule::route('/{record}/edit'),
        ];
    }
}
