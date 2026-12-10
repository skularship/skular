<?php

use App\Ai\Agents\LiveMentorAgent;
use App\Contracts\CoinServiceInterface;
use App\Contracts\LiveMentorContextServiceInterface;
use App\Contracts\LiveMentorServiceInterface;
use App\Contracts\TryoutAnswerServiceInterface;
use App\Contracts\TryoutAttemptServiceInterface;
use App\Data\LiveMentorContextData;
use App\Enums\AdminRole;
use App\Enums\TryoutMode;
use App\Exceptions\AiMentorException;
use App\Filament\Widgets\LiveMentorInsights;
use App\Livewire\Mentor\LiveChat;
use App\Models\CoinTransaction;
use App\Models\LiveMentorFeedback;
use App\Models\LiveMentorMessage;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipStep;
use App\Models\Subscription;
use App\Models\Tryout;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Laravel\Ai\Exceptions\RateLimitedException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    // Pro-price assertions; the non-Pro 2x is covered in TryoutPagesTest.
    config(['coins.non_pro_multiplier' => 1]);
    config(['live_mentor.enabled' => true, 'live_mentor.price' => ['base' => 1, 'step' => 2, 'per_tier' => 3]]);
    $this->mentor = app(LiveMentorServiceInterface::class);
    $this->user = User::factory()->create();
    app(CoinServiceInterface::class)->credit($this->user, 100, 'test', 'test:seed');
    $this->context = new LiveMentorContextData('umum', 'Beranda', 'Halaman Daftar mentee.', 'dashboard');
});

test('the price rises by 2 Diamond every 3 questions of a day', function () {
    $prices = array_map(fn (int $n): int => $this->mentor->costForPosition($n), range(1, 9));

    expect($prices)->toBe([1, 1, 1, 3, 3, 3, 5, 5, 5]);
});

test('a question is charged before the model and its answer is never stored', function () {
    LiveMentorAgent::fake(array_fill(0, 4, 'Mulai dari langkah 1 ya.'));

    foreach (range(1, 4) as $n) {
        $reply = $this->mentor->ask($this->user->fresh(), 'Halaman ini buat apa ya?', $this->context, [], 'sesi-1');
    }

    expect($reply->answer)->toBe('Mulai dari langkah 1 ya.')
        ->and($reply->cost)->toBe(3)
        ->and($this->user->fresh()->coin_balance)->toBe(100 - 1 - 1 - 1 - 3)
        ->and(LiveMentorMessage::query()->where('status', LiveMentorMessage::STATUS_ANSWERED)->count())->toBe(4)
        ->and($this->mentor->nextCost($this->user->fresh()))->toBe(3);

    // Keputusan Farhan 2026-12-10: the question (masked) and its topic are knowledge; the answer is never stored.
    $row = LiveMentorMessage::query()->firstOrFail();
    expect($row->question_text)->toBe('Halaman ini buat apa ya?')
        ->and($row->topic)->toBe('skular')
        ->and(json_encode($row->toArray()))->not->toContain('Mulai dari langkah');
});

test('the price tier resets the next day', function () {
    LiveMentorAgent::fake(['Oke.']);

    foreach (range(1, 4) as $n) {
        $this->mentor->ask($this->user->fresh(), 'Tanya ya', $this->context, [], 'sesi-1');
    }

    $this->travel(1)->days();

    expect($this->mentor->nextCost($this->user->fresh()))->toBe(1);
});

test('without enough Diamond nothing is asked or stored', function () {
    LiveMentorAgent::fake()->preventStrayPrompts();
    $poor = User::factory()->create();

    expect(fn () => $this->mentor->ask($poor, 'Tanya ya', $this->context, [], 'sesi-1'))->toThrow(ValidationException::class);
    expect(LiveMentorMessage::query()->count())->toBe(0)
        ->and($poor->fresh()->coin_balance)->toBe(0);
});

