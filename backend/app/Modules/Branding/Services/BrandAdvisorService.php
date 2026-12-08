<?php

namespace App\Modules\Branding\Services;

use App\Models\BrandDiscovery;
use Illuminate\Support\Str;

class BrandAdvisorService
{
    public function __construct(
        private readonly BrandQuestionEngine $questions,
        private readonly BrandAi $ai,
    ) {}

    public function chat(BrandDiscovery $discovery, string $key, string $message, array $history = []): array
    {
        $question = $this->questions->question($key);
        $fallback = [
            'reply' => $this->fallbackChatReply($question, $message),
            'source' => 'fallback',
        ];

        if (! $this->ai->available('brand.chat')) {
            return $fallback;
        }

        try {
            $messages = [[
                'role' => 'system',
                'content' => 'تو دستیار برند جاریست هستی. فقط دربارهٔ همین سؤال راهنمایی بده، کوتاه و ساده و فارسی. اگر سؤال بی‌ربط بود، کاربر را به همین سؤال برگردان. پاسخ حداکثر ۵ خط باشد و از ادعای ساختگی استفاده نکن.',
            ]];

            foreach (array_slice($history, -6) as $entry) {
                if (isset($entry['role'], $entry['text'])) {
                    $messages[] = [
                        'role' => $entry['role'] === 'user' ? 'user' : 'assistant',
                        'content' => (string) $entry['text'],
                    ];
                }
            }

            $messages[] = [
                'role' => 'user',
                'content' => 'سؤال فعلی: '.($question['title'] ?? '')."\nمفهوم: ".($question['why'] ?? '')."\nزمینه: ".$this->context($discovery, 10)."\n\nپیام کاربر: ".$message,
            ];

            $reply = $this->ai->conversation('brand.chat', $messages, 500);

            return $reply !== '' ? ['reply' => $reply, 'source' => 'ai'] : $fallback;
        } catch (\Throwable) {
            return $fallback;
        }
    }

    public function colorIdeas(BrandDiscovery $discovery): array
    {
        $fallback = [
            ['name' => 'آرام و قابل اعتماد', 'colors' => ['#2F5D50', '#E9DFC8', '#202522'], 'why' => 'ترکیب سبز عمیق و کرم، حس اعتماد و آرامش می‌دهد.'],
            ['name' => 'گرم و انسانی', 'colors' => ['#D97745', '#F4E3D3', '#3A2E2A'], 'why' => 'نارنجی گرم با پس‌زمینهٔ کرم، صمیمیت و انرژی می‌سازد.'],
            ['name' => 'مدرن و شفاف', 'colors' => ['#2F6FED', '#EAF0FF', '#1B2430'], 'why' => 'آبی روشن با فضای سفید، حس فناوری و شفافیت دارد.'],
        ];

        if (! $this->ai->available('brand.colors')) {
            return $fallback;
        }

        try {
            $data = $this->ai->json(
                'brand.colors',
                'تو طراح هویت بصری هستی. بر اساس اطلاعات برند، ۳ پالت رنگی متفاوت پیشنهاد بده. فقط JSON معتبر. هر رنگ باید HEX باشد.',
                "زمینهٔ برند:\n".$this->context($discovery, 15)."\n\nساختار: {\"palettes\":[{\"name\":\"...\",\"colors\":[\"#RRGGBB\",\"#RRGGBB\",\"#RRGGBB\"],\"why\":\"...\"}]}",
                900,
            );

            $palettes = [];
            foreach (array_slice((array) ($data['palettes'] ?? []), 0, 3) as $palette) {
                $colors = array_values(array_filter(
                    array_map(fn ($color) => strtoupper((string) $color), (array) ($palette['colors'] ?? [])),
                    fn ($color) => preg_match('/^#[0-9A-F]{6}$/', $color),
                ));
                if ($colors !== []) {
                    $palettes[] = [
                        'name' => (string) ($palette['name'] ?? 'پالت پیشنهادی'),
                        'colors' => array_slice($colors, 0, 4),
                        'why' => (string) ($palette['why'] ?? ''),
                    ];
                }
            }

            return $palettes ?: $fallback;
        } catch (\Throwable) {
            return $fallback;
        }
    }

