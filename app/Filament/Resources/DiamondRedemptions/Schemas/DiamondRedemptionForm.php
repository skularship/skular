<?php

namespace App\Filament\Resources\DiamondRedemptions\Schemas;

use App\Models\DiamondRedemption;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Edit form of a Diamond redemption: status and a note for the team. A cancelled request does not give the Diamond
 * back automatically; refund by hand only after checking the ledger.
 */
class DiamondRedemptionForm
{
    /**
     * Add the form components to the schema.
     *
     * @param  Schema  $schema  The schema to configure.
     * @return Schema The configured schema.
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Penukaran')
                ->description('Hubungi mentee lewat email, lalu tandai selesai.')
                ->schema([
                    Select::make('status')
                        ->label('Status')
                        ->required()
                        ->options([
                            DiamondRedemption::STATUS_PENDING => 'Menunggu',
                            DiamondRedemption::STATUS_DONE => 'Selesai',
                            DiamondRedemption::STATUS_CANCELLED => 'Dibatalkan',
                        ]),
                    Textarea::make('note')->label('Catatan tim')->rows(3)->maxLength(2000),
                ]),
        ]);
    }
}
