<?php

namespace App\Filament\Resources\AiRoutingRules\Schemas;

use App\Models\AiModel;
use App\Models\AiRoutingRule;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class AiRoutingRuleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('purpose')->label('کاربرد')->options(AiRoutingRule::PURPOSES)
                    ->required()->searchable(),
                TextInput::make('name')->label('نام قاعده')->required()
                    ->helperText('مثلاً «محتوای اقتصادی» یا «کیفیت بالا»'),
                Select::make('model_id')->label('مدل اصلی')
                    ->options(fn () => AiModel::with('provider')->get()->mapWithKeys(
                        fn (AiModel $model) => [$model->id => $model->provider->name.' — '.$model->label()]
                    ))
                    ->searchable()->required()->columnSpanFull(),
                Select::make('fallback_model_ids')->label('مدل‌های جایگزین (به ترتیب)')
                    ->options(fn () => AiModel::with('provider')->get()->mapWithKeys(
                        fn (AiModel $model) => [$model->id => $model->provider->name.' — '.$model->label()]
                    ))
                    ->multiple()->searchable()->columnSpanFull(),
                TextInput::make('sort')->label('ترتیب اجرا')->numeric()->default(0)
                    ->helperText('عدد کمتر = اولویت بالاتر.'),
                Toggle::make('is_free_only')->label('فقط مدل رایگان'),
                Toggle::make('is_active')->label('فعال')->default(true),
                TextInput::make('max_cost_toman')->label('سقف هزینهٔ هر درخواست (تومان)')->numeric(),
                Textarea::make('notes')->label('یادداشت')->columnSpanFull(),
            ]);
    }
}
