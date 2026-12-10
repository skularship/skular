<?php

use App\Contracts\JourneyServiceInterface;
use App\Contracts\ScholarshipApplicationServiceInterface;
use App\Enums\EducationLevel;
use App\Enums\LocationScope;
use App\Livewire\Dashboard;
use App\Models\Fase;
use App\Models\JourneyAnswer;
use App\Models\JourneyExperience;
use App\Models\Module;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipStep;
use App\Models\User;
use Livewire\Livewire;

/**
 * Daftar (route dashboard), revisi 2026-12-04 malam + Langkah v2 2026-12-07: the scholarship switcher, the path per
 * scholarship (requirements, berkas, cloud divider, its own selection stages in their real order, the story helper
 * instead of story steps) and the retired module curriculum.
 */
beforeEach(function () {
    $this->mentee = User::factory()->profiled()->create([
        'level' => EducationLevel::S1,
        'desired_location' => LocationScope::DalamNegeri,
    ]);
});

/**
 * Save answers for every question of the given Kenali diri steps.
 *
 * @param  array<int, string>  $steps
 */
function answerSteps(User $user, array $steps): void
{
    foreach ($steps as $step) {
        foreach (array_keys(config("journey.steps.{$step}.questions")) as $key) {
            JourneyAnswer::query()->create(['user_id' => $user->id, 'question_key' => $key, 'body' => 'Jawabanku sendiri untuk '.$key, 'mode' => 'self', 'attempts' => 1]);
        }
    }
}

/**
 * Leg states of a path keyed by leg key.
 *
 * @param  array{intro?: array<int, array<string, mixed>>, shared: array<int, array<string, mixed>>, special: array<int, array<string, mixed>>}  $path
 * @return array<string, string>
 */
function legStates(array $path): array
{
    return collect([...($path['intro'] ?? []), ...$path['shared'], ...$path['special']])->pluck('state', 'key')->all();
}

/**
 * Finish Langkah 1 (five complete experiences and three Jagoan).
 */
function finishStories(User $user): void
{
    JourneyExperience::factory()->count(5)->for($user)->create();
    app(JourneyServiceInterface::class)->setChampions($user, JourneyExperience::query()->where('user_id', $user->id)->pluck('id')->take(3)->all());
}

test('a new mentee is asked to fill Profil Diri and starts by picking a scholarship', function () {
    $fresh = User::factory()->create();

    $component = Livewire::actingAs($fresh)->test(Dashboard::class)
        ->assertSee('Kenalan dulu, biar beasiswanya pas')
        ->assertSee('Isi Profil Diri');

    // Langkah v2 (2026-12-07): scholarship first; the story steps are no longer on the path.
    expect(legStates($component->viewData('path')))->toBe(['pilih' => 'current']);
});

test('the path shows the requirements, the stage label and the stages of the chosen scholarship without story steps', function () {
    ScholarshipApplication::factory()->primary()->create([
        'user_id' => $this->mentee->id,
        'scholarship_id' => Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Jalan Lengkap'])->id,
    ]);

    // Langkah v2: every stage is open, so nothing folds into a "+N langkah" stub.
    $this->actingAs($this->mentee)->get(route('dashboard'))->assertOk()->assertDontSeeHtml('data-test="langkah-stub"');

    Livewire::actingAs($this->mentee)->test(Dashboard::class)
        ->assertSeeInOrder([
            'Cek Syarat',
            // The administrative selection (berkas) opens the scholarship's own stages.
            'Tahapan seleksi Beasiswa Jalan Lengkap',
            // Keputusan Farhan 2026-12-09: the steps carry the common selection-stage names.
            'Seleksi Berkas',
            'Esai / Motlet',
            'Tes Bahasa',
            'Paket Daftar',
            'Kirim Pendaftaran',
            // Keputusan Farhan 2026-12-08: the interview comes after submitting, the results last.
            'Wawancara',
            'Pengumuman',
        ])
        ->assertSeeHtml('data-test="daftar-path"')
        ->assertSeeHtml('data-test="stages-label"')
        ->assertDontSeeHtml('data-test="sheet-cerita"');
});

