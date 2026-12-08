<?php

namespace App\Filament\Resources\AiProviders\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class AiProviderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('key')->label('کلید یکتا')->required()->maxLength(40)
                    ->helperText('مثلاً deepseek / openrouter / nvidia'),
                TextInput::make('name')->label('نام نمایشی')->required(),
                Select::make('driver')->label('نوع اتصال')->options([
                    'openai' => 'OpenAI-compatible',
                ])->default('openai')->required(),
                TextInput::make('base_url')->label('Base URL')->required()->url()->columnSpanFull(),
                TextInput::make('api_key')->label('API Key')->password()
                    ->dehydrated(fn ($state) => filled($state))
                    ->helperText('خالی بگذارید تا کلید قبلی حفظ شود.'),
                KeyValue::make('headers')->label('هدرهای اضافه')->columnSpanFull(),
                TextInput::make('sort')->numeric()->default(0),
                Toggle::make('is_active')->label('فعال')->default(true),
                Textarea::make('meta.notes')->label('یادداشت')->columnSpanFull(),
            ]);
    }
}