test('a failed model call gives the Diamond back', function () {
    LiveMentorAgent::fake(fn () => throw RateLimitedException::forProvider('openrouter'));

    expect(fn () => $this->mentor->ask($this->user->fresh(), 'Tanya ya', $this->context, [], 'sesi-1'))->toThrow(AiMentorException::class);
    expect($this->user->fresh()->coin_balance)->toBe(100)
        ->and(LiveMentorMessage::query()->firstOrFail()->status)->toBe(LiveMentorMessage::STATUS_FAILED)
        ->and($this->mentor->nextCost($this->user->fresh()))->toBe(1);
});

test('the profile summary goes in when the question is about the mentee, never the name or email', function () {
    config(['live_mentor.profile_tool' => false]);
    LiveMentorAgent::fake(['Cocok kok.', 'Halaman ini buat daftar.']);
    $user = User::factory()->profiled()->create(['name' => 'Rahasia Banget', 'email' => 'rahasia@contoh.test']);
    app(CoinServiceInterface::class)->credit($user, 10, 'test', 'test:seed');

    $reply = $this->mentor->ask($user->fresh(), 'Beasiswa ini cocok buat aku nggak?', $this->context, [], 'sesi-1');
    $this->mentor->ask($user->fresh(), 'Halaman ini buat apa ya?', $this->context, [], 'sesi-1');

    expect($reply->used_profile)->toBeTrue();
    LiveMentorAgent::assertPrompted(fn ($prompt): bool => str_contains($prompt->prompt, '<profil_mentee>')
        && str_contains($prompt->prompt, 'cocok buat aku')
        && ! str_contains($prompt->prompt, 'Rahasia Banget')
        && ! str_contains($prompt->prompt, 'rahasia@contoh.test'));
    LiveMentorAgent::assertPrompted(fn ($prompt): bool => str_contains($prompt->prompt, 'buat apa ya') && ! str_contains($prompt->prompt, '<profil_mentee>'));
});

test('answer-style preferences are normalised and steer the prompt', function () {
    $saved = $this->mentor->savePreferences($this->user, ['length' => 'detail', 'tone' => 'kejam', 'format' => 'langkah', 'examples' => 'ya', 'note' => str_repeat('a', 500)]);

    expect($saved['length'])->toBe('detail')
        ->and($saved['tone'])->toBe('santai')
        ->and(mb_strlen($saved['note']))->toBe(200)
        ->and($this->mentor->preferences($this->user->fresh())['is_set'])->toBeTrue();
});

test('feedback needs an answered session and own tags become hints', function () {
    LiveMentorAgent::fake(['Oke.']);

    expect(fn () => $this->mentor->submitFeedback($this->user, 'kosong', 'bagus'))->toThrow(ValidationException::class);

    foreach (['sesi-1', 'sesi-2'] as $session) {
        $this->mentor->ask($this->user->fresh(), 'Tanya ya', $this->context, [], $session);
        expect($this->mentor->needsFeedback($this->user, $session))->toBeTrue();
        $this->mentor->submitFeedback($this->user, $session, 'biasa', ['terlalu_panjang', 'bukan_tag']);
        expect($this->mentor->needsFeedback($this->user, $session))->toBeFalse();
    }

    expect(LiveMentorFeedback::query()->count())->toBe(2)
        ->and(LiveMentorFeedback::query()->first()->tags)->toBe(['terlalu_panjang'])
        ->and($this->mentor->learnedHints($this->user)['own'])->toBe(['Jawab lebih ringkas dari biasanya.'])
        // Keputusan Farhan 2026-12-09: every feedback earns 1 Diamond (two sessions, two rewards).
        ->and(CoinTransaction::query()->where('user_id', $this->user->id)->where('reference', 'like', 'effort:mentor_feedback:%')->count())->toBe(2);
});

