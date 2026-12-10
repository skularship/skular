<?php

namespace App\Services;

use App\Contracts\CuratedScholarshipServiceInterface;
use App\Contracts\ScholarshipQualityServiceInterface;
use App\Contracts\ScholarshipResearchServiceInterface;
use App\Enums\FundingType;
use App\Enums\Gender;
use App\Enums\LocationScope;
use App\Enums\ScholarshipKnowledge;
use App\Enums\ScholarshipRequirement;
use App\Enums\ScholarshipStepKind;
use App\Enums\SpecialGroup;
use App\Models\Scholarship;
use App\Models\ScholarshipStep;
use App\Support\FundingAmount;
use App\Support\LanguageScore;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Applies the hand-checked scholarship data (revisi 2026-12-09, `database/data/scholarships/curated.json`): the team
 * read the official pages, the guidebooks and campus announcements and compared the figures across sources, so the
 * result is stored as verified team data. Berkas are `verified`, stages are team steps with `verified_at`, funding and
 * eligibility carry `admin` as their source, and the scholarship becomes "Sudah dipelajari", so the AI research and
 * analysis never replace any of it. Only whitelisted fields an entry names are written.
 */
class CuratedScholarshipService implements CuratedScholarshipServiceInterface
{
    /**
     * Scholarship columns an entry may set under `fields`.
     */
    private const FIELDS = [
        'institution', 'min_semester', 'max_semester', 'minimum_value', 'minimum_report', 'maximum_age', 'gender', 'sktm_require',
        'requires_essay', 'requires_interview', 'requires_language_test', 'funding_type', 'funding_summary',
        'key_benefits', 'requirement_tags', 'usual_open_month', 'estimated_quota',
        // Revisi 2026-12-10.
        'school_grades', 'max_graduate_years', 'language_minimums', 'special_groups',
        // Revisi 2026-12-10: study destination, only when the programme has one.
        'scope',
    ];

    /**
     * Fields that make the eligibility "checked by the team" when an entry sets them.
     */
    private const ELIGIBILITY_FIELDS = ['min_semester', 'max_semester', 'minimum_value', 'minimum_report', 'maximum_age', 'sktm_require'];

