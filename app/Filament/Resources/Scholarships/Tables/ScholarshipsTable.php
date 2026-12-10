<?php

namespace App\Filament\Resources\Scholarships\Tables;

use App\Contracts\ScholarshipDataHealthServiceInterface;
use App\Contracts\ScholarshipQualityServiceInterface;
use App\Contracts\ScholarshipResearchServiceInterface;
use App\Enums\EducationLevel;
use App\Enums\FundingType;
use App\Enums\ScholarshipKnowledge;
use App\Enums\ScholarshipStatus;
use App\Filament\Actions\MarkScholarshipLearnedAction;
use App\Filament\Actions\RateScholarshipQualityAction;
use App\Models\Scholarship;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * List table of the Beasiswa resource (columns, filters and actions).
 */
class ScholarshipsTable
{
    /**
     * Add columns, filters and actions to the table.
     *
     * @param  Table  $table  The table to configure.
     * @return Table The configured table.
     */
    public static function configure(Table $table): Table
    {
        return $table
            // Kelengkapan data reads the number of written stages per row without one query each; Rating data reads the
            // mentee reports since the rating the same way.
            ->modifyQueryUsing(fn (Builder $query): Builder => app(ScholarshipQualityServiceInterface::class)->withReportCounts($query->withCount('steps')))
            ->columns([
                TextColumn::make('scholarship_name')
                    ->searchable()
                    // Keputusan Farhan 2026-12-08: a row that repeats another one is hidden from mentees.
                    ->description(fn (Scholarship $record): ?string => $record->duplicate_of_id !== null
                        ? 'Duplikat dari #'.$record->duplicate_of_id.', disembunyikan dari mentee'
                        : null),
                // Rating kualitas data (keputusan Farhan 2026-12-10): stars, who rated, and "!" for mentee reports since.
                TextColumn::make('quality_rating')
                    ->label('Rating data')
                    ->state(fn (Scholarship $record): string => $record->quality_rating === null
                        ? 'Belum dirating'
                        : str_repeat('★', $record->quality_rating).str_repeat('☆', ScholarshipQualityServiceInterface::TOP_RATING - $record->quality_rating))
                    ->badge()
                    ->color(fn (Scholarship $record): string => match (true) {
                        self::reportCount($record) > 0 => 'warning',
                        $record->quality_rating === null => 'gray',
                        $record->quality_rating >= Scholarship::QUALITY_LOCK_MIN => 'success',
                        default => 'danger',
                    })
                    ->icon(fn (Scholarship $record): ?string => self::reportCount($record) > 0 ? 'heroicon-s-exclamation-triangle' : null)
                    ->description(fn (Scholarship $record): string => self::qualityLine($record))
                    ->tooltip(fn (Scholarship $record): ?string => $record->quality_note)
                    ->sortable(),
                TextColumn::make('knowledge_status')
                    ->label('Tahap')
                    ->badge()
                    ->description(fn (Scholarship $record): ?string => match (true) {
                        $record->isLearned() => null,
                        $record->analysis_status === 'processing' => 'AI sedang menyusun',
                        $record->analysis_status === 'failed' => 'AI gagal, coba lagi',
                        $record->analysis_status === 'done' => 'Tahapan AI, perlu dicek',
                        default => 'Menunggu dipilih mentee',
                    }),
                // Revisi 2026-12-05: who wrote the berkas checklist; "Coming soon" needs the team.
                TextColumn::make('research_status')
                    ->label('Checklist berkas')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        ScholarshipResearchServiceInterface::STATUS_ADMIN => 'Disusun tim',
                        ScholarshipResearchServiceInterface::STATUS_UNVERIFIED => 'Belum ketemu, perlu disusun',
                        'done' => 'AI (bersumber)',
                        'processing' => 'AI sedang riset',
                        'failed' => 'AI gagal',
                        default => 'Belum diriset',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        ScholarshipResearchServiceInterface::STATUS_UNVERIFIED, 'failed' => 'danger',
                        ScholarshipResearchServiceInterface::STATUS_ADMIN, 'done' => 'success',
                        default => 'gray',
                    })
                    ->placeholder('Belum diriset')
                    ->toggleable(),
                // Data beasiswa 2026-12-08: completeness for matching, what is missing on hover.
                TextColumn::make('eligibility_checked_at')
                    ->label('Kelengkapan data')
                    ->badge()
                    ->state(fn (Scholarship $record): string => app(ScholarshipDataHealthServiceInterface::class)->percent($record).'%')
                    ->color(fn (Scholarship $record): string => match (true) {
                        app(ScholarshipDataHealthServiceInterface::class)->percent($record) >= 85 => 'success',
                        $record->eligibilityChecked() => 'warning',
                        default => 'danger',
                    })
                    ->description(fn (Scholarship $record): ?string => ($missing = app(ScholarshipDataHealthServiceInterface::class)->missing($record)) === []
                        ? null
                        : 'Kurang: '.implode(', ', $missing))
                    ->toggleable(),
                TextColumn::make('funding_type')
                    ->label('Pendanaan')
                    ->badge()
                    ->description(fn (Scholarship $record): ?string => $record->funding_summary)
                    ->toggleable(),
                TextColumn::make('requirement_count')
                    ->label('Syarat')
                    ->numeric()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('applications_count')
                    ->label('Dipilih')
                    ->counts('applications')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('institution')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('level')
                    ->badge()
                    ->searchable(),
                TextColumn::make('location')
                    ->searchable()
                    ->hiddenFrom('md'),
                TextColumn::make('scope')
                    ->badge()
                    ->searchable()
                    ->hiddenFrom('md'),
                IconColumn::make('sktm_require')
                    ->boolean()
                    ->hiddenFrom('lg'),
                TextColumn::make('minimum_value')
                    ->numeric()
                    ->sortable()
                    ->hiddenFrom('md'),
                TextColumn::make('maximum_age')
                    ->numeric()
                    ->sortable()
                    ->hiddenFrom('lg'),
                TextColumn::make('opening_date')
                    ->date()
                    ->sortable()
                    ->hiddenFrom('lg'),
                TextColumn::make('closing_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('estimated_quota')
                    ->numeric()
                    ->sortable()
                    ->hiddenFrom('lg'),
                TextColumn::make('link')
                    ->searchable()
                    ->hiddenFrom('xl'),
                TextColumn::make('verification_date')
                    ->date()
                    ->sortable()
                    ->hiddenFrom('lg'),
                TextColumn::make('status')
                    ->badge()
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('cluster.name')
                    ->searchable()
                    ->hiddenFrom('xl'),
            ])
            ->stackedOnMobile()
            ->filters([
                SelectFilter::make('knowledge_status')
                    ->label('Tahap')
                    ->options(ScholarshipKnowledge::options()),
                SelectFilter::make('funding_type')
                    ->label('Pendanaan')
                    ->options(FundingType::options()),
                SelectFilter::make('research_status')
                    ->label('Checklist berkas')
                    ->options([
                        ScholarshipResearchServiceInterface::STATUS_UNVERIFIED => 'Belum ketemu, perlu disusun',
                        ScholarshipResearchServiceInterface::STATUS_ADMIN => 'Disusun tim',
                        'done' => 'AI (bersumber)',
                        'failed' => 'AI gagal',
                    ]),
                Filter::make('eligibility_unchecked')
                    ->label('Syarat kelayakan belum dicek')
                    ->query(fn (Builder $query): Builder => $query->whereNull('eligibility_checked_at')),
                Filter::make('eligibility_ai')
                    ->label('Syarat dari AI, belum dicek tim')
                    ->query(fn (Builder $query): Builder => $query->where('eligibility_source', 'ai')),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(ScholarshipStatus::options()),
                SelectFilter::make('level')
                    ->label('Jenjang')
                    ->options(EducationLevel::options()),
                SelectFilter::make('sktm_require')
                    ->label('Butuh SKTM')
                    ->options(['1' => 'Ya', '0' => 'Tidak']),
                Filter::make('duplicates')
                    ->label('Duplikat (disembunyikan)')
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('duplicate_of_id')),
                SelectFilter::make('quality')
                    ->label('Rating data')
                    ->options([
                        'unrated' => 'Belum dirating (perlu disusun dari sumber resmi)',
                        'top' => '5, lulus QC Admin Product',
                        'locked' => '3-5 dari admin (dikunci dari AI)',
                        'reopened' => '1-2 dari admin (AI riset ulang)',
                        'curated' => 'Otomatis dari kurasi',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'unrated' => $query->whereNull('quality_rating'),
                        'top' => $query->where('quality_rating', ScholarshipQualityServiceInterface::TOP_RATING),
                        'locked' => $query->where('quality_source', ScholarshipQualityServiceInterface::SOURCE_ADMIN)->where('quality_rating', '>=', Scholarship::QUALITY_LOCK_MIN),
                        'reopened' => $query->where('quality_source', ScholarshipQualityServiceInterface::SOURCE_ADMIN)->where('quality_rating', '<', Scholarship::QUALITY_LOCK_MIN),
                        'curated' => $query->where('quality_source', ScholarshipQualityServiceInterface::SOURCE_CURATED),
                        default => $query,
                    }),
                Filter::make('quality_questioned')
                    ->label('Rating dipertanyakan (ada laporan mentee)')
                    ->query(fn (Builder $query): Builder => app(ScholarshipQualityServiceInterface::class)->whereQuestioned($query)),
            ])
            ->recordActions([
                EditAction::make(),
                RateScholarshipQualityAction::make(),
                MarkScholarshipLearnedAction::make(),
                // The nightly `scholarships:dedupe` never marks this row again.
                Action::make('not_duplicate')
                    ->label('Bukan duplikat')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->visible(fn (Scholarship $record): bool => $record->duplicate_of_id !== null)
                    ->requiresConfirmation()
                    ->action(function (Scholarship $record): void {
                        $record->forceFill(['duplicate_of_id' => null, 'not_duplicate' => true])->save();

                        Notification::make()->title('Beasiswa tampil lagi untuk mentee')->success()->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // Data beasiswa 2026-12-08: a few right now; the nightly `scholarships:research` does the rest.
                    BulkAction::make('research')
                        ->label('Riset ulang dengan AI (maks 3)')
                        ->icon('heroicon-o-sparkles')
                        ->requiresConfirmation()
                        ->modalDescription('AI membaca ulang situs resmi lalu mengisi berkas, tahapan, syarat kelayakan, dan jadwal. Syarat yang sudah dicek tim dan beasiswa berrating admin 3 ke atas tidak diubah. Maks 3 beasiswa sekali jalan, sisanya diriset otomatis tiap malam.')
                        ->action(function (Collection $records): void {
                            $research = app(ScholarshipResearchServiceInterface::class);
                            $done = 0;

                            foreach ($records->take(3) as $record) {
                                if ($record instanceof Scholarship && $research->research($record, force: true)) {
                                    $done++;
                                }
                            }

                            Notification::make()
                                ->title("{$done} beasiswa selesai diriset")
                                ->body($records->count() > 3 ? 'Sisanya akan diriset otomatis malam ini.' : null)
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Belum ada beasiswa')
            ->emptyStateDescription('Tambahkan beasiswa pertama agar mentee bisa mulai mencocokkan profil dan menyiapkan pendaftaran.')
            ->emptyStateIcon('heroicon-o-academic-cap')
            ->emptyStateActions([
                CreateAction::make()->label('Tambah beasiswa'),
            ]);
    }

    /**
     * Mentee reports about the row's information or steps since its rating (counted by the table query).
     */
    private static function reportCount(Scholarship $record): int
    {
        return (int) $record->getAttribute('quality_info_reports') + (int) $record->getAttribute('quality_ticket_reports');
    }

    /**
     * Second line of the Rating data column: who rated, and the reports that question it.
     */
    private static function qualityLine(Scholarship $record): string
    {
        $reports = self::reportCount($record);
        $who = match (true) {
            $record->quality_rating === null => 'Perlu disusun dari sumber resmi',
            $record->qualityLocked() => 'Admin, dikunci dari AI',
            $record->qualityReopened() => $record->researched_at !== null && $record->quality_rated_at !== null && $record->researched_at->gt($record->quality_rated_at)
                ? 'Sudah diriset ulang AI, cek lagi'
                : 'Admin, AI riset ulang malam ini',
            default => 'Otomatis dari kurasi',
        };

        if ($reports === 0) {
            return $who;
        }

        return '! '.$reports.' laporan '.($record->quality_rating === null ? 'mentee' : 'sejak rating, dipertanyakan').' · '.$who;
    }
}
