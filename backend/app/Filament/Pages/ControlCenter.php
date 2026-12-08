<?php

namespace App\Filament\Pages;

use App\Models\AgentRun;
use App\Models\Approval;
use App\Models\CareIncident;
use App\Models\Invoice;
use App\Models\ModelUsage;
use App\Models\Organization;
use App\Models\PaymentReceipt;
use App\Models\PaymentTransaction;
use App\Models\Project;
use App\Models\User;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

class ControlCenter extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?string $navigationLabel = 'مرکز کنترل';

    protected static ?string $title = 'مرکز کنترل جاریست';

    protected static ?int $navigationSort = -10;

    protected static string $routePath = '/';

    protected string $view = 'filament.pages.control-center';

    protected function getViewData(): array
    {
        $monthStart = now()->startOfMonth();

        $revenue = (int) PaymentTransaction::where('status', 'paid')->where('paid_at', '>=', $monthStart)->sum('amount_toman');
        $aiSpend = (int) ModelUsage::where('created_at', '>=', $monthStart)->sum('cost_toman');
        $pendingReceipts = PaymentReceipt::where('status', 'pending')->count();
        $openInvoices = Invoice::where('status', 'open')->count();
        $failedRuns = AgentRun::where('status', 'failed')->where('created_at', '>=', now()->subDay())->count();
        $openIncidents = CareIncident::where('status', '!=', 'resolved')->count();
        $pendingApprovals = Approval::where('status', 'pending')->count();
        $failedJobs = DB::table('failed_jobs')->count();

        return [
            'kpis' => [
                ['label' => 'درآمد این ماه', 'value' => number_format($revenue).' تومان', 'tone' => 'lime', 'hint' => 'تراکنش‌های موفق'],
                ['label' => 'کاربران', 'value' => number_format(User::count()), 'tone' => 'sky', 'hint' => number_format(Organization::count()).' حساب'],
                ['label' => 'پروژه‌های فعال', 'value' => number_format(Project::whereNull('archived_at')->count()), 'tone' => 'violet', 'hint' => 'روی همهٔ ابزارها'],
                ['label' => 'اعتبار فروخته‌شده', 'value' => number_format((int) \App\Models\CreditLedger::where('type', 'grant')->where('created_at', '>=', $monthStart)->sum('amount')), 'tone' => 'amber', 'hint' => 'این ماه'],
            ],
            'alerts' => [
                ['label' => 'رسید در انتظار', 'value' => $pendingReceipts, 'url' => '/admin/payment-receipts', 'tone' => $pendingReceipts ? 'warn' : 'ok'],
                ['label' => 'تأیید ایجنت', 'value' => $pendingApprovals, 'url' => '/admin/approvals', 'tone' => $pendingApprovals ? 'warn' : 'ok'],
                ['label' => 'اجرای ناموفق ۲۴h', 'value' => $failedRuns, 'url' => '/admin/agent-runs', 'tone' => $failedRuns ? 'danger' : 'ok'],
                ['label' => 'رخداد باز', 'value' => $openIncidents, 'url' => '/admin/care-incidents', 'tone' => $openIncidents ? 'danger' : 'ok'],
                ['label' => 'فاکتور باز', 'value' => $openInvoices, 'url' => '/admin/invoices', 'tone' => $openInvoices ? 'warn' : 'ok'],
                ['label' => 'جاب ناموفق', 'value' => $failedJobs, 'url' => '/admin/monitoring', 'tone' => $failedJobs ? 'danger' : 'ok'],
            ],
            'aiSpend' => $aiSpend,
            'recentRuns' => AgentRun::with('project')->latest()->limit(6)->get(),
            'recentUsers' => User::latest()->limit(5)->get(),
            'recentProjects' => Project::withCount('sites')->latest()->limit(5)->get(),
            'quickLinks' => [
                ['label' => 'بررسی رسیدها', 'url' => '/admin/payment-receipts', 'icon' => 'receipt'],
                ['label' => 'تأییدهای ایجنت', 'url' => '/admin/approvals', 'icon' => 'check'],
                ['label' => 'مسیریابی مدل‌ها', 'url' => '/admin/ai-routing-rules', 'icon' => 'route'],
                ['label' => 'تنظیمات اتصال‌ها', 'url' => '/admin/integration-settings', 'icon' => 'key'],
                ['label' => 'کاربران', 'url' => '/admin/users', 'icon' => 'users'],
                ['label' => 'مالی و فاکتورها', 'url' => '/admin/invoices', 'icon' => 'invoice'],
            ],
        ];
    }
}
