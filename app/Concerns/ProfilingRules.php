<?php

namespace App\Concerns;

use App\Enums\CampusType;
use App\Enums\EducationLevel;
use App\Enums\Gender;
use App\Enums\LocationScope;
use App\Enums\StudyField;
use App\Models\Cluster;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;

/**
 * Validation rules and attribute names of the profiling wizard questions.
 *
 * Shared by the wizard component and ProfilingService so the browser batch is
 * re-validated with the same rules before it is stored.
 */
trait ProfilingRules
{
    /**
     * Sub-answers asked on the "Kampus & jurusan" step (key study_field) besides the study field itself.
     *
     * @var list<string>
     */
    public const STUDY_FIELD_PARTS = ['campus_type', 'campus_name', 'major', 'province'];

    /**
     * Sub-answers asked on the "Nilai" step (key gpa) besides the IPK: the average report grade (keputusan Farhan
     * 2026-12-08, a student at school or in the first college semester has no IPK yet).
     *
     * @var list<string>
     */
    public const SCORE_PARTS = ['report_average'];

    /**
     * Get the validation rules for a single profiling step or for the whole wizard.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function profilingRules(?string $step = null): array
    {
        $rules = [
            'level' => ['required', Rule::enum(EducationLevel::class)],
            // Keputusan Farhan 2026-12-08: SMP students can be profiled too.
            'age' => ['required', 'integer', 'min:11', 'max:60'],
            // Revisi 2026-12-09: optional, asked with the age for scholarships limited to one gender.
            'gender' => ['nullable', Rule::enum(Gender::class)],
            // Which of the two is required depends on the level and semester (withScoreCheck()).
            'gpa' => ['nullable', 'numeric', 'min:0', 'max:4'],
            'report_average' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'has_sktm' => ['required', 'boolean'],
            // Permintaan Farhan 2026-12-11: optional extras for double funding, disability lanes and destination countries.
            'other_scholarship' => ['nullable', 'boolean'],
            'has_disability' => ['nullable', 'boolean'],
            'desired_countries' => ['nullable', 'array', 'max:5'],
            'desired_countries.*' => ['string', Rule::in((array) config('regions.countries', []))],
            'desired_level' => ['required', Rule::enum(EducationLevel::class)],
            'desired_location' => [
                'required',
                Rule::enum(LocationScope::class)->only(LocationScope::studyDestinations()),
            ],
            // Revisi 2026-12-10 (Farhan "rumpun jangan ditanya dua kali"): the bidang is derived from the rumpun
            // jurusan (ProfilingService::clusterFor()); an older client may still send it.
            'cluster' => [
                'nullable',
                'integer',
                Rule::exists(Cluster::class, 'id')->where('is_active', true),
            ],
            // Data beasiswa 2026-12-08: one step "Kampus & jurusan" (key study_field) with its own sub-answers.
            'study_field' => ['required', Rule::enum(StudyField::class)],
            'campus_type' => ['required', Rule::enum(CampusType::class)],
            'campus_name' => ['nullable', 'string', 'max:120'],
            'major' => ['nullable', 'string', 'max:120'],
            // Keputusan Farhan 2026-12-08: region-specific scholarships need the province, so it is no longer optional.
            'province' => ['required', 'string', Rule::in((array) config('regions.provinces', []))],
            'phone' => ['required', 'string', 'min:10', 'max:15', 'regex:/^[0-9+\-\s]+$/'],
        ];

        if ($step === null) {
            return $rules;
        }

        if ($step === 'study_field') {
            return array_intersect_key($rules, array_flip(['study_field', ...self::STUDY_FIELD_PARTS]));
        }

        if ($step === 'age') {
            return array_intersect_key($rules, array_flip(['age', 'gender', 'has_disability']));
        }

        if ($step === 'has_sktm') {
            return array_intersect_key($rules, array_flip(['has_sktm', 'other_scholarship']));
        }

        if ($step === 'desired_location') {
            return array_intersect_key($rules, array_flip(['desired_location', 'desired_countries', 'desired_countries.*']));
        }

        if ($step === 'gpa') {
            return array_intersect_key($rules, array_flip(['gpa', ...self::SCORE_PARTS]));
        }

        return [$step => $rules[$step]];
    }

    /**
     * Whether a mentee at this level and semester answers the average report grade instead of an IPK.
     *
     * School students (SMP/SMA/SMK) and first semester college students have no IPK yet.
     */
    public static function usesReportGrade(mixed $level, mixed $semester): bool
    {
        $level = $level instanceof EducationLevel ? $level : EducationLevel::tryFrom(is_scalar($level) ? (string) $level : '');

        if ($level === null) {
            return false;
        }

        if ($level->isSchool()) {
            return true;
        }

        return in_array($level, [EducationLevel::D3, EducationLevel::D4, EducationLevel::S1], true)
            && (int) (is_scalar($semester) ? $semester : 0) === 1;
    }

    /**
     * Require the IPK or the report grade, whichever fits the level and semester of the answers.
     *
     * @param  array<string, mixed>  $data
     */
    protected function withScoreCheck(Validator $validator, array $data): Validator
    {
        return $validator->after(function (Validator $validator) use ($data): void {
            $uses_report = self::usesReportGrade($data['level'] ?? null, $data['semester'] ?? null);
            $key = $uses_report ? 'report_average' : 'gpa';

            if (($data[$key] ?? null) === null || $data[$key] === '') {
                $validator->errors()->add($key, $uses_report
                    ? __('Isi rata-rata nilai rapormu dulu ya.')
                    : __('Isi IPK-mu dulu ya.'));
            }
        });
    }

    /**
     * Get friendly attribute names for the profiling steps.
     *
     * @return array<string, string>
     */
    protected function profilingAttributes(): array
    {
        return [
            'level' => 'jenjang pendidikan',
            'age' => 'usia',
            'gender' => 'jenis kelamin',
            'has_disability' => 'status disabilitas',
            'other_scholarship' => 'beasiswa lain',
            'desired_countries' => 'negara tujuan',
            'desired_countries.*' => 'negara tujuan',
            'gpa' => 'IPK',
            'report_average' => 'rata-rata nilai rapor',
            'has_sktm' => 'status SKTM/KHI',
            'desired_level' => 'jenjang yang diinginkan',
            'desired_location' => 'lokasi tujuan',
            'cluster' => 'bidang minat',
            'study_field' => 'rumpun jurusan',
            'campus_type' => 'jenis kampus',
            'campus_name' => 'nama kampus',
            'major' => 'jurusan',
            'province' => 'provinsi',
            'phone' => 'nomor telepon',
        ];
    }
}
