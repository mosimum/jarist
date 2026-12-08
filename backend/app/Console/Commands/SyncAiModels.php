<?php

namespace App\Console\Commands;

use App\Models\AiModel;
use App\Models\AiProvider;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SyncAiModels extends Command
{
    protected $signature = 'ai:sync-models {provider?}';

    protected $description = 'Sync model catalogs from AI providers';

    public function handle(): int
    {
        $providers = AiProvider::where('is_active', true)
            ->when($this->argument('provider'), fn ($q, $key) => $q->where('key', $key))
            ->get();

        foreach ($providers as $provider) {
            if (! $provider->api_key) {
                $this->warn("{$provider->key}: no api key, skipped");
                continue;
            }

            try {
                $response = Http::withHeaders([
                    'Authorization' => 'Bearer '.$provider->api_key,
                    'Accept' => 'application/json',
                ])->timeout(30)->get(rtrim($provider->base_url, '/').'/models');

                if (! $response->successful()) {
                    $this->warn("{$provider->key}: HTTP {$response->status()}");
                    continue;
                }

                $count = $this->upsertModels($provider, $response->json('data') ?? []);

                $provider->update([
                    'test_status' => 'ok',
                    'test_message' => "{$count} models synced",
                    'last_tested_at' => now(),
                ]);

                $this->info("{$provider->key}: {$count} models synced");
            } catch (\Throwable $e) {
                $provider->update([
                    'test_status' => 'failed',
                    'test_message' => mb_substr($e->getMessage(), 0, 500),
                    'last_tested_at' => now(),
                ]);
                $this->warn("{$provider->key}: {$e->getMessage()}");
            }
        }

        return self::SUCCESS;
    }

    private function upsertModels(AiProvider $provider, array $items): int
    {
        $count = 0;

        foreach ($items as $item) {
            $modelKey = $item['id'] ?? null;

            if (! $modelKey) {
                continue;
            }

            [$capabilities, $context, $maxOut, $inputPrice, $outputPrice, $isFree] = $this->describe($provider->key, $item);

            $existing = AiModel::where('provider_id', $provider->id)->where('model_key', $modelKey)->first();

            AiModel::updateOrCreate(
                ['provider_id' => $provider->id, 'model_key' => $modelKey],
                [
                    'name' => $item['name'] ?? $modelKey,
                    'capabilities' => $capabilities,
                    'context_window' => $context,
                    'max_output_tokens' => $maxOut,
                    'input_price' => $existing?->input_price ?? $inputPrice,
                    'output_price' => $existing?->output_price ?? $outputPrice,
                    'is_free' => $existing?->is_free ?? $isFree,
                    'is_active' => $existing?->is_active ?? true,
                    'sort' => $existing?->sort ?? 100,
                    'meta' => array_merge($existing?->meta ?? [], ['synced_at' => now()->toIso8601String()]),
                ],
            );

            $count++;
        }

        return $count;
    }

    private function describe(string $provider, array $item): array
    {
        if ($provider === 'openrouter') {
            $modalities = $item['architecture']['output_modalities'] ?? ['text'];
            $capabilities = array_values(array_intersect($modalities, ['text', 'image', 'video']));
            if ($capabilities === []) {
                $capabilities = ['text'];
            }

            $prompt = (float) ($item['pricing']['prompt'] ?? 0);
            $completion = (float) ($item['pricing']['completion'] ?? 0);

            return [
                $capabilities,
                $item['context_length'] ?? null,
                null,
                round($prompt * 1_000_000, 6),
                round($completion * 1_000_000, 6),
                $prompt === 0.0 && $completion === 0.0,
            ];
        }

        if ($provider === 'nvidia') {
            $id = strtolower($item['id'] ?? '');
            $capabilities = str_contains($id, 'embed') ? ['embedding']
                : (str_contains($id, 'safety') || str_contains($id, 'guard') ? ['moderation', 'text'] : ['text']);

            return [$capabilities, null, null, 0, 0, true];
        }

        return [
            ['text'],
            $item['context_window'] ?? null,
            $item['max_output_tokens'] ?? null,
            0,
            0,
            false,
        ];
    }
}
