<?php

namespace App\Modules\Branding\Services;

use App\Models\BrandAsset;
use App\Models\BrandDiscovery;
use App\Models\Project;
use App\Support\SafeHttpClient;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class BrandImportService
{
    public function __construct(private readonly SafeHttpClient $http) {}

    public function importUrl(Project $project, ?BrandDiscovery $discovery, string $url): array
    {
        $url = trim($url);
        if (! filter_var($url, FILTER_VALIDATE_URL) || ! in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)) {
            throw new \RuntimeException('آدرس سایت معتبر نیست.');
        }

        $response = $this->http->get($url, 1_500_000, 15, 2);
        if (($response['status'] ?? 0) >= 400 || ($response['status'] ?? 0) === 0) {
            throw new \RuntimeException('دریافت صفحهٔ سایت ناموفق بود (HTTP '.($response['status'] ?? 0).').');
        }
        $html = (string) ($response['body'] ?? '');

        $title = '';
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $match)) {
            $title = trim(html_entity_decode(strip_tags($match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        $description = '';
        if (preg_match('/<meta[^>]+name=["\']description["\'][^>]+content=["\'](.*?)["\']/is', $html, $match)) {
            $description = trim(html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        $text = preg_replace('/<(script|style|noscript)[^>]*>.*?<\/\1>/is', ' ', $html) ?? $html;
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
        $text = mb_substr($text, 0, 12000);

        $asset = BrandAsset::create([
            'organization_id' => $project->organization_id,
            'project_id' => $project->id,
            'brand_kit_id' => null,
            'type' => 'url',
            'title' => $title ?: parse_url($url, PHP_URL_HOST),
            'url' => $url,
            'extracted_text' => $text,
            'analysis' => [
                'title' => $title,
                'description' => $description,
                'text_length' => mb_strlen($text),
                'imported_at' => now()->toIso8601String(),
            ],
        ]);

        if ($discovery) {
            $this->prefillFromImport($discovery, $asset);
        }

        return ['asset' => $asset, 'summary' => $asset->analysis];
    }

    public function importFile(Project $project, ?BrandDiscovery $discovery, UploadedFile $file, string $type): BrandAsset
    {
        $allowed = ['logo', 'book', 'catalog', 'file'];
        $type = in_array($type, $allowed, true) ? $type : 'file';

        $path = $file->store('brand-assets/'.$project->id, 'local');
        $extracted = null;

        if (in_array($file->getClientOriginalExtension(), ['txt', 'md', 'csv'], true)) {
            $extracted = mb_substr((string) file_get_contents(storage_path('app/'.$path)), 0, 12000);
        }

        $asset = BrandAsset::create([
            'organization_id' => $project->organization_id,
            'project_id' => $project->id,
            'type' => $type,
            'title' => $file->getClientOriginalName(),
            'url' => $path,
            'extracted_text' => $extracted,
            'analysis' => [
                'mime' => $file->getMimeType(),
                'size' => $file->getSize(),
                'extension' => $file->getClientOriginalExtension(),
                'imported_at' => now()->toIso8601String(),
            ],
        ]);

        if ($discovery && $type === 'logo') {
            \App\Models\BrandAnswer::query()->updateOrCreate(
                ['discovery_id' => $discovery->id, 'question_key' => 'visual.has_logo'],
                [
                    'chapter' => 'visual',
                    'value' => 'yes',
                    'source' => 'imported',
                    'skipped' => false,
                ],
            );
            app(BrandDiscoveryService::class)->recalculate($discovery);
        }

        return $asset;
    }

    private function prefillFromImport(BrandDiscovery $discovery, BrandAsset $asset): void
    {
        $title = (string) ($asset->analysis['title'] ?? '');
        if ($title === '') {
            return;
        }

        $existing = $discovery->answers()->where('question_key', 'business.name')->first();
        if ($existing && ! $existing->skipped && $existing->source === 'user') {
            return;
        }

        \App\Models\BrandAnswer::query()->updateOrCreate(
            ['discovery_id' => $discovery->id, 'question_key' => 'business.name'],
            [
                'chapter' => 'business',
                'value' => ['status' => 'has', 'text' => mb_substr($title, 0, 120)],
                'source' => 'imported',
                'confidence' => 60,
                'skipped' => false,
            ],
        );

        app(BrandDiscoveryService::class)->recalculate($discovery);
    }
}
