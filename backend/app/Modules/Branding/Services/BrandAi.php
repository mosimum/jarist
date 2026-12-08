<?php

namespace App\Modules\Branding\Services;

use App\Services\ModelGatewayService;
use RuntimeException;

class BrandAi
{
    public function __construct(private readonly ModelGatewayService $gateway) {}

    public function available(string $purpose = 'brand.strategy'): bool
    {
        try {
            return count($this->gateway->resolveChain($purpose)) > 0;
        } catch (\Throwable) {
            return false;
        }
    }

    public function json(string $purpose, string $system, string $user, int $maxTokens = 2200): array
    {
        $result = $this->gateway->chat($purpose, [
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $user],
        ], [
            'json' => true,
            'temperature' => 0.4,
            'max_tokens' => $maxTokens,
            'timeout' => 120,
        ]);

        $content = trim((string) ($result['content'] ?? ''));
        $content = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $content) ?? $content;

        $start = strpos($content, '{');
        $end = strrpos($content, '}');
        if ($start !== false && $end !== false && $end > $start) {
            $content = substr($content, $start, $end - $start + 1);
        }

        $data = json_decode($content, true);
        if (! is_array($data)) {
            throw new RuntimeException('پاسخ مدل JSON معتبر نبود.');
        }

        return $data;
    }

    public function conversation(string $purpose, array $messages, int $maxTokens = 700): string
    {
        $result = $this->gateway->chat($purpose, $messages, [
            'temperature' => 0.45,
            'max_tokens' => $maxTokens,
        ]);

        return trim((string) ($result['content'] ?? ''));
    }

    public function text(string $purpose, string $system, string $user, int $maxTokens = 700): string
    {
        $result = $this->gateway->chat($purpose, [
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $user],
        ], [
            'temperature' => 0.5,
            'max_tokens' => $maxTokens,
        ]);

        return trim((string) ($result['content'] ?? ''));
    }
}
