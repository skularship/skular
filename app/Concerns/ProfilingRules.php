<?php

namespace App\Concerns;

use App\Enums\CampusType;
use App\Enums\EducationLevel;
use App\Enums\LocationScope;
use App\Enums\StudyField;
use App\Models\Cluster;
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
     * Get the validation rules for a single profiling step or for the whole wizard.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function profilingRules(?string $step = null): array
    {
        $rules = [
            'level' => ['required', Rule::enum(EducationLevel::class)],
            'age' => ['required', 'integer', 'min:15', 'max:60'],
            'gpa' => ['required', 'numeric', 'min:0', 'max:4'],
            'has_sktm' => ['required', 'boolean'],
            'desired_level' => ['required', Rule::enum(EducationLevel::class)],
            'desired_location' => [
                'required',
                Rule::enum(LocationScope::class)->only(LocationScope::studyDestinations()),
            ],
            'cluster' => [
                'required',
                'integer',
                Rule::exists(Cluster::class, 'id')->where('is_active', true),
            ],
            // Data beasiswa 2026-12-08: one step "Kampus & jurusan" (key study_field) with its own sub-answers.
            'study_field' => ['required', Rule::enum(StudyField::class)],
            'campus_type' => ['required', Rule::enum(CampusType::class)],
            'campus_name' => ['nullable', 'string', 'max:120'],
            'major' => ['nullable', 'string', 'max:120'],
            'province' => ['nullable', 'string', Rule::in((array) config('regions.provinces', []))],
            'phone' => ['required', 'string', 'min:10', 'max:15', 'regex:/^[0-9+\-\s]+$/'],
        ];

        if ($step === null) {
            return $rules;
        }

        if ($step === 'study_field') {
            return array_intersect_key($rules, array_flip(['study_field', ...self::STUDY_FIELD_PARTS]));
        }

        return [$step => $rules[$step]];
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
            'gpa' => 'IPK',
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
