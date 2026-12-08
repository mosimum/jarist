<?php

namespace App\Filament\Resources\AiModels\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class AiModelForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('provider_id')->label('Provider')->relationship('provider', 'name')
                    ->searchable()->preload()->required(),
                TextInput::make('model_key')->label('Model Key')->required()->columnSpanFull()
                    ->helperText('همان شناسه‌ای که provider می‌شناسد، مثلاً deepseek-flash'),
                TextInput::make('name')->label('نام نمایشی')->required(),
                Select::make('capabilities')->label('قابلیت‌ها')->multiple()->required()
                    ->options([
                        'text' => 'متن',
                        'image' => 'تصویر',
                        'video' => 'ویدئو',
                        'embedding' => 'Embedding',
                        'moderation' => 'پالایش',
                        'audio' => 'صدا / TTS',
                    ])->default(['text'])->columnSpanFull(),
                TextInput::make('context_window')->label('Context Window')->numeric(),
                TextInput::make('max_output_tokens')->label('Max Output')->numeric(),
                TextInput::make('input_price')->label('قیمت ورودی (USD/1M)')->numeric()->step('0.000001'),
                TextInput::make('output_price')->label('قیمت خروجی (USD/1M)')->numeric()->step('0.000001'),
                Toggle::make('is_free')->label('رایگان'),
                Toggle::make('is_active')->label('فعال')->default(true),
                TextInput::make('sort')->label('ترتیب')->numeric()->default(0),
            ]);
    }
}
