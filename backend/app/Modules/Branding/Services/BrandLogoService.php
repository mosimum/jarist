<?php

namespace App\Modules\Branding\Services;

use App\Models\BrandDiscovery;
use App\Models\BrandKit;
use App\Models\BrandLogoCandidate;
use App\Models\MediaAsset;
use App\Models\Organization;
use App\Models\Project;
use App\Models\User;
use App\Services\CreditService;
use App\Services\MediaGenerationService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BrandLogoService
{
    public function __construct(
        private readonly MediaGenerationService $media,
        private readonly LogoArtService $art,
        private readonly CreditService $credits,
    ) {}

    /**
     * Generate 3 logo candidates for the guided logo step.
     *
     * @return array{candidates: array, kit: ?BrandKit}
     */
    public function candidates(
        Project $project,
        ?BrandKit $kit,
        ?BrandDiscovery $discovery,
        User $user,
        ?string $direction = null,
        int $batch = 1,
    ): array {
        $palette = (array) ($kit?->palette ?? ($project->brand['palette'] ?? []));
        $name = $kit?->profile['basic']['name'] ?? $project->name;

        $styles = [
            'minimal' => 'Minimal geometric mark, simple silhouette, strong negative space',
            'abstract' => 'Abstract flowing symbol, soft curves, memorable and scalable',
            'monogram' => 'Elegant monogram or letterform mark, balanced and premium',
        ];

        $concepts = [];
        foreach ($styles as $style => $hint) {
            $prompt = "Professional logo mark for {$name}. {$hint}. Flat vector style, no text, centered, simple enough to work at 16px, one primary color plus one accent, transparent background."
                .($direction ? ' Direction: '.$direction.'.' : '');

            $asset = $this->renderAsset($project, $user, $palette, $style, trim(($direction ?? '').' '.$prompt));

            $candidate = BrandLogoCandidate::create([
                'discovery_id' => $discovery?->id,
                'brand_kit_id' => $kit?->id,
                'asset_id' => $asset->id,
                'prompt' => $prompt,
                'style' => $style,
                'status' => 'candidate',
                'batch' => $batch,
                'credit_cost' => 4,
            ]);

            $concepts[] = $candidate;
        }

        $this->charge($project, $user, 12, 'طراحی لوگو', 'branding:logo:'.$kit?->id.':'.$batch, $kit?->id);

        return ['candidates' => $concepts, 'kit' => $kit];
    }

    public function regenerate(
        Project $project,
        BrandKit $kit,
        ?BrandDiscovery $discovery,
        User $user,
        string $feedback,
    ): BrandLogoCandidate {
        $palette = (array) ($kit->palette ?? ($project->brand['palette'] ?? []));
        $name = $kit->profile['basic']['name'] ?? $project->name;
        $batch = (int) (BrandLogoCandidate::where('brand_kit_id', $kit->id)->max('batch') ?? 0) + 1;

        $prompt = "Professional logo mark for {$name}. User feedback: {$feedback}. Flat vector, simple, no text, centered, scalable, memorable.";
        $style = $this->styleFromFeedback($feedback);
        $asset = $this->renderAsset($project, $user, $palette, $style, $feedback.$batch);

        $this->charge($project, $user, 5, 'بازتولید لوگو', 'branding:logo-regen:'.$kit->id.':'.$batch, $kit->id);

        return BrandLogoCandidate::create([
            'discovery_id' => $discovery?->id,
            'brand_kit_id' => $kit->id,
            'asset_id' => $asset->id,
            'prompt' => $prompt,
            'style' => $style.'-feedback',
            'status' => 'candidate',
            'feedback' => $feedback,
            'batch' => $batch,
            'credit_cost' => 5,
        ]);
    }

    public function select(BrandKit $kit, BrandLogoCandidate $candidate): BrandKit
    {
        BrandLogoCandidate::where('brand_kit_id', $kit->id)->update(['status' => 'rejected']);
        $candidate->forceFill(['status' => 'selected'])->save();

        $variants = $kit->logo_variants ?? [];
        $variants['primary'] = [
            'asset_id' => $candidate->asset_id,
            'style' => $candidate->style,
            'selected_at' => now()->toIso8601String(),
        ];

        $kit->forceFill([
            'selected_logo_asset_id' => $candidate->asset_id,
            'logo_variants' => $variants,
            'status' => 'draft',
        ])->save();

        return $kit->fresh();
    }

    public function candidatesFor(BrandKit $kit): array
    {
        return BrandLogoCandidate::where('brand_kit_id', $kit->id)
            ->orderByDesc('batch')
            ->orderBy('created_at')
            ->get()
            ->all();
    }

    /** Backward-compatible alias for the old logo-concepts endpoint. */
    public function concepts(Project $project, User $user, ?BrandKit $kit, ?string $direction = null): array
    {
        $result = $this->candidates($project, $kit, null, $user, $direction);

        return [
            'assets' => array_map(fn (BrandLogoCandidate $candidate) => [
                'style' => $candidate->style,
                'asset' => MediaAsset::find($candidate->asset_id),
            ], $result['candidates']),
            'kit' => $kit,
        ];
    }

    /** Choose a starting style from the user's feedback language. */
    private function styleFromFeedback(string $feedback): string
    {
        $text = Str::lower($feedback);

        return match (true) {
            Str::contains($text, ['حرف', 'مونوگرام', 'letter', 'monogram', 'initial']) => 'monogram',
            Str::contains($text, ['انتزاعی', 'نرم', 'منحنی', 'abstract', 'curve', 'organic']) => 'abstract',
            default => 'minimal',
        };
    }

    /**
     * @param  array<string,string>  $palette
     */
    private function renderAsset(Project $project, User $user, array $palette, string $style, string $seed): MediaAsset
    {
        $bytes = $this->art->render($palette, $style, $seed);

        $path = 'brand-logos/'.$project->organization_id.'/'.Str::ulid().'.png';
        Storage::disk('local')->put($path, $bytes);

        return MediaAsset::create([
            'organization_id' => $project->organization_id,
            'project_id' => $project->id,
            'type' => 'image',
            'title' => 'لوگوی '.$project->name,
            'disk_path' => $path,
            'mime' => 'image/png',
            'size_bytes' => strlen($bytes),
            'width' => 900,
            'height' => 900,
            'hash' => hash('sha256', $bytes),
            'tags' => ['branding', 'logo'],
            'created_by' => $user->id,
        ]);
    }

    private function charge(Project $project, User $user, int $amount, string $reason, string $key, ?string $kitId): void
    {
        $organization = Organization::find($project->organization_id);
        if (! $organization) {
            return;
        }

        try {
            $this->credits->charge($organization, $amount, $reason, $key, ['type' => 'brand_logo', 'id' => $kitId], $user, $project->id);
        } catch (\Throwable $e) {
            // Never block logo delivery on a credit/ledger edge case.
        }
    }
}
