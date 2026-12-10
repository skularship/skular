<?php

namespace App\Services;

use App\Contracts\ScholarshipQualityServiceInterface;
use App\Contracts\ScholarshipResearchServiceInterface;
use App\Enums\AdminRole;
use App\Enums\ReportStatus;
use App\Enums\ScholarshipKnowledge;
use App\Enums\SupportTicketCategory;
use App\Enums\SupportTicketStatus;
use App\Models\Scholarship;
use App\Models\ScholarshipQualityRating;
use App\Models\ScholarshipStep;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Rating kualitas data beasiswa (revisi 2026-12-10, keputusan Farhan): stores the curated and admin ratings with an
 * append-only log, opens the data to the AI again after a low admin rating, and counts the mentee reports that
 * question a rating (the "!" in the admin table).
 */
class ScholarshipQualityService implements ScholarshipQualityServiceInterface
{
    /**
     * "Tanya / lapor" categories about a scholarship's information or a confusing step.
     *
     * @var list<string>
     */
    private const TICKET_CATEGORIES = [SupportTicketCategory::Scholarship->value, SupportTicketCategory::Confusing->value];

    /**
     * Triage kinds about a scholarship's information or a confusing step.
     *
     * @var list<string>
     */
    private const TICKET_KINDS = ['info_beasiswa', 'bingung'];

    /**
     * {@inheritDoc}
     */
    public function canRate(User $user, int $rating): bool
    {
        $roles = $rating >= self::TOP_RATING
            ? [AdminRole::SuperAdmin, AdminRole::AdminProduct]
            : [AdminRole::SuperAdmin, AdminRole::CoAdmin, AdminRole::AdminProduct];

        return $user->hasAnyRole(array_map(fn (AdminRole $role): string => $role->value, $roles));
    }

    /**
     * {@inheritDoc}
     */
    public function rate(Scholarship $scholarship, User $user, int $rating, ?string $note = null): Scholarship
    {
        if ($rating < 1 || $rating > self::TOP_RATING) {
            throw ValidationException::withMessages(['rating' => 'Pilih rating 1 sampai 5.']);
        }

        if (! $this->canRate($user, $rating)) {
            throw new AuthorizationException($rating >= self::TOP_RATING
                ? 'Rating 5 hanya diberikan Admin Product setelah QC sendiri.'
                : 'Kamu belum punya akses untuk memberi rating data beasiswa.');
        }

        $note = filled($note) ? mb_substr(trim((string) $note), 0, 1000) : null;

        if ($rating < Scholarship::QUALITY_LOCK_MIN && $note === null) {
            throw ValidationException::withMessages(['note' => 'Tulis singkat apa yang kurang, supaya AI dan tim tahu yang perlu dicek.']);
        }

        $reports = $this->reportsSince($scholarship)['total'];

        DB::transaction(function () use ($scholarship, $user, $rating, $note, $reports): void {
            /** @var Scholarship $locked */
            $locked = Scholarship::query()->whereKey($scholarship->id)->lockForUpdate()->firstOrFail();

            $locked->forceFill([
                'quality_rating' => $rating,
                'quality_source' => self::SOURCE_ADMIN,
                'quality_rated_at' => CarbonImmutable::now(),
                'quality_rated_by' => $user->id,
                'quality_note' => $note,
            ]);

            if ($rating < Scholarship::QUALITY_LOCK_MIN) {
                $this->reopen($locked);
            }

            $locked->save();

            ScholarshipQualityRating::query()->create([
                'scholarship_id' => $locked->id,
                'user_id' => $user->id,
                'rating' => $rating,
                'source' => self::SOURCE_ADMIN,
                'note' => $note,
                'reports_count' => $reports,
            ]);
        });

        return $scholarship->refresh();
    }

    /**
     * {@inheritDoc}
     */
    public function rateFromCuration(Scholarship $scholarship, ?string $confidence): bool
    {
        if ($scholarship->quality_source === self::SOURCE_ADMIN) {
            return false;
        }

        $rating = self::CURATED_RATINGS[(string) $confidence] ?? self::CURATED_RATINGS['sedang'];

        if ($scholarship->quality_source === self::SOURCE_CURATED && $scholarship->quality_rating === $rating) {
            return false;
        }

        DB::transaction(function () use ($scholarship, $rating): void {
            $scholarship->forceFill([
                'quality_rating' => $rating,
                'quality_source' => self::SOURCE_CURATED,
                'quality_rated_at' => CarbonImmutable::now(),
                'quality_rated_by' => null,
                'quality_note' => null,
            ])->save();

            ScholarshipQualityRating::query()->create([
                'scholarship_id' => $scholarship->id,
                'user_id' => null,
                'rating' => $rating,
                'source' => self::SOURCE_CURATED,
                'note' => null,
                'reports_count' => 0,
            ]);
        });

        return true;
    }

    /**
     * {@inheritDoc}
     */
    public function reportsSince(Scholarship $scholarship): array
    {
        /** @var Scholarship|null $row */
        $row = $this->withReportCounts(Scholarship::query()->whereKey($scholarship->id))->first();
        $info = (int) ($row?->getAttribute('quality_info_reports') ?? 0);
        $tickets = (int) ($row?->getAttribute('quality_ticket_reports') ?? 0);

        return ['info' => $info, 'tickets' => $tickets, 'total' => $info + $tickets];
    }

