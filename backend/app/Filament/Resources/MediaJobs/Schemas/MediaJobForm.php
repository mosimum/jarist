<?php

namespace App\Filament\Resources\MediaJobs\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class MediaJobForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('organization_id')
                    ->required(),
                TextInput::make('project_id'),
                TextInput::make('run_id'),
                TextInput::make('type')
                    ->required(),
                TextInput::make('status')
                    ->required()
                    ->default('queued'),
                Textarea::make('prompt')
                    ->columnSpanFull(),
                Textarea::make('params')
                    ->columnSpanFull(),
                TextInput::make('asset_id'),
                Textarea::make('error')
                    ->columnSpanFull(),
                DateTimePicker::make('started_at'),
                DateTimePicker::make('finished_at'),
            ]);
    }
}
