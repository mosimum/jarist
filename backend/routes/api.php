<?php

use App\Http\Controllers\Api\V1\ApprovalController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BrandingController;
use App\Http\Controllers\Api\V1\CareController;
use App\Http\Controllers\Api\V1\ContentController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\MarketingController;
use App\Http\Controllers\Api\V1\MediaController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\OptimizeController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ProjectController;
use App\Http\Controllers\Api\V1\RunController;
use App\Http\Controllers\Api\V1\SeoController;
use App\Http\Controllers\Api\V1\SiteController;
use App\Http\Controllers\Api\V1\ThreadController;
use App\Http\Controllers\Api\V1\WalletController;
use App\Http\Controllers\Api\V1\WebController;
use App\Http\Controllers\Api\V1\WorkflowController;
use App\Models\Plan;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/ping', fn () => response()->json([
        'data' => ['status' => 'ok', 'time' => now()->toIso8601String()],
        'meta' => ['request_id' => request()->attributes->get('request_id')],
        'errors' => [],
    ]));

    Route::get('/plans', function () {
        return response()->json([
            'data' => Plan::where('is_active', true)->orderBy('sort')->get(),
            'meta' => ['request_id' => request()->attributes->get('request_id')],
            'errors' => [],
        ]);
    });

    Route::post('/auth/otp/send', [AuthController::class, 'sendOtp'])->middleware('throttle:6,1');
    Route::post('/auth/otp/verify', [AuthController::class, 'verifyOtp'])->middleware('throttle:12,1');

    Route::get('/payments/zarinpal/callback', [PaymentController::class, 'callback']);
    Route::get('/integrations/google/callback', [\App\Http\Controllers\Api\V1\IntegrationController::class, 'googleCallback']);
    Route::get('/media/receipt/{receipt}', [PaymentController::class, 'receipt'])->name('media.receipt')->middleware('signed');
    Route::get('/media/asset/{asset}/download', [MediaController::class, 'download'])->name('media.asset')->middleware('signed');
    Route::get('/media/asset/{asset}/inline', [MediaController::class, 'inline'])->name('media.asset.inline')->middleware('signed');

    Route::middleware(['auth:sanctum', 'org', 'throttle:240,1'])->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::get('/account/export', [\App\Http\Controllers\Api\V1\AccountController::class, 'export']);
        Route::post('/account/delete-request', [\App\Http\Controllers\Api\V1\AccountController::class, 'requestDeletion']);        Route::patch('/auth/profile', [AuthController::class, 'profile']);
        Route::post('/auth/onboarding', [AuthController::class, 'onboarding']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::post('/auth/logout-all', [AuthController::class, 'logoutAll']);

        Route::get('/dashboard', [DashboardController::class, 'overview']);

        Route::get('/integrations/google/redirect', [\App\Http\Controllers\Api\V1\IntegrationController::class, 'googleRedirect']);

        Route::get('/projects', [ProjectController::class, 'index']);
        Route::post('/projects', [ProjectController::class, 'store']);
        Route::get('/projects/{project}', [ProjectController::class, 'show']);
        Route::patch('/projects/{project}', [ProjectController::class, 'update']);
        Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->middleware('project');

        Route::prefix('/projects/{project}')->middleware('project')->group(function () {
            Route::get('/sites', [SiteController::class, 'index']);
            Route::post('/sites', [SiteController::class, 'store']);
            Route::get('/sites/{site}', [SiteController::class, 'show']);
            Route::patch('/sites/{site}', [SiteController::class, 'update']);
            Route::delete('/sites/{site}', [SiteController::class, 'destroy']);
            Route::post('/sites/{site}/verify', [SiteController::class, 'verify']);
            Route::get('/sites/{site}/connector', [SiteController::class, 'connector']);

            Route::prefix('/seo')->group(function () {
                Route::get('/overview', [SeoController::class, 'overview']);
                Route::get('/audits', [SeoController::class, 'audits']);
                Route::get('/audits/{audit}', [SeoController::class, 'audit']);
                Route::post('/audits/run', [SeoController::class, 'runAudit']);
                Route::get('/findings', [SeoController::class, 'findings']);
                Route::get('/changes', [SeoController::class, 'changes']);
                Route::post('/findings/{finding}/fix', [SeoController::class, 'fixFinding']);
                Route::post('/findings/{finding}/ignore', [SeoController::class, 'ignoreFinding']);
                Route::post('/changes/{change}/rollback', [SeoController::class, 'rollbackChange']);
                Route::get('/keywords', [SeoController::class, 'keywords']);
                Route::post('/keywords/discover', [SeoController::class, 'discoverKeywords']);
                Route::get('/competitors', [SeoController::class, 'competitors']);
                Route::post('/competitors', [SeoController::class, 'addCompetitor']);
                Route::post('/competitors/{competitor}/analyze', [SeoController::class, 'analyzeCompetitor']);
                Route::get('/content', [SeoController::class, 'content']);
                Route::get('/rank', [SeoController::class, 'rank']);
                Route::get('/reports', [SeoController::class, 'reports']);
                Route::get('/gsc', [SeoController::class, 'gscStatus']);
                Route::post('/indexnow', [SeoController::class, 'indexNow']);
                Route::post('/gsc/connect', [SeoController::class, 'gscConnect']);
                Route::post('/gsc/import', [SeoController::class, 'importGsc']);
                Route::post('/gsc/{property}/sync', [SeoController::class, 'gscSync']);
            });

            Route::prefix('/optimize')->group(function () {
                Route::get('/overview', [OptimizeController::class, 'overview']);
                Route::post('/audits', [OptimizeController::class, 'audit']);
                Route::get('/checks', [OptimizeController::class, 'checks']);
                Route::get('/issues', [OptimizeController::class, 'issues']);
                Route::get('/products', [OptimizeController::class, 'products']);
                Route::post('/products/{product}/fix', [OptimizeController::class, 'fixProduct']);
                Route::get('/monitor', [OptimizeController::class, 'monitor']);
                Route::post('/pagespeed', [OptimizeController::class, 'pagespeed']);
            });

            Route::prefix('/care')->group(function () {
                Route::get('/overview', [CareController::class, 'overview']);
                Route::post('/checks', [CareController::class, 'runChecks']);
                Route::get('/checks', [CareController::class, 'checks']);
                Route::get('/backups', [CareController::class, 'backups']);
                Route::post('/backups', [CareController::class, 'createBackup']);
                Route::get('/incidents', [CareController::class, 'incidents']);
                Route::get('/incidents/{incident}', [CareController::class, 'incident']);
                Route::post('/incidents/{incident}/resolve', [CareController::class, 'resolveIncident']);
                Route::get('/tickets', [CareController::class, 'tickets']);
                Route::post('/tickets', [CareController::class, 'storeTicket']);
                Route::get('/tickets/{ticket}', [CareController::class, 'ticket']);
                Route::post('/tickets/{ticket}/reply', [CareController::class, 'replyTicket']);
            });

            Route::get('/branding', [BrandingController::class, 'show']);
            Route::post('/branding/generate', [BrandingController::class, 'generate']);
            Route::post('/branding/discovery', [BrandingController::class, 'start']);
            Route::post('/branding/manual', [BrandingController::class, 'manual']);
            Route::get('/branding/discovery/{discovery}', [BrandingController::class, 'state']);
            Route::patch('/branding/discovery/{discovery}/answers', [BrandingController::class, 'answers']);
            Route::post('/branding/discovery/{discovery}/skip', [BrandingController::class, 'skip']);
            Route::post('/branding/discovery/{discovery}/hint', [BrandingController::class, 'hint']);
            Route::post('/branding/discovery/{discovery}/analyze', [BrandingController::class, 'analyze']);
            Route::post('/branding/discovery/{discovery}/chat', [BrandingController::class, 'chat']);
            Route::post('/branding/discovery/{discovery}/colors', [BrandingController::class, 'colorSuggestions']);
            Route::get('/branding/{kit}/logo-candidates', [BrandingController::class, 'logoList']);
            Route::post('/branding/{kit}/logo-candidates', [BrandingController::class, 'logoCandidates']);
            Route::post('/branding/{kit}/logo-candidates/{candidate}/select', [BrandingController::class, 'selectLogo']);
            Route::post('/branding/{kit}/logo-regenerate', [BrandingController::class, 'regenerateLogo']);
            Route::post('/branding/{kit}/visual', [BrandingController::class, 'visual']);
            Route::get('/branding/{kit}/mockup', [BrandingController::class, 'mockup']);
            Route::get('/branding/{kit}/real-mockups', [BrandingController::class, 'realMockups']);
            Route::post('/branding/discovery/{discovery}/proposals', [BrandingController::class, 'generateProposals']);
            Route::post('/branding/discovery/{discovery}/finalize', [BrandingController::class, 'finalize']);
            Route::post('/branding/proposals/{proposal}/select', [BrandingController::class, 'selectProposal']);
            Route::post('/branding/import-url', [BrandingController::class, 'importUrl']);
            Route::post('/branding/import-file', [BrandingController::class, 'importFile']);
            Route::post('/branding/logo-concepts', [BrandingController::class, 'logoConcepts']);
            Route::get('/branding/{kit}/export', [BrandingController::class, 'export']);
            Route::get('/branding/{kit}/download-links', [BrandingController::class, 'downloadLinks']);
            Route::get('/branding/{kit}/book', [BrandingController::class, 'book']);
            Route::get('/branding/{kit}/knowledge-profile', [BrandingController::class, 'knowledgeProfile']);
            Route::get('/branding/{kit}/versions', [BrandingController::class, 'versions']);
            Route::post('/branding/{kit}/versions/restore', [BrandingController::class, 'restore']);
            Route::post('/branding/{kit}/approve', [BrandingController::class, 'approve']);
            Route::post('/branding/{kit}/qa', [BrandingController::class, 'qa']);
            Route::patch('/branding/{kit}', [BrandingController::class, 'update']);

            Route::get('/web-projects', [WebController::class, 'index']);
            Route::post('/web-projects', [WebController::class, 'store']);
            Route::get('/web-projects/{webProject}', [WebController::class, 'show']);
            Route::post('/web-projects/{webProject}/publish', [WebController::class, 'publish']);
            Route::patch('/web-projects/{webProject}/pages/{page}', [WebController::class, 'updatePage']);

            Route::get('/campaigns', [MarketingController::class, 'index']);
            Route::post('/campaigns', [MarketingController::class, 'store']);
            Route::get('/campaigns/{campaign}', [MarketingController::class, 'show']);
            Route::patch('/campaigns/{campaign}', [MarketingController::class, 'update']);
            Route::post('/campaigns/{campaign}/metrics', [MarketingController::class, 'storeMetric']);
            Route::post('/campaigns/{campaign}/metrics/bulk', [MarketingController::class, 'bulkMetrics']);
            Route::get('/campaigns/{campaign}/report', [MarketingController::class, 'report']);
        });

        Route::get('/threads', [ThreadController::class, 'index']);
        Route::post('/threads', [ThreadController::class, 'store']);
        Route::get('/threads/{thread}', [ThreadController::class, 'show']);
        Route::patch('/threads/{thread}', [ThreadController::class, 'update']);
        Route::delete('/threads/{thread}', [ThreadController::class, 'destroy']);
        Route::post('/threads/{thread}/messages', [ThreadController::class, 'sendMessage'])->middleware('idempotency');

        Route::get('/runs', [RunController::class, 'index']);
        Route::get('/runs/{run}', [RunController::class, 'show']);
        Route::post('/runs/{run}/cancel', [RunController::class, 'cancel']);

        Route::get('/approvals', [ApprovalController::class, 'index']);
        Route::get('/approvals/{approval}', [ApprovalController::class, 'show']);
        Route::post('/approvals/{approval}/approve', [ApprovalController::class, 'approve']);
        Route::post('/approvals/{approval}/reject', [ApprovalController::class, 'reject']);

        Route::get('/wallet', [WalletController::class, 'summary']);
        Route::get('/wallet/ledger', [WalletController::class, 'ledger']);
        Route::post('/wallet/topup', [WalletController::class, 'topUp']);
        Route::post('/wallet/subscribe', [WalletController::class, 'subscribe']);
        Route::get('/wallet/receipts', [WalletController::class, 'receipts']);
        Route::get('/invoices', [WalletController::class, 'invoices']);
        Route::get('/invoices/{invoice}', [WalletController::class, 'invoice']);
        Route::get('/invoices/{invoice}/payment-instructions', [WalletController::class, 'paymentInstructions']);
        Route::post('/invoices/{invoice}/pay', [WalletController::class, 'pay'])->middleware('idempotency');
        Route::post('/invoices/{invoice}/receipt', [WalletController::class, 'submitReceipt']);

        Route::get('/content/items', [ContentController::class, 'index']);
        Route::post('/content/items', [ContentController::class, 'generate']);
        Route::get('/content/items/{item}', [ContentController::class, 'show']);
        Route::patch('/content/items/{item}', [ContentController::class, 'update']);
        Route::post('/content/items/{item}/publish', [ContentController::class, 'publish']);
        Route::post('/content/items/{item}/image', [ContentController::class, 'image']);
        Route::get('/content/calendar', [ContentController::class, 'calendar']);
        Route::post('/content/calendar', [ContentController::class, 'storeCalendar']);

        Route::get('/media', [MediaController::class, 'index']);
        Route::post('/media', [MediaController::class, 'upload']);
        Route::post('/media/generate', [MediaController::class, 'generate']);
        Route::get('/media/{asset}', [MediaController::class, 'show']);
        Route::delete('/media/{asset}', [MediaController::class, 'destroy']);

        Route::get('/workflow/templates', [WorkflowController::class, 'templates']);
        Route::get('/workflows', [WorkflowController::class, 'index']);
        Route::post('/workflows', [WorkflowController::class, 'store']);
        Route::get('/workflows/{workflow}', [WorkflowController::class, 'show']);
        Route::patch('/workflows/{workflow}', [WorkflowController::class, 'update']);
        Route::post('/workflows/{workflow}/activate', [WorkflowController::class, 'activate']);
        Route::post('/workflows/{workflow}/run', [WorkflowController::class, 'run']);
        Route::get('/workflows/{workflow}/runs', [WorkflowController::class, 'runs']);
        Route::get('/workflows/{workflow}/runs/{run}', [WorkflowController::class, 'runShow']);

        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead']);
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
    });
});

Route::prefix('v1')->group(function () {
    Route::get('/branding/{kit}/signed-export/{format}', [BrandingController::class, 'signedExport'])->middleware('signed')->name('branding.signed-export');
    Route::get('/branding/{kit}/mockup-file/{template}', [BrandingController::class, 'mockupFile'])->middleware('signed')->name('branding.mockup-file');
});
