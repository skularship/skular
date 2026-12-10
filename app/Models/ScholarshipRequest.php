<?php

namespace App\Models;

use App\Enums\ReportStatus;
use Carbon\CarbonImmutable;
use Database\Factories\ScholarshipRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A mentee's request to add a scholarship that was not found by search ("Beasiswa yang kamu cari tidak ada?",
 * revisi 2026-12-10). Created through ScholarshipRequestService and reviewed in Filament (Permintaan beasiswa).
 *
 * @property int $id
 * @property int|null $user_id Requester; null once the account is deleted.
 * @property string $name Scholarship name as the mentee wrote it.
 * @property string $name_key Normalised name used to group the same request (Scholarship::nameKey()).
 * @property string|null $search What the mentee typed in the search box.
 * @property string|null $level Jenjang the mentee looks for (ScholarshipLevel value).
 * @property string|null $link Optional link the mentee found (admin only).
 * @property string|null $note
 * @property ReportStatus $status
 * @property int|null $scholarship_id The scholarship the team added or linked for this request.
 * @property int|null $reviewed_by
 * @property CarbonImmutable|null $reviewed_at
 * @property string|null $admin_note
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User|null $user
 * @property-read Scholarship|null $scholarship
 * @property-read User|null $reviewer
 */
#[Fillable([
    'user_id',
    'name',
    'name_key',
    'search',
    'level',
    'link',
    'note',
    'status',
    'scholarship_id',
    'reviewed_by',
    'reviewed_at',
    'admin_note',
])]
class ScholarshipRequest extends Model
{
    /** @use HasFactory<ScholarshipRequestFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ReportStatus::class,
            'reviewed_at' => 'immutable_datetime',
        ];
    }

    /**
     * Get the mentee who asked.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the scholarship the team added for this request.
     *
     * @return BelongsTo<Scholarship, $this>
     */
    public function scholarship(): BelongsTo
    {
        return $this->belongsTo(Scholarship::class);
    }

    /**
     * Get the admin who reviewed it.
     *
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
