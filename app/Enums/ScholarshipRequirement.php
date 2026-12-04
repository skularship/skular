<?php

namespace App\Enums;

use App\Enums\Concerns\HasSelectOptions;
use Filament\Support\Contracts\HasLabel;

/**
 * Requirement tags of a scholarship (`scholarships.requirement_tags`), used by the "Syarat" filter on Beasiswa and by
 * "Syarat paling sedikit". Grouped like common Indonesian scholarship portals: tests, documents, selection.
 */
enum ScholarshipRequirement: string implements HasLabel
{
    use HasSelectOptions;

    case Ielts = 'ielts';
    case ToeflIbt = 'toefl_ibt';
    case ToeflItp = 'toefl_itp';
    case Duolingo = 'duolingo';
    case Toeic = 'toeic';
    case Sat = 'sat';
    case Gre = 'gre';
    case Gmat = 'gmat';
    case LoaUnconditional = 'loa_unconditional';
    case LoaConditional = 'loa_conditional';
    case Recommendation = 'rekomendasi';
    case Essay = 'esai';
    case Interview = 'wawancara';
    case Portfolio = 'portofolio';
    case ResearchProposal = 'proposal';
    case Cv = 'cv';
    case Achievement = 'prestasi';
    case Sktm = 'sktm';
    case HealthCertificate = 'surat_sehat';

    /**
     * Get the Indonesian label shown to mentees and in the Filament admin.
     *
     * @return string Human readable label.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Ielts => 'IELTS',
            self::ToeflIbt => 'TOEFL iBT',
            self::ToeflItp => 'TOEFL ITP',
            self::Duolingo => 'Duolingo English Test',
            self::Toeic => 'TOEIC',
            self::Sat => 'SAT',
            self::Gre => 'GRE',
            self::Gmat => 'GMAT',
            self::LoaUnconditional => 'LoA unconditional',
            self::LoaConditional => 'LoA conditional',
            self::Recommendation => 'Surat rekomendasi',
            self::Essay => 'Esai / motivation letter',
            self::Interview => 'Wawancara',
            self::Portfolio => 'Portofolio',
            self::ResearchProposal => 'Proposal penelitian',
            self::Cv => 'CV',
            self::Achievement => 'Sertifikat prestasi',
            self::Sktm => 'SKTM / KIP',
            self::HealthCertificate => 'Surat sehat',
        };
    }

    /**
     * Group shown as a heading in the filter: tes | dokumen | seleksi.
     */
    public function group(): string
    {
        return match ($this) {
            self::Ielts, self::ToeflIbt, self::ToeflItp, self::Duolingo, self::Toeic, self::Sat, self::Gre, self::Gmat => 'Tes',
            self::Essay, self::Interview, self::Portfolio, self::ResearchProposal => 'Seleksi',
            default => 'Dokumen',
        };
    }

    /**
     * Whether this tag is a language or academic test score.
     */
    public function isTest(): bool
    {
        return $this->group() === 'Tes';
    }

    /**
     * Every tag grouped for the filter, in display order.
     *
     * @return array<string, array<int, self>>
     */
    public static function grouped(): array
    {
        $groups = ['Tes' => [], 'Dokumen' => [], 'Seleksi' => []];

        foreach (self::cases() as $case) {
            $groups[$case->group()][] = $case;
        }

        return $groups;
    }

    /**
     * Keep only known tag values, without duplicates.
     *
     * @param  iterable<int, mixed>|null  $values
     * @return array<int, string>
     */
    public static function sanitize(?iterable $values): array
    {
        $tags = [];

        foreach ($values ?? [] as $value) {
            if (is_string($value) && self::tryFrom($value) !== null && ! in_array($value, $tags, true)) {
                $tags[] = $value;
            }
        }

        return $tags;
    }
}
