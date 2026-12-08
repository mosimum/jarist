<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name'),
                TextInput::make('phone')
                    ->tel()
                    ->required(),
                TextInput::make('email')
                    ->label('Email address')
                    ->email(),
                DateTimePicker::make('email_verified_at'),
                TextInput::make('password')
                    ->password(),
                TextInput::make('status')
                    ->required()
                    ->default('active'),
                TextInput::make('locale')
                    ->required()
                    ->default('fa'),
                TextInput::make('avatar_path'),
                Toggle::make('is_admin')
                    ->required(),
                \Filament\Forms\Components\Select::make('roles')
                    ->label('نقش‌های مدیریتی')
                    ->relationship('roles', 'name')
                    ->multiple()
                    ->preload()
                    ->searchable(),
                DateTimePicker::make('last_login_at'),
                DateTimePicker::make('onboarding_completed_at'),
            ]);
    }
}
