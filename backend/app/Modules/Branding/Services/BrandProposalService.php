<?php

namespace App\Modules\Branding\Services;

use App\Models\BrandDiscovery;
use App\Models\BrandProposal;
use Illuminate\Support\Str;

class BrandProposalService
{
    public const ELEMENTS = [
        'purpose' => 'دلیل وجودی برند',
        'vision' => 'چشم‌انداز برند',
        'mission' => 'مأموریت برند',
        'values' => 'ارزش‌های برند',
        'promise' => 'وعدهٔ برند',
        'uvp' => 'پیشنهاد ارزش منحصربه‌فرد',
        'positioning' => 'جایگاه‌یابی',
        'positioning_statement' => 'بیانیهٔ جایگاه‌یابی',
        'archetype' => 'کهن‌الگوی برند',
        'personality' => 'شخصیت برند',
        'voice' => 'صدای برند',
        'tagline' => 'شعار برند',
        'core_message' => 'پیام اصلی',
        'messaging_pillars' => 'ستون‌های پیام‌رسانی',
    ];

    public function __construct(
        private readonly BrandQuestionEngine $questions,
        private readonly BrandAi $ai,
    ) {}

    public function generate(BrandDiscovery $discovery): array
    {
        $answers = $this->questions->answersMap($discovery);

        $data = null;
        if ($this->ai->available('brand.proposals')) {
            try {
                $data = $this->ai->json(
                    'brand.proposals',
                    'تو استراتژیست برند فارسی‌زبان هستی. بر اساس پاسخ‌ها برای هر عنصر ۳ تا ۵ گزینهٔ مستقل، حرفه‌ای و غیرتکراری بساز. برای هر عنصر یک پیشنهاد برتر و دلیل انتخاب بده. هیچ ادعای ساختگی وارد نکن. فقط JSON معتبر برگردان.',
                    "اطلاعات برند:\n".$this->context($discovery)."\n\n"
                    ."ساختار JSON:\n"
                    ."{\n"
                    ."  \"purpose\": {\"reason\":\"...\", \"recommended\":\"...\", \"options\":[\"...\"]},\n"
                    ."  \"vision\": {\"reason\":\"...\", \"recommended\":\"...\", \"options\":[\"...\"]},\n"
                    ."  \"mission\": {\"reason\":\"...\", \"recommended\":\"...\", \"options\":[\"...\"]},\n"
                    ."  \"values\": {\"reason\":\"...\", \"recommended\":\"...\", \"options\":[{\"value\":\"...\",\"behavior\":\"...\"}]},\n"
                    ."  \"promise\": {\"reason\":\"...\", \"recommended\":\"...\", \"options\":[\"...\"]},\n"
                    ."  \"uvp\": {\"reason\":\"...\", \"recommended\":\"...\", \"options\":[\"...\"]},\n"
                    ."  \"positioning\": {\"reason\":\"...\", \"recommended\":\"...\", \"options\":[\"...\"]},\n"
                    ."  \"positioning_statement\": {\"reason\":\"...\", \"recommended\":\"...\", \"options\":[\"...\"]},\n"
                    ."  \"archetype\": {\"reason\":\"...\", \"recommended\":\"...\", \"options\":[{\"primary\":\"Sage\",\"secondary\":\"Caregiver\",\"reason\":\"...\"}]},\n"
                    ."  \"personality\": {\"reason\":\"...\", \"recommended\":\"...\", \"options\":[[\"...\"],[\"...\"]]},\n"
                    ."  \"voice\": {\"reason\":\"...\", \"recommended\":\"...\", \"options\":[\"...\"]},\n"
                    ."  \"tagline\": {\"reason\":\"...\", \"recommended\":\"...\", \"options\":[\"...\"]},\n"
                    ."  \"core_message\": {\"reason\":\"...\", \"recommended\":\"...\", \"options\":[\"...\"]},\n"
                    ."  \"messaging_pillars\": {\"reason\":\"...\", \"recommended\":\"...\", \"options\":[[\"...\"],[\"...\"]]}\n"
                    .'}',
                    2800,
                );
            } catch (\Throwable) {
                $data = null;
            }
        }

        $data ??= $this->fallback($discovery, $answers);

        BrandProposal::query()->where('discovery_id', $discovery->id)->delete();

        $proposals = [];
        foreach (self::ELEMENTS as $element => $label) {
            $entry = $data[$element] ?? [];
            $options = $this->normalizeOptions($entry['options'] ?? []);
            if ($options === []) {
                continue;
            }

            $recommended = $entry['recommended'] ?? null;
            $recommendedKey = $this->findRecommendedKey($options, $recommended) ?? $options[0]['key'];

            $proposal = BrandProposal::create([
                'discovery_id' => $discovery->id,
                'project_id' => $discovery->project_id,
                'element' => $element,
                'options' => $options,
                'recommended_key' => $recommendedKey,
                'reason' => (string) ($entry['reason'] ?? ''),
                'status' => 'pending',
                'meta' => ['label' => $label],
            ]);

            $proposals[] = $proposal;
        }

        $discovery->forceFill(['status' => 'proposals', 'last_activity_at' => now()])->save();

        return [
            'proposals' => $proposals,
            'state' => app(BrandDiscoveryService::class)->state($discovery->fresh()),
        ];
    }

