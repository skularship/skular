<?php

namespace App\Services;

use App\Contracts\XpServiceInterface;
use App\Models\User;
use App\Models\XpEvent;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Stores XP as idempotent events, one per mentee per source key.
 *
 * The badge and streak are derived from the events; nothing else is stored,
 * so XP can never drift from what the mentee actually saved.
 */
class XpService implements XpServiceInterface
{
    /**
     * Give XP once per source key.
     *
     * @param  User  $user  The mentee.
     * @param  string  $source  Idempotency key.
     * @param  int  $points  XP to add.
     * @return int Points actually added.
     */
    public function award(User $user, string $source, int $points): int
    {
        if ($points <= 0) {
            return 0;
        }

        $source = mb_substr($source, 0, 120);

        if (XpEvent::query()->where('user_id', $user->id)->where('source', $source)->exists()) {
            return 0;
        }

        try {
            XpEvent::query()->create([
                'user_id' => $user->id,
                'source' => $source,
                'points' => $points,
                'created_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            // A parallel request already awarded this source.
            return 0;
        }

        return $points;
    }

    /**
     * Get the mentee's total XP.
     *
     * @param  User  $user  The mentee.
     * @return int Total points.
     */
    public function total(User $user): int
    {
        return (int) XpEvent::query()->where('user_id', $user->id)->sum('points');
    }

    /**
     * Get the badge name for an XP total.
     *
     * @param  int  $xp  Total XP.
     * @return string Badge label.
     */
    public function badge(int $xp): string
    {
        /** @var array<int, string> $badges */
        $badges = config('journey.badges', [0 => 'Pemula']);
        ksort($badges);

        $label = 'Pemula';

        foreach ($badges as $threshold => $name) {
            if ($xp >= (int) $threshold) {
                $label = (string) $name;
            }
        }

        return $label;
    }

    /**
     * Count consecutive days with at least one XP event.
     *
     * @param  User  $user  The mentee.
     * @return int Streak in days.
     */
    public function streak(User $user): int
    {
        $days = XpEvent::query()
            ->where('user_id', $user->id)
            ->where('created_at', '>=', now()->subDays(60))
            ->pluck('created_at')
            ->map(fn (mixed $date): string => now()->parse((string) $date)->toDateString())
            ->unique()
            ->flip();

        $cursor = now()->startOfDay();

        if (! $days->has($cursor->toDateString())) {
            $cursor = $cursor->subDay();
        }

        $streak = 0;

        while ($days->has($cursor->toDateString())) {
            $streak++;
            $cursor = $cursor->subDay();
        }

        return $streak;
    }
}
