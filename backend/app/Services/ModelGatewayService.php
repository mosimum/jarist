<?php

namespace App\Services;

use App\Models\AiModel;
use App\Models\AiProvider;
use App\Models\AiRoutingRule;
use App\Models\ModelUsage;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ModelGatewayService
{
    public function __construct(private readonly SettingsService $settings) {}

    public function usdToToman(): int
    {
        return (int) ($this->settings->get('ai.usd_to_toman') ?: config('jarist.ai.usd_to_toman', 100_000));
    }

    public function monthlyCostCap(): int
    {
        return (int) ($this->settings->get('ai.monthly_cost_cap') ?: config('jarist.ai.monthly_cost_toman', 50_000_000));
    }

    public function monthlySpend(): int
    {
        return (int) ModelUsage::where('created_at', '>=', now()->startOfMonth())->sum('cost_toman');
    }

    public function capReached(): bool
    {
        $cap = $this->monthlyCostCap();

        return $cap > 0 && $this->monthlySpend() >= $cap;
    }

    /**
     * Ordered candidate models for a purpose: primary, its fallbacks, then next rules.
     *
     * @return list<AiModel>
     */
    public function resolveChain(string $purpose, string $capability = 'text'): array
    {
        $rules = AiRoutingRule::where('purpose', $purpose)
            ->where('is_active', true)
            ->orderBy('sort')
            ->get();

        $chain = [];
        $seen = [];
        $capReached = $this->capReached();

        $push = function (?AiModel $model, bool $freeOnly = false, ?int $maxCost = null) use (&$chain, &$seen, $capability, $capReached): void {
            if (! $model || isset($seen[$model->id])) {
                return;
            }

            $provider = $model->provider;
            if (! $model->is_active || ! $provider?->isConfigured() || ! $model->supports($capability)) {
                return;
            }

            if ($freeOnly && ! $model->is_free) {
                return;
            }

            if ($capReached && ! $model->is_free) {
                return;
            }

            if ($maxCost && $model->input_price * 1000 > $maxCost) {
                return;
            }

            $seen[$model->id] = true;
            $chain[] = $model;
        };

        foreach ($rules as $rule) {
            $push($rule->model, $rule->is_free_only, $rule->max_cost_toman);

            foreach ($rule->fallback_model_ids ?? [] as $fallbackId) {
                $push(AiModel::find($fallbackId), $rule->is_free_only, $rule->max_cost_toman);
            }
        }

        if ($chain === []) {
            $fallback = AiModel::where('is_active', true)
                ->whereHas('provider', fn ($query) => $query->where('is_active', true))
                ->orderByDesc('is_free')
                ->orderBy('sort')
                ->get()
                ->first(fn (AiModel $model) => $model->supports($capability) && $model->provider?->isConfigured());

            if ($fallback) {
                $chain[] = $fallback;
            }
        }

        return $chain;
    }

    /**
     * @param  list<array{role: string, content: string}>  $messages
     * @return array{content: string, model: string, provider: string, usage: array, cost_toman: int, attempts: list<array>}
     */
    public function chat(string $purpose, array $messages, array $options = []): array
    {
        return $this->runWithFallback('text', $purpose, function (AiModel $model) use ($messages, $options) {
            return $this->requestChat($model, $messages, $options);
        });
    }

    /**
     * @param  string|list<string>  $input
     * @return array{embedding: list<float>, model: string, provider: string, usage: array, cost_toman: int, attempts: list<array>}
     */
    public function embedding(string $purpose, string|array $input, array $options = []): array
    {
        return $this->runWithFallback('embedding', $purpose, function (AiModel $model) use ($input, $options) {
            return $this->requestEmbedding($model, $input, $options);
        });
    }

    /**
     * @return array{images: list<string>, model: string, provider: string, usage: array, cost_toman: int, attempts: list<array>}
     */
    public function image(string $purpose, string $prompt, array $options = []): array
    {
        return $this->runWithFallback('image', $purpose, function (AiModel $model) use ($prompt, $options) {
            return $this->requestImage($model, $prompt, $options);
        });
    }

    /**
     * @return array{videos: list<string>, model: string, provider: string, usage: array, cost_toman: int, attempts: list<array>}
     */
    public function video(string $purpose, string $prompt, array $options = []): array
    {
        return $this->runWithFallback('video', $purpose, function (AiModel $model) use ($prompt, $options) {
            return $this->requestVideo($model, $prompt, $options);
        });
    }

    /**
     * @return array{audios: list<array{mime: string, data: string}>, model: string, provider: string, usage: array, cost_toman: int, attempts: list<array>}
     */
    public function tts(string $purpose, string $text, array $options = []): array
    {
        return $this->runWithFallback('audio', $purpose, function (AiModel $model) use ($text, $options) {
            return $this->requestTts($model, $text, $options);
        });
    }

    public function testModel(AiModel $model): array
    {
        $started = microtime(true);

        try {
            if ($model->supports('embedding')) {
                $result = $this->requestEmbedding($model, 'سلام جاریست');
                $message = 'embedding with '.count($result['embedding']).' dimensions';
            } elseif ($model->supports('image')) {
                $result = $this->requestImage($model, 'A solid lime square on a dark background', ['size' => 'small']);
                $message = count($result['images']).' image(s) returned';
            } else {
                $result = $this->requestChat($model, [
                    ['role' => 'user', 'content' => 'Reply with the single word OK.'],
                ], ['max_tokens' => 200, 'temperature' => 0]);
                $message = 'reply: '.mb_substr(trim($result['content']), 0, 80);
            }

            $model->update([
                'test_status' => 'ok',
                'test_message' => $message,
                'last_tested_at' => now(),
            ]);

            return ['ok' => true, 'message' => $message, 'latency_ms' => (int) round((microtime(true) - $started) * 1000)];
        } catch (\Throwable $e) {
            $model->update([
                'test_status' => 'failed',
                'test_message' => mb_substr($e->getMessage(), 0, 500),
                'last_tested_at' => now(),
            ]);

            return ['ok' => false, 'message' => $e->getMessage(), 'latency_ms' => (int) round((microtime(true) - $started) * 1000)];
        }
    }

    public function testProvider(AiProvider $provider): array
    {
        try {
            $response = Http::withHeaders($this->headers($provider))
                ->timeout(20)
                ->get(rtrim($provider->base_url, '/').'/models');

            $ok = $response->successful();
            $count = $ok ? count($response->json('data') ?? []) : 0;
            $message = $ok ? "{$count} models available" : 'HTTP '.$response->status();

            $provider->update([
                'test_status' => $ok ? 'ok' : 'failed',
                'test_message' => $message,
                'last_tested_at' => now(),
            ]);

            return ['ok' => $ok, 'message' => $message];
        } catch (\Throwable $e) {
            $provider->update([
                'test_status' => 'failed',
                'test_message' => mb_substr($e->getMessage(), 0, 500),
                'last_tested_at' => now(),
            ]);

            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    private function runWithFallback(string $capability, string $purpose, callable $call): array
    {
        $chain = $this->resolveChain($purpose, $capability);

        if ($chain === []) {
            throw new RuntimeException('هیچ مدل فعالی برای این کار در مسیریابی تعریف نشده است.');
        }

        $attempts = [];

        foreach ($chain as $model) {
            $provider = $model->provider;
            $started = microtime(true);

            try {
                $result = $call($model);
                $latency = (int) round((microtime(true) - $started) * 1000);
                $cost = isset($result['cost_usd'])
                    ? (int) round(((float) $result['cost_usd']) * $this->usdToToman())
                    : $this->costToman($model, $result['prompt_tokens'] ?? 0, $result['completion_tokens'] ?? 0);

                $this->recordUsage($purpose, $provider, $model, $result['prompt_tokens'] ?? 0, $result['completion_tokens'] ?? 0, $cost, $latency, 'success');

                $attempts[] = ['model' => $model->model_key, 'status' => 'ok', 'latency_ms' => $latency];

                unset($result['prompt_tokens'], $result['completion_tokens'], $result['cost_usd']);

                return array_merge($result, [
                    'model' => $model->model_key,
                    'provider' => $provider->key,
                    'cost_toman' => $cost,
                    'attempts' => $attempts,
                ]);
            } catch (\Throwable $e) {
                $latency = (int) round((microtime(true) - $started) * 1000);
                $attempts[] = ['model' => $model->model_key, 'status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 300), 'latency_ms' => $latency];

                \Illuminate\Support\Facades\Log::warning('AI attempt failed', [
                    'provider' => $provider->key,
                    'model' => $model->model_key,
                    'purpose' => $purpose,
                    'error' => $e->getMessage(),
                ]);

                $this->recordUsage($purpose, $provider, $model, 0, 0, 0, $latency, 'failed');
            }
        }

        $last = end($attempts);

        throw new RuntimeException('همهٔ مدل‌های مسیر ناموفق بودند. آخرین خطا: '.($last['error'] ?? 'unknown'));
    }

    private function requestGoogleChat(AiModel $model, array $messages, array $options): array
    {
        $provider = $model->provider;

        $system = null;
        $contents = [];

        foreach ($messages as $message) {
            if (($message['role'] ?? 'user') === 'system') {
                $system = $message['content'];
                continue;
            }

            $contents[] = [
                'role' => ($message['role'] ?? 'user') === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $message['content']]],
            ];
        }

        $payload = ['contents' => $contents];

        if ($system) {
            $payload['systemInstruction'] = ['parts' => [['text' => $system]]];
        }

        $generation = [];
        if (isset($options['max_tokens'])) {
            $generation['maxOutputTokens'] = (int) $options['max_tokens'];
        }
        if (isset($options['temperature'])) {
            $generation['temperature'] = (float) $options['temperature'];
        }
        if ($generation !== []) {
            $payload['generationConfig'] = $generation;
        }

        $response = Http::timeout($options['timeout'] ?? 120)->post(
            rtrim($provider->base_url, '/').'/models/'.$model->model_key.':generateContent?key='.urlencode((string) $provider->api_key),
            $payload,
        );

        if (! $response->successful()) {
            throw new RuntimeException('provider HTTP '.$response->status().': '.mb_substr($response->body(), 0, 300));
        }

        $body = $response->json();
        $content = null;

        foreach ($body['candidates'][0]['content']['parts'] ?? [] as $part) {
            if (isset($part['text'])) {
                $content = ($content ?? '').$part['text'];
            }
        }

        if (! is_string($content) || trim($content) === '') {
            throw new RuntimeException('پاسخ خالی از مدل.');
        }

        return [
            'content' => $content,
            'usage' => $body['usageMetadata'] ?? [],
            'prompt_tokens' => (int) ($body['usageMetadata']['promptTokenCount'] ?? 0),
            'completion_tokens' => (int) ($body['usageMetadata']['candidatesTokenCount'] ?? 0),
        ];
    }

    private function requestTts(AiModel $model, string $text, array $options): array
    {
        $provider = $model->provider;

        if ($provider->key === 'openrouter') {
            $response = Http::withHeaders($this->headers($provider))
                ->timeout(120)
                ->post(rtrim($provider->base_url, '/').'/audio/speech', [
                    'model' => $model->model_key,
                    'input' => $text,
                    'voice' => $options['voice'] ?? 'Kore',
                    'response_format' => 'wav',
                ]);

            if (! $response->successful()) {
                throw new RuntimeException('provider HTTP '.$response->status().': '.mb_substr($response->body(), 0, 300));
            }

            $audio = $response->body();

            if ($audio === '') {
                throw new RuntimeException('صدایی از مدل برنگشت.');
            }

            return [
                'audios' => [['mime' => 'audio/wav', 'data' => base64_encode($audio)]],
                'usage' => [],
                'prompt_tokens' => 0,
                'completion_tokens' => 0,
            ];
        }

        if ($provider->driver !== 'google') {
            throw new RuntimeException('مدل TTS پشتیبانی نمی‌شود.');
        }

        $voice = $options['voice'] ?? 'Kore';

        $response = Http::timeout(120)->post(
            rtrim($provider->base_url, '/').'/models/'.$model->model_key.':generateContent?key='.urlencode((string) $provider->api_key),
            [
                'contents' => [['parts' => [['text' => $text]]]],
                'generationConfig' => [
                    'responseModalities' => ['AUDIO'],
                    'speechConfig' => [
                        'voiceConfig' => ['prebuiltVoiceConfig' => ['voiceName' => $voice]],
                    ],
                ],
            ],
        );

        if (! $response->successful()) {
            throw new RuntimeException('provider HTTP '.$response->status().': '.mb_substr($response->body(), 0, 300));
        }

        $body = $response->json();
        $audios = [];

        foreach ($body['candidates'][0]['content']['parts'] ?? [] as $part) {
            $inline = $part['inlineData'] ?? null;
            if ($inline && ! empty($inline['data'])) {
                $audios[] = ['mime' => $inline['mimeType'] ?? 'audio/wav', 'data' => $inline['data']];
            }
        }

        if ($audios === []) {
            throw new RuntimeException('صدایی از مدل برنگشت.');
        }

        return [
            'audios' => $audios,
            'usage' => $body['usageMetadata'] ?? [],
            'prompt_tokens' => (int) ($body['usageMetadata']['promptTokenCount'] ?? 0),
            'completion_tokens' => (int) ($body['usageMetadata']['candidatesTokenCount'] ?? 0),
        ];
    }

    private function requestChat(AiModel $model, array $messages, array $options): array
    {
        $provider = $model->provider;

        if ($provider->driver === 'google') {
            return $this->requestGoogleChat($model, $messages, $options);
        }

        $payload = [
            'model' => $model->model_key,
            'messages' => $messages,
            'temperature' => $options['temperature'] ?? 0.4,
        ];

        if (isset($options['max_tokens'])) {
            $payload['max_tokens'] = (int) $options['max_tokens'];
        }

        if (! empty($options['json'])) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        if (! empty($options['reasoning_effort'])) {
            $payload['reasoning_effort'] = $options['reasoning_effort'];
        }

        $response = Http::withHeaders($this->headers($provider))
            ->timeout($options['timeout'] ?? 120)
            ->post(rtrim($provider->base_url, '/').'/chat/completions', $payload);

        if (! $response->successful()) {
            throw new RuntimeException('provider HTTP '.$response->status().': '.mb_substr($response->body(), 0, 300));
        }

        $body = $response->json();
        $content = $body['choices'][0]['message']['content'] ?? null;

        if (! is_string($content) || trim($content) === '') {
            throw new RuntimeException('پاسخ خالی از مدل.');
        }

        return [
            'content' => $content,
            'usage' => $body['usage'] ?? [],
            'prompt_tokens' => (int) ($body['usage']['prompt_tokens'] ?? 0),
            'completion_tokens' => (int) ($body['usage']['completion_tokens'] ?? 0),
        ];
    }

    private function requestEmbedding(AiModel $model, string|array $input, array $options = []): array
    {
        $provider = $model->provider;

        if ($provider->driver === 'google') {
            $response = Http::timeout(60)->post(
                rtrim($provider->base_url, '/').'/models/'.$model->model_key.':embedContent?key='.urlencode((string) $provider->api_key),
                ['content' => ['parts' => [['text' => (string) $input]]]],
            );

            if (! $response->successful()) {
                throw new RuntimeException('provider HTTP '.$response->status());
            }

            $embedding = $response->json('embedding.values') ?? [];

            if (! is_array($embedding) || $embedding === []) {
                throw new RuntimeException('پاسخ embedding نامعتبر است.');
            }

            return ['embedding' => $embedding, 'usage' => [], 'prompt_tokens' => 0, 'completion_tokens' => 0];
        }

        $payload = [
            'model' => $model->model_key,
            'input' => $input,
        ];

        $inputType = $options['input_type'] ?? ($model->meta['input_type'] ?? null);

        if (! $inputType && $provider->key === 'nvidia') {
            $inputType = 'query';
        }

        if ($inputType) {
            $payload['input_type'] = $inputType;
        }

        $response = Http::withHeaders($this->headers($provider))
            ->timeout(60)
            ->post(rtrim($provider->base_url, '/').'/embeddings', $payload);

        if (! $response->successful()) {
            throw new RuntimeException('provider HTTP '.$response->status());
        }

        $body = $response->json();
        $embedding = $body['data'][0]['embedding'] ?? null;

        if (! is_array($embedding) || $embedding === []) {
            throw new RuntimeException('پاسخ embedding نامعتبر است.');
        }

        return [
            'embedding' => $embedding,
            'usage' => $body['usage'] ?? [],
            'prompt_tokens' => (int) ($body['usage']['prompt_tokens'] ?? 0),
            'completion_tokens' => 0,
        ];
    }

    private function requestImage(AiModel $model, string $prompt, array $options): array
    {
        $provider = $model->provider;

        $payload = [
            'model' => $model->model_key,
            'messages' => [['role' => 'user', 'content' => $prompt]],
            'modalities' => ['image', 'text'],
        ];

        $response = Http::withHeaders($this->headers($provider))
            ->timeout($options['timeout'] ?? 180)
            ->post(rtrim($provider->base_url, '/').'/chat/completions', $payload);

        if (! $response->successful()) {
            throw new RuntimeException('provider HTTP '.$response->status().': '.mb_substr($response->body(), 0, 300));
        }

        $body = $response->json();
        $images = [];

        foreach ($body['choices'] ?? [] as $choice) {
            foreach ($choice['message']['images'] ?? [] as $image) {
                $url = $image['image_url']['url'] ?? $image['url'] ?? null;
                if (is_string($url) && $url !== '') {
                    $images[] = $url;
                }
            }
        }

        if ($images === []) {
            throw new RuntimeException('تصویری از مدل برنگشت.');
        }

        return [
            'images' => $images,
            'usage' => $body['usage'] ?? [],
            'prompt_tokens' => (int) ($body['usage']['prompt_tokens'] ?? 0),
            'completion_tokens' => (int) ($body['usage']['completion_tokens'] ?? 0),
        ];
    }

    private function requestVideo(AiModel $model, string $prompt, array $options): array
    {
        $provider = $model->provider;

        if ($provider->key !== 'openrouter') {
            throw new RuntimeException('تولید ویدئو فعلاً فقط از طریق OpenRouter پشتیبانی می‌شود.');
        }

        $origin = 'https://openrouter.ai';
        $headers = [
            'Authorization' => 'Bearer '.$provider->api_key,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];

        $submit = Http::withHeaders($headers)->timeout(60)->post($origin.'/api/v1/videos', [
            'model' => $model->model_key,
            'prompt' => $prompt,
            'duration' => (int) ($options['duration'] ?? 4),
            'resolution' => $options['resolution'] ?? '360p',
            'aspect_ratio' => $options['aspect_ratio'] ?? '16:9',
        ]);

        if (! $submit->successful()) {
            throw new RuntimeException('provider HTTP '.$submit->status().': '.mb_substr($submit->body(), 0, 300));
        }

        $job = $submit->json();
        $pollingUrl = $job['polling_url'] ?? null;
        $status = $job['status'] ?? 'pending';
        $deadline = time() + (int) ($options['timeout'] ?? 300);
        $result = $job;

        while ($pollingUrl && ! in_array($status, ['completed', 'failed', 'cancelled', 'expired'], true) && time() < $deadline) {
            sleep(5);
            $poll = Http::withHeaders($headers)->timeout(30)->get($pollingUrl);
            if (! $poll->successful()) {
                throw new RuntimeException('polling failed HTTP '.$poll->status());
            }
            $result = $poll->json();
            $status = $result['status'] ?? $status;
        }

        if ($status !== 'completed') {
            throw new RuntimeException('وضعیت ویدئو: '.$status.' — '.($result['error'] ?? 'unknown'));
        }

        $videos = [];
        foreach ($result['unsigned_urls'] ?? [] as $url) {
            $file = Http::withHeaders(['Authorization' => 'Bearer '.$provider->api_key])->timeout(180)->get($url);
            if ($file->successful()) {
                $mime = $file->header('Content-Type') ?: 'video/mp4';
                $videos[] = 'data:'.$mime.';base64,'.base64_encode($file->body());
            }
        }

        if ($videos === []) {
            throw new RuntimeException('ویدئویی برای دانلود موجود نیست.');
        }

        $costUsd = (float) ($result['usage']['cost'] ?? 0);

        return [
            'videos' => $videos,
            'usage' => $result['usage'] ?? [],
            'prompt_tokens' => 0,
            'completion_tokens' => 0,
            'cost_usd' => $costUsd,
        ];
    }

    private function headers(AiProvider $provider): array
    {
        $headers = [
            'Authorization' => 'Bearer '.$provider->api_key,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];

        if ($provider->key === 'openrouter') {
            $headers['HTTP-Referer'] = config('app.url');
            $headers['X-Title'] = 'Jarist';
        }

        return array_merge($headers, $provider->headers ?? []);
    }

    private function costToman(AiModel $model, int $promptTokens, int $completionTokens): int
    {
        $usd = ($promptTokens / 1_000_000) * (float) $model->input_price
            + ($completionTokens / 1_000_000) * (float) $model->output_price;

        return (int) round($usd * $this->usdToToman());
    }

    private function recordUsage(string $purpose, AiProvider $provider, AiModel $model, int $prompt, int $completion, int $cost, int $latency, string $status): void
    {
        ModelUsage::create([
            'provider' => $provider->key,
            'model' => $model->model_key,
            'purpose' => $purpose,
            'input_tokens' => $prompt,
            'output_tokens' => $completion,
            'cost_toman' => $cost,
            'latency_ms' => $latency,
            'status' => $status,
        ]);
    }
}