test('the Pembahasan context holds the key of the question in view only for Pro', function () {
    config(['pricing.enabled' => true]);
    $tryout = Tryout::factory()->withIeltsSections(question_count: 2, units: 1, per_level: 2)->create();
    $attempts = app(TryoutAttemptServiceInterface::class);
    $attempt = $attempts->start($this->user, $tryout, TryoutMode::Practice);
    $attempts->startSection($attempt->fresh());
    $code = app(TryoutAnswerServiceInterface::class)->currentQuestion($attempt->sections()->orderBy('position')->first())->code;
    $attempts->complete($attempt->fresh());
    $contexts = app(LiveMentorContextServiceInterface::class);

    $free = $contexts->resolve($this->user->fresh(), 'tryout.review', ['attempt' => $attempt->id], 'tryout:'.$code);
    expect($free->type)->toBe('tryout')
        ->and($free->text)->not->toContain('Kunci jawaban');

    Subscription::query()->create(['user_id' => $this->user->id, 'plan' => 'pro_1bln', 'active_until' => now()->addMonth()]);
    $pro = $contexts->resolve($this->user->fresh(), 'tryout.review', ['attempt' => $attempt->id], 'tryout:'.$code);

    expect($pro->type)->toBe('soal')
        ->and($pro->text)->toContain('Kunci jawaban')
        ->and($pro->ref)->toBe('tryout:'.$code);
});

test('the floating mentor shows on the Daftar page and runs a session with feedback', function () {
    LiveMentorAgent::fake(['Langkah ini buat menyusun ceritamu.']);

    $this->actingAs($this->user)->get(route('dashboard'))->assertOk()->assertSee('data-test="live-mentor-open"', false);

    $chat = Livewire::actingAs($this->user)->test(LiveChat::class)
        ->call('open')
        ->assertSet('screen', 'setup')
        ->call('skipSetup')
        ->assertSet('screen', 'chat')
        ->call('askTemplate', 'buat_apa', null, 'Daftar')
        ->assertSee('Langkah ini buat menyusun ceritamu.')
        ->assertSet('remind_preferences', true);

    expect($this->user->fresh()->coin_balance)->toBe(99);

    $chat->call('requestClose')->assertReturned(false)->assertSet('screen', 'feedback')
        ->set('rating', 'bagus')
        ->set('tags', ['pas'])
        ->call('submitFeedback')
        ->assertDispatched('live-mentor-close');

    expect(LiveMentorFeedback::query()->count())->toBe(1);
});

test('closing the panel keeps the conversation and the next question carries it as history', function () {
    LiveMentorAgent::fake(['Jawaban pertama.', 'Jawaban kedua.'])->preventStrayPrompts();

    $chat = Livewire::actingAs($this->user)->test(LiveChat::class)
        ->call('open')
        ->call('skipSetup')
        ->set('question', 'Apa itu esai beasiswa?')
        ->call('send', null, 'Daftar')
        ->assertSee('Jawaban pertama.');

    // Masukan mentee 2026-12-09: close (feedback skipped), reopen on the same page, the transcript is still there.
    $chat->call('requestClose')->assertReturned(false)->call('skipFeedback');
    $chat->call('requestClose')->assertReturned(true);

    Livewire::actingAs($this->user)->test(LiveChat::class)
        ->call('open')
        ->assertSee('Apa itu esai beasiswa?')
        ->assertSee('Jawaban pertama.')
        ->set('question', 'Contohnya gimana?')
        ->call('send', null, 'Daftar')
        ->assertSee('Jawaban kedua.');

    LiveMentorAgent::assertPrompted(fn ($prompt): bool => str_contains($prompt->prompt, 'Contohnya gimana?')
        && collect($prompt->messages ?? [])->contains(fn ($message): bool => str_contains((string) $message->content, 'Jawaban pertama.')));
});

test('"Obrolan baru" clears the conversation after its feedback', function () {
    LiveMentorAgent::fake(['Jawaban pertama.']);

    $chat = Livewire::actingAs($this->user)->test(LiveChat::class)
        ->call('open')
        ->call('skipSetup')
        ->set('question', 'Apa itu esai beasiswa?')
        ->call('send', null, 'Daftar')
        ->call('newSession')
        ->assertSet('screen', 'feedback')
        ->set('rating', 'bagus')
        ->call('submitFeedback');

    $chat->assertDontSee('Jawaban pertama.');
});

