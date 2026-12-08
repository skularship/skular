<?php

namespace App\Services;

use App\Contracts\EntitlementServiceInterface;
use App\Contracts\JourneyContentServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Contracts\LiveMentorContextServiceInterface;
use App\Contracts\TryoutResultServiceInterface;
use App\Data\LiveMentorContextData;
use App\Data\TryoutReviewItemData;
use App\Models\Module;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipStep;
use App\Models\Tryout;
use App\Models\TryoutAttempt;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Throwable;

/**
 * Live Mentor AI page context (revisi 2026-12-05): turns the route the mentee is on, plus the question in view, into a
 * short trusted text for LiveMentorAgent, and builds the profile summary the mentor may look at.
 */
class LiveMentorContextService implements LiveMentorContextServiceInterface
{
    /**
     * Longest passage/script/module text put into the context.
     */
    private const MAX_SOURCE = 3500;

    /**
     * Journey step keys of the overview pages (route journey.step) => Daftar path leg.
     *
     * @var array<string, string>
     */
    private const STEP_LEG = ['l2' => 'nyambung', 'l3a' => 'mimpi', 'l3b' => 'mimpi', 'l5' => 'wawancara'];

    public function __construct(
        private readonly EntitlementServiceInterface $entitlements,
        private readonly TryoutResultServiceInterface $results,
        private readonly JourneyContentServiceInterface $journey_content,
        private readonly JourneyServiceInterface $journey,
    ) {}

    /**
     * Resolve the page context.
     *
     * @param  User  $user  The mentee.
     * @param  string  $route  Route name captured when the page opened.
     * @param  array<string, int|string>  $params  Route parameters as keys.
     * @param  string|null  $focus  What the mentee is looking at ("tryout:R-12"); untrusted.
     * @param  string  $title  Browser title; untrusted, only a label.
     * @return LiveMentorContextData The context.
     */
    public function resolve(User $user, string $route, array $params, ?string $focus = null, string $title = ''): LiveMentorContextData
    {
        $title = $this->cleanTitle($title);

        try {
            $context = match (true) {
                $route === 'tryout.review' => $this->tryoutReview($user, $params, $focus),
                $route === 'tryout.study' => $this->tryoutStudy($user, $params, $focus),
                str_starts_with($route, 'tryout.') => $this->tryoutPage($params, $title),
                str_starts_with($route, 'iq.') => new LiveMentorContextData('iq', __('Tes IQ Latihan'), "Halaman Tes IQ Latihan Skular ({$title}). Ini latihan, bukan tes IQ resmi: jangan pernah menyebut atau menebak angka IQ.", 'iq'),
                $route === 'scholarships.show' => $this->scholarship($params),
                str_starts_with($route, 'jalur.') => $this->track($user, $route, $params),
                str_starts_with($route, 'journey.') || $route === 'profile.self' => $this->journeyPage($route, $params),
                $route === 'dashboard' => $this->dashboard($user, $focus),
                $route === 'modules.show' => $this->module($params),
                default => null,
            };
        } catch (Throwable) {
            $context = null;
        }

        return $context ?? new LiveMentorContextData(
            'umum',
            $title !== '' ? $title : __('Halaman ini'),
            'Mentee sedang membuka halaman Skular'.($title !== '' ? " berjudul \"{$title}\"" : '').' ('.$this->routeLabel($route).').',
            'page:'.Str::limit($route, 60, ''),
        );
    }

