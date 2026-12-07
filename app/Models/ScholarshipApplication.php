<?php

namespace App\Models;

use App\Enums\ApplicationResult;
use App\Enums\ApplicationStatus;
use Carbon\CarbonImmutable;
use Database\Factories\ScholarshipApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property int $scholarship_id
 * @property ApplicationStatus $status
 * @property bool $is_primary
 * @property CarbonImmutable|null $selected_at
 * @property CarbonImmutable|null $submitted_at
 * @property string|null $submission_proof
 * @property string|null $submission_note
 * @property CarbonImmutable|null $submission_confirmed_at
 * @property ApplicationResult|null $result
 * @property CarbonImmutable|null $result_reported_at
 * @property CarbonImmutable|null $learning_completed_at
 * @property array<string, mixed>|null $metadata
 * @property string $essay_mode Essay editor mode: blocks (six blocks) or canvas (one free box), revisi 2026-12-05.
 * @property string|null $essay_canvas The whole essay written in canvas mode (kept apart from the blocks).
 * @property int|null $essay_canvas_draft_id AI draft the canvas started from ("Isi dengan AI"), for the Kata-katamu meter.
 * @property int|null $essay_canvas_originality Kata-katamu percent of the canvas against that draft.
 * @property CarbonImmutable|null $essay_canvas_done_at When the mentee marked the canvas essay as finished.
 * @property CarbonImmutable|null $documents_confirmed_at When the mentee saved the AI berkas checklist (revisi 2026-12-06).
 * @property CarbonImmutable|null $requirements_read_at When the mentee checked the requirements and their match ("Cek Kecocokanmu", Langkah v2).
 * @property CarbonImmutable|null $exported_at When the mentee first copied/downloaded/printed the Paket Daftar.
 * @property string|null $test_score Language test score the mentee wrote (Siapkan Skor Bahasamu), free text.
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Scholarship $scholarship
 * @property-read User $user
 * @property-read Collection<int, ChecklistItem> $checklistItems
 */
#[Fillable([
    'user_id',
    'scholarship_id',
    'status',
    'is_primary',
    'selected_at',
    'documents_confirmed_at',
    'requirements_read_at',
    'exported_at',
    'submitted_at',
    'submission_proof',
    'submission_note',
    'submission_confirmed_at',
    'result',
    'result_reported_at',
    'learning_completed_at',
    'metadata',
])]
class ScholarshipApplication extends Model
{
    /** @use HasFactory<ScholarshipApplicationFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'result' => ApplicationResult::class,
            'is_primary' => 'boolean',
            'metadata' => 'array',
            'selected_at' => 'datetime',
            'documents_confirmed_at' => 'immutable_datetime',
            'requirements_read_at' => 'immutable_datetime',
            'exported_at' => 'immutable_datetime',
            'submitted_at' => 'datetime',
            'submission_confirmed_at' => 'datetime',
            'result_reported_at' => 'datetime',
            'learning_completed_at' => 'datetime',
            'essay_canvas_done_at' => 'datetime',
        ];
    }

    /**
     * Whether the essay of this Jalur counts as finished: every block done, or the canvas marked done.
     *
     * @param  int  $blocks_done  Number of finished blocks.
     */
    public function essayFinished(int $blocks_done): bool
    {
        $total = count((array) config('journey.essay.blocks', []));

        return $this->essay_canvas_done_at !== null || ($total > 0 && $blocks_done >= $total);
    }

    /**
     * Scope the query to the mentee's primary scholarship application.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function primary(Builder $query): void
    {
        $query->where('is_primary', true);
    }

    /**
     * Scope the query to applications whose learning path is still open.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function learningIncomplete(Builder $query): void
    {
        $query->whereNull('learning_completed_at');
    }

    /**
     * Determine whether the mentee has finished the learning path of this
     * scholarship and continued (or stopped) there.
     */
    public function hasCompletedLearning(): bool
    {
        return $this->learning_completed_at !== null;
    }

    /**
     * Determine whether a submission screenshot has been stored.
     */
    public function hasSubmissionProof(): bool
    {
        return filled($this->submission_proof);
    }

    /**
     * Determine whether the reported result qualifies for a twibbon.
     */
    public function qualifiesForTwibbon(): bool
    {
        return $this->result?->qualifiesForTwibbon() ?? false;
    }

    /**
     * Get the mentee that owns this application.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the scholarship being applied for.
     *
     * @return BelongsTo<Scholarship, $this>
     */
    public function scholarship(): BelongsTo
    {
        return $this->belongsTo(Scholarship::class);
    }

    /**
     * Get the checklist items of this application.
     *
     * @return HasMany<ChecklistItem, $this>
     */
    public function checklistItems(): HasMany
    {
        return $this->hasMany(ChecklistItem::class);
    }
}
