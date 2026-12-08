<?php

namespace App\Services;

use App\Contracts\EffortRewardServiceInterface;
use App\Contracts\OriginalityCheckerInterface;
use App\Contracts\ScholarshipApplicationServiceInterface;
use App\Contracts\ScholarshipTrackServiceInterface;
use App\Contracts\XpServiceInterface;
use App\Enums\ApplicationResult;
use App\Enums\ApplicationStatus;
use App\Models\ApplicationStageResult;
use App\Models\ChecklistItem;
use App\Models\EssayBlock;
use App\Models\JourneyAiDraft;
use App\Models\ScholarshipApplication;
use App\Models\User;
use App\Models\VaultDocument;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * The per-scholarship steps of a Jalur (ESTAFET "Langkah dinamis").
 *
 * Berkas reuse checklist items across Jalur (one upload, every Jalur),
 * essays are written per block with the "Kata-katamu" meter, and stage
 * results feed the existing ScholarshipApplicationService result flow.
 * Skular never submits for the mentee: they submit on the official site.
 */
class ScholarshipTrackService implements ScholarshipTrackServiceInterface
{
    /**
     * @param  ScholarshipApplicationServiceInterface  $applications  Submission and result flow.
     * @param  OriginalityCheckerInterface  $originality  "Kata-katamu" meter.
     * @param  XpServiceInterface  $xp  Small wins.
     */
    public function __construct(
        private readonly ScholarshipApplicationServiceInterface $applications,
        private readonly OriginalityCheckerInterface $originality,
        private readonly XpServiceInterface $xp,
    ) {}

    /**
     * Get the selection stages shown on the ticket, in order (Langkah v2): the scholarship's own stages from
     * `scholarship_steps` when the team or the AI research wrote them, else `journey.default_stages`. A stage the
     * mentee already reported under an older name stays first in the list, so no reported result disappears.
     * Every list ends with the announcement.
     *
     * @param  ScholarshipApplication  $application  The Jalur.
     * @return array<int, string>
     */
    public function stages(ScholarshipApplication $application): array
    {
        $own = $application->scholarship === null
            ? []
            : $application->scholarship->steps()->pluck('title')
                ->map(fn (string $title): string => mb_substr(trim($title), 0, 80))
                ->filter(fn (string $title): bool => $title !== '')
                ->unique()
                ->values()
                ->all();

        /** @var array<int, string> $stages */
        $stages = $own !== [] ? $own : config('journey.default_stages', ['Administrasi', 'Wawancara', 'Pengumuman']);

        if ($own !== [] && ! collect($own)->contains(fn (string $title): bool => str_contains(mb_strtolower($title), 'pengumuman'))) {
            $stages[] = 'Pengumuman';
        }

        $reported = array_keys($this->stageResults($application));
        $legacy = array_values(array_diff($reported, $stages));

        return [...$legacy, ...$stages];
    }

    /**
     * Get the berkas checklist grouped as otomatis, unggah and khusus.
     *
     * @param  ScholarshipApplication  $application  The Jalur.
     * @param  bool  $profile_complete  Whether Profil Diri is complete.
     * @return array<int, array{id: string, label: string, type: string, source: string, status: string, step: string|null, item_id: int|null}>
     */
    public function berkas(ScholarshipApplication $application, bool $profile_complete): array
    {
        $user = $application->user;

        return $this->buildBerkas(
            $application,
            $user,
            $profile_complete,
            $application->checklistItems()->orderBy('position')->get(),
            $this->readyLabels($user),
            $this->essayBlocks($application),
        );
    }

    /**
     * Get the berkas progress of many Jalur of one mentee with a fixed number of queries.
     *
     * @param  User  $user  The mentee who owns every Jalur.
     * @param  Collection<int, ScholarshipApplication>  $applications  The mentee's Jalur.
     * @param  bool  $profile_complete  Whether Profil Diri is complete.
     * @return array<int, int> Application id => 0-100.
     */
    public function progressFor(User $user, Collection $applications, bool $profile_complete): array
    {
        $progress = [];

        foreach ($this->berkasFor($user, $applications, $profile_complete) as $id => $row) {
            $progress[$id] = $this->percentReady($row['items']);
        }

        return $progress;
    }