test('the galak tone switches the style to slang without insults beyond the lesson', function () {
    LiveMentorAgent::fake(['Hadeh. Sini gue ajarin.']);
    $this->mentor->savePreferences($this->user, ['length' => 'singkat', 'tone' => 'galak', 'format' => 'poin', 'examples' => 'ya']);

    $this->mentor->ask($this->user->fresh(), 'Halaman ini buat apa?', $this->context, [], 'sesi-1');

    LiveMentorAgent::assertPrompted(fn ($prompt): bool => str_contains($prompt->prompt, 'GALAK DAN SLANG')
        && str_contains($prompt->prompt, 'jangan pernah menghina'));
});

test('the admin widget shows aggregate numbers only', function () {
    LiveMentorAgent::fake(['Jawaban rahasia mentor.']);
    $this->mentor->ask($this->user->fresh(), 'Pertanyaan rahasia', $this->context, [], 'sesi-1');
    $this->mentor->submitFeedback($this->user, 'sesi-1', 'kurang', ['terlalu_panjang']);

    Permission::findOrCreate('ViewAny:User', 'web');
    $role = Role::findOrCreate(AdminRole::CoAdmin->value, 'web');
    $role->syncPermissions(['ViewAny:User']);
    $admin = User::factory()->create();
    $admin->assignRole($role);

    Livewire::actingAs($admin)
        ->test(LiveMentorInsights::class)
        ->assertSee('Live Mentor AI')
        ->assertSee('Terlalu panjang')
        ->assertDontSee('Pertanyaan rahasia')
        ->assertDontSee('Jawaban rahasia mentor');
});

test('a role mode adds its trusted role and the profile summary to the prompt', function () {
    LiveMentorAgent::fake(['Pertanyaan pertama: ceritakan dirimu.']);

    $this->mentor->ask($this->user->fresh(), 'Mulai simulasi ya', $this->context, [], 'sesi-1', null, 'asesor');

    LiveMentorAgent::assertPrompted(fn ($prompt): bool => str_contains($prompt->prompt, '<peran_sesi>')
        && str_contains($prompt->prompt, 'asesor/pewawancara')
        && str_contains($prompt->prompt, '<profil_mentee>'));
});

test('on Daftar the mentor sees this mentee path in order, not a generic one (Langkah v2)', function () {
    $mentee = User::factory()->profiled()->create();
    ScholarshipApplication::factory()->primary()->create([
        'user_id' => $mentee->id,
        'scholarship_id' => Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Konteks Uji'])->id,
    ]);

    $context = app(LiveMentorContextServiceInterface::class)->resolve($mentee, 'dashboard', []);

    expect($context->text)->toContain('Beasiswa Konteks Uji')
        ->toContain('kerjakan sekarang')
        ->toContain('Cek Syarat')
        ->not->toContain($mentee->email);
});

test('asking about one open Daftar step gives the mentor that step and the scholarship own stage (P3)', function () {
    $mentee = User::factory()->profiled()->create();
    $scholarship = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Fokus Uji']);
    ScholarshipApplication::factory()->primary()->create(['user_id' => $mentee->id, 'scholarship_id' => $scholarship->id]);
    ScholarshipStep::query()->create(['scholarship_id' => $scholarship->id, 'position' => 1, 'kind' => 'wawancara', 'title' => 'Wawancara panel', 'body' => 'Tiga juri, 20 menit.', 'source' => 'team']);

    $context = app(LiveMentorContextServiceInterface::class)->resolve($mentee, 'dashboard', [], 'langkah:wawancara');

    expect($context->label)->not->toBe('Daftar')
        ->and($context->text)->toContain('sedang membuka langkah')
        ->toContain('Tiga juri, 20 menit.');

    // A focus that is not a path key falls back to the whole path.
    expect(app(LiveMentorContextServiceInterface::class)->resolve($mentee, 'dashboard', [], 'langkah:<script>')->label)->toBe('Daftar');
});

