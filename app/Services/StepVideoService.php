<?php

namespace App\Services;

use App\Contracts\EntitlementServiceInterface;
use App\Contracts\StepVideoServiceInterface;
use App\Models\StepVideo;
use App\Models\User;
use App\Support\VideoEmbed;

/**
 * Reads the learning videos of a Daftar step. A Pro video never sends its link to a non-Pro mentee.
 */
class StepVideoService implements StepVideoServiceInterface
{
    public function __construct(private readonly EntitlementServiceInterface $entitlements) {}

    /**
     * {@inheritDoc}
     */
    public function forStep(User $user, string $step_key): array
    {
        $videos = StepVideo::query()
            ->where('step_key', $step_key)
            ->where('is_active', true)
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        if ($videos->isEmpty()) {
            return [];
        }

        // With Toko off nothing is sold, so Pro videos open for everyone (like Esai, aturan 17).
        $is_pro = ! config('pricing.enabled') || $this->entitlements->isPro($user);

        return $videos->groupBy(fn (StepVideo $video): string => (string) $video->series)
            ->map(fn ($group, string $series): array => [
                'series' => $series === '' ? null : $series,
                'videos' => $group->map(function (StepVideo $video) use ($is_pro): array {
                    $locked = $video->is_pro && ! $is_pro;

                    return [
                        'id' => $video->id,
                        'title' => $video->title,
                        'description' => $video->description,
                        'embed' => $locked ? null : VideoEmbed::url($video->video_url),
                        'url' => $locked ? '' : $video->video_url,
                        'locked' => $locked,
                    ];
                })->values()->all(),
            ])
            ->values()
            ->all();
    }
}