    /**
     * Get what the Daftar path needs per Jalur, with a fixed number of queries: the share of berkas ready
     * (Siap otomatis and Perlu kamu unggah; esai and tes are steps of their own; at most half while no document
     * to upload is listed yet) and the finished essay blocks.
     *
     * @param  User  $user  The mentee who owns every Jalur.
     * @param  Collection<int, ScholarshipApplication>  $applications  The mentee's Jalur with scholarship.
     * @param  bool  $profile_complete  Whether Profil Diri is complete.
     * @return array<int, array{berkas_percent: int, essay_done: int}> Application id => summary.
     */
    public function pathSummaries(User $user, Collection $applications, bool $profile_complete): array
    {
        $summaries = [];

        foreach ($this->berkasFor($user, $applications, $profile_complete) as $id => $row) {
            // Langkah v2: "Bukti prestasi" follows the story steps, which never gate the path, so it is shown as a
            // helper but never holds the Berkas step back.
            $documents = array_filter($row['items'], fn (array $item): bool => $item['type'] !== 'khusus' && $item['id'] !== 'prestasi');
            $ready = count(array_filter($documents, fn (array $item): bool => $item['status'] === 'siap'));
            $percent = $documents === [] ? 0 : (int) floor($ready / count($documents) * 100);

            // Without a list of documents to upload the berkas are never really ready, only started.
            if (! in_array('unggah', array_column($documents, 'type'), true)) {
                $percent = min($percent, 50);
            }

            $blocks_done = count(array_filter($row['blocks'], fn (EssayBlock $block): bool => $block->is_done));
            $application = $applications->firstWhere('id', $id);

            $summaries[$id] = [
                'berkas_percent' => $percent,
                // A finished canvas essay counts as every block done (revisi 2026-12-05).
                'essay_done' => $application instanceof ScholarshipApplication && $application->essay_canvas_done_at !== null
                    ? count((array) config('journey.essay.blocks', []))
                    : $blocks_done,
            ];
        }

        return $summaries;
    }

    /**
     * Build the berkas rows of many Jalur of one mentee with three queries.
     *
     * @param  User  $user  The mentee who owns every Jalur.
     * @param  Collection<int, ScholarshipApplication>  $applications  The mentee's Jalur.
     * @param  bool  $profile_complete  Whether Profil Diri is complete.
     * @return array<int, array{items: array<int, array{id: string, label: string, type: string, source: string, status: string, step: string|null, item_id: int|null}>, blocks: array<string, EssayBlock>}>
     */
    private function berkasFor(User $user, Collection $applications, bool $profile_complete): array
    {
        $ids = $applications->pluck('id')->all();

        if ($ids === []) {
            return [];
        }

        $checklists = ChecklistItem::query()
            ->whereIn('scholarship_application_id', $ids)
            ->orderBy('position')
            ->get()
            ->groupBy('scholarship_application_id');

        // Same rule as readyLabels(), from the rows already loaded.
        $ready_labels = [];

        foreach ($checklists->flatten(1) as $item) {
            if ($item->is_done || $item->vault_document_id !== null) {
                $ready_labels[mb_strtolower(trim($item->label))] = true;
            }
        }

        $blocks = EssayBlock::query()
            ->whereIn('scholarship_application_id', $ids)
            ->get()
            ->groupBy('scholarship_application_id');

        $rows = [];

        foreach ($applications as $application) {
            /** @var Collection<int, ChecklistItem> $items */
            $items = $checklists->get($application->id, collect());
            /** @var array<string, EssayBlock> $application_blocks */
            $application_blocks = $blocks->get($application->id, collect())->keyBy('block_key')->all();

            $rows[$application->id] = [
                'items' => $this->buildBerkas($application, $user, $profile_complete, $items, $ready_labels, $application_blocks),
                'blocks' => $application_blocks,
            ];
        }

        return $rows;
    }

