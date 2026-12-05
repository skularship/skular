<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One question to Live Mentor AI (revisi 2026-12-05). Only metadata is kept, never the question or answer text: it
 * counts the daily Diamond tier (status pending/answered) and feeds the aggregate behaviour data with the feedback.
 *
 * @property int $id
 * @property int $user_id
 * @property string $session_uuid
 * @property string $context_type Page kind (umum, langkah, soal, tryout, beasiswa, modul, iq, game).
 * @property string|null $context_ref Short reference of the page or question, e.g. "tryout:R-12".
 * @property string|null $template_key Template question key when the mentee tapped one.
 * @property int $question_chars
 * @property int|null $answer_chars
 * @property int $cost Diamond charged for this question (refunded when status = failed).
 * @property string $status pending | answered | failed
 * @property string|null $coin_reference Coin ledger reference of the charge.
 * @property bool $used_profile Whether the mentee's profile summary went into the prompt.
 * @property int|null $latency_ms
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 */
#[Fillable(['user_id', 'session_uuid', 'context_type', 'context_ref', 'template_key', 'question_chars', 'answer_chars', 'cost', 'status', 'coin_reference', 'used_profile', 'latency_ms'])]
class LiveMentorMessage extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_ANSWERED = 'answered';

    public const STATUS_FAILED = 'failed';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'question_chars' => 'integer',
            'answer_chars' => 'integer',
            'cost' => 'integer',
            'used_profile' => 'boolean',
            'latency_ms' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
