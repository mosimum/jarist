<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BrandAsset;
use App\Models\BrandDiscovery;
use App\Models\BrandKit;
use App\Models\BrandLogoCandidate;
use App\Models\BrandProposal;
use App\Models\Project;
use App\Modules\Branding\Services\BrandAdvisorService;
use App\Modules\Branding\Services\BrandBookService;
use App\Modules\Branding\Services\BrandDiscoveryService;
use App\Modules\Branding\Services\BrandImportService;
use App\Modules\Branding\Services\BrandKitService;
use App\Modules\Branding\Services\BrandLogoService;
use App\Modules\Branding\Services\BrandProposalService;
use App\Modules\Branding\Services\BrandQuestionEngine;
use App\Services\CreditService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BrandingController extends Controller
{
    public function __construct(
        private readonly BrandDiscoveryService $discovery,
        private readonly BrandAdvisorService $advisor,
        private readonly BrandProposalService $proposals,
        private readonly BrandKitService $kits,
        private readonly BrandBookService $books,
        private readonly BrandLogoService $logos,
        private readonly BrandImportService $imports,
        private readonly BrandQuestionEngine $questions,
        private readonly \App\Modules\Branding\Services\BrandMockupService $mockups,
        private readonly \App\Modules\Branding\Services\BrandMockupRenderService $mockupRender,
        private readonly CreditService $credits,
    ) {}

    public function show(Request $request, Project $project)
    {
        $discovery = BrandDiscovery::query()
            ->where('project_id', $project->id)
            ->latest('last_activity_at')
            ->first();

        $kit = BrandKit::query()->where('project_id', $project->id)->latest('created_at')->first();

        return ApiResponse::ok([
            'project' => $project->only(['id', 'name', 'industry', 'audience', 'brand']),
            'discovery' => $discovery ? $this->discovery->state($discovery) : null,
            'proposals' => $discovery ? $this->proposals->proposals($discovery) : [],
            'kit' => $kit ? $this->kitPayload($kit) : null,
            'versions' => $kit ? $this->kits->versions($kit) : [],
            'assets' => BrandAsset::query()->where('project_id', $project->id)->latest()->limit(20)->get()
                ->map(fn (BrandAsset $asset) => $this->assetPayload($asset))->all(),
        ]);
    }

    public function start(Request $request, Project $project)
    {
        $data = $request->validate(['mode' => ['nullable', 'in:new,existing']]);

        $discovery = $this->discovery->start($project, $data['mode'] ?? 'new');

        return ApiResponse::ok([
            'state' => $this->discovery->state($discovery),
            'proposals' => $this->proposals->proposals($discovery),
        ]);
    }

    public function state(Project $project, BrandDiscovery $discovery)
    {
        $this->ensureDiscovery($project, $discovery);

        $kit = isset($discovery->meta['kit_id']) ? BrandKit::find($discovery->meta['kit_id']) : null;

        return ApiResponse::ok([
            'state' => $this->discovery->state($discovery),
            'proposals' => $this->proposals->proposals($discovery),
            'chosen' => $this->proposals->chosen($discovery),
            'kit' => $kit ? $this->kitPayload($kit) : null,
        ]);
    }

    public function answers(Request $request, Project $project, BrandDiscovery $discovery)
    {
        $this->ensureDiscovery($project, $discovery);

        $data = $request->validate([
            'answers' => ['required', 'array'],
            'answers.*.key' => ['required', 'string', 'max:120'],
            'answers.*.value' => ['nullable'],
            'answers.*.skipped' => ['nullable', 'boolean'],
            'answers.*.note' => ['nullable', 'string', 'max:2000'],
        ]);

        $discovery = $this->discovery->saveAnswers($discovery, $data['answers']);

        return ApiResponse::ok(['state' => $this->discovery->state($discovery)]);
    }

    public function skip(Request $request, Project $project, BrandDiscovery $discovery)
    {
        $this->ensureDiscovery($project, $discovery);
        $data = $request->validate(['question_key' => ['required', 'string', 'max:120']]);

        $discovery = $this->discovery->skip($discovery, $data['question_key']);

        return ApiResponse::ok(['state' => $this->discovery->state($discovery)]);
    }

    public function hint(Request $request, Project $project, BrandDiscovery $discovery)
    {
        $this->ensureDiscovery($project, $discovery);
        $data = $request->validate(['question_key' => ['nullable', 'string', 'max:120']]);
        $key = $data['question_key'] ?? $discovery->current_question;

        if (! $key) {
            return ApiResponse::error('سؤال فعالی وجود ندارد.', 'no_question', 422);
        }

        try {
            $hint = $this->charged($request, $project, 1, 'راهنمای برندینگ', fn () => $this->advisor->hint($discovery, $key));
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 'hint_failed', 422);
        }

        return ApiResponse::ok($hint);
    }

    public function analyze(Request $request, Project $project, BrandDiscovery $discovery)
    {
        $this->ensureDiscovery($project, $discovery);

        try {
            $result = $this->charged($request, $project, 3, 'تحلیل شناخت برند', fn () => $this->advisor->analyze($discovery));
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 'analyze_failed', 422);
        }

        return ApiResponse::ok($result);
    }

    public function generateProposals(Request $request, Project $project, BrandDiscovery $discovery)
    {
        $this->ensureDiscovery($project, $discovery);

        try {
            $result = $this->charged($request, $project, 12, 'پیشنهادهای استراتژی برند', fn () => $this->proposals->generate($discovery));
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 'proposals_failed', 422);
        }

        return ApiResponse::ok([
            'proposals' => collect($result['proposals'])->map(fn ($p) => $this->proposals->serialize($p))->all(),
            'state' => $result['state'],
        ]);
    }

    public function selectProposal(Request $request, Project $project, BrandProposal $proposal)
    {
        if ($proposal->project_id !== $project->id) {
            return ApiResponse::error('پیشنهاد پیدا نشد.', 'not_found', 404);
        }

        $data = $request->validate([
            'option_key' => ['nullable', 'string', 'max:120'],
            'custom_value' => ['nullable'],
        ]);

        if (empty($data['option_key']) && ! isset($data['custom_value'])) {
            return ApiResponse::error('یک گزینه یا مقدار اختصاصی لازم است.', 'invalid_selection', 422);
        }

        try {
            $updated = $this->proposals->select($proposal, $data['option_key'] ?? null, $data['custom_value'] ?? null, $request->user());
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 'selection_failed', 422);
        }

        $discovery = BrandDiscovery::find($proposal->discovery_id);

        return ApiResponse::ok([
            'proposal' => $this->proposals->serialize($updated),
            'chosen' => $discovery ? $this->proposals->chosen($discovery) : [],
        ]);
    }

    public function finalize(Request $request, Project $project, BrandDiscovery $discovery)
    {
        $this->ensureDiscovery($project, $discovery);

        $state = $this->discovery->state($discovery);
        if (($state['question'] ?? null) !== null) {
            return ApiResponse::error('هنوز سؤال‌های لازم پاسخ داده نشده‌اند.', 'incomplete_discovery', 422);
        }

        if ($this->proposals->proposals($discovery) === []) {
            try {
                $this->proposals->generate($discovery);
            } catch (\Throwable) {
                // deterministic proposals are generated inside the service
            }
        }

        try {
            $kit = $this->charged($request, $project, 8, 'ساخت برندبوک نهایی', fn () => $this->kits->finalize($discovery, $project, $request->user()));
            $audit = $this->kits->audit($kit);
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 'finalize_failed', 422);
        }

        $discovery->forceFill(['stage' => 'logo'])->save();

        return ApiResponse::ok([
            'kit' => $this->kitPayload($kit->fresh()),
            'audit' => $this->auditPayload($audit),
            'versions' => $this->kits->versions($kit),
            'stage' => 'logo',
        ]);
    }

    public function approve(Request $request, Project $project, BrandKit $kit)
    {
        $this->ensureKit($project, $kit);

        try {
            $kit = $this->kits->approve($kit, $request->user());
            $audit = $this->kits->audit($kit);

            if ($kit->selected_logo_asset_id && ! empty($kit->palette['primary'] ?? null)) {
                $kit->forceFill(['completeness' => 100, 'status' => 'approved'])->save();
                $this->kits->syncProject($project, $kit->fresh());
            }
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 'approve_failed', 422);
        }

        return ApiResponse::ok([
            'kit' => $this->kitPayload($kit),
            'audit' => $this->auditPayload($audit),
            'versions' => $this->kits->versions($kit),
        ]);
    }

    public function qa(Project $project, BrandKit $kit)
    {
        $this->ensureKit($project, $kit);

        $audit = $this->kits->audit($kit);

        return ApiResponse::ok([
            'audit' => $this->auditPayload($audit),
            'kit' => $this->kitPayload($kit->fresh()),
        ]);
    }

    public function versions(Project $project, BrandKit $kit)
    {
        $this->ensureKit($project, $kit);

        return ApiResponse::ok(['versions' => $this->kits->versions($kit)]);
    }

    public function restore(Request $request, Project $project, BrandKit $kit)
    {
        $this->ensureKit($project, $kit);
        $data = $request->validate(['version' => ['required', 'integer', 'min:1']]);

        try {
            $kit = $this->kits->restore($kit, (int) $data['version'], $request->user());
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 'restore_failed', 422);
        }

        return ApiResponse::ok(['kit' => $this->kitPayload($kit), 'versions' => $this->kits->versions($kit)]);
    }

    public function knowledgeProfile(Project $project, BrandKit $kit)
    {
        $this->ensureKit($project, $kit);

        return ApiResponse::ok([
            'profile' => $kit->profile,
            'version' => $kit->version,
            'completeness' => $kit->completeness,
            'sources' => $kit->sources,
        ]);
    }

    public function book(Project $project, BrandKit $kit)
    {
        $this->ensureKit($project, $kit);

        $sections = array_map(fn ($section) => ['title' => $section[0], 'content' => $section[1]], $this->books->sections($kit, $project));

        return ApiResponse::ok([
            'kit' => $this->kitPayload($kit),
            'sections' => $sections,
            'html' => $this->books->renderHtml($kit, $project),
        ]);
    }

    public function export(Request $request, Project $project, BrandKit $kit)
    {
        $this->ensureKit($project, $kit);

        $format = $request->query('format', 'html');

        if ($format === 'json') {
            return response()->json([
                'profile' => $kit->profile,
                'version' => $kit->version,
                'exported_at' => now()->toIso8601String(),
            ], 200, ['Content-Disposition' => 'attachment; filename="brand-profile-'.$kit->id.'.json"']);
        }

        if ($format === 'zip') {
            return $this->exportZip($kit, $project);
        }

        $html = $this->books->renderHtml($kit, $project);

        if ($format === 'pdf') {
            try {
                $pdf = $this->books->exportPdf($kit, $project);
            } catch (\Throwable) {
                $pdf = null;
            }

            if ($pdf && is_file($pdf)) {
                return response()->download($pdf, 'brand-book-'.$kit->id.'.pdf')->deleteFileAfterSend(true);
            }

            return ApiResponse::error('تولید PDF در این محیط فعال نیست؛ خروجی HTML را دریافت کنید.', 'pdf_unavailable', 503);
        }

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="brand-book-'.$kit->id.'.html"',
        ]);
    }

    public function downloadLinks(Project $project, BrandKit $kit)
    {
        $this->ensureKit($project, $kit);

        $host = request()->getHost();
        if ($host && (
            str_ends_with($host, '.loca.lt')
            || str_ends_with($host, '.trycloudflare.com')
            || str_ends_with($host, '.serveousercontent.com')
        )) {
            \Illuminate\Support\Facades\URL::forceRootUrl('https://'.$host);
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        $links = [];
        foreach (['pdf', 'html', 'json', 'zip'] as $format) {
            $links[$format] = \Illuminate\Support\Facades\URL::temporarySignedRoute(
                'branding.signed-export',
                now()->addMinutes(20),
                ['kit' => $kit->id, 'format' => $format]
            );
        }

        return ApiResponse::ok(['links' => $links, 'expires_in' => 1200]);
    }

    public function signedExport(Request $request, BrandKit $kit, string $format)
    {
        $project = Project::findOrFail($kit->project_id);
        $format = in_array($format, ['pdf', 'html', 'json', 'zip'], true) ? $format : 'pdf';

        if ($format === 'json') {
            return response()->json([
                'profile' => $kit->profile,
                'version' => $kit->version,
                'exported_at' => now()->toIso8601String(),
            ], 200, ['Content-Disposition' => 'attachment; filename="brand-profile-'.$kit->id.'.json"']);
        }

        if ($format === 'zip') {
            return $this->exportZip($kit, $project);
        }

        $html = $this->books->renderHtml($kit, $project);

        if ($format === 'pdf') {
            try {
                $pdf = $this->books->exportPdf($kit, $project);
            } catch (\Throwable) {
                $pdf = null;
            }

            if ($pdf && is_file($pdf)) {
                return response()->download($pdf, 'brand-book-'.$kit->id.'.pdf')->deleteFileAfterSend(true);
            }
        }

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="brand-book-'.$kit->id.'.html"',
        ]);
    }

    public function logoConcepts(Request $request, Project $project)
    {
        $data = $request->validate([
            'kit_id' => ['nullable', 'string'],
            'direction' => ['nullable', 'string', 'max:300'],
        ]);

        $kit = isset($data['kit_id']) ? BrandKit::find($data['kit_id']) : BrandKit::query()->where('project_id', $project->id)->latest()->first();
        if ($kit) {
            $this->ensureKit($project, $kit);
        }

        try {
            $result = $this->charged($request, $project, 20, 'کانسپت‌های لوگو', fn () => $this->logos->concepts($project, $request->user(), $kit, $data['direction'] ?? null));
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 'logo_failed', 422);
        }

        return ApiResponse::ok([
            'assets' => collect($result['assets'])->map(fn ($entry) => [
                'id' => $entry['asset']->id,
                'style' => $entry['style'],
                'title' => $entry['asset']->title,
                'url' => \Illuminate\Support\Facades\URL::temporarySignedRoute('media.asset.inline', now()->addDay(), ['asset' => $entry['asset']->id]),
                'path' => $entry['asset']->disk_path,
            ])->all(),
            'kit' => $result['kit'] ? $this->kitPayload($result['kit']) : null,
        ]);
    }

    public function chat(Request $request, Project $project, BrandDiscovery $discovery)
    {
        $this->ensureDiscovery($project, $discovery);
        $data = $request->validate([
            'question_key' => ['required', 'string', 'max:120'],
            'message' => ['required', 'string', 'max:1200'],
        ]);

        $meta = $discovery->meta ?? [];
        $history = $meta['chat'][$data['question_key']] ?? [];

        try {
            $result = $this->charged($request, $project, 1, 'گفتگو با دستیار برند', fn () => $this->advisor->chat($discovery, $data['question_key'], $data['message'], $history));
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 'chat_failed', 422);
        }

        $history[] = ['role' => 'user', 'text' => $data['message']];
        $history[] = ['role' => 'assistant', 'text' => $result['reply']];
        $meta['chat'][$data['question_key']] = array_slice($history, -12);
        $discovery->forceFill(['meta' => $meta])->save();

        return ApiResponse::ok([
            'reply' => $result['reply'],
            'source' => $result['source'],
            'messages' => $history,
        ]);
    }

    public function colorSuggestions(Request $request, Project $project, BrandDiscovery $discovery)
    {
        $this->ensureDiscovery($project, $discovery);

        try {
            $palettes = $this->advisor->colorIdeas($discovery);
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 'colors_failed', 422);
        }

        return ApiResponse::ok(['palettes' => $palettes]);
    }

    public function logoCandidates(Request $request, Project $project, BrandKit $kit)
    {
        $this->ensureKit($project, $kit);
        $data = $request->validate([
            'direction' => ['nullable', 'string', 'max:400'],
        ]);

        $discovery = BrandDiscovery::where('project_id', $project->id)->latest('last_activity_at')->first();
        $existing = BrandLogoCandidate::where('brand_kit_id', $kit->id)->where('batch', 1)->count();

        if ($existing > 0) {
            return ApiResponse::ok([
                'candidates' => collect($this->logos->candidatesFor($kit))->map(fn (BrandLogoCandidate $candidate) => $this->candidatePayload($candidate))->all(),
                'kit' => $this->kitPayload($kit),
            ]);
        }

        try {
            $result = $this->charged($request, $project, 15, 'ساخت ۳ کانسپت لوگو', fn () => $this->logos->candidates($project, $kit, $discovery, $request->user(), $data['direction'] ?? null));
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 'logo_failed', 422);
        }

        return ApiResponse::ok([
            'candidates' => collect($result['candidates'])->map(fn (BrandLogoCandidate $candidate) => $this->candidatePayload($candidate))->all(),
            'kit' => $this->kitPayload($result['kit'] ?? $kit),
        ]);
    }

    public function selectLogo(Request $request, Project $project, BrandKit $kit, BrandLogoCandidate $candidate)
    {
        $this->ensureKit($project, $kit);

        if ($candidate->brand_kit_id !== $kit->id) {
            return ApiResponse::error('لوگو پیدا نشد.', 'not_found', 404);
        }

        $kit = $this->logos->select($kit, $candidate);
        BrandDiscovery::where('project_id', $project->id)->latest('last_activity_at')->first()?->forceFill(['stage' => 'visual'])->save();

        return ApiResponse::ok([
            'kit' => $this->kitPayload($kit),
            'candidate' => $this->candidatePayload($candidate->fresh()),
            'stage' => 'visual',
        ]);
    }

    public function regenerateLogo(Request $request, Project $project, BrandKit $kit)
    {
        $this->ensureKit($project, $kit);
        $data = $request->validate(['feedback' => ['required', 'string', 'max:800']]);
        $discovery = BrandDiscovery::where('project_id', $project->id)->latest('last_activity_at')->first();

        try {
            $candidate = $this->charged($request, $project, 5, 'بازتولید لوگو', fn () => $this->logos->regenerate($project, $kit, $discovery, $request->user(), $data['feedback']));
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 'logo_failed', 422);
        }

        return ApiResponse::ok([
            'candidate' => $this->candidatePayload($candidate),
            'kit' => $this->kitPayload($kit->fresh()),
            'cost' => 5,
        ]);
    }

    public function logoList(Project $project, BrandKit $kit)
    {
        $this->ensureKit($project, $kit);

        return ApiResponse::ok([
            'candidates' => collect($this->logos->candidatesFor($kit))->map(fn (BrandLogoCandidate $candidate) => $this->candidatePayload($candidate))->all(),
            'selected' => $kit->selected_logo_asset_id,
        ]);
    }

    private function candidatePayload(BrandLogoCandidate $candidate): array
    {
        return [
            'id' => $candidate->id,
            'asset_id' => $candidate->asset_id,
            'style' => $candidate->style,
            'status' => $candidate->status,
            'batch' => $candidate->batch,
            'feedback' => $candidate->feedback,
            'credit_cost' => $candidate->credit_cost,
            'url' => $candidate->asset_id
                ? \Illuminate\Support\Facades\URL::temporarySignedRoute('media.asset.inline', now()->addDay(), ['asset' => $candidate->asset_id])
                : null,
        ];
    }

    public function manual(Request $request, Project $project)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'entity' => ['nullable', 'in:personal,company,organization'],
            'industry' => ['nullable', 'string', 'max:80'],
            'products' => ['nullable', 'string', 'max:2000'],
            'audience' => ['nullable', 'string', 'max:500'],
            'purpose' => ['nullable', 'string', 'max:1000'],
            'values' => ['nullable', 'array'],
            'colors' => ['nullable', 'array'],
            'style' => ['nullable', 'array'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'string', 'max:120'],
            'website' => ['nullable', 'string', 'max:200'],
            'address' => ['nullable', 'string', 'max:500'],
            'socials' => ['nullable', 'array'],
        ]);

        try {
            $result = $this->charged($request, $project, 5, 'ثبت دستی اطلاعات برند', function () use ($project, $data, $request) {
                $discovery = $this->discovery->start($project, 'new');
                $answers = [
                    ['key' => 'business.name', 'value' => ['status' => 'has', 'text' => $data['name']]],
                    ['key' => 'brand.entity', 'value' => $data['entity'] ?? 'company'],
                    ['key' => 'business.industry', 'value' => $data['industry'] ?? ''],
                    ['key' => 'business.products', 'value' => $data['products'] ?? ''],
                    ['key' => 'audience.who', 'value' => $data['audience'] ? [$data['audience']] : []],
                    ['key' => 'strategy.purpose', 'value' => $data['purpose'] ?? ''],
                    ['key' => 'strategy.values', 'value' => $data['values'] ?? []],
                    ['key' => 'visual.colors', 'value' => $data['colors'] ?? []],
                    ['key' => 'visual.style', 'value' => $data['style'] ?? []],
                    ['key' => 'contact.details', 'value' => [
                        'phone' => $data['phone'] ?? '',
                        'email' => $data['email'] ?? '',
                        'website' => $data['website'] ?? '',
                        'address' => $data['address'] ?? '',
                        'socials' => $data['socials'] ?? [],
                    ]],
                ];
                $discovery = $this->discovery->saveAnswers($discovery, $answers);
                $guard = 0;
                while ($question = $this->questions->nextQuestion($discovery->fresh())) {
                    $this->discovery->skip($discovery->fresh(), $question['key']);
                    if (++$guard > 100) break;
                }
                $kit = $this->kits->finalize($discovery->fresh(), $project, $request->user());
                $discovery->fresh()->forceFill(['stage' => 'logo'])->save();

                return $kit;
            });
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 'manual_failed', 422);
        }

        return ApiResponse::ok(['kit' => $this->kitPayload($result), 'stage' => 'logo']);
    }

    public function mockup(Project $project, BrandKit $kit)
    {
        $this->ensureKit($project, $kit);

        try {
            $path = $this->mockups->render($kit);
        } catch (\Throwable $e) {
            return ApiResponse::error('ساخت موکاپ ناموفق بود.', 'mockup_failed', 422);
        }

        if (! $path) {
            return ApiResponse::error('ساخت موکاپ در این محیط فعال نیست.', 'mockup_unavailable', 503);
        }

        $disk = \Illuminate\Support\Facades\Storage::disk('public');
        $data = 'data:image/png;base64,'.base64_encode((string) $disk->get($path));

        return ApiResponse::ok(['url' => $data, 'path' => $path]);
    }

    public function realMockups(Project $project, BrandKit $kit)
    {
        $this->ensureKit($project, $kit);

        try {
            $items = $this->mockupRender->render($kit);
        } catch (\Throwable) {
            $items = [];
        }

        $items = array_map(function (array $item) use ($kit) {
            $item['url'] = \Illuminate\Support\Facades\URL::temporarySignedRoute(
                'branding.mockup-file',
                now()->addHours(6),
                ['kit' => $kit->id, 'template' => $item['id']]
            );

            return $item;
        }, $items);

        return ApiResponse::ok(['mockups' => $items]);
    }

    public function mockupFile(BrandKit $kit, \App\Models\BrandMockupTemplate $template)
    {
        $path = 'brand-mockups/rendered/'.$kit->id.'/'.$template->id.'.png';
        $disk = \Illuminate\Support\Facades\Storage::disk('public');

        if (! $disk->exists($path)) {
            abort(404);
        }

        return response()->file($disk->path($path), ['Content-Type' => 'image/png']);
    }

    public function visual(Request $request, Project $project, BrandKit $kit)
    {
        $this->ensureKit($project, $kit);
        $data = $request->validate([
            'colors' => ['required', 'array', 'min:1'],
            'colors.*' => ['string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'typography' => ['nullable', 'array'],
            'mockup_path' => ['nullable', 'string'],
        ]);

        $colors = array_values(array_unique(array_map('strtoupper', $data['colors'])));
        $palette = [
            'primary' => $colors[0],
            'accent' => $colors[1] ?? $colors[0],
            'primary_dark' => $colors[2] ?? $colors[0],
            'surface' => '#F7F9F6',
            'graphite' => '#202522',
            'soft' => '#F7F9F6',
        ];
        $profile = $kit->profile ?? [];
        $profile['visual']['colors'] = $palette;
        $profile['visual']['colors_input'] = implode('، ', $colors);
        if (! empty($data['typography'])) {
            $profile['visual']['fonts'] = array_merge((array) ($profile['visual']['fonts'] ?? []), $data['typography']);
        }

        $kit->forceFill([
            'palette' => $palette,
            'profile' => $profile,
            'typography' => $profile['visual']['fonts'] ?? $kit->typography,
            'mockup_path' => $data['mockup_path'] ?? $kit->mockup_path,
            'status' => $kit->selected_logo_asset_id ? 'complete' : 'draft',
            'completeness' => $kit->selected_logo_asset_id ? 100 : max(80, (int) $kit->completeness),
        ])->save();

        $this->kits->snapshot($kit, $request->user(), 'تکمیل هویت بصری');
        $this->kits->syncProject($project, $kit);
        BrandDiscovery::where('project_id', $project->id)->latest('last_activity_at')->first()?->forceFill(['stage' => 'final'])->save();

        return ApiResponse::ok(['kit' => $this->kitPayload($kit->fresh()), 'stage' => 'final']);
    }

    public function importUrl(Request $request, Project $project)
    {
        $data = $request->validate([
            'url' => ['required', 'string', 'max:2000'],
            'discovery_id' => ['nullable', 'string'],
        ]);

        $discovery = isset($data['discovery_id']) ? BrandDiscovery::find($data['discovery_id']) : null;
        if ($discovery) {
            $this->ensureDiscovery($project, $discovery);
        }

        try {
            $result = $this->charged($request, $project, 3, 'وارد کردن اطلاعات سایت', fn () => $this->imports->importUrl($project, $discovery, $data['url']));
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 'import_failed', 422);
        }

        return ApiResponse::ok([
            'asset' => $this->assetPayload($result['asset']),
            'summary' => $result['summary'],
            'state' => $discovery ? $this->discovery->state($discovery->fresh()) : null,
        ]);
    }

    public function importFile(Request $request, Project $project)
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:10240'],
            'type' => ['nullable', 'in:logo,book,catalog,file'],
            'discovery_id' => ['nullable', 'string'],
        ]);

        $discovery = isset($data['discovery_id']) ? BrandDiscovery::find($data['discovery_id']) : null;
        if ($discovery) {
            $this->ensureDiscovery($project, $discovery);
        }

        try {
            $asset = $this->charged($request, $project, 1, 'آپلود فایل برند', fn () => $this->imports->importFile($project, $discovery, $request->file('file'), $data['type'] ?? 'file'));
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 'upload_failed', 422);
        }

        return ApiResponse::ok([
            'asset' => $this->assetPayload($asset),
            'state' => $discovery ? $this->discovery->state($discovery->fresh()) : null,
        ]);
    }

    public function update(Request $request, Project $project, BrandKit $kit)
    {
        $this->ensureKit($project, $kit);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:160'],
            'tagline' => ['nullable', 'string', 'max:190'],
            'positioning' => ['nullable', 'string'],
            'voice' => ['nullable', 'string'],
            'palette' => ['nullable', 'array'],
            'typography' => ['nullable', 'array'],
            'guidelines' => ['nullable', 'array'],
            'profile' => ['nullable', 'array'],
            'status' => ['sometimes', 'in:draft,approved,archived'],
        ]);

        if (isset($data['profile'])) {
            $data['completeness'] = app(\App\Modules\Branding\Services\BrandKnowledgeService::class)->completeness($data['profile']);
        }

        $wasApproved = $kit->status === 'approved';
        $kit->update($data);

        if ($wasApproved) {
            $kit->forceFill(['status' => 'draft', 'version' => (int) $kit->version + 1, 'approved_at' => null, 'approved_by' => null])->save();
        }

        $this->kits->snapshot($kit, $request->user(), 'ویرایش دستی برندبوک');
        $this->kits->syncProject($project, $kit);

        return ApiResponse::ok($this->kitPayload($kit->fresh()));
    }

    public function generate(Request $request, Project $project)
    {
        $data = $request->validate(['prompt' => ['nullable', 'string', 'max:1000']]);

        try {
            $kit = $this->charged(
                $request,
                $project,
                5,
                'ساخت سریع برند',
                fn () => app(\App\Modules\Branding\Services\BrandingService::class)->generate($project, $data['prompt'] ?? 'برند '.$project->name),
            );
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 'generation_failed', 422);
        }

        return ApiResponse::created($this->kitPayload($kit));
    }

    private function exportZip(BrandKit $kit, Project $project)
    {
        $dir = storage_path('app/tmp');
        if (! is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }

        $path = $dir.'/brand-kit-'.$kit->id.'.zip';
        $zip = new \ZipArchive();
        if ($zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return ApiResponse::error('ساخت پکیج خروجی ناموفق بود.', 'zip_failed', 500);
        }

        $zip->addFromString('brand-profile.json', json_encode($kit->profile, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        $zip->addFromString('palette.json', json_encode($kit->palette, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        $zip->addFromString('typography.json', json_encode($kit->typography, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        $zip->addFromString('voice-guide.txt', (string) ($kit->profile['verbal']['voice'] ?? $kit->voice));
        $zip->addFromString('brand-book.html', $this->books->renderHtml($kit, $project));
        $zip->addFromString('README.txt', "Jarist brand package\nVersion: {$kit->version}\nExported: ".now()->toIso8601String()."\n\nFiles: brand-profile.json, palette.json, typography.json, voice-guide.txt, brand-book.html, logos/*");

        $variants = $kit->logo_variants['variants'] ?? [];
        foreach ((array) $variants as $index => $variant) {
            if (! is_array($variant) || empty($variant['path'])) {
                continue;
            }

            $disk = \Illuminate\Support\Facades\Storage::disk('local');
            if (! $disk->exists($variant['path'])) {
                continue;
            }

            $extension = pathinfo($variant['path'], PATHINFO_EXTENSION) ?: 'png';
            $style = preg_replace('/[^a-z0-9_-]/i', '', (string) ($variant['style'] ?? 'logo-'.($index + 1)));
            $zip->addFile($disk->path($variant['path']), 'logos/'.$style.'.'.$extension);
        }

        $zip->close();

        return response()->download($path, 'brand-kit-'.$kit->version.'.zip')->deleteFileAfterSend(true);
    }

    private function charged(Request $request, Project $project, int $amount, string $reason, callable $callback): mixed
    {
        $organization = $request->attributes->get('organization') ?? $project->organization;
        $reservation = $this->credits->reserve(
            $organization,
            $amount,
            $reason,
            'brand-'.Str::uuid()->toString(),
            $project->id,
            $request->user(),
        );

        try {
            $result = $callback();
            $this->credits->capture($reservation);

            return $result;
        } catch (\Throwable $e) {
            try {
                $this->credits->release($reservation, 'branding_action_failed');
            } catch (\Throwable) {
                // keep original error
            }
            throw $e;
        }
    }

    private function ensureDiscovery(Project $project, BrandDiscovery $discovery): void
    {
        if ($discovery->project_id !== $project->id || $discovery->organization_id !== $project->organization_id) {
            abort(404);
        }
    }

    private function ensureKit(Project $project, BrandKit $kit): void
    {
        if ($kit->project_id !== $project->id || $kit->organization_id !== $project->organization_id) {
            abort(404);
        }
    }

    private function kitPayload(BrandKit $kit): array
    {
        $logoVariants = $kit->logo_variants;
        if (is_array($logoVariants) && isset($logoVariants['variants']) && is_array($logoVariants['variants'])) {
            $logoVariants['variants'] = array_map(function ($variant) {
                if (is_array($variant) && ! empty($variant['asset_id'])) {
                    $variant['url'] = \Illuminate\Support\Facades\URL::temporarySignedRoute('media.asset.inline', now()->addDay(), ['asset' => $variant['asset_id']]);
                }
                return $variant;
            }, $logoVariants['variants']);
        }

        return [
            'id' => $kit->id,
            'name' => $kit->name,
            'status' => $kit->status,
            'version' => $kit->version,
            'tagline' => $kit->tagline,
            'positioning' => $kit->positioning,
            'voice' => $kit->voice,
            'palette' => $kit->palette,
            'typography' => $kit->typography,
            'audience' => $kit->audience,
            'values' => $kit->values,
            'guidelines' => $kit->guidelines,
            'logo_variants' => $logoVariants,
            'selected_logo_asset_id' => $kit->selected_logo_asset_id,
            'selected_logo_url' => $kit->selected_logo_asset_id
                ? \Illuminate\Support\Facades\URL::temporarySignedRoute('media.asset.inline', now()->addDay(), ['asset' => $kit->selected_logo_asset_id])
                : null,
            'profile' => $kit->profile,
            'completeness' => $kit->completeness,
            'sources' => $kit->sources,
            'approved_at' => $kit->approved_at,
            'created_at' => $kit->created_at,
            'updated_at' => $kit->updated_at,
        ];
    }

    private function auditPayload(\App\Models\BrandAudit $audit): array
    {
        return [
            'id' => $audit->id,
            'score' => $audit->score,
            'issues' => $audit->issues,
            'checked_at' => $audit->created_at,
        ];
    }

    private function assetPayload(BrandAsset $asset): array
    {
        return [
            'id' => $asset->id,
            'type' => $asset->type,
            'title' => $asset->title,
            'url' => $asset->url,
            'analysis' => $asset->analysis,
            'created_at' => $asset->created_at,
        ];
    }
}
