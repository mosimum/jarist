<?php

namespace App\Filament\Widgets;

use App\Models\AgentRun;
use App\Models\CareIncident;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\PaymentReceipt;
use App\Models\PaymentTransaction;
use App\Models\Project;
use App\Models\SmsLog;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OverviewStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $revenue = (int) PaymentTransaction::where('status', 'paid')
            ->where('paid_at', '>=', now()->startOfMonth())
            ->sum('amount_toman');

        $openInvoices = Invoice::where('status', 'open')->count();

        $failedRuns = AgentRun::where('status', 'failed')
            ->where('created_at', '>=', now()->subDay())->count();

        $pendingReceipts = PaymentReceipt::where('status', 'pending')->count();

        return [
            Stat::make('درآمد این ماه', number_format($revenue).' تومان')
                ->description('تراکنش‌های پرداخت‌شده')
                ->color('success'),
            Stat::make('کاربران', number_format(User::count()))
                ->description('کل کاربران ثبت‌شده')
                ->color('primary'),
            Stat::make('پروژه‌های فعال', number_format(Project::whereNull('archived_at')->count()))
                ->description(number_format(Organization::count()).' حساب')
                ->color('info'),
            Stat::make('فاکتورهای باز', number_format($openInvoices))
                ->description(number_format($pendingReceipts).' رسید در انتظار بررسی')
                ->color($openInvoices > 0 ? 'warning' : 'gray'),
            Stat::make('اجراهای ناموفق ۲۴ ساعت', number_format($failedRuns))
                ->description('نیازمند بررسی')
                ->color($failedRuns > 0 ? 'danger' : 'success'),
            Stat::make('رخدادهای باز', number_format(CareIncident::where('status', '!=', 'resolved')->count()))
                ->description(number_format(SmsLog::where('status', 'failed')->where('created_at', '>=', now()->subDay())->count()).' پیامک ناموفق')
                ->color('warning'),
        ];
    }
}
