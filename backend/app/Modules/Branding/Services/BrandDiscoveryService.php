<?php

namespace App\Modules\Branding\Services;

use App\Models\BrandAnswer;
use App\Models\BrandDiscovery;

class BrandDiscoveryService
{
    public function __construct(private readonly BrandQuestionEngine $questions) {}

    public function start(\App\Models\Project $project, string $mode = 'new'): BrandDiscovery
    {
        $discovery = BrandDiscovery::query()
            ->where('project_id', $project->id)
            ->whereIn('status', ['in_progress', 'ready', 'analyzing'])
            ->latest('last_activity_at')
            ->first();

        if ($discovery) {
            return $discovery;
        }

        $discovery = BrandDiscovery::create([
            'organization_id' => $project->organization_id,
            'project_id' => $project->id,
            'mode' => $mode,
            'status' => 'in_progress',
            'question_bank_version' => $this->questions->version(),
            'progress' => 0,
            'answers_count' => 0,
            'meta' => [],
            'last_activity_at' => now(),
        ]);

        $this->prefill($discovery, $project);
        $this->recalculate($discovery);

        return $discovery->fresh();
    }

    public function saveAnswers(BrandDiscovery $discovery, array $answers): BrandDiscovery
    {
        $bank = $this->questions->questions();
        $aiQuestions = collect($discovery->meta['ai_questions'] ?? [])->keyBy('key')->all();

        foreach ($answers as $answer) {
            $key = $answer['key'] ?? null;
            if (! $key || (! isset($bank[$key]) && ! isset($aiQuestions[$key]))) {
                continue;
            }

            $question = $bank[$key] ?? $aiQuestions[$key];
            $skipped = (bool) ($answer['skipped'] ?? false);
            $value = $skipped ? null : $this->normalizeValue($question, $answer['value'] ?? null);

            BrandAnswer::query()->updateOrCreate(
                ['discovery_id' => $discovery->id, 'question_key' => $key],
                [
                    'chapter' => $question['chapter'] ?? 'strategy',
                    'value' => $value,
                    'source' => $answer['source'] ?? 'user',
                    'confidence' => (int) ($answer['confidence'] ?? 100),
                    'skipped' => $skipped,
                    'note' => $answer['note'] ?? null,
                ],
            );
        }

        $discovery->forceFill(['last_activity_at' => now()])->save();
        $this->recalculate($discovery);

        return $discovery->fresh();
    }

    public function skip(BrandDiscovery $discovery, string $key): BrandDiscovery
    {
        $question = $this->questions->question($key);
        if (! $question) {
            return $discovery;
        }

        BrandAnswer::query()->updateOrCreate(
            ['discovery_id' => $discovery->id, 'question_key' => $key],
            [
                'chapter' => $question['chapter'] ?? 'strategy',
                'value' => null,
                'source' => 'user',
                'skipped' => true,
            ],
        );

        $discovery->forceFill(['last_activity_at' => now()])->save();
        $this->recalculate($discovery);

        return $discovery->fresh();
    }

    public function recalculate(BrandDiscovery $discovery): void
    {
        $answers = $this->questions->answersMap($discovery);
        $next = $this->questions->nextQuestion($discovery, $answers);
        $progress = $this->questions->progress($discovery, $answers);

        $discovery->forceFill([
            'progress' => $progress,
            'answers_count' => count(array_filter(
                array_keys($answers),
                fn ($key) => $this->questions->isAnswered($answers, $key),
            )),
            'current_question' => $next['key'] ?? null,
            'status' => $next === null && in_array($discovery->status, ['in_progress', 'analyzing'], true)
                ? 'ready'
                : ($discovery->status === 'ready' && $next !== null ? 'in_progress' : $discovery->status),
            'last_activity_at' => now(),
        ])->save();
    }

    public function prefill(BrandDiscovery $discovery, \App\Models\Project $project): void
    {
        $entries = [];

        if ($project->name) {
            $entries['business.name'] = [
                'value' => ['status' => 'has', 'text' => $project->name],
                'source' => 'project',
            ];
        }

        if ($project->industry) {
            $entries['business.industry'] = [
                'value' => $project->industry,
                'source' => 'project',
            ];
        }

        $brand = $project->brand ?? [];
        if (! empty($brand['tagline'])) {
            $entries['verbal.tagline'] = [
                'value' => ['status' => 'has', 'text' => $brand['tagline']],
                'source' => 'project',
            ];
        }

        if (! empty($brand['palette'])) {
            $entries['visual.colors'] = [
                'value' => implode('، ', array_values($brand['palette'])),
                'source' => 'project',
            ];
        }

        $kit = \App\Models\BrandKit::query()->where('project_id', $project->id)->latest()->first();
        if ($kit) {
            if ($kit->tagline && empty($entries['verbal.tagline'])) {
                $entries['verbal.tagline'] = [
                    'value' => ['status' => 'has', 'text' => $kit->tagline],
                    'source' => 'kit',
                ];
            }
            if ($kit->values) {
                $entries['strategy.values'] = ['value' => $kit->values, 'source' => 'kit'];
            }
            if ($kit->palette && empty($entries['visual.colors'])) {
                $entries['visual.colors'] = [
                    'value' => implode('، ', array_values($kit->palette)),
                    'source' => 'kit',
                ];
            }
        }

        foreach ($entries as $key => $entry) {
            BrandAnswer::query()->updateOrCreate(
                ['discovery_id' => $discovery->id, 'question_key' => $key],
                [
                    'chapter' => $this->questions->question($key)['chapter'] ?? 'business',
                    'value' => $entry['value'],
                    'source' => $entry['source'],
                    'confidence' => 100,
                    'skipped' => false,
                ],
            );
        }
    }