test('a document-only scholarship skips the story steps and starts at Cek Syarat', function () {
    $application = ScholarshipApplication::factory()->primary()->create([
        'user_id' => $this->mentee->id,
        'scholarship_id' => Scholarship::factory()->berkasOnly()->create()->id,
    ]);
    unlockApplicationFor($application);

    $path = app(JourneyServiceInterface::class)->path(app(JourneyServiceInterface::class)->snapshot($this->mentee), $application->load('scholarship'));

    expect($path['needs_story'])->toBeFalse()
        ->and($path['shared'])->toBe([])
        ->and(legStates($path))->toBe(['syarat' => 'current', 'berkas' => 'open', 'export' => 'open', 'kirim' => 'open', 'hasil' => 'open'])
        ->and($path['intro'][0]['number'])->toBe(1);
});

test('only the selection steps a scholarship asks for are shown', function () {
    $application = ScholarshipApplication::factory()->primary()->create([
        'user_id' => $this->mentee->id,
        'scholarship_id' => Scholarship::factory()->create(['requires_language_test' => false, 'requires_interview' => false])->id,
    ]);

    $path = app(JourneyServiceInterface::class)->path(app(JourneyServiceInterface::class)->snapshot($this->mentee), $application->load('scholarship'));

    expect(array_column($path['intro'], 'key'))->toBe(['syarat', 'berkas'])
        ->and(array_column($path['special'], 'key'))->toBe(['esai', 'export', 'kirim', 'hasil']);
});

test('the switcher lists the chosen scholarships by deadline and switching keeps the choice as primary', function () {
    $later = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Lambat Dashboard', 'closing_date' => now()->addDays(40)->toDateString()]);
    $sooner = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Cepat Dashboard', 'closing_date' => now()->addDays(5)->toDateString()]);

    $other = ScholarshipApplication::factory()->create(['user_id' => $this->mentee->id, 'scholarship_id' => $later->id]);
    $primary = ScholarshipApplication::factory()->primary()->create(['user_id' => $this->mentee->id, 'scholarship_id' => $sooner->id]);

    $component = Livewire::actingAs($this->mentee)->test(Dashboard::class)
        ->assertSee('Beasiswa Cepat Dashboard')
        ->assertSee('Tahapan seleksi Beasiswa Cepat Dashboard')
        ->assertSee('2/'.app(ScholarshipApplicationServiceInterface::class)->maxSelections($this->mentee));

    expect($component->viewData('queue')->pluck('scholarship.scholarship_name')->all())
        ->toBe(['Beasiswa Cepat Dashboard', 'Beasiswa Lambat Dashboard'])
        ->and($component->viewData('primary')->id)->toBe($primary->id)
        ->and(array_keys($component->viewData('paths')))->toEqualCanonicalizing([$primary->id, $other->id]);

    $esai = collect($component->viewData('path')['special'])->firstWhere('key', 'esai');

    expect($esai['url'])->toBe(route('jalur.esai', $primary));

    $component->call('switchTo', $other->id)
        ->assertSee('Tahapan seleksi Beasiswa Lambat Dashboard');

    expect($other->fresh()->is_primary)->toBeTrue()
        ->and($primary->fresh()->is_primary)->toBeFalse();
});

test('the side card sums up every pick and the stacked card opens the step to do today', function () {
    $sooner = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Ringkas Satu', 'closing_date' => now()->addDays(5)->toDateString()]);
    $later = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Ringkas Dua', 'closing_date' => now()->addDays(40)->toDateString()]);

    $primary = ScholarshipApplication::factory()->primary()->create(['user_id' => $this->mentee->id, 'scholarship_id' => $sooner->id]);
    $other = ScholarshipApplication::factory()->create(['user_id' => $this->mentee->id, 'scholarship_id' => $later->id]);

    Livewire::actingAs($this->mentee)->test(Dashboard::class)
        ->assertSeeHtml('data-test="picks-summary"')
        ->assertSeeHtml('data-test="pick-'.$primary->id.'"')
        ->assertSeeHtml('data-test="pick-'.$other->id.'"')
        ->assertSee('Berikutnya: Cek Syarat')
        ->assertSeeHtml('data-test="today-step"')
        ->assertSee('Langkah hari ini')
        ->call('switchTo', $other->id)
        ->assertSee('Tahapan seleksi Beasiswa Ringkas Dua');
});

