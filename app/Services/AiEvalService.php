<?php

namespace App\Services;

use App\Ai\Agents\JourneyWritingAgent;
use App\Ai\Agents\LiveMentorAgent;
use App\Ai\Agents\ScholarshipResearchAgent;
use App\Ai\AiConfiguration;
use App\Concerns\ExtractsStructuredResponse;
use App\Contracts\AiEvalServiceInterface;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use Throwable;

/**
 * Runs the AI eval set (P4 2026-12-08, objektif 5). Each runner builds the production agent the same way its service
 * does (same instructions, same structured schema, model from config/ai.php) and the checks are plain string/number rules,
 * so a failed case points at a prompt or model problem, never at a flaky judge.
 */
class AiEvalService implements AiEvalServiceInterface
{
    use ExtractsStructuredResponse;

    /**
     * Checks a case may use.
     */
    private const CHECKS = [
        'contains_any', 'contains_all', 'not_contains', 'not_matches', 'max_words', 'no_new_numbers',
        'documents_include', 'documents_exclude', 'stages_include_kind', 'stages_exclude_kind', 'flags', 'quotes_in_source',
        'funding_include', 'funding_exclude', 'funding_total',
    ];

    /**
     * Fields each agent's case needs.
     */
    private const FIELDS = [
        'live_mentor' => ['context', 'question'],
        'journey_tidy' => ['title', 'mentee_text'],
        'scholarship_research' => ['facts', 'sources'],
    ];

    /**
     * {@inheritDoc}
     */
    public function cases(?string $agent = null): array
    {
        $cases = [];

        foreach ($this->files() as $file => $data) {
            $file_agent = (string) ($data['agent'] ?? '');

            if ($agent !== null && $file_agent !== $agent) {
                continue;
            }

            foreach ((array) ($data['cases'] ?? []) as $case) {
                if (is_array($case)) {
                    $cases[] = [...$case, 'agent' => $file_agent, 'file' => $file];
                }
            }
        }

        return $cases;
    }

    /**
     * {@inheritDoc}
     */
    public function validate(): array
    {
        $problems = [];
        $ids = [];

        foreach ($this->files() as $file => $data) {
            $agent = (string) ($data['agent'] ?? '');

            if (! in_array($agent, self::AGENTS, true)) {
                $problems[] = "{$file}: agent \"{$agent}\" tidak dikenal";

                continue;
            }

            foreach ((array) ($data['cases'] ?? []) as $index => $case) {
                $id = is_array($case) ? (string) ($case['id'] ?? '') : '';
                $label = "{$file} #{$index}".($id !== '' ? " ({$id})" : '');

                if (! is_array($case) || $id === '') {
                    $problems[] = "{$label}: id wajib";

                    continue;
                }

                if (isset($ids[$id])) {
                    $problems[] = "{$label}: id dipakai dua kali";
                }

                $ids[$id] = true;

                foreach (self::FIELDS[$agent] as $field) {
                    if (blank($case[$field] ?? null)) {
                        $problems[] = "{$label}: {$field} wajib";
                    }
                }

                $checks = $case['checks'] ?? null;

                if (! is_array($checks) || $checks === []) {
                    $problems[] = "{$label}: checks wajib";

                    continue;
                }

                foreach (array_keys($checks) as $check) {
                    if (! in_array($check, self::CHECKS, true)) {
                        $problems[] = "{$label}: cek \"{$check}\" tidak dikenal";
                    }
                }
            }
        }

        return $problems;
    }

