<?php

namespace App\Filament\Resources\Scholarships\Tables;

use App\Contracts\ScholarshipResearchServiceInterface;
use App\Enums\EducationLevel;
use App\Enums\FundingType;
use App\Enums\ScholarshipKnowledge;
use App\Enums\ScholarshipStatus;
use App\Filament\Actions\MarkScholarshipLearnedAction;
use App\Models\Scholarship;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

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
            ->columns([
                TextColumn::make('scholarship_name')
                    ->searchable(),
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
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(ScholarshipStatus::options()),
                SelectFilter::make('level')
                    ->label('Jenjang')
                    ->options(EducationLevel::options()),
                SelectFilter::make('sktm_require')
                    ->label('Butuh SKTM')
                    ->options(['1' => 'Ya', '0' => 'Tidak']),
            ])
            ->recordActions([
                EditAction::make(),
                MarkScholarshipLearnedAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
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
}
