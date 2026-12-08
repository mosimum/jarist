<?php

namespace App\Filament\Resources\SeoFindings\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SeoFindingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->searchable(),
                TextColumn::make('organization_id')
                    ->searchable(),
                TextColumn::make('project_id')
                    ->searchable(),
                TextColumn::make('audit_id')
                    ->searchable(),
                TextColumn::make('page_id')
                    ->searchable(),
                TextColumn::make('category')
                    ->searchable(),
                TextColumn::make('severity')
                    ->searchable(),
                TextColumn::make('title')
                    ->searchable(),
                TextColumn::make('page')
                    ->searchable(),
                TextColumn::make('impact')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('effort')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('status')
                    ->searchable(),
                TextColumn::make('fix_type')
                    ->searchable(),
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