    /**
     * @param  string  $path  The curated data file (empty = the default file).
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
        $names = array_values(array_filter(array_map(fn (mixed $name): string => $this->plain((string) $name), (array) ($entry['names'] ?? []))));
        $levels = array_values(array_filter((array) ($entry['levels'] ?? []), 'is_string'));

        if ($names === [] || $levels === []) {
            return new Collection;
        }

        return Scholarship::query()
            ->whereIn('level', $levels)
            ->orderBy('id')
            ->get()
            ->filter(fn (Scholarship $scholarship): bool => in_array($this->plain($scholarship->scholarship_name), $names, true))
            ->values();
    }

    /**
     * {@inheritDoc}
     */
    public function apply(Scholarship $scholarship, array $entry, bool $force = false): array
    {
        // Rating kualitas data (keputusan Farhan 2026-12-10): data an admin rated is the admin's from then on. A high
        // rating locks it; a low rating hands it to the AI research, so the file does not write it back either.
        if ($scholarship->quality_source === ScholarshipQualityServiceInterface::SOURCE_ADMIN) {
            return ['steps' => false, 'documents' => false, 'locked' => true];
        }

        $now = CarbonImmutable::now();
        $fields = (array) ($entry['fields'] ?? []);
        $updates = [];

        foreach ($fields as $column => $value) {
            if (! in_array($column, self::FIELDS, true)) {
                continue;
            }

            $updates[$column] = match ($column) {
                'funding_type' => $value === null ? null : FundingType::from((string) $value),
                'gender' => $value === null ? null : Gender::from((string) $value),
                'scope' => $value === null ? null : LocationScope::from((string) $value),
                'requirement_tags' => ScholarshipRequirement::sanitize(is_array($value) ? $value : []),
                'school_grades' => is_array($value) && $value !== [] ? array_values(array_map('intval', $value)) : null,
                'language_minimums' => LanguageScore::sanitize($value) ?: null,
                'special_groups' => array_map(fn (SpecialGroup $group): string => $group->value, SpecialGroup::sanitize(is_array($value) ? $value : [])) ?: null,
                'funding_summary' => $value === null ? null : mb_substr(trim((string) $value), 0, 120),
                default => $value,
            };
        }

        if (array_intersect(array_keys($fields), self::ELIGIBILITY_FIELDS) !== []) {
            $updates['eligibility_source'] = 'admin';
        }

        $updates += $this->funding((array) ($entry['funding'] ?? []));
        $updates += $this->dates($scholarship, (array) ($entry['dates'] ?? []), $now);

        $stages = $this->stages((array) ($entry['stages'] ?? []));
        $documents = $this->documents((array) ($entry['documents'] ?? []));
        $team_checklist = $scholarship->research_status === ScholarshipResearchServiceInterface::STATUS_ADMIN && ! $this->wroteBefore($scholarship);
        // Without a checked berkas list the AI research keeps looking for one; the sources are still shown.
        $write_documents = $documents !== [] && ($force || ! $team_checklist);
        $sources = [
            ...$this->sources((array) ($entry['sources'] ?? [])),
            ['label' => self::SOURCE_LABEL, 'url' => null, 'note' => 'Disusun dari situs resmi, booklet, dan pengumuman kampus/media, lalu angka dan tanggalnya dicocokkan antar sumber.'],
        ];

        // Revisi 2026-12-10 (keputusan Farhan, Beasiswa Unggulan tanpa CV + surat rekomendasi wajib): rules that fix one
        // berkas on any checklist, also one the AI found, without writing a whole checklist.
        if (! $write_documents && is_array($entry['document_rules'] ?? null)) {
            $patched = $this->patchDocuments((array) ($scholarship->research_documents ?? []), $entry['document_rules']);

            if ($patched !== null) {
                $updates['research_documents'] = $patched;
                $updates['researched_at'] = $scholarship->researched_at ?? $now;

                if (collect($patched)->every(fn (array $document): bool => (bool) ($document['verified'] ?? false))) {
                    $updates['research_status'] = ScholarshipResearchServiceInterface::STATUS_ADMIN;
                }
            }
        }

        if ($write_documents) {
            $updates += [
                'research_documents' => $documents,
                'research_status' => ScholarshipResearchServiceInterface::STATUS_ADMIN,
                'researched_at' => $now,
            ];
        }

        if ($write_documents || ! $team_checklist) {
            $updates += array_filter([
                'research_stages' => $stages === [] ? null : $stages,
                'research_files' => $this->files((array) ($entry['files'] ?? [])) ?: null,
                'research_sources' => $sources,
            ], fn (mixed $value): bool => $value !== null);
        }

        // "Sudah dipelajari" only when the stages are known; otherwise the AI analysis may still find them.
        if ($stages !== []) {
            $updates += [
                'knowledge_status' => ScholarshipKnowledge::Learned,
                'learned_at' => $scholarship->learned_at ?? $now,
                'analysis_status' => 'done',
                'analyzed_at' => $now,
            ];
        }

        $steps_written = false;

        DB::transaction(function () use ($scholarship, $updates, $stages, $now, &$steps_written): void {
            $scholarship->forceFill($updates)->save();

            // Steps the team wrote in the admin win; only AI steps (and steps this file wrote before) are replaced.
            $team_written = $scholarship->steps()
                ->where('source', ScholarshipStep::SOURCE_TEAM)
                ->where(fn ($query) => $query->whereNull('source_quote')->orWhere('source_quote', '!=', self::SOURCE_LABEL))
                ->exists();

            if ($stages === [] || $team_written) {
                return;
            }

            $scholarship->steps()->where(fn ($query) => $query->where('source', ScholarshipStep::SOURCE_AI)->orWhere('source_quote', self::SOURCE_LABEL))->delete();

            foreach ($stages as $position => $stage) {
                ScholarshipStep::query()->create([
                    'scholarship_id' => $scholarship->id,
                    'position' => $position + 1,
                    'kind' => $stage['kind'],
                    'title' => $stage['title'],
                    'body' => $stage['body'],
                    'example' => $stage['example'],
                    'timing' => $stage['timing'],
                    'after_submit' => $stage['after_submit'],
                    'source_url' => $stage['source_url'],
                    'source_quote' => self::SOURCE_LABEL,
                    'source' => ScholarshipStep::SOURCE_TEAM,
                    'verified_at' => $now,
                ]);
            }

            $steps_written = true;
        });

        return ['steps' => $steps_written, 'documents' => $write_documents, 'locked' => false];
    }