    public function proposals(BrandDiscovery $discovery): array
    {
        return BrandProposal::query()
            ->where('discovery_id', $discovery->id)
            ->orderBy('created_at')
            ->get()
            ->map(fn (BrandProposal $proposal) => $this->serialize($proposal))
            ->all();
    }

    public function select(BrandProposal $proposal, ?string $optionKey, mixed $customValue, ?\App\Models\User $user): BrandProposal
    {
        if ($optionKey) {
            $option = collect($proposal->options)->firstWhere('key', $optionKey);
            if (! $option) {
                throw new \RuntimeException('گزینه 선택 نشد.');
            }

            $proposal->forceFill([
                'status' => 'selected',
                'selected_value' => $option['value'],
                'decided_by' => $user?->id,
                'decided_at' => now(),
            ])->save();
        } else {
            $proposal->forceFill([
                'status' => 'custom',
                'selected_value' => $customValue,
                'decided_by' => $user?->id,
                'decided_at' => now(),
            ])->save();
        }

        return $proposal->fresh();
    }

    /** @return array<string, mixed> */
    public function chosen(BrandDiscovery $discovery): array
    {
        $chosen = [];
        foreach (BrandProposal::query()->where('discovery_id', $discovery->id)->get() as $proposal) {
            if ($proposal->selected_value !== null) {
                $chosen[$proposal->element] = $proposal->selected_value;
                continue;
            }

            if ($proposal->status === 'pending') {
                $option = collect($proposal->options)->firstWhere('key', $proposal->recommended_key);
                if ($option) {
                    $chosen[$proposal->element] = $option['value'];
                }
            }
        }

        return $chosen;
    }

    public function serialize(BrandProposal $proposal): array
    {
        return [
            'id' => $proposal->id,
            'element' => $proposal->element,
            'label' => $proposal->meta['label'] ?? self::ELEMENTS[$proposal->element] ?? $proposal->element,
            'options' => $proposal->options,
            'recommended_key' => $proposal->recommended_key,
            'reason' => $proposal->reason,
            'status' => $proposal->status,
            'selected_value' => $proposal->selected_value,
        ];
    }

    private function normalizeOptions(array $options): array
    {
        $result = [];
        foreach ($options as $index => $option) {
            if (is_array($option)) {
                if (isset($option['primary'])) {
                    $label = $option['primary'].(isset($option['secondary']) ? ' + '.$option['secondary'] : '');
                    $value = $option;
                } else {
                    $value = $option['value'] ?? $option['label'] ?? $option;
                    $label = is_array($value) ? implode('، ', array_filter($value, 'is_scalar')) : (string) $value;
                }
            } else {
                $value = (string) $option;
                $label = (string) $option;
            }

            $label = trim(is_array($label) ? implode('، ', array_filter($label, 'is_scalar')) : $label);
            if ($label === '') {
                continue;
            }

            $key = 'opt-'.($index + 1).'-'.substr(Str::slug($label), 0, 24);
            $result[] = ['key' => $key, 'label' => $label, 'value' => $value];
        }

        return $result;
    }

