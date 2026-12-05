<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One change in Pengaturan Situs (revisi 2026-12-05): applied at once for normal settings, or a money proposal that
 * waits for the double approval. Rows are never edited by admins and never deleted, so the history stays complete.
 *
 * @property int $id
 * @property string $key Config key or product:{code}:{column}.
 * @property string $label Label shown to admins at the time of the change.
 * @property string $group Settings tab (mentee menu).
 * @property bool $is_money
 * @property mixed $old_value Value before the change (decoded JSON).
 * @property mixed $new_value Proposed or applied value (decoded JSON).
 * @property string $status applied | pending | rejected | cancelled | stale
 * @property string|null $reason Why the change was made (required for money).
 * @property string|null $decision_note Note of the rejecting approver.
 * @property int|null $proposed_by
 * @property int|null $decided_by Approver who completed or rejected it.
 * @property int|null $reverts_change_id
 * @property CarbonImmutable|null $applied_at
 * @property CarbonImmutable|null $decided_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User|null $proposer
 * @property-read User|null $decider
 * @property-read SiteSettingChange|null $revertsChange
 * @property-read Collection<int, SiteSettingApproval> $approvals
 */
#[Fillable(['key', 'label', 'group', 'is_money', 'old_value', 'new_value', 'status', 'reason', 'decision_note', 'proposed_by', 'decided_by', 'reverts_change_id', 'applied_at', 'decided_at'])]
class SiteSettingChange extends Model
{
    public const STATUS_APPLIED = 'applied';

    public const STATUS_PENDING = 'pending';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CANCELLED = 'cancelled';

    /** The live value changed after the proposal, so it can no longer be approved. */
    public const STATUS_STALE = 'stale';

    /**
     * Indonesian label of each status.
     *
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        self::STATUS_APPLIED => 'Berlaku',
        self::STATUS_PENDING => 'Menunggu persetujuan',
        self::STATUS_REJECTED => 'Ditolak',
        self::STATUS_CANCELLED => 'Dibatalkan',
        self::STATUS_STALE => 'Kedaluwarsa',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_money' => 'boolean',
            'applied_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    /**
     * Value before the change, with its JSON type.
     *
     * @return Attribute<mixed, mixed>
     */
    protected function oldValue(): Attribute
    {
        return self::jsonAttribute();
    }

    /**
     * Proposed or applied value, with its JSON type.
     *
     * @return Attribute<mixed, mixed>
     */
    protected function newValue(): Attribute
    {
        return self::jsonAttribute();
    }

    /**
     * The admin who made or proposed the change.
     *
     * @return BelongsTo<User, $this>
     */
    public function proposer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }

    /**
     * The approver who completed or rejected it.
     *
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * The earlier change this one puts back.
     *
     * @return BelongsTo<SiteSettingChange, $this>
     */
    public function revertsChange(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverts_change_id');
    }

    /**
     * Approvals given so far.
     *
     * @return HasMany<SiteSettingApproval, $this>
     */
    public function approvals(): HasMany
    {
        return $this->hasMany(SiteSettingApproval::class);
    }

    /**
     * Indonesian label of the status.
     */
    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /**
     * JSON column accessor that keeps null and scalar types.
     *
     * @return Attribute<mixed, mixed>
     */
    private static function jsonAttribute(): Attribute
    {
        return Attribute::make(
            get: fn (?string $raw): mixed => $raw === null ? null : json_decode($raw, true),
            set: fn (mixed $value): string => (string) json_encode($value, JSON_UNESCAPED_UNICODE),
        );
    }
}
