<?php

namespace App\Filament\Resources\SiteSettingChanges\Pages;

use App\Contracts\SiteSettingServiceInterface;
use App\Filament\Pages\SiteSettings;
use App\Filament\Resources\SiteSettingChanges\SiteSettingChangeResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page of "Persetujuan dan riwayat", waiting proposals first.
 */
class ListSiteSettingChanges extends ListRecords
{
    protected static string $resource = SiteSettingChangeResource::class;

    /**
     * Page subheading.
     */
    public function getSubheading(): string|Htmlable|null
    {
        $required = app(SiteSettingServiceInterface::class)->approvalsRequired();

        $who = $required === 1 ? '1 penyetuju (sementara hanya ada satu Super Admin/Co-Admin; otomatis jadi 2 begitu ada penyetuju kedua)' : "{$required} orang berbeda";

        return "Perubahan uang berlaku setelah disetujui {$who}. Pengusul tidak bisa menyetujui usulannya sendiri, dan usulan otomatis kedaluwarsa bila nilainya sudah berubah sebelum disetujui.";
    }

    /**
     * Header action back to the settings form.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('settings')
                ->label('Buka Pengaturan Situs')
                ->url(fn (): string => SiteSettings::getUrl())
                ->visible(fn (): bool => SiteSettings::canAccess()),
        ];
    }
}