    private function findRecommendedKey(array $options, mixed $recommended): ?string
    {
        if (! $recommended) {
            return null;
        }

        $needle = is_array($recommended)
            ? ($recommended['primary'] ?? implode('، ', array_filter($recommended, 'is_scalar')))
            : (string) $recommended;

        foreach ($options as $option) {
            $label = is_array($option['value'])
                ? ($option['value']['primary'] ?? '')
                : (string) $option['value'];
            if ($label === $needle || str_contains((string) $option['label'], $needle)) {
                return $option['key'];
            }
        }

        return null;
    }

    private function context(BrandDiscovery $discovery): string
    {
        $answers = $this->questions->answersMap($discovery);
        $lines = [];

        foreach ($this->questions->questions() as $key => $question) {
            if (! $this->questions->isAnswered($answers, $key)) {
                continue;
            }
            $value = $answers[$key]['value'] ?? null;
            if (is_array($value)) {
                $value = $value['text'] ?? implode('، ', array_map(fn ($item) => $question['options'][$item] ?? $item, array_filter($value, 'is_scalar')));
            }
            if (is_string($value) && trim($value) !== '') {
                $lines[] = "- {$question['title']}: ".trim($value);
            }
        }

        return implode("\n", $lines) ?: 'اطلاعات محدودی ثبت شده است.';
    }

