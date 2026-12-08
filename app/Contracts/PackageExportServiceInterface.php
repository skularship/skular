<?php

namespace App\Contracts;

use App\Models\ScholarshipApplication;

/**
 * Builds the Paket Daftar download (keputusan Farhan 2026-12-08, revisi malam: "isi .zip berkas yang pernah diunggah,
 * bukan .txt"): one .zip with the files the mentee can upload to the official portal as they are.
 */
interface PackageExportServiceInterface
{
    /**
     * Write the package of an application to a temporary .zip file: Berkas/ (files attached to this scholarship's
     * checklist, in checklist order), Berkas lain/ (the mentee's other Setoran Berkas files) and the texts made with
     * Skular as Word documents (.docx, the format portals accept), never plain .txt summaries.
     *
     * @param  array<string, string>  $documents  Document name without extension => text (written as .docx; empty ones are skipped).
     * @return array{path: string, files: int} The zip path (the caller deletes it after sending) and how many uploaded files it holds.
     *
     * @throws \RuntimeException When the zip cannot be written.
     */
    public function zip(ScholarshipApplication $application, array $documents = []): array;
}
