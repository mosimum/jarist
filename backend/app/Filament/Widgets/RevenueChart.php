<?php

namespace App\Filament\Widgets;

use App\Models\PaymentTransaction;
use Filament\Widgets\ChartWidget;

class RevenueChart extends ChartWidget
{
    protected ?string $heading = 'درآمد ۳۰ روز گذشته (تومان)';

    protected static ?int $sort = 2;

    protected function getData(): array
    {
        $days = collect(range(29, 0))->map(fn ($i) => now()->subDays($i)->toDateString());

        $totals = PaymentTransaction::where('status', 'paid')
            ->where('paid_at', '>=', now()->subDays(30)->startOfDay())
            ->get()
            ->groupBy(fn ($tx) => $tx->paid_at?->toDateString())
            ->map(fn ($group) => (int) $group->sum('amount_toman'));

        return [
            'datasets' => [
                [
                    'label' => 'درآمد',
                    'data' => $days->map(fn ($day) => $totals[$day] ?? 0)->values()->all(),
                    'borderColor' => '#84cc16',
                    'backgroundColor' => 'rgba(132, 204, 22, 0.15)',
                    'fill' => true,
                ],
            ],
            'labels' => $days->values()->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