    /**
     * Labels already prepared in any of the mentee's Jalur: one upload is reused across scholarships.
     *
     * @param  User  $user  The mentee.
     * @return array<string, true> Lower-case label => true.
     */
    private function readyLabels(User $user): array
    {
        $labels = [];

        $rows = ChecklistItem::query()
            ->whereIn('scholarship_application_id', $user->scholarshipApplications()->select('id'))
            ->where(fn ($query) => $query->where('is_done', true)->orWhereNotNull('vault_document_id'))
            ->pluck('label');

        foreach ($rows as $label) {
            $labels[mb_strtolower(trim((string) $label))] = true;
        }

        return $labels;
    }

    /**
     * Build the berkas rows of one Jalur from already loaded data.
     *
     * @param  ScholarshipApplication  $application  The Jalur.
     * @param  User  $user  Its owner.
     * @param  bool  $profile_complete  Whether Profil Diri is complete.
     * @param  Collection<int, ChecklistItem>  $checklist_items  The Jalur's checklist, by position.
     * @param  array<string, true>  $ready_labels  Lower-case labels ready in any Jalur.
     * @param  array<string, EssayBlock>  $blocks  Essay blocks by key.
     * @return array<int, array{id: string, label: string, type: string, source: string, status: string, step: string|null, item_id: int|null}>
     */
    private function buildBerkas(
        ScholarshipApplication $application,
        User $user,
        bool $profile_complete,
        Collection $checklist_items,
        array $ready_labels,
        array $blocks,
    ): array {
        $items = [];

        /** @var array<int, array{id: string, label: string, type: string, source: string, step?: string}> $config */
        $config = config('journey.berkas', []);

        $scholarship = $application->scholarship;

        foreach ($config as $row) {
            if ($row['type'] !== 'otomatis') {
                continue;
            }

            // Proof of achievement comes from the Jagoan, which a document-only scholarship never asks for.
            if ($row['id'] === 'prestasi' && ! $scholarship->needsStory()) {
                continue;
            }

            $ready = match ($row['id']) {
                'data_diri' => $user->hasCompletedProfile(),
                default => $profile_complete,
            };

            $items[] = [...$row, 'status' => $ready ? 'siap' : 'menunggu', 'step' => null, 'item_id' => null];
        }

        foreach ($checklist_items as $item) {
            $ready = $item->is_done || $item->vault_document_id !== null || isset($ready_labels[mb_strtolower(trim($item->label))]);

            $items[] = [
                'id' => 'item-'.$item->id,
                'label' => $item->label,
                'type' => 'unggah',
                'source' => 'Setoran Berkas',
                'status' => $ready ? 'siap' : 'belum',
                'step' => null,
                'item_id' => $item->id,
            ];
        }

        $essay_done = count(array_filter($blocks, fn (EssayBlock $block): bool => $block->is_done));

        foreach ($config as $row) {
            if ($row['type'] !== 'khusus') {
                continue;
            }

            // Only the special documents this scholarship asks for.
            // Keputusan Farhan 2026-12-08: the written stages decide (no essay for KIP-K unless a source says so).
            if (in_array($row['step'] ?? null, ['esai', 'tes'], true) && ! ($needs ??= $scholarship->selectionNeeds())[$row['step']]) {
                continue;
            }

            $ready = match ($row['step'] ?? null) {
                'esai' => $application->essayFinished($essay_done),
                'tes' => filled($application->test_score),
                default => false,
            };

            $items[] = [...$row, 'status' => $ready ? 'siap' : 'proses', 'step' => $row['step'] ?? null, 'item_id' => null];
        }

        return $items;
    }

    /**
     * Get the percent of berkas that is ready.
     *
     * @param  ScholarshipApplication  $application  The Jalur.
     * @param  bool  $profile_complete  Whether Profil Diri is complete.
     * @return int 0-100.
     */
    public function progress(ScholarshipApplication $application, bool $profile_complete): int
    {
        return $this->percentReady($this->berkas($application, $profile_complete));
    }

