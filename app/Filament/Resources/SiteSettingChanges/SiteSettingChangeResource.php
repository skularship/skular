<?php

namespace App\Filament\Resources\SiteSettingChanges;

use App\Contracts\SiteSettingServiceInterface;
use App\Filament\Resources\SiteSettingChanges\Pages\ListSiteSettingChanges;
use App\Filament\Resources\SiteSettingChanges\Tables\SiteSettingChangesTable;
use App\Models\SiteSettingChange;
use BackedEnum;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Filament resource "Persetujuan dan riwayat" at /admin/site-setting-changes (revisi 2026-12-05).
 *
 * Every change of Pengaturan Situs with before and after. Money proposals wait here for the double approval
 * (approve, reject with a note, or withdraw by the proposer); applied changes can be put back. Rows are only
 * written by SiteSettingService and never edited or deleted. Access: SiteSettingChangePolicy (Shield).
 */
class SiteSettingChangeResource extends Resource
{
    protected static ?string $model = SiteSettingChange::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan Situs';

    protected static ?string $navigationLabel = 'Persetujuan dan riwayat';

    protected static ?string $modelLabel = 'perubahan pengaturan';

    protected static ?string $pluralModelLabel = 'Persetujuan dan riwayat';

    protected static ?int $navigationSort = 2;

    /**
     * Proposals waiting for approval on the menu badge.
     */
    public static function getNavigationBadge(): ?string
    {
        $pending = app(SiteSettingServiceInterface::class)->pendingCount();

        return $pending > 0 ? (string) $pending : null;
    }

    /**
     * Badge color: waiting proposals need attention.
     */
    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    /**
     * Build the list table.
     *
     * @param  Table  $table  The table provided by Filament.
     * @return Table The configured table.
     */
    public static function table(Table $table): Table
    {
        return SiteSettingChangesTable::configure($table);
    }

    /**
     * Changes only come from Pengaturan Situs.
     */
    public static function canCreate(): bool
    {
        return false;
    }

    /**
     * Get the pages (routes) of this resource.
     *
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListSiteSettingChanges::route('/'),
        ];
    }
}
