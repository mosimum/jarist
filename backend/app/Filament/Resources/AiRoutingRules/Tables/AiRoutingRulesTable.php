<?php

namespace App\Filament\Resources\AiRoutingRules\Tables;

use App\Models\AiRoutingRule;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class AiRoutingRulesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('purpose')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('purpose')->label('کاربرد')->badge()
                    ->formatStateUsing(fn ($state) => AiRoutingRule::PURPOSES[$state] ?? $state)
                    ->sortable(),
                TextColumn::make('sort')->label('اولویت')->sortable(),
                TextColumn::make('name')->label('قاعده')->searchable(),
                TextColumn::make('model.name')->label('مدل اصلی')
                    ->description(fn (AiRoutingRule $record) => $record->model?->provider?->name),
                TextColumn::make('fallback_model_ids')->label('جایگزین‌ها')->badge()
                    ->formatStateUsing(fn ($state, AiRoutingRule $record) => count($record->fallback_model_ids ?? []).' مدل'),
                IconColumn::make('is_free_only')->boolean()->label('فقط رایگان'),
                IconColumn::make('is_active')->boolean()->label('فعال'),
                TextColumn::make('max_cost_toman')->label('سقف هزینه')->numeric(),
            ])
            ->filters([
                SelectFilter::make('purpose')->label('کاربرد')->options(AiRoutingRule::PURPOSES),
                TernaryFilter::make('is_active')->label('فعال'),
            ])
            ->recordActions([
                Action::make('test_chain')
                    ->label('تست زنجیره')
                    ->icon('heroicon-o-beaker')
                    ->action(function (AiRoutingRule $record) {
                        $gateway = app(\App\Services\ModelGatewayService::class);
                        $capability = match ($record->purpose) {
                            'image_generate' => 'image',
                            'video_generate' => 'video',
                            'embedding' => 'embedding',
                            'tts' => 'audio',
                            default => 'text',
                        };

                        try {
                            if ($capability === 'embedding') {
                                $result = $gateway->embedding($record->purpose, 'سلام جاریست');
                                $body = 'model: '.$result['model'].' | dims: '.count($result['embedding']);
                            } elseif ($capability === 'image') {
                                $result = $gateway->image($record->purpose, 'A small lime square');
                                $body = 'model: '.$result['model'].' | images: '.count($result['images']);
                            } elseif ($capability === 'video') {
                                $result = $gateway->video($record->purpose, 'A 2 second lime square animation');
                                $body = 'model: '.$result['model'].' | videos: '.count($result['videos']);
                            } elseif ($capability === 'audio') {
                                $result = $gateway->tts($record->purpose, 'سلام، این یک تست است.');
                                $body = 'model: '.$result['model'].' | audios: '.count($result['audios']);
                            } else {
                                $result = $gateway->chat($record->purpose, [
                                    ['role' => 'user', 'content' => 'Reply with OK.'],
                                ], ['max_tokens' => 200]);
                                $body = 'model: '.$result['model'].' | reply: '.mb_substr(trim($result['content']), 0, 80);
                            }

                            Notification::make()->title('زنجیره پاسخ داد')->body($body)->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('زنجیره ناموفق بود')->body($e->getMessage())->danger()->send();
                        }
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }
}