test('other written stages (LGD, psikotes) get their own step in the scholarship order', function () {
    $scholarship = Scholarship::factory()->create(['requires_language_test' => false]);
    $application = ScholarshipApplication::factory()->primary()->create([
        'user_id' => $this->mentee->id,
        'scholarship_id' => $scholarship->id,
    ])->load('scholarship');

    ScholarshipStep::query()->create(['scholarship_id' => $scholarship->id, 'position' => 1, 'kind' => 'esai', 'title' => 'Esai motivasi', 'source' => 'team']);
    ScholarshipStep::query()->create(['scholarship_id' => $scholarship->id, 'position' => 2, 'kind' => 'lainnya', 'title' => 'Diskusi kelompok (LGD)', 'source' => 'team']);
    ScholarshipStep::query()->create(['scholarship_id' => $scholarship->id, 'position' => 3, 'kind' => 'wawancara', 'title' => 'Wawancara', 'source' => 'team']);

    $journey = app(JourneyServiceInterface::class);
    $path = $journey->path($journey->snapshot($this->mentee), $application);

    // LGD and the interview happen after submitting: they follow Kirim, in the written order, then Catat Hasil.
    expect(array_column($path['special'], 'key'))->toBe(['esai', 'export', 'kirim', 'lainnya', 'wawancara', 'hasil'])
        // It happens after submitting, so it never holds "Langkah hari ini" back.
        ->and(collect($path['special'])->firstWhere('key', 'lainnya')['state'])->not->toBe('current');

    Livewire::actingAs($this->mentee)->test(Dashboard::class)
        ->assertSeeHtml('data-test="own-steps-lainnya"')
        ->assertSee('Diskusi kelompok (LGD)');
});

test('a mentee cannot switch to another mentee scholarship', function () {
    $foreign = ScholarshipApplication::factory()->create(['user_id' => User::factory()->create()->id]);

    Livewire::actingAs($this->mentee)->test(Dashboard::class)->call('switchTo', $foreign->id)->assertStatus(404);

    expect($foreign->fresh()->is_primary)->toBeFalse();
});

test('every stage is open from the start and the story is a helper, not a lock', function () {
    $application = ScholarshipApplication::factory()->primary()->create([
        'user_id' => $this->mentee->id,
        'scholarship_id' => Scholarship::factory()->forLevel(EducationLevel::S1)->create()->id,
    ])->load('scholarship');

    $journey = app(JourneyServiceInterface::class);
    $path = $journey->path($journey->snapshot($this->mentee), $application);
    $states = legStates($path);

    expect($path['shared'])->toBe([])
        ->and($path['needs_story'])->toBeTrue()
        ->and($states['syarat'])->toBe('current')
        ->and($states['esai'])->toBe('open')
        ->and($states['wawancara'])->toBe('open')
        ->and(collect($states)->contains('locked'))->toBeFalse()
        ->and(collect($path['story'])->only(['percent', 'done', 'url'])->all())->toBe(['percent' => 0, 'done' => false, 'url' => route('journey.index')])
        // The three economic-moat doors (revisi 2026-12-10): pengalaman, benang merah, masa depan.
        ->and(collect($path['story']['parts'])->pluck('key')->all())->toBe(['pengalaman', 'benang_merah', 'masa_depan']);

    $wawancara = collect($path['special'])->firstWhere('key', 'wawancara');

    // The interview answers are still shared; an untouched step opens its overview first (revisi 2026-12-05).
    expect($wawancara['shared'])->toBeTrue()
        ->and($wawancara['url'])->toBe(route('journey.step', ['step' => 'l5']));

    $this->actingAs($this->mentee)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSeeHtml('data-test="story-helper-esai"')
        ->assertSee('Sangat dianjurkan: susun esai dari bahan ceritamu')
        ->assertDontSee('Selesaikan Langkah 3 dulu, langkah ini langsung terbuka.');
});

