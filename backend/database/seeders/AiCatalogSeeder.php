<?php

namespace Database\Seeders;

use App\Models\AiModel;
use App\Models\AiProvider;
use App\Models\AiRoutingRule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;

class AiCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $providers = [
            'deepseek' => [
                'name' => 'DeepSeek',
                'base_url' => 'https://api.deepseek.com',
                'api_key' => config('jarist.ai.keys.deepseek', ''),
                'sort' => 1,
            ],
            'openrouter' => [
                'name' => 'OpenRouter',
                'base_url' => 'https://openrouter.ai/api/v1',
                'api_key' => config('jarist.ai.keys.openrouter', ''),
                'sort' => 2,
            ],
            'nvidia' => [
                'name' => 'NVIDIA NIM',
                'base_url' => 'https://integrate.api.nvidia.com/v1',
                'api_key' => config('jarist.ai.keys.nvidia', ''),
                'sort' => 4,
            ],
            'gemini' => [
                'name' => 'Google Gemini',
                'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
                'api_key' => config('jarist.ai.keys.gemini', ''),
                'driver' => 'google',
                'sort' => 3,
            ],
        ];

        foreach ($providers as $key => $data) {
            AiProvider::updateOrCreate(
                ['key' => $key],
                array_merge($data, ['driver' => $data['driver'] ?? 'openai', 'is_active' => true]),
            );
        }

        $deepseek = AiProvider::where('key', 'deepseek')->first();
        $openrouter = AiProvider::where('key', 'openrouter')->first();
        $nvidia = AiProvider::where('key', 'nvidia')->first();
        $gemini = AiProvider::where('key', 'gemini')->first();

        $models = [
            [$deepseek, 'deepseek-flash', 'DeepSeek V4.1 Flash', ['text'], 1048576, 393216, 0.30, 1.20, false, 1],
            [$deepseek, 'deepseek-v4-pro', 'DeepSeek V4 Pro', ['text'], 1048576, 393216, 0.60, 2.40, false, 2],

            [$openrouter, 'google/gemini-3.8-flash', 'Gemini 3.8 Flash', ['text'], 1048576, 65536, 0.825, 2.50, false, 1],
            [$openrouter, 'google/gemini-3.5-flash-lite', 'Gemini 3.5 Flash Lite', ['text'], 1048576, 65536, 0.30, 1.20, false, 2],
            [$openrouter, 'google/gemini-4-hydrogen', 'Gemini 4 Hydrogen', ['text'], 1048576, 65536, 1.50, 6.00, false, 3],
            [$openrouter, 'google/gemini-3.1-flash-image', 'Gemini 3.1 Flash Image', ['image', 'text'], 131072, 8192, 0.50, 3.00, false, 10],
            [$openrouter, 'google/gemini-3-pro-image', 'Gemini 3 Pro Image', ['image', 'text'], 131072, 8192, 2.00, 12.00, false, 11],
            [$openrouter, 'google/gemini-omni-1.2-flash', 'Gemini Omni 1.2 Flash (Video)', ['video', 'text'], 131072, 16384, 1.50, 9.00, false, 12],
            [$openrouter, 'google/gemini-2.5-flash-tts', 'Gemini 2.5 Flash TTS', ['audio'], 8192, 0, 0, 0, false, 13],

            [$nvidia, 'nvidia/nemotron-3.5-embed-8b', 'Nemotron 3.5 Embed 8B', ['embedding'], 8192, 0, 0, 0, true, 1],
            [$nvidia, 'nvidia/nemotron-3.5-embed-1b', 'Nemotron 3.5 Embed 1B', ['embedding'], 8192, 0, 0, 0, true, 2],
            [$nvidia, 'nvidia/nemotron-3.5-content-safety', 'Nemotron Content Safety', ['moderation', 'text'], 8192, 2048, 0, 0, true, 3],

            [$gemini, 'gemini-flash-latest', 'Gemini Flash Latest', ['text'], 1048576, 65536, 0.30, 2.50, false, 1],
            [$gemini, 'gemini-2.5-flash-preview-tts', 'Gemini TTS', ['audio'], 8192, 16384, 0, 0, false, 2],
        ];

        $byKey = [];

        foreach ($models as [$provider, $modelKey, $name, $capabilities, $context, $maxOut, $in, $out, $free, $sort]) {
            $model = AiModel::updateOrCreate(
                ['provider_id' => $provider->id, 'model_key' => $modelKey],
                [
                    'name' => $name,
                    'capabilities' => $capabilities,
                    'context_window' => $context,
                    'max_output_tokens' => $maxOut ?: null,
                    'input_price' => $in,
                    'output_price' => $out,
                    'is_free' => $free,
                    'is_active' => true,
                    'sort' => $sort,
                ],
            );
            $byKey[$modelKey] = $model;
        }

        $routes = [
            ['agent_plan', 'برنامه‌ریزی ایجنت — کیفیت', 'deepseek-v4-pro', ['deepseek-flash', 'google/gemini-4-hydrogen', 'gemini-flash-latest'], 1],
            ['content_draft', 'پیش‌نویس محتوا — اقتصادی', 'deepseek-flash', ['deepseek-v4-pro', 'google/gemini-3.8-flash', 'gemini-flash-latest'], 1],
            ['content_qa', 'بازبینی محتوا', 'deepseek-flash', ['google/gemini-3.8-flash'], 1],
            ['seo_analysis', 'تحلیل سئو', 'deepseek-v4-pro', ['deepseek-flash'], 1],
            ['keyword_research', 'پژوهش کلمه', 'deepseek-flash', ['google/gemini-3.5-flash-lite'], 1],
            ['image_generate', 'تولید تصویر', 'google/gemini-3.1-flash-image', ['google/gemini-3-pro-image'], 1],
            ['video_generate', 'تولید ویدئو', 'google/gemini-omni-1.2-flash', [], 1],
            ['embedding', 'حافظهٔ برداری', 'nvidia/nemotron-3.5-embed-8b', ['nvidia/nemotron-3.5-embed-1b'], 1],
            ['moderation', 'پالایش محتوا', 'nvidia/nemotron-3.5-content-safety', [], 1],
            ['tts', 'تبدیل متن به گفتار', 'google/gemini-2.5-flash-tts', ['gemini-2.5-flash-preview-tts'], 1],
            ['translation', 'ترجمه', 'deepseek-flash', ['google/gemini-3.5-flash-lite'], 1],
            ['general', 'عمومی', 'deepseek-flash', ['google/gemini-3.5-flash-lite'], 1],
        ];

        foreach ($routes as [$purpose, $name, $primary, $fallbacks, $sort]) {
            if (! isset($byKey[$primary])) {
                continue;
            }

            AiRoutingRule::updateOrCreate(
                ['purpose' => $purpose, 'name' => $name],
                [
                    'model_id' => $byKey[$primary]->id,
                    'fallback_model_ids' => array_values(array_filter(array_map(fn ($key) => $byKey[$key]->id ?? null, $fallbacks))),
                    'sort' => $sort,
                    'is_active' => true,
                    'is_free_only' => false,
                ],
            );
        }
    }
}
