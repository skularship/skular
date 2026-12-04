<?php

namespace App\Services;

use App\Contracts\ContentOverrideServiceInterface;
use App\Contracts\JourneyContentServiceInterface;

/**
 * Reads Kenali Diri content from config/journey.php and applies Admin Product overrides.
 *
 * Override keys follow "journey.<type>:<id>:<field>", for example
 * "journey.question:swot.s:title". Prompts are stored as one prompt per line.
 */
class JourneyContentService implements JourneyContentServiceInterface
{
    /**
     * Text fields of a question that Admin Product may change.
     *
     * @var array<int, string>
     */
    public const QUESTION_FIELDS = ['title', 'help', 'placeholder', 'example', 'prompts'];

    /**
     * @param  ContentOverrideServiceInterface  $overrides  In-place edits.
     */
    public function __construct(private readonly ContentOverrideServiceInterface $overrides) {}

    /**
     * Get the experience categories.
     *
     * @return array<int, array{key: string, label: string, icon: string}>
     */
    public function categories(): array
    {
        /** @var array<int, array{key: string, label: string, icon: string}> $categories */
        $categories = config('journey.categories', []);

        return array_map(fn (array $category): array => [
            ...$category,
            'label' => $this->overrides->get($this->key('category', $category['key'], 'label'), $category['label']),
        ], $categories);
    }

    /**
     * Get one experience screen.
     *
     * @param  string  $part  Part key.
     * @return array<string, mixed>
     */
    public function experienceQuestion(string $part): array
    {
        /** @var array<string, mixed> $question */
        $question = config('journey.experience_questions.'.$part, []);

        return $this->applyFields('experience', $part, $question);
    }

    /**
     * Get Langkah 2 and 3 with their questions.
     *
     * @return array<string, array{key: string, number: string, title: string, subtitle: string, description: string, questions: array<string, array<string, mixed>>}>
     */
    public function steps(): array
    {
        /** @var array<string, array<string, mixed>> $steps */
        $steps = config('journey.steps', []);
        $result = [];

        foreach ($steps as $step_key => $step) {
            $questions = [];

            /** @var array<string, array<string, mixed>> $raw_questions */
            $raw_questions = $step['questions'] ?? [];

            foreach ($raw_questions as $question_key => $question) {
                $questions[$question_key] = [
                    ...$this->applyFields('question', $question_key, $question),
                    'key' => $question_key,
                    'step' => $step_key,
                ];
            }

            $result[$step_key] = [
                'key' => $step_key,
                'number' => (string) ($step['number'] ?? ''),
                'title' => $this->overrides->get($this->key('step', $step_key, 'title'), (string) ($step['title'] ?? '')),
                'subtitle' => $this->overrides->get($this->key('step', $step_key, 'subtitle'), (string) ($step['subtitle'] ?? '')),
                'description' => $this->overrides->get($this->key('step', $step_key, 'description'), (string) ($step['description'] ?? '')),
                'questions' => $questions,
            ];
        }

        return $result;
    }

    /**
     * Get one Langkah 2/3 question with its step metadata.
     *
     * @param  string  $key  Question key.
     * @return array<string, mixed>|null
     */
    public function question(string $key): ?array
    {
        foreach ($this->steps() as $step) {
            if (isset($step['questions'][$key])) {
                return [
                    ...$step['questions'][$key],
                    'step_number' => $step['number'],
                    'step_title' => $step['title'],
                ];
            }
        }

        return null;
    }

