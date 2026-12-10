<?php

namespace App\Services;

use App\Contracts\EntitlementServiceInterface;
use App\Contracts\StepVideoServiceInterface;
use App\Models\StepVideo;
use App\Models\User;
use App\Support\VideoEmbed;
use Illuminate\Support\Collection;

/**
 * Reads the learning videos of a Daftar step. A Pro video never sends its link to a non-Pro mentee. Every active
 * video is read once per request (scoped binding), so the steps of Daftar share one query.
 */
class StepVideoService implements StepVideoServiceInterface
{
    /**
     * Active videos of this request grouped by step key, in display order (null = not read yet).
     *
     * @var Collection<string, Collection<int, StepVideo>>|null
     */
    private ?Collection $active = null;

    public function __construct(private readonly EntitlementServiceInterface $entitlements) {}

    /**
     * {@inheritDoc}
     */
    public function forStep(User $user, string $step_key): array
    {
        $videos = $this->active()->get($step_key, new Collection);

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

    /**
     * {@inheritDoc}
     */
    public function placeholderFor(string $step_key): ?string
    {
        if (! config('journey.videos.placeholders_enabled', true) || $this->active()->get($step_key, new Collection)->isNotEmpty()) {
            return null;
        }

        $title = trim((string) config('journey.videos.placeholders.'.$step_key, ''));

        return $title === '' || $title === '-' ? null : $title;
    }

    /**
     * Active videos grouped by step key, loaded once per request.
     *
     * @return Collection<string, Collection<int, StepVideo>>
     */
    private function active(): Collection
    {
        return $this->active ??= StepVideo::query()
            ->where('is_active', true)
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->toBase()
            ->groupBy(fn (StepVideo $video): string => $video->step_key);
    }
}
