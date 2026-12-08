<?php

namespace App\Filament\Resources\SeoAudits\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class SeoAuditForm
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
                TextInput::make('run_id'),
                TextInput::make('status')
                    ->required()
                    ->default('queued'),
                TextInput::make('score')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('pages_crawled')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('issues_found')
                    ->required()
                    ->numeric()
                    ->default(0),
                Textarea::make('summary')
                    ->columnSpanFull(),
                DateTimePicker::make('started_at'),
                DateTimePicker::make('finished_at'),
            ]);
    }
}
