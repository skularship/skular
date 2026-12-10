<?php

namespace App\Services;

use App\Contracts\PackageExportServiceInterface;
use App\Models\ChecklistItem;
use App\Models\ScholarshipApplication;
use App\Models\VaultDocument;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Paket Daftar as one .zip (keputusan Farhan 2026-12-08: "berkas itu beda-beda, unduh isinya .zip"; revisi malam: "isi
 * .zip berkas-berkas yang pernah diunggah, bukan .txt"). Berkas/ holds the files attached to this scholarship's
 * checklist (numbered in checklist order), Berkas lain/ the mentee's other Setoran Berkas files, and the essay made
 * with Skular is a Word .docx the portal accepts. Only the mentee's own files, at most `journey.package.max_mb`.
 */
class PackageExportService implements PackageExportServiceInterface
{
    /**
     * {@inheritDoc}
     */
    public function zip(ScholarshipApplication $application, array $documents = []): array
    {
        $path = tempnam(sys_get_temp_dir(), 'paket-');

        if ($path === false) {
            throw new RuntimeException('Cannot create a temporary file for the package.');
        }

        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Cannot open the package zip.');
        }

        foreach ($documents as $name => $text) {
            if (trim($text) !== '') {
                $zip->addFromString($this->safeName($name).'.docx', $this->docx($text));
            }
        }

        $files = 0;
        $budget = max(1, (int) config('journey.package.max_mb', 100)) * 1024 * 1024;
        $disk = Storage::disk('local');
        $added = [];
        $items = $application->checklistItems()->with('document')->orderBy('position')->get();

        foreach ($items as $index => $item) {
            /** @var ChecklistItem $item */
            $document = $item->document;

            // Only the mentee's own file, and only when it is still on the disk.
            if ($document === null || $document->user_id !== $application->user_id || ! $disk->exists($document->path)) {
                continue;
            }

            $budget -= (int) $disk->size($document->path);

            if ($budget < 0) {
                break;
            }

            $zip->addFile($disk->path($document->path), sprintf('Berkas/%02d - %s%s', $index + 1, $this->safeName($item->label), $this->extension($document)));
            $added[$document->id] = true;
            $files++;
        }

        // Every other file the mentee keeps in Setoran Berkas: often the same KTP/rapor is asked under another name.
        $others = VaultDocument::query()->where('user_id', $application->user_id)->whereNotIn('id', array_keys($added))->latest('id')->get();
        $used_names = [];

        foreach ($others as $document) {
            if (! $disk->exists($document->path)) {
                continue;
            }

            $budget -= (int) $disk->size($document->path);

            if ($budget < 0) {
                break;
            }

            $name = $this->safeName($document->title !== '' ? $document->title : pathinfo($document->original_name, PATHINFO_FILENAME));
            $used_names[$name] = ($used_names[$name] ?? 0) + 1;
            $suffix = $used_names[$name] > 1 ? ' ('.$used_names[$name].')' : '';
            $zip->addFile($disk->path($document->path), 'Berkas lain/'.$name.$suffix.$this->extension($document));
            $files++;
        }

        if ($zip->close() !== true) {
            throw new RuntimeException('Cannot write the package zip.');
        }

        return ['path' => $path, 'files' => $files];
    }

    /**
     * The lowercase extension of a stored file, with its dot, or an empty string.
     */
    private function extension(VaultDocument $document): string
    {
        $extension = pathinfo($document->original_name, PATHINFO_EXTENSION) ?: pathinfo($document->path, PATHINFO_EXTENSION);

        return $extension !== '' ? '.'.Str::lower($extension) : '';
    }

    /**
     * A minimal Word document (Office Open XML) with one paragraph per line block, without any dependency.
     */
    private function docx(string $text): string
    {
        $paragraphs = collect(preg_split('/\R/u', trim($text)) ?: [])
            ->map(fn (string $line): string => '<w:p><w:r><w:t xml:space="preserve">'.htmlspecialchars($line, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</w:t></w:r></w:p>')
            ->implode('');

        $parts = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>',
            'word/document.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'.$paragraphs.'<w:sectPr/></w:body></w:document>',
        ];

        $path = tempnam(sys_get_temp_dir(), 'docx-');

        if ($path === false) {
            throw new RuntimeException('Cannot create a temporary file for the document.');
        }

        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        foreach ($parts as $name => $xml) {
            $zip->addFromString($name, $xml);
        }

        $zip->close();
        $bytes = (string) file_get_contents($path);
        @unlink($path);

        return $bytes;
    }

    /**
     * A file name without path separators or characters some systems reject.
     */
    private function safeName(string $name): string
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', (string) preg_replace('/[\\\\\/:*?"<>|\x00-\x1F]+/u', ' ', $name)));

        return Str::limit($name === '' ? 'berkas' : $name, 80, '');
    }
}
