<?php

namespace App\Enums;

use App\Enums\Concerns\HasSelectOptions;
use Filament\Support\Contracts\HasLabel;

/**
 * Exam a Try Out simulates: IELTS Academic, TOEFL iBT (format 2026, band 1-6), the digital SAT (Reading and
 * Writing + Math, 400-1600), TOEFL ITP (310-677) and Tes Bakat Skolastik (gaya seleksi LPDP, skor 0-100 per subtes).
 * An exam is offered only while config('tryout.enabled_exam_types') lists it.
 */
enum TryoutExamType: string implements HasLabel
{
    use HasSelectOptions;

    case Ielts = 'ielts';
    case Toefl = 'toefl';
    case Sat = 'sat';
    case ToeflItp = 'toefl_itp';
    case Tbs = 'tbs';

    /**
     * Get the label shown to mentees and admins.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Ielts => 'IELTS Academic',
            self::Toefl => 'TOEFL iBT',
            self::Sat => 'SAT',
            self::ToeflItp => 'TOEFL ITP',
            self::Tbs => 'Tes Bakat Skolastik',
        };
    }

    /**
     * Whether admins may pick and publish this exam type right now.
     */
    public function isEnabled(): bool
    {
        $enabled = config('tryout.enabled_exam_types', ['ielts']);

        return is_array($enabled) && in_array($this->value, $enabled, true);
    }

    /**
     * Whether the real test lets a candidate skip a question and return to it later ("Lewati dulu").
     */
    public function allowsSkipping(): bool
    {
        $types = config('tryout.skip.exam_types', []);

        return is_array($types) && in_array($this->value, $types, true);
    }

    /**
     * Value => label map of the exam types admins may pick.
     *
     * @return array<string, string>
     */
    public static function enabledOptions(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            if ($case->isEnabled()) {
                $options[$case->value] = $case->getLabel();
            }
        }

        return $options;
    }

    /**
     * The subtests this exam requires, in the order they are taken.
     *
     * @return array<int, TryoutSkill>
     */
    public function requiredSkills(): array
    {
        return match ($this) {
            self::Ielts => [TryoutSkill::Listening, TryoutSkill::Reading, TryoutSkill::Writing, TryoutSkill::Speaking],
            self::Toefl => [TryoutSkill::Reading, TryoutSkill::Listening, TryoutSkill::Writing, TryoutSkill::Speaking],
            self::Sat => [TryoutSkill::Reading, TryoutSkill::Math],
            self::ToeflItp => [TryoutSkill::Listening, TryoutSkill::Structure, TryoutSkill::Reading],
            self::Tbs => [TryoutSkill::Verbal, TryoutSkill::Quantitative, TryoutSkill::Reasoning],
        };
    }

    /**
     * Short exam name for headings ("IELTS", "TOEFL", "SAT").
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Ielts => 'IELTS',
            self::Toefl => 'TOEFL',
            self::Sat => 'SAT',
            self::ToeflItp => 'TOEFL ITP',
            self::Tbs => 'TBS',
        };
    }

    /**
     * Name of the score shown to mentees ("band" for IELTS and TOEFL, "skor" for SAT).
     */
    public function scoreName(): string
    {
        return match ($this) {
            self::Ielts, self::Toefl => 'band',
            self::Sat, self::ToeflItp, self::Tbs => 'skor',
        };
    }
}