    /**
     * Get the essay settings with the six blocks.
     *
     * @return array{target: int, min: int, max: int, insight: string, blocks: array<string, array<string, mixed>>}
     */
    public function essay(): array
    {
        /** @var array<string, array<string, mixed>> $blocks */
        $blocks = config('journey.essay.blocks', []);
        $result = [];

        foreach ($blocks as $block_key => $block) {
            $result[$block_key] = [
                ...$block,
                'key' => $block_key,
                'title' => $this->overrides->get($this->key('essay', $block_key, 'title'), (string) ($block['title'] ?? '')),
                'tip' => $this->overrides->get($this->key('essay', $block_key, 'tip'), (string) ($block['tip'] ?? '')),
            ];
        }

        return [
            'target' => (int) config('journey.essay.target', 1750),
            'min' => (int) config('journey.essay.min', 1500),
            'max' => (int) config('journey.essay.max', 2000),
            'insight' => $this->overrides->get($this->key('essay', 'all', 'insight'), (string) config('journey.essay.insight', '')),
            'blocks' => $result,
        ];
    }

    /**
     * Get the language test plan rows.
     *
     * @return array<int, array{week: string, task: string}>
     */
    public function testPlan(): array
    {
        /** @var array<int, array{week: string, task: string}> $plan */
        $plan = config('journey.test_plan', []);

        return array_map(fn (array $row, int $index): array => [
            'week' => $this->overrides->get($this->key('test', (string) $index, 'week'), $row['week']),
            'task' => $this->overrides->get($this->key('test', (string) $index, 'task'), $row['task']),
        ], $plan, array_keys($plan));
    }

    /**
     * Build the override key for one field of a content element.
     *
     * @param  string  $type  Element type.
     * @param  string  $id  Element id.
     * @param  string  $field  Field name.
     * @return string Override key.
     */
    public function key(string $type, string $id, string $field): string
    {
        return 'journey.'.$type.':'.$id.':'.$field;
    }

    /**
     * Get the config default of an override key, or null when the key is not a journey text.
     *
     * @param  string  $key  Override key, e.g. "journey.question:swot.s:title".
     * @return string|null The default text.
     */
    public function defaultText(string $key): ?string
    {
        if (! preg_match('/^journey\.([a-z]+):([a-z0-9_.]+):([a-z_]+)$/', $key, $match)) {
            return null;
        }

        [, $type, $id, $field] = $match;

        $element = match ($type) {
            'question' => $this->rawQuestion($id),
            'experience' => config('journey.experience_questions.'.$id),
            'step' => config('journey.steps.'.$id),
            'category' => collect((array) config('journey.categories', []))->firstWhere('key', $id),
            'essay' => $id === 'all' ? ['insight' => config('journey.essay.insight')] : config('journey.essay.blocks.'.$id),
            'test' => config('journey.test_plan.'.$id),
            default => null,
        };

        if (! is_array($element) || ! array_key_exists($field, $element)) {
            return null;
        }

        $value = $element[$field];

        return is_array($value) ? implode("\n", array_map('strval', $value)) : (string) $value;
    }

    /**
     * Find a question in config without overrides.
     *
     * @return array<string, mixed>|null
     */
    private function rawQuestion(string $key): ?array
    {
        foreach ((array) config('journey.steps', []) as $step) {
            if (is_array($step) && isset($step['questions'][$key]) && is_array($step['questions'][$key])) {
                return $step['questions'][$key];
            }
        }

        return null;
    }

    /**
     * Apply overrides to the editable text fields of one element.
     *
     * @param  array<string, mixed>  $element
     * @return array<string, mixed>
     */
    private function applyFields(string $type, string $id, array $element): array
    {
        foreach (self::QUESTION_FIELDS as $field) {
            if ($field === 'prompts') {
                /** @var array<int, string> $prompts */
                $prompts = $element['prompts'] ?? [];
                $text = $this->overrides->get($this->key($type, $id, 'prompts'), implode("\n", $prompts));
                $element['prompts'] = array_values(array_filter(array_map('trim', explode("\n", $text)), fn (string $line): bool => $line !== ''));

                continue;
            }

            if (array_key_exists($field, $element)) {
                $element[$field] = $this->overrides->get($this->key($type, $id, $field), (string) $element[$field]);
            }
        }

        return $element;
    }
}
