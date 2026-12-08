<?php

namespace App\Modules\Branding\Services;

use App\Models\BrandDiscovery;
use App\Models\Project;

class BrandKnowledgeService
{
    public function __construct(private readonly BrandQuestionEngine $questions) {}

    /**
     * Build the machine-readable Brand Knowledge Profile plus legacy fields.
     *
     * @param  array<string, mixed>  $chosen  Selected proposal values keyed by element.
     * @return array{profile: array, legacy: array, completeness: int}
     */
    public function compile(Project $project, BrandDiscovery $discovery, array $chosen): array
    {
        $answers = $this->questions->answersMap($discovery);
        $q = $this->questions;

        $name = $this->text($answers, 'business.name', $project->name ?: 'برند بدون نام');
        $entity = $this->label($answers, 'brand.entity');
        $contact = $this->contact($answers);
        $category = $this->label($answers, 'business.industry') ?: ($project->industry ?: 'کسب‌وکار');
        $products = $this->text($answers, 'business.products');
        $model = $this->label($answers, 'business.model');
        $stage = $this->label($answers, 'business.stage');
        $geo = $this->label($answers, 'business.geo');
        $origin = $this->text($answers, 'business.origin');

        $audienceWho = $this->labels($answers, 'audience.who');
        $age = $this->labels($answers, 'audience.age');
        $income = $this->label($answers, 'audience.income');
        $needs = $this->labels($answers, 'audience.needs');
        $pains = $this->text($answers, 'audience.pains');
        $priorities = $this->labels($answers, 'audience.priority');
        $buyChannels = $this->labels($answers, 'audience.channel');

        $competitors = $this->text($answers, 'market.competitors');
        $admired = $this->text($answers, 'market.admired');
        $gap = $this->text($answers, 'market.gap');
        $differentiation = $this->text($answers, 'market.differentiation');

        $values = $chosen['values'] ?? null;
        if (! is_array($values) || $values === []) {
            $values = $this->labels($answers, 'strategy.values');
        }
        $values = array_values(array_map(function ($value) {
            if (is_array($value)) {
                return [
                    'value' => (string) ($value['value'] ?? $value['label'] ?? ''),
                    'behavior' => (string) ($value['behavior'] ?? $value['reason'] ?? ''),
                ];
            }

            return ['value' => (string) $value, 'behavior' => 'در تصمیم‌های روزمره و ارتباط با مشتری به‌صورت عملی دیده می‌شود.'];
        }, $values));

        $archetype = $chosen['archetype'] ?? null;
        if (! is_array($archetype)) {
            $archetype = $this->archetypeFromRole($this->label($answers, 'personality.role'));
        }

        $personality = $chosen['personality'] ?? $this->labels($answers, 'personality.traits');
        if (is_string($personality)) {
            $personality = [$personality];
        }

        $voice = $chosen['voice'] ?? ($this->label($answers, 'verbal.voice') ?: 'ساده، شفاف و قابل اعتماد');
        $tone = $this->label($answers, 'verbal.formality') ?: 'متعادل';
        $tagline = $chosen['tagline'] ?? $this->text($answers, 'verbal.tagline');
        $coreMessage = $chosen['core_message'] ?? $this->text($answers, 'verbal.core_message');
        $story = $this->text($answers, 'verbal.story') ?: $origin;
        $words = $this->text($answers, 'verbal.words');
        [$wordsToUse, $wordsToAvoid] = $this->splitVocabulary($words);

        $styles = $this->labels($answers, 'visual.style');
        $colorsText = $this->text($answers, 'visual.colors');
        $avoidColors = $this->text($answers, 'visual.avoid_colors');
        $typographyStyle = $this->labels($answers, 'visual.typography');
        $imagery = $this->labels($answers, 'visual.imagery');
        $graphicElements = $this->text($answers, 'visual.graphic_elements');
        $constraints = $this->labels($answers, 'visual.constraints');

        $firstExperience = $this->text($answers, 'experience.first');
        $purchaseExperience = $this->text($answers, 'experience.purchase');
        $complaint = $this->labels($answers, 'experience.complaint');
        $postPurchase = $this->labels($answers, 'experience.post_purchase');
        $channels = $this->labels($answers, 'experience.channels');

        $purpose = $chosen['purpose'] ?? $this->text($answers, 'strategy.purpose');
        $vision = $chosen['vision'] ?? $this->text($answers, 'strategy.vision');
        $mission = $chosen['mission'] ?? $this->text($answers, 'strategy.mission');
        $promise = $chosen['promise'] ?? $this->text($answers, 'strategy.promise');
        $uvp = $chosen['uvp'] ?? $this->text($answers, 'strategy.uvp');
        $positioning = $chosen['positioning'] ?? ($gap ?: $differentiation);
        $positioningStatement = $chosen['positioning_statement'] ?? $this->positioningStatement($name, $audienceWho, $category, $uvp);
        $pricePosition = $this->label($answers, 'strategy.price_position');

        $pillars = $chosen['messaging_pillars'] ?? array_values(array_filter([
            $needs[0] ?? null,
            $values[0]['value'] ?? null,
            $differentiation ?: null,
        ]));
        if ($pillars === []) {
            $pillars = ['کیفیت', 'اعتماد', 'تجربهٔ مشتری'];
        }

        $palette = $this->palette($colorsText, $name);
        $fonts = $this->typography($typographyStyle);

        $profile = [
            'schema_version' => 1,
            'updated_at' => now()->toIso8601String(),
            'basic' => [
                'name' => $name,
                'entity_type' => $entity,
                'contact' => $contact,
                'category' => $category,
                'products' => $products,
                'business_model' => $model,
                'stage' => $stage,
                'geography' => $geo,
                'origin' => $origin,
            ],
            'audience' => [
                'primary' => $audienceWho,
                'age_groups' => $age,
                'income' => $income,
                'needs' => $needs,
                'pain_points' => $pains,
                'buying_priorities' => $priorities,
                'buying_channels' => $buyChannels,
                'personas' => [[
                    'name' => $audienceWho[0] ?? 'مشتری اصلی',
                    'needs' => $needs,
                    'pains' => $pains,
                    'motivations' => $priorities,
                ]],
            ],
            'market' => [
                'competitors' => $competitors,
                'admired_brands' => $admired,
                'market_gap' => $gap,
                'differentiation' => $differentiation,
                'competitive_advantage' => $differentiation ?: $uvp,
            ],
            'strategy' => [
                'purpose' => $purpose,
                'vision' => $vision,
                'mission' => $mission,
                'values' => $values,
                'promise' => $promise,
                'philosophy' => $values[0]['behavior'] ?? '',
                'uvp' => $uvp,
                'positioning' => $positioning,
                'positioning_statement' => $positioningStatement,
                'price_position' => $pricePosition,
                'functional_benefits' => $needs,
                'emotional_benefits' => $this->labels($answers, 'personality.feeling'),
                'reasons_to_believe' => array_values(array_filter($priorities)),
            ],
            'personality' => [
                'archetype' => $archetype,
                'attributes' => $personality,
                'feelings' => $this->labels($answers, 'personality.feeling'),
                'boundaries' => $this->labels($answers, 'personality.avoid'),
                'human' => $this->label($answers, 'personality.human'),
                'role' => $this->label($answers, 'personality.role'),
            ],
            'verbal' => [
                'voice' => $voice,
                'tone' => $tone,
                'languages' => $this->labels($answers, 'verbal.languages'),
                'story' => $story,
                'tagline' => $tagline,
                'core_message' => $coreMessage,
                'messaging_pillars' => $pillars,
                'words_to_use' => $wordsToUse,
                'words_to_avoid' => $wordsToAvoid,
            ],
            'visual' => [
                'logo_status' => $this->label($answers, 'visual.has_logo'),
                'styles' => $styles,
                'colors' => $palette,
                'colors_input' => $colorsText,
                'avoid_colors' => $avoidColors,
                'typography_style' => $typographyStyle,
                'fonts' => $fonts,
                'imagery' => $imagery,
                'graphic_elements' => $graphicElements,
                'constraints' => $constraints,
            ],
            'experience' => [
                'first_impression' => $firstExperience,
                'purchase_experience' => $purchaseExperience,
                'complaint_handling' => $complaint,
                'post_purchase' => $postPurchase,
                'channels' => $channels ?: ($contact['socials'] ?? []),
            ],
            'contact' => $contact,
            'governance' => [
                'logo_rules' => 'لوگو فقط در نسخه‌های تأییدشده استفاده شود؛ حداقل فضای خالی اطراف آن حفظ شود.',
                'color_rules' => 'رنگ اصلی برای CTA و عناصر کلیدی؛ رنگ روشن برای پس‌زمینه و متن تیره برای خوانایی.',
                'voice_rules' => 'لحن ثابت برند رعایت شود؛ از ادعای بدون منبع و واژه‌های ممنوع پرهیز شود.',
                'version' => 1,
                'last_updated' => now()->toDateString(),
                'source_of_truth' => true,
            ],
            'provenance' => $this->provenance($answers, $chosen),
        ];

        $legacy = [
            'tagline' => $tagline,
            'positioning' => $positioningStatement ?: $positioning,
            'voice' => $voice.'؛ لحن: '.$tone,
            'palette' => $palette,
            'typography' => $fonts,
            'values' => array_values(array_filter(array_map(fn ($v) => $v['value'] ?? null, $values))),
            'audience' => [
                'primary' => $audienceWho,
                'needs' => $needs,
                'pains' => $pains,
                'age_groups' => $age,
            ],
            'guidelines' => [
                'logo' => [
                    'status' => $this->label($answers, 'visual.has_logo'),
                    'primary' => 'نسخهٔ اصلی روی پس‌زمینهٔ روشن',
                    'mono' => 'نسخهٔ تک‌رنگ برای چاپ و اسناد',
                ],
                'color_usage' => [
                    'primary' => 'رنگ اصلی برای CTA و عناصر کلیدی',
                    'surface' => 'پس‌زمینهٔ اصلی',
                    'graphite' => 'متن اصلی و تیره',
                ],
                'voice_rules' => [
                    'لحن ثابت برند در همهٔ کانال‌ها حفظ شود.',
                    'هر ادعا باید قابل اثبات باشد.',
                    'واژه‌های ممنوع استفاده نشوند.',
                ],
                'visual' => [
                    'styles' => $styles,
                    'imagery' => $imagery,
                    'typography_style' => $typographyStyle,
                    'constraints' => $constraints,
                ],
                'experience' => [
                    'first_impression' => $firstExperience,
                    'complaint_handling' => $complaint,
                    'channels' => $channels,
                ],
                'content_examples' => [
                    'پیام اصلی: '.($coreMessage ?: $tagline),
                    'شعار: '.($tagline ?: '—'),
                ],
            ],
            'profile' => $profile,
        ];

        return [
            'profile' => $profile,
            'legacy' => $legacy,
            'completeness' => $this->completeness($profile),
        ];
    }