    /**
     * Short profile summary for the mentor.
     *
     * @param  User  $user  The mentee.
     * @return string Plain text lines.
     */
    public function profileSummary(User $user): string
    {
        $user->loadMissing(['cluster', 'scholarshipApplications.scholarship']);

        $lines = [
            'Jenjang sekarang: '.($user->level?->getLabel() ?? 'belum diisi'),
            'Jenjang tujuan: '.($user->desired_level?->getLabel() ?? 'belum diisi'),
            'Lokasi studi tujuan: '.($user->desired_location?->getLabel() ?? 'belum diisi'),
            'Bidang: '.($user->cluster->label ?? 'belum diisi'),
            'Usia: '.($user->age !== null ? $user->age.' tahun' : 'belum diisi'),
            'IPK/nilai rata-rata: '.($user->gpa ?? 'belum diisi'),
            'Punya SKTM: '.($user->has_sktm === null ? 'belum diisi' : ($user->has_sktm ? 'ya' : 'tidak')),
            'Paket: '.($this->entitlements->isPro($user) ? 'Pro' : 'Gratis'),
        ];

        $applications = $user->scholarshipApplications;

        if ($applications->isEmpty()) {
            $lines[] = 'Beasiswa pilihan: belum ada.';
        } else {
            $lines[] = 'Beasiswa pilihan:';

            foreach ($applications->take(12) as $application) {
                $scholarship = $application->scholarship;
                $lines[] = '- '.$scholarship->scholarship_name
                    .($application->is_primary ? ' (utama)' : '')
                    .', status '.$application->status->getLabel()
                    .($scholarship->closing_date !== null ? ', tutup '.$scholarship->closing_date->translatedFormat('j F Y') : '');
            }
        }

        try {
            $snapshot = $this->journey->snapshot($user, $applications);
            $lines[] = 'Progres Kenali Diri: '.$snapshot->complete_count.' pengalaman lengkap, '.$snapshot->champions->count().' jagoan'
                .', langkah 1 '.($snapshot->l1_done ? 'selesai' : 'belum')
                .', langkah 2 '.($snapshot->l2_done ? 'selesai' : 'belum')
                .', langkah 3 '.($snapshot->l3a_done ? 'selesai' : 'belum').'.';
        } catch (Throwable) {
            // The summary stays useful without the journey line.
        }

        return implode("\n", $lines);
    }

    /**
     * Try Out review page: the question in view with the mentee's answer, key and explanation (Pro only).
     *
     * @param  array<string, int|string>  $params  Route parameters.
     */
    private function tryoutReview(User $user, array $params, ?string $focus): ?LiveMentorContextData
    {
        $attempt = TryoutAttempt::query()->with('tryout')->find($params['attempt'] ?? 0);

        if (! $attempt instanceof TryoutAttempt || ! $attempt->isOwnedBy($user)) {
            return null;
        }

        $base = "Halaman Pembahasan Try Out {$attempt->tryout->title} (mentee sudah selesai mengerjakan).";
        $code = $this->focusCode($focus, 'tryout');

        if ($code === null || ! $this->entitlements->can($user, 'tryout_review')) {
            return new LiveMentorContextData('tryout', __('Pembahasan :title', ['title' => $attempt->tryout->title]), $base, 'tryout-review:'.$attempt->id);
        }

        $item = $this->results->review($user, $attempt)->first(fn (TryoutReviewItemData $item): bool => $item->code === $code);

        if (! $item instanceof TryoutReviewItemData) {
            return new LiveMentorContextData('tryout', __('Pembahasan :title', ['title' => $attempt->tryout->title]), $base, 'tryout-review:'.$attempt->id);
        }

        $answer = $item->is_productive
            ? 'Jawaban mentee: '.(filled($item->response) ? Str::limit((string) $item->response, 1500) : '(tidak dijawab)')
            : 'Jawaban mentee: '.($item->answered ? ($item->response ?? '-').($item->is_correct ? ' (benar)' : ' (salah)') : '(tidak dijawab)');

        return new LiveMentorContextData(
            'soal',
            $item->skill_label.' · '.__('Soal :n', ['n' => $item->sequence]),
            implode("\n", [$base, 'Soal yang sedang dilihat mentee:', $this->questionText($item), $answer]),
            'tryout:'.$item->code,
        );
    }

