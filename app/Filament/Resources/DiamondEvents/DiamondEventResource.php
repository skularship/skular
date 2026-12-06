<?php

namespace App\Filament\Resources\DiamondEvents;

use App\Filament\Resources\DiamondEvents\Pages\CreateDiamondEvent;
use App\Filament\Resources\DiamondEvents\Pages\EditDiamondEvent;
use App\Filament\Resources\DiamondEvents\Pages\ListDiamondEvents;
use App\Filament\Resources\DiamondEvents\Schemas\DiamondEventForm;
use App\Filament\Resources\DiamondEvents\Tables\DiamondEventsTable;
use App\Models\DiamondEvent;
use BackedEnum;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Filament resource for DiamondEvent ("Event Diamond gratis") at /admin/diamond-events.
 *
 * SOP (revisi 2026-12-06 malam, Farhan): the team sets which free Diamond events run, how much each gives, where
 * they show (Daftar, panel Diamond, Mentor AI, Toko, lonceng), when, and an optional total cap. Free Diamond is
 * money, so an event is live only after an approver other than its maker approves it (DiamondEventService).
 * Access is governed by DiamondEventPolicy (Shield).
 */
class DiamondEventResource extends Resource
{
    protected static ?string $model = DiamondEvent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static string|UnitEnum|null $navigationGroup = 'Toko & Diamond';

    protected static ?string $navigationLabel = 'Event Diamond gratis';

    protected static ?string $modelLabel = 'event Diamond';

    protected static ?string $pluralModelLabel = 'Event Diamond gratis';

    protected static ?int $navigationSort = 6;

    protected static ?string $recordTitleAttribute = 'title';

    /**
     * Build the create/edit form.
     *
     * @param  Schema  $schema  The schema provided by Filament.
     * @return Schema The configured form schema.
     */
    public static function form(Schema $schema): Schema
    {
        return DiamondEventForm::configure($schema);
    }

    /**
     * Build the list table.
     *
     * @param  Table  $table  The table provided by Filament.
     * @return Table The configured table.
     */
    public static function table(Table $table): Table
    {
        return DiamondEventsTable::configure($table);
    }

    /**
     * Get the pages (routes) of this resource.
     *
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListDiamondEvents::route('/'),
            'create' => CreateDiamondEvent::route('/create'),
            'edit' => EditDiamondEvent::route('/{record}/edit'),
        ];
    }
}