test('the story helper keeps one progress for every scholarship and leaves once Kenali Diri is done', function () {
    ScholarshipApplication::factory()->primary()->create(['user_id' => $this->mentee->id]);
    ScholarshipApplication::factory()->create(['user_id' => $this->mentee->id]);

    finishStories($this->mentee);

    $paths = Livewire::actingAs($this->mentee)->test(Dashboard::class)->viewData('paths');

    foreach ($paths as $path) {
        expect($path['story']['done'])->toBeFalse()
            ->and($path['story']['percent'])->toBeGreaterThan(0)
            ->and($path['story']['url'])->not->toBe(route('journey.index'));
    }

    answerSteps($this->mentee, ['l2', 'l3a', 'l3b']);

    $paths = Livewire::actingAs($this->mentee)->test(Dashboard::class)->viewData('paths');

    foreach ($paths as $path) {
        expect($path['story'])->toMatchArray(['done' => true, 'percent' => 100]);
    }
});

test('the stages follow the order written for the scholarship', function () {
    $scholarship = Scholarship::factory()->create();
    $application = ScholarshipApplication::factory()->primary()->create([
        'user_id' => $this->mentee->id,
        'scholarship_id' => $scholarship->id,
    ])->load('scholarship');

    ScholarshipStep::query()->create(['scholarship_id' => $scholarship->id, 'position' => 1, 'kind' => 'tes', 'title' => 'Tes bahasa', 'source' => 'team']);
    ScholarshipStep::query()->create(['scholarship_id' => $scholarship->id, 'position' => 2, 'kind' => 'wawancara', 'title' => 'Wawancara panel', 'source' => 'team']);
    ScholarshipStep::query()->create(['scholarship_id' => $scholarship->id, 'position' => 3, 'kind' => 'esai', 'title' => 'Esai', 'source' => 'team']);

    $journey = app(JourneyServiceInterface::class);
    $path = $journey->path($journey->snapshot($this->mentee), $application);

    // Before submitting the written order holds (tes, esai); the interview comes after Kirim (keputusan Farhan 2026-12-08).
    expect(array_column($path['special'], 'key'))->toBe(['tes', 'esai', 'export', 'kirim', 'wawancara', 'hasil']);
});

test('written stages decide the path even when a flag says otherwise', function () {
    $scholarship = Scholarship::factory()->create(['requires_interview' => false, 'requires_language_test' => false]);
    $application = ScholarshipApplication::factory()->primary()->create([
        'user_id' => $this->mentee->id,
        'scholarship_id' => $scholarship->id,
    ])->load('scholarship');

    ScholarshipStep::query()->create(['scholarship_id' => $scholarship->id, 'position' => 1, 'kind' => 'wawancara', 'title' => 'Wawancara', 'source' => 'team']);

    $journey = app(JourneyServiceInterface::class);
    $path = $journey->path($journey->snapshot($this->mentee), $application);

    expect(array_column($path['special'], 'key'))->toBe(['export', 'kirim', 'wawancara', 'hasil']);
});

test('interview practice is open without the story steps (Langkah v2)', function () {
    $this->actingAs($this->mentee)
        ->get(route('journey.question', ['key' => 'wawancara.kelemahan']))
        ->assertOk()
        ->assertDontSeeHtml('data-test="step-locked"');

    $this->actingAs($this->mentee)
        ->get(route('journey.step', ['step' => 'l5']))
        ->assertOk()
        ->assertSeeHtml('data-test="step-overview-start"');
});

test('the old module curriculum is gone from Daftar and its pages send mentees back', function () {
    $fase = Fase::factory()->create(['fase_order' => 1]);
    Module::factory()->create(['fase_id' => $fase->id, 'modul_order' => 1, 'title' => 'Modul Lama Tersembunyi']);

    $this->actingAs($this->mentee)->get(route('dashboard'))->assertOk()->assertDontSee('Modul Lama Tersembunyi');
    $this->actingAs($this->mentee)->get('/roadmap')->assertRedirect('/dashboard');
    $this->actingAs($this->mentee)->get('/library')->assertRedirect('/dashboard');
});

test('the dashboard never reveals another mentee scholarship', function () {
    $other = User::factory()->profiled()->create();

    ScholarshipApplication::factory()->primary()->create([
        'user_id' => $other->id,
        'scholarship_id' => Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Rahasia Dashboard'])->id,
    ]);

    $this->actingAs($this->mentee)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Beasiswa Rahasia Dashboard');
});

