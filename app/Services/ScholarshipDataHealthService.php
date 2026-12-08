<?php

namespace App\Services;

use App\Contracts\ScholarshipDataHealthServiceInterface;
use App\Enums\ScholarshipStatus;
use App\Models\Scholarship;

/**
 * Measures how complete the scholarship data is (data beasiswa 2026-12-08). Matching only becomes accurate when the
 * eligibility limits are checked, so this is what the team watches while the nightly research fills the database.
 */
class ScholarshipDataHealthService implements ScholarshipDataHealthServiceInterface
{
    /**
     * {@inheritDoc}
     */
    public function missing(Scholarship $scholarship): array
    {
        $missing = [];

        foreach ($this->passes($scholarship) as $key => $ok) {
            if (! $ok) {
                $missing[] = self::CHECKS[$key];
            }
        }

        return $missing;
    }

    /**
     * {@inheritDoc}
     */
    public function percent(Scholarship $scholarship): int
    {
        $passes = $this->passes($scholarship);

        return (int) round(count(array_filter($passes)) / count($passes) * 100);
    }

    /**
     * {@inheritDoc}
     */
    public function summary(): array
    {
        $scholarships = Scholarship::query()
            ->where('status', ScholarshipStatus::Active)
            ->withCount('steps')
            ->get();

        $filled = array_fill_keys(array_keys(self::CHECKS), 0);
        $complete = 0;

        foreach ($scholarships as $scholarship) {
            $passes = $this->passes($scholarship);

            foreach ($passes as $key => $ok) {
                $filled[$key] += $ok ? 1 : 0;
            }

            // "Complete" for matching: everything but the team check.
            $complete += count(array_filter(array_diff_key($passes, ['tim' => true]))) === count($passes) - 1 ? 1 : 0;
        }

        $total = $scholarships->count();
        $checks = [];

        foreach (self::CHECKS as $key => $label) {
            $checks[$key] = [
                'label' => $label,
                'filled' => $filled[$key],
                'percent' => $total === 0 ? 0 : (int) round($filled[$key] / $total * 100),
            ];
        }

        return ['total' => $total, 'checks' => $checks, 'complete' => $complete];
    }

    /**
     * Whether the scholarship passes each check.
     *
     * @return array<string, bool>
     */
    private function passes(Scholarship $scholarship): array
    {
        $steps = $scholarship->getAttribute('steps_count');
        $has_steps = $steps !== null ? (int) $steps > 0 : $scholarship->steps()->exists();

        return [
            'link' => filled($scholarship->link),
            'berkas' => ! blank($scholarship->research_documents),
            'tahapan' => $has_steps || ! blank($scholarship->research_stages),
            'kelayakan' => $scholarship->eligibilityChecked(),
            'jadwal' => $scholarship->closing_date !== null || $scholarship->usual_open_month !== null,
            'benefit' => filled($scholarship->funding_summary) || $scholarship->funding_type !== null || $scholarship->hasKeyBenefits(),
            'tim' => $scholarship->eligibility_source === 'admin',
        ];
    }
}
