<?php

use App\Contracts\AdminGrantServiceInterface;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Pro Terbatas batch 2 (keputusan Farhan 2026-12-07): free Pro Terbatas plus 100 Diamond. An email that already has a
 * queued grant (batch 1 or earlier) or a registered account with active Pro is skipped entirely, so nobody receives
 * Pro or Diamond twice. Others are queued in pending_grants and applied now (verified accounts) or on verification.
 */
return new class extends Migration
{
    /**
     * Emails of the batch (unique, lower case; the 12 already in batch 1 are left out).
     *
     * @var list<string>
     */
    private const EMAILS = [
        'aatiyatunurhayyah24@gmail.com',
        'adindaputrilestari0708@gmail.com',
        'adityalfisri@gmail.com',
        'akbarsholeh485@gmail.com',
        'albyn.adha06@gmail.com',
        'aldeebarand18@gmail.com',
        'alettadianutami@gmail.com',
        'aptamaulida12@gmail.com',
        'aqilladara22@gmail.com',
        'aqshanaila2@gmail.com',
        'arnanrefaeladriwinoto@gmail.com',
        'athala479@gmail.com',
        'athayasalsabila407@gmail.com',
        'azkiiaarh26@gmail.com',
        'casylahikari30@gmail.com',
        'ciciliaraya20@gmail.com',
        'daneeshrhx@gmail.com',
        'devalusi12@gmail.com',
        'dinafauziah1147@gmail.com',
        'elfiradhwa@gmail.com',
        'elysaelysa809@gmail.com',
        'ernestosibuea@gmail.com',
        'famuth06@gmail.com',
        'faradilan008@gmail.com',
        'fawwazkazim17@gmail.com',
        'gusvaniaulia@gmail.com',
        'haaniazzahrak@gmail.com',
        'handrileonardi28@gmail.com',
        'hanuunkhayrunnisa@gmail.com',
        'hdzqhzika@gmail.com',
        'irsyadzulfa9@gmail.com',
        'ivondendang09@gmail.com',
        'juliagebby.putry10juli@gmail.com',
        'kaniaanjanip05@gmail.com',
        'khairunnisahsb31@gmail.com',
        'lucynuhaa.31@gmail.com',
        'mardianto1453@gmail.com',
        'maullysf0709@gmail.com',
        'meilindarachmawatiazifah@gmail.com',
        'mhdrasyidridho63@gmail.com',
        'mhmdarfn886@gmail.com',
        'miftahularifinomi@gmail.com',
        'moza.desviransyah.2@gmail.com',
        'mriffat.126220106@student.itera.ac.id',
        'mynameisimw@gmail.com',
        'naailaputriramadhani@gmail.com',
        'najwafariha224@gmail.com',
        'nurardiansyahtriono@gmail.com',
        'panduinsanfirdaus07@gmail.com',
        'rahma.arundika@gmail.com',
        'rahmafauziah89@gmail.com',
        'raihanandhikak@gmail.com',
        'rechiiamurre@gmail.com',
        'rifqiadilfathi50@gmail.com',
        'rimapanesaa5@gmail.com',
        'rizkinasir03@gmail.com',
        'shaziasasn05@gmail.com',
        'sofifashop@gmail.com',
        'sunnyangelita@students.usu.ac.id',
        'surianilambu@gmail.com',
        'syifaunhas00@gmail.com',
        'taufiq4j4@gmail.com',
        'umihaniannakhla@gmail.com',
        'watashichindi@gmail.com',
        'wazwazniss@gmail.com',
        'wizna.aqila@gmail.com',
        'yiputra.boys@gmail.com',
        'yusranathamuflih10@gmail.com',
        'zahiranada59@gmail.com',
        'zahraaljannah4@gmail.com',
        'zahroafifatuz799@gmail.com',
        'zayyan.drnsyah@gmail.com',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $now = now();
        $reason = 'Pro Terbatas batch 2 (keputusan Farhan 2026-12-07)';
        $queued = [];

        foreach (self::EMAILS as $email) {
            if (DB::table('pending_grants')->where('email', $email)->exists()) {
                continue;
            }

            $user = User::query()->where('email', $email)->first();

            if ($user !== null && $user->hasPro()) {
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
            $queued[] = $email;
        }

        $grants = app(AdminGrantServiceInterface::class);

        User::query()->whereIn('email', $queued)->whereNotNull('email_verified_at')->get()
            ->each(fn (User $user): int => $grants->applyPendingGrants($user));
    }

    /**
     * Grants already given stay (mentee data is an asset); nothing to undo.
     */
    public function down(): void {}
};
