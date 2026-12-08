<?php

namespace App\Filament\Resources\BrandKits\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class BrandKitForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('organization_id')
                    ->required(),
                TextInput::make('project_id')
                    ->required(),
                TextInput::make('name')
                    ->required(),
                TextInput::make('status')
                    ->required()
                    ->default('draft'),
                TextInput::make('tagline'),
                Textarea::make('positioning')
                    ->columnSpanFull(),
                Textarea::make('voice')
                    ->columnSpanFull(),
                Textarea::make('palette')
                    ->columnSpanFull(),
                Textarea::make('typography')
                    ->columnSpanFull(),
                Textarea::make('logo_variants')
                    ->columnSpanFull(),
                Textarea::make('audience')
                    ->columnSpanFull(),
                Textarea::make('values')
                    ->columnSpanFull(),
                Textarea::make('guidelines')
                    ->columnSpanFull(),
            ]);
    }
}