    /**
     * Whether this service wrote the scholarship's current checklist (its sources carry the curated label).
     */
    private function wroteBefore(Scholarship $scholarship): bool
    {
        foreach ($scholarship->research_sources ?? [] as $source) {
            if ($source['label'] === self::SOURCE_LABEL) {
                return true;
            }
        }

        return false;
    }

    /**
     * The funding columns of an entry: total (exact, range or estimate), what it covers, the year of the figures and
     * the itemised breakdown, all marked as written by the team.
     *
     * @param  array<string, mixed>  $funding
     * @return array<string, mixed>
     */
    private function funding(array $funding): array
    {
        if ($funding === []) {
            return [];
        }

        $min = is_numeric($funding['total_min'] ?? null) && (int) $funding['total_min'] > 0 ? (int) $funding['total_min'] : null;
        $max = is_numeric($funding['total_max'] ?? null) && (int) $funding['total_max'] > (int) $min ? (int) $funding['total_max'] : null;
        $items = [];

        foreach ((array) ($funding['items'] ?? []) as $item) {
            if (! is_array($item) || ! is_string($item['label'] ?? null) || trim($item['label']) === '') {
                continue;
            }

            $unit = is_string($item['unit'] ?? null) && isset(FundingAmount::UNITS[$item['unit']]) ? $item['unit'] : null;
            $items[] = [
                'label' => mb_substr(trim($item['label']), 0, 80),
                'amount' => is_numeric($item['amount'] ?? null) ? (int) $item['amount'] : null,
                'amount_max' => is_numeric($item['amount_max'] ?? null) ? (int) $item['amount_max'] : null,
                'unit' => $unit,
                'currency' => is_string($item['currency'] ?? null) ? strtoupper($item['currency']) : 'IDR',
                'note' => $this->text($item['note'] ?? null),
                'source_url' => $this->text($item['source_url'] ?? null),
                'confirmations' => max(1, (int) ($item['confirmations'] ?? 1)),
                'origin' => 'admin',
            ];
        }

        return [
            'benefit_value' => $min,
            'benefit_value_max' => $max,
            'funding_precision' => $min === null ? null : (($funding['precision'] ?? 'exact') === 'around' ? 'around' : 'exact'),
            'funding_basis' => $this->text($funding['basis'] ?? null) !== null ? mb_substr((string) $this->text($funding['basis']), 0, 80) : null,
            'funding_year' => is_numeric($funding['year'] ?? null) ? (int) $funding['year'] : null,
            'funding_breakdown' => $items === [] ? null : $items,
            'funding_source' => 'admin',
        ];
    }

    /**
     * Registration dates, written like the AI research does: only when the scholarship has no closing date yet or
     * its old period already closed before the new one.
     *
     * @param  array<string, mixed>  $dates
     * @return array<string, string>
     */
    private function dates(Scholarship $scholarship, array $dates, CarbonImmutable $now): array
    {
        $closing = is_string($dates['closing_date'] ?? null) ? CarbonImmutable::parse($dates['closing_date']) : null;
        $opening = is_string($dates['opening_date'] ?? null) ? CarbonImmutable::parse($dates['opening_date']) : null;

        if ($closing === null || $closing->lt($now->startOfDay())) {
            return [];
        }

        $current = $scholarship->closing_date;

        if ($current !== null && ! ($current->lt($now->startOfDay()) && $closing->gt($current))) {
            return [];
        }

        return array_filter([
            'closing_date' => $closing->toDateString(),
            'opening_date' => $opening?->toDateString(),
        ]);
    }

