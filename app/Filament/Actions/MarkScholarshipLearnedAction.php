<?php

namespace App\Filament\Actions;

use App\Enums\ScholarshipKnowledge;
use App\Models\Scholarship;
use App\Models\ScholarshipStep;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;

/**
 * "Tandai sudah dipelajari": the product team checked (or wrote) the special steps of a scholarship. Every step
 * becomes a team step and the AI analysis never touches the scholarship again. "Kembalikan ke Hanya informasi"
 * is the reverse (steps stay; the AI only runs again when no step exists).
 */
class MarkScholarshipLearnedAction extends Action
{
    /**
     * Build the record action.
     *
     * @param  string|null  $name  Action name.
     * @return static The configured action.
     */
    public static function make(?string $name = 'markScholarshipLearned'): static
    {
        return parent::make($name)
            ->label(fn (Scholarship $record): string => $record->isLearned() ? 'Kembalikan ke Hanya informasi' : 'Tandai sudah dipelajari')
            ->icon(fn (Scholarship $record): string => $record->isLearned() ? 'heroicon-o-arrow-uturn-left' : 'heroicon-o-check-badge')
            ->color(fn (Scholarship $record): string => $record->isLearned() ? 'gray' : 'success')
            ->requiresConfirmation()
            ->modalDescription(fn (Scholarship $record): string => $record->isLearned()
                ? 'Tahapan khusus tetap tersimpan. Beasiswa kembali berlabel Hanya informasi.'
                : 'Pastikan Tahapan khusus sudah kamu cek. Setelah ini AI tidak akan mengubah beasiswa ini lagi.')
            ->authorize('update')
            ->action(function (Scholarship $record): void {
                if ($record->isLearned()) {
                    $record->forceFill(['knowledge_status' => ScholarshipKnowledge::Info, 'learned_at' => null])->save();
                    Notification::make()->title('Dikembalikan ke Hanya informasi')->success()->send();

                    return;
                }

                DB::transaction(function () use ($record): void {
                    $record->steps()->update(['source' => ScholarshipStep::SOURCE_TEAM]);
                    $record->forceFill(['knowledge_status' => ScholarshipKnowledge::Learned, 'learned_at' => CarbonImmutable::now()])->save();
                });

                Notification::make()->title('Beasiswa ditandai sudah dipelajari')->success()->send();
            });
    }
}
