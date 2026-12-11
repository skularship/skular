<?php

namespace App\Filament\Resources\Scholarships\Pages;

use App\Contracts\CuratedScholarshipServiceInterface;
use App\Filament\Resources\Scholarships\ScholarshipResource;
use App\Filament\Widgets\ScholarshipDataHealth;
use App\Support\AdminNewFeature;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * List page of the Beasiswa resource (ScholarshipResource), with "Unduh antrean Tugas 2": every scholarship row, most
 * chosen first, and whether the curated data (curated.json) already covers it (Gelombang 2, keputusan Farhan 2026-12-10).
 */
class ListScholarships extends ListRecords
{
    protected static string $resource = ScholarshipResource::class;

    /**
     * Kesehatan data beasiswa (2026-12-08) above the list.
     *
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [ScholarshipDataHealth::class];
    }

    /**
     * Header actions: download the Tugas 2 queue, create.
     *
     * @return array<int, Action|CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('reviewQueue')
                ->label('Unduh antrean Tugas 2')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->badge(AdminNewFeature::badge('scholarship_review_queue'))
                ->badgeColor('danger')
                ->tooltip('CSV semua beasiswa (paling banyak dipilih dulu) dan apakah datanya sudah dikurasi tim.')
                ->authorize('viewAny')
                ->action(fn (): StreamedResponse => $this->downloadReviewQueue()),
            CreateAction::make(),
        ];
    }

    /**
     * Stream the Tugas 2 queue as a CSV file.
     */
    private function downloadReviewQueue(): StreamedResponse
    {
        $rows = app(CuratedScholarshipServiceInterface::class)->reviewQueue();

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fputcsv($out, ['id', 'nama', 'jenjang', 'status', 'dipilih', 'rating', 'sumber_rating', 'tautan_resmi', 'kurasi', 'slug_kurasi']);

            foreach ($rows as $row) {
                fputcsv($out, [
                    $row['id'],
                    $row['name'],
                    $row['level'],
                    $row['status'],
                    $row['chosen'],
                    $row['quality'],
                    $row['quality_source'],
                    $row['link'],
                    match ($row['coverage']) {
                        'curated' => 'Sudah dikurasi',
                        'similar' => 'Mirip data kurasi, cek manual',
                        default => 'Belum (Tugas 2)',
                    },
                    implode(' ', $row['slugs']),
                ]);
            }

            fclose($out);
        }, 'antrean-tugas-2-beasiswa-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }
}
