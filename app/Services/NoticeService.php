<?php

namespace App\Services;

use App\Contracts\EventServiceInterface;
use App\Contracts\NoticeServiceInterface;
use App\Enums\NoticeCategory;
use App\Models\Notice;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Builds the bell list: live team notices (Notice::live()) and, on top, the mentee's next event from EventService
 * as an automatic "Event" entry. Unread = published after `users.notices_seen_at`.
 */
class NoticeService implements NoticeServiceInterface
{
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

        $notices = Notice::query()->live()->latest('starts_at')->latest('id')->limit($limit)->get()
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
                'at' => $published?->locale('id')->diffForHumans(),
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
        $seen = $user->notices_seen_at;

        return Notice::query()->live()
            ->when($seen !== null, fn ($query) => $query->where(fn ($inner) => $inner
                ->where('starts_at', '>', $seen)
                ->orWhere(fn ($fallback) => $fallback->whereNull('starts_at')->where('created_at', '>', $seen))))
            ->count();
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
