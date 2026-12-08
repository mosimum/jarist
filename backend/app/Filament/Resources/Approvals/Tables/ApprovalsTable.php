<?php

namespace App\Filament\Resources\Approvals\Tables;

use App\Models\Approval;
use App\Services\ApprovalService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ApprovalsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')->label('عنوان')->limit(45)->searchable(),
                TextColumn::make('workspace')->label('ابزار')->badge(),
                TextColumn::make('risk')
                    ->label('ریسک')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'high' => 'danger',
                        'medium' => 'warning',
                        default => 'success',
                    }),
                TextColumn::make('credits')->label('اعتبار'),
                TextColumn::make('status')
                    ->label('وضعیت')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state?->value ?? $state) {
                        'pending' => 'در انتظار',
                        'approved' => 'تأییدشده',
                        'rejected' => 'ردشده',
                        default => (string) $state,
                    }),
                TextColumn::make('created_at')->label('ایجاد')->dateTime('Y/m/d H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('وضعیت')->options([
                    'pending' => 'در انتظار',
                    'approved' => 'تأییدشده',
                    'rejected' => 'ردشده',
                ]),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('تأیید و اجرا')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (Approval $record) => $record->status?->value === 'pending')
                    ->requiresConfirmation()
                    ->action(function (Approval $record) {
                        try {
                            app(ApprovalService::class)->approve($record, filament()->auth()->user());
                            Notification::make()->title('تأیید و اجرا شد.')->success()->send();
                        } catch (\RuntimeException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('reject')
                    ->label('رد')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->visible(fn (Approval $record) => $record->status?->value === 'pending')
                    ->requiresConfirmation()
                    ->action(function (Approval $record) {
                        app(ApprovalService::class)->reject($record, filament()->auth()->user());
                        Notification::make()->title('رد شد.')->warning()->send();
                    }),
                EditAction::make()->label('ویرایش'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
