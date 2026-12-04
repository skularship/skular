<?php

namespace App\Services;

use App\Ai\Agents\ScholarshipAnalysisAgent;
use App\Ai\AiConfiguration;
use App\Concerns\ExtractsStructuredResponse;
use App\Contracts\ScholarshipAnalysisServiceInterface;
use App\Enums\AiFailureReason;
use App\Enums\ScholarshipKnowledge;
use App\Enums\ScholarshipRequirement;
use App\Enums\ScholarshipStepKind;
use App\Models\Scholarship;
use App\Models\ScholarshipStep;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Runs ScholarshipAnalysisAgent for a "Hanya informasi" scholarship and saves its "Tahapan khusus" (source = ai).
 *
 * One analysis per scholarship at a time (Cache::lock). While it runs `analysis_status` is "processing" and
 * `analyzed_at` holds the start; a run older than the lock counts as stalled. A failure becomes "failed" and may be
 * retried after `ai.scholarship_analysis.retry_after_minutes`. A "Sudah dipelajari" scholarship is never touched,
 * and the requirement flags/tags are only filled while the team has not studied the scholarship.
 */
class ScholarshipAnalysisService implements ScholarshipAnalysisServiceInterface
{
    use ExtractsStructuredResponse;

    /**
     * {@inheritDoc}
     */
    public function isPending(Scholarship $scholarship): bool
    {
        if (! (bool) config('ai.scholarship_analysis.enabled', true)
            || $scholarship->knowledge_status !== ScholarshipKnowledge::Info
            || $scholarship->steps()->exists()) {
            return false;
        }

        return match ($scholarship->analysis_status) {
            null, 'processing' => true,
            'failed' => $this->retryAllowed($scholarship),
            default => false,
        };
    }

    /**
     * {@inheritDoc}
     */
    public function analyze(Scholarship $scholarship): bool
    {
        if (! $this->isPending($scholarship)) {
            return $scholarship->steps()->exists();
        }

        // Revisi 2026-12-06: the mentee may open another tab or close this one; the analysis still finishes.
        ignore_user_abort(true);

        $lock = Cache::lock('scholarship-analysis:'.$scholarship->id, (int) config('ai.scholarship_analysis.lock_seconds', 90));

        if (! $lock->get()) {
            return false;
        }

        try {
            $scholarship->refresh();

            if (! $this->isPending($scholarship) || ($scholarship->analysis_status === 'processing' && ! $this->stalled($scholarship))) {
                return $scholarship->steps()->exists();
            }

            $scholarship->forceFill(['analysis_status' => 'processing', 'analyzed_at' => CarbonImmutable::now()])->saveQuietly();

            $started_at = microtime(true);

            try {
                AiConfiguration::ensureTextModelConfigured();
                $model = AiConfiguration::analysisModel();
                $agent = new ScholarshipAnalysisAgent($this->facts($scholarship));
                $payload = $this->structuredPayload($agent->prompt($agent->buildPrompt(), model: $model));
            } catch (Throwable $exception) {
                $scholarship->forceFill(['analysis_status' => 'failed'])->saveQuietly();

                Log::warning('Scholarship analysis failed', [
                    'scholarship_id' => $scholarship->id,
                    'reason' => AiFailureReason::fromThrowable($exception)->value,
                    'exception' => $exception::class,
                    'message' => $exception->getMessage(),
                ]);

                return false;
            }

            $steps = $this->steps($payload);

            if ($steps === []) {
                $scholarship->forceFill(['analysis_status' => 'failed'])->saveQuietly();

                return false;
            }

            DB::transaction(function () use ($scholarship, $steps, $payload): void {
                foreach ($steps as $position => $step) {
                    ScholarshipStep::query()->create([
                        'scholarship_id' => $scholarship->id,
                        'position' => $position + 1,
                        ...$step,
                        'source' => ScholarshipStep::SOURCE_AI,
                    ]);
                }

                $tags = ScholarshipRequirement::sanitize(is_array($payload['requirement_tags'] ?? null) ? $payload['requirement_tags'] : []);
                $updates = [
                    'analysis_status' => 'done',
                    'analyzed_at' => CarbonImmutable::now(),
                ];

                foreach (['requires_essay', 'requires_interview', 'requires_language_test'] as $flag) {
                    if (is_bool($payload[$flag] ?? null)) {
                        $updates[$flag] = $payload[$flag];
                    }
                }

                // Tags the team already entered stay as they are.
                if (ScholarshipRequirement::sanitize($scholarship->requirement_tags) === [] && $tags !== []) {
                    $updates['requirement_tags'] = $tags;
                }

                $scholarship->forceFill($updates)->save();
            });

            Log::debug('ai.request', [
                'feature' => 'scholarship_analysis',
                'operation' => 'steps',
                'provider' => AiConfiguration::provider(),
                'model' => $model,
                'duration_ms' => (int) round((microtime(true) - $started_at) * 1000),
            ]);

            return true;
        } finally {
            $lock->release();
        }
    }

