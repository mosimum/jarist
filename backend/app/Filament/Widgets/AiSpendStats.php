<?php

namespace App\Filament\Widgets;

use App\Models\ModelUsage;
use App\Services\ModelGatewayService;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AiSpendStats extends StatsOverviewWidget
{
    protected static ?int $sort = 4;

    protected function getStats(): array
    {
        $gateway = app(ModelGatewayService::class);
        $month = ModelUsage::where('created_at', '>=', now()->startOfMonth());

        $spend = (int) (clone $month)->sum('cost_toman');
        $cap = $gateway->monthlyCostCap();
        $calls = (clone $month)->count();
        $failed = (clone $month)->where('status', 'failed')->count();

        return [
            Stat::make('هزینهٔ AI این ماه', number_format($spend).' تومان')
                ->description('سقف: '.number_format($cap).' تومان')
                ->color($cap > 0 && $spend > $cap * 0.8 ? 'danger' : 'success'),
            Stat::make('فراخوانی مدل', number_format($calls))
                ->description('این ماه')
                ->color('info'),
            Stat::make('فراخوانی ناموفق', number_format($failed))
                ->description('نیازمند بررسی fallback')
                ->color($failed > 0 ? 'warning' : 'success'),
        ];
    }
}
