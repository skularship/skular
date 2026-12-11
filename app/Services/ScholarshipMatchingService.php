<?php

namespace App\Services;

use App\Contracts\ScholarshipMatchingServiceInterface;
use App\Data\MatchReasonData;
use App\Data\ScholarshipData;
use App\Data\ScholarshipMatchData;
use App\Data\UserProfileData;
use App\Enums\CampusType;
use App\Enums\DoubleFunding;
use App\Enums\LocationScope;
use App\Enums\MatchTier;
use App\Enums\ScholarshipStatus;
use App\Enums\SpecialGroup;
use App\Enums\StudyField;
use App\Models\Scholarship;
use App\Support\LanguageScore;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ScholarshipMatchingService implements ScholarshipMatchingServiceInterface
{
    /**
     * Weight of each core eligibility criterion in the match score.
     */
    private const WEIGHT_GPA = 40;

    private const WEIGHT_AGE = 30;

    /**
     * Weight of a scholarship limited to one gender (revisi 2026-12-09).
     */
    private const WEIGHT_GENDER = 30;

    private const WEIGHT_SKTM = 30;

    /** Weight of the semester requirement (revisi 2026-12-07), only counted when both sides are known. */
    private const WEIGHT_SEMESTER = 30;

    /**
     * Weight of the school grade / graduate limit and of a minimum language score (revisi 2026-12-10).
     */
    private const WEIGHT_GRADE = 30;

    private const WEIGHT_LANGUAGE = 20;

    /**
     * Weight of the study field, campus kind and province limits (data beasiswa 2026-12-08).
     */
    private const WEIGHT_FIELD = 40;

    private const WEIGHT_CAMPUS = 30;

    private const WEIGHT_PROVINCE = 30;

    /**
     * Weight of the destination country (permintaan Farhan 2026-12-11). A preference, not a requirement: another
     * country only caps the tier at "Cocok".
     */
    private const WEIGHT_COUNTRY = 20;

    /**
     * Weight of the double funding rule, only counted when the mentee answered whether they hold another scholarship.
     */
    private const WEIGHT_DOUBLE_FUNDING = 30;

    /**
     * Bonuses applied when the scholarship also fits the mentee's preferences.
     */
    private const BONUS_CLUSTER = 10;

    private const BONUS_DESIRED_LEVEL = 5;

    /** A disability lane for a mentee who said they have a disability. */
    private const BONUS_DISABILITY_LANE = 5;

    /**
     * Penalties applied when the registration window is tight or already closed.
     */
    private const PENALTY_DEADLINE_SOON = 10;

    private const PENALTY_DEADLINE_PASSED = 25;

    /**
     * Number of days left that counts as an urgent deadline.
     */
    private const URGENT_DEADLINE_DAYS = 7;

    /**
     * Match available scholarships against the mentee profile.
     *
     * Education level (current or aimed-for, UserProfileData::eligibleLevelValues()) and location scope are hard filters. GPA, age, SKTM,
     * semester, study field, campus kind and province (data beasiswa 2026-12-08) make a scholarship "Kurang Cocok" when
     * the mentee does not meet them; deadline, cluster and desired level only affect the score and reasons so the
     * mentee always sees why a scholarship is (not) a fit. A scholarship whose limits were never checked is at most
     * "Cocok".
     *
     * @return Collection<int, ScholarshipMatchData>
     */
    public function match(UserProfileData $profile_data): Collection
    {
        $candidates = Scholarship::query()
            ->where('status', ScholarshipStatus::Active)
            ->whereNull('duplicate_of_id')
            ->whereIn('level', $profile_data->eligibleLevelValues())
            ->where(function (Builder $query) use ($profile_data): void {
                // Only a study-destination scope (dalam/luar negeri) can rule a
                // scholarship out. A null scope, or a funding category stored in
                // the same column (Penuh, Parsial, Tunjangan saja — what most
                // production records hold), says nothing about where the mentee
                // studies, so those scholarships stay candidates. Stored values
                // are compared, not enum objects, so SQLite and MySQL agree.
                $query->whereNull('scope')
                    ->orWhereNotIn('scope', array_map(
                        fn (LocationScope $destination): string => $destination->value,
                        LocationScope::studyDestinations(),
                    ))
                    ->orWhere('scope', $profile_data->desired_location->value);
            })
            ->orderBy('closing_date')
            ->get();

        return $candidates
            ->map(fn (Scholarship $scholarship): ScholarshipMatchData => $this->evaluate($profile_data, $scholarship))
            ->sortByDesc(fn (ScholarshipMatchData $match): array => [$match->tier->weight(), $match->score])
            ->values();
    }

    /**
     * Evaluate one scholarship for the mentee, as shown on its detail page.
     *
     * @param  UserProfileData  $profile_data  The mentee profile.
     * @param  Scholarship  $scholarship  The scholarship being viewed.
     * @return ScholarshipMatchData|null Tier and reasons, or null when the scholarship is not a candidate.
     */
    public function matchOne(UserProfileData $profile_data, Scholarship $scholarship): ?ScholarshipMatchData
    {
        if (! $this->isCandidate($profile_data, $scholarship)) {
            return null;
        }

        return $this->evaluate($profile_data, $scholarship);
    }

    /**
     * {@inheritDoc}
     */
    public function outOfScopeReason(UserProfileData $profile_data, Scholarship $scholarship): string
    {
        if ($scholarship->status !== ScholarshipStatus::Active) {
            return __('Beasiswa ini sedang tidak aktif di Skular.');
        }

        if (! in_array($scholarship->level->value, $profile_data->eligibleLevelValues(), true)) {
            return __('Beasiswa ini untuk jenjang :level, kamu cari :desired.', [
                'level' => $scholarship->level->getLabel(),
                'desired' => $profile_data->desired_level->getLabel(),
            ]);
        }

        if ($scholarship->scope !== null && $scholarship->scope->isStudyDestination() && $scholarship->scope !== $profile_data->desired_location) {
            return __('Beasiswa ini untuk kuliah di :scope, kamu pilih :desired.', [
                'scope' => mb_strtolower($scholarship->scope->getLabel()),
                'desired' => mb_strtolower($profile_data->desired_location->getLabel()),
            ]);
        }

        return __('Beasiswa ini belum bisa dicocokkan dengan profilmu.');
    }

    /**
     * Apply the hard filters of match() to an already loaded scholarship.
     */
    private function isCandidate(UserProfileData $profile_data, Scholarship $scholarship): bool
    {
        if ($scholarship->status !== ScholarshipStatus::Active) {
            return false;
        }

        if (! in_array($scholarship->level->value, $profile_data->eligibleLevelValues(), true)) {
            return false;
        }

        // Mirrors the query in match(): only a study-destination scope can rule
        // a scholarship out, and only when it differs from the preference.
        return $scholarship->scope === null
            || ! $scholarship->scope->isStudyDestination()
            || $scholarship->scope === $profile_data->desired_location;
    }

    /**
     * Whether the mentee fits the school grade / graduate limit (revisi 2026-12-10); null when it cannot be told yet.
     */
    private function gradeFit(UserProfileData $profile_data, Scholarship $scholarship): ?bool
    {
        $grades = $scholarship->schoolGrades();
        $years = $scholarship->max_graduate_years;

        if ($profile_data->level->isSchool() && $profile_data->school_grade !== null) {
            return $grades === [] || in_array($profile_data->school_grade, $grades, true);
        }

        if ($profile_data->isGraduated()) {
            return $years === null
                ? $grades === []
                : (int) now()->year - (int) $profile_data->graduation_year <= $years;
        }

        // In college and still studying: past school, but when they finished school is not known.
        if (ProfilingService::isCollegeLevel($profile_data->level)) {
            return $years === null ? false : null;
        }

        return null;
    }

    /**
     * Score a single scholarship against the mentee profile.
     */
    private function evaluate(UserProfileData $profile_data, Scholarship $scholarship): ScholarshipMatchData
    {
        $reasons = [];
        $earned = 0;
        $available = 0;
        $meets_eligibility = true;

        // Grade point average, or the report grade for a school / first semester student (keputusan Farhan
        // 2026-12-08: they have no IPK yet, so an IPK minimum only informs and minimum_report is what counts).
        $minimum_gpa = $scholarship->minimumGpa();
        $minimum_report = $scholarship->minimum_report;

        if ($profile_data->usesReportGrade()) {
            if ($minimum_report === null) {
                $reasons[] = new MatchReasonData(
                    'Nilai',
                    $minimum_gpa === null
                        ? 'Tidak ada batasan nilai minimum.'
                        : sprintf('Syarat IPK minimum %s berlaku setelah kamu punya IPK.', number_format($minimum_gpa, 2)),
                    true,
                    informational: true,
                );
            } else {
                $available += self::WEIGHT_GPA;
                $report = $profile_data->report_average;
                $report_satisfied = $report !== null && $report >= $minimum_report;

                if ($report_satisfied) {
                    $earned += self::WEIGHT_GPA;
                } else {
                    $meets_eligibility = false;
                }

                $reasons[] = new MatchReasonData(
                    'Nilai',
                    sprintf(
                        'Rata-rata rapormu (%s) %s syarat minimum (%d).',
                        $report === null ? 'belum diisi' : rtrim(rtrim(number_format($report, 2, ',', ''), '0'), ','),
                        $report_satisfied ? 'memenuhi' : 'belum memenuhi',
                        $minimum_report,
                    ),
                    $report_satisfied,
                );
            }
        } elseif ($minimum_gpa === null) {
            $reasons[] = new MatchReasonData('IPK', 'Tidak ada batasan IPK minimum.', true, informational: true);
        } else {
            $available += self::WEIGHT_GPA;
            $gpa = $profile_data->gpa;
            $gpa_satisfied = $gpa !== null && $gpa >= $minimum_gpa;

            if ($gpa_satisfied) {
                $earned += self::WEIGHT_GPA;
            }

            $reasons[] = new MatchReasonData(
                'IPK',
                sprintf(
                    'IPK kamu (%s) %s syarat minimum (%s).',
                    $gpa === null ? 'belum tersedia' : number_format($gpa, 2),
                    $gpa_satisfied ? 'memenuhi' : 'belum memenuhi',
                    number_format($minimum_gpa, 2),
                ),
                $gpa_satisfied,
            );

            if (! $gpa_satisfied) {
                $meets_eligibility = false;
            }
        }

        // Age.
        $maximum_age = $scholarship->maximum_age;

        if ($maximum_age === null) {
            $reasons[] = new MatchReasonData('Usia', 'Tidak ada batasan usia maksimal.', true, informational: true);
        } else {
            $available += self::WEIGHT_AGE;
            $age_satisfied = $profile_data->age > 0 && $profile_data->age <= $maximum_age;

            if ($age_satisfied) {
                $earned += self::WEIGHT_AGE;
            }

            $reasons[] = new MatchReasonData(
                'Usia',
                $age_satisfied
                    ? sprintf('Usia kamu (%d tahun) memenuhi syarat maksimal (%d tahun).', $profile_data->age, $maximum_age)
                    : sprintf('Usia kamu (%d tahun) melebihi batas maksimal (%d tahun).', $profile_data->age, $maximum_age),
                $age_satisfied,
            );

            if (! $age_satisfied) {
                $meets_eligibility = false;
            }
        }

        // Gender (revisi 2026-12-09): only a scholarship limited to one gender says anything. A mentee who has not
        // answered is not ruled out (the answer is optional), but the match stays at most "Cocok" below.
        $gender_unknown = false;

        if ($scholarship->gender !== null) {
            $label = mb_strtolower($scholarship->gender->getLabel());

            if ($profile_data->gender === null) {
                $gender_unknown = true;
                $reasons[] = new MatchReasonData('Jenis kelamin', sprintf('Khusus %s. Isi jenis kelaminmu di Profil Diri biar pasti.', $label), true, informational: true);
            } else {
                $available += self::WEIGHT_GENDER;
                $gender_satisfied = $profile_data->gender === $scholarship->gender;

                if ($gender_satisfied) {
                    $earned += self::WEIGHT_GENDER;
                } else {
                    $meets_eligibility = false;
                }

                $reasons[] = new MatchReasonData('Jenis kelamin', sprintf('Khusus %s.', $label), $gender_satisfied);
            }
        }

        // Current semester (revisi 2026-12-07).
        $semester_label = $scholarship->semesterLabel();

        if ($semester_label === null) {
            $reasons[] = new MatchReasonData('Semester', 'Tidak ada batasan semester.', true, informational: true);
        } elseif ($profile_data->level->isSchool() && ! $scholarship->level->isSchool()) {
            // Revisi 2026-12-10: a school student (or fresh graduate) starts college at semester 1,
            // so a scholarship for later semesters cannot be met yet.
            $available += self::WEIGHT_SEMESTER;
            $semester_satisfied = $scholarship->acceptsSemester(1);

            if ($semester_satisfied) {
                $earned += self::WEIGHT_SEMESTER;
            } else {
                $meets_eligibility = false;
            }

            $reasons[] = new MatchReasonData(
                'Semester',
                $semester_satisfied
                    ? sprintf('Beasiswa ini untuk %s, bisa kamu ikuti begitu mulai kuliah.', $semester_label)
                    : sprintf('Kamu belum kuliah, beasiswa ini untuk mahasiswa %s.', $semester_label),
                $semester_satisfied,
            );
        } elseif ($profile_data->current_semester === null) {
            $reasons[] = new MatchReasonData('Semester', sprintf('Beasiswa ini untuk %s. Isi semestermu di Profil Diri biar bisa dicek.', $semester_label), true, informational: true);
        } else {
            $available += self::WEIGHT_SEMESTER;
            $semester_satisfied = $scholarship->acceptsSemester($profile_data->current_semester);

            if ($semester_satisfied) {
                $earned += self::WEIGHT_SEMESTER;
            } else {
                $meets_eligibility = false;
            }

            $reasons[] = new MatchReasonData(
                'Semester',
                sprintf('Kamu semester %d, beasiswa ini untuk %s.', $profile_data->current_semester, $semester_label),
                $semester_satisfied,
            );
        }

        // School grade or graduates (revisi 2026-12-10), e.g. "kelas 12 atau lulusan maksimal 2 tahun terakhir".
        $grade_label = $scholarship->schoolGradeLabel();

        if ($grade_label !== null) {
            $grade_fit = $this->gradeFit($profile_data, $scholarship);
            $you = match (true) {
                $profile_data->level->isSchool() && $profile_data->school_grade !== null => sprintf('kamu kelas %d', $profile_data->school_grade),
                $profile_data->graduation_year !== null => sprintf('kamu lulus %d', $profile_data->graduation_year),
                default => sprintf('kamu sudah %s', $profile_data->level->label()),
            };

            if ($grade_fit === null) {
                $reasons[] = new MatchReasonData('Kelas', sprintf('Beasiswa ini untuk %s. Isi kelas atau tahun lulusmu di Profil Diri biar bisa dicek.', $grade_label), true, informational: true);
            } else {
                $available += self::WEIGHT_GRADE;

                if ($grade_fit) {
                    $earned += self::WEIGHT_GRADE;
                } else {
                    $meets_eligibility = false;
                }

                $reasons[] = new MatchReasonData('Kelas', sprintf('Beasiswa ini untuk %s, %s.', $grade_label, $you), $grade_fit);
            }
        }

        // Minimum language score (revisi 2026-12-10): read from what the mentee wrote in Tes Bahasa. A score below the
        // minimum keeps the match at most "Cocok" (a test can be taken again), it never rules the scholarship out.
        $language_short = false;
        $minimums = $scholarship->languageMinimums();

        if ($minimums !== []) {
            $line = LanguageScore::line($minimums);
            $known = array_intersect_key($profile_data->language_scores, $minimums);

            if ($known === []) {
                $reasons[] = new MatchReasonData('Skor bahasa', sprintf('Butuh %s. Tulis skormu di langkah Tes Bahasa biar bisa dicek.', $line), true, informational: true);
            } else {
                $available += self::WEIGHT_LANGUAGE;
                $language_met = collect($known)->contains(fn (float $score, string $key): bool => $score >= $minimums[$key]);
                $yours = LanguageScore::line($known);

                if ($language_met) {
                    $earned += self::WEIGHT_LANGUAGE;
                } else {
                    $language_short = true;
                }

                $reasons[] = new MatchReasonData(
                    'Skor bahasa',
                    $language_met
                        ? sprintf('Skormu (%s) memenuhi syarat %s.', $yours, $line)
                        : sprintf('Skormu (%s) belum sampai %s. Masih bisa tes ulang.', $yours, $line),
                    $language_met,
                );
            }
        }

        // Groups the scholarship is only for (revisi 2026-12-10). Skular does not ask about them (several are
        // sensitive data), so the limit is explained and the match is never called "Sangat Cocok".
        $groups = $scholarship->specialGroups();

        if ($groups !== []) {
            $group_labels = implode(' atau ', array_map(fn (SpecialGroup $group): string => $group->label(), $groups));

            // Permintaan Farhan 2026-12-11: disability is the one group the mentee may answer (optional, sensitive).
            if (in_array(SpecialGroup::Disabilitas, $groups, true) && $profile_data->has_disability === true) {
                $groups = [];
                $reasons[] = new MatchReasonData('Khusus', sprintf('Khusus %s, dan kamu termasuk.', $group_labels), true);
            } elseif ($groups === [SpecialGroup::Disabilitas] && $profile_data->has_disability === false) {
                $meets_eligibility = false;
                $reasons[] = new MatchReasonData('Khusus', 'Beasiswa ini khusus penyandang disabilitas.', false);
            } else {
                $reasons[] = new MatchReasonData('Khusus', sprintf('Khusus %s. Pastikan kamu termasuk ya.', $group_labels), true, informational: true);
            }
        }

        // Double funding (permintaan Farhan 2026-12-11): only what the source states; the mentee's answer is optional.
        if ($scholarship->double_funding === DoubleFunding::TidakBoleh) {
            if ($profile_data->other_scholarship === null) {
                $reasons[] = new MatchReasonData('Beasiswa lain', 'Tidak boleh sambil menerima beasiswa lain.', true, informational: true);
            } else {
                $available += self::WEIGHT_DOUBLE_FUNDING;
                $single_satisfied = ! $profile_data->other_scholarship;

                if ($single_satisfied) {
                    $earned += self::WEIGHT_DOUBLE_FUNDING;
                } else {
                    $meets_eligibility = false;
                }

                $reasons[] = new MatchReasonData(
                    'Beasiswa lain',
                    $single_satisfied
                        ? 'Tidak boleh double funding, dan kamu sedang tidak menerima beasiswa lain.'
                        : 'Tidak boleh sambil menerima beasiswa lain, sedangkan kamu sedang menerimanya. Cek aturannya di situs resmi.',
                    $single_satisfied,
                );
            }
        } elseif ($scholarship->double_funding === DoubleFunding::Boleh) {
            $reasons[] = new MatchReasonData('Beasiswa lain', 'Boleh diterima bersamaan dengan beasiswa lain.', true, informational: true);
        }

        // SKTM / KHI letter.
        if ($scholarship->sktm_require) {
            $available += self::WEIGHT_SKTM;
            $sktm_satisfied = $profile_data->has_sktm;

            if ($sktm_satisfied) {
                $earned += self::WEIGHT_SKTM;
            }

            $reasons[] = new MatchReasonData(
                'SKTM/KHI',
                $sktm_satisfied
                    ? 'Kamu punya SKTM/KHI yang dipersyaratkan.'
                    : 'Beasiswa ini memerlukan SKTM/KHI yang belum kamu punya.',
                $sktm_satisfied,
            );

            if (! $sktm_satisfied) {
                $meets_eligibility = false;
            }
        } else {
            $reasons[] = new MatchReasonData('SKTM/KHI', 'Tidak memerlukan SKTM/KHI.', true, informational: true);
        }

        // Data beasiswa 2026-12-08: study field, campus kind, campus list and province. A limit the mentee did not
        // answer yet is explained, never held against them; a campus name that is not on the list only asks to check.
        $needs_check = false;
        $fields = $scholarship->acceptedStudyFields();

        if ($fields !== []) {
            $field_labels = implode(', ', array_map(fn (StudyField $field): string => $field->label(), $fields));

            if ($profile_data->study_field === null) {
                $reasons[] = new MatchReasonData('Jurusan', sprintf('Beasiswa ini untuk rumpun %s. Isi jurusanmu di Profil Diri biar bisa dicek.', $field_labels), true, informational: true);
            } else {
                $available += self::WEIGHT_FIELD;
                $field_satisfied = in_array($profile_data->study_field, $fields, true);

                if ($field_satisfied) {
                    $earned += self::WEIGHT_FIELD;
                } else {
                    $meets_eligibility = false;
                }

                $reasons[] = new MatchReasonData(
                    'Jurusan',
                    $field_satisfied
                        ? sprintf('Rumpun jurusanmu (%s) diterima beasiswa ini.', $profile_data->study_field->label())
                        : sprintf('Beasiswa ini hanya untuk rumpun %s, jurusanmu %s.', $field_labels, $profile_data->study_field->label()),
                    $field_satisfied,
                );
            }
        }

        // The campus limits are about the mentee's own campus only for a scholarship at the level they study now;
        // otherwise (e.g. aiming for S2, or still at school) they are about the campus they will choose. Revisi
        // 2026-12-11: a mentee looking for the next level names the campus they aim for (place step), so a limit
        // that campus misses only asks them to check (max Cocok), it never rules the scholarship out.
        // A campus answered before the place step (campus_is_target null) keeps its old meaning: the current one.
        $transition = $profile_data->campus_is_target === true;
        $known_campus = $profile_data->campus_type !== null && $profile_data->campus_type !== CampusType::Belum;
        $own_campus = ! $transition
            && ProfilingService::isCollegeLevel($profile_data->level)
            && in_array($scholarship->level, $profile_data->level->matchingLevels(), true)
            && $known_campus;
        $target_campus = $transition
            && $known_campus
            && (in_array($scholarship->level, $profile_data->desired_level->matchingLevels(), true) || $profile_data->level->isSchool());
        $types = $scholarship->acceptedCampusTypes();

        if ($types !== []) {
            $type_labels = implode(' atau ', array_map(fn (CampusType $type): string => $type->label(), $types));

            if ($target_campus) {
                $type_satisfied = in_array($profile_data->campus_type, $types, true);

                if (! $type_satisfied) {
                    $needs_check = true;
                }

                $reasons[] = new MatchReasonData(
                    'Kampus',
                    $type_satisfied
                        ? sprintf('Kampus tujuanmu (%s) diterima beasiswa ini.', $profile_data->campus_type->label())
                        : sprintf('Beasiswa ini hanya untuk kampus %s, kampus tujuanmu %s.', $type_labels, $profile_data->campus_type->label()),
                    $type_satisfied,
                );
            } elseif (! $own_campus) {
                $reasons[] = new MatchReasonData('Kampus', sprintf('Beasiswa ini untuk kampus %s. Pastikan kampus tujuanmu termasuk.', $type_labels), true, informational: true);
            } else {
                $available += self::WEIGHT_CAMPUS;
                $type_satisfied = in_array($profile_data->campus_type, $types, true);

                if ($type_satisfied) {
                    $earned += self::WEIGHT_CAMPUS;
                } else {
                    $meets_eligibility = false;
                }

                $reasons[] = new MatchReasonData(
                    'Kampus',
                    $type_satisfied
                        ? sprintf('Kampusmu (%s) diterima beasiswa ini.', $profile_data->campus_type->label())
                        : sprintf('Beasiswa ini hanya untuk kampus %s, kampusmu %s.', $type_labels, $profile_data->campus_type->label()),
                    $type_satisfied,
                );
            }
        }

        $campuses = $scholarship->campusList();

        if ($campuses !== []) {
            $shown = implode(', ', array_slice($campuses, 0, 5)).(count($campuses) > 5 ? sprintf(' dan %d lainnya', count($campuses) - 5) : '');

            if ($target_campus && filled($profile_data->campus_name)) {
                $accepted = $scholarship->acceptsCampus($profile_data->campus_name);
                $needs_check = $needs_check || ! $accepted;
                $reasons[] = new MatchReasonData(
                    'Kampus mitra',
                    $accepted
                        ? 'Kampus tujuanmu termasuk kampus yang diterima.'
                        : sprintf('Kampus tujuanmu belum ada di daftar kampus yang diterima (%s).', $shown),
                    $accepted,
                );
            } elseif (! $own_campus || blank($profile_data->campus_name)) {
                $reasons[] = new MatchReasonData('Kampus mitra', sprintf('Hanya untuk kampus tertentu: %s.', $shown), true, informational: true);
            } elseif ($scholarship->acceptsCampus($profile_data->campus_name)) {
                $reasons[] = new MatchReasonData('Kampus mitra', 'Kampusmu termasuk kampus yang diterima.', true);
            } else {
                $needs_check = true;
                $reasons[] = new MatchReasonData('Kampus mitra', sprintf('Kampusmu belum ketemu di daftar kampus yang diterima (%s). Cek lagi di situs resmi.', $shown), false);
            }
        }

        $provinces = $scholarship->provinceList();

        if ($provinces !== []) {
            $province_labels = implode(', ', $provinces);

            if (blank($profile_data->province)) {
                $reasons[] = new MatchReasonData('Domisili', sprintf('Beasiswa ini untuk warga %s. Isi provinsimu di Profil Diri biar bisa dicek.', $province_labels), true, informational: true);
            } else {
                $available += self::WEIGHT_PROVINCE;
                $province_satisfied = in_array($profile_data->province, $provinces, true);

                if ($province_satisfied) {
                    $earned += self::WEIGHT_PROVINCE;
                } else {
                    $meets_eligibility = false;
                }

                $reasons[] = new MatchReasonData(
                    'Domisili',
                    $province_satisfied
                        ? sprintf('Domisilimu (%s) termasuk wilayah beasiswa ini.', $profile_data->province)
                        : sprintf('Beasiswa ini untuk warga %s, domisilimu %s.', $province_labels, $profile_data->province),
                    $province_satisfied,
                );
            }
        }

        // Destination country (permintaan Farhan 2026-12-11): a programme in one or a few countries.
        $countries = $scholarship->destinationCountries();
        $other_country = false;

        if ($countries !== []) {
            $country_labels = implode(', ', $countries);

            if ($profile_data->desired_countries === []) {
                $reasons[] = new MatchReasonData('Negara', sprintf('Kuliahnya di %s.', $country_labels), true, informational: true);
            } else {
                $available += self::WEIGHT_COUNTRY;
                $country_satisfied = array_intersect($countries, $profile_data->desired_countries) !== [];

                if ($country_satisfied) {
                    $earned += self::WEIGHT_COUNTRY;
                } else {
                    $other_country = true;
                }

                $reasons[] = new MatchReasonData(
                    'Negara',
                    $country_satisfied
                        ? sprintf('Kuliahnya di %s, sesuai negara tujuanmu.', $country_labels)
                        : sprintf('Kuliahnya di %s, bukan negara tujuanmu (%s).', $country_labels, implode(', ', $profile_data->desired_countries)),
                    $country_satisfied,
                );
            }
        }

        // Limits nobody checked yet are not proof of a fit: such a scholarship is never called "Sangat Cocok".
        if (! $scholarship->eligibilityChecked()) {
            $needs_check = true;
            $reasons[] = new MatchReasonData('Syarat', 'Syarat lengkapnya masih kami cek. Baca juga di situs resminya ya.', true, informational: true);
        }

        // Bonuses.
        $bonus = 0;

        if ($scholarship->cluster_id !== null && $scholarship->cluster_id === $profile_data->cluster_id) {
            $bonus += self::BONUS_CLUSTER;
            $reasons[] = new MatchReasonData(
                'Bidang',
                sprintf('Bidang %s sesuai dengan minatmu.', $profile_data->cluster_name ?? 'studi'),
                true,
                informational: true,
            );
        }

        if ($scholarship->disability_lane && $profile_data->has_disability === true) {
            $bonus += self::BONUS_DISABILITY_LANE;
            $reasons[] = new MatchReasonData('Disabilitas', 'Ada jalur atau kuota khusus penyandang disabilitas.', true, informational: true);
        }

        if ($scholarship->level === $profile_data->desired_level) {
            $bonus += self::BONUS_DESIRED_LEVEL;
            $reasons[] = new MatchReasonData(
                'Jenjang tujuan',
                sprintf('Sesuai dengan jenjang %s yang kamu incar.', $scholarship->level->label()),
                true,
                informational: true,
            );
        }

        // Education level is always satisfied because it is a hard filter.
        $reasons[] = new MatchReasonData(
            'Jenjang',
            sprintf('Jenjang %s sesuai dengan beasiswa ini.', $scholarship->level->label()),
            true,
            informational: true,
        );

        if ($scholarship->scope?->isStudyDestination()) {
            $reasons[] = new MatchReasonData(
                'Lokasi',
                sprintf('Beasiswa %s sesuai dengan preferensimu.', mb_strtolower($scholarship->scope->label())),
                true,
                informational: true,
            );
        }

        // Deadline.
        $penalty = 0;
        $deadline_urgent = false;
        $days_remaining = $scholarship->daysRemaining();

        if ($scholarship->closing_date !== null) {
            if (! $scholarship->isOpen()) {
                // Keputusan Farhan 2026-12-09: "cocok" means the requirements are met, so a closed cycle only lowers
                // the order (open ones first) and never the tier; the mentee can prepare for the next cycle.
                $penalty += self::PENALTY_DEADLINE_PASSED;
                $reasons[] = new MatchReasonData('Jadwal', 'Belum dibuka lagi. Siapkan dari sekarang untuk pendaftaran berikutnya.', true, informational: true);
            } elseif ($days_remaining !== null && $days_remaining <= self::URGENT_DEADLINE_DAYS) {
                $penalty += self::PENALTY_DEADLINE_SOON;
                $deadline_urgent = true;
                $reasons[] = new MatchReasonData(
                    'Deadline',
                    sprintf('Pendaftaran ditutup dalam %d hari. Segera siapkan berkasmu.', $days_remaining),
                    false,
                );
            } else {
                $reasons[] = new MatchReasonData(
                    'Deadline',
                    sprintf('Masih ada %d hari untuk mendaftar.', $days_remaining ?? 0),
                    true,
                    informational: true,
                );
            }
        }

        $base_score = $available === 0 ? 100 : (int) round($earned / $available * 100);
        $score = max(0, min(100, $base_score + $bonus - $penalty));

        $tier = match (true) {
            ! $meets_eligibility => MatchTier::Low,
            $deadline_urgent, $needs_check, $gender_unknown, $language_short, $groups !== [], $other_country => MatchTier::Good,
            default => MatchTier::VeryGood,
        };

        return new ScholarshipMatchData(
            scholarship: ScholarshipData::fromModel($scholarship),
            score: $score,
            tier: $tier,
            reasons: $reasons,
        );
    }
}
