<?php

use App\Contracts\AdminGrantServiceInterface;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * First Pro Terbatas batch (keputusan Farhan 2026-12-06): these mentees get Pro for free (without the Pro Diamond
 * price) plus 100 Diamond. Mentees who already have a verified account receive it now; the others receive it the
 * moment they register/verify (AdminGrantService::applyPendingGrants()). Each email is queued once.
 */
return new class extends Migration
{
    /**
     * Emails of the batch (duplicates in the request are removed).
     *
     * @var list<string>
     */
    private const EMAILS = [
        'cala.reaper@gmail.com',
        'sofiyarizky46@gmail.com',
        'mizhfarazzam@gmail.com',
        'panduinsanfirdaus@student.upi.edu',
        'nizzu1919@gmail.com',
        'makhabbahkiki@gmail.com',
        'zebuavitri@gmail.com',
        'julitawidya77@gmail.com',
        'rifqimohammad934@gmail.com',
        'amandaputrie31@gmail.com',
        'ruthbarus000@gmail.com',
        'makepositif@gmail.com',
        'haezahramadhani01@gmail.com',
        'auliyasiska@student.upi.edu',
        'fahiranov11@gmail.com',
        'ridhofardhan1@gmail.com',
        'abrarjatiprawira@gmail.com',
        'dzakirahmad260724@gmail.com',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $now = now();
        $reason = 'Pro Terbatas batch 1 (keputusan Farhan 2026-12-06)';

        foreach (array_unique(self::EMAILS) as $email) {
            if (DB::table('pending_grants')->where('email', $email)->where('reason', $reason)->exists()) {
                continue;
            }

            DB::table('pending_grants')->insert([
                'email' => $email,
                'pro_days' => (int) config('plans.pro_limited.default_days', 365),
                'pro_limited' => true,
                'diamond' => 100,
                'reason' => $reason,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $grants = app(AdminGrantServiceInterface::class);

        User::query()->whereIn('email', self::EMAILS)->whereNotNull('email_verified_at')->get()
            ->each(fn (User $user): int => $grants->applyPendingGrants($user));
    }

    /**
     * Grants already given stay (mentee data is an asset); nothing to undo.
     */
    public function down(): void {}
};
