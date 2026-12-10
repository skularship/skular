<?php

namespace App\Filament\Resources\ScholarshipRequests\Tables;

use App\Contracts\ScholarshipRequestServiceInterface;
use App\Enums\EducationLevel;
use App\Enums\ReportStatus;
use App\Filament\Resources\Scholarships\ScholarshipResource;
use App\Models\ScholarshipRequest;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * List table of Permintaan beasiswa: the name asked for, how many mentees asked for it, jenjang, link, and the review
 * actions (decided for the whole name group at once).
 */
class ScholarshipRequestsTable
{
    /**
     * Add columns, filters and actions to the table.
     *
     * @param  Table  $table  The table to configure.
     * @return Table The configured table.
     */
    public static function configure(Table $table): Table
    {
        $open = array_map(fn (ReportStatus $status): string => $status->value, ReportStatus::openCases());

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['user', 'scholarship'])
                ->addSelect(['demand' => ScholarshipRequest::query()
                    ->from('scholarship_requests as same')
                    ->selectRaw('count(distinct same.user_id)')
                    ->whereColumn('same.name_key', 'scholarship_requests.name_key')
                    ->whereIn('same.status', $open)]))
            ->emptyStateHeading('Belum ada permintaan')
            ->emptyStateDescription('Mentee yang mencari beasiswa dan tidak menemukannya bisa meminta tim menambahkannya. Permintaannya muncul di sini.')
            ->emptyStateIcon('heroicon-o-magnifying-glass-plus')
            ->columns([
                TextColumn::make('name')
                    ->label('Beasiswa yang dicari')
                    ->searchable()
                    ->weight('bold')
                    ->description(fn (ScholarshipRequest $record): ?string => filled($record->search) && $record->search !== $record->name ? 'Dicari: '.$record->search : null)
                    ->wrap(),
                TextColumn::make('demand')
                    ->label('Peminat')
                    ->badge()
                    ->color(fn (mixed $state): string => (int) $state >= 3 ? 'danger' : 'gray')
                    ->suffix(' mentee')
                    ->sortable(),
                TextColumn::make('level')
                    ->label('Jenjang')
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('link')
                    ->label('Tautan')
                    ->url(fn (ScholarshipRequest $record): ?string => $record->link, shouldOpenInNewTab: true)
                    ->limit(30)
                    ->placeholder('—'),
                TextColumn::make('note')
                    ->label('Catatan mentee')
                    ->limit(60)
                    ->wrap()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('scholarship.scholarship_name')
                    ->label('Ditambahkan sebagai')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('user.name')
                    ->label('Peminta')
                    ->placeholder('Akun dihapus')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Dikirim')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(ReportStatus::options())
                    ->default(ReportStatus::New->value),
                SelectFilter::make('level')
                    ->label('Jenjang')
                    ->options(EducationLevel::options()),
            ])
            ->recordActions([
                Action::make('addScholarship')
                    ->label('Tambah beasiswa')
                    ->icon('heroicon-o-plus')
                    ->color('gray')
                    ->url(fn (): string => ScholarshipResource::getUrl('create'), shouldOpenInNewTab: true)
                    ->visible(fn (ScholarshipRequest $record): bool => $record->status->isOpen() && ScholarshipResource::canCreate()),
                ActionGroup::make([
                    self::reviewAction('markInReview', ReportStatus::InReview, 'Tandai ditinjau', 'heroicon-o-eye', 'info'),
                    self::reviewAction('accept', ReportStatus::Accepted, 'Sudah ditambahkan', 'heroicon-o-check-circle', 'success'),
                    self::reviewAction('reject', ReportStatus::Rejected, 'Tolak', 'heroicon-o-x-circle', 'danger'),
                ])->label('Tinjau')->button(),
            ]);
    }

    /**
     * Build one review action that moves the request (and the other open ones with the same name) to a status.
     *
     * @param  string  $name  Action name.
     * @param  ReportStatus  $status  Target status.
     * @param  string  $label  Button label.
     * @param  string  $icon  Heroicon name.
     * @param  string  $color  Filament color.
     * @return Action The configured action.
     */
    private static function reviewAction(string $name, ReportStatus $status, string $label, string $icon, string $color): Action
    {
        $schema = [
            Textarea::make('admin_note')
                ->label('Catatan admin (internal)')
                ->rows(3)
                ->maxLength(1000),
        ];

        if ($status === ReportStatus::Accepted) {
            array_unshift($schema, Select::make('scholarship_id')
                ->label('Beasiswa yang ditambahkan')
                ->relationship('scholarship', 'scholarship_name')
                ->searchable()
                ->preload());
        }

        return Action::make($name)
            ->label($label)
            ->icon($icon)
            ->color($color)
            ->authorize('update')
            ->visible(fn (ScholarshipRequest $record): bool => $record->status->isOpen() && $record->status !== $status)
            ->modalHeading($label)
            ->modalDescription('Berlaku untuk semua permintaan terbuka dengan nama yang sama.')
            ->schema($schema)
            ->action(function (ScholarshipRequest $record, array $data) use ($status): void {
                $admin = Auth::user();

                if (! $admin instanceof User) {
                    return;
                }

                $note = $data['admin_note'] ?? null;
                $scholarship_id = $data['scholarship_id'] ?? null;

                $count = app(ScholarshipRequestServiceInterface::class)->review(
                    $record,
                    $admin,
                    $status,
                    is_string($note) ? $note : null,
                    is_numeric($scholarship_id) ? (int) $scholarship_id : null,
                );

                Notification::make()->success()->title($count.' permintaan ditandai '.$status->getLabel())->send();
            });
    }
}
