<?php

namespace App\Filament\Resources\Scholarships\Pages;

use App\Filament\Actions\AnalyzeScholarshipAction;
use App\Filament\Actions\FetchScholarshipLogoAction;
use App\Filament\Actions\MarkScholarshipLearnedAction;
use App\Filament\Actions\RateScholarshipQualityAction;
use App\Filament\Resources\Scholarships\ScholarshipResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

/**
 * Edit page of the Beasiswa resource (ScholarshipResource).
 */
class EditScholarship extends EditRecord
{
    protected static string $resource = ScholarshipResource::class;

    /**
     * Header actions: mark as learned, let the AI draft the steps, take the logo from the official site, delete (refused when mentees picked it).
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            RateScholarshipQualityAction::make(),
            MarkScholarshipLearnedAction::make(),
            AnalyzeScholarshipAction::make(),
            FetchScholarshipLogoAction::make(),
            DeleteAction::make()
                ->failureNotificationTitle('Beasiswa tidak bisa dihapus karena sudah dipilih mentee. Ubah statusnya menjadi ditutup.'),
        ];
    }
}
