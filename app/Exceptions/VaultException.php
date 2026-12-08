<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Raised when a vault action is not allowed. The message is safe to show the mentee.
 */
class VaultException extends RuntimeException
{
    /**
     * The mentee is on Gratis or Pro has ended.
     */
    public static function proRequired(): self
    {
        return new self(__('Setoran Berkas hanya untuk paket Pro.'));
    }

    /**
     * A Gratis mentee used every free Setoran Berkas slot (plans.free.vault_files).
     */
    public static function freeLimitReached(int $free): self
    {
        if ($free <= 0) {
            return self::proRequired();
        }

        return new self(__('Jatah :n berkas gratis di Setoran Berkas sudah kepakai. Simpan sepuasnya di Pro.', ['n' => $free]));
    }

    /**
     * The vault already holds the maximum number of files.
     */
    public static function limitReached(int $max): self
    {
        return new self(__('Vault sudah berisi :max dokumen. Hapus satu dulu sebelum menambah.', ['max' => $max]));
    }
}