test('on a scholarship page the mentor tells team-checked data apart from unchecked AI research (P4)', function () {
    $mentee = User::factory()->profiled()->create();
    $scholarship = Scholarship::factory()->create(['research_documents' => [
        ['key' => 'ktp', 'name' => 'KTP', 'detail' => null, 'required' => true, 'example' => null, 'source_url' => 'https://x.test', 'verified' => true],
        ['key' => 'cv', 'name' => 'CV', 'detail' => null, 'required' => true, 'example' => null, 'source_url' => 'https://x.test', 'verified' => false],
    ]]);
    ScholarshipStep::query()->create(['scholarship_id' => $scholarship->id, 'position' => 1, 'kind' => 'wawancara', 'title' => 'Wawancara akhir', 'source' => ScholarshipStep::SOURCE_AI]);

    $text = app(LiveMentorContextServiceInterface::class)->resolve($mentee, 'scholarships.show', ['scholarship' => $scholarship->id])->text;

    expect($text)->toContain('Berkas (dicek tim Skular): KTP')
        ->toContain('belum dicek tim): CV')
        ->toContain('Wawancara akhir (riset AI, belum dicek tim)');
});

test('the conversation belongs to one page: another page starts fresh', function () {
    LiveMentorAgent::fake(['Jawaban baru.'])->preventStrayPrompts();
    // Keputusan Farhan 2026-12-10: a conversation from another page is neither shown nor sent as history.
    session()->put('live_mentor.transcript', ['page' => 'scholarships.index|[]', 'turns' => [
        ['role' => 'user', 'content' => 'Pertanyaan di halaman lain'],
        ['role' => 'assistant', 'content' => 'Jawaban di halaman lain.'],
    ]]);

    Livewire::actingAs($this->user)->test(LiveChat::class)
        ->call('open')
        ->call('skipSetup')
        ->assertDontSee('Jawaban di halaman lain.')
        ->set('question', 'Langkah ini buat apa?')
        ->call('send', null, 'Daftar')
        ->assertSee('Jawaban baru.');

    LiveMentorAgent::assertPrompted(fn ($prompt): bool => collect($prompt->messages ?? [])->doesntContain(fn ($message): bool => str_contains((string) $message->content, 'halaman lain')));
});

test('a question back comes with choices to tap and a tapped choice is asked from the server transcript', function () {
    LiveMentorAgent::fake([
        "Kamu mau fokus ke mana dulu?\n[[pilihan]]\nA. Esai dulu\nB. Berkas dulu\nC. Tulis sendiri\n[[/pilihan]]",
        'Oke, kita mulai dari esai.',
    ]);

    $chat = Livewire::actingAs($this->user)->test(LiveChat::class)
        ->call('open')
        ->call('skipSetup')
        ->set('question', 'Aku harus mulai dari mana?')
        ->call('send', null, 'Daftar')
        ->assertSee('Kamu mau fokus ke mana dulu?')
        ->assertDontSee('[[pilihan]]')
        ->assertSeeHtml('data-test="live-mentor-choice-0"')
        ->assertSeeHtml('data-test="live-mentor-choice-1"')
        ->assertDontSeeHtml('data-test="live-mentor-choice-2"')
        ->assertSeeHtml('data-test="live-mentor-choice-own"');

    $chat->call('choose', 0, null, 'Daftar')->assertSee('Oke, kita mulai dari esai.');

    LiveMentorAgent::assertPrompted(fn ($prompt): bool => str_contains($prompt->prompt, 'Esai dulu'));
    expect(LiveMentorMessage::query()->latest('id')->first()->topic)->toBe('esai');
});

test('the mentor learns the topics a mentee asks about most', function () {
    LiveMentorAgent::fake(array_fill(0, 3, 'Oke.'));

    foreach (['Gimana bikin esai yang bagus?', 'Esai motivasi panjangnya berapa?', 'Berkas SKTM dari mana?'] as $question) {
        $this->mentor->ask($this->user->fresh(), $question, $this->context, [], 'sesi-1');
    }

    expect($this->mentor->interests($this->user))->toBe(['Esai & motlet', 'Berkas']);

    LiveMentorAgent::fake(['Oke lagi.']);
    $this->mentor->ask($this->user->fresh(), 'Halo', $this->context, [], 'sesi-1');

    LiveMentorAgent::assertPrompted(fn ($prompt): bool => str_contains($prompt->prompt, 'sering bertanya soal: Esai & motlet, Berkas'));
});
