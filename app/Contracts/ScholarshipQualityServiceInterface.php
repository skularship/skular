<?php

namespace App\Contracts;

use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * Rating kualitas data beasiswa (revisi 2026-12-10, keputusan Farhan): a 1-5 rating of how trustworthy a scholarship's
 * data is. The curation gives an automatic rating from its confidence; admins rate after checking, and only Admin
 * Product (or Super Admin) gives the top rating after their own QC. An admin rating of 3 or more locks the data from
 * the AI research, the AI analysis and the curated installer; 1-2 opens it so the AI researches it again. Mentee
 * reports about the scholarship's information or steps after the rating put a warning (!) on it.
 */
interface ScholarshipQualityServiceInterface
{
    /**
     * Rating given automatically from the curated data file.
     */
    public const SOURCE_CURATED = 'curated';

    /**
     * Rating given by an admin after checking the data.
     */
    public const SOURCE_ADMIN = 'admin';

    /**
     * Top rating, only given by Admin Product (or Super Admin) after their own QC.
     */
    public const TOP_RATING = 5;

    /**
     * Rating per curation confidence (`confidence` in curated.json).
     *
     * @var array<string, int>
     */
    public const CURATED_RATINGS = ['tinggi' => 4, 'sedang' => 3, 'rendah' => 2];

    /**
     * Short label of each rating, for the admin.
     *
     * @var array<int, string>
     */
    public const LABELS = [
        5 => 'Lulus QC Admin Product',
        4 => 'Bagus',
        3 => 'Cukup',
        2 => 'Kurang, riset ulang AI',
        1 => 'Buruk, riset ulang AI',
    ];

    /**
     * Whether the admin may give this rating (5 only for Admin Product and Super Admin).
     */
    public function canRate(User $user, int $rating): bool;

    /**
     * Store an admin rating and log it. 3 or more locks the data from the AI; 1-2 unlocks what the team had locked
     * (eligibility, funding, berkas, stages become AI data again, "Sudah dipelajari" is lifted) and queues the
     * scholarship for tonight's deep research. Mentee checklists and applications are never touched.
     *
     * @param  string|null  $note  Why; required for 1-2.
     * @return Scholarship The refreshed scholarship.
     *
     * @throws AuthorizationException When the admin may not give this rating.
     * @throws ValidationException When the rating is outside 1-5 or a low rating has no note.
     */
    public function rate(Scholarship $scholarship, User $user, int $rating, ?string $note = null): Scholarship;

    /**
     * Store the automatic rating of a curated entry from its confidence. A rating an admin gave is never replaced, and
     * the same curated rating is not logged twice.
     *
     * @param  string|null  $confidence  tinggi | sedang | rendah (anything else = sedang).
     * @return bool Whether the rating was written.
     */
    public function rateFromCuration(Scholarship $scholarship, ?string $confidence): bool;

    /**
     * Mentee reports about the scholarship's information or steps that question its rating: "Info beasiswa salah"
     * reports (not rejected) and "Tanya / lapor" tickets about the scholarship (info or confusing step, not closed)
     * sent after the rating. Without an admin rating, reports still open also count.
     *
     * @return array{info: int, tickets: int, total: int}
     */
    public function reportsSince(Scholarship $scholarship): array;

    /**
     * The newest of those reports, for the rating form.
     *
     * @return list<array{kind: string, text: string, at: string}>
     */
    public function recentReports(Scholarship $scholarship, int $limit = 5): array;

    /**
     * Add `quality_info_reports` and `quality_ticket_reports` counts (same rules as reportsSince) to a scholarship
     * query, for the admin table.
     *
     * @param  Builder<Scholarship>  $query
     * @return Builder<Scholarship>
     */
    public function withReportCounts(Builder $query): Builder;

    /**
     * Keep only scholarships with at least one such report (rating dipertanyakan).
     *
     * @param  Builder<Scholarship>  $query
     * @return Builder<Scholarship>
     */
    public function whereQuestioned(Builder $query): Builder;
}
