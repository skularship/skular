<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One approval of a money proposal in Pengaturan Situs (double approval, one row per approver).
 *
 * @property int $id
 * @property int $site_setting_change_id
 * @property int $user_id
 * @property CarbonImmutable|null $created_at
 * @property-read SiteSettingChange $change
 * @property-read User $user
 */
#[Fillable(['site_setting_change_id', 'user_id', 'created_at'])]
class SiteSettingApproval extends Model
{
    public const UPDATED_AT = null;

    /**
     * The proposal this approval belongs to.
     *
     * @return BelongsTo<SiteSettingChange, $this>
     */
    public function change(): BelongsTo
    {
        return $this->belongsTo(SiteSettingChange::class, 'site_setting_change_id');
    }

    /**
     * The approver.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