    private function fallback(BrandDiscovery $discovery, array $answers): array
    {
        $name = $this->questions->value($answers, 'business.name');
        $name = is_array($name) ? ($name['text'] ?? 'برند') : (string) $name;
        $name = $name ?: 'برند';

        $industry = $this->label($answers, 'business.industry') ?: 'حوزهٔ فعالیت';
        $who = $this->labels($answers, 'audience.who');
        $audience = $who[0] ?? 'مشتریان هدف';
        $needs = $this->labels($answers, 'audience.needs');
        $pains = $this->text($answers, 'audience.pains');
        $uvp = $this->text($answers, 'strategy.uvp') ?: 'کیفیت قابل اعتماد و تجربهٔ ساده';
        $promise = $this->text($answers, 'strategy.promise') ?: 'شفافیت در قیمت و کیفیت، پشتیبانی واقعی';
        $gap = $this->text($answers, 'market.gap');
        $differentiation = $this->text($answers, 'market.differentiation') ?: $uvp;
        $voice = $this->label($answers, 'verbal.voice') ?: 'ساده و صمیمی';
        $role = $this->label($answers, 'personality.role');
        $tagline = $this->text($answers, 'verbal.tagline');

        $archetype = match ($role) {
            'راهنما و مشاور' => ['primary' => 'Sage', 'secondary' => 'Caregiver', 'reason' => 'برند راهنما و منبع اعتماد است.'],
            'قهرمان و همراه موفقیت' => ['primary' => 'Hero', 'secondary' => 'Ruler', 'reason' => 'برند مشتری را به موفقیت می‌رساند.'],
            'حامی و پشتیبان' => ['primary' => 'Caregiver', 'secondary' => 'Everyman', 'reason' => 'مراقبت از مشتری در مرکز برند است.'],
            'خالق تجربه‌های جدید' => ['primary' => 'Creator', 'secondary' => 'Magician', 'reason' => 'برند تجربهٔ تازه می‌سازد.'],
            default => ['primary' => 'Everyman', 'secondary' => 'Sage', 'reason' => 'برند ساده، نزدیک و قابل اعتماد است.'],
        };

        return [
            'purpose' => [
                'reason' => 'از دغدغهٔ اصلی مشتری و وعدهٔ فعلی برند استخراج شده است.',
                'recommended' => "ساده‌تر و مطمئن‌تر کردن {$industry} برای {$audience}.",
                'options' => [
                    "ساده‌تر و مطمئن‌تر کردن {$industry} برای {$audience}.",
                    "کمک به {$audience} برای انتخاب سریع‌تر و بدون ریسک.",
                    "ساختن تجربه‌ای قابل اعتماد که {$audience} را از نگرانی نجات می‌دهد.",
                ],
            ],
            'vision' => [
                'reason' => 'جهت‌گیری بلندمدت بر اساس تمایز انتخابی.',
                'recommended' => "تبدیل {$name} به مرجع قابل اعتماد {$industry} در سطح ملی.",
                'options' => [
                    "تبدیل {$name} به مرجع قابل اعتماد {$industry} در سطح ملی.",
                    "خلق استاندارد تازه‌ای در {$industry} که دیگران از آن الگو بگیرند.",
                    "تبدیل {$name} به اولین انتخاب {$audience} در {$industry}.",
                ],
            ],
            'mission' => [
                'reason' => 'کار روزانه‌ای که برند را به چشم‌انداز می‌رساند.',
                'recommended' => 'ارائهٔ خدمات با کیفیت ثابت، قیمت شفاف و پشتیبانی انسانی.',
                'options' => [
                    'ارائهٔ خدمات با کیفیت ثابت، قیمت شفاف و پشتیبانی انسانی.',
                    'ساده کردن مسیر خرید و حذف پیچیدگی‌های غیرضروری.',
                    'ساختن تجربه‌ای که مشتری را به خرید مجدد و معرفی برند برساند.',
                ],
            ],
            'values' => [
                'reason' => 'ارزش‌ها از پاسخ‌های رفتاری و انتظارات مشتری انتخاب شده‌اند.',
                'recommended' => 'اعتماد',
                'options' => [
                    ['value' => 'اعتماد', 'behavior' => 'هر ادعا با شفافیت و پاسخ‌گویی همراه است.'],
                    ['value' => 'کیفیت', 'behavior' => 'هیچ سفارشی بدون بررسی کیفیت تحویل نمی‌شود.'],
                    ['value' => 'سادگی', 'behavior' => 'فرایند خرید و پشتیبانی کوتاه و بدون اصطکاک است.'],
                    ['value' => 'احترام', 'behavior' => 'مشتری در هر مرحله پاسخ محترمانه و سریع می‌گیرد.'],
                ],
            ],
            'promise' => [
                'reason' => 'تعهدی که با تجربهٔ فعلی برند هم‌خوان است.',
                'recommended' => $promise,
                'options' => array_values(array_unique([
                    $promise,
                    'کیفیت ثابت، قیمت شفاف و پشتیبانی واقعی.',
                    'تحویل بدون سردرگمی؛ اگر مشکلی پیش بیاید تا حل کامل پیگیری می‌کنیم.',
                ])),
            ],
            'uvp' => [
                'reason' => 'مزیت اصلی از تفاوت انتخابی و نیاز مشتری استخراج شده است.',
                'recommended' => $uvp,
                'options' => array_values(array_unique([
                    $uvp,
                    "ترکیب {$differentiation} با پاسخ‌گویی سریع.",
                    ($gap ?: 'تجربهٔ ساده‌تر').'؛ چیزی که رقبا کمتر به آن توجه می‌کنند.',
                ])),
            ],
            'positioning' => [
                'reason' => 'جایگاه برند بر اساس مخاطب، تمایز و بازار.',
                'recommended' => "برند {$name} برای {$audience}؛ انتخابی مطمئن در {$industry}.",
                'options' => [
                    "برند {$name} برای {$audience}؛ انتخابی مطمئن در {$industry}.",
                    "برند {$name}؛ کیفیت قابل اعتماد با تجربهٔ ساده.",
                    "برند {$name}؛ همراه روزمرهٔ {$audience}.",
                ],
            ],
            'positioning_statement' => [
                'reason' => 'بیانیهٔ استاندارد جایگاه‌یابی با مخاطب، دسته و دلیل باور.',
                'recommended' => "برای {$audience} که به دنبال {$industry} هستند، {$name} برندی است که {$uvp} را ارائه می‌دهد؛ چون {$promise}.",
                'options' => [
                    "برای {$audience} که به دنبال {$industry} هستند، {$name} برندی است که {$uvp} را ارائه می‌دهد؛ چون {$promise}.",
                    "برای {$audience}، {$name} انتخابی است که {$differentiation} را با اعتماد ترکیب می‌کند.",
                ],
            ],
            'archetype' => [
                'reason' => 'کهن‌الگو از نقش و شخصیت انتخابی برند استخراج شده است.',
                'recommended' => $archetype['primary'],
                'options' => [
                    $archetype,
                    ['primary' => 'Sage', 'secondary' => 'Caregiver', 'reason' => 'برند راهنما و قابل اعتماد است.'],
                    ['primary' => 'Creator', 'secondary' => 'Magician', 'reason' => 'برند تجربه و خلاقیت می‌سازد.'],
                ],
            ],
            'personality' => [
                'reason' => 'ویژگی‌ها از پاسخ‌های شخصیت و احساس برند انتخاب شده‌اند.',
                'recommended' => 'قابل اعتماد، ساده، حرفه‌ای',
                'options' => [
                    ['قابل اعتماد', 'ساده', 'حرفه‌ای'],
                    ['صمیمی', 'دقیق', 'پاسخ‌گو'],
                    ['جسور', 'نوآور', 'پرانرژی'],
                ],
            ],
            'voice' => [
                'reason' => 'لحن با شخصیت و مخاطب برند هم‌خوان است.',
                'recommended' => $voice,
                'options' => array_values(array_unique([
                    $voice,
                    'ساده، شفاف و بدون اغراق',
                    'حرفه‌ای اما صمیمی',
                ])),
            ],
            'tagline' => [
                'reason' => 'شعار از وعده و حس برند ساخته شده است.',
                'recommended' => $tagline ?: "{$name}؛ ساده و مطمئن",
                'options' => array_values(array_unique(array_filter([
                    $tagline,
                    "{$name}؛ ساده و مطمئن",
                    "{$name}؛ کیفیتی که تکرار می‌شود",
                    "با {$name}، انتخاب آسان‌تر است",
                    "{$name}؛ همان تجربه‌ای که می‌خواستید",
                ]))),
            ],
            'core_message' => [
                'reason' => 'پیام اصلی از نیاز و وعدهٔ برند ساخته شده است.',
                'recommended' => $this->text($answers, 'verbal.core_message') ?: "{$name} تجربه‌ای ساده، شفاف و قابل اعتماد می‌سازد.",
                'options' => array_values(array_unique([
                    $this->text($answers, 'verbal.core_message') ?: "{$name} تجربه‌ای ساده، شفاف و قابل اعتماد می‌سازد.",
                    "با {$name}، انتخاب درست ساده‌تر است.",
                    "کیفیت، شفافیت و پشتیبانی؛ بدون پیچیدگی.",
                ])),
            ],
            'messaging_pillars' => [
                'reason' => 'ستون‌ها از نیاز، ارزش و تمایز برند انتخاب شده‌اند.',
                'recommended' => $needs[0] ?? 'اعتماد',
                'options' => [
                    array_values(array_unique(array_filter([$needs[0] ?? 'کیفیت', 'اعتماد', 'تجربهٔ ساده']))),
                    ['سرعت', 'شفافیت', 'پشتیبانی'],
                    ['تخصص', 'کیفیت', 'نوآوری'],
                ],
            ],
        ];
    }

    private function label(array $answers, string $key): string
    {
        $value = $this->questions->value($answers, $key);
        if (is_array($value)) {
            $value = $value['status'] ?? implode(',', array_filter($value, 'is_scalar'));
        }
        $question = $this->questions->question($key);
        $options = $question['options'] ?? [];

        return is_string($value) && isset($options[$value]) ? (string) $options[$value] : (is_string($value) ? $value : '');
    }

    private function labels(array $answers, string $key): array
    {
        $value = $this->questions->value($answers, $key);
        if (! is_array($value)) {
            return $value ? [(string) $value] : [];
        }
        $question = $this->questions->question($key);
        $options = $question['options'] ?? [];

        return array_values(array_map(
            fn ($item) => is_string($item) && isset($options[$item]) ? (string) $options[$item] : (string) $item,
            array_filter($value, 'is_scalar'),
        ));
    }

    private function text(array $answers, string $key): string
    {
        $value = $this->questions->value($answers, $key);
        if (is_array($value)) {
            return trim((string) ($value['text'] ?? implode('، ', array_filter($value, 'is_scalar'))));
        }

        return trim((string) $value);
    }
}
