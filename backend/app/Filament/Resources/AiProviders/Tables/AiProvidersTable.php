<?php

namespace App\Filament\Resources\AiProviders\Tables;

use App\Models\AiProvider;
use App\Services\ModelGatewayService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AiProvidersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('sort')->label('#')->sortable(),
                TextColumn::make('name')->label('نام')->searchable(),
                TextColumn::make('key')->label('کلید')->badge(),
                TextColumn::make('base_url')->label('Base URL')->limit(45),
                TextColumn::make('models_count')->counts('models')->label('مدل‌ها')->badge(),
                IconColumn::make('is_active')->boolean()->label('فعال'),
                TextColumn::make('test_status')->label('تست')->badge()
                    ->color(fn ($state) => $state === 'ok' ? 'success' : ($state === 'failed' ? 'danger' : 'gray')),
                TextColumn::make('last_tested_at')->label('آخرین تست')->since(),
            ])
            ->recordActions([
                Action::make('test')
                    ->label('تست اتصال')
                    ->icon('heroicon-o-bolt')
                    ->action(function (AiProvider $record) {
                        $result = app(ModelGatewayService::class)->testProvider($record);
                        Notification::make()
                            ->title($result['ok'] ? 'اتصال موفق' : 'اتصال ناموفق')
                            ->body($result['message'])
                            ->{$result['ok'] ? 'success' : 'danger'}()
                            ->send();
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }
}
