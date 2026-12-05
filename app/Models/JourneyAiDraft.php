<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An AI draft (M3/M4) or tidy suggestion (M2) shown to a mentee.
 *
 * Drafts are stored apart from answers: they are material to rewrite, never
 * a saved answer. The originality meter compares the saved answer against
 * the draft the mentee started from.
 *
 * @property int $id
 * @property int $user_id
 * @property string $subject_type question | experience | essay
 * @property string $subject_key
 * @property string $kind draft | tidy
 * @property string $body
 * @property array{sources?: array<int, string>, notes?: array<int, string>, original?: string, suggestions?: array<int, string>}|null $facts Labels of the mentee facts used, short notes for the mentee, and (tidy) the mentee's own text that was tidied.
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 */
#[Fillable(['user_id', 'subject_type', 'subject_key', 'kind', 'body', 'facts'])]
class JourneyAiDraft extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'facts' => 'array',
        ];
    }

    /**
     * Get the mentee the draft was made for.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The mentee's own text this tidy suggestion started from ('' for drafts).
     *
     * @return string Text whose words never count as copied.
     */
    public function ownText(): string
    {
        return (string) ($this->facts['original'] ?? '');
    }

    /**
     * Labels of the mentee facts the AI used.
     *
     * @return array<int, string>
     */
    public function sources(): array
    {
        return array_values($this->facts['sources'] ?? []);
    }

    /**
     * Short notes for the mentee (what to complete or replace).
     *
     * @return array<int, string>
     */
    public function notes(): array
    {
        return array_values($this->facts['notes'] ?? []);
    }
}