    /**
     * Pelajari soal page (Pro): the question in view with key and explanation.
     *
     * @param  array<string, int|string>  $params  Route parameters.
     */
    private function tryoutStudy(User $user, array $params, ?string $focus): ?LiveMentorContextData
    {
        $tryout = Tryout::query()->find($params['tryout'] ?? 0);

        if (! $tryout instanceof Tryout) {
            return null;
        }

        $base = "Halaman Pelajari soal Try Out {$tryout->title}: mentee membaca soal, kunci, dan pembahasan sebelum mengerjakan tes.";
        $code = $this->focusCode($focus, 'tryout');

        if ($code === null || ! $this->entitlements->can($user, 'tryout_study')) {
            return new LiveMentorContextData('tryout', __('Pelajari soal :title', ['title' => $tryout->title]), $base, 'tryout-study:'.$tryout->id);
        }

        /** @var Collection<int, TryoutReviewItemData> $items */
        $items = $this->results->study($user, $tryout);
        $item = $items->first(fn (TryoutReviewItemData $item): bool => $item->code === $code);

        if (! $item instanceof TryoutReviewItemData) {
            return new LiveMentorContextData('tryout', __('Pelajari soal :title', ['title' => $tryout->title]), $base, 'tryout-study:'.$tryout->id);
        }

        return new LiveMentorContextData(
            'soal',
            $item->skill_label.' · '.__('Soal :n', ['n' => $item->sequence]),
            implode("\n", [$base, 'Soal yang sedang dilihat mentee:', $this->questionText($item)]),
            'tryout:'.$item->code,
        );
    }

    /**
     * Other Try Out pages (list, intro, result, theory).
     *
     * @param  array<string, int|string>  $params  Route parameters.
     */
    private function tryoutPage(array $params, string $title): LiveMentorContextData
    {
        $tryout = isset($params['tryout']) ? Tryout::query()->find($params['tryout']) : null;

        if (! $tryout instanceof Tryout && isset($params['attempt'])) {
            $tryout = TryoutAttempt::query()->with('tryout')->find($params['attempt'])?->tryout;
        }

        if ($tryout instanceof Tryout) {
            return new LiveMentorContextData(
                'tryout',
                $tryout->title,
                "Halaman Try Out {$tryout->title} ({$tryout->exam_type->getLabel()}) di Skular ({$title}). Skor Try Out Skular adalah estimasi latihan, bukan skor resmi. Semua subtes boleh dikerjakan gratis; hasil, pembahasan, dan Pelajari soal untuk Pro; Ulangi Sesi memakai Diamond bila jatah habis.",
                'tryout-page:'.$tryout->id,
            );
        }

        return new LiveMentorContextData('tryout', __('Try Out'), 'Daftar paket Try Out Skular (IELTS, TOEFL iBT, TOEFL ITP, SAT, Tes Bakat Skolastik). Skor adalah estimasi latihan, bukan skor resmi.', 'tryout-index');
    }

