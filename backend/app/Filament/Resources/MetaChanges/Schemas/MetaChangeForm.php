<?php

namespace App\Filament\Resources\MetaChanges\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class MetaChangeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('organization_id')
                    ->required(),
                TextInput::make('project_id')
                    ->required(),
                TextInput::make('site_id'),
                TextInput::make('url')
                    ->url()
                    ->required(),
                TextInput::make('field')
                    ->required(),
                Textarea::make('old_value')
                    ->columnSpanFull(),
                Textarea::make('new_value')
                    ->columnSpanFull(),
                TextInput::make('status')
                    ->required()
                    ->default('pending'),
                TextInput::make('approval_id'),
                DateTimePicker::make('applied_at'),
            ]);
    }
}
