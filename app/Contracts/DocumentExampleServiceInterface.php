<?php

namespace App\Contracts;

/**
 * Finds the shared example picture of a document by the name a scholarship checklist uses ("Fotokopi KTP" -> KTP).
 * One picture per kind of document, so KTP, KK, rapor, ... are stored once for every scholarship.
 */
interface DocumentExampleServiceInterface
{
    /**
     * The best matching active example for a checklist name, or null.
     *
     * @return array{key: string, title: string, image_url: string, alt: string, note: string|null}|null
     */
    public function forName(string $name): ?array;
}
