<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Users\UserResource;
use App\Models\JourneyAiDraft;
use App\Models\JourneyAnswer;
use App\Models\JourneyExperience;
use App\Models\ScholarshipApplication;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

/**
 * "Progres Daftar" (revisi 2026-12-05): how far mentees got on the Daftar path, step by step (an experience
 * written, enough experiences for Jagoan, jagoan picked, benang merah written, a full essay drafted with AI, a
 * free-canvas essay marked finished). Counts of mentees only; no mentee text is shown here.
 */
class JourneyProgress extends StatsOverviewWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Progres Daftar mentee';

    protected ?string $description = 'Berapa mentee yang sudah sampai di tiap langkah. Langkah dengan angka turun tajam = tempat mentee paling sering berhenti.';

    /**
     * Only admins who may list mentees see behaviour numbers.
     */
    public static function canView(): bool
    {
        return UserResource::canViewAny();
    }

    /**
     * Build the step counts from real database rows.
     *
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $min = max(1, (int) config('journey.min_experiences', 5));
        $complete = fn (): Builder => JourneyExperience::query()
            ->whereNotNull('situation')->where('situation', '!=', '')
            ->whereNotNull('task')->where('task', '!=', '')
            ->whereNotNull('action')->where('action', '!=', '');

        $with_one = $complete()->distinct()->count('user_id');
        $with_min = $complete()->select('user_id')->groupBy('user_id')->havingRaw('COUNT(*) >= ?', [$min])->toBase()->getCountForPagination();
        $with_champion = JourneyExperience::query()->where('is_champion', true)->distinct()->count('user_id');
        $with_thread = JourneyAnswer::query()->where('question_key', 'benang_merah')->where('body', '!=', '')->distinct()->count('user_id');
        $full_drafts = JourneyAiDraft::query()->where('subject_type', 'essay')->where('subject_key', 'like', '%.full')->distinct()->count('user_id');
        $canvas_done = ScholarshipApplication::query()->whereNotNull('essay_canvas_done_at')->distinct()->count('user_id');

        return [
            Stat::make('Menulis 1 pengalaman', $with_one)->description('Situasi, Tugas, Aksi terisi')->descriptionIcon('heroicon-m-pencil-square')->color('primary'),
            Stat::make("Punya {$min} pengalaman", $with_min)->description('Siap pilih jagoan')->descriptionIcon('heroicon-m-rectangle-stack')->color('info'),
            Stat::make('Sudah pilih jagoan', $with_champion)->description('Langkah 1 hampir beres')->descriptionIcon('heroicon-m-star')->color('warning'),
            Stat::make('Benang merah ditulis', $with_thread)->description('Syarat Isi dengan AI')->descriptionIcon('heroicon-m-link')->color('success'),
            Stat::make('Draf esai utuh dari AI', $full_drafts)->description('Mentee yang memakai Isi dengan AI')->descriptionIcon('heroicon-m-sparkles')->color('gray'),
            Stat::make('Esai kanvas selesai', $canvas_done)->description('Ditandai "Esaiku selesai"')->descriptionIcon('heroicon-m-check-badge')->color('success'),
        ];
    }
}