    /**
     * Scholarship detail page.
     *
     * @param  array<string, int|string>  $params  Route parameters.
     */
    private function scholarship(array $params): ?LiveMentorContextData
    {
        $scholarship = Scholarship::query()->find($params['scholarship'] ?? 0);

        if (! $scholarship instanceof Scholarship) {
            return null;
        }

        // P4 2026-12-08 (objektif 5): the mentor tells team-checked data apart from AI research that nobody checked yet.
        $rows = collect($scholarship->research_documents ?? [])->filter(fn ($row): bool => is_array($row) && filled($row['name'] ?? null));
        $verified_documents = $rows->filter(fn (array $row): bool => (bool) ($row['verified'] ?? false) || $scholarship->research_status === 'admin')->pluck('name')->take(15)->implode(', ');
        $ai_documents = $rows->reject(fn (array $row): bool => (bool) ($row['verified'] ?? false) || $scholarship->research_status === 'admin')->pluck('name')->take(15)->implode(', ');
        $stages = $scholarship->steps()->get()->map(fn (ScholarshipStep $step): string => $step->title.($step->isVerified() ? ' (dicek tim)' : ' (riset AI, belum dicek tim)'))->implode(', ');

        $lines = array_filter([
            "Halaman detail beasiswa {$scholarship->scholarship_name}".($scholarship->institution ? " dari {$scholarship->institution}" : '').'.',
            'Jenjang: '.$scholarship->level->getLabel(),
            $scholarship->location ? 'Lokasi: '.$scholarship->location : null,
            $scholarship->funding_summary ? 'Benefit: '.$scholarship->funding_summary : null,
            $scholarship->minimum_value ? 'Nilai minimal: '.$scholarship->minimum_value : null,
            $scholarship->maximum_age ? 'Usia maksimal: '.$scholarship->maximum_age.' tahun' : null,
            $scholarship->sktm_require ? 'Meminta SKTM.' : null,
            $scholarship->opening_date || $scholarship->closing_date ? 'Pendaftaran: '.($scholarship->opening_date?->translatedFormat('j F Y') ?? '?').' sampai '.($scholarship->closing_date?->translatedFormat('j F Y') ?? '?') : null,
            // Keputusan Farhan 2026-12-08: the written, sourced stages, never the default-on flags.
            'Seleksi meminta: '.(implode(', ', array_filter([($needs = $scholarship->selectionNeeds())['esai'] ? 'esai/motlet' : null, $needs['wawancara'] ? 'wawancara' : null, $needs['tes'] ? 'skor tes bahasa' : null])) ?: 'belum dicek tim, cek situs resmi'),
            $verified_documents !== '' ? 'Berkas (dicek tim Skular): '.$verified_documents : null,
            $ai_documents !== '' ? 'Berkas (riset AI dari sumber resmi, belum dicek tim): '.$ai_documents : null,
            $stages !== '' ? 'Tahapan seleksi urut: '.$stages : null,
            'Untuk data "belum dicek tim", sebut bahwa itu hasil riset dan minta mentee memastikan di situs resmi.',
            $scholarship->key_benefits ? 'Keunggulan: '.implode('; ', array_slice($scholarship->key_benefits, 0, 5)) : null,
            $scholarship->values_sought ? 'Nilai yang dicari: '.implode('; ', array_slice($scholarship->values_sought, 0, 5)) : null,
            'Skular tidak berafiliasi dengan penyelenggara; syarat terbaru selalu di situs resminya.',
        ]);

        return new LiveMentorContextData('beasiswa', $scholarship->scholarship_name, implode("\n", $lines), 'scholarship:'.$scholarship->id);
    }

    /**
     * Jalur pages of one chosen scholarship (berkas, esai, tes, overview).
     *
     * @param  array<string, int|string>  $params  Route parameters.
     */
    private function track(User $user, string $route, array $params): ?LiveMentorContextData
    {
        $application = ScholarshipApplication::query()->with('scholarship')->find($params['application'] ?? 0);

        if (! $application instanceof ScholarshipApplication || $application->user_id !== $user->id) {
            return null;
        }

        $leg = match ($route) {
            'jalur.berkas' => 'berkas',
            'jalur.esai' => 'esai',
            'jalur.tes' => 'tes',
            default => 'kirim',
        };

        $name = $application->scholarship->scholarship_name;
        $text = $this->legText($leg);

        return new LiveMentorContextData('langkah', $this->legTitle($leg).' · '.$name, "Mentee sedang di langkah ini untuk beasiswa {$name}.\n{$text}", "jalur:{$leg}");
    }

    /**
     * Kenali Diri pages (Langkah 1-3, 5) and Profil Diri.
     *
     * @param  array<string, int|string>  $params  Route parameters.
     */
    private function journeyPage(string $route, array $params): LiveMentorContextData
    {
        if ($route === 'journey.question') {
            $key = (string) ($params['key'] ?? '');
            $question = $this->journey_content->question($key);

            if ($question !== null) {
                $lines = array_filter([
                    'Mentee sedang menjawab pertanyaan Kenali Diri: '.($question['title'] ?? $key),
                    filled($question['help'] ?? null) ? 'Petunjuk: '.$question['help'] : null,
                    filled($question['example'] ?? null) ? 'Contoh dari tim: '.Str::limit((string) $question['example'], 600) : null,
                    'Jawaban ini harus tulisan mentee sendiri. Beri pertanyaan pemantik dan kerangka, bukan jawaban jadi.',
                ]);

                return new LiveMentorContextData('langkah', (string) ($question['title'] ?? __('Kenali Diri')), implode("\n", $lines), 'journey-q:'.Str::limit($key, 40, ''));
            }
        }

        $leg = $route === 'journey.step' ? (self::STEP_LEG[(string) ($params['step'] ?? '')] ?? 'cerita') : 'cerita';

        return new LiveMentorContextData('langkah', $this->legTitle($leg), $this->legText($leg), 'journey:'.$leg);
    }

