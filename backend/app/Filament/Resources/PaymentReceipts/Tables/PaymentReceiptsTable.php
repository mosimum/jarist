<?php

namespace App\Filament\Resources\PaymentReceipts\Tables;

use App\Models\PaymentReceipt;
use App\Modules\Billing\Services\ReceiptService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\URL;

class PaymentReceiptsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('invoice.number')->label('فاکتور')->searchable(),
                TextColumn::make('invoice.title')->label('عنوان')->limit(30),
                TextColumn::make('user.name')->label('کاربر')->searchable(),
                TextColumn::make('claimed_amount_toman')->label('مبلغ اعلامی')->numeric()->sortable(),
                TextColumn::make('reference')->label('کد پیگیری')->searchable(),
                TextColumn::make('status')
                    ->label('وضعیت')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'pending' => 'در انتظار بررسی',
                        'approved' => 'تأییدشده',
                        'rejected' => 'ردشده',
                        default => $state,
                    })
                    ->color(fn (string $state) => match ($state) {
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('created_at')->label('زمان ارسال')->dateTime('Y/m/d H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('وضعیت')
                    ->options([
                        'pending' => 'در انتظار',
                        'approved' => 'تأییدشده',
                        'rejected' => 'ردشده',
                    ]),
            ])
            ->recordActions([
                Action::make('view_file')
                    ->label('مشاهدهٔ رسید')
                    ->icon('heroicon-o-eye')
                    ->url(fn (PaymentReceipt $record) => URL::temporarySignedRoute('media.receipt', now()->addMinutes(30), ['receipt' => $record->id]))
                    ->openUrlInNewTab(),
                Action::make('approve')
                    ->label('تأیید')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (PaymentReceipt $record) => $record->status === 'pending')
                    ->requiresConfirmation()
                    ->modalHeading('تأیید رسید پرداخت')
                    ->modalDescription('با تأیید، فاکتور تسویه می‌شود. این عملیات قابل بازگشت نیست.')
                    ->form([
                        Textarea::make('note')->label('یادداشت (اختیاری)')->maxLength(500),
                    ])
                    ->action(function (PaymentReceipt $record, array $data) {
                        app(ReceiptService::class)->approve($record, filament()->auth()->user(), $data['note'] ?? null);
                        Notification::make()->title('رسید تأیید و فاکتور تسویه شد.')->success()->send();
                    }),
                Action::make('reject')
                    ->label('رد')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (PaymentReceipt $record) => $record->status === 'pending')
                    ->requiresConfirmation()
                    ->form([
                        Textarea::make('note')->label('دلیل رد')->required()->maxLength(500),
                    ])
                    ->action(function (PaymentReceipt $record, array $data) {
                        app(ReceiptService::class)->reject($record, filament()->auth()->user(), $data['note']);
                        Notification::make()->title('رسید رد شد.')->warning()->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
