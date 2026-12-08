<?php

namespace App\Filament\Resources\AiModels\Tables;

use App\Models\AiModel;
use App\Services\ModelGatewayService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class AiModelsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('sort')->label('#')->sortable(),
                TextColumn::make('provider.name')->label('Provider')->badge()->sortable(),
                TextColumn::make('name')->label('نام')->searchable()->description(fn (AiModel $record) => $record->model_key),
                TextColumn::make('capabilities')->label('قابلیت')->badge(),
                IconColumn::make('is_free')->boolean()->label('رایگان'),
                TextColumn::make('input_price')->label('ورودی $/1M')->numeric(decimalPlaces: 4),
                TextColumn::make('output_price')->label('خروجی $/1M')->numeric(decimalPlaces: 4),
                IconColumn::make('is_active')->boolean()->label('فعال'),
                TextColumn::make('test_status')->label('تست')->badge()
                    ->color(fn ($state) => $state === 'ok' ? 'success' : ($state === 'failed' ? 'danger' : 'gray')),
            ])
            ->filters([
                SelectFilter::make('provider')->relationship('provider', 'name')->label('Provider'),
                SelectFilter::make('capabilities')->label('قابلیت')->options([
                    'text' => 'متن', 'image' => 'تصویر', 'video' => 'ویدئو', 'embedding' => 'Embedding',
                ])->query(fn ($query, array $data) => filled($data['value'] ?? null)
                    ? $query->whereJsonContains('capabilities', $data['value'])
                    : $query),
                TernaryFilter::make('is_free')->label('رایگان'),
                TernaryFilter::make('is_active')->label('فعال'),
            ])
            ->recordActions([
                Action::make('test')
                    ->label('تست مدل')
                    ->icon('heroicon-o-beaker')
                    ->action(function (AiModel $record) {
                        $result = app(ModelGatewayService::class)->testModel($record);
                        Notification::make()
                            ->title($result['ok'] ? 'مدل پاسخ داد' : 'تست ناموفق')
                            ->body($result['message'])
                            ->{$result['ok'] ? 'success' : 'danger'}()
                            ->send();
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('activate')->label('فعال‌سازی')->action(fn ($records) => $records->each->update(['is_active' => true])),
                    BulkAction::make('deactivate')->label('غیرفعال‌سازی')->action(fn ($records) => $records->each->update(['is_active' => false])),
                    BulkAction::make('mark_free')->label('علامت رایگان')->action(fn ($records) => $records->each->update(['is_free' => true])),
                    BulkAction::make('mark_paid')->label('علامت پولی')->action(fn ($records) => $records->each->update(['is_free' => false])),
                    DeleteBulkAction::make(),
                ]),
            ])
            ->reorderable('sort');
    }
}
