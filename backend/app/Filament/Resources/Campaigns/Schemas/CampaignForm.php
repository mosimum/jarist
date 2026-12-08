<?php

namespace App\Filament\Resources\Campaigns\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class CampaignForm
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
                Textarea::make('objective')
                    ->columnSpanFull(),
                TextInput::make('status')
                    ->required()
                    ->default('planned'),
                TextInput::make('budget_toman')
                    ->required()
                    ->numeric()
                    ->default(0),
                Textarea::make('channels')
                    ->columnSpanFull(),
                Textarea::make('audience')
                    ->columnSpanFull(),
                DatePicker::make('starts_on'),
                DatePicker::make('ends_on'),
                Textarea::make('plan')
                    ->columnSpanFull(),
            ]);
    }
}
