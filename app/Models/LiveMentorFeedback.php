<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Feedback after a Live Mentor AI session (revisi 2026-12-05): a rating, quick tags and an optional short note. The
 * mentee's own feedback tunes their next answers; the aggregate tunes everyone's (LiveMentorService::learnedHints()).
 *
 * @property int $id
 * @property int $user_id
 * @property string $session_uuid
 * @property string|null $context_type
 * @property string $rating bagus | biasa | kurang
 * @property array<int, string>|null $tags Keys of config('live_mentor.feedback_tags').
 * @property string|null $note
 * @property int $answers_count
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 */
#[Fillable(['user_id', 'session_uuid', 'context_type', 'rating', 'tags', 'note', 'answers_count'])]
class LiveMentorFeedback extends Model
{
    protected $table = 'live_mentor_feedback';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'answers_count' => 'integer',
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
