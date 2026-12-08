<?php

namespace App\Modules\Branding\Services;

use App\Models\BrandAudit;
use App\Models\BrandDiscovery;
use App\Models\BrandKit;
use App\Models\BrandKitVersion;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BrandKitService
{
    public function __construct(
        private readonly BrandKnowledgeService $knowledge,
        private readonly BrandProposalService $proposals,
    ) {}

    public function finalize(BrandDiscovery $discovery, Project $project, ?User $user): BrandKit
    {
        $chosen = $this->proposals->chosen($discovery);
        $compiled = $this->knowledge->compile($project, $discovery, $chosen);

        return DB::transaction(function () use ($discovery, $project, $user, $compiled) {
            $kit = BrandKit::query()->where('project_id', $project->id)->latest()->first();
            $isNew = ! $kit;
            $kit ??= new BrandKit([
                'organization_id' => $project->organization_id,
                'project_id' => $project->id,
                'version' => 1,
            ]);

            $profile = $compiled['profile'];
            $legacy = $compiled['legacy'];

            $kit->fill([
                'organization_id' => $project->organization_id,
                'project_id' => $project->id,
                'name' => 'هویت برند '.$profile['basic']['name'],
                'status' => 'draft',
                'tagline' => $legacy['tagline'],
                'positioning' => $legacy['positioning'],
                'voice' => $legacy['voice'],
                'palette' => $legacy['palette'],
                'typography' => $legacy['typography'],
                'audience' => $legacy['audience'],
                'values' => $legacy['values'],
                'guidelines' => $legacy['guidelines'],
                'profile' => $profile,
                'completeness' => $compiled['completeness'],
                'sources' => $profile['provenance'],
                'version' => $isNew ? 1 : (($kit->status === 'approved') ? (int) $kit->version + 1 : max(1, (int) $kit->version)),
            ]);
            $kit->save();

            $this->snapshot($kit, $user, $isNew ? 'ساخت اولیهٔ برندبوک' : 'به‌روزرسانی پیش‌نویس برندبوک');

            $discovery->forceFill([
                'status' => 'completed',
                'meta' => array_merge($discovery->meta ?? [], [
                    'kit_id' => $kit->id,
                    'finalized_at' => now()->toIso8601String(),
                ]),
                'last_activity_at' => now(),
            ])->save();

            $this->syncProject($project, $kit);

            return $kit->fresh();
        });
    }

    public function approve(BrandKit $kit, User $user): BrandKit
    {
        return DB::transaction(function () use ($kit, $user) {
            $kit->forceFill([
                'status' => 'approved',
                'approved_at' => now(),
                'approved_by' => $user->id,
                'version' => max(1, (int) $kit->version) + 1,
            ])->save();

            $this->snapshot($kit, $user, 'تأیید نهایی برندبوک');
            $this->syncProject($kit->project, $kit);
            $this->audit($kit);

            return $kit->fresh();
        });
    }

    public function audit(BrandKit $kit): BrandAudit
    {
        $profile = $kit->profile ?? [];
        $issues = [];
        $checks = [
            'basic.name' => 'نام برند',
            'basic.products' => 'محصولات و خدمات',
            'audience.primary' => 'مخاطب اصلی',
            'audience.pains' => 'دغدغه‌های مشتری',
            'strategy.purpose' => 'دلیل وجودی برند',
            'strategy.vision' => 'چشم‌انداز',
            'strategy.mission' => 'مأموریت',
            'strategy.promise' => 'وعدهٔ برند',
            'strategy.uvp' => 'پیشنهاد ارزش',
            'strategy.positioning_statement' => 'بیانیهٔ جایگاه‌یابی',
            'personality.archetype' => 'کهن‌الگو',
            'verbal.voice' => 'صدای برند',
            'verbal.tagline' => 'شعار',
            'visual.colors' => 'پالت رنگ',
            'visual.fonts' => 'تایپوگرافی',
            'experience.channels' => 'کانال‌های ارتباطی',
        ];

        foreach ($checks as $path => $label) {
            $value = data_get($profile, $path);
            if ($value === null || $value === '' || $value === []) {
                $issues[] = ['field' => $path, 'label' => $label, 'message' => "«{$label}» تکمیل نشده است."];
            }
        }

        $score = $kit->completeness ?: 0;
        if ($issues !== []) {
            $score = max(20, $score - min(30, count($issues) * 3));
        }
        $score = min(100, $score);

        $audit = BrandAudit::create([
            'brand_kit_id' => $kit->id,
            'score' => $score,
            'issues' => $issues,
            'meta' => ['checked_at' => now()->toIso8601String(), 'issues_count' => count($issues)],
        ]);

        $kit->forceFill(['completeness' => $score])->save();

        return $audit;
    }

    public function versions(BrandKit $kit): array
    {
        return BrandKitVersion::query()
            ->where('brand_kit_id', $kit->id)
            ->orderByDesc('version')
            ->get()
            ->map(fn (BrandKitVersion $version) => [
                'id' => $version->id,
                'version' => $version->version,
                'reason' => $version->reason,
                'created_at' => $version->created_at,
            ])
            ->all();
    }

    public function restore(BrandKit $kit, int $version, User $user): BrandKit
    {
        $snapshot = BrandKitVersion::query()
            ->where('brand_kit_id', $kit->id)
            ->where('version', $version)
            ->first();

        if (! $snapshot) {
            throw new \RuntimeException('نسخه پیدا نشد.');
        }

        $data = $snapshot->snapshot;
        $kit->forceFill([
            'name' => $data['name'] ?? $kit->name,
            'tagline' => $data['tagline'] ?? null,
            'positioning' => $data['positioning'] ?? null,
            'voice' => $data['voice'] ?? null,
            'palette' => $data['palette'] ?? null,
            'typography' => $data['typography'] ?? null,
            'audience' => $data['audience'] ?? null,
            'values' => $data['values'] ?? null,
            'guidelines' => $data['guidelines'] ?? null,
            'profile' => $data['profile'] ?? null,
            'completeness' => $data['completeness'] ?? $kit->completeness,
            'version' => (int) $kit->version + 1,
            'status' => 'draft',
        ])->save();

        $this->snapshot($kit, $user, 'بازگردانی نسخهٔ '.$version);
        $this->syncProject($kit->project, $kit);

        return $kit->fresh();
    }

    public function snapshot(BrandKit $kit, ?User $user, string $reason): BrandKitVersion
    {
        $version = max(1, (int) $kit->version);

        return BrandKitVersion::query()->updateOrCreate(
            ['brand_kit_id' => $kit->id, 'version' => $version],
            [
                'snapshot' => [
                    'name' => $kit->name,
                    'tagline' => $kit->tagline,
                    'positioning' => $kit->positioning,
                    'voice' => $kit->voice,
                    'palette' => $kit->palette,
                    'typography' => $kit->typography,
                    'audience' => $kit->audience,
                    'values' => $kit->values,
                    'guidelines' => $kit->guidelines,
                    'profile' => $kit->profile,
                    'completeness' => $kit->completeness,
                    'status' => $kit->status,
                ],
                'reason' => $reason,
                'created_by' => $user?->id,
            ],
        );
    }

    public function syncProject(Project $project, BrandKit $kit): void
    {
        $profile = $kit->profile ?? [];

        $project->update([
            'brand' => array_merge($project->brand ?? [], [
                'tagline' => $kit->tagline,
                'voice' => $kit->voice,
                'palette' => $kit->palette,
                'typography' => $kit->typography,
                'positioning' => $kit->positioning,
                'archetype' => data_get($profile, 'personality.archetype.primary'),
                'kit_id' => $kit->id,
                'kit_version' => $kit->version,
                'completeness' => $kit->completeness,
                'status' => $kit->status,
            ]),
        ]);
    }
}
