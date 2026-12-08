<?php

namespace App\Contracts;

use App\Models\ScholarshipApplication;

/**
 * Builds the Paket Daftar download (keputusan Farhan 2026-12-08): one .zip with every file the mentee uploaded for
 * one scholarship plus the texts made with Skular, instead of one copied text.
 */
interface PackageExportServiceInterface
{
    /**
     * Write the package of an application to a temporary .zip file.
     *
     * @param  array<string, string>  $texts  File name inside the zip => text content (written as UTF-8 .txt files).
     * @return array{path: string, files: int} The zip path (the caller deletes it after sending) and how many uploaded files it holds.
     *
     * @throws \RuntimeException When the zip cannot be written.
     */
    public function zip(ScholarshipApplication $application, array $texts): array;
}