    public function completeness(array $profile): int
    {
        $checks = [
            $profile['basic']['name'] ?? null,
            $profile['basic']['category'] ?? null,
            $profile['basic']['products'] ?? null,
            $profile['basic']['origin'] ?? null,
            $profile['audience']['primary'] ?? null,
            $profile['audience']['needs'] ?? null,
            $profile['audience']['pain_points'] ?? null,
            $profile['market']['competitors'] ?? null,
            $profile['market']['differentiation'] ?? null,
            $profile['strategy']['purpose'] ?? null,
            $profile['strategy']['vision'] ?? null,
            $profile['strategy']['mission'] ?? null,
            $profile['strategy']['values'] ?? null,
            $profile['strategy']['promise'] ?? null,
            $profile['strategy']['uvp'] ?? null,
            $profile['strategy']['positioning_statement'] ?? null,
            $profile['personality']['archetype'] ?? null,
            $profile['personality']['attributes'] ?? null,
            $profile['verbal']['voice'] ?? null,
            $profile['verbal']['tagline'] ?? null,
            $profile['verbal']['core_message'] ?? null,
            $profile['verbal']['messaging_pillars'] ?? null,
            $profile['visual']['styles'] ?? null,
            $profile['visual']['colors'] ?? null,
            $profile['visual']['fonts'] ?? null,
            $profile['visual']['imagery'] ?? null,
            $profile['experience']['first_impression'] ?? null,
            $profile['experience']['channels'] ?? null,
            $profile['governance']['voice_rules'] ?? null,
            $profile['governance']['last_updated'] ?? null,
        ];

        $filled = count(array_filter($checks, function ($value) {
            if (is_array($value)) {
                return array_filter($value, fn ($item) => $item !== null && $item !== '' && $item !== []) !== [];
            }

            return $value !== null && trim((string) $value) !== '';
        }));

        return (int) round($filled / count($checks) * 100);
    }

