<?php

namespace App\Filament\Widgets;

use App\Models\AgentRun;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class LatestRuns extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('آخرین اجراهای ایجنت')
            ->query(fn (): Builder => AgentRun::query()->latest()->limit(8))
            ->columns([
                TextColumn::make('title')->label('عنوان')->limit(40),
                TextColumn::make('workspace')->label('ابزار')->badge(),
                TextColumn::make('status')->label('وضعیت')->badge(),
                TextColumn::make('progress')->label('پیشرفت')->suffix('%'),
                TextColumn::make('cost_credits')->label('اعتبار'),
                TextColumn::make('created_at')->label('زمان')->since(),
            ])
            ->paginated(false);
    }
}
