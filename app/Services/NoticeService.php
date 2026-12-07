<?php

namespace App\Services;

use App\Contracts\EventServiceInterface;
use App\Contracts\NoticeServiceInterface;
use App\Enums\NoticeCategory;
use App\Models\Notice;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Builds the bell list: live team notices (Notice::live()) and, on top, the mentee's next event from EventService
 * as an automatic "Event" entry. Unread = published after `users.notices_seen_at`.
 */
class NoticeService implements NoticeServiceInterface
{
    /**
     * Cache key of the active notice windows used by the unread badge.
     */
    public const CACHE_KEY = 'notices:active-windows';

    /**
     * @param  EventServiceInterface  $events  Source of the mentee's next event.
     */
    public function __construct(private readonly EventServiceInterface $events) {}

    /**
     * {@inheritDoc}
     */
    public function forUser(User $user, int $limit = 12): Collection
    {
        $seen = $user->notices_seen_at;
        $items = collect();
        $event = $this->events->nextFor($user);

        if ($event !== null) {
            $items->push([
                'id' => 'event-'.$event->id,
                'category' => NoticeCategory::Event->value,
                'label' => NoticeCategory::Event->label(),
                'icon' => NoticeCategory::Event->icon(),
                'grad' => NoticeCategory::Event->gradient(),
                'title' => $event->title,
                'body' => $event->startsAtLabel(),
                'url' => route('events.show', $event),
                'cta' => __('Lihat event'),
                'at' => null,
                'unread' => false,
            ]);
        }

        $notices = Notice::query()->live()
            ->where(fn ($query) => $query->whereNull('user_id')->orWhere('user_id', $user->id))
            ->latest('starts_at')->latest('id')->limit($limit)->get()
            ->sortByDesc(fn (Notice $notice): int => $notice->publishedAt()?->getTimestamp() ?? 0);

        foreach ($notices as $notice) {
            $published = $notice->publishedAt();

            $items->push([
                'id' => 'notice-'.$notice->id,
                'category' => $notice->category->value,
                'label' => $notice->category->label(),
                'icon' => $notice->category->icon(),
                'grad' => $notice->category->gradient(),
                'title' => $notice->title,
                'body' => $notice->body,
                'url' => self::safeUrl($notice->url),
                'cta' => $notice->cta_label,
                'at' => $published?->settings(['locale' => 'id'])->diffForHumans(),
                'unread' => $published !== null && ($seen === null || $published->gt($seen)),
            ]);
        }

        return $items->take($limit)->values();
    }

    /**
     * {@inheritDoc}
     */
    public function unreadCount(User $user): int
    {
        $seen = $user->notices_seen_at?->getTimestamp();
        $now = CarbonImmutable::now()->getTimestamp();

        // The bell renders on every page (twice: phone header and desktop row), so the publish windows of active
        // notices are cached and counted in PHP; Notice::booted() forgets the cache on every save or delete.
        // Personal gift notices are counted once per request (memoised on the request), not once per bell.
        $memo = 'skular.notices.personal.'.$user->id.'.'.($seen ?? 0);
        $personal = request()->attributes->get($memo);

        if (! is_int($personal)) {
            $personal = Notice::query()->live()->where('user_id', $user->id)
                ->when($user->notices_seen_at !== null, fn ($query) => $query->where('created_at', '>', $user->notices_seen_at))
                ->count();
            request()->attributes->set($memo, $personal);
        }

        return $personal + collect($this->activeWindows())
            ->filter(fn (array $window): bool => ($window['start'] ?? $window['created']) <= $now
                && ($window['end'] === null || $window['end'] >= $now)
                && ($seen === null || ($window['start'] ?? $window['created']) > $seen))
            ->count();
    }

    /**
     * Publish windows of active, not yet ended notices (cached for five minutes).
     *
     * @return array<int, array{start: int|null, created: int, end: int|null}>
     */
    private function activeWindows(): array
    {
        /** @var array<int, array{start: int|null, created: int, end: int|null}> */
        return Cache::remember(self::CACHE_KEY, 300, fn (): array => Notice::query()
            ->where('is_active', true)
            ->whereNull('user_id')
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', CarbonImmutable::now()))
            ->limit(200)
            ->get(['starts_at', 'created_at', 'ends_at'])
            ->map(fn (Notice $notice): array => [
                'start' => $notice->starts_at?->getTimestamp(),
                'created' => $notice->created_at?->getTimestamp() ?? 0,
                'end' => $notice->ends_at?->getTimestamp(),
            ])
            ->all());
    }

    /**
     * {@inheritDoc}
     */
    public function markSeen(User $user): void
    {
        $user->forceFill(['notices_seen_at' => CarbonImmutable::now()])->saveQuietly();
    }

    /**
     * The notice link when it is safe to render (an internal path or an https URL), else null.
     *
     * @param  string|null  $url  Stored link.
     */
    public static function safeUrl(?string $url): ?string
    {
        $url = trim((string) $url);

        if ($url === '') {
            return null;
        }

        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return url($url);
        }

        return str_starts_with($url, 'https://') ? $url : null;
    }
}
