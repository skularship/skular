<?php

use App\Livewire\Journey\ExperienceEditor;
use App\Models\JourneyExperience;
use App\Models\User;
use Livewire\Livewire;

/**
 * Revisi 2026-12-05 on the experience screens: example names per category, a typed "Lainnya" level, three
 * examples revealed one at a time, the voice button, playful small wins and the full-screen celebration.
 */
beforeEach(function () {
    $this->mentee = User::factory()->profiled()->create(['name' => 'Rani Putri']);
    $this->experience = JourneyExperience::query()->create(['user_id' => $this->mentee->id]);
});

test('the category screen is an even grid with example names per category', function () {
    $this->actingAs($this->mentee)
        ->get(route('journey.experience', ['experience' => $this->experience->id, 'part' => 'kategori']))
        ->assertOk()
        ->assertSeeHtml('data-test="category-grid"')
        ->assertSeeHtml('data-test="category-examples-organisasi"')
        ->assertSee('Ketua divisi di BEM');
});

test('the level can be typed after picking Lainnya', function () {
    $component = Livewire::actingAs($this->mentee)
        ->test(ExperienceEditor::class, ['experience' => $this->experience, 'part' => 'info'])
        ->call('setLevel', 'Lainnya')
        ->assertSet('level_other', true)
        ->assertSeeHtml('data-test="level-other"')
        ->set('info.name', 'Kelas kebun')
        ->set('info.role', 'Ketua')
        ->set('info.year', '2025')
        ->call('saveInfo')
        ->assertHasErrors('info.level');

    $component->set('info.level', 'Fakultas')->call('saveInfo')->assertHasNoErrors();

    expect($this->experience->fresh()->level)->toBe('Fakultas');

    Livewire::actingAs($this->mentee)
        ->test(ExperienceEditor::class, ['experience' => $this->experience->fresh(), 'part' => 'info'])
        ->assertSet('level_other', true);
});

test('STAR+L screens offer three examples one by one and the voice button', function () {
    $this->actingAs($this->mentee)
        ->get(route('journey.experience', ['experience' => $this->experience->id, 'part' => 'aksi']))
        ->assertOk()
        ->assertSeeHtml('data-test="answer-example-more"')
        ->assertSeeHtml('data-test="answer-example-3"')
        ->assertSeeHtml('data-test="voice-button"')
        ->assertSee('Cerita aja kayak curhat, gratis.')
        ->assertSee('Rapikan AI 6 Diamond.');
});

test('a part save cheers and the last part opens the personal celebration', function () {
    $this->experience->forceFill([
        'category' => 'volunteer', 'name' => 'Kelas kebun', 'role' => 'Ketua', 'level' => 'Kampus', 'year' => '2025',
        'situation' => 'Anak SD belum pernah belajar di luar kelas.', 'task' => 'Menyusun program belajar 6 minggu.',
        'action' => 'Merancang 6 sesi kelas kebun dan mengajak 5 teman jadi fasilitator di balai desa.',
    ])->save();

    Livewire::actingAs($this->mentee)
        ->test(ExperienceEditor::class, ['experience' => $this->experience, 'part' => 'hasil'])
        ->set('answer', 'Siswa mulai merawat tanaman sendiri setiap Jumat.')
        ->call('save')
        ->assertDispatched('small-win')
        ->assertNotDispatched('celebrate');

    Livewire::actingAs($this->mentee)
        ->test(ExperienceEditor::class, ['experience' => $this->experience->fresh(), 'part' => 'pelajaran'])
        ->set('answer', 'Aku belajar bahwa anak lebih cepat paham lewat praktik.')
        ->call('save')
        ->assertDispatched('celebrate', fn (string $name, array $params): bool => str_contains($params['title'], 'pengalaman ke-1')
            && str_contains($params['lines'][0], 'Kelas kebun')
            && str_contains($params['lines'][0], 'Rani'));
});

test('the finished experience screen keeps adding experiences as the main action, with Jagoan beside it', function () {
    $user = User::factory()->profiled()->create();
    JourneyExperience::factory()->count((int) config('journey.min_experiences', 5))->for($user)->create();
    $experience = JourneyExperience::query()->where('user_id', $user->id)->latest('id')->firstOrFail();

    Livewire::actingAs($user)
        ->test(ExperienceEditor::class, ['experience' => $experience, 'part' => 'selesai'])
        ->assertSeeHtml('data-test="experience-done-add"')
        ->assertSeeHtml('data-test="experience-done-jagoan"');
});

test('an experience can be from any education stage, school included (masukan mentee 2026-12-06)', function () {
    Livewire::actingAs($this->mentee)
        ->test(ExperienceEditor::class, ['experience' => $this->experience, 'part' => 'info'])
        ->assertSeeHtml('data-test="stage-smasmk"')
        ->set('info.name', 'OSIS')
        ->set('info.role', 'Ketua')
        ->set('info.year', '2022')
        ->call('setLevel', 'Sekolah')
        ->call('setStage', 'SMA/SMK')
        ->call('saveInfo')
        ->assertHasNoErrors();

    expect($this->experience->fresh())->stage->toBe('SMA/SMK')->level->toBe('Sekolah');
});
