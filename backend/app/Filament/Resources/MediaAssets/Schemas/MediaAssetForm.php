<?php

namespace App\Filament\Resources\MediaAssets\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class MediaAssetForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('organization_id')
                    ->required(),
                TextInput::make('project_id'),
                TextInput::make('type')
                    ->required()
                    ->default('image'),
                TextInput::make('title')
                    ->required(),
                TextInput::make('disk_path')
                    ->required(),
                TextInput::make('mime'),
                TextInput::make('size_bytes')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('width')
                    ->numeric(),
                TextInput::make('height')
                    ->numeric(),
                TextInput::make('duration_seconds')
                    ->numeric(),
                TextInput::make('hash'),
                Textarea::make('tags')
                    ->columnSpanFull(),
                TextInput::make('created_by'),
            ]);
    }
}