    /**
     * The Daftar page: the path of the scholarship on the front card (Langkah v2), its steps in order with their state
     * and the step to do now, so the mentor answers about this mentee's own path, not a generic one. No names.
     */
    private function dashboard(User $user, ?string $focus = null): LiveMentorContextData
    {
        $applications = $user->scholarshipApplications()->with('scholarship')->get();
        $shown = $applications->firstWhere('is_primary', true) ?? $applications->sortBy('id')->first();
        $path = $this->journey->path($this->journey->snapshot($user), $shown instanceof ScholarshipApplication ? $shown : null);
        $states = ['done' => 'selesai', 'current' => 'kerjakan sekarang', 'open' => 'bisa dibuka', 'locked' => 'terkunci'];

        $legs = collect([...$path['intro'], ...$path['shared'], ...$path['special']])
            ->map(fn (array $leg): string => '- '.$this->legTitle((string) $leg['key']).' ('.($states[(string) ($leg['state'] ?? '')] ?? 'bisa dibuka').'): '.(string) config('journey.path.'.$leg['key'].'.why', ''))
            ->implode("\n");

        $head = $shown instanceof ScholarshipApplication
            ? 'Halaman Daftar: jalan persiapan beasiswa '.$shown->scholarship->scholarship_name.' ('.$applications->count().' beasiswa dipilih), urut tahapan seleksi aslinya. Bahan cerita (Kenali Diri) hanya alat bantu esai dan wawancara, bukan syarat.'
            : 'Halaman Daftar: mentee belum memilih beasiswa. Langkah pertama: pilih beasiswa di menu Beasiswa.';

        // P3 2026-12-08: "Tanya Mentor AI soal langkah ini" marks the open step sheet (data-mentor-focus="langkah:{key}").
        $step_key = $this->focusCode($focus, 'langkah');
        $open_leg = $step_key === null ? null : collect([...$path['intro'], ...$path['shared'], ...$path['special']])->firstWhere('key', $step_key);

        if (is_array($open_leg)) {
            $own = $shown instanceof ScholarshipApplication
                ? $shown->scholarship->steps()->get()->filter(fn (ScholarshipStep $step): bool => $step->pathKey() === $step_key)->map(fn (ScholarshipStep $step): string => '- '.$step->title.(filled($step->body) ? ': '.mb_substr((string) $step->body, 0, 300) : '').(filled($step->timing) ? ' ('.$step->timing.')' : ''))->implode("\n")
                : '';
            $head .= "\nMentee sedang membuka langkah \"".$this->legTitle($step_key).'" ('.($states[(string) ($open_leg['state'] ?? '')] ?? 'bisa dibuka').'). Isi langkah: '
                .(string) config("journey.path.{$step_key}.inside", '').' Hasilnya: '.(string) config("journey.path.{$step_key}.result", '')
                .($own !== '' ? "\nTahapan asli beasiswa ini di langkah tersebut:\n{$own}" : '')
                ."\nJawab khusus untuk langkah ini.";

            return new LiveMentorContextData('langkah', $this->legTitle($step_key), $head, 'dashboard');
        }

        return new LiveMentorContextData('langkah', __('Daftar'), $head.($legs !== '' ? "\n{$legs}" : ''), 'dashboard');
    }

