<?php

use App\Models\ChecklistItem;
use App\Models\ScholarshipApplication;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

/**
 * Keputusan Farhan 2026-12-10: Beasiswa Unggulan does not ask for a CV and the recommendation letter is required. The
 * curated entry's `document_rules` fix the scholarship checklist; mentees who already saved the checklist get the letter
 * added, and only an untouched CV row (not ticked, nothing attached, no place chosen) is taken off. Ticked rows stay.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Artisan::call('scholarships:apply-curated', ['--apply' => true, '--only' => ['beasiswa-unggulan']]);

        ScholarshipApplication::query()
            ->whereNotNull('documents_confirmed_at')
            ->whereHas('scholarship', fn ($query) => $query->whereRaw('LOWER(TRIM(scholarship_name)) = ?', ['beasiswa unggulan']))
            ->with('checklistItems')
            ->chunkById(200, function ($applications): void {
                foreach ($applications as $application) {
                    $items = $application->checklistItems;

                    $items
                        ->filter(fn (ChecklistItem $item): bool => preg_match('/\bcv\b|curriculum vitae|daftar riwayat hidup/iu', $item->label) === 1
                            && ! $item->is_done && $item->vault_document_id === null && $item->kept_in === null)
                        ->each(fn (ChecklistItem $item) => $item->delete());

                    if (! $items->contains(fn (ChecklistItem $item): bool => mb_strtolower(trim($item->label)) === 'surat rekomendasi')) {
                        $application->checklistItems()->create([
                            'label' => 'Surat rekomendasi',
                            'is_done' => false,
                            'position' => (int) $items->max('position') + 1,
                        ]);
                    }
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Team data; the team edits it in the admin.
    }
};
