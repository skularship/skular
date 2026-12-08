<?php

namespace App\Services;

use App\Contracts\DailyDigestServiceInterface;
use App\Contracts\StepAnalyticsServiceInterface;
use App\Contracts\StepFeedbackServiceInterface;
use App\Contracts\TeamDashboardServiceInterface;
use App\Enums\ReportStatus;
use App\Enums\SupportTicketStatus;
use App\Models\DailyDigest;
use App\Models\Scholarship;
use App\Models\ScholarshipInfoReport;
use App\Models\SupportTicket;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * Rule-based daily digest (DailyDigestServiceInterface, objektif 3): candidates from each feedback and behaviour
 * source get a score, the five highest are kept per WIB day in daily_digests. Each item names the dashboard view
 * that acts on it (konten: Aqilah, teknis: Rafi) and an admin target (tickets | reports | operational | steps).
 */
class DailyDigestService implements DailyDigestServiceInterface
{
    /**
     * Ticket weight per triage severity.
     */
    private const SEVERITY_SCORE = ['tinggi' => 50, 'sedang' => 30, 'rendah' => 15];

    /**
     * Create the service.
     */
    public function __construct(
        private readonly StepFeedbackServiceInterface $feedback,
        private readonly StepAnalyticsServiceInterface $analytics,
        private readonly TeamDashboardServiceInterface $team,
    ) {}

    /**
     * {@inheritDoc}
     */
    public function build(CarbonInterface $date): array
    {
        $items = [...$this->steps(), ...$this->tickets(), ...$this->reports(), ...$this->aiFailures()];

        usort($items, fn (array $a, array $b): int => [$b['score'], $a['title']] <=> [$a['score'], $b['title']]);
        $items = array_slice($items, 0, self::LIMIT);

        $day = CarbonImmutable::parse($date->format('Y-m-d'))->toDateString();
        $row = DailyDigest::query()->whereDate('date', $day)->first() ?? new DailyDigest(['date' => $day]);
        $row->items = $items;
        $row->save();

        return $items;
    }

    /**
     * {@inheritDoc}
     */
    public function today(): array
    {
        $today = CarbonImmutable::now('Asia/Jakarta');
        $row = DailyDigest::query()->whereDate('date', $today->toDateString())->first();

        return [
            'date' => $today->toDateString(),
            'items' => $row instanceof DailyDigest ? $row->items : $this->build($today),
        ];
    }

    /**
     * Daftar steps mentees find confusing ("Bingung", 14 days) or are stuck on (snapshot), one item per step.
     *
     * @return list<array{kind: string, view: string, title: string, detail: string, count: int, score: int, target: string|null}>
     */
    private function steps(): array
    {
        $steps = [];

        foreach ($this->feedback->confusingSteps(14) as $row) {
            if ($row['confused'] < 1) {
                continue;
            }

            $steps[$row['step']] = ['title' => $row['title'], 'confused' => $row['confused'], 'clear' => $row['clear'], 'stuck' => 0, 'done_percent' => null];
        }

        foreach ($this->analytics->worstSteps(5) as $row) {
            if ($row['stuck'] < 1) {
                continue;
            }

            $steps[$row['key']] = [
                'title' => $row['title'],
                'confused' => $steps[$row['key']]['confused'] ?? 0,
                'clear' => $steps[$row['key']]['clear'] ?? 0,
                'stuck' => $row['stuck'],
                'done_percent' => $row['done_percent'],
            ];
        }

        $stuck_days = (int) config('journey.analytics.stuck_days', 7);

        return array_values(array_map(function (array $step) use ($stuck_days): array {
            $parts = array_filter([
                $step['confused'] > 0 ? "{$step['confused']} jawaban Bingung, {$step['clear']} Jelas (14 hari)" : null,
                $step['stuck'] > 0 ? "{$step['stuck']} mentee tertahan lebih dari {$stuck_days} hari" : null,
                $step['done_percent'] !== null ? "selesai {$step['done_percent']}%" : null,
            ]);

            return [
                'kind' => $step['stuck'] > 0 && $step['confused'] === 0 ? 'macet' : 'bingung',
                'view' => 'konten',
                'title' => $step['confused'] > 0 ? "Langkah \"{$step['title']}\" bikin bingung" : "Mentee tertahan di \"{$step['title']}\"",
                'detail' => ucfirst(implode(', ', $parts)).'.',
                'count' => $step['confused'] + $step['stuck'],
                // A confused answer is an explicit signal, so it weighs more than one stuck mentee.
                'score' => 10 * $step['confused'] + ($step['confused'] > $step['clear'] ? 10 : 0) + 6 * $step['stuck'],
                'target' => 'steps',
            ];
        }, $steps));
    }

