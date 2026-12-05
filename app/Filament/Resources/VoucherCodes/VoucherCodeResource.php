<?php

namespace App\Filament\Resources\VoucherCodes;

use App\Filament\Resources\VoucherCodes\Pages\CreateVoucherCode;
use App\Filament\Resources\VoucherCodes\Pages\EditVoucherCode;
use App\Filament\Resources\VoucherCodes\Pages\ListVoucherCodes;
use App\Filament\Resources\VoucherCodes\Schemas\VoucherCodeForm;
use App\Filament\Resources\VoucherCodes\Tables\VoucherCodesTable;
use App\Models\VoucherCode;
use BackedEnum;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Filament resource for VoucherCode ("Voucher") at /admin/voucher-codes (revisi 2026-12-06).
 *
 * The team publishes codes mentees claim on the Toko page (one claim per account). The discount is clamped to
 * config('voucher.min_percent'..'max_percent'); gacha vouchers are not made here. Access: VoucherCodePolicy (Shield).
 */
class VoucherCodeResource extends Resource
{
    protected static ?string $model = VoucherCode::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = 'Toko & Diamond';

    protected static ?string $navigationLabel = 'Voucher';

    protected static ?string $modelLabel = 'voucher';

    protected static ?string $pluralModelLabel = 'Voucher';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'code';

    /**
     * Build the create/edit form.
     *
     * @param  Schema  $schema  The schema provided by Filament.
     * @return Schema The configured form schema.
     */
    public static function form(Schema $schema): Schema
    {
        return VoucherCodeForm::configure($schema);
    }

    /**
     * Build the list table.
     *
     * @param  Table  $table  The table provided by Filament.
     * @return Table The configured table.
     */
    public static function table(Table $table): Table
    {
        return VoucherCodesTable::configure($table);
    }

    /**
     * Get the pages (routes) of this resource.
     *
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListVoucherCodes::route('/'),
            'create' => CreateVoucherCode::route('/create'),
            'edit' => EditVoucherCode::route('/{record}/edit'),
        ];
    }
}
