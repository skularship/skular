<?php

namespace App\Services;

use App\Contracts\CoinServiceInterface;
use App\Contracts\DiamondEventServiceInterface;
use App\Enums\AdminRole;
use App\Models\CoinTransaction;
use App\Models\DiamondEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Free Diamond events (DiamondEventServiceInterface): listing per place, claiming once per mentee under a lock on
 * the event row (total cap) and the user row (CoinService), and the second-approver rule.
 */
class DiamondEventService implements DiamondEventServiceInterface
{
    /**
     * Ledger reason of a claim.
     */
    public const REASON = 'diamond_event';

    /**
     * Build the service.
     */
    public function __construct(private readonly CoinServiceInterface $coins) {}

    /**
     * {@inheritDoc}
     */
    public function forPlace(User $user, string $place): Collection
    {
        $events = $this->live()->filter(fn (DiamondEvent $event): bool => in_array($place, array_map(
            fn (string $saved): string => self::MOVED_PLACES[$saved] ?? $saved,
            $event->places,
        ), true))->values();

        if ($events->isEmpty()) {
            return collect();
        }

        $claimed = CoinTransaction::query()
            ->where('user_id', $user->id)
            ->whereIn('reference', $events->map(fn (DiamondEvent $event): string => $event->claimReference())->all())
            ->pluck('reference')
            ->all();

        return $events->map(fn (DiamondEvent $event): array => [
            'event' => $event,
            'claimed' => in_array($event->claimReference(), $claimed, true),
            'full' => $event->max_claims !== null && $this->claims($event) >= $event->max_claims,
        ]);
    }

    /**
     * {@inheritDoc}
     */
    public function live(): Collection
    {
        // The approved, active rows are cached as plain arrays (busted when an event is saved) so the cards on
        // every mentee page cost no query; the time window is checked here, per request.
        $rows = Cache::rememberForever(DiamondEvent::CACHE_KEY, fn (): array => DiamondEvent::query()
            ->where('is_active', true)
            ->whereNotNull('approved_at')
            ->orderByDesc('reward')
            ->get()
            ->map(fn (DiamondEvent $event): array => $event->getAttributes())
            ->all());

        $now = now();

        return collect($rows)
            ->map(fn (array $attributes): DiamondEvent => (new DiamondEvent)->newFromBuilder($attributes))
            ->filter(fn (DiamondEvent $event): bool => ($event->starts_at === null || $event->starts_at->lte($now)) && ($event->ends_at === null || $event->ends_at->gte($now)))
            ->values();
    }

    /**
     * {@inheritDoc}
     */
    public function claim(User $user, int $event_id): int
    {
        return DB::transaction(function () use ($user, $event_id): int {
            $event = DiamondEvent::query()->live()->whereKey($event_id)->lockForUpdate()->first();

            if ($event === null) {
                throw ValidationException::withMessages(['event' => __('Event ini sudah selesai.')]);
            }

            if ($event->max_claims !== null && $this->claims($event) >= $event->max_claims) {
                throw ValidationException::withMessages(['event' => __('Yah, kuota event ini sudah habis.')]);
            }

            $added = $this->coins->credit($user, $event->reward, self::REASON, $event->claimReference());

            if ($added === 0) {
                throw ValidationException::withMessages(['event' => __('Kamu sudah klaim event ini.')]);
            }

            return $added;
        });
    }

    /**
     * {@inheritDoc}
     */
    public function canApprove(DiamondEvent $event, User $admin): bool
    {
        if (! $this->isApprover($admin)) {
            return false;
        }

        if ($event->created_by === null || $event->created_by !== $admin->id) {
            return true;
        }

        // The maker may approve only while nobody else can (e.g. before a Co-Admin exists).
        return $this->approvers()->whereKeyNot($admin->id)->doesntExist();
    }

    /**
     * {@inheritDoc}
     */
    public function approve(DiamondEvent $event, User $admin): void
    {
        if (! $this->canApprove($event, $admin)) {
            throw ValidationException::withMessages(['event' => __('Event ini perlu disetujui admin lain.')]);
        }

        $event->forceFill(['approved_by' => $admin->id, 'approved_at' => now()])->save();
    }

    /**
     * Claims of an event so far.
     */
    private function claims(DiamondEvent $event): int
    {
        return CoinTransaction::query()->where('reference', $event->claimReference())->count();
    }

    /**
     * Whether the admin is an approver of money changes.
     */
    private function isApprover(User $admin): bool
    {
        return $this->approvers()->whereKey($admin->id)->exists();
    }

    /**
     * Admins allowed to approve money changes.
     *
     * @return Builder<User>
     */
    private function approvers(): Builder
    {
        return User::query()->whereHas('roles', fn (Builder $role): Builder => $role
            ->where('name', AdminRole::SuperAdmin->value)
            ->orWhereHas('permissions', fn (Builder $permission): Builder => $permission->where('name', 'Approve:SiteSettingChange')));
    }
}
