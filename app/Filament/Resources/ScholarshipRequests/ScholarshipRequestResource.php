<?php

namespace App\Filament\Resources\ScholarshipRequests;

use App\Enums\ReportStatus;
use App\Filament\Resources\ScholarshipRequests\Pages\ListScholarshipRequests;
use App\Filament\Resources\ScholarshipRequests\Tables\ScholarshipRequestsTable;
use App\Models\ScholarshipRequest;
use App\Support\AdminNewFeature;
use BackedEnum;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Filament resource for ScholarshipRequest ("Permintaan beasiswa", revisi 2026-12-10) at /admin/scholarship-requests.
 *
 * Mentees who searched and did not find a scholarship ask the team to add it ("Beasiswa yang kamu cari tidak ada?").
 * The list shows how many mentees asked for the same name, so the most wanted ones are added first.
 * Access is governed by ScholarshipRequestPolicy (Shield).
 */
class ScholarshipRequestResource extends Resource
{
    protected static ?string $model = ScholarshipRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlassPlus;

    protected static string|UnitEnum|null $navigationGroup = 'Beasiswa';

    protected static ?string $navigationLabel = 'Permintaan beasiswa';

    protected static ?string $modelLabel = 'permintaan beasiswa';

    protected static ?string $pluralModelLabel = 'Permintaan beasiswa';

    protected static ?int $navigationSort = 4;

    /**
     * "Baru" while the menu is new, otherwise the number of requests that wait for a look.
     *
     * @return string|null Badge text, or null to hide it.
     */
    public static function getNavigationBadge(): ?string
    {
        $new = AdminNewFeature::badge('scholarship_requests');

        if ($new !== null) {
            return $new;
        }

        $count = ScholarshipRequest::query()->where('status', ReportStatus::New->value)->count();

        return $count > 0 ? (string) $count : null;
    }

    /**
     * Red while the menu is new (keputusan Farhan 2026-12-09), amber for the waiting count.
     *
     * @return string Filament color name.
     */
    public static function getNavigationBadgeColor(): string
    {
        return AdminNewFeature::isNew('scholarship_requests') ? 'danger' : 'warning';
    }

    /**
     * Build the list table.
     *
     * @param  Table  $table  The table provided by Filament.
     * @return Table The configured table.
     */
    public static function table(Table $table): Table
    {
        return ScholarshipRequestsTable::configure($table);
    }

    /**
     * Get the pages (routes) of this resource.
     *
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListScholarshipRequests::route('/'),
        ];
    }
}