    /**
     * Open Tanya / lapor tickets with proof (terbukti) or a pattern (pola), the top three; a fix the agent put on
     * staging still waits for a person to check it.
     *
     * @return list<array{kind: string, view: string, title: string, detail: string, count: int, score: int, target: string|null}>
     */
    private function tickets(): array
    {
        $tickets = SupportTicket::query()
            ->whereIn('verification', ['terbukti', 'pola'])
            ->whereIn('status', [SupportTicketStatus::New, SupportTicketStatus::InProgress])
            ->whereNull('duplicate_of_id')
            ->latest('id')
            ->limit(100)
            ->get(['id', 'triage_kind', 'triage_severity', 'triage_summary', 'verification', 'agent_status', 'evidence', 'created_at']);

        if ($tickets->isEmpty()) {
            return [];
        }

        $repeats = SupportTicket::query()->whereIn('duplicate_of_id', $tickets->pluck('id'))
            ->selectRaw('duplicate_of_id, COUNT(*) as total')->groupBy('duplicate_of_id')->pluck('total', 'duplicate_of_id');

        return array_values($tickets->map(function (SupportTicket $ticket) use ($repeats): array {
            $repeat = (int) ($repeats[$ticket->id] ?? 0);
            $on_staging = $ticket->agent_status === 'diperbaiki_staging';
            $summary = Str::limit((string) ($ticket->triage_summary ?: $this->untriagedTitle($ticket)), 110);

            return [
                'kind' => 'tiket',
                'view' => in_array($ticket->triage_kind, ['bug', null], true) ? 'teknis' : 'konten',
                'title' => $on_staging ? "Cek perbaikan di staging: {$summary}" : $summary,
                'detail' => implode(', ', array_filter([
                    $ticket->verification === 'terbukti' ? 'Ada bukti error dari browser' : 'Beberapa mentee melapor hal yang sama',
                    $repeat > 0 ? "{$repeat} laporan serupa" : null,
                    'tiket #'.$ticket->id,
                ])).'.',
                'count' => 1 + $repeat,
                'score' => (self::SEVERITY_SCORE[$ticket->triage_severity ?? 'sedang'] ?? 30) + 10 * $repeat + ($ticket->verification === 'terbukti' ? 10 : 0) + ($on_staging ? 15 : 0),
                'target' => 'tickets',
            ];
        })->sortByDesc('score')->take(3)->all());
    }

    /**
     * Title of a ticket the AI has not summarised yet: where it happened (step title or page pattern), never the
     * mentee's own words.
     */
    private function untriagedTitle(SupportTicket $ticket): string
    {
        $step = $ticket->evidence['step'] ?? null;
        $title = is_string($step) ? config('journey.path.'.$step.'.title') : null;

        if (is_string($title) && $title !== '') {
            return "Laporan mentee di langkah \"{$title}\"";
        }

        $path = $ticket->evidence['path'] ?? null;

        return is_string($path) && $path !== '' ? "Laporan mentee di {$path}" : 'Laporan mentee (belum dipilah AI)';
    }

    /**
     * Open "Info beasiswa salah" reports, as one item naming the scholarship with the most.
     *
     * @return list<array{kind: string, view: string, title: string, detail: string, count: int, score: int, target: string|null}>
     */
    private function reports(): array
    {
        $open = ScholarshipInfoReport::query()->whereIn('status', [ReportStatus::New, ReportStatus::InReview]);
        $total = (clone $open)->count();

        if ($total === 0) {
            return [];
        }

        $top = (clone $open)->selectRaw('scholarship_id, COUNT(*) as total')->groupBy('scholarship_id')->orderByDesc('total')->first();
        $name = $top !== null ? Scholarship::query()->whereKey($top->getAttribute('scholarship_id'))->value('scholarship_name') : null;

        return [[
            'kind' => 'info',
            'view' => 'konten',
            'title' => 'Aduan info beasiswa belum dicek',
            'detail' => $total.' aduan'.(is_string($name) ? ', terbanyak di '.$name : '').'.',
            'count' => $total,
            'score' => 8 * $total,
            'target' => 'reports',
        ]];
    }

    /**
     * AI that failed mentees in the last 24 hours (Live Mentor, Try Out scoring, scholarship research).
     *
     * @return list<array{kind: string, view: string, title: string, detail: string, count: int, score: int, target: string|null}>
     */
    private function aiFailures(): array
    {
        $ai = $this->team->aiFailures(24);
        $items = [];

        if ($ai['live_mentor_failed'] > 0) {
            $items[] = ['Mentor AI gagal menjawab', "{$ai['live_mentor_failed']} dari {$ai['live_mentor_total']} pertanyaan dalam 24 jam (Diamond sudah dikembalikan).", $ai['live_mentor_failed']];
        }

        if ($ai['tryout_failed'] > 0) {
            $items[] = ['Penilaian AI Try Out gagal', "{$ai['tryout_failed']} jawaban Writing/Speaking dalam 24 jam.", $ai['tryout_failed']];
        }

        $research = $ai['research_failed'] + $ai['research_processing_stuck'];

        if ($research > 0) {
            $items[] = ['Riset beasiswa AI gagal atau macet', "{$research} beasiswa dalam 24 jam.", $research];
        }

        return array_map(fn (array $item): array => [
            'kind' => 'ai',
            'view' => 'teknis',
            'title' => $item[0],
            'detail' => $item[1],
            'count' => $item[2],
            'score' => 5 * $item[2] + 10,
            'target' => 'operational',
        ], $items);
    }
}