    /**
     * Percent of berkas rows that are ready.
     *
     * @param  array<int, array{status: string}>  $items  Berkas rows.
     * @return int 0-100.
     */
    private function percentReady(array $items): int
    {
        if ($items === []) {
            return 0;
        }

        $ready = count(array_filter($items, fn (array $item): bool => $item['status'] === 'siap'));

        return (int) round($ready / count($items) * 100);
    }

    /**
     * Get the saved essay blocks keyed by block key.
     *
     * @param  ScholarshipApplication  $application  The Jalur.
     * @return array<string, EssayBlock>
     */
    public function essayBlocks(ScholarshipApplication $application): array
    {
        return EssayBlock::query()
            ->where('scholarship_application_id', $application->id)
            ->get()
            ->keyBy('block_key')
            ->all();
    }

    /**
     * Save one essay block written by the mentee.
     *
     * @param  User  $user  The mentee.
     * @param  ScholarshipApplication  $application  The Jalur.
     * @param  string  $block_key  Block key.
     * @param  string  $body  The mentee's text.
     * @param  bool  $done  Mark the block as finished.
     * @param  int|null  $draft_id  AI tidy suggestion the mentee started from.
     * @return EssayBlock The saved block.
     *
     * @throws AuthorizationException When the Jalur is not the mentee's.
     * @throws ValidationException When the block key is unknown or a finished block is empty.
     */
    public function saveEssayBlock(User $user, ScholarshipApplication $application, string $block_key, string $body, bool $done, ?int $draft_id): EssayBlock
    {
        $this->authorize($user, $application);

        if (! array_key_exists($block_key, (array) config('journey.essay.blocks', []))) {
            throw ValidationException::withMessages(['body' => 'Blok esai tidak dikenal.']);
        }

        $body = trim(mb_substr($body, 0, 12000));

        if ($done && $body === '') {
            throw ValidationException::withMessages(['body' => 'Tulis dulu isi bloknya sebelum ditandai selesai.']);
        }

        $draft = $this->ownedDraft($user, $draft_id);

        $block = EssayBlock::query()->updateOrCreate(
            ['scholarship_application_id' => $application->id, 'block_key' => $block_key],
            [
                'body' => $body,
                'is_done' => $done,
                'journey_ai_draft_id' => $draft?->id,
                'originality' => $draft instanceof JourneyAiDraft ? $this->originality->percent($body, $draft->body, $draft->ownText()) : null,
            ],
        );

        if ($done) {
            $this->xp->award($user, 'essay:'.$application->id.':'.$block_key, (int) config('journey.xp.essay_block', 20));
        }

        return $block;
    }

    /**
     * Switch the essay editor between the six blocks and the free canvas. The other mode's text stays as it is;
     * the first time the canvas opens empty it starts from the blocks written so far.
     *
     * @param  User  $user  The mentee.
     * @param  ScholarshipApplication  $application  The Jalur.
     * @param  string  $mode  blocks | canvas.
     *
     * @throws AuthorizationException When the Jalur is not the mentee's.
     */
    public function setEssayMode(User $user, ScholarshipApplication $application, string $mode): void
    {
        $this->authorize($user, $application);

        $mode = $mode === 'canvas' ? 'canvas' : 'blocks';
        $changes = ['essay_mode' => $mode];

        if ($mode === 'canvas' && trim((string) $application->essay_canvas) === '') {
            $changes['essay_canvas'] = collect(array_keys((array) config('journey.essay.blocks', [])))
                ->map(fn (int|string $key): string => trim((string) ($this->essayBlocks($application)[(string) $key] ?? null)?->body))
                ->filter()
                ->implode("\n\n") ?: null;
        }

        $application->forceFill($changes)->save();
    }