    public function state(BrandDiscovery $discovery): array
    {
        $summary = $this->questions->summary($discovery);

        if ($summary['current']) {
            $summary['current']['options'] = $this->questions->optionsFor($summary['current'], $summary['answers']);
        }

        return [
            'discovery' => [
                'id' => $discovery->id,
                'mode' => $discovery->mode,
                'stage' => $discovery->stage,
                'entity_type' => $discovery->entity_type,
                'status' => $discovery->status,
                'progress' => $summary['progress'],
                'answers_count' => $summary['answers_count'],
                'applicable_total' => $summary['applicable_total'],
                'current_question' => $summary['current']['key'] ?? null,
                'last_activity_at' => $discovery->last_activity_at,
                'meta' => $discovery->meta,
            ],
            'question' => $summary['current'],
            'chapters' => $summary['chapters'],
            'answers' => $summary['answers'],
            'questions' => collect($this->questions->applicableQuestions($discovery))
                ->map(fn ($question, $key) => array_merge($question, [
                    'key' => $key,
                    'options' => $this->questions->optionsFor($question, $summary['answers']),
                ]))
                ->values()
                ->all(),
            'ai_questions' => $discovery->meta['ai_questions'] ?? [],
        ];
    }

    private function normalizeValue(array $question, mixed $value): mixed
    {
        $type = $question['type'] ?? 'text';

        if ($type === 'text_with_status') {
            $status = is_array($value) ? ($value['status'] ?? null) : null;
            $text = is_array($value) ? ($value['text'] ?? '') : (string) $value;

            return [
                'status' => $status ?: ($text !== '' ? 'has' : 'none'),
                'text' => mb_substr(trim((string) $text), 0, 2000),
            ];
        }

        if ($type === 'color') {
            $items = is_array($value) ? $value : preg_split('/[,\s]+/', (string) $value);
            $items = array_values(array_unique(array_filter(array_map(function ($item) {
                $item = strtoupper(trim((string) $item));

                return preg_match('/^#[0-9A-F]{6}$/', $item) ? $item : null;
            }, $items ?? []))));

            return array_slice($items, 0, 6);
        }

        if ($type === 'vocabulary') {
            $data = is_array($value) ? $value : [];

            return [
                'allowed' => array_values(array_filter(array_map('trim', $data['allowed'] ?? []))),
                'banned' => array_values(array_filter(array_map('trim', $data['banned'] ?? []))),
            ];
        }

        if ($type === 'contact') {
            $data = is_array($value) ? $value : [];
            $socials = $data['socials'] ?? [];
            if (! is_array($socials)) {
                $socials = array_filter(array_map('trim', preg_split('/[,\n]/', (string) $socials)));
            }

            return [
                'phone' => mb_substr(trim((string) ($data['phone'] ?? '')), 0, 40),
                'email' => mb_substr(trim((string) ($data['email'] ?? '')), 0, 120),
                'website' => mb_substr(trim((string) ($data['website'] ?? '')), 0, 200),
                'address' => mb_substr(trim((string) ($data['address'] ?? '')), 0, 500),
                'socials' => array_values(array_filter(array_map('trim', $socials))),
            ];
        }

        if ($type === 'multi') {
            $items = is_array($value) ? $value : array_filter(array_map('trim', explode(',', (string) $value)));
            $items = array_values(array_unique(array_filter($items, fn ($item) => $item !== null && $item !== '')));

            if (! empty($question['max'])) {
                $items = array_slice($items, 0, (int) $question['max']);
            }

            if (! empty($question['exclusive']) && array_intersect($question['exclusive'], $items) !== []) {
                return array_values(array_intersect($question['exclusive'], $items));
            }

            return $items;
        }

        if ($type === 'single' && is_array($value)) {
            $option = (string) ($value['option'] ?? $value['value'] ?? '');
            $text = trim((string) ($value['text'] ?? ''));

            if ($option === 'other') {
                return ['option' => 'other', 'text' => mb_substr($text, 0, 500)];
            }

            return $option ?: $text;
        }

        if (is_array($value)) {
            return array_values($value);
        }

        return mb_substr(trim((string) $value), 0, 4000);
    }
}
