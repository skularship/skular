<?php

use App\Contracts\AdminGrantServiceInterface;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Pro Terbatas batch 1, tambahan (keputusan Farhan 2026-12-06): these mentees get Pro for free (without the Pro Diamond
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
        'hafizhadini.m@gmail.com',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $now = now();
        $reason = 'Pro Terbatas batch 1 tambahan (keputusan Farhan 2026-12-06)';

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
