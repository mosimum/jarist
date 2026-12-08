<?php

namespace App\Filament\Resources\Approvals\Schemas;

use App\Enums\ApprovalStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ApprovalForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('organization_id')
                    ->required(),
                Select::make('project_id')
                    ->relationship('project', 'name'),
                Select::make('run_id')
                    ->relationship('run', 'title'),
                TextInput::make('requested_by'),
                TextInput::make('decided_by'),
                TextInput::make('workspace')
                    ->required(),
                TextInput::make('title')
                    ->required(),
                Textarea::make('description')
                    ->columnSpanFull(),
                Textarea::make('reason')
                    ->columnSpanFull(),
                TextInput::make('risk')
                    ->required()
                    ->default('low'),
                TextInput::make('credits')
                    ->required()
                    ->numeric()
                    ->default(0),
                Textarea::make('permissions')
                    ->columnSpanFull(),
                Toggle::make('rollback_available')
                    ->required(),
                Select::make('status')
                    ->options(ApprovalStatus::class)
                    ->default('pending')
                    ->required(),
                Textarea::make('evidence')
                    ->columnSpanFull(),
                Textarea::make('payload')
                    ->columnSpanFull(),
                Textarea::make('review_note')
                    ->columnSpanFull(),
                DateTimePicker::make('decided_at'),
                DateTimePicker::make('expires_at'),
            ]);
    }
}