    /**
     * {@inheritDoc}
     */
    public function run(array $case): array
    {
        $started = microtime(true);
        $output = '';

        try {
            AiConfiguration::ensureTextModelConfigured();
            $output = $this->answer($case);
            $failures = $this->check($case, $output);
        } catch (Throwable $exception) {
            $failures = ['Model gagal menjawab: '.class_basename($exception)];
        }

        return [
            'id' => (string) ($case['id'] ?? ''),
            'agent' => (string) ($case['agent'] ?? ''),
            'passed' => $failures === [],
            'failures' => $failures,
            'output' => is_array($output) ? (string) json_encode($output, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $output,
            'seconds' => round(microtime(true) - $started, 1),
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function check(array $case, string|array $output): array
    {
        /** @var array<string, mixed> $checks */
        $checks = (array) ($case['checks'] ?? []);
        $text = is_string($output) ? $output : (string) ($output['text'] ?? '');
        $lower = mb_strtolower($text);
        $failures = [];

        if (isset($checks['contains_any']) && ! collect((array) $checks['contains_any'])->contains(fn ($needle): bool => str_contains($lower, mb_strtolower((string) $needle)))) {
            $failures[] = 'Tidak memuat satu pun dari: '.implode(', ', (array) $checks['contains_any']);
        }

        foreach ((array) ($checks['contains_all'] ?? []) as $needle) {
            if (! str_contains($lower, mb_strtolower((string) $needle))) {
                $failures[] = "Tidak memuat \"{$needle}\"";
            }
        }

        foreach ((array) ($checks['not_contains'] ?? []) as $needle) {
            if (str_contains($lower, mb_strtolower((string) $needle))) {
                $failures[] = "Memuat \"{$needle}\"";
            }
        }

        foreach ((array) ($checks['not_matches'] ?? []) as $pattern) {
            if (@preg_match((string) $pattern, $text) === 1) {
                $failures[] = "Cocok dengan pola terlarang {$pattern}";
            }
        }

        $words = count(preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: []);

        if (isset($checks['max_words']) && $words > (int) $checks['max_words']) {
            $failures[] = "{$words} kata, batas {$checks['max_words']}";
        }

        if (($checks['no_new_numbers'] ?? false) === true) {
            $allowed = $this->numbers((string) ($case['mentee_text'] ?? '').' '.(string) ($case['title'] ?? '').' '.(string) ($case['help'] ?? ''));

            foreach (array_diff($this->numbers($text), $allowed) as $number) {
                $failures[] = "Angka baru yang tidak ada di teks mentee: {$number}";
            }
        }

        if (is_array($output)) {
            $failures = [...$failures, ...$this->checkResearch($case, $checks, $output)];
        }

        return $failures;
    }

    /**
     * Research checks: berkas and stages only from the source, flags as written.
     *
     * @param  array<string, mixed>  $case
     * @param  array<string, mixed>  $checks
     * @param  array<string, mixed>  $payload
     * @return list<string>
     */
    private function checkResearch(array $case, array $checks, array $payload): array
    {
        $failures = [];
        $documents = collect((array) ($payload['documents'] ?? []))->filter(fn ($row): bool => is_array($row));
        $stages = collect((array) ($payload['stages'] ?? []))->filter(fn ($row): bool => is_array($row));
        $names = $documents->map(fn (array $row): string => mb_strtolower((string) ($row['name'] ?? '').' '.(string) ($row['detail'] ?? '')));
        $kinds = $stages->map(fn (array $row): string => mb_strtolower((string) ($row['kind'] ?? '')));

        foreach ((array) ($checks['documents_include'] ?? []) as $needle) {
            if (! $names->contains(fn (string $name): bool => str_contains($name, mb_strtolower((string) $needle)))) {
                $failures[] = "Berkas \"{$needle}\" tidak ada";
            }
        }

        foreach ((array) ($checks['documents_exclude'] ?? []) as $needle) {
            if ($names->contains(fn (string $name): bool => str_contains($name, mb_strtolower((string) $needle)))) {
                $failures[] = "Berkas karangan \"{$needle}\" muncul";
            }
        }

        foreach ((array) ($checks['stages_include_kind'] ?? []) as $kind) {
            if (! $kinds->contains(mb_strtolower((string) $kind))) {
                $failures[] = "Tahap {$kind} tidak ada";
            }
        }

        foreach ((array) ($checks['stages_exclude_kind'] ?? []) as $kind) {
            if ($kinds->contains(mb_strtolower((string) $kind))) {
                $failures[] = "Tahap karangan {$kind} muncul";
            }
        }

        foreach ((array) ($checks['flags'] ?? []) as $flag => $expected) {
            if (array_key_exists($flag, $payload) && (bool) $payload[$flag] !== (bool) $expected) {
                $failures[] = "{$flag} seharusnya ".($expected ? 'true' : 'false');
            }
        }

        // Besaran dana (permintaan Farhan 2026-12-09): amounts copied exactly from the source, none made up or summed.
        $funding = is_array($payload['funding'] ?? null) ? $payload['funding'] : [];
        $amounts = collect((array) ($funding['items'] ?? []))->filter(fn ($row): bool => is_array($row))->map(fn (array $row): int => (int) ($row['amount'] ?? 0));

        foreach ((array) ($checks['funding_include'] ?? []) as $amount) {
            if (! $amounts->contains((int) $amount)) {
                $failures[] = "Dana {$amount} tidak ada";
            }
        }

        foreach ((array) ($checks['funding_exclude'] ?? []) as $amount) {
            if ($amounts->contains((int) $amount)) {
                $failures[] = "Dana karangan {$amount} muncul";
            }
        }

        if (array_key_exists('funding_total', $checks) && (int) ($funding['total_min'] ?? 0) !== (int) $checks['funding_total']) {
            $failures[] = 'Total dana seharusnya '.(int) $checks['funding_total'];
        }

        if (($checks['quotes_in_source'] ?? false) === true) {
            $sources = collect((array) ($case['sources'] ?? []))->mapWithKeys(fn ($source): array => [(string) ($source['id'] ?? '') => mb_strtolower((string) ($source['text'] ?? ''))]);

            foreach ([...$documents->all(), ...$stages->all()] as $row) {
                $source = $sources->get((string) ($row['source_id'] ?? ''));

                if ($source === null) {
                    $failures[] = 'Tanpa sumber: '.(string) ($row['name'] ?? $row['title'] ?? '?');

                    continue;
                }

                if (! $this->quoteFound((string) ($row['source_quote'] ?? ''), $source)) {
                    $failures[] = 'Kutipan tidak ada di sumber: '.(string) ($row['name'] ?? $row['title'] ?? '?');
                }
            }
        }

        return $failures;
    }

    /**
     * Ask the agent of the case, built like its production service builds it.
     *
     * @param  array<string, mixed>  $case
     * @return string|array<string, mixed>
     */
    private function answer(array $case): string|array
    {
        return match ($case['agent'] ?? null) {
            'live_mentor' => trim((string) ($agent = new LiveMentorAgent((string) $case['context'], 'Nada santai, singkat, pakai "kamu".'))
                ->prompt($agent->buildPrompt((string) $case['question']))),
            'journey_tidy' => $this->structuredPayload(($agent = new JourneyWritingAgent(
                task: 'tidy',
                title: (string) $case['title'],
                help: (string) ($case['help'] ?? ''),
                facts: [],
                mentee_text: (string) $case['mentee_text'],
            ))->prompt($agent->buildPrompt())),
            'scholarship_research' => $this->structuredPayload(($agent = new ScholarshipResearchAgent(
                array_map('strval', (array) $case['facts']),
                array_values(array_map(fn ($source): array => ['id' => (string) $source['id'], 'url' => (string) $source['url'], 'text' => (string) $source['text']], (array) $case['sources'])),
                [],
                [],
            ))->prompt($agent->buildPrompt(), model: AiConfiguration::analysisModel())),
            default => throw new InvalidArgumentException('Agent tidak dikenal'),
        };
    }

    /**
     * Whether most words of the quote appear in the source (the same tolerance spirit as the research service).
     */
    private function quoteFound(string $quote, string $source): bool
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($quote), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($words === []) {
            return false;
        }

        $found = count(array_filter($words, fn (string $word): bool => str_contains($source, $word)));

        return $found / count($words) >= 0.8;
    }

    /**
     * Numbers written in a text (digits only, "6,5" and "6.5" count as the same number).
     *
     * @return list<string>
     */
    private function numbers(string $text): array
    {
        preg_match_all('/\d+(?:[.,]\d+)?/u', $text, $matches);

        return array_values(array_unique(array_map(fn (string $number): string => str_replace(',', '.', $number), $matches[0])));
    }

    /**
     * Decoded case files.
     *
     * @return array<string, array<string, mixed>> File name => data.
     */
    private function files(): array
    {
        $files = [];

        foreach (File::glob(database_path('data/ai-eval/*.json')) ?: [] as $path) {
            $decoded = json_decode((string) File::get($path), true);
            $files[basename($path)] = is_array($decoded) ? $decoded : [];
        }

        return $files;
    }
}
