<?php

namespace Tests\Feature;

use App\Models\BrandDiscovery;
use App\Models\BrandKit;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\Project;
use App\Models\User;
use App\Modules\Branding\Services\BrandDiscoveryService;
use App\Modules\Branding\Services\BrandQuestionEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BrandingToolTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Organization $org;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create(['phone' => '09121110000', 'name' => 'Brand Tester', 'status' => 'active']);
        $this->org = Organization::create(['name' => 'Brand Org', 'owner_id' => $this->user->id]);
        Membership::create(['organization_id' => $this->org->id, 'user_id' => $this->user->id, 'role' => 'owner']);
        $this->org->forceFill(['credit_balance' => 1000])->save();

        $this->project = Project::create([
            'organization_id' => $this->org->id,
            'name' => 'فروشگاه نمونه',
            'type' => 'shop',
            'industry' => 'فروش آنلاین',
            'created_by' => $this->user->id,
        ]);

        Sanctum::actingAs($this->user);
    }

    private function headers(): array
    {
        return ['X-Organization-Id' => $this->org->id];
    }

    public function test_discovery_starts_saves_answers_and_resumes(): void
    {
        $start = $this->withHeaders($this->headers())
            ->postJson("/api/v1/projects/{$this->project->id}/branding/discovery", ['mode' => 'new'])
            ->assertOk();

        $state = $start->json('data.state');
        $this->assertNotNull($state['discovery']['id']);
        $this->assertSame('in_progress', $state['discovery']['status']);
        $this->assertNotEmpty($state['question']['key']);

        $key = $state['question']['key'];
        $answers = $key === 'business.industry'
            ? [['key' => 'business.industry', 'value' => 'ecommerce']]
            : [['key' => 'business.name', 'value' => ['status' => 'has', 'text' => 'فروشگاه نمونه']]];

        $saved = $this->withHeaders($this->headers())
            ->patchJson("/api/v1/projects/{$this->project->id}/branding/discovery/{$state['discovery']['id']}/answers", ['answers' => $answers])
            ->assertOk();

        $this->assertGreaterThan(0, $saved->json('data.state.discovery.answers_count'));

        $resumed = $this->withHeaders($this->headers())
            ->getJson("/api/v1/projects/{$this->project->id}/branding/discovery/{$state['discovery']['id']}")
            ->assertOk();

        $this->assertSame($state['discovery']['id'], $resumed->json('data.state.discovery.id'));
        $this->assertNotEmpty($resumed->json('data.state.questions'));
    }

    public function test_conditional_question_is_hidden_for_early_stage_business(): void
    {
        $discovery = app(BrandDiscoveryService::class)->start($this->project, 'new');
        app(BrandDiscoveryService::class)->saveAnswers($discovery, [
            ['key' => 'business.stage', 'value' => 'idea'],
        ]);

        $engine = app(BrandQuestionEngine::class);
        $keys = $engine->applicableKeys($discovery->fresh());

        $this->assertNotContains('business.multi', $keys);
        $this->assertContains('business.geo', $keys);
    }

    public function test_hint_analysis_and_proposals_work_without_ai_provider(): void
    {
        $discovery = app(BrandDiscoveryService::class)->start($this->project, 'new');

        $hint = $this->withHeaders($this->headers())
            ->postJson("/api/v1/projects/{$this->project->id}/branding/discovery/{$discovery->id}/hint", ['question_key' => 'strategy.purpose'])
            ->assertOk();

        $this->assertNotEmpty($hint->json('data.explain'));

        $analysis = $this->withHeaders($this->headers())
            ->postJson("/api/v1/projects/{$this->project->id}/branding/discovery/{$discovery->id}/analyze")
            ->assertOk();

        $this->assertIsArray($analysis->json('data.analysis.gaps'));

        $proposals = $this->withHeaders($this->headers())
            ->postJson("/api/v1/projects/{$this->project->id}/branding/discovery/{$discovery->id}/proposals")
            ->assertOk();

        $this->assertCount(14, $proposals->json('data.proposals'));
        $this->assertDatabaseCount('brand_proposals', 14);
    }

    public function test_finalize_is_blocked_until_all_questions_are_answered(): void
    {
        $discovery = app(BrandDiscoveryService::class)->start($this->project, 'new');

        $this->withHeaders($this->headers())
            ->postJson("/api/v1/projects/{$this->project->id}/branding/discovery/{$discovery->id}/finalize")
            ->assertStatus(422)
            ->assertJsonPath('errors.0.code', 'incomplete_discovery');
    }

    public function test_full_finalize_approve_and_brand_book(): void
    {
        $discovery = app(BrandDiscoveryService::class)->start($this->project, 'new');
        $engine = app(BrandQuestionEngine::class);
        $service = app(BrandDiscoveryService::class);

        $guard = 0;
        while ($question = $engine->nextQuestion($discovery->fresh())) {
            $service->skip($discovery->fresh(), $question['key']);
            $guard++;
            if ($guard > 100) {
                $this->fail('Question loop did not terminate.');
            }
        }

        $finalize = $this->withHeaders($this->headers())
            ->postJson("/api/v1/projects/{$this->project->id}/branding/discovery/{$discovery->id}/finalize")
            ->assertOk();

        $kitId = $finalize->json('data.kit.id');
        $this->assertNotNull($kitId);
        $this->assertSame('draft', $finalize->json('data.kit.status'));
        $this->assertNotEmpty($finalize->json('data.kit.profile'));

        $this->withHeaders($this->headers())
            ->postJson("/api/v1/projects/{$this->project->id}/branding/{$kitId}/approve")
            ->assertOk()
            ->assertJsonPath('data.kit.status', 'approved');

        $profile = $this->withHeaders($this->headers())
            ->getJson("/api/v1/projects/{$this->project->id}/branding/{$kitId}/knowledge-profile")
            ->assertOk();

        $this->assertSame('فروشگاه نمونه', $profile->json('data.profile.basic.name'));

        $book = $this->withHeaders($this->headers())
            ->getJson("/api/v1/projects/{$this->project->id}/branding/{$kitId}/book")
            ->assertOk();

        $this->assertGreaterThanOrEqual(35, count($book->json('data.sections')));

        $this->assertDatabaseCount('brand_kit_versions', 2);
        $this->assertSame(2, BrandKit::find($kitId)->version);
    }

    public function test_manual_kit_logo_studio_visual_and_mockup(): void
    {
        $base = "/api/v1/projects/{$this->project->id}";

        $manual = $this->withHeaders($this->headers())
            ->postJson("{$base}/branding/manual", [
                'name' => 'آکادمی نمونه',
                'entity' => 'company',
                'industry' => 'آموزش',
                'products' => 'دوره‌های آنلاین',
                'audience' => 'دانشجویان',
                'purpose' => 'یادگیری ساده',
                'values' => ['اعتماد', 'سادگی'],
                'colors' => ['#2F5D50', '#E9DFC8', '#202522'],
                'style' => ['minimal'],
                'phone' => '02112345678',
                'email' => 'hello@example.ir',
                'website' => 'example.ir',
                'address' => 'تهران',
                'socials' => ['@academy'],
            ])
            ->assertOk();

        $kitId = $manual->json('data.kit.id');
        $this->assertNotNull($kitId);
        $this->assertSame('logo', $manual->json('data.stage'));

        $candidates = $this->withHeaders($this->headers())
            ->postJson("{$base}/branding/{$kitId}/logo-candidates")
            ->assertOk();

        $this->assertCount(3, $candidates->json('data.candidates'));
        $this->assertDatabaseCount('brand_logo_candidates', 3);
        $this->assertStringContainsString('/media/asset/', $candidates->json('data.candidates.0.url'));

        $first = $candidates->json('data.candidates.0.id');
        $select = $this->withHeaders($this->headers())
            ->postJson("{$base}/branding/{$kitId}/logo-candidates/{$first}/select")
            ->assertOk();

        $this->assertSame('visual', $select->json('data.stage'));
        $this->assertNotNull($select->json('data.kit.selected_logo_asset_id'));

        $regen = $this->withHeaders($this->headers())
            ->postJson("{$base}/branding/{$kitId}/logo-regenerate", ['feedback' => 'ساده‌تر و گردتر'])
            ->assertOk();

        $this->assertSame(5, $regen->json('data.cost'));

        $visual = $this->withHeaders($this->headers())
            ->postJson("{$base}/branding/{$kitId}/visual", [
                'colors' => ['#2F5D50', '#E9DFC8', '#202522'],
            ])
            ->assertOk();

        $this->assertSame('final', $visual->json('data.stage'));
        $this->assertSame('#2F5D50', $visual->json('data.kit.palette.primary'));

        $mockup = $this->withHeaders($this->headers())
            ->getJson("{$base}/branding/{$kitId}/mockup");

        if ($mockup->status() === 200) {
            $this->assertStringStartsWith('data:image/png;base64,', $mockup->json('data.url'));
        } else {
            $mockup->assertStatus(503);
        }
    }

    public function test_other_tenant_cannot_access_discovery_or_kit(): void
    {
        $otherUser = User::create(['phone' => '09121110001', 'name' => 'Other', 'status' => 'active']);
        $otherOrg = Organization::create(['name' => 'Other Org', 'owner_id' => $otherUser->id]);
        Membership::create(['organization_id' => $otherOrg->id, 'user_id' => $otherUser->id, 'role' => 'owner']);

        $discovery = app(BrandDiscoveryService::class)->start($this->project, 'new');

        Sanctum::actingAs($otherUser);

        $this->withHeaders(['X-Organization-Id' => $otherOrg->id])
            ->getJson("/api/v1/projects/{$this->project->id}/branding/discovery/{$discovery->id}")
            ->assertStatus(404);
    }
}
