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
use App\Models\User;
use Livewire\Livewire;

/**
 * Daftar (route dashboard), revisi 2026-12-04 malam: the scholarship switcher, the path per scholarship (shared
 * story steps, cloud divider, only the selection steps the scholarship asks for), the peek into locked steps and
 * the retired module curriculum.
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

    // Revisi 2026-12-06 malam: scholarship first; the story steps are only a preview until one is picked.
    expect(legStates($component->viewData('path')))->toBe([
        'pilih' => 'current',
        'cerita' => 'locked',
        'nyambung' => 'locked',
        'mimpi' => 'locked',
    ]);
});

test('the path shows the three shared steps, the clouds and the steps of the chosen scholarship', function () {
    ScholarshipApplication::factory()->primary()->create([
        'user_id' => $this->mentee->id,
        'scholarship_id' => Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Jalan Lengkap'])->id,
    ]);

    // Far locked steps fold into a stub by default; opening it shows every step in order.
    $this->actingAs($this->mentee)->get(route('dashboard'))->assertOk()->assertSeeHtml('data-test="langkah-stub"');

    Livewire::actingAs($this->mentee)->test(Dashboard::class)
        ->set('show_all', true)
        ->assertSeeInOrder([
            'Baca Syaratnya',
            'Persiapkan Berkasnya',
            'Ceritain Pengalaman Kamu',
            'Jadikan Cerita yang Nyambung',
            'Kamu, Mau Jadi Apa?',
            'Khusus Beasiswa Jalan Lengkap',
            'Tulis Esai',
            'Siapkan Skor Bahasamu',
            'Latihan Wawancara',
            'Ambil Paket Daftarmu',
            'Catat Hasilnya',
        ])
        ->assertSeeHtml('data-test="daftar-path"')
        ->assertSeeHtml('data-test="path-clouds"');
});

test('a document-only scholarship skips the story steps and starts at Baca Syaratnya', function () {
    $application = ScholarshipApplication::factory()->primary()->create([
        'user_id' => $this->mentee->id,
        'scholarship_id' => Scholarship::factory()->berkasOnly()->create()->id,
    ]);
    unlockApplicationFor($application);

    $path = app(JourneyServiceInterface::class)->path(app(JourneyServiceInterface::class)->snapshot($this->mentee), $application->load('scholarship'));

    expect($path['needs_story'])->toBeFalse()
        ->and($path['shared'])->toBe([])
        ->and(legStates($path))->toBe(['syarat' => 'current', 'berkas' => 'open', 'export' => 'open', 'kirim' => 'open'])
        ->and($path['intro'][0]['number'])->toBe(1);
});

test('only the selection steps a scholarship asks for are shown', function () {
    $application = ScholarshipApplication::factory()->primary()->create([
        'user_id' => $this->mentee->id,
        'scholarship_id' => Scholarship::factory()->create(['requires_language_test' => false, 'requires_interview' => false])->id,
    ]);

    $path = app(JourneyServiceInterface::class)->path(app(JourneyServiceInterface::class)->snapshot($this->mentee), $application->load('scholarship'));

    expect(array_column($path['intro'], 'key'))->toBe(['syarat', 'berkas'])
        ->and(array_column($path['special'], 'key'))->toBe(['esai', 'export', 'kirim']);
});

test('the switcher lists the chosen scholarships by deadline and switching keeps the choice as primary', function () {
    $later = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Lambat Dashboard', 'closing_date' => now()->addDays(40)->toDateString()]);
    $sooner = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Cepat Dashboard', 'closing_date' => now()->addDays(5)->toDateString()]);

    $other = ScholarshipApplication::factory()->create(['user_id' => $this->mentee->id, 'scholarship_id' => $later->id]);
    $primary = ScholarshipApplication::factory()->primary()->create(['user_id' => $this->mentee->id, 'scholarship_id' => $sooner->id]);

    $component = Livewire::actingAs($this->mentee)->test(Dashboard::class)
        ->assertSee('Lagi kamu kejar')
        ->assertSee('Beasiswa Cepat Dashboard')
        ->assertSee('Khusus Beasiswa Cepat Dashboard')
        ->assertSee('2/'.app(ScholarshipApplicationServiceInterface::class)->maxSelections($this->mentee));

    expect($component->viewData('queue')->pluck('scholarship.scholarship_name')->all())
        ->toBe(['Beasiswa Cepat Dashboard', 'Beasiswa Lambat Dashboard'])
        ->and($component->viewData('primary')->id)->toBe($primary->id)
        ->and(array_keys($component->viewData('paths')))->toEqualCanonicalizing([$primary->id, $other->id]);

    $esai = collect($component->viewData('path')['special'])->firstWhere('key', 'esai');

    expect($esai['url'])->toBe(route('jalur.esai', $primary));

    $component->call('switchTo', $other->id)
        ->assertSee('Khusus Beasiswa Lambat Dashboard');

    expect($other->fresh()->is_primary)->toBeTrue()
        ->and($primary->fresh()->is_primary)->toBeFalse();
});

test('a mentee cannot switch to another mentee scholarship', function () {
    $foreign = ScholarshipApplication::factory()->create(['user_id' => User::factory()->create()->id]);

    Livewire::actingAs($this->mentee)->test(Dashboard::class)->call('switchTo', $foreign->id)->assertStatus(404);

    expect($foreign->fresh()->is_primary)->toBeFalse();
});

test('shared steps keep one progress across every scholarship', function () {
    ScholarshipApplication::factory()->primary()->create(['user_id' => $this->mentee->id]);
    ScholarshipApplication::factory()->create(['user_id' => $this->mentee->id]);

    finishStories($this->mentee);

    $paths = Livewire::actingAs($this->mentee)->test(Dashboard::class)->viewData('paths');

    foreach ($paths as $path) {
        expect(legStates($path)['cerita'])->toBe('done')
            ->and(legStates($path)['syarat'])->toBe('current')
            ->and(legStates($path)['nyambung'])->toBe('open');
    }
});

test('each step opens after the one it needs is done', function () {
    $application = ScholarshipApplication::factory()->primary()->create([
        'user_id' => $this->mentee->id,
        'scholarship_id' => Scholarship::factory()->forLevel(EducationLevel::S1)->create()->id,
    ])->load('scholarship');

    $journey = app(JourneyServiceInterface::class);

    finishStories($this->mentee);

    $states = legStates($journey->path($journey->snapshot($this->mentee), $application));

    expect($states['cerita'])->toBe('done')
        ->and($states['syarat'])->toBe('current')
        ->and($states['nyambung'])->toBe('open')
        ->and($states['berkas'])->toBe('open')
        ->and($states['esai'])->toBe('locked')
        ->and($states['wawancara'])->toBe('locked');

    answerSteps($this->mentee, ['l2', 'l3a']);

    $path = $journey->path($journey->snapshot($this->mentee), $application);
    $states = legStates($path);
    $wawancara = collect($path['special'])->firstWhere('key', 'wawancara');

    // An S1 scholarship does not need the contribution plan (3B), so Langkah 3 is done with Arah alone.
    expect($states['mimpi'])->toBe('done')
        ->and($states['syarat'])->toBe('current')
        ->and($states['berkas'])->toBe('open')
        ->and($states['esai'])->toBe('open')
        ->and($states['wawancara'])->toBe('open')
        ->and($wawancara['shared'])->toBeTrue()
        // An untouched step opens its overview first (revisi 2026-12-05).
        ->and($wawancara['url'])->toBe(route('journey.step', ['step' => 'l5']));
});

test('a locked step can be peeked at and says how to open it', function () {
    ScholarshipApplication::factory()->primary()->create(['user_id' => $this->mentee->id]);

    $this->actingAs($this->mentee)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSeeHtml('data-test="peek-esai"')
        ->assertSee('Intip isinya')
        ->assertSee('Selesaikan Langkah 3 dulu, langkah ini langsung terbuka.')
        ->assertSee('Kenapa langkah ini penting?');
});

test('the wawancara questions stay locked until Arah is answered', function () {
    $this->actingAs($this->mentee)
        ->get(route('journey.question', ['key' => 'wawancara.kelemahan']))
        ->assertOk()
        ->assertSeeHtml('data-test="step-locked"');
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
        'kirim' => route('jalur.show', $application),
        'berkas' => route('jalur.berkas', $application),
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

test('Persiapkan Berkasnya explains the scholarship and shows the video only when admin set one', function () {
    $scholarship = Scholarship::factory()->create([
        'scholarship_name' => 'Beasiswa Info Berkas',
        'key_benefits' => ['Biaya kuliah penuh'],
        'values_sought' => ['Kepemimpinan'],
        'link' => 'https://contoh.example/beasiswa',
        'video_url' => null,
    ]);
    $application = ScholarshipApplication::factory()->primary()->create(['user_id' => $this->mentee->id, 'scholarship_id' => $scholarship->id]);
    unlockApplicationFor($application);

    $this->actingAs($this->mentee)->get(route('jalur.berkas', $application))->assertOk()
        ->assertSeeHtml('data-test="berkas-info"')
        ->assertSee('Informasi umum beasiswa')
        ->assertSee('Biaya kuliah penuh')
        ->assertSee('Kepemimpinan')
        ->assertSee('Situs resmi')
        ->assertSee('tidak berafiliasi')
        ->assertDontSeeHtml('data-test="berkas-video"')
        ->assertSeeHtml('data-tour-overlay="berkas"');

    $scholarship->update(['video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ']);

    $this->actingAs($this->mentee)->get(route('jalur.berkas', $application))
        ->assertSeeHtml('data-test="berkas-video"')
        ->assertSeeHtml('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ');
});

test('a document-only scholarship sends Persiapkan Berkasnya on to submit instead of the essay', function () {
    $application = ScholarshipApplication::factory()->primary()->create([
        'user_id' => $this->mentee->id,
        'scholarship_id' => Scholarship::factory()->berkasOnly()->create()->id,
    ]);
    unlockApplicationFor($application);

    $this->actingAs($this->mentee)->get(route('jalur.berkas', $application))->assertOk()
        ->assertSee('Lanjut: submit &amp; catat hasil', false)
        ->assertDontSee('Lanjut ke esai');
});
