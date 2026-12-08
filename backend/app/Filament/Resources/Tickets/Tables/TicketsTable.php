<?php

namespace App\Filament\Resources\Tickets\Tables;

use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Services\NotificationService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TicketsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('number')->label('شماره')->searchable(),
                TextColumn::make('subject')->label('موضوع')->limit(45)->searchable(),
                TextColumn::make('category')->label('دسته')->badge(),
                TextColumn::make('priority')->label('اولویت')->badge()
                    ->color(fn ($state) => $state === 'urgent' ? 'danger' : ($state === 'high' ? 'warning' : 'gray')),
                TextColumn::make('status')->label('وضعیت')->badge()
                    ->color(fn ($state) => in_array($state, ['resolved', 'closed']) ? 'success' : 'warning'),
                TextColumn::make('created_at')->label('ایجاد')->dateTime('Y/m/d H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('وضعیت')->options([
                    'open' => 'باز', 'pending' => 'در انتظار', 'answered' => 'پاسخ داده', 'resolved' => 'حل‌شده', 'closed' => 'بسته',
                ]),
            ])
            ->recordActions([
                Action::make('reply')
                    ->label('پاسخ')
                    ->icon('heroicon-o-chat-bubble-left')
                    ->visible(fn (Ticket $record) => ! in_array($record->status, ['closed'], true))
                    ->form([
                        Textarea::make('body')->label('متن پاسخ')->required()->rows(5)->maxLength(5000),
                    ])
                    ->action(function (Ticket $record, array $data) {
                        TicketMessage::create([
                            'ticket_id' => $record->id,
                            'user_id' => filament()->auth()->id(),
                            'role' => 'support',
                            'body' => $data['body'],
                        ]);

                        $record->update([
                            'status' => 'answered',
                            'first_response_at' => $record->first_response_at ?? now(),
                        ]);

                        if ($record->user_id) {
                            $user = \App\Models\User::find($record->user_id);
                            if ($user) {
                                app(NotificationService::class)->notifyUser(
                                    $user,
                                    'ticket',
                                    'پاسخ پشتیبانی',
                                    'تیکت '.$record->number.' پاسخ داده شد.',
                                    '/app/care/tickets',
                                    $record->organization_id,
                                );
                            }
                        }

                        Notification::make()->title('پاسخ ثبت شد.')->success()->send();
                    }),
                EditAction::make()->label('ویرایش'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }
}
