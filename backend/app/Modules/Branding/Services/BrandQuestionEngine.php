<?php

namespace App\Modules\Branding\Services;

use App\Models\BrandAnswer;
use App\Models\BrandDiscovery;

class BrandQuestionEngine
{
    public function bank(): array
    {
        return config('brand_questions', []);
    }

    public function version(): string
    {
        return (string) ($this->bank()['version'] ?? '1.0');
    }

    public function chapters(): array
    {
        $chapters = $this->bank()['chapters'] ?? [];
        uasort($chapters, fn ($a, $b) => ($a['order'] ?? 0) <=> ($b['order'] ?? 0));

        return $chapters;
    }

    public function questions(): array
    {
        return $this->bank()['questions'] ?? [];
    }

    public function question(string $key): ?array
    {
        $question = $this->questions()[$key] ?? null;

        return $question ? array_merge($question, ['key' => $key]) : null;
    }

    /**
     * Resolve options for a question using the user's industry and answer context.
     */
    public function optionsFor(array $question, array $answers): array
    {
        $options = $question['options'] ?? [];
        $sets = $question['option_sets'] ?? [];

        if ($sets !== []) {
            $industry = $this->value($answers, 'business.industry');
            if (is_array($industry)) {
                $industry = $industry['option'] ?? $industry['text'] ?? null;
            }

            if (is_string($industry) && isset($sets[$industry]) && is_array($sets[$industry])) {
                $options = $sets[$industry];
            }
        }

        if (! empty($question['allow_custom']) && ! isset($options['other'])) {
            $options['other'] = 'سایر (توضیح می‌دهم)';
        }

        return $options;
    }

    /** @return array<string, mixed> */
    public function answersMap(BrandDiscovery $discovery): array
    {
        return $discovery->answers()->get()->mapWithKeys(function (BrandAnswer $answer) {
            return [$answer->question_key => [
                'value' => $answer->value,
                'skipped' => $answer->skipped,
                'source' => $answer->source,
                'confidence' => $answer->confidence,
                'note' => $answer->note,
            ]];
        })->all();
    }

    public function value(array $answers, string $key): mixed
    {
        return $answers[$key]['value'] ?? null;
    }

    public function isAnswered(array $answers, string $key): bool
    {
        if (! isset($answers[$key])) {
            return false;
        }

        $answer = $answers[$key];
        if (! empty($answer['skipped'])) {
            return true;
        }

        $value = $answer['value'] ?? null;

        if (is_array($value)) {
            if (isset($value['status'])) {
                if ($value['status'] === 'has') {
                    return trim((string) ($value['text'] ?? '')) !== '';
                }

                return in_array($value['status'], ['none', 'searching'], true);
            }

            if (isset($value['option'])) {
                return $value['option'] !== 'other' || trim((string) ($value['text'] ?? '')) !== '';
            }

            if (array_key_exists('allowed', $value) || array_key_exists('banned', $value)) {
                return array_filter($value['allowed'] ?? []) !== [] || array_filter($value['banned'] ?? []) !== [];
            }

            if (array_intersect(['phone', 'email', 'address', 'website', 'socials'], array_keys($value)) !== []) {
                return array_filter($value, fn ($item) => is_array($item) ? $item !== [] : trim((string) $item) !== '') !== [];
            }

            return array_filter($value, fn ($item) => $item !== null && $item !== '') !== [];
        }

        return $value !== null && trim((string) $value) !== '';
    }

