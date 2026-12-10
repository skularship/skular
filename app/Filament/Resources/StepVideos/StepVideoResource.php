<?php

namespace App\Filament\Resources\StepVideos;

use App\Filament\Resources\StepVideos\Pages\CreateStepVideo;
use App\Filament\Resources\StepVideos\Pages\EditStepVideo;
use App\Filament\Resources\StepVideos\Pages\ListStepVideos;
use App\Filament\Resources\StepVideos\Schemas\StepVideoForm;
use App\Filament\Resources\StepVideos\Tables\StepVideosTable;
use App\Models\StepVideo;
use App\Support\AdminNewFeature;
use BackedEnum;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Filament resource "Video langkah & Kelas" (keputusan Farhan 2026-12-09): YouTube/Drive learning videos shown inside
 * a Daftar step, grouped into classes (e.g. "Kelas esai") and optionally Pro only. Access: StepVideoPolicy (Shield).
 */
class StepVideoResource extends Resource
{
    protected static ?string $model = StepVideo::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPlayCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Lonceng & Event';

    protected static ?string $navigationLabel = 'Video langkah & Kelas';

    protected static ?string $modelLabel = 'video';

    protected static ?string $pluralModelLabel = 'Video langkah & Kelas';

    protected static ?string $recordTitleAttribute = 'title';

    /**
     * Red "Baru" marker while the menu is new.
     */
    public static function getNavigationBadge(): ?string
    {
        return AdminNewFeature::badge('step_videos');
    }

    /**
     * Color of the navigation badge.
     */
    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    /**
     * Build the create/edit form.
     */
    public static function form(Schema $schema): Schema
    {
        return StepVideoForm::configure($schema);
    }

    /**
     * Build the list table.
     */
    public static function table(Table $table): Table
    {
        return StepVideosTable::configure($table);
    }

    /**
     * Pages of the resource.
     *
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListStepVideos::route('/'),
            'create' => CreateStepVideo::route('/create'),
            'edit' => EditStepVideo::route('/{record}/edit'),
        ];
    }
}
