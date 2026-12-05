<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Users\UserResource;
use App\Models\LiveMentorFeedback;
use App\Models\LiveMentorMessage;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * "Live Mentor AI" (revisi 2026-12-05): aggregate behaviour of the floating mentor over the last
 * config('live_mentor.insights_days') days: questions, mentees, Diamond spent, failures, how helpful sessions felt,
 * the most common complaint, the page kind and template asked most, and how often the profile was used. Counts
 * only; no question or answer text exists to show.
 */
class LiveMentorInsights extends StatsOverviewWidget
{
    protected static ?int $sort = 4;

    protected ?string $heading = 'Live Mentor AI';

    /**
     * Only admins who may list mentees see behaviour numbers.
     */
    public static function canView(): bool
    {
        return UserResource::canViewAny();
    }

    /**
     * Build the aggregate numbers.
     *
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $days = max(1, (int) config('live_mentor.insights_days', 7));
        $since = now()->subDays($days);
        $this->description = "{$days} hari terakhir, gabungan semua mentee.";

        $messages = LiveMentorMessage::query()->where('created_at', '>=', $since);
        $total = (clone $messages)->count();
        $answered = (clone $messages)->where('status', LiveMentorMessage::STATUS_ANSWERED);
        $answered_count = (clone $answered)->count();
        $failed = (clone $messages)->where('status', LiveMentorMessage::STATUS_FAILED)->count();
        $mentees = (clone $messages)->distinct()->count('user_id');
        $diamond = (int) (clone $answered)->sum('cost');
        $with_profile = (clone $answered)->where('used_profile', true)->count();

        $top_context = (clone $messages)->selectRaw('context_type, COUNT(*) as total')->groupBy('context_type')->orderByDesc('total')->first();
        $top_template = (clone $messages)->whereNotNull('template_key')->selectRaw('template_key, COUNT(*) as total')->groupBy('template_key')->orderByDesc('total')->first();

        $feedback = LiveMentorFeedback::query()->where('created_at', '>=', $since)->get(['rating', 'tags']);
        $helpful = $feedback->count() > 0 ? (int) round($feedback->where('rating', 'bagus')->count() / $feedback->count() * 100) : null;

        /** @var array<string, array{label: string, hint: string|null}> $tag_labels */
        $tag_labels = (array) config('live_mentor.feedback_tags', []);
        $top_tag = $feedback->flatMap(fn (LiveMentorFeedback $row): array => is_array($row->tags) ? $row->tags : [])
            ->reject(fn (string $tag): bool => $tag === 'pas')
            ->countBy()->sortDesc()->keys()->first();

        $percent = fn (int $part): string => $total > 0 ? round($part / $total * 100).'%' : '-';

        return [
            Stat::make('Pertanyaan', $total)->description("{$mentees} mentee")->descriptionIcon('heroicon-m-chat-bubble-left-right')->color('primary'),
            Stat::make('Diamond terpakai', number_format($diamond, 0, ',', '.'))->description('Rata-rata '.($answered_count > 0 ? round($diamond / $answered_count, 1) : 0).' per jawaban')->descriptionIcon('heroicon-m-sparkles')->color('info'),
            Stat::make('Gagal (Diamond kembali)', $percent($failed))->description("{$failed} pertanyaan")->descriptionIcon('heroicon-m-exclamation-triangle')->color($failed > 0 ? 'danger' : 'success'),
            Stat::make('Sesi "Membantu"', $helpful !== null ? "{$helpful}%" : '-')->description($feedback->count().' masukan')->descriptionIcon('heroicon-m-hand-thumb-up')->color('success'),
            Stat::make('Keluhan terbanyak', is_string($top_tag) ? ($tag_labels[$top_tag]['label'] ?? $top_tag) : '-')->description('Dari tag masukan sesi')->descriptionIcon('heroicon-m-flag')->color('warning'),
            Stat::make('Paling sering ditanya', $top_context?->context_type ? ucfirst((string) $top_context->context_type) : '-')->description($top_template?->template_key ? 'Template: '.$top_template->template_key : 'Jenis halaman')->descriptionIcon('heroicon-m-map-pin')->color('gray'),
            Stat::make('Pakai profil', $percent($with_profile))->description('Jawaban yang butuh data mentee')->descriptionIcon('heroicon-m-user-circle')->color('gray'),
        ];
    }
}
