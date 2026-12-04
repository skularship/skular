<?php

namespace App\Filament\Actions;

use App\Contracts\ScholarshipAnalysisServiceInterface;
use App\Models\Scholarship;
use App\Models\ScholarshipStep;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;

/**
 * "Susun ulang dengan AI": removes the unchecked AI steps of a "Hanya informasi" scholarship and runs the analysis
 * again right away. Team steps are never removed, and a "Sudah dipelajari" scholarship hides the action.
 */
class AnalyzeScholarshipAction extends Action
{
    /**
     * Build the record action.
     *
     * @param  string|null  $name  Action name.
     * @return static The configured action.
     */
    public static function make(?string $name = 'analyzeScholarship'): static
    {
        return parent::make($name)
            ->label('Susun tahapan dengan AI')
            ->icon('heroicon-o-sparkles')
            ->color('info')
            ->visible(fn (Scholarship $record): bool => ! $record->isLearned()
                && ! $record->steps()->where('source', ScholarshipStep::SOURCE_TEAM)->exists())
            ->requiresConfirmation()
            ->modalDescription('Tahapan dari AI yang belum dicek akan disusun ulang dari info terbaru. Butuh sekitar 30 detik.')
            ->authorize('update')
            ->action(function (Scholarship $record, ScholarshipAnalysisServiceInterface $analysis): void {
                DB::transaction(function () use ($record): void {
                    $record->steps()->where('source', ScholarshipStep::SOURCE_AI)->delete();
                    $record->forceFill(['analysis_status' => null, 'analyzed_at' => null])->saveQuietly();
                });

                $done = $analysis->analyze($record->refresh());

                $done
                    ? Notification::make()->title('Tahapan khusus sudah disusun AI')->body('Cek di tab Tahapan khusus.')->success()->send()
                    : Notification::make()->title('AI belum berhasil menyusun tahapan')->body('Coba lagi sebentar lagi, atau tulis tahapannya langsung.')->warning()->send();
            });
    }
}
