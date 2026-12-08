<?php

namespace App\Filament\Resources\WebProjects\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class WebProjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('organization_id')
                    ->required(),
                Select::make('project_id')
                    ->relationship('project', 'name')
                    ->required(),
                TextInput::make('name')
                    ->required(),
                TextInput::make('status')
                    ->required()
                    ->default('brief'),
                Textarea::make('brief')
                    ->columnSpanFull(),
                Textarea::make('sitemap')
                    ->columnSpanFull(),
                Textarea::make('style_options')
                    ->columnSpanFull(),
                TextInput::make('staging_url')
                    ->url(),
                TextInput::make('published_url')
                    ->url(),
            ]);
    }
}