    /**
     * Module player.
     *
     * @param  array<string, int|string>  $params  Route parameters.
     */
    private function module(array $params): ?LiveMentorContextData
    {
        $module = Module::query()->find($params['module'] ?? 0);

        if (! $module instanceof Module) {
            return null;
        }

        $text = trim(strip_tags((string) ($module->summary_material ?: $module->introduction)));

        return new LiveMentorContextData('modul', $module->title, "Modul belajar {$module->title}.".($module->goal ? "\nTujuan: {$module->goal}" : '').($text !== '' ? "\nRingkasan: ".Str::limit($text, self::MAX_SOURCE) : ''), 'module:'.$module->id);
    }

    /**
     * Question text with its block, options, key and explanation.
     */
    private function questionText(TryoutReviewItemData $item): string
    {
        $lines = [$item->skill_label.($item->unit_title ? ' · '.$item->unit_title : '')];

        if (filled($item->passage)) {
            $lines[] = "Teks bacaan:\n".Str::limit(strip_tags((string) $item->passage), self::MAX_SOURCE);
        }

        if (filled($item->transcript)) {
            $lines[] = "Naskah audio:\n".Str::limit((string) $item->transcript, self::MAX_SOURCE);
        }

        $lines[] = 'Pertanyaan: '.$item->prompt;

        foreach ($item->options as $letter => $text) {
            $lines[] = $letter.'. '.$text;
        }

        if ($item->is_productive) {
            if ($item->outline !== []) {
                $lines[] = 'Poin yang sebaiknya ada: '.implode('; ', $item->outline);
            }
        } else {
            $lines[] = 'Kunci jawaban: '.($item->answer_key ?? '-').($item->accepted_answers !== [] ? ' (juga diterima: '.implode(', ', $item->accepted_answers).')' : '');
        }

        if (filled($item->explanation)) {
            $lines[] = 'Pembahasan tim: '.$item->explanation;
        }

        return implode("\n", $lines);
    }

    /**
     * Question code from the focus string when it has the expected prefix.
     */
    private function focusCode(?string $focus, string $prefix): ?string
    {
        if ($focus === null || ! str_starts_with($focus, $prefix.':')) {
            return null;
        }

        $code = substr($focus, strlen($prefix) + 1);

        return preg_match('/^[A-Za-z0-9._-]{1,40}$/', $code) === 1 ? $code : null;
    }

    /**
     * Title of a Daftar path leg.
     */
    private function legTitle(string $leg): string
    {
        return (string) config("journey.path.{$leg}.title", Str::headline($leg));
    }

    /**
     * Default texts of a Daftar path leg.
     */
    private function legText(string $leg): string
    {
        /** @var array<string, mixed> $text */
        $text = (array) config("journey.path.{$leg}", []);

        return implode("\n", array_filter([
            'Langkah: '.($text['title'] ?? $leg).(filled($text['subtitle'] ?? null) ? ' ('.$text['subtitle'].')' : ''),
            filled($text['why'] ?? null) ? 'Kenapa penting: '.$text['why'] : null,
            filled($text['inside'] ?? null) ? 'Isinya: '.$text['inside'] : null,
            filled($text['result'] ?? null) ? 'Hasilnya: '.$text['result'] : null,
        ]));
    }

    /**
     * Readable name of a route for the fallback context.
     */
    private function routeLabel(string $route): string
    {
        return match (true) {
            str_starts_with($route, 'scholarships.') => 'menu Beasiswa',
            str_starts_with($route, 'game.') => 'menu Game',
            str_starts_with($route, 'settings.') => 'Pengaturan',
            $route === 'premium' => 'Toko',
            $route === 'profiling' => 'profiling 9 langkah untuk rekomendasi beasiswa',
            $route === 'vault.index' => 'Setoran Berkas',
            $route === 'cv.show' => 'CV Saya',
            $route === 'practice.index' => 'menu Latihan',
            default => 'halaman '.Str::limit($route, 40, ''),
        };
    }

    /**
     * Browser title without the site suffix and odd characters.
     */
    private function cleanTitle(string $title): string
    {
        $title = trim((string) preg_replace('/\s*[—|-]\s*Skular\s*$/u', '', $title));

        return Str::limit((string) preg_replace('/[<>{}\[\]]/u', '', $title), 80, '');
    }
}
