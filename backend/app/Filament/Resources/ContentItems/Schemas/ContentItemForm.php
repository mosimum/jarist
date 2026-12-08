<?php

namespace App\Filament\Resources\ContentItems\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class ContentItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('organization_id')
                    ->required(),
                Select::make('project_id')
                    ->relationship('project', 'name'),
                Select::make('keyword_id')
                    ->relationship('keyword', 'id'),
                TextInput::make('run_id'),
                TextInput::make('title')
                    ->required(),
                TextInput::make('slug'),
                TextInput::make('type')
                    ->required()
                    ->default('article'),
                TextInput::make('status')
                    ->required()
                    ->default('suggested'),
                Textarea::make('brief')
                    ->columnSpanFull(),
                Textarea::make('body')
                    ->columnSpanFull(),
                TextInput::make('meta_title'),
                TextInput::make('meta_description'),
                TextInput::make('score')
                    ->required()
                    ->numeric()
                    ->default(0),
                Textarea::make('sources')
                    ->columnSpanFull(),
                Textarea::make('meta')
                    ->columnSpanFull(),
                DateTimePicker::make('published_at'),
            ]);
    }
}