    public function text(array $answers, string $key, string $fallback = ''): string
    {
        $value = $this->questions->value($answers, $key);

        if (is_array($value)) {
            if (isset($value['text'])) {
                return trim((string) $value['text']) ?: $fallback;
            }

            return implode('، ', array_filter($value, 'is_scalar')) ?: $fallback;
        }

        return trim((string) $value) ?: $fallback;
    }

    public function label(array $answers, string $key): string
    {
        $value = $this->questions->value($answers, $key);
        if (is_array($value)) {
            $value = $value['status'] ?? implode(',', array_filter($value, 'is_scalar'));
        }

        $question = $this->questions->question($key);
        $options = $question['options'] ?? [];
        if (is_string($value) && isset($options[$value])) {
            return (string) $options[$value];
        }

        return is_string($value) ? $value : '';
    }

    public function labels(array $answers, string $key): array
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

    public function contact(array $answers): array
    {
        $value = $this->questions->value($answers, 'contact.details');
        if (! is_array($value)) {
            return ['phone' => '', 'email' => '', 'website' => '', 'address' => '', 'socials' => []];
        }

        return [
            'phone' => (string) ($value['phone'] ?? ''),
            'email' => (string) ($value['email'] ?? ''),
            'website' => (string) ($value['website'] ?? ''),
            'address' => (string) ($value['address'] ?? ''),
            'socials' => array_values((array) ($value['socials'] ?? [])),
        ];
    }

