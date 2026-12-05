<?php

namespace App\Filament\Resources\ContentChangeLogs;

use App\Filament\Resources\ContentChangeLogs\Pages\ListContentChangeLogs;
use App\Filament\Resources\ContentChangeLogs\Pages\ViewContentChangeLog;
use App\Filament\Resources\ContentChangeLogs\Tables\ContentChangeLogsTable;
use App\Models\ContentChangeLog;
use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Filament resource "Riwayat konten" at /admin/content-change-logs.
 *
 * Every save by Admin Product (pencil editing on the mentee pages) with who,
 * when, which page and element, and the before and after text side by side.
 * Super Admin can restore the previous version; nothing here can be edited
 * or deleted, so the history stays complete.
 */
class ContentChangeLogResource extends Resource
{
    protected static ?string $model = ContentChangeLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan Situs';

    protected static ?string $navigationLabel = 'Riwayat konten';

    protected static ?string $modelLabel = 'perubahan konten';

    protected static ?string $pluralModelLabel = 'Riwayat konten';

    protected static ?int $navigationSort = 90;

    /**
     * Build the detail view: meta data and the before/after text side by side.
     *
     * @param  Schema  $schema  The schema provided by Filament.
     * @return Schema The configured schema.
     */
    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Perubahan')
                ->schema([
                    TextEntry::make('element_label')->label('Elemen')->placeholder('-'),
                    TextEntry::make('page')->label('Halaman')->placeholder('-'),
                    TextEntry::make('user.name')->label('Diubah oleh')->placeholder('-'),
                    TextEntry::make('created_at')->label('Waktu')->dateTime(),
                    TextEntry::make('reverted_at')->label('Dikembalikan')->dateTime()->placeholder('Belum'),
                    TextEntry::make('element_key')->label('Kunci')->copyable()->extraAttributes(['class' => 'font-mono text-xs']),
                ])
                ->columns(3),
            Grid::make(2)
                ->schema([
                    Section::make('Sebelum')
                        ->schema([
                            TextEntry::make('before')
                                ->hiddenLabel()
                                ->formatStateUsing(fn (ContentChangeLog $record): string => self::readable($record->before))
                                ->extraAttributes(['class' => 'whitespace-pre-wrap']),
                        ]),
                    Section::make('Sesudah')
                        ->schema([
                            TextEntry::make('after')
                                ->hiddenLabel()
                                ->formatStateUsing(fn (ContentChangeLog $record): string => self::readable($record->after))
                                ->extraAttributes(['class' => 'whitespace-pre-wrap']),
                        ]),
                ])
                ->columnSpanFull(),
        ]);
    }

    /**
     * Turn a stored before/after value into plain text for the admin.
     *
     * @param  array<string, mixed>|null  $value  Stored value ({text, default} or scholarship fields).
     * @return string Readable text.
     */
    public static function readable(?array $value): string
    {
        if ($value === null || $value === []) {
            return '-';
        }

        if (array_key_exists('text', $value)) {
            $text = (string) $value['text'];

            return $text !== '' ? $text : '(teks bawaan: '.((string) ($value['default'] ?? '')).')';
        }

        $lines = [];

        foreach ($value as $field => $field_value) {
            $lines[] = $field.': '.(is_scalar($field_value) ? (string) $field_value : (string) json_encode($field_value, JSON_UNESCAPED_UNICODE));
        }

        return implode("\n", $lines);
    }

    /**
     * Build the list table.
     *
     * @param  Table  $table  The table provided by Filament.
     * @return Table The configured table.
     */
    public static function table(Table $table): Table
    {
        return ContentChangeLogsTable::configure($table);
    }

    /**
     * Changes only come from the pencil editor on the mentee pages.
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
            'index' => ListContentChangeLogs::route('/'),
            'view' => ViewContentChangeLog::route('/{record}'),
        ];
    }
}
