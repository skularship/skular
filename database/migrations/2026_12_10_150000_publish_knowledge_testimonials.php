<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Keputusan Farhan 2026-12-05: the BU 2026 testimonials are confirmed (category A passed) and the owners gave
 * permission, so they go live with a censored name ("Tegar S." becomes "Te*** S.").
 *
 * Data-only, only the rows that came from the knowledge form (source "Form testimoni BU 2026 (...)"). Category A is
 * labelled "Awardee BU 2026"; B and C keep their own labels and never claim a pass. C01 and C02 are high school students
 * who may be under 18 (knowledge doc: parental consent needed), so they stay switched off until the team confirms it in
 * Filament (Testimoni). Running it again changes nothing: an already censored name is left as it is.
 */
return new class extends Migration
{
    /**
     * Censor the names, relabel the awardees and switch the rows on.
     */
    public function up(): void
    {
        $rows = DB::table('testimonials')->where('source', 'like', 'Form testimoni BU 2026 (%')->get(['id', 'name', 'context', 'source']);

        foreach ($rows as $row) {
            preg_match('/\(([ABC]\d{2})\)/', (string) $row->source, $match);
            $key = $match[1] ?? '';
            $context = (string) $row->context;

            if (str_starts_with($key, 'A')) {
                $context = (string) preg_replace('/^Mentee BU 2026/u', 'Awardee BU 2026', $context);
            }

            $minor = in_array($key, ['C01', 'C02'], true);

            DB::table('testimonials')->where('id', $row->id)->update([
                'name' => $this->censor((string) $row->name),
                'context' => $context,
                'has_permission' => ! $minor,
                'is_active' => ! $minor,
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Data-only migration: the rows stay as they are on rollback (the team may have edited them since).
     */
    public function down(): void {}

    /**
     * "Tegar S." → "Te*** S.", "M. I." → "M*** I."; a name that already holds "***" is kept.
     */
    private function censor(string $name): string
    {
        if (str_contains($name, '***')) {
            return $name;
        }

        $parts = preg_split('/\s+/u', trim($name)) ?: [];
        $first = rtrim((string) array_shift($parts), '.');
        $visible = mb_strlen($first) <= 2 ? mb_substr($first, 0, 1) : mb_substr($first, 0, 2);

        return trim($visible.'***'.($parts === [] ? '' : ' '.implode(' ', $parts)));
    }
};
