<?php

namespace App\Contracts;

use App\Models\Scholarship;
use App\Models\ScholarshipBooklet;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * The booklet the scholarship research reads (keputusan Farhan 2026-12-08 malam, Beasiswa Garuda): the newest booklet
 * or last year's from the official site; when there is none, one found on the internet with "booklet beasiswa {nama}
 * {tahun lalu}"; when that fails too, mentees can upload last year's booklet and the system reads it.
 */
interface ScholarshipBookletServiceInterface
{
    /**
     * The booklet the research reads now: the newest year first, official before mentee before internet.
     */
    public function current(Scholarship $scholarship): ?ScholarshipBooklet;

    /**
     * Extracted text of a booklet ("" when it cannot be read any more).
     */
    public function text(ScholarshipBooklet $booklet): string;

    /**
     * Look for the booklet when there is no recent one: the PDFs linked from the official page first, then (at most
     * once per `booklet.search_every_days`) the internet. Returns the booklet now in use, if any.
     *
     * @param  array<int, array{title: string, url: string}>  $links  File links found on the official page.
     */
    public function discover(Scholarship $scholarship, array $links): ?ScholarshipBooklet;

    /**
     * Read a booklet a mentee uploaded. Kept only when it is a PDF that names this scholarship; otherwise it is stored
     * as rejected and a friendly message is thrown.
     *
     * @throws ValidationException When the file is not a readable booklet of this scholarship, or too many uploads today.
     */
    public function upload(Scholarship $scholarship, User $user, UploadedFile $file): ScholarshipBooklet;

    /**
     * Whether mentees should be asked to help with a booklet: none was found and the selection stages or the berkas
     * are still unknown.
     */
    public function needsHelp(Scholarship $scholarship): bool;

    /**
     * Booklets and official files a mentee can read on the detail page without leaving it (permintaan Farhan
     * 2026-12-09): the PDFs in the research files plus the stored booklets the official site or the internet search
     * gave (never a mentee upload). Each has a stable key for viewable().
     *
     * @return list<array{key: string, title: string, kind: string, year: int|null, url: string|null}>
     */
    public function viewable(Scholarship $scholarship): array;

    /**
     * Local path of the PDF behind a viewable() key, downloading and keeping a copy of an official file the first time
     * (public addresses only, PDF only, at most the booklet size limit). Null when the key is unknown or the file
     * cannot be fetched.
     */
    public function viewablePath(Scholarship $scholarship, string $key): ?string;
}
