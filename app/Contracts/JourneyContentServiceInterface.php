<?php

namespace App\Contracts;

/**
 * Kenali Diri content (config/journey.php) with Admin Product overrides applied.
 */
interface JourneyContentServiceInterface
{
    /**
     * Get the experience categories.
     *
     * @return array<int, array{key: string, label: string, icon: string}>
     */
    public function categories(): array;

    /**
     * Get one experience screen (kategori, info, situasi ... pelajaran).
     *
     * @param  string  $part  Part key.
     * @return array<string, mixed> Question with title, help, placeholder, example, prompts, mode, optional, min_chars, name.
     */
    public function experienceQuestion(string $part): array;

    /**
     * Get Langkah 2 and 3 with their questions.
     *
     * @return array<string, array{key: string, number: string, title: string, subtitle: string, description: string, questions: array<string, array<string, mixed>>}>
     */
    public function steps(): array;

    /**
     * Get one Langkah 2/3 question with its step metadata.
     *
     * @param  string  $key  Question key, e.g. "swot.s".
     * @return array<string, mixed>|null Question, or null when unknown.
     */
    public function question(string $key): ?array;

    /**
     * Get the essay settings with the six blocks.
     *
     * @return array{target: int, min: int, max: int, insight: string, blocks: array<string, array<string, mixed>>}
     */
    public function essay(): array;

    /**
     * Get the language test plan rows.
     *
     * @return array<int, array{week: string, task: string}>
     */
    public function testPlan(): array;

    /**
     * Build the override key for one field of a content element.
     *
     * @param  string  $type  question | experience | step | essay | category | test
     * @param  string  $id  Element id.
     * @param  string  $field  Field name.
     * @return string Override key.
     */
    public function key(string $type, string $id, string $field): string;

    /**
     * Get the config default of an override key, or null when the key is not a journey text.
     *
     * @param  string  $key  Override key.
     * @return string|null The default text.
     */
    public function defaultText(string $key): ?string;
}