    private function provenance(array $answers, array $chosen): array
    {
        $map = [];
        foreach ($answers as $key => $answer) {
            $map[$key] = $answer['source'] ?? 'user';
        }
        foreach ($chosen as $element => $value) {
            $map['proposal.'.$element] = 'ai';
        }

        return $map;
    }

    private function archetypeFromRole(string $role): array
    {
        $map = [
            'راهنما و مشاور' => ['primary' => 'Sage', 'secondary' => 'Caregiver', 'reason' => 'برند نقش راهنما و منبع دانش را دارد.'],
            'قهرمان و همراه موفقیت' => ['primary' => 'Hero', 'secondary' => 'Ruler', 'reason' => 'برند مشتری را در رسیدن به موفقیت همراهی می‌کند.'],
            'دوست و همراه روزمره' => ['primary' => 'Everyman', 'secondary' => 'Caregiver', 'reason' => 'برند نزدیک، ساده و در دسترس است.'],
            'الهام‌بخش و تحول‌آفرین' => ['primary' => 'Magician', 'secondary' => 'Sage', 'reason' => 'برند تجربهٔ تغییر و الهام می‌سازد.'],
            'حامی و پشتیبان' => ['primary' => 'Caregiver', 'secondary' => 'Everyman', 'reason' => 'برند مراقبت و پشتیبانی را در مرکز قرار می‌دهد.'],
            'خالق تجربه‌های جدید' => ['primary' => 'Creator', 'secondary' => 'Magician', 'reason' => 'برند خلق تجربهٔ تازه را وعده می‌دهد.'],
            'پیشرو و رهبر' => ['primary' => 'Ruler', 'secondary' => 'Hero', 'reason' => 'برند جایگاه رهبری و استانداردسازی دارد.'],
            'ایجادکنندهٔ سرگرمی و شادی' => ['primary' => 'Jester', 'secondary' => 'Everyman', 'reason' => 'برند شادی و سبکی را منتقل می‌کند.'],
        ];

        return $map[$role] ?? ['primary' => 'Sage', 'secondary' => 'Everyman', 'reason' => 'کهن‌الگوی اصلی بر اساس پاسخ‌های شخصیت انتخاب شده است.'];
    }

