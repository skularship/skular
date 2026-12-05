<?php

namespace App\Filament\Resources\LandingAnnouncements;

use App\Filament\Resources\LandingAnnouncements\Pages\CreateLandingAnnouncement;
use App\Filament\Resources\LandingAnnouncements\Pages\EditLandingAnnouncement;
use App\Filament\Resources\LandingAnnouncements\Pages\ListLandingAnnouncements;
use App\Filament\Resources\LandingAnnouncements\Schemas\LandingAnnouncementForm;
use App\Filament\Resources\LandingAnnouncements\Tables\LandingAnnouncementsTable;
use App\Models\LandingAnnouncement;
use BackedEnum;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Filament resource for LandingAnnouncement ("Pengumuman landing") at /admin/landing-announcements.
 *
 * SOP: the marketing/product team writes the short rotating messages in the bar at the very top of the
 * landing page (promo, new feature, live class), with an optional link and time window. No developer needed.
 * Access is governed by the matching Shield policy in app/Policies.
 */
class LandingAnnouncementResource extends Resource
{
    protected static ?string $model = LandingAnnouncement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|UnitEnum|null $navigationGroup = 'Landing & Bantuan';

    protected static ?string $navigationLabel = 'Pengumuman landing';

    protected static ?string $modelLabel = 'pengumuman';

    protected static ?string $pluralModelLabel = 'Pengumuman landing';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'message';

    /**
     * Build the create/edit form.
     *
     * @param  Schema  $schema  The schema provided by Filament.
     * @return Schema The configured form schema.
     */
    public static function form(Schema $schema): Schema
    {
        return LandingAnnouncementForm::configure($schema);
    }

    /**
     * Build the list table.
     *
     * @param  Table  $table  The table provided by Filament.
     * @return Table The configured table.
     */
    public static function table(Table $table): Table
    {
        return LandingAnnouncementsTable::configure($table);
    }

    /**
     * Get the pages (routes) of this resource.
     *
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListLandingAnnouncements::route('/'),
            'create' => CreateLandingAnnouncement::route('/create'),
            'edit' => EditLandingAnnouncement::route('/{record}/edit'),
        ];
    }
}
