<?php

namespace App\Filament\Resources\SeoFindings\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class SeoFindingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('organization_id')
                    ->required(),
                TextInput::make('project_id')
                    ->required(),
                TextInput::make('audit_id'),
                TextInput::make('page_id'),
                TextInput::make('category')
                    ->required(),
                TextInput::make('severity')
                    ->required(),
                TextInput::make('title')
                    ->required(),
                TextInput::make('page'),
                Textarea::make('evidence')
                    ->columnSpanFull(),
                Textarea::make('recommendation')
                    ->columnSpanFull(),
                TextInput::make('impact')
                    ->required()
                    ->numeric()
                    ->default(3),
                TextInput::make('effort')
                    ->required()
                    ->numeric()
                    ->default(3),
                TextInput::make('status')
                    ->required()
                    ->default('open'),
                TextInput::make('fix_type'),
                Textarea::make('fix_payload')
                    ->columnSpanFull(),
            ]);
    }
}
