<?php

namespace App\Filament\Resources\ToolRegistries\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ToolRegistriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->searchable(),
                TextColumn::make('key')
                    ->searchable(),
                TextColumn::make('workspace')
                    ->searchable(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('permission')
                    ->searchable(),
                TextColumn::make('risk')
                    ->searchable(),
                IconColumn::make('requires_approval')
                    ->boolean(),
                IconColumn::make('supports_rollback')
                    ->boolean(),
                TextColumn::make('estimated_credits')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('enabled')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