    /**
     * Save the whole essay written on the free canvas.
     *
     * @param  User  $user  The mentee.
     * @param  ScholarshipApplication  $application  The Jalur.
     * @param  string  $body  The mentee's text.
     * @param  bool  $done  Mark the essay as finished (counts as every block done).
     * @param  int|null  $draft_id  The "Isi dengan AI" draft the mentee started from, if any.
     *
     * @throws AuthorizationException When the Jalur is not the mentee's.
     * @throws ValidationException When a finished essay is empty.
     */
    public function saveEssayCanvas(User $user, ScholarshipApplication $application, string $body, bool $done, ?int $draft_id): void
    {
        $this->authorize($user, $application);

        $body = trim(mb_substr($body, 0, 30000));

        if ($done && $body === '') {
            throw ValidationException::withMessages(['body' => 'Tulis dulu esaimu sebelum ditandai selesai.']);
        }

        $draft = $this->ownedDraft($user, $draft_id);

        $application->forceFill([
            'essay_mode' => 'canvas',
            'essay_canvas' => $body === '' ? null : $body,
            'essay_canvas_draft_id' => $draft?->id,
            'essay_canvas_originality' => $draft instanceof JourneyAiDraft ? $this->originality->percent($body, $draft->body, $draft->ownText()) : null,
            'essay_canvas_done_at' => $done ? ($application->essay_canvas_done_at ?? now()) : null,
        ])->save();

        if ($done) {
            $this->xp->award($user, 'essay:'.$application->id.':canvas', (int) config('journey.xp.essay_block', 20) * 3);
        }
    }

    /**
     * Save the mentee's language test score for this Jalur.
     *
     * @param  User  $user  The mentee.
     * @param  ScholarshipApplication  $application  The Jalur.
     * @param  string  $score  Score as typed.
     *
     * @throws AuthorizationException When the Jalur is not the mentee's.
     */
    public function saveTestScore(User $user, ScholarshipApplication $application, string $score): void
    {
        $this->authorize($user, $application);

        $score = trim(mb_substr($score, 0, 40));

        $application->forceFill(['test_score' => $score === '' ? null : $score])->save();

        if ($score !== '') {
            $this->xp->award($user, 'test:'.$application->id, (int) config('journey.xp.test_score', 10));
        }
    }

    /**
     * Get the reported result per stage.
     *
     * @param  ScholarshipApplication  $application  The Jalur.
     * @return array<string, string>
     */
    public function stageResults(ScholarshipApplication $application): array
    {
        /** @var array<string, string> $results */
        $results = ApplicationStageResult::query()
            ->where('scholarship_application_id', $application->id)
            ->pluck('outcome', 'stage')
            ->all();

        return $results;
    }

    /**
     * Report the result of one selection stage.
     *
     * @param  User  $user  The mentee.
     * @param  ScholarshipApplication  $application  The Jalur.
     * @param  string  $stage  One of stages().
     * @param  string  $outcome  lolos | tidak.
     *
     * @throws AuthorizationException When the Jalur is not the mentee's.
     * @throws ValidationException When not submitted yet or the input is unknown.
     */
    public function reportStage(User $user, ScholarshipApplication $application, string $stage, string $outcome): void
    {
        $this->authorize($user, $application);

        $stages = $this->stages($application);

        if (! in_array($stage, $stages, true) || ! in_array($outcome, ['lolos', 'tidak'], true)) {
            throw ValidationException::withMessages(['result' => 'Tahap atau hasil tidak dikenal.']);
        }

        if (! in_array($application->status, [ApplicationStatus::Submitted, ApplicationStatus::ResultReported], true)) {
            throw ValidationException::withMessages([
                'result' => 'Konfirmasi dulu bahwa kamu sudah mendaftar di situs resmi sebelum melaporkan hasilnya.',
            ]);
        }

        // An acceptance is final: a stage list that changed later must never turn it into a rejection (aturan 9).
        if ($application->result === ApplicationResult::Accepted) {
            throw ValidationException::withMessages(['result' => 'Hasil akhirmu sudah tercatat lolos.']);
        }

        DB::transaction(function () use ($user, $application, $stage, $outcome, $stages): void {
            ApplicationStageResult::query()->updateOrCreate(
                ['scholarship_application_id' => $application->id, 'stage' => $stage],
                ['outcome' => $outcome],
            );

            $is_final = $stage === end($stages);

            // A failed stage ends the cycle; passing the last stage is acceptance.
            if ($outcome === 'tidak') {
                $this->applications->reportResult($user, $application, ApplicationResult::Rejected);
            } elseif ($is_final) {
                $this->applications->reportResult($user, $application, ApplicationResult::Accepted);
            }
        });

        $this->xp->award($user, 'stage:'.$application->id.':'.$stage, (int) config('journey.xp.stage_result', 50));
        app(EffortRewardServiceInterface::class)->rewardMilestone($user, 'stage', $application->id.':'.md5($stage));
    }

