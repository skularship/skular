<?php

namespace App\Filament\Widgets;

use App\Contracts\LiveMentorServiceInterface;
use App\Contracts\StepFeedbackServiceInterface;
use App\Filament\Resources\Users\UserResource;
use App\Models\LiveMentorFeedback;
use App\Models\MatchFeedback;
use Filament\Widgets\Widget;

/**
 * "Suara mentee" (keputusan Farhan 2026-12-10): one place for the short feedback mentees leave. "Langkah ini jelas?"
 * per step (most confusing share first), how well the recommendations fit (1-5), how helpful Live Mentor sessions
 * felt, and what mentees ask the mentor (topics + the latest questions with email/phone/links masked). Aggregate only,
 * no names or ids.
 */
class MenteeVoice extends Widget
{
    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = true;

    /**
     * @var view-string
     */
    protected string $view = 'filament.widgets.mentee-voice';

    /**
     * Only admins who may list mentees see behaviour data.
     */
    public static function canView(): bool
    {
        return UserResource::canViewAny();
    }

    /**
     * View data.
     *
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $days = 30;
        $since = now()->subDays($days);

        $match = MatchFeedback::query()->where('updated_at', '>=', $since);
        $match_count = (clone $match)->count();

        $mentor = LiveMentorFeedback::query()->where('created_at', '>=', $since)->pluck('rating')->countBy();
        $mentor_total = (int) $mentor->sum();
        /** @var array<string, string> $ratings */
        $ratings = (array) config('live_mentor.ratings', []);

        return [
            'days' => $days,
            'steps' => array_slice(app(StepFeedbackServiceInterface::class)->summary($days), 0, 8),
            'match' => [
                'count' => $match_count,
                'average' => $match_count > 0 ? round((float) (clone $match)->avg('rating'), 1) : null,
            ],
            'mentor' => [
                'total' => $mentor_total,
                'rows' => collect($ratings)->map(fn (string $label, string $key): array => [
                    'label' => $label,
                    'percent' => $mentor_total > 0 ? (int) round((int) $mentor->get($key, 0) / $mentor_total * 100) : 0,
                ])->values()->all(),
            ],
            'asks' => app(LiveMentorServiceInterface::class)->topicInsights($days, 8),
        ];
    }
}
