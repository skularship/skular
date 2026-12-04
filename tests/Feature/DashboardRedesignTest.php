<?php

use App\Contracts\JourneyServiceInterface;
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
 * Daftar (route dashboard), revisi 2026-12-04: the five-Langkah path, the main scholarship banner and the
 * retired module curriculum.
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

test('a new mentee is asked to fill Profil Diri and starts at Langkah 1', function () {
    $fresh = User::factory()->create();

    $component = Livewire::actingAs($fresh)->test(Dashboard::class)
        ->assertSee('Kenalan dulu, biar beasiswanya pas')
        ->assertSee('Isi Profil Diri');

    $states = collect($component->viewData('journey')->legs)->pluck('state', 'key')->all();

    expect($states)->toBe([
        'jejak' => 'current',
        'peta' => 'locked',
        'kontribusi' => 'locked',
        'esai' => 'locked',
        'wawancara' => 'locked',
    ]);
});

test('the path shows the five Langkah in order', function () {
    $this->actingAs($this->mentee)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSeeInOrder([
            'Jejak pengalaman &amp; capaian terkuatmu',
            'SWOT dirimu &amp; Ikigai-mu',
            'Merancang kontribusi',
            'Menyusun esai',
            'Latihan wawancara',
        ], false)
        ->assertSeeHtml('data-test="daftar-path"');
});

test('the banner shows the main scholarship and the queue is ordered by deadline', function () {
    $later = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Lambat Dashboard', 'closing_date' => now()->addDays(40)->toDateString()]);
    $sooner = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Cepat Dashboard', 'closing_date' => now()->addDays(5)->toDateString()]);

    ScholarshipApplication::factory()->create(['user_id' => $this->mentee->id, 'scholarship_id' => $later->id]);
    $primary = ScholarshipApplication::factory()->primary()->create(['user_id' => $this->mentee->id, 'scholarship_id' => $sooner->id]);

    $component = Livewire::actingAs($this->mentee)->test(Dashboard::class)
        ->assertSee('Beasiswa utama')
        ->assertSee('Beasiswa Cepat Dashboard')
        ->assertSee('2/5');

    expect($component->viewData('queue')->pluck('scholarship.scholarship_name')->all())
        ->toBe(['Beasiswa Cepat Dashboard', 'Beasiswa Lambat Dashboard'])
        ->and($component->viewData('primary')->id)->toBe($primary->id);

    $esai = collect($component->viewData('journey')->legs)->firstWhere('key', 'esai');

    expect($esai['url'])->toBe(route('jalur.esai', $primary));
});

test('each Langkah opens after the one before it is done', function () {
    $journey = app(JourneyServiceInterface::class);

    JourneyExperience::factory()->count(5)->for($this->mentee)->create();
    $journey->setChampions($this->mentee, JourneyExperience::query()->where('user_id', $this->mentee->id)->pluck('id')->take(3)->all());

    $legs = collect($journey->snapshot($this->mentee)->legs)->keyBy('key');

    expect($legs['jejak']['state'])->toBe('done')
        ->and($legs['peta']['state'])->toBe('current')
        ->and($legs['wawancara']['state'])->toBe('locked');

    answerSteps($this->mentee, ['l2', 'l3a']);

    $legs = collect($journey->snapshot($this->mentee)->legs)->keyBy('key');

    // S1 mentees without an S2/S3 scholarship do not need 3B, so Langkah 3 is done with Arah alone.
    expect($legs['kontribusi']['state'])->toBe('done')
        ->and($legs['esai']['state'])->toBe('current')
        ->and($legs['wawancara']['state'])->toBe('open')
        ->and($legs['wawancara']['url'])->toBe(route('journey.question', ['key' => 'wawancara.perkenalan']));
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

test('the main navigation has only Daftar, Beasiswa and Pengaturan', function () {
    $html = $this->actingAs($this->mentee)->get(route('dashboard'))->assertOk()->getContent();

    expect($html)->toContain('data-test="main-nav-daftar"')
        ->toContain('data-test="main-nav-beasiswa"')
        ->toContain('data-test="main-nav-pengaturan"')
        ->not->toContain(route('library.index').'"')
        ->and(substr_count($html, 'data-test="bottom-nav"'))->toBe(1);
});

test('the settings hub lists profile, extra practice and help', function () {
    $this->actingAs($this->mentee)
        ->get(route('settings.hub'))
        ->assertOk()
        ->assertSeeHtml('data-test="settings-profiling"')
        ->assertSeeHtml('data-test="settings-tryout"')
        ->assertSeeHtml('data-test="settings-guide"')
        ->assertSee('Keluar');
});
