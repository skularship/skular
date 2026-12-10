<?php

namespace App\Support;

/**
 * Masks contact details in mentee text before it leaves the database for a report, a dashboard or an AI prompt:
 * email addresses, links and phone-like numbers become [email], [tautan] and [nomor].
 */
final class TextRedactor
{
    /**
     * Mask contact details, collapse white space and shorten the text.
     *
     * @param  string|null  $text  Untrusted mentee text.
     * @param  int  $limit  Maximum characters kept.
     * @return string The masked text.
     */
    public static function redact(?string $text, int $limit): string
    {
        $text = (string) $text;
        $text = (string) preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', '[email]', $text);
        $text = (string) preg_replace('~https?://\S+|www\.\S+~i', '[tautan]', $text);
        $text = (string) preg_replace('/\+?\d[\d\s().-]{7,}\d/', '[nomor]', $text);

        return mb_substr(trim((string) preg_replace('/\s+/', ' ', $text)), 0, $limit);
    }
}
