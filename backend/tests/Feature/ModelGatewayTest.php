<?php

namespace Tests\Feature;

use App\Models\AiModel;
use App\Models\AiProvider;
use App\Models\AiRoutingRule;
use App\Models\ModelUsage;
use App\Services\ModelGatewayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ModelGatewayTest extends TestCase
{
    use RefreshDatabase;

    private function provider(string $key = 'test-provider'): AiProvider
    {
        return AiProvider::create([
            'key' => $key,
            'name' => 'Test',
            'driver' => 'openai',
            'base_url' => 'https://ai.test/v1',
            'api_key' => 'secret',
            'is_active' => true,
        ]);
    }

    private function model(AiProvider $provider, string $modelKey, int $sort = 1): AiModel
    {
        return AiModel::create([
            'provider_id' => $provider->id,
            'model_key' => $modelKey,
            'name' => $modelKey,
            'capabilities' => ['text'],
            'is_active' => true,
            'is_free' => false,
            'sort' => $sort,
            'input_price' => 1,
            'output_price' => 2,
        ]);
    }

    public function test_chat_uses_routed_model_and_records_usage(): void
    {
        $provider = $this->provider();
        $model = $this->model($provider, 'model-a');

        AiRoutingRule::create([
            'purpose' => 'content_draft',
            'name' => 'test',
            'model_id' => $model->id,
            'sort' => 1,
            'is_active' => true,
        ]);

        Http::fake([
            'ai.test/*' => Http::response([
                'choices' => [['message' => ['content' => 'hello']]],
                'usage' => ['prompt_tokens' => 100, 'completion_tokens' => 50],
            ]),
        ]);

        $result = app(ModelGatewayService::class)->chat('content_draft', [
            ['role' => 'user', 'content' => 'hi'],
        ]);

        $this->assertSame('hello', $result['content']);
        $this->assertSame('model-a', $result['model']);
        $this->assertSame(1, ModelUsage::count());
        $this->assertSame('success', ModelUsage::first()->status);
    }

    public function test_fallback_is_used_when_primary_fails(): void
    {
        $provider = $this->provider();
        $primary = $this->model($provider, 'primary');
        $fallback = $this->model($provider, 'fallback', 2);

        AiRoutingRule::create([
            'purpose' => 'content_draft',
            'name' => 'test',
            'model_id' => $primary->id,
            'fallback_model_ids' => [$fallback->id],
            'sort' => 1,
            'is_active' => true,
        ]);

        Http::fake(function ($request) {
            if (str_contains($request->url(), 'ai.test') && str_contains($request['model'] ?? '', 'primary')) {
                return Http::response(['error' => 'down'], 500);
            }

            return Http::response([
                'choices' => [['message' => ['content' => 'fallback reply']]],
                'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5],
            ]);
        });

        $result = app(ModelGatewayService::class)->chat('content_draft', [
            ['role' => 'user', 'content' => 'hi'],
        ]);

        $this->assertSame('fallback reply', $result['content']);
        $this->assertSame('fallback', $result['model']);
        $this->assertCount(2, $result['attempts']);
        $this->assertSame('failed', ModelUsage::where('model', 'primary')->first()->status);
    }

    public function test_free_only_rule_skips_paid_model(): void
    {
        $provider = $this->provider();
        $paid = $this->model($provider, 'paid');
        $free = $this->model($provider, 'free', 2);
        $free->update(['is_free' => true]);

        AiRoutingRule::create([
            'purpose' => 'content_draft',
            'name' => 'test',
            'model_id' => $paid->id,
            'fallback_model_ids' => [$free->id],
            'is_free_only' => true,
            'sort' => 1,
            'is_active' => true,
        ]);

        $chain = app(ModelGatewayService::class)->resolveChain('content_draft', 'text');

        $this->assertCount(1, $chain);
        $this->assertSame('free', $chain[0]->model_key);
    }
}
