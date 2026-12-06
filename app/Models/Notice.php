<?php

namespace App\Models;

use App\Enums\NoticeCategory;
use Carbon\CarbonImmutable;
use Database\Factories\NoticeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * One mentee notification shown under the bell (Event, Promo, Coba fitur baru, Info), posted by the team in
 * Filament (Konten Publik > Notifikasi). Visible while active and between its optional start and end.
 *
 * @property int $id
 * @property int|null $user_id Personal notice for one mentee (gifts from the team); null = everyone.
 * @property NoticeCategory $category
 * @property string $title
 * @property string|null $body
 * @property string|null $url Where a tap leads (internal path or https link).
 * @property string|null $cta_label
 * @property bool $is_active
 * @property CarbonImmutable|null $starts_at
 * @property CarbonImmutable|null $ends_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['user_id', 'category', 'title', 'body', 'url', 'cta_label', 'is_active', 'starts_at', 'ends_at'])]
class Notice extends Model
{
    /** @use HasFactory<NoticeFactory> */
    use HasFactory;

    /**
     * Forget the cached unread-badge windows whenever a notice changes.
     */
    protected static function booted(): void
    {
        static::saved(fn (): bool => Cache::forget('notices:active-windows'));
        static::deleted(fn (): bool => Cache::forget('notices:active-windows'));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => NoticeCategory::class,
            'is_active' => 'boolean',
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
        ];
    }

    /**
     * Scope to the notices mentees can see right now.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function live(Builder $query): void
    {
        $now = CarbonImmutable::now();

        $query->where('is_active', true)
            ->where(fn (Builder $inner) => $inner->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn (Builder $inner) => $inner->whereNull('ends_at')->orWhere('ends_at', '>=', $now));
    }

    /**
     * The moment the notice became visible (start date, else creation).
     */
    public function publishedAt(): ?CarbonImmutable
    {
        return $this->starts_at ?? $this->created_at;
    }
}