    /**
     * The admin facts given to the agent.
     *
     * @return array<string, string>
     */
    private function facts(Scholarship $scholarship): array
    {
        return [
            'Nama' => $scholarship->scholarship_name,
            'Penyelenggara' => (string) $scholarship->institution,
            'Jenjang' => $scholarship->level->label(),
            'Cakupan' => (string) $scholarship->scope?->label(),
            'Lokasi' => (string) $scholarship->location,
            'Pendanaan' => (string) $scholarship->benefitLine(),
            'Benefit' => implode('; ', $scholarship->keyBenefits()),
            'Nilai yang dicari' => implode('; ', $scholarship->valuesSought()),
            'IPK minimal' => $scholarship->minimumGpa() === null ? '' : (string) $scholarship->minimumGpa(),
            'Usia maksimal' => $scholarship->maximum_age === null ? '' : $scholarship->maximum_age.' tahun',
            'SKTM' => $scholarship->sktm_require ? 'wajib' : '',
            'Syarat' => implode(', ', array_map(fn (ScholarshipRequirement $tag): string => $tag->label(), $scholarship->requirements())),
            'Dibuka' => (string) $scholarship->opening_date?->toDateString(),
            'Ditutup' => (string) $scholarship->closing_date?->toDateString(),
            'Catatan tim' => (string) $scholarship->note,
        ];
    }

    /**
     * Validate and trim the proposed steps.
     *
     * @param  array<string, mixed>  $payload
     * @return array<int, array{kind: string, title: string, body: string|null, example: string|null, timing: string|null}>
     */
    private function steps(array $payload): array
    {
        $steps = [];
        $max = (int) config('ai.scholarship_analysis.max_steps', 8);

        foreach ((array) ($payload['steps'] ?? []) as $step) {
            if (! is_array($step) || count($steps) >= $max) {
                continue;
            }

            $title = $this->text($step['title'] ?? null, 160);

            if ($title === null) {
                continue;
            }

            $steps[] = [
                'kind' => (ScholarshipStepKind::tryFrom(is_string($step['kind'] ?? null) ? $step['kind'] : '') ?? ScholarshipStepKind::Lainnya)->value,
                'title' => $title,
                'body' => $this->text($step['body'] ?? null, 600),
                'example' => $this->text($step['example'] ?? null, 900),
                'timing' => $this->text($step['timing'] ?? null, 120),
            ];
        }

        return $steps;
    }

    /**
     * Trim a model string, drop markup and limit its length.
     */
    private function text(mixed $value, int $limit): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim(strip_tags($value));

        return $value === '' ? null : mb_substr($value, 0, $limit);
    }

    /**
     * Whether a "processing" run is older than the lock (the request died).
     */
    private function stalled(Scholarship $scholarship): bool
    {
        return $scholarship->analyzed_at === null
            || $scholarship->analyzed_at->lt(CarbonImmutable::now()->subSeconds((int) config('ai.scholarship_analysis.lock_seconds', 90)));
    }

    /**
     * Whether a failed analysis may run again.
     */
    private function retryAllowed(Scholarship $scholarship): bool
    {
        return $scholarship->analyzed_at === null
            || $scholarship->analyzed_at->lt(CarbonImmutable::now()->subMinutes((int) config('ai.scholarship_analysis.retry_after_minutes', 10)));
    }
}
