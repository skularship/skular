<?php

use App\Contracts\JourneyServiceInterface;
use App\Contracts\ScholarshipTrackServiceInterface;
use App\Enums\ApplicationResult;
use App\Enums\ApplicationStatus;
use App\Enums\EducationLevel;
use App\Livewire\Journey\Index;
use App\Livewire\Track\Berkas as TrackBerkas;
use App\Livewire\Track\Show as TrackShow;
use App\Models\ApplicationStageResult;
use App\Models\JourneyAnswer;
use App\Models\JourneyExperience;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipStep;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

/**
 * Smoke tests: every Kenali diri and Jalur page renders for its owner and is
 * 404 for other mentees.
 */
function journeyMentee(): User
{
    return User::factory()->profiled()->create();
}

test('kenali diri pages render for a new mentee', function () {
    $user = journeyMentee();

    $this->actingAs($user)->get(route('journey.index'))->assertOk()->assertSee('Peta pengalamanku')->assertSee('Koleksi kategori');
    $this->actingAs($user)->get(route('journey.question', ['key' => 'ikigai.suka']))->assertOk()->assertSeeHtml('data-test="step-locked"');
    $this->actingAs($user)->get(route('journey.map'))->assertOk()->assertSee('Titik temu');
    $this->actingAs($user)->get(route('profile.self'))->assertOk()->assertSeeHtml('data-test="profil-diri-card"')->assertSeeHtml('data-test="profil-missing"');
});

test('a new experience starts at the category screen and walks through STAR+L', function () {
    $user = journeyMentee();

    $this->actingAs($user)->get(route('journey.experience.new'))->assertRedirect();

    $experience = JourneyExperience::query()->where('user_id', $user->id)->sole();

    foreach (['kategori', 'info', 'situasi', 'tugas', 'aksi', 'hasil', 'pelajaran', 'selesai'] as $part) {
        $this->actingAs($user)->get(route('journey.experience', ['experience' => $experience->id, 'part' => $part]))->assertOk();
    }

    // Visiting "baru" again reuses the empty experience instead of piling up rows.
    $this->actingAs($user)->get(route('journey.experience.new'))->assertRedirect();
    expect(JourneyExperience::query()->where('user_id', $user->id)->count())->toBe(1);
});

test('another mentee cannot open an experience or a track', function () {
    $owner = journeyMentee();
    $other = journeyMentee();
    $experience = JourneyExperience::factory()->for($owner)->create();
    $application = ScholarshipApplication::factory()->for($owner)->create();

    $this->actingAs($other)->get(route('journey.experience', ['experience' => $experience->id, 'part' => 'situasi']))->assertNotFound();
    // /jalur/{id} only redirects to Daftar (2 halaman); Daftar ignores a Jalur that is not the mentee's own.
    $this->actingAs($other)->get(route('dashboard', ['jalur' => $application->id]))->assertOk()->assertDontSee($application->scholarship->scholarship_name);
    expect($application->fresh()->is_primary)->toBe($application->is_primary);
    $this->actingAs($other)->get(route('jalur.esai', $application))->assertNotFound();
});

test('jagoan and langkah 2 open once five experiences are complete', function () {
    $user = journeyMentee();
    JourneyExperience::factory()->count(5)->for($user)->create();

    $this->actingAs($user)->get(route('journey.jagoan'))->assertRedirect(route('journey.index').'#jagoan');
    $this->actingAs($user)->get(route('journey.index'))->assertOk()->assertSee('Pilih 3-6 jagoanmu')->assertSeeHtml('data-test="jagoan-option"');

    $ids = JourneyExperience::query()->where('user_id', $user->id)->pluck('id')->take(3)->all();
    app(JourneyServiceInterface::class)->setChampions($user, $ids);

    $this->actingAs($user)->get(route('journey.question', ['key' => 'ikigai.suka']))->assertOk()->assertSeeHtml('data-test="answer-mode"');
});

test('track pages render for the owner', function () {
    $user = journeyMentee();
    $scholarship = Scholarship::factory()->create(['level' => EducationLevel::S2]);
    $application = ScholarshipApplication::factory()->for($user)->for($scholarship)->create(['is_primary' => true, 'status' => ApplicationStatus::Selected]);
    JourneyAnswer::query()->create(['user_id' => $user->id, 'question_key' => 'arah.keresahan', 'body' => 'Teman berhenti sekolah.', 'mode' => 'self', 'attempts' => 1]);

    Livewire::actingAs($user)->test(TrackShow::class, ['application' => $application])->assertSee('Submit di situs resmi');
    Livewire::actingAs($user)->test(TrackBerkas::class, ['application' => $application])->assertSeeHtml('data-test="berkas-checklist"');
    $this->actingAs($user)->get(route('jalur.esai', $application))->assertOk()->assertSee('Esaimu, per blok');
    $this->actingAs($user)->get(route('jalur.tes', $application))->assertOk()->assertSee('Rencana tes bahasa');
    $this->actingAs($user)->get(route('profile.self'))->assertOk();
});

test('the result ticket lists the scholarship own stages and keeps an older reported stage', function () {
    $user = journeyMentee();
    $scholarship = Scholarship::factory()->create();
    $application = ScholarshipApplication::factory()->for($user)->for($scholarship)->create(['is_primary' => true, 'status' => ApplicationStatus::Submitted]);

    ScholarshipStep::query()->create(['scholarship_id' => $scholarship->id, 'position' => 1, 'kind' => 'berkas', 'title' => 'Seleksi berkas', 'source' => 'team']);
    ScholarshipStep::query()->create(['scholarship_id' => $scholarship->id, 'position' => 2, 'kind' => 'lainnya', 'title' => 'Diskusi kelompok (LGD)', 'source' => 'team']);
    ApplicationStageResult::query()->create(['scholarship_application_id' => $application->id, 'stage' => 'Administrasi', 'outcome' => 'lolos']);

    $tracks = app(ScholarshipTrackServiceInterface::class);

    expect($tracks->stages($application))->toBe(['Administrasi', 'Seleksi berkas', 'Diskusi kelompok (LGD)', 'Pengumuman']);

    $tracks->reportStage($user, $application, 'Diskusi kelompok (LGD)', 'lolos');

    expect($tracks->stageResults($application))->toMatchArray(['Administrasi' => 'lolos', 'Diskusi kelompok (LGD)' => 'lolos']);
});