    public function hint(BrandDiscovery $discovery, string $key): array
    {
        $question = $this->questions->question($key);
        if (! $question) {
            throw new \RuntimeException('سؤال پیدا نشد.');
        }

        $fallback = $this->fallbackHint($discovery, $question);

        if (! $this->ai->available('brand.hint')) {
            return $fallback;
        }

        try {
            $data = $this->ai->json(
                'brand.hint',
                'تو مشاور برند فارسی‌زبان هستی. فقط JSON معتبر برگردان. پاسخ کوتاه، ساده و قابل اجرا باشد. هیچ ادعای ساختگی نساز.',
                "سؤال: {$question['title']}\nمفهوم: ".($question['help'] ?? $question['why'] ?? '')."\n"
                ."زمینهٔ کسب‌وکار:\n".$this->context($discovery, 12)."\n"
                .'خروجی JSON با کلیدهای explain (رشته), suggestions (حداکثر 3 آیتم {label, value, reason}), examples (حداکثر 3 رشته).',
                900,
            );

            $suggestions = [];
            foreach (($data['suggestions'] ?? []) as $suggestion) {
                if (! is_array($suggestion)) {
                    continue;
                }
                $suggestions[] = [
                    'label' => (string) ($suggestion['label'] ?? $suggestion['value'] ?? ''),
                    'value' => (string) ($suggestion['value'] ?? $suggestion['label'] ?? ''),
                    'reason' => (string) ($suggestion['reason'] ?? ''),
                ];
            }

            return [
                'explain' => (string) ($data['explain'] ?? $question['help'] ?? ''),
                'suggestions' => $suggestions ?: $fallback['suggestions'],
                'examples' => array_values(array_filter((array) ($data['examples'] ?? []))) ?: $fallback['examples'],
                'source' => 'ai',
            ];
        } catch (\Throwable) {
            return $fallback;
        }
    }

    public function analyze(BrandDiscovery $discovery): array
    {
        $answers = $this->questions->answersMap($discovery);
        $gaps = [];

        foreach ($this->questions->applicableQuestions($discovery, $answers) as $key => $question) {
            if (($question['tier'] ?? 'core') === 'core' && ! $this->questions->isAnswered($answers, $key)) {
                $gaps[] = ['key' => $key, 'title' => $question['title']];
            }
        }

        $contradictions = $this->deterministicContradictions($answers);
        $aiQuestions = [];

        if ($this->ai->available('brand.analyze')) {
            try {
                $data = $this->ai->json(
                    'brand.analyze',
                    'تو تحلیلگر برند هستی. فقط JSON معتبر برگردان. تناقض‌ها و اطلاعات ناقص را پیدا کن و حداکثر 3 سؤال تکمیلی پیشنهاد بده. سؤال تکراری نساز.',
                    "پاسخ‌های فعلی:\n".$this->context($discovery, 40)."\n\n"
                    .'JSON: {"summary":"...","contradictions":["..."],"ai_questions":[{"title":"...","why":"...","type":"single|multi|text|long_text","options":["..."]}]}',
                    1400,
                );

                foreach (array_slice((array) ($data['ai_questions'] ?? []), 0, 3) as $index => $item) {
                    if (! is_array($item) || empty($item['title'])) {
                        continue;
                    }
                    $aiQuestions[] = [
                        'key' => 'ai.'.Str::slug((string) ($item['key'] ?? $item['title'])).'-'.($index + 1),
                        'chapter' => 'strategy',
                        'title' => (string) $item['title'],
                        'why' => (string) ($item['why'] ?? 'برای کامل‌تر شدن شناخت برند'),
                        'type' => in_array($item['type'] ?? 'text', ['single', 'multi', 'text', 'long_text'], true) ? $item['type'] : 'text',
                        'options' => $this->normalizeOptions($item['options'] ?? []),
                        'tier' => 'ai',
                        'is_ai' => true,
                    ];
                }

                $contradictions = array_values(array_filter(array_merge(
                    $contradictions,
                    array_map('strval', (array) ($data['contradictions'] ?? [])),
                )));
            } catch (\Throwable) {
                // Deterministic analysis remains available.
            }
        }

        $meta = $discovery->meta ?? [];
        $meta['analysis'] = [
            'summary' => $gaps === [] && $contradictions === []
                ? 'اطلاعات اصلی کامل است و می‌توان پیشنهادهای برند را ساخت.'
                : 'چند مورد نیاز به تکمیل یا شفاف‌سازی دارد.',
            'gaps' => $gaps,
            'contradictions' => array_values(array_unique($contradictions)),
            'analyzed_at' => now()->toIso8601String(),
        ];
        if ($aiQuestions !== []) {
            $meta['ai_questions'] = $aiQuestions;
        }

        $discovery->forceFill([
            'meta' => $meta,
            'status' => 'ready',
            'last_activity_at' => now(),
        ])->save();


        return [
            'analysis' => $meta['analysis'],
            'ai_questions' => $aiQuestions,
            'state' => app(BrandDiscoveryService::class)->state($discovery->fresh()),
        ];
    }