    /**
     * {@inheritDoc}
     */
    public function recentReports(Scholarship $scholarship, int $limit = 5): array
    {
        // The report queries are correlated to the outer scholarship row, so that row is joined here.
        $info = $this->infoReports()
            ->crossJoin('scholarships')
            ->where('scholarships.id', $scholarship->id)
            ->select(['scholarship_info_reports.field', 'scholarship_info_reports.suggested_value', 'scholarship_info_reports.created_at'])
            ->latest('scholarship_info_reports.created_at')
            ->limit($limit)
            ->get()
            ->map(fn (object $report): array => [
                'kind' => 'Info beasiswa salah',
                'text' => Str::limit((string) $report->suggested_value, 120),
                'at' => (string) $report->created_at,
            ]);

        $tickets = $this->tickets()
            ->crossJoin('scholarships')
            ->where('scholarships.id', $scholarship->id)
            ->select(['support_tickets.subject', 'support_tickets.triage_summary', 'support_tickets.evidence', 'support_tickets.created_at'])
            ->latest('support_tickets.created_at')
            ->limit($limit)
            ->get()
            ->map(function (object $ticket): array {
                $evidence = json_decode((string) $ticket->evidence, true);
                $step = is_array($evidence) && is_string($evidence['step'] ?? null) ? ' (langkah '.$evidence['step'].')' : '';

                return [
                    'kind' => 'Tanya / lapor'.$step,
                    'text' => Str::limit((string) ($ticket->triage_summary ?: $ticket->subject), 120),
                    'at' => (string) $ticket->created_at,
                ];
            });

        return array_values($info->concat($tickets)->sortByDesc('at')->take($limit)->all());
    }

    /**
     * {@inheritDoc}
     */
    public function withReportCounts(Builder $query): Builder
    {
        if ($query->getQuery()->columns === null) {
            $query->select($query->getModel()->getTable().'.*');
        }

        return $query
            ->selectSub($this->infoReports()->selectRaw('count(*)'), 'quality_info_reports')
            ->selectSub($this->tickets()->selectRaw('count(*)'), 'quality_ticket_reports');
    }

    /**
     * {@inheritDoc}
     */
    public function whereQuestioned(Builder $query): Builder
    {
        return $query->where(fn (Builder $query): Builder => $query
            ->whereExists($this->infoReports()->selectRaw('1'))
            ->orWhereExists($this->tickets()->selectRaw('1')));
    }

    /**
     * Lift the team's locks so the AI research may replace the data, and queue tonight's deep research. Berkas the
     * team verified become AI rows again, team stages become AI stages (kept until the research finds new ones).
     */
    private function reopen(Scholarship $scholarship): void
    {
        $updates = [
            'deep_researched_at' => null,
            'deep_research_attempts' => 0,
        ];

        if ($scholarship->eligibility_source === 'admin') {
            $updates['eligibility_source'] = 'ai';
            $updates['eligibility_checked_at'] = null;
        }

        if ($scholarship->funding_source === 'admin') {
            $updates['funding_source'] = 'ai';
        }

        if ($scholarship->research_status === ScholarshipResearchServiceInterface::STATUS_ADMIN) {
            $updates['research_status'] = 'done';
            $updates['research_documents'] = array_map(
                fn (array $document): array => array_merge($document, ['verified' => false]),
                $scholarship->research_documents ?? [],
            );
        }

        if ($scholarship->knowledge_status === ScholarshipKnowledge::Learned) {
            $updates['knowledge_status'] = ScholarshipKnowledge::Info;
            $updates['learned_at'] = null;
        }

        $scholarship->forceFill($updates);
        $scholarship->steps()->update(['source' => ScholarshipStep::SOURCE_AI, 'verified_at' => null]);
    }

    /**
     * Correlated subquery of the info reports that question the outer scholarship's rating.
     */
    private function infoReports(): QueryBuilder
    {
        return DB::table('scholarship_info_reports')
            ->whereColumn('scholarship_info_reports.scholarship_id', 'scholarships.id')
            ->where('scholarship_info_reports.status', '!=', ReportStatus::Rejected->value)
            ->where(fn (QueryBuilder $query): QueryBuilder => $this->sinceRating($query, 'scholarship_info_reports', [ReportStatus::New->value, ReportStatus::InReview->value]));
    }

    /**
     * Correlated subquery of the "Tanya / lapor" tickets that question the outer scholarship's rating.
     */
    private function tickets(): QueryBuilder
    {
        return DB::table('support_tickets')
            ->whereColumn('support_tickets.evidence->scholarship_id', 'scholarships.id')
            ->where('support_tickets.status', '!=', SupportTicketStatus::Closed->value)
            ->where(fn (QueryBuilder $query): QueryBuilder => $query
                ->whereIn('support_tickets.category', self::TICKET_CATEGORIES)
                ->orWhereIn('support_tickets.triage_kind', self::TICKET_KINDS))
            ->where(fn (QueryBuilder $query): QueryBuilder => $this->sinceRating($query, 'support_tickets', [SupportTicketStatus::New->value, SupportTicketStatus::InProgress->value]));
    }

    /**
     * Reports sent after the rating; without an admin rating, reports still open also count.
     *
     * @param  list<string>  $open  Statuses that mean the report is still open.
     */
    private function sinceRating(QueryBuilder $query, string $table, array $open): QueryBuilder
    {
        return $query
            ->whereColumn($table.'.created_at', '>', 'scholarships.quality_rated_at')
            ->orWhere(fn (QueryBuilder $query): QueryBuilder => $query
                ->where(fn (QueryBuilder $query): QueryBuilder => $query
                    ->whereNull('scholarships.quality_source')
                    ->orWhere('scholarships.quality_source', '!=', self::SOURCE_ADMIN))
                ->whereIn($table.'.status', $open));
    }
}