    /**
     * Refuse applications that belong to another mentee.
     *
     * @throws AuthorizationException
     */
    private function authorize(User $user, ScholarshipApplication $application): void
    {
        if ($application->user_id !== $user->id) {
            throw new AuthorizationException('Anda tidak berhak mengubah data ini.');
        }
    }

    /**
     * Load an AI draft only when it belongs to the mentee.
     */
    private function ownedDraft(User $user, ?int $draft_id): ?JourneyAiDraft
    {
        if ($draft_id === null) {
            return null;
        }

        return JourneyAiDraft::query()->where('user_id', $user->id)->find($draft_id);
    }

    /**
     * {@inheritDoc}
     */
    public function adoptResearchDocuments(ScholarshipApplication $application, array $have_keys): void
    {
        $documents = $application->scholarship->research_documents ?? [];
        $have = array_map('strval', $have_keys);

        DB::transaction(function () use ($application, $documents, $have): void {
            $existing = $application->checklistItems()->get()->keyBy(fn (ChecklistItem $item): string => mb_strtolower(trim($item->label)));
            $position = (int) $application->checklistItems()->max('position');

            foreach ($documents as $document) {
                $label = mb_substr((string) $document['name'], 0, 160);
                $is_done = in_array((string) $document['key'], $have, true);
                $item = $existing->get(mb_strtolower(trim($label)));

                if ($item === null) {
                    $application->checklistItems()->create(['label' => $label, 'is_done' => $is_done, 'position' => ++$position]);
                } elseif ($is_done && ! $item->is_done) {
                    $item->forceFill(['is_done' => true])->save();
                }
            }

            $application->forceFill(['documents_confirmed_at' => now()])->save();
        });
    }

    /**
     * {@inheritDoc}
     */
    public function toggleChecklistItem(ScholarshipApplication $application, int $item_id): bool
    {
        $item = ChecklistItem::query()
            ->where('scholarship_application_id', $application->id)
            ->whereKey($item_id)
            ->firstOrFail();

        // Unticking makes the item not ready again: the Setoran Berkas document stays in the vault, only detached.
        $item->forceFill($item->is_done || $item->vault_document_id !== null
            ? ['is_done' => false, 'kept_in' => null, 'vault_document_id' => null]
            : ['is_done' => true])->save();

        return $item->is_done;
    }

    /**
     * {@inheritDoc}
     */
    public function keepChecklistItem(ScholarshipApplication $application, int $item_id, string $kept_in, ?int $document_id = null): void
    {
        if (! in_array($kept_in, ['sendiri', 'skular'], true) || ($kept_in === 'skular' && $document_id === null)) {
            throw new InvalidArgumentException('Unknown place for a berkas.');
        }

        $item = ChecklistItem::query()
            ->where('scholarship_application_id', $application->id)
            ->whereKey($item_id)
            ->firstOrFail();

        if ($kept_in === 'skular') {
            VaultDocument::query()->where('user_id', $application->user_id)->whereKey($document_id)->firstOrFail();
        }

        $item->forceFill([
            'is_done' => true,
            'kept_in' => $kept_in,
            'vault_document_id' => $kept_in === 'skular' ? $document_id : null,
        ])->save();
    }
}