    private function deterministicContradictions(array $answers): array
    {
        $issues = [];
        $logo = $this->questions->value($answers, 'visual.has_logo');
        $constraints = $this->questions->value($answers, 'visual.constraints');

        if ($logo === 'no' && is_array($constraints) && in_array('fixed_logo', $constraints, true)) {
            $issues[] = 'لوگو ندارید اما «لوگوی غیرقابل تغییر» را به‌عنوان محدودیت انتخاب کرده‌اید.';
        }

        $model = $this->questions->value($answers, 'business.model');
        $who = $this->questions->value($answers, 'audience.who');
        if ($model === 'b2b' && is_array($who) && array_intersect($who, ['individuals', 'families', 'youth']) !== []) {
            $issues[] = 'مدل کسب‌وکار B2B است اما مخاطب اصلی مصرف‌کنندهٔ نهایی انتخاب شده؛ بهتر است مخاطب سازمانی هم مشخص شود.';
        }

        if ($this->questions->value($answers, 'strategy.promise') && ! $this->questions->value($answers, 'strategy.uvp')) {
            $issues[] = 'وعدهٔ برند مشخص شده اما پیشنهاد ارزش منحصربه‌فرد (UVP) هنوز روشن نیست.';
        }

        return $issues;
    }

    private function fallbackChatReply(?array $question, string $message): string
    {
        $why = $question['why'] ?? '';
        $example = $question['examples'][0] ?? '';

        if (preg_match('/نمی.?دانم|نمی.?فهمم|کمک/u', $message)) {
            return 'نگران نباش. '.($why ?: 'این سؤال برای دقیق‌تر شدن هویت برند است.').($example ? ' یک مثال: '.$example : '');
        }

        return 'برای این سؤال کافی است همان چیزی را بنویسی که واقعاً در کسب‌وکارت اتفاق می‌افتد. '.($why ?: '').($example ? ' مثال: '.$example : '');
    }

    private function fallbackHint(BrandDiscovery $discovery, array $question): array
    {
        $options = $question['options'] ?? [];
        $suggestions = [];

        foreach (array_slice($options, 0, 3, true) as $key => $label) {
            $suggestions[] = [
                'label' => is_string($label) ? $label : (string) ($label['label'] ?? ''),
                'value' => is_string($key) ? $key : (string) $key,
                'reason' => 'از گزینه‌های پیشنهادی این سؤال؛ اگر با کسب‌وکار شما هم‌خوان است انتخابش کنید.',
            ];
        }

        $examples = array_values(array_filter((array) ($question['examples'] ?? [])));

        if ($suggestions === []) {
            $examples = array_merge($examples, $this->textTemplates($question['key'] ?? '', $discovery));
        }

        return [
            'explain' => (string) ($question['help'] ?? $question['why'] ?? ''),
            'suggestions' => $suggestions,
            'examples' => $examples,
            'source' => 'fallback',
        ];
    }

    private function textTemplates(string $key, BrandDiscovery $discovery): array
    {
        $answers = $this->questions->answersMap($discovery);
        $name = $this->questions->value($answers, 'business.name');
        $name = is_array($name) ? ($name['text'] ?? 'برند شما') : (string) $name;
        $name = $name ?: 'برند شما';

        return match ($key) {
            'strategy.purpose' => [
                "کمک به مشتریان برای انتخاب آسان‌تر و مطمئن‌تر.",
                "ساده‌تر کردن یک کار روزمره که معمولاً پیچیده است.",
            ],
            'strategy.vision' => [
                "تبدیل {$name} به مرجع قابل اعتماد در حوزهٔ خودش.",
            ],
            'strategy.mission' => [
                "ارائهٔ خدمات با کیفیت ثابت، شفاف و بدون پیچیدگی.",
            ],
            'strategy.promise' => [
                "هر سفارش با کیفیت بررسی‌شده، قیمت شفاف و پشتیبانی واقعی.",
            ],
            'strategy.uvp' => [
                "ترکیب کیفیت بالا، پاسخ‌گویی سریع و تجربهٔ ساده.",
            ],
            'verbal.tagline_meaning' => [
                'اعتماد و اطمینان', 'سادگی', 'تجربهٔ متفاوت',
            ],
            default => [],
        };
    }

    private function normalizeOptions(mixed $options): array
    {
        if (! is_array($options)) {
            return [];
        }

        $result = [];
        foreach ($options as $key => $option) {
            if (is_array($option)) {
                $result[(string) ($option['key'] ?? $key)] = (string) ($option['label'] ?? $option['value'] ?? '');
            } else {
                $result[(string) $key] = (string) $option;
            }
        }

        return $result;
    }

    private function context(BrandDiscovery $discovery, int $limit = 20): string
    {
        $answers = $this->questions->answersMap($discovery);
        $lines = [];

        foreach ($this->questions->questions() as $key => $question) {
            if (count($lines) >= $limit) {
                break;
            }
            if (! $this->questions->isAnswered($answers, $key)) {
                continue;
            }

            $value = $answers[$key]['value'] ?? null;
            if (is_array($value)) {
                $value = $value['text'] ?? implode('، ', array_map(
                    fn ($item) => $question['options'][$item] ?? $item,
                    array_filter($value, 'is_scalar'),
                ));
            }

            $value = is_string($value) ? trim($value) : '';
            if ($value !== '') {
                $lines[] = "- {$question['title']}: {$value}";
            }
        }

        return $lines === [] ? 'هنوز پاسخی ثبت نشده است.' : implode("\n", $lines);
    }
}