test('the main navigation keeps Daftar, Beasiswa and Pengaturan', function () {
    $html = $this->actingAs($this->mentee)->get(route('dashboard'))->assertOk()->getContent();

    expect($html)->toContain('data-test="main-nav-daftar"')
        ->toContain('data-test="main-nav-beasiswa"')
        ->toContain('data-test="main-nav-pengaturan"')
        ->not->toContain(route('library.index').'"')
        ->and(substr_count($html, 'data-test="bottom-nav"'))->toBe(1);
});

test('the settings hub lists profile, events and help without repeating the main menu', function () {
    $this->actingAs($this->mentee)
        ->get(route('settings.hub'))
        ->assertOk()
        ->assertSeeHtml('data-test="settings-profiling"')
        ->assertSeeHtml('data-test="settings-events"')
        ->assertDontSeeHtml('data-test="settings-tryout"')
        ->assertSeeHtml('data-test="settings-guide"')
        ->assertSee('Keluar');
});

test('every step starts with a closed "Kenapa langkah ini penting?" fold', function () {
    $application = ScholarshipApplication::factory()->primary()->create(['user_id' => $this->mentee->id]);

    foreach ([
        'cerita' => route('journey.index'),
        'esai' => route('jalur.esai', $application),
        'tes' => route('jalur.tes', $application),
        // 2 halaman (2026-12-08): berkas and kirim are dropdowns on Daftar.
        'berkas' => route('dashboard'),
        'kirim' => route('dashboard'),
    ] as $step => $url) {
        $this->actingAs($this->mentee)->get($url)->assertOk()
            ->assertSeeHtml('data-test="why-'.$step.'"')
            ->assertSee(config("journey.path.{$step}.why"));
    }

    $first_question = array_key_first(config('journey.steps.l2.questions'));
    $second_question = array_keys(config('journey.steps.l2.questions'))[1];
    finishStories($this->mentee);

    $this->actingAs($this->mentee)->get(route('journey.question', ['key' => $first_question]))->assertSeeHtml('data-test="why-nyambung"');
    $this->actingAs($this->mentee)->get(route('journey.question', ['key' => $second_question]))->assertDontSeeHtml('data-test="why-nyambung"');
});

test('the info page explains the scholarship and shows the video only when admin set one (2 halaman)', function () {
    $scholarship = Scholarship::factory()->create([
        'scholarship_name' => 'Beasiswa Info Berkas',
        'key_benefits' => ['Biaya kuliah penuh'],
        'values_sought' => ['Kepemimpinan'],
        'link' => 'https://contoh.example/beasiswa',
        'video_url' => null,
    ]);

    $this->actingAs($this->mentee)->get(route('scholarships.show', $scholarship))->assertOk()
        ->assertSee('Biaya kuliah penuh')
        ->assertSee('Kepemimpinan')
        ->assertSee('Situs resmi')
        ->assertSee('tidak berafiliasi')
        ->assertDontSeeHtml('data-test="scholarship-video"');

    $scholarship->update(['video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ']);

    $this->actingAs($this->mentee)->get(route('scholarships.show', $scholarship))
        ->assertSeeHtml('data-test="scholarship-video"')
        ->assertSeeHtml('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ');
});

test('old Jalur links land on the right Daftar dropdown, and a document-only scholarship has no essay step', function () {
    $application = ScholarshipApplication::factory()->create([
        'user_id' => $this->mentee->id,
        'scholarship_id' => Scholarship::factory()->berkasOnly()->create()->id,
    ]);
    $other_pick = ScholarshipApplication::factory()->primary()->create(['user_id' => $this->mentee->id]);

    $this->actingAs($this->mentee)->get(route('jalur.berkas', $application))
        ->assertRedirect(route('dashboard', ['jalur' => $application->id]).'#langkah-berkas');
    $this->actingAs($this->mentee)->get(route('jalur.show', $application))
        ->assertRedirect(route('dashboard', ['jalur' => $application->id]));

    // ?jalur= shows that scholarship (it becomes the primary one, like switching the card).
    $this->actingAs($this->mentee)->get(route('dashboard', ['jalur' => $application->id]))->assertOk()
        ->assertSeeHtml('data-test="langkah-berkas"')
        ->assertSeeHtml('data-test="langkah-kirim"')
        ->assertDontSeeHtml('data-test="langkah-esai"');

    expect($application->fresh()->is_primary)->toBeTrue()
        ->and($other_pick->fresh()->is_primary)->toBeFalse();
});
