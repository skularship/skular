<?php

namespace App\Console\Commands;

use App\Contracts\AiEvalServiceInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * `php artisan ai:eval` (P4 2026-12-08, objektif 5): runs the AI eval set against the configured model before a release
 * and fails when fewer than ai.eval.min_pass_percent of the cases pass. --dry only checks the case files (no model call,
 * no cost; also run by the test suite). Each real run is saved to storage/app/ai-eval/ for the history.
 */
class RunAiEval extends Command
{
    /**
     * @var string
     */
    protected $signature = 'ai:eval
        {--agent= : live_mentor | journey_tidy | scholarship_research (default semua)}
        {--dry : Hanya cek format kasus, tanpa memanggil model}';

    /**
     * @var string
     */
    protected $description = 'Jalankan eval set AI (memakai kuota model) sebelum rilis';

    /**
     * Execute the console command.
     */
    public function handle(AiEvalServiceInterface $eval): int
    {
        $problems = $eval->validate();

        foreach ($problems as $problem) {
            $this->error($problem);
        }

        if ($problems !== []) {
            return self::FAILURE;
        }

        $agent = $this->option('agent');
        $agent = is_string($agent) && $agent !== '' ? $agent : null;

        if ($agent !== null && ! in_array($agent, AiEvalServiceInterface::AGENTS, true)) {
            $this->error("Agent {$agent} tidak dikenal.");

            return self::FAILURE;
        }

        $cases = $eval->cases($agent);

        if ($this->option('dry')) {
            $this->info(count($cases).' kasus valid. Tidak ada model yang dipanggil.');

            return self::SUCCESS;
        }

        $results = [];

        foreach ($cases as $case) {
            $result = $eval->run($case);
            $results[] = $result;
            $this->line(($result['passed'] ? '<info>LULUS</info> ' : '<error>GAGAL</error> ').$result['id'].' ('.$result['seconds'].' dtk)');

            foreach ($result['failures'] as $failure) {
                $this->line("    - {$failure}");
            }
        }

        $passed = count(array_filter($results, fn (array $result): bool => $result['passed']));
        $percent = $results === [] ? 0 : (int) floor($passed / count($results) * 100);
        $minimum = (int) config('ai.eval.min_pass_percent', 80);

        Storage::disk('local')->put('ai-eval/'.now()->format('Ymd-His').'.json', (string) json_encode([
            'at' => now()->toIso8601String(),
            'model' => (string) config('ai.providers.openrouter.models.text.default'),
            'passed' => $passed,
            'total' => count($results),
            'percent' => $percent,
            'results' => $results,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        $this->newLine();
        $this->line("{$passed}/".count($results)." lulus ({$percent}%), batas rilis {$minimum}%.");

        return $percent >= $minimum ? self::SUCCESS : self::FAILURE;
    }
}
