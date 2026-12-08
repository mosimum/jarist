<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiRoutingRule extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    public const PURPOSES = [
        'agent_plan' => 'برنامه‌ریزی ایجنت',
        'content_draft' => 'پیش‌نویس محتوا',
        'content_qa' => 'بازبینی و کیفیت محتوا',
        'seo_analysis' => 'تحلیل سئو',
        'keyword_research' => 'پژوهش کلمه',
        'image_generate' => 'تولید تصویر',
        'video_generate' => 'تولید ویدئو',
        'embedding' => 'حافظه و جست‌وجوی برداری',
        'moderation' => 'پالایش محتوا',
        'translation' => 'ترجمه',
        'tts' => 'تبدیل متن به گفتار',
        'general' => 'عمومی',
    ];

    protected $fillable = [
        'purpose', 'name', 'model_id', 'fallback_model_ids', 'sort', 'is_active',
        'is_free_only', 'max_cost_toman', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'fallback_model_ids' => 'array',
            'is_active' => 'boolean',
            'is_free_only' => 'boolean',
            'max_cost_toman' => 'integer',
        ];
    }

    public function model(): BelongsTo
    {
        return $this->belongsTo(AiModel::class, 'model_id');
    }

    public function fallbackModels()
    {
        return AiModel::whereIn('id', $this->fallback_model_ids ?? [])
            ->where('is_active', true)
            ->orderBy('sort')
            ->get();
    }
}
