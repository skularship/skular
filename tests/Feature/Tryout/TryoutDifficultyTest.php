<?php

/**
 * Try Out difficulty tiers (Easy, Medium, Pro, Max): tier packages seeded from the set files, the locked Max tier
 * ("Segera hadir"), the tier sections on the Try Out page, and the rule that a set whose Listening audio is not in the
 * repository yet stays a draft.
 */

use App\Contracts\TryoutCatalogServiceInterface;
use App\Contracts\TryoutScoringServiceInterface;
use App\Enums\ContentStatus;
use App\Enums\TryoutDifficulty;
use App\Livewire\Tryout\Index;
use App\Models\Tryout;
use App\Models\User;
use Database\Seeders\TryoutSetSeeder;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    Storage::fake('public');
    config(['pricing.enabled' => true]);
});

it('seeds the tier packages with their difficulty and the Pro lock', function (): void {
    $this->seed(TryoutSetSeeder::class);

    $tiers = Tryout::query()->pluck('difficulty', 'code');

    expect($tiers['IELTS-SET1'])->toBe(TryoutDifficulty::Medium)
        ->and($tiers['TBS-EASY1'])->toBe(TryoutDifficulty::Easy)
        ->and($tiers['SAT-PRO1'])->toBe(TryoutDifficulty::Pro)
        ->and(Tryout::query()->where('code', 'SAT-PRO1')->value('requires_pro'))->toBeTrue()
        ->and(Tryout::query()->where('code', 'SAT-EASY1')->value('requires_pro'))->toBeFalse();

    // Sets without Listening (SAT, TBS) have all their media and go live right away.
    expect(Tryout::query()->where('code', 'TBS-PRO1')->firstOrFail()->status)->toBe(ContentStatus::Published);
});

it('keeps a set as a draft until all of its Listening audio is in the repository', function (): void {
    $this->seed(TryoutSetSeeder::class);

    $audio_ready = collect(range(1, 4))->every(fn (int $part): bool => is_file(base_path("database/data/tryout/media/ielts-easy1-listening-{$part}.mp3")));
    $ielts_easy = Tryout::query()->where('code', 'IELTS-EASY1')->firstOrFail();

    expect($ielts_easy->status)->toBe($audio_ready ? ContentStatus::Published : ContentStatus::Draft)
        ->and($ielts_easy->published_at === null)->toBe(! $audio_ready);
});

it('locks the Max tier until it opens', function (): void {
    $user = User::factory()->create();
    $max = Tryout::factory()->withIeltsSections()->create(['difficulty' => TryoutDifficulty::Max]);
    $catalog = app(TryoutCatalogServiceInterface::class);

    expect($catalog->blockedReason($user, $max))->toBe('Paket Max segera hadir. Pantau terus ya.');

    config(['tryout.difficulty.max_open' => true]);

    expect($catalog->blockedReason($user, $max))->not->toBe('Paket Max segera hadir. Pantau terus ya.');
});

it('shows every tier on the exam page, with Max as coming soon', function (): void {
    $user = User::factory()->create();
    Tryout::factory()->withIeltsSections()->create(['title' => 'Paket Easy Uji', 'difficulty' => TryoutDifficulty::Easy]);
    Tryout::factory()->withIeltsSections()->create(['title' => 'Paket Pro Uji', 'difficulty' => TryoutDifficulty::Pro, 'requires_pro' => true]);

    Livewire::actingAs($user)->withQueryParams(['ujian' => 'ielts'])->test(Index::class)
        ->assertSeeHtml('data-test="tryout-tier-easy"')
        ->assertSeeHtml('data-test="tryout-tier-medium"')
        ->assertSeeHtml('data-test="tryout-tier-pro"')
        ->assertSeeHtml('data-test="tryout-soon-medium"')
        ->assertSeeHtml('data-test="tryout-soon-max"')
        ->assertSee('Paket Easy Uji')
        ->assertSee('Paket Pro Uji')
        ->assertSeeHtml('data-test="tryout-pro-unlock"');
});

it('seeds TOEFL ITP Easy and Pro in the full Level 1 format, as drafts until their audio arrives', function (): void {
    $this->seed(TryoutSetSeeder::class);

    foreach (['ITP-EASY1' => [TryoutDifficulty::Easy, false, 'itp-easy1'], 'ITP-PRO1' => [TryoutDifficulty::Pro, true, 'itp-pro1']] as $code => [$tier, $pro, $media]) {
        $itp = Tryout::query()->where('code', $code)->firstOrFail();
        $count = fn (string $skill): int => $itp->sections()->where('skill', $skill)->firstOrFail()->poolQuestions()->count();
        $audio_ready = collect(range(1, 6))->every(fn (int $part): bool => is_file(base_path("database/data/tryout/media/{$media}-listening-{$part}.mp3")));

        expect($itp->difficulty)->toBe($tier)
            ->and($itp->requires_pro)->toBe($pro)
            ->and($count('listening'))->toBe(50)
            ->and($count('structure'))->toBe(40)
            ->and($count('reading'))->toBe(50)
            ->and($itp->status)->toBe($audio_ready ? ContentStatus::Published : ContentStatus::Draft);
    }
});

it('equates the raw score of Easy and Pro packages to Medium before the score table (provisional)', function (): void {
    $scoring = app(TryoutScoringServiceInterface::class);

    expect($scoring->equatedRaw(30, 40, TryoutDifficulty::Medium))->toBe(30)
        ->and($scoring->equatedRaw(30, 40, TryoutDifficulty::Easy))->toBe(25)
        ->and($scoring->equatedRaw(30, 40, TryoutDifficulty::Pro))->toBe(33)
        ->and($scoring->equatedRaw(3, 40, TryoutDifficulty::Easy))->toBe(0)
        ->and($scoring->equatedRaw(39, 40, TryoutDifficulty::Pro))->toBe(40);

    config(['tryout.equating.enabled' => false]);

    expect($scoring->equatedRaw(30, 40, TryoutDifficulty::Easy))->toBe(30);
});