test('an acceptance stays final when the scholarship stages change later', function () {
    $user = journeyMentee();
    $scholarship = Scholarship::factory()->create();
    $application = ScholarshipApplication::factory()->for($user)->for($scholarship)->create(['is_primary' => true, 'status' => ApplicationStatus::Submitted]);
    $tracks = app(ScholarshipTrackServiceInterface::class);

    $tracks->reportStage($user, $application, 'Pengumuman', 'lolos');
    expect($application->fresh()->result)->toBe(ApplicationResult::Accepted);

    // The AI research later writes the scholarship's own stages.
    ScholarshipStep::query()->create(['scholarship_id' => $scholarship->id, 'position' => 1, 'kind' => 'wawancara', 'title' => 'Wawancara panel', 'source' => ScholarshipStep::SOURCE_AI]);

    expect(fn () => $tracks->reportStage($user, $application->fresh(), 'Wawancara panel', 'tidak'))->toThrow(ValidationException::class)
        ->and($application->fresh()->result)->toBe(ApplicationResult::Accepted);

    Livewire::actingAs($user)->test(TrackShow::class, ['application' => $application, 'part' => 'hasil'])->assertSee('Selamat, kamu lolos');
});

test('a mentee removes an experience from the list without losing the row, and jagoan close the gap', function () {
    $user = journeyMentee();
    $experiences = JourneyExperience::factory()->count(5)->for($user)->create();
    $journey = app(JourneyServiceInterface::class);
    $journey->setChampions($user, $experiences->pluck('id')->take(3)->all());

    Livewire::actingAs($user)
        ->test(Index::class)
        ->call('deleteExperience', $experiences[0]->id)
        ->assertHasNoErrors();

    expect(JourneyExperience::query()->where('user_id', $user->id)->count())->toBe(4)
        ->and(JourneyExperience::withTrashed()->where('user_id', $user->id)->count())->toBe(5)
        ->and(JourneyExperience::query()->where('user_id', $user->id)->where('is_champion', true)->orderBy('champion_position')->pluck('champion_position')->all())->toBe([1, 2]);

    $other = journeyMentee();
    expect(fn () => $journey->deleteExperience($other, $experiences[1]->id))->toThrow(ModelNotFoundException::class);
});

test('each step starts with an overview of what the mentee will make, then lets them jump between parts', function () {
    $user = journeyMentee();

    // Locked step: the overview can be peeked at, without a start button.
    $this->actingAs($user)->get(route('journey.step', ['step' => 'l2']))->assertOk()
        ->assertSeeHtml('data-test="step-overview-visual"')
        ->assertSee('Titik temu')
        ->assertSee('Kekuatan')
        ->assertSeeHtml('data-test="step-locked"')
        ->assertDontSeeHtml('data-test="step-overview-start"');

    JourneyExperience::factory()->count(5)->for($user)->create();
    app(JourneyServiceInterface::class)->setChampions($user, JourneyExperience::query()->where('user_id', $user->id)->pluck('id')->take(3)->all());

    $this->actingAs($user)->get(route('journey.step', ['step' => 'l2']))->assertOk()
        ->assertSee('Mulai!')
        ->assertSee(route('journey.question', ['key' => 'ikigai.suka']), false);

    $this->actingAs($user)->get(route('journey.question', ['key' => 'ikigai.kuasai']))->assertOk()
        ->assertSeeHtml('data-test="question-steps"')
        ->assertSee(route('journey.question', ['key' => 'swot.s']), false)
        ->assertSeeHtml('data-test="question-swipe"');

    $this->actingAs($user)->get(route('journey.step', ['step' => 'zz']))->assertNotFound();
});

test('Kirim records the submission and Catat Hasil the stage results, each asking Daftar to redraw', function () {
    $user = journeyMentee();
    $application = ScholarshipApplication::factory()->for($user)->create(['is_primary' => true, 'status' => ApplicationStatus::Selected]);

    // Catat Hasil waits for the submission (it is the last step, after the stages that follow submitting).
    Livewire::actingAs($user)->test(TrackShow::class, ['application' => $application, 'part' => 'hasil'])
        ->assertSeeHtml('data-test="result-after-submit"')
        ->assertDontSeeHtml('data-test="stage-row"');

    Livewire::actingAs($user)->test(TrackShow::class, ['application' => $application])
        ->assertSeeHtml('data-test="submit-flow"')
        ->call('submit')
        ->assertDispatched('daftar-refresh')
        ->assertSeeHtml('data-test="submit-done"')
        ->assertDontSee('Lapor hasil tiap tahap');

    Livewire::actingAs($user)->test(TrackShow::class, ['application' => $application->fresh(), 'part' => 'hasil'])
        ->assertSee('Lapor hasil tiap tahap')
        ->call('report', 'Administrasi', 'lolos')
        ->assertDispatched('daftar-refresh');

    expect($application->fresh()->status)->toBe(ApplicationStatus::Submitted)
        ->and(app(ScholarshipTrackServiceInterface::class)->stageResults($application->fresh()))->toMatchArray(['Administrasi' => 'lolos']);
});
