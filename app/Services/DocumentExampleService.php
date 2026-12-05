<?php

namespace App\Services;

use App\Contracts\DocumentExampleServiceInterface;
use App\Models\DocumentExample;

/**
 * Matches checklist names to the shared "Contoh berkas" pictures. An alias matches as whole words (case ignored), and
 * the longest matching alias wins, so "surat keterangan tidak mampu" beats "surat keterangan". Rows are read once
 * per request.
 */
class DocumentExampleService implements DocumentExampleServiceInterface
{
    /**
     * Active examples with an image, loaded once per request.
     *
     * @var array<int, array{key: string, title: string, image_url: string, alt: string, note: string|null, aliases: array<int, string>}>|null
     */
    private ?array $examples = null;

    /**
     * {@inheritDoc}
     */
    public function forName(string $name): ?array
    {
        $haystack = ' '.mb_strtolower(trim((string) preg_replace('/[^\pL\pN]+/u', ' ', $name))).' ';
        $best = null;
        $best_length = 0;

        foreach ($this->examples() as $example) {
            foreach ($example['aliases'] as $alias) {
                $needle = ' '.mb_strtolower(trim((string) preg_replace('/[^\pL\pN]+/u', ' ', $alias))).' ';

                if (trim($needle) !== '' && str_contains($haystack, $needle) && mb_strlen($needle) > $best_length) {
                    $best = $example;
                    $best_length = mb_strlen($needle);
                }
            }
        }

        if ($best === null) {
            return null;
        }

        unset($best['aliases']);

        return $best;
    }

    /**
     * Active examples that have a picture.
     *
     * @return array<int, array{key: string, title: string, image_url: string, alt: string, note: string|null, aliases: array<int, string>}>
     */
    private function examples(): array
    {
        if ($this->examples !== null) {
            return $this->examples;
        }

        $this->examples = [];

        foreach (DocumentExample::query()->active()->get() as $example) {
            $url = $example->imageUrl();

            if ($url === null) {
                continue;
            }

            $this->examples[] = [
                'key' => $example->key,
                'title' => $example->title,
                'image_url' => $url,
                'alt' => (string) ($example->alt_text ?: 'Contoh '.$example->title),
                'note' => $example->note,
                'aliases' => array_values(array_filter([$example->title, ...($example->aliases ?? [])], 'is_string')),
            ];
        }

        return $this->examples;
    }
}
