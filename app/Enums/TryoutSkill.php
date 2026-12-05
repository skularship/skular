<?php

namespace App\Enums;

use App\Enums\Concerns\HasSelectOptions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * One subtest of a Try Out. Listening, Reading, Math, Structure (TOEFL ITP) and the three Tes Bakat Skolastik
 * subtests are objective (auto scored); Writing and Speaking are assessed by AI.
 */
enum TryoutSkill: string implements HasColor, HasLabel
{
    use HasSelectOptions;

    case Listening = 'listening';
    case Reading = 'reading';
    case Writing = 'writing';
    case Speaking = 'speaking';
    case Math = 'math';
    case Structure = 'structure';
    case Verbal = 'verbal';
    case Quantitative = 'quantitative';
    case Reasoning = 'reasoning';

    /**
     * Get the label shown to mentees and admins.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Listening => 'Listening',
            self::Reading => 'Reading',
            self::Writing => 'Writing',
            self::Speaking => 'Speaking',
            self::Math => 'Math',
            self::Structure => 'Structure & Written Expression',
            self::Verbal => 'Verbal',
            self::Quantitative => 'Kuantitatif',
            self::Reasoning => 'Penalaran',
        };
    }

    /**
     * Get the Filament color of the skill badge.
     */
    public function getColor(): string
    {
        return match ($this) {
            self::Listening => 'info',
            self::Reading => 'success',
            self::Writing => 'warning',
            self::Speaking => 'danger',
            self::Math, self::Quantitative => 'gray',
            self::Structure => 'primary',
            self::Verbal => 'success',
            self::Reasoning => 'warning',
        };
    }

    /**
     * Whether answers are checked against a key (no AI).
     */
    public function isObjective(): bool
    {
        return ! in_array($this, [self::Writing, self::Speaking], true);
    }

    /**
     * Heroicon name used on cards and steppers.
     */
    public function icon(): string
    {
        return match ($this) {
            self::Listening => 'speaker-wave',
            self::Reading => 'book-open',
            self::Writing => 'pencil-square',
            self::Speaking => 'microphone',
            self::Math, self::Quantitative => 'calculator',
            self::Structure => 'pencil-square',
            self::Verbal => 'book-open',
            self::Reasoning => 'puzzle-piece',
        };
    }

    /**
     * Default question count of a new section.
     */
    public function defaultQuestionCount(): int
    {
        return match ($this) {
            self::Listening, self::Reading => 40,
            self::Writing => 2,
            self::Speaking => 3,
            self::Math => 44,
            self::Structure => 40,
            self::Verbal, self::Quantitative, self::Reasoning => 30,
        };
    }

    /**
     * Default duration in minutes of a new section.
     */
    public function defaultMinutes(): int
    {
        return match ($this) {
            self::Listening => 30,
            self::Reading, self::Writing => 60,
            self::Speaking => 14,
            self::Math => 70,
            self::Structure => 25,
            self::Verbal, self::Quantitative, self::Reasoning => 30,
        };
    }

    /**
     * Label of this skill in one exam: the SAT Reading section is "Reading and Writing".
     */
    public function labelFor(?TryoutExamType $exam_type): string
    {
        return $this === self::Reading && $exam_type === TryoutExamType::Sat ? 'Reading and Writing' : $this->getLabel();
    }

    /**
     * Name of one item of this skill shown to mentees ("Task 1", "Part 2", "Soal 3").
     */
    public function itemLabel(int $number): string
    {
        return match ($this) {
            self::Writing => 'Task '.$number,
            self::Speaking => 'Part '.$number,
            default => 'Soal '.$number,
        };
    }
}
