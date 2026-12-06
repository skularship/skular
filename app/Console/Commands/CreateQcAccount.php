<?php

namespace App\Console\Commands;

use App\Contracts\CoinServiceInterface;
use App\Models\User;
use Database\Seeders\DemoShowcaseSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Create (or refresh) a test mentee for QC on local/staging: every step filled with strong and weak examples, Pro,
 * and a large Diamond balance credited through the ledger. A fresh random password is printed on each run, so no
 * shared password lives in the code. Refuses production unless `--force`.
 */
class CreateQcAccount extends Command
{
    /**
     * @var string
     */
    protected $signature = 'skular:qc-account
        {email=qc.mentee@skular.test : Email of the test mentee}
        {--diamonds=5000 : Diamond balance the account is topped up to}
        {--force : Allow running in production}';

    /**
     * @var string
     */
    protected $description = 'Create a finished test mentee with Pro and many Diamonds, and print its password';

    /**
     * Fill the account, top up its Diamond balance, and print the login.
     *
     * @return int FAILURE in production without --force or when the email is an admin account.
     */
    public function handle(CoinServiceInterface $coins): int
    {
        if (app()->isProduction() && ! $this->option('force')) {
            $this->error('Ini production. Tambahkan --force bila memang sengaja.');

            return self::FAILURE;
        }

        $email = (string) $this->argument('email');
        $existing = User::query()->where('email', $email)->first();

        if ($existing !== null && $existing->roles()->exists()) {
            $this->error('Email itu milik akun admin. Pakai email lain supaya akun admin tidak berubah.');

            return self::FAILURE;
        }

        $password = Str::password(16, symbols: false);

        (new DemoShowcaseSeeder)
            ->setContainer(app())
            ->setCommand($this)
            ->forAccount($email, 'Mentee Uji QC', $password)
            ->run();

        $user = User::query()->where('email', $email)->firstOrFail();
        $target = max(0, (int) $this->option('diamonds'));

        if ($user->coin_balance < $target) {
            $coins->credit($user, $target - $user->coin_balance, 'qc_topup', 'qc_topup:'.Str::uuid());
        }

        $this->info('Akun uji siap.');
        $this->line('Email    : '.$email);
        $this->line('Password : '.$password);
        $this->line('Diamond  : '.$user->fresh()?->coin_balance);

        return self::SUCCESS;
    }
}
