<?php

namespace App\Rules;

use App\Support\EmailTypo;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Refuses email addresses that cannot receive mail: a typo of a popular provider ("gmail.con", see EmailTypo) or,
 * when auth.email_verification.check_dns is on, a domain without mail server (no MX, A or AAAA record).
 *
 * Every verification email to such an address fails, and the hosting discards all outgoing mail of the domain for
 * the rest of the hour once a few deliveries failed, so one wrong address would block other mentees' emails.
 */
class DeliverableEmail implements ValidationRule
{
    /**
     * Replacement DNS lookup for tests: receives the domain and returns whether it can receive mail.
     *
     * @var (Closure(string): bool)|null
     */
    private static ?Closure $dns_resolver = null;

    /**
     * Validate the attribute.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! str_contains($value, '@')) {
            return;
        }

        $suggestion = EmailTypo::suggestion($value);

        if ($suggestion !== null) {
            $fail(__('Sepertinya ada salah ketik. Maksud kamu :suggestion?', ['suggestion' => $suggestion]));

            return;
        }

        if (! config('auth.email_verification.check_dns', true)) {
            return;
        }

        $domain = strtolower(trim(substr($value, strrpos($value, '@') + 1)));

        if ($domain === '' || ! self::domainReceivesMail($domain)) {
            $fail(__('Alamat email ini sepertinya tidak bisa menerima email. Cek lagi ejaannya ya.'));
        }
    }

    /**
     * Replace the DNS lookup (tests only); pass null to restore the real one.
     *
     * @param  (Closure(string): bool)|null  $resolver  Receives the domain, returns whether it can receive mail.
     */
    public static function resolveDnsUsing(?Closure $resolver): void
    {
        self::$dns_resolver = $resolver;
    }

    /**
     * Whether the domain has a mail server (MX), or an address record that mail falls back to (A/AAAA).
     *
     * @param  string  $domain  Lowercase domain.
     */
    private static function domainReceivesMail(string $domain): bool
    {
        if (self::$dns_resolver !== null) {
            return (self::$dns_resolver)($domain);
        }

        // The trailing dot keeps the resolver from appending the server's own search domain.
        $fqdn = rtrim($domain, '.').'.';

        return checkdnsrr($fqdn, 'MX') || checkdnsrr($fqdn, 'A') || checkdnsrr($fqdn, 'AAAA');
    }
}
