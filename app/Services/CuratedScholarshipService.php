<?php

namespace App\Services;

use App\Contracts\CuratedScholarshipServiceInterface;
use App\Contracts\ScholarshipResearchServiceInterface;
use App\Enums\FundingType;
use App\Enums\ScholarshipKnowledge;
use App\Enums\ScholarshipRequirement;
use App\Enums\ScholarshipStepKind;
use App\Models\Scholarship;
use App\Models\ScholarshipStep;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Applies the hand-checked scholarship data (revisi 2026-12-09): the team researched the guidebooks and campus
 * announcements, so the result is stored as an admin checklist (`research_status = admin`, never replaced by the AI
 * research) on a "Sudah dipelajari" scholarship (the AI analysis never runs again). Only the whitelisted fields an
 * entry names are written; mentee checklists and applications are never touched.
 */
class CuratedScholarshipService implements CuratedScholarshipServiceInterface
{
    /**
     * Scholarship columns an entry may set.
     */
    private const FIELDS = [
        'institution', 'min_semester', 'max_semester', 'minimum_value', 'maximum_age', 'sktm_require',
        'requires_essay', 'requires_interview', 'requires_language_test', 'funding_type', 'benefit_value',
        'funding_summary', 'key_benefits', 'requirement_tags', 'usual_open_month',
    ];

    /**
     * @param  string  $path  The curated data file.
     */
    public function __construct(private readonly string $path = '') {}

    /**
     * {@inheritDoc}
     */
    public function entries(array $only = []): array
    {
        $path = $this->path !== '' ? $this->path : database_path('data/scholarships/curated.json');
        $data = json_decode((string) file_get_contents($path), true);

        if (! is_array($data) || ! is_array($data['scholarships'] ?? null)) {
            throw new RuntimeException('File data beasiswa terkurasi tidak terbaca: '.$path);
        }

        return array_values(array_filter(
            $data['scholarships'],
            fn (mixed $entry): bool => is_array($entry) && ($only === [] || in_array($entry['slug'] ?? '', $only, true)),
        ));
    }

    /**
     * {@inheritDoc}
     */
    public function candidates(array $entry): Collection
    {
        $query = Scholarship::query()->where('level', (string) ($entry['level'] ?? ''));

        foreach ((array) ($entry['match'] ?? []) as $fragment) {
            $query->whereRaw('LOWER(scholarship_name) LIKE ?', ['%'.mb_strtolower((string) $fragment).'%']);
        }

        return $query->orderBy('id')->get();
    }

    /**
     * {@inheritDoc}
     */
    public function apply(Scholarship $scholarship, array $entry): array
    {
        $now = CarbonImmutable::now();
        $updates = [];

        foreach ((array) ($entry['fields'] ?? []) as $column => $value) {
            if (! in_array($column, self::FIELDS, true)) {
                continue;
            }

            $updates[$column] = match ($column) {
                'funding_type' => $value === null ? null : FundingType::from((string) $value),
                'requirement_tags' => ScholarshipRequirement::sanitize(is_array($value) ? $value : []),
                default => $value,
            };
        }

        $stages = $this->stages((array) ($entry['stages'] ?? []));

        $updates += [
            'research_documents' => $this->documents((array) ($entry['documents'] ?? [])),
            'research_stages' => $stages,
            'research_files' => array_values(array_filter((array) ($entry['files'] ?? []), 'is_array')),
            'research_sources' => [
                ...array_values(array_filter((array) ($entry['sources'] ?? []), 'is_array')),
                ['label' => 'Dicek manual tim Skular', 'url' => null, 'note' => 'Disusun dari pengumuman kampus dan penyelenggara.'],
            ],
            'research_status' => ScholarshipResearchServiceInterface::STATUS_ADMIN,
            'researched_at' => $now,
            'knowledge_status' => ScholarshipKnowledge::Learned,
            'learned_at' => $now,
            'analysis_status' => 'done',
            'analyzed_at' => $now,
        ];

        $steps_written = false;

        DB::transaction(function () use ($scholarship, $updates, $stages, &$steps_written): void {
            $scholarship->forceFill($updates)->save();

            // Steps the team already wrote win; only AI steps are replaced.
            if ($stages === [] || $scholarship->steps()->where('source', ScholarshipStep::SOURCE_TEAM)->exists()) {
                return;
            }

            $scholarship->steps()->where('source', ScholarshipStep::SOURCE_AI)->delete();

            foreach ($stages as $position => $stage) {
                ScholarshipStep::query()->create([
                    'scholarship_id' => $scholarship->id,
                    'position' => $position + 1,
                    'kind' => $stage['kind'],
                    'title' => $stage['title'],
                    'body' => $stage['body'],
                    'example' => $stage['example'],
                    'timing' => $stage['timing'],
                    'source' => ScholarshipStep::SOURCE_TEAM,
                ]);
            }

            $steps_written = true;
        });

        return ['steps' => $steps_written];
    }

    /**
     * Documents in the research shape; the key is the same name hash the AI research uses.
     *
     * @param  array<int, mixed>  $documents
     * @return list<array{key: string, name: string, detail: string|null, required: bool, example: string|null, source_url: string|null, source_quote: string|null}>
     */
    private function documents(array $documents): array
    {
        $result = [];

        foreach ($documents as $document) {
            if (! is_array($document) || ! is_string($document['name'] ?? null) || trim($document['name']) === '') {
                continue;
            }

            $name = trim($document['name']);
            $result[] = [
                'key' => substr(md5(mb_strtolower($name)), 0, 10),
                'name' => $name,
                'detail' => $this->text($document['detail'] ?? null),
                'required' => ($document['required'] ?? true) !== false,
                'example' => $this->text($document['example'] ?? null),
                'source_url' => $this->text($document['source_url'] ?? null),
                'source_quote' => $this->text($document['source_quote'] ?? null),
            ];
        }

        return $result;
    }

    /**
     * Stages in the research shape (`needs` becomes `body`).
     *
     * @param  array<int, mixed>  $stages
     * @return list<array{kind: string, title: string, body: string|null, example: string|null, timing: string|null, source_url: string|null}>
     */
    private function stages(array $stages): array
    {
        $result = [];

        foreach ($stages as $stage) {
            if (! is_array($stage) || ! is_string($stage['title'] ?? null) || trim($stage['title']) === '') {
                continue;
            }

            $result[] = [
                'kind' => (ScholarshipStepKind::tryFrom((string) ($stage['kind'] ?? '')) ?? ScholarshipStepKind::Lainnya)->value,
                'title' => trim($stage['title']),
                'body' => $this->text($stage['needs'] ?? null),
                'example' => $this->text($stage['example'] ?? null),
                'timing' => $this->text($stage['timing'] ?? null),
                'source_url' => $this->text($stage['source_url'] ?? null),
            ];
        }

        return $result;
    }

    /**
     * A trimmed string, or null when empty or not a string.
     */
    private function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
