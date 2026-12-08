<?php

namespace App\Filament\Resources\Invoices\Tables;

use App\Models\Invoice;
use App\Modules\Billing\Services\PaymentService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InvoicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('number')->label('شماره')->searchable(),
                TextColumn::make('organization.name')->label('حساب')->searchable(),
                TextColumn::make('title')->label('عنوان')->limit(40)->searchable(),
                TextColumn::make('total_toman')->label('مبلغ (تومان)')->numeric()->sortable(),
                TextColumn::make('status')
                    ->label('وضعیت')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'open' => 'باز',
                        'paid' => 'پرداخت‌شده',
                        'cancelled' => 'لغوشده',
                        'expired' => 'منقضی',
                        'refunded' => 'بازپرداخت',
                        default => $state,
                    })
                    ->color(fn (string $state) => match ($state) {
                        'paid' => 'success',
                        'open' => 'warning',
                        'refunded' => 'info',
                        default => 'danger',
                    }),
                TextColumn::make('source')->label('منبع')->badge(),
                TextColumn::make('paid_at')->label('زمان پرداخت')->dateTime('Y/m/d H:i')->sortable(),
                TextColumn::make('created_at')->label('ایجاد')->dateTime('Y/m/d H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('وضعیت')
                    ->options([
                        'open' => 'باز',
                        'paid' => 'پرداخت‌شده',
                        'cancelled' => 'لغوشده',
                        'expired' => 'منقضی',
                    ]),
            ])
            ->recordActions([
                EditAction::make()->label('ویرایش'),
                Action::make('mark_paid')
                    ->label('ثبت پرداخت دستی')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(fn (Invoice $record) => in_array($record->status, ['open', 'expired'], true))
                    ->requiresConfirmation()
                    ->modalHeading('ثبت پرداخت دستی')
                    ->modalDescription('فقط پس از دریافت و بررسی رسید، فاکتور را تسویه کنید. این عملیات در audit ثبت می‌شود.')
                    ->action(function (Invoice $record) {
                        app(PaymentService::class)->markPaidManually($record, filament()->auth()->user(), 'admin_manual');
                        Notification::make()->title('فاکتور تسویه شد.')->success()->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
