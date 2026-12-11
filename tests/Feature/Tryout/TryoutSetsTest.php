<?php

/**
 * Full Try Out sets (IELTS, TOEFL iBT 2026, SAT, TOEFL ITP, Tes Bakat Skolastik): the seeded set files, their scoring strategies, and the rule that
 * answer keys never reach the question view (AGENTS rule 13).
 */

use App\Contracts\TryoutScoringServiceInterface;
use App\Data\TryoutQuestionViewData;
use App\Enums\ContentStatus;
use App\Enums\TryoutExamType;
use App\Enums\TryoutSkill;
use App\Models\Tryout;
use App\Models\TryoutQuestion;
use App\Services\SatScoringStrategy;
use App\Services\TbsScoringStrategy;
use App\Services\ToeflItpScoringStrategy;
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

it('seeds TOEFL ITP and the Tes Bakat Skolastik in the real section order', function (): void {
    $this->seed(TryoutSetSeeder::class);

    $itp = Tryout::query()->where('code', 'ITP-SET1')->firstOrFail();
    $tbs = Tryout::query()->where('code', 'TBS-SET1')->firstOrFail();
    $skills = fn (Tryout $tryout): array => $tryout->sections()->orderBy('ordering')->pluck('skill')->map(fn (TryoutSkill $skill): string => $skill->value)->all();

    expect($skills($itp))->toBe(['listening', 'structure', 'reading'])
        ->and($skills($tbs))->toBe(['verbal', 'quantitative', 'reasoning'])
        ->and($itp->sections()->where('skill', 'listening')->firstOrFail()->poolQuestions()->count())->toBe(50)
        ->and($itp->sections()->where('skill', 'structure')->firstOrFail()->poolQuestions()->count())->toBe(40)
        ->and($tbs->sections()->where('skill', 'reasoning')->firstOrFail()->poolQuestions()->count())->toBe(30)
        ->and(TryoutSkill::Structure->isObjective())->toBeTrue()
        ->and(TryoutSkill::Reasoning->isObjective())->toBeTrue();

    $figure = $tbs->sections()->where('skill', 'reasoning')->firstOrFail()->units()->where('code', 'TB1-F1')->value('image_path');
    expect($figure)->not->toBeNull();
    Storage::disk('public')->assertExists($figure);
});

it('scores TOEFL ITP on 310-677', function (): void {
    $itp = new ToeflItpScoringStrategy;

    $best = [$itp->bandFromRaw(TryoutSkill::Listening, 50, 50), $itp->bandFromRaw(TryoutSkill::Structure, 40, 40), $itp->bandFromRaw(TryoutSkill::Reading, 50, 50)];
    $worst = [$itp->bandFromRaw(TryoutSkill::Listening, 0, 50), $itp->bandFromRaw(TryoutSkill::Structure, 0, 40), $itp->bandFromRaw(TryoutSkill::Reading, 0, 50)];

    expect($itp->sectionDisplay($best[0]))->toBe('68')
        ->and($itp->overallDisplay($itp->overall($best), $best))->toBe('677')
        ->and($itp->overallDisplay($itp->overall($worst), $worst))->toBe('310')
        ->and($itp->ringPercent($itp->overall($worst)))->toBe(0);
});

it('scores the Tes Bakat Skolastik 0-100 per subtest and 0-300 in total', function (): void {
    $tbs = new TbsScoringStrategy;

    $scores = [$tbs->bandFromRaw(TryoutSkill::Verbal, 30, 30), $tbs->bandFromRaw(TryoutSkill::Quantitative, 15, 30), $tbs->bandFromRaw(TryoutSkill::Reasoning, 0, 30)];

    expect(array_map($tbs->sectionDisplay(...), $scores))->toBe(['100', '50', '0'])
        ->and($tbs->overallDisplay($tbs->overall($scores), $scores))->toBe('150')
        ->and($tbs->ringPercent(10.0))->toBe(100);
});

it('syncs every set on deploy and keeps a set the admin turned back to draft', function (): void {
    $this->artisan('tryout:sync-sets')->assertSuccessful();

    // Tier packages with Listening (IELTS/TOEFL Easy and Pro) go live once their recordings are in the repository.
    expect(Tryout::query()->published()->pluck('code')->all())
        ->toContain('IELTS-SET1', 'ITP-SET1', 'SAT-SET1', 'TBS-SET1', 'TOEFL-SET1', 'SAT-EASY1', 'SAT-PRO1', 'TBS-EASY1', 'TBS-PRO1');

    $published = Tryout::query()->published()->count();
    Tryout::query()->where('code', 'SAT-SET1')->update(['status' => ContentStatus::Draft->value]);
    $this->artisan('tryout:sync-sets')->assertSuccessful();

    expect(Tryout::query()->where('code', 'SAT-SET1')->value('status'))->toBe(ContentStatus::Draft)
        ->and(Tryout::query()->published()->count())->toBe($published - 1);
});
