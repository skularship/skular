<?php

namespace App\Services;

use App\Contracts\PackageExportServiceInterface;
use App\Models\ChecklistItem;
use App\Models\ScholarshipApplication;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Paket Daftar as one .zip (keputusan Farhan 2026-12-08: "berkas itu beda-beda, unduh isinya .zip"). The folder
 * Berkas/ holds the files the mentee attached to this scholarship's checklist (their own Setoran Berkas files only),
 * numbered in checklist order; the texts made with Skular (esai, ringkasan) sit next to it.
 */
class PackageExportService implements PackageExportServiceInterface
{
    /**
     * {@inheritDoc}
     */
    public function zip(ScholarshipApplication $application, array $texts): array
    {
        $path = tempnam(sys_get_temp_dir(), 'paket-');

        if ($path === false) {
            throw new RuntimeException('Cannot create a temporary file for the package.');
        }

        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Cannot open the package zip.');
        }

        foreach ($texts as $name => $text) {
            if (trim($text) !== '') {
                $zip->addFromString($this->safeName($name), $text);
            }
        }

        $files = 0;
        $disk = Storage::disk('local');
        $items = $application->checklistItems()->with('document')->orderBy('position')->get();

        foreach ($items as $index => $item) {
            /** @var ChecklistItem $item */
            $document = $item->document;

            // Only the mentee's own file, and only when it is still on the disk.
            if ($document === null || $document->user_id !== $application->user_id || ! $disk->exists($document->path)) {
                continue;
            }

            $extension = pathinfo($document->original_name, PATHINFO_EXTENSION) ?: pathinfo($document->path, PATHINFO_EXTENSION);
            $name = sprintf('Berkas/%02d - %s%s', $index + 1, $this->safeName($item->label), $extension !== '' ? '.'.Str::lower($extension) : '');
            $zip->addFile($disk->path($document->path), $name);
            $files++;
        }

        if ($zip->close() !== true) {
            throw new RuntimeException('Cannot write the package zip.');
        }

        return ['path' => $path, 'files' => $files];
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
