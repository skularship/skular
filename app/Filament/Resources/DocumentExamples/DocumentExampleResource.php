<?php

namespace App\Filament\Resources\DocumentExamples;

use App\Filament\Resources\DocumentExamples\Pages\CreateDocumentExample;
use App\Filament\Resources\DocumentExamples\Pages\EditDocumentExample;
use App\Filament\Resources\DocumentExamples\Pages\ListDocumentExamples;
use App\Filament\Resources\DocumentExamples\Schemas\DocumentExampleForm;
use App\Filament\Resources\DocumentExamples\Tables\DocumentExamplesTable;
use App\Models\DocumentExample;
use BackedEnum;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Filament resource for DocumentExample ("Contoh Berkas") at /admin/document-examples.
 *
 * SOP: Admin Product keeps one example picture per kind of document (KTP, KK, rapor, ...). The picture shows next to
 * every checklist row whose name matches an alias, for every scholarship. Only fictional replicas or documents marked
 * CONTOH; never a real person's document. Access is governed by DocumentExamplePolicy (Shield).
 */
class DocumentExampleResource extends Resource
{
    protected static ?string $model = DocumentExample::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Beasiswa';

    protected static ?string $navigationLabel = 'Contoh Berkas';

    protected static ?string $modelLabel = 'contoh berkas';

    protected static ?string $pluralModelLabel = 'Contoh Berkas';

    protected static ?int $navigationSort = 9;

    protected static ?string $recordTitleAttribute = 'title';

    /**
     * Build the create/edit form.
     *
     * @param  Schema  $schema  The schema provided by Filament.
     * @return Schema The configured form schema.
     */
    public static function form(Schema $schema): Schema
    {
        return DocumentExampleForm::configure($schema);
    }

    /**
     * Build the list table.
     *
     * @param  Table  $table  The table provided by Filament.
     * @return Table The configured table.
     */
    public static function table(Table $table): Table
    {
        return DocumentExamplesTable::configure($table);
    }

    /**
     * Get the pages (routes) of this resource.
     *
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListDocumentExamples::route('/'),
            'create' => CreateDocumentExample::route('/create'),
            'edit' => EditDocumentExample::route('/{record}/edit'),
        ];
    }
}