    private function positioningStatement(string $name, array $audience, string $category, string $uvp): string
    {
        $who = $audience[0] ?? 'مشتریان هدف';
        $value = $uvp ?: 'تجربه‌ای قابل اعتماد و ساده';

        return "برای {$who} که به دنبال {$category} هستند، {$name} برندی است که {$value} را ارائه می‌دهد؛ چون {$value} را با تعهد و شفافیت اجرا می‌کند.";
    }

    private function splitVocabulary(string $text): array
    {
        if (trim($text) === '') {
            return [[], []];
        }

        $parts = preg_split('/\n|\||،|,/', $text) ?: [];

        return [array_values(array_filter(array_map('trim', $parts))), []];
    }

    private function typography(array $styles): array
    {
        return [
            'heading' => 'Kalameh FaNum',
            'body' => 'Kalameh FaNum',
            'fallback' => 'Vazirmatn, Tahoma, sans-serif',
            'style' => $styles ?: ['ساده و خوانا'],
            'scale' => ['12', '14', '16', '20', '24', '32', '40'],
        ];
    }

    private function palette(string $input, string $seed): array
    {
        preg_match_all('/#([0-9a-fA-F]{3,8})/', $input, $matches);
        $hexes = array_values(array_unique(array_map(fn ($hex) => '#'.strtoupper($hex), $matches[1] ?? [])));

        $named = [
            'لیمو' => '#C7F464', 'سبز' => '#3F8F5A', 'آبی' => '#3B82F6', 'قرمز' => '#E5484D',
            'نارنجی' => '#F59E0B', 'زرد' => '#EAB308', 'بنفش' => '#8B5CF6', 'صورتی' => '#EC4899',
            'مشکی' => '#202522', 'سفید' => '#F7F9F6', 'خاکستری' => '#6B756F', 'طلایی' => '#C8A24B',
        ];

        foreach ($named as $name => $hex) {
            if (mb_strpos($input, $name) !== false) {
                $hexes[] = $hex;
            }
        }

        $hexes = array_values(array_unique($hexes));
        if ($hexes === []) {
            $hue = crc32($seed) % 360;
            $hexes = [$this->hsl($hue, 55, 46), $this->hsl(($hue + 40) % 360, 65, 52)];
        }

        $primary = $hexes[0];
        $accent = $hexes[1] ?? $this->hsl(120, 25, 55);

        return [
            'primary' => $primary,
            'accent' => $accent,
            'primary_dark' => $this->shift($primary, -18),
            'surface' => in_array('#F7F9F6', $hexes, true) ? '#F7F9F6' : '#F7F9F6',
            'graphite' => '#202522',
            'soft' => '#F7F9F6',
        ];
    }

    private function shift(string $hex, int $amount): string
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6) {
            return '#202522';
        }

        $rgb = array_map('hexdec', str_split($hex, 2));
        $rgb = array_map(fn ($c) => max(0, min(255, $c + $amount)), $rgb);

        return sprintf('#%02X%02X%02X', ...$rgb);
    }

    private function hsl(int $h, int $s, int $l): string
    {
        $s /= 100;
        $l /= 100;
        $c = (1 - abs(2 * $l - 1)) * $s;
        $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
        $m = $l - $c / 2;

        [$r, $g, $b] = match (true) {
            $h < 60 => [$c, $x, 0],
            $h < 120 => [$x, $c, 0],
            $h < 180 => [0, $c, $x],
            $h < 240 => [0, $x, $c],
            $h < 300 => [$x, 0, $c],
            default => [$c, 0, $x],
        };

        return sprintf('#%02X%02X%02X', (int) round(($r + $m) * 255), (int) round(($g + $m) * 255), (int) round(($b + $m) * 255));
    }
}
