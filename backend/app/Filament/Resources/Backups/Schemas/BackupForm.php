<?php

namespace App\Filament\Resources\Backups\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class BackupForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('organization_id')
                    ->required(),
                TextInput::make('site_id'),
                TextInput::make('status')
                    ->required()
                    ->default('pending'),
                TextInput::make('disk_path'),
                TextInput::make('size_bytes')
                    ->numeric(),
                TextInput::make('checksum'),
                DateTimePicker::make('completed_at'),
            ]);
    }
}