    public function isApplicable(array $question, array $answers): bool
    {
        $rules = $question['when'] ?? [];

        foreach ($rules as $rule) {
            $ref = $rule['question'] ?? null;
            if (! $ref) {
                continue;
            }

            $entry = $answers[$ref] ?? null;
            $value = $entry['value'] ?? null;

            if (array_key_exists('filled', $rule)) {
                $filled = $this->isAnswered($answers, $ref) && ! $this->isEmptyValue($value);
                if ($filled !== (bool) $rule['filled']) {
                    return false;
                }
            }

            if (isset($rule['in'])) {
                $candidates = (array) $rule['in'];
                $actual = is_array($value) ? array_values(array_filter($value, 'is_scalar')) : [$value];
                if (array_intersect($candidates, $actual) === []) {
                    return false;
                }
            }

            if (isset($rule['not_in'])) {
                $actual = is_array($value) ? array_values(array_filter($value, 'is_scalar')) : [$value];
                if (array_intersect((array) $rule['not_in'], $actual) !== []) {
                    return false;
                }
            }

            if (isset($rule['status_not'])) {
                $status = is_array($value) ? ($value['status'] ?? null) : $value;
                if ($status === $rule['status_not']) {
                    return false;
                }
            }
        }

        return true;
    }

    public function applicableQuestions(BrandDiscovery $discovery, ?array $answers = null): array
    {
        $answers ??= $this->answersMap($discovery);

        return array_filter(
            $this->questions(),
            fn (array $question) => $this->isApplicable($question, $answers),
        );
    }

    public function applicableKeys(BrandDiscovery $discovery, ?array $answers = null): array
    {
        return array_keys($this->applicableQuestions($discovery, $answers));
    }

    public function nextQuestion(BrandDiscovery $discovery, ?array $answers = null): ?array
    {
        $answers ??= $this->answersMap($discovery);

        foreach ($this->applicableQuestions($discovery, $answers) as $key => $question) {
            if (! $this->isAnswered($answers, $key)) {
                return array_merge($question, ['key' => $key]);
            }
        }

        // AI-guided follow-up questions saved by the analysis step.
        foreach (($discovery->meta['ai_questions'] ?? []) as $question) {
            $key = $question['key'] ?? null;
            if ($key && ! $this->isAnswered($answers, $key)) {
                return $question;
            }
        }

        return null;
    }

    public function progress(BrandDiscovery $discovery, ?array $answers = null): int
    {
        $answers ??= $this->answersMap($discovery);
        $keys = $this->applicableKeys($discovery, $answers);
        if ($keys === []) {
            return 0;
        }

        $answered = count(array_filter($keys, fn ($key) => $this->isAnswered($answers, $key)));

        return (int) round($answered / count($keys) * 100);
    }

    public function chapterSummary(BrandDiscovery $discovery, ?array $answers = null): array
    {
        $answers ??= $this->answersMap($discovery);
        $result = [];

        foreach ($this->chapters() as $key => $chapter) {
            $questions = array_filter($this->questions(), fn ($q) => ($q['chapter'] ?? null) === $key);
            $applicable = array_filter($this->applicableQuestions($discovery, $answers), fn ($q) => ($q['chapter'] ?? null) === $key);
            $answered = count(array_filter(array_keys($applicable), fn ($qKey) => $this->isAnswered($answers, $qKey)));

            $result[] = [
                'key' => $key,
                'title' => $chapter['title'],
                'subtitle' => $chapter['subtitle'] ?? null,
                'order' => $chapter['order'] ?? 0,
                'total' => count($questions),
                'applicable' => count($applicable),
                'answered' => $answered,
                'progress' => count($applicable) ? (int) round($answered / count($applicable) * 100) : 100,
            ];
        }

        return $result;
    }

    public function summary(BrandDiscovery $discovery): array
    {
        $answers = $this->answersMap($discovery);

        return [
            'progress' => $this->progress($discovery, $answers),
            'answers_count' => count(array_filter(array_keys($answers), fn ($key) => $this->isAnswered($answers, $key))),
            'applicable_total' => count($this->applicableKeys($discovery, $answers)),
            'current' => $this->nextQuestion($discovery, $answers),
            'chapters' => $this->chapterSummary($discovery, $answers),
            'answers' => $answers,
        ];
    }

    private function isEmptyValue(mixed $value): bool
    {
        if (is_array($value)) {
            if (isset($value['status'])) {
                return $value['status'] !== 'has' || trim((string) ($value['text'] ?? '')) === '';
            }

            return array_filter($value, fn ($item) => $item !== null && $item !== '') === [];
        }

        return $value === null || trim((string) $value) === '';
    }
}
