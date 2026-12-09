<?php

namespace App\Support;

/**
 * Money formatting and matching for scholarship funding (permintaan Farhan 2026-12-09: "tampilkan exact besaran
 * pendanaan, kalau tidak pasti range/around"). Formats a rupiah or foreign amount the way Indonesian pages write it
 * ("Rp1,5 juta", "Rp12-18 juta", "S$5.800") and lists the ways a page may write an amount, so the AI research can
 * check that a number it read really appears in a source.
 */
class FundingAmount
{
    /**
     * Currency prefixes shown to mentees; anything else is written after the number.
     */
    private const PREFIXES = ['IDR' => 'Rp', 'SGD' => 'S$', 'USD' => 'US$', 'EUR' => '€', 'GBP' => '£', 'AUD' => 'A$', 'MYR' => 'RM', 'JPY' => '¥'];

    /**
     * Units a breakdown item may be paid per, with their Indonesian label.
     */
    public const UNITS = ['bulan' => 'per bulan', 'semester' => 'per semester', 'tahun' => 'per tahun', 'sekali' => 'sekali', 'total' => 'total'];

    /**
     * A short amount, e.g. "Rp510 ribu", "Rp1,5 juta", "Rp12-18 juta", "S$5.800", "HUF 43.700".
     *
     * @param  int  $amount  The amount (or the lower bound of a range).
     * @param  int|null  $max  The upper bound of a range, if any.
     * @param  string|null  $currency  ISO code; null = rupiah.
     */
    public static function format(int $amount, ?int $max = null, ?string $currency = null): string
    {
        $currency = strtoupper($currency ?? 'IDR');
        $max = $max !== null && $max > $amount ? $max : null;

        if ($currency !== 'IDR') {
            $number = number_format($amount, 0, ',', '.').($max !== null ? '-'.number_format($max, 0, ',', '.') : '');

            return isset(self::PREFIXES[$currency]) ? self::PREFIXES[$currency].$number : $currency.' '.$number;
        }

        if ($max === null) {
            return 'Rp'.self::rupiah($amount);
        }

        [$low, $low_unit] = self::scaled($amount);
        [$high, $high_unit] = self::scaled($max);

        return $low_unit === $high_unit
            ? 'Rp'.$low.'-'.$high.($high_unit === '' ? '' : ' '.$high_unit)
            : 'Rp'.self::rupiah($amount).' - Rp'.self::rupiah($max);
    }

    /**
     * The unit label of a breakdown item ("per bulan"), or null.
     */
    public static function unitLabel(?string $unit): ?string
    {
        return $unit !== null ? (self::UNITS[$unit] ?? null) : null;
    }

    /**
     * Every way a page may write the amount, lowercased: "1.500.000", "1,500,000", "1500000", "1,5 juta", "1.5 jt",
     * "500 ribu", "500rb". Used to check a figure against the source text.
     *
     * @return list<string>
     */
    public static function spellings(int $amount): array
    {
        if ($amount <= 0) {
            return [];
        }

        $forms = [number_format($amount, 0, ',', '.'), number_format($amount, 0, '.', ',')];

        // A plain number ("1500000", "RMB 2500"), but never one that reads like a year.
        if ($amount >= 10000 || ($amount >= 100 && ($amount < 1990 || $amount > 2099))) {
            $forms[] = (string) $amount;
        }

        foreach ([[1_000_000_000, ['miliar', 'milyar', 'm']], [1_000_000, ['juta', 'jt']], [1_000, ['ribu', 'rb', 'k']]] as [$scale, $words]) {
            if ($amount < $scale || $amount % ($scale / 100) !== 0) {
                continue;
            }

            $value = $amount / $scale;
            $numbers = array_unique([
                rtrim(rtrim(number_format($value, 2, ',', ''), '0'), ','),
                rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.'),
            ]);

            foreach ($numbers as $number) {
                foreach ($words as $word) {
                    $forms[] = $number.' '.$word;
                    $forms[] = $number.$word;
                }
            }

            break;
        }

        return array_values(array_unique(array_map('mb_strtolower', $forms)));
    }

    /**
     * Whether the (lowercased, whitespace-collapsed) text writes the amount, not as part of a longer number.
     */
    public static function appearsIn(int $amount, string $text): bool
    {
        $text = self::withoutZeroCents($text);

        foreach (self::spellings($amount) as $form) {
            if (preg_match(self::pattern($form), $text) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the (lowercased) text writes the amount as money: a rupiah/juta/ribu form, or the number with a
     * currency or funding word close by. Used to count the sites that state the same figure (cross-check), where a
     * bare number could be a quota, a year or a word count.
     */
    public static function appearsAsMoneyIn(int $amount, string $text): bool
    {
        $text = self::withoutZeroCents($text);

        foreach (self::spellings($amount) as $form) {
            if (preg_match_all(self::pattern($form), $text, $matches, PREG_OFFSET_CAPTURE) < 1) {
                continue;
            }

            if (preg_match('/[a-z]/', $form) === 1) {
                return true;
            }

            foreach ($matches[0] as [$found, $offset]) {
                $window = mb_strcut($text, max(0, $offset - 60), strlen($found) + 120);

                if (preg_match(self::MONEY_PATTERN, $window) === 1) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Currency and funding words that mark a nearby number as money.
     */
    private const MONEY_PATTERN = '/(?<!\p{L})(rp|idr|usd|sgd|eur|gbp|aud|myr|rm|jpy|cny|rmb|yuan|huf|forint|try|lira|rub|rubel|dkk|krw|won|dana|biaya|tunjangan|uang|insentif|stipend|stipendium|allowance|tuition|living|beasiswa|scholarship)(?!\p{L})|[€£¥$]|per bulan|per month|\/bulan|\/month/u';

    /**
     * The regex for one spelling, not as part of a longer number.
     */
    private static function pattern(string $form): string
    {
        return '/(?<![\d.,])'.preg_quote($form, '/').'(?![\d]|[.,]\d)/u';
    }

    /**
     * "1.500.000,00" and "1,500,000.00" read as the whole amount.
     */
    private static function withoutZeroCents(string $text): string
    {
        return (string) preg_replace('/(?<=\d)[.,]00?(?!\d)/u', '', $text);
    }

    /**
     * A rupiah amount in words: "510 ribu", "1,5 juta", "1,2 miliar", or the plain number below a thousand.
     */
    private static function rupiah(int $amount): string
    {
        [$number, $unit] = self::scaled($amount);

        return $unit === '' ? $number : $number.' '.$unit;
    }

    /**
     * The amount scaled to ribu/juta/miliar with at most two decimals (comma), and the unit word.
     *
     * @return array{0: string, 1: string}
     */
    private static function scaled(int $amount): array
    {
        foreach ([[1_000_000_000, 'miliar'], [1_000_000, 'juta'], [1_000, 'ribu']] as [$scale, $word]) {
            if ($amount >= $scale) {
                return [rtrim(rtrim(number_format($amount / $scale, 2, ',', '.'), '0'), ','), $word];
            }
        }

        return [number_format($amount, 0, ',', '.'), ''];
    }
}