    /**
     * Applies `document_rules` to a checklist: rows whose name matches a `remove` pattern go, every `add` row is put in
     * (verified, replacing a row with the same name). Null when nothing changes.
     *
     * @param  array<int, mixed>  $documents
     * @param  array<string, mixed>  $rules  {remove?: list<string> regex bodies, add?: list<array{name: string, detail?: string, required?: bool}>}
     * @return list<array<string, mixed>>|null
     */
    private function patchDocuments(array $documents, array $rules): ?array
    {
        $remove = array_values(array_filter((array) ($rules['remove'] ?? []), 'is_string'));
        $add = $this->documents((array) ($rules['add'] ?? []));
        $add_names = array_map(fn (array $document): string => mb_strtolower($document['name']), $add);

        $kept = array_values(array_filter($documents, function (mixed $document) use ($remove, $add_names): bool {
            $name = is_array($document) ? (string) ($document['name'] ?? '') : '';

            if ($name === '' || in_array(mb_strtolower(trim($name)), $add_names, true)) {
                return false;
            }

            foreach ($remove as $pattern) {
                if (preg_match('/'.str_replace('/', '\\/', $pattern).'/iu', $name) === 1) {
                    return false;
                }
            }

            return true;
        }));

        $patched = [...$kept, ...$add];

        return $patched === array_values($documents) ? null : $patched;
    }

    /**
     * Documents in the research shape, all verified by the team; the key is the same name hash the AI research uses.
     *
     * @param  array<int, mixed>  $documents
     * @return list<array{key: string, name: string, detail: string|null, required: bool, example: string|null, source_url: string|null, source_quote: string|null, verified: bool}>
     */
    private function documents(array $documents): array
    {
        $result = [];

        foreach ($documents as $document) {
            if (! is_array($document) || ! is_string($document['name'] ?? null) || trim($document['name']) === '') {
                continue;
            }

            $name = mb_substr(trim($document['name']), 0, 80);
            $result[] = [
                'key' => substr(md5(mb_strtolower($name)), 0, 10),
                'name' => $name,
                'detail' => $this->text($document['detail'] ?? null),
                'required' => ($document['required'] ?? true) !== false,
                'example' => $this->text($document['example'] ?? null),
                'source_url' => $this->text($document['source_url'] ?? null),
                'source_quote' => $this->text($document['source_quote'] ?? null),
                'verified' => true,
            ];
        }

        return $result;
    }

    /**
     * Stages in the research shape (`needs` becomes `body`, `after` the phase).
     *
     * @param  array<int, mixed>  $stages
     * @return list<array{kind: string, title: string, body: string|null, example: string|null, timing: string|null, source_url: string|null, after_submit: bool|null}>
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
                'title' => mb_substr(trim($stage['title']), 0, 160),
                'body' => $this->text($stage['needs'] ?? null),
                'example' => $this->text($stage['example'] ?? null),
                'timing' => $this->text($stage['timing'] ?? null) !== null ? mb_substr((string) $this->text($stage['timing']), 0, 120) : null,
                'source_url' => $this->text($stage['source_url'] ?? null),
                'after_submit' => is_bool($stage['after'] ?? null) ? $stage['after'] : null,
            ];
        }

        return $result;
    }

    /**
     * Official files (http/https only).
     *
     * @param  array<int, mixed>  $files
     * @return list<array{title: string, url: string, kind: string}>
     */
    private function files(array $files): array
    {
        $result = [];

        foreach ($files as $file) {
            if (is_array($file) && is_string($file['url'] ?? null) && preg_match('#^https?://#i', $file['url']) === 1) {
                $result[] = ['title' => (string) ($file['title'] ?? 'File resmi'), 'url' => $file['url'], 'kind' => (string) ($file['kind'] ?? 'booklet')];
            }
        }

        return $result;
    }

    /**
     * Source rows (label, url, note).
     *
     * @param  array<int, mixed>  $sources
     * @return list<array{label: string, url: string|null, note: string}>
     */
    private function sources(array $sources): array
    {
        $result = [];

        foreach ($sources as $source) {
            if (is_array($source) && is_string($source['label'] ?? null)) {
                $result[] = ['label' => $source['label'], 'url' => $this->text($source['url'] ?? null), 'note' => (string) ($source['note'] ?? '')];
            }
        }

        return $result;
    }

    /**
     * A name lowercased with single spaces, for exact matching.
     */
    private function plain(string $name): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', mb_strtolower($name)));
    }

    /**
     * A trimmed string, or null when empty or not a string.
     */
    private function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
