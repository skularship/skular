<?php

/**
 * Full Try Out sets (IELTS, TOEFL iBT 2026, SAT): the seeded set files, their scoring strategies, and the rule that
 * answer keys never reach the question view (AGENTS rule 13).
 */

use App\Contracts\TryoutScoringServiceInterface;
use App\Data\TryoutQuestionViewData;
use App\Enums\TryoutExamType;
use App\Enums\TryoutSkill;
use App\Models\Tryout;
use App\Models\TryoutQuestion;
use App\Services\SatScoringStrategy;
use App\Services\ToeflScoringStrategy;
use Database\Seeders\TryoutSetSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('public');
});

it('seeds the three full sets with their sections and media', function (): void {
    $this->seed(TryoutSetSeeder::class);

    $ielts = Tryout::query()->where('code', 'IELTS-SET1')->firstOrFail();
    $toefl = Tryout::query()->where('code', 'TOEFL-SET1')->firstOrFail();
    $sat = Tryout::query()->where('code', 'SAT-SET1')->firstOrFail();

    expect($ielts->exam_type)->toBe(TryoutExamType::Ielts)
        ->and($ielts->sections()->count())->toBe(4)
        ->and($toefl->exam_type)->toBe(TryoutExamType::Toefl)
        ->and($toefl->sections()->count())->toBe(4)
        ->and($sat->exam_type)->toBe(TryoutExamType::Sat)
        ->and($sat->sections()->pluck('skill')->map(fn (TryoutSkill $skill): string => $skill->value)->all())->toBe(['reading', 'math']);

    $listening = $ielts->sections()->where('skill', 'listening')->firstOrFail();
    expect($listening->poolQuestions()->count())->toBe(40)
        ->and($sat->sections()->where('skill', 'math')->firstOrFail()->poolQuestions()->count())->toBe(44)
        ->and($sat->sections()->where('skill', 'reading')->firstOrFail()->poolQuestions()->count())->toBe(54);

    $audio = $listening->units()->firstOrFail()->audio_path;
    expect($audio)->not->toBeNull();
    Storage::disk('public')->assertExists($audio);

    expect(TryoutQuestion::query()->where('code', 'IE1-W1')->value('prompt_image_path'))->not->toBeNull();
});

it('is safe to run the seeder twice', function (): void {
    $this->seed(TryoutSetSeeder::class);
    $this->seed(TryoutSetSeeder::class);

    expect(Tryout::query()->whereIn('code', ['IELTS-SET1', 'TOEFL-SET1', 'SAT-SET1'])->count())->toBe(3)
        ->and(TryoutQuestion::query()->where('code', 'like', 'SA1-%')->count())->toBe(98);
});

it('never puts the key or the explanation in the question view', function (): void {
    $this->seed(TryoutSetSeeder::class);

    $question = TryoutQuestion::query()->where('code', 'SA1-M01')->firstOrFail();
    $view = json_encode(TryoutQuestionViewData::fromQuestion($question, 1, 44)->toArray());

    expect($view)->not->toContain('22 - 7')
        ->and(array_key_exists('answer_key', $question->toArray()))->toBeFalse();
});

it('scores the SAT on 200-800 per section and 400-1600 in total', function (): void {
    $sat = new SatScoringStrategy;

    $reading = $sat->bandFromRaw(TryoutSkill::Reading, 54, 54);
    $math = $sat->bandFromRaw(TryoutSkill::Math, 0, 44);

    expect($sat->sectionDisplay($reading))->toBe('800')
        ->and($sat->sectionDisplay($math))->toBe('200')
        ->and($sat->overallDisplay($sat->overall([$reading, $math]), [$reading, $math]))->toBe('1000')
        ->and($sat->ringPercent(8.0))->toBe(100)
        ->and($sat->ringPercent(2.0))->toBe(0);
});

it('scores TOEFL on the 1-6 band and converts AI criteria', function (): void {
    $toefl = new ToeflScoringStrategy;

    expect($toefl->bandFromRaw(TryoutSkill::Reading, 26, 26))->toBe(6.0)
        ->and($toefl->bandFromRaw(TryoutSkill::Reading, 0, 26))->toBe(1.0)
        ->and($toefl->overall([6.0, 5.0, 4.5, 4.0]))->toBe(5.0)
        ->and($toefl->fromAssessmentScale(9.0))->toBe(6.0)
        ->and($toefl->overallLabel())->toBe('band overall (1-6)');
});

it('picks the strategy for each exam type', function (): void {
    $service = app(TryoutScoringServiceInterface::class);

    expect($service)->toBeObject();
    expect(TryoutExamType::Sat->requiredSkills())->toBe([TryoutSkill::Reading, TryoutSkill::Math])
        ->and(TryoutSkill::Reading->labelFor(TryoutExamType::Sat))->toBe('Reading and Writing');
});
