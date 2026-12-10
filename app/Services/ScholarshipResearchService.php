<?php

namespace App\Services;

use App\Ai\Agents\ScholarshipResearchAgent;
use App\Ai\Agents\ScholarshipSourceSearchAgent;
use App\Ai\AiConfiguration;
use App\Concerns\ExtractsStructuredResponse;
use App\Contracts\ScholarshipAnalysisServiceInterface;
use App\Contracts\ScholarshipBookletServiceInterface;
use App\Contracts\ScholarshipLogoServiceInterface;
use App\Contracts\ScholarshipResearchServiceInterface;
use App\Enums\AiFailureReason;
use App\Enums\CampusType;
use App\Enums\ScholarshipKnowledge;
use App\Enums\ScholarshipRequirement;
use App\Enums\ScholarshipStepKind;
use App\Enums\StudyField;
use App\Models\Scholarship;
use App\Models\ScholarshipInfoReport;
use App\Models\User;
use App\Support\FundingAmount;
use App\Support\PublicUrl;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Reads a scholarship's official page and asks ScholarshipResearchAgent for the berkas checklist and the official
 * files, then saves them on the scholarship (research_* columns) for every mentee. One run per scholarship at a time
 * (Cache::lock); a closed tab does not stop it (ignore_user_abort). The page is fetched only over http(s) to a
 * public address (no internal hosts), and file links are only kept when they were really on that page.
 *
 * Revisi 2026-12-05 (Farhan: "banyak salahnya"): several sources are read (the official page plus up to
 * `extra_pages` requirement/guide pages it links to on the same site) and the server checks each quote against the
 * source it names.
 *
 * Revisi 2026-12-05 malam (Farhan: "terlalu strict, buat sangat longgar, jangan menunggu tim"): every document the
 * agent returns is kept. A document whose quote is found in a source (exactly, or most of its words) links to that
 * source ("Disebut di situs resmi"); the others are shown as common for this kind of scholarship, to double-check.
 * Only when the agent returns nothing at all the status is "unverified". The agent also returns the selection
 * stages and what each needs (`research_stages`), which ScholarshipAnalysisService turns into the special steps
 * without a second AI call. To keep the prompt small and focused, each source is cut to its relevant lines
 * (requirements, documents, stages, schedule) before it is sent; the full text is kept for the quote check.
 *
 * Riset multi-sumber (permintaan Farhan 2026-12-09, "jangan cuma cari dari 1 laman ... akurat dan akuntabel"): the
 * one-time deep research also reads a few independent pages found on the internet (campus, government, news; W1..Wn,
 * ScholarshipSourceSearchAgent). They never add berkas, stages, eligibility or tags (official sources only); they only
 * cross-check the funding amount: an amount is kept when its quote (which must contain the number) is in an official
 * source, or when at least `cross_check.min_confirmations` different sites write the same number.
 */
class ScholarshipResearchService implements ScholarshipResearchServiceInterface
{
    use ExtractsStructuredResponse;

    /**
     * Words in a same-site link (address or text) that mark a page worth reading as a second source.
     */
    private const SUBPAGE_HINTS = ['kebijakan-umum', 'persyaratan', 'syarat', 'requirement', 'eligib', 'berkas', 'dokumen', 'document', 'panduan', 'pedoman', 'juknis', 'guide', 'faq', 'how-to-apply', 'cara-daftar', 'pendaftaran', 'registration', 'apply', 'ketentuan'];

    /**
     * Sub-page words that point at the requirements themselves (ranked above generic registration pages).
     */
    private const STRONG_SUBPAGE_HINTS = ['persyaratan', 'syarat', 'requirement', 'eligib', 'who-can-apply', 'berkas', 'dokumen', 'document', 'kebijakan-umum', 'ketentuan'];

    /**
     * Address words of a second-hop page: only pages that name the requirements or documents themselves.
     */
    private const DEEP_SUBPAGE_HINTS = ['persyaratan', 'syarat', 'requirement', 'eligib', 'berkas', 'dokumen', 'document', 'kebijakan-umum', 'ketentuan'];

    /**
     * Words that mark a line of a source as relevant for berkas, stages, schedule and funding (the prompt keeps these lines first).
     */
    private const FOCUS_PATTERN = '/(syarat|persyaratan|berkas|dokumen|document|requirement|eligib|unggah|upload|lampir|legalisir|scan|ijazah|transkrip|ipk|gpa|sertifikat|certificate|ielts|toefl|toeic|duolingo|rekomendasi|recommendation|esai|essay|motivation|motivasi|cv|curriculum|portofolio|portfolio|proposal|ktp|kartu keluarga|paspor|passport|surat|letter|tahap|seleksi|selection|stage|alur|timeline|jadwal|schedule|deadline|batas|pendaftaran|registration|wawancara|interview|tes |test|ujian|exam|psikotes|substansi|administrasi|pengumuman|announcement|sktm|kesehatan|health|jurusan|program studi|prodi|fakultas|major|field of study|perguruan tinggi|\bptn\b|\bpts\b|swasta|domisili|provinsi|kabupaten|penduduk|resident|usia|umur|years old|age limit|maximum age|\bstem\b|sains|dibuka|ditutup|opens|closes|bulan|januari|februari|maret|april|mei|juni|juli|agustus|september|oktober|november|desember|dana|biaya|tunjangan|uang|insentif|stipend|allowance|tuition|benefit|manfaat|fasilitas|juta|ribu|\brp\b|rp\s?\d|\bidr\b)/u';

    /**
     * Eligibility and schedule fields whose source is kept (research_field_sources).
     */
    public const SOURCED_FIELDS = ['min_gpa', 'max_age', 'sktm_required', 'study_fields', 'campus_types', 'campuses', 'provinces', 'opening_date', 'closing_date', 'usual_open_month', 'semester'];

    /**
     * Words that mark a link as an official file worth showing.
     */
    private const FILE_HINTS = ['guide', 'panduan', 'pedoman', 'juknis', 'booklet', 'handbook', 'faq', 'peraturan', 'ketentuan', 'persyaratan', 'requirement', 'alur', 'timeline', 'jadwal', 'formulir', 'template'];

    /**
     * @param  ScholarshipLogoServiceInterface  $logos  Picks the scholarship logo from the page the research already read.
     * @param  ScholarshipAnalysisServiceInterface  $analysis  Turns the stages found into the special steps.
     */
    /**
     * Whether the current run is the one-time deep research (bigger page/booklet budget).
     */
    private bool $deep = false;

    /**
     * Where the booklet read in the current run came from, for the sources list.
     */
    private ?string $booklet_label = null;

    public function __construct(
        private ScholarshipLogoServiceInterface $logos,
        private ScholarshipAnalysisServiceInterface $analysis,
        private ScholarshipBookletServiceInterface $booklets,
    ) {}

    /**
     * {@inheritDoc}
     */
    public function needsResearch(Scholarship $scholarship): bool
    {
        // Rating kualitas data (revisi 2026-12-10): data an admin checked and rated 3+ is never changed by the AI.
        if (! $this->enabled() || $scholarship->qualityLocked()) {
            return false;
        }

        return match ($scholarship->research_status) {
            null => true,
            'processing' => $this->stalled($scholarship),
            'failed' => $scholarship->research_started_at === null
                || $scholarship->research_started_at->lt(CarbonImmutable::now()->subMinutes((int) config('ai.scholarship_research.retry_after_minutes', 10))),
            default => false,
        };
    }

    /**
     * {@inheritDoc}
     */
    public function isRunning(Scholarship $scholarship): bool
    {
        return $scholarship->research_status === 'processing' && ! $this->stalled($scholarship);
    }

    /**
     * {@inheritDoc}
     */
    public function research(Scholarship $scholarship, bool $force = false, bool $deep = false): bool
    {
        if (! $this->enabled()) {
            return $scholarship->research_documents !== null && $scholarship->research_documents !== [];
        }

        // The mentee may close or leave the tab: the research still finishes and is saved for everyone.
        ignore_user_abort(true);

        $lock = Cache::lock('scholarship-research:'.$scholarship->id, (int) config('ai.scholarship_research.lock_seconds', 150));

        if (! $lock->get()) {
            return false;
        }

        try {
            $scholarship->refresh();

            if (! $force && ! $this->needsResearch($scholarship) && $scholarship->research_status !== 'processing') {
                return $scholarship->research_documents !== null && $scholarship->research_documents !== [];
            }

            // A checklist written by the team is never replaced by the AI, nor data an admin checked and rated 3+.
            if ($scholarship->research_status === self::STATUS_ADMIN || $scholarship->qualityLocked()) {
                return $scholarship->research_documents !== null && $scholarship->research_documents !== [];
            }

            $this->deep = $deep;
            $scholarship->forceFill([
                'research_status' => 'processing',
                'research_started_at' => CarbonImmutable::now(),
                // A deep run is tried a few times at most, so a site that never answers is not studied every night.
                ...($deep ? ['deep_research_attempts' => min(255, $scholarship->deep_research_attempts + 1)] : []),
            ])->saveQuietly();

            [$page, $links, $page_read, $html] = $this->readOfficialPage((string) $scholarship->link);

            // Revisi 2026-12-05: the same page also gives the scholarship logo, unless the team already set one.
            $this->logos->captureFromHtml($scholarship, $html, (string) $scholarship->link);

            // Several sources: the official page (S1) plus requirement/guide pages it links to on the same site.
            $sources = $page_read ? [['id' => 'S1', 'url' => (string) $scholarship->link, 'text' => $page]] : [];
            $sources = [...$sources, ...$this->readSubpages($html, (string) $scholarship->link, count($sources) + 1)];

            // Booklet (keputusan Farhan 2026-12-08 malam, Beasiswa Garuda): the deep run looks for the newest booklet or
            // last year's (official site, then the internet); every run reads the booklet once one is found or a
            // mentee uploaded it, so the selection stages and berkas can be read even when the page says little.
            $booklet = $deep ? $this->booklets->discover($scholarship, $links) : $this->booklets->current($scholarship);
            $booklet_text = $booklet === null ? '' : $this->booklets->text($booklet);
            $this->booklet_label = $booklet?->sourceLabel();

            if ($booklet !== null && $booklet_text !== '') {
                $sources[] = ['id' => 'B1', 'url' => $booklet->url ?? (string) $scholarship->link, 'text' => $booklet_text];
            }

            // Riset multi-sumber (permintaan Farhan 2026-12-09): the deep run also reads independent pages (W1..Wn),
            // used only to cross-check the funding amount; everything else comes from the official sources.
            if ($deep) {
                $sources = [...$sources, ...$this->comparisonSources($scholarship)];
            }

            $official = array_values(array_filter($sources, fn (array $source): bool => ! $this->isComparison($source['id'])));

            // The agent reads only the relevant lines of each source (smaller, faster prompt); quotes are checked
            // against the full text.
            $prompt_sources = array_map(fn (array $source): array => [
                'id' => $source['id'],
                'url' => $source['url'],
                'text' => $this->focusedText($source['text'], match (true) {
                    $source['id'] === 'S1' => $this->budget('prompt_chars', 6000),
                    str_starts_with($source['id'], 'B') => $this->budget('booklet_prompt_chars', 8000),
                    $this->isComparison($source['id']) => (int) config('ai.scholarship_research.cross_check.prompt_chars', 2500),
                    default => $this->budget('extra_prompt_chars', 3000),
                }),
            ], $sources);
            $reports = $this->pendingReports($scholarship);
            $started_at = microtime(true);

            try {
                AiConfiguration::ensureTextModelConfigured();
                $model = AiConfiguration::analysisModel();
                $agent = new ScholarshipResearchAgent(
                    $this->facts($scholarship),
                    $prompt_sources,
                    $links,
                    array_values(array_map(fn (ScholarshipInfoReport $report): string => trim($report->field->label().': '.$report->suggested_value.' '.(string) $report->note), $reports)),
                );
                $payload = $this->structuredPayload($agent->prompt($agent->buildPrompt(), model: $model, timeout: $deep ? $this->budget('agent_timeout_seconds', 120) : null));
            } catch (Throwable $exception) {
                $scholarship->forceFill(['research_status' => 'failed'])->saveQuietly();

                Log::warning('Scholarship research failed', [
                    'scholarship_id' => $scholarship->id,
                    'reason' => AiFailureReason::fromThrowable($exception)->value,
                    'deep' => $deep,
                    'exception' => $exception::class,
                    'message' => $exception->getMessage(),
                ]);

                return false;
            }

            // Keputusan Farhan 2026-12-08 (misinfo berkas, mis. SKTM di BU): only documents quoted from a source read
            // are kept, and documents the team verified stay exactly as they are (the AI only adds new ones).
            $documents = $this->withVerifiedDocuments($scholarship, $this->documents($payload, $official));
            $field_sources = $this->fieldSources($payload, $official);

            $updates = [
                'research_documents' => $documents,
                'research_stages' => $this->stages($payload, $official),
                'research_field_sources' => $field_sources,
                'research_files' => $this->files($payload, $links),
                'research_sources' => $this->sources($scholarship, $page_read, $sources, count($reports)),
                'research_status' => $documents === [] ? self::STATUS_UNVERIFIED : 'done',
                'researched_at' => CarbonImmutable::now(),
                ...($deep ? ['deep_researched_at' => CarbonImmutable::now()] : []),
            ];

            // The team's own facts win: flags and tags are only filled while the scholarship is "Hanya informasi".
            if ($scholarship->knowledge_status === ScholarshipKnowledge::Info) {
                // Keputusan Farhan 2026-12-08 (Esai di KIP-K): the requires_* flags are not taken from the AI any more;
                // the written, sourced stages decide. A requirement tag is kept only when its term is in the sources.
                $corpus = $this->normalize(implode(' ', array_column($official, 'text')));
                $tags = array_values(array_filter(
                    ScholarshipRequirement::sanitize(is_array($payload['requirement_tags'] ?? null) ? $payload['requirement_tags'] : []),
                    fn (string $tag): bool => $this->tagIsInSources($tag, $corpus),
                ));

                if (ScholarshipRequirement::sanitize($scholarship->requirement_tags) === [] && $tags !== []) {
                    $updates['requirement_tags'] = $tags;
                }

                // Semester range (revisi 2026-12-07): only when the source states it and the team left it empty.
                if ($scholarship->min_semester === null && $scholarship->max_semester === null) {
                    $min = filter_var($payload['min_semester'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 14]]);
                    $max = filter_var($payload['max_semester'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 14]]);

                    if ($min !== false && $max !== false && $min > $max) {
                        [$min, $max] = [$max, $min];
                    }

                    $updates['min_semester'] = $min === false ? null : $min;
                    $updates['max_semester'] = $max === false ? null : $max;
                }
            }

            // Data beasiswa 2026-12-08: eligibility limits and schedule, for matching and the Kalender Beasiswa.
            $updates = [...$updates, ...$this->eligibilityUpdates($scholarship, $payload, $field_sources)];

            // Besaran dana (permintaan Farhan 2026-12-09): exact figures with their quote, never over the team's.
            $updates = [...$updates, ...$this->fundingUpdates($scholarship, $payload, $sources, $deep)];

            $scholarship->forceFill($updates)->save();

            // The selection stages just read become the special steps straight away (AI steps only, never the team's).
            $this->analysis->syncFromResearch($scholarship);

            if ($reports !== []) {
                ScholarshipInfoReport::query()->whereKey(array_map(fn (ScholarshipInfoReport $report): int => $report->id, $reports))
                    ->update(['ai_read_at' => CarbonImmutable::now()]);
            }

            Log::debug('ai.request', [
                'feature' => 'scholarship_research',
                'operation' => 'documents',
                'provider' => AiConfiguration::provider(),
                'model' => $model,
                'duration_ms' => (int) round((microtime(true) - $started_at) * 1000),
            ]);

            return $documents !== [];
        } finally {
            $this->deep = false;
            $this->booklet_label = null;
            $lock->release();
        }
    }

    /**
     * {@inheritDoc}
     */
    public function canRefresh(Scholarship $scholarship, User $user): bool
    {
        if (! $this->enabled() || $this->isRunning($scholarship) || $scholarship->research_status === self::STATUS_ADMIN || $scholarship->qualityLocked()) {
            return false;
        }

        if ($this->nextRefreshAt($scholarship) === null) {
            return true;
        }

        return ScholarshipInfoReport::query()
            ->where('user_id', $user->id)
            ->where('scholarship_id', $scholarship->id)
            ->whereNull('ai_read_at')
            ->exists();
    }

    /**
     * {@inheritDoc}
     */
    public function nextRefreshAt(Scholarship $scholarship): ?DateTimeInterface
    {
        if ($scholarship->researched_at === null) {
            return null;
        }

        // Revisi 2026-12-06 malam (Farhan): no checklist yet means the mentee may try again once a day.
        $days = blank($scholarship->research_documents) ? 1 : (int) config('ai.scholarship_research.refresh_days', 7);
        $next = $scholarship->researched_at->addDays($days);

        return $next->isFuture() ? $next : null;
    }

    /**
     * Whether research is switched on.
     */
    private function enabled(): bool
    {
        return (bool) config('ai.scholarship_research.enabled', true);
    }

    /**
     * Whether a "processing" run is older than the lock (the process died).
     */
    private function stalled(Scholarship $scholarship): bool
    {
        return $scholarship->research_started_at === null
            || $scholarship->research_started_at->lt(CarbonImmutable::now()->subSeconds((int) config('ai.scholarship_research.lock_seconds', 150)));
    }

    /**
     * Reports on this scholarship the AI has not read yet (newest 10).
     *
     * @return array<int, ScholarshipInfoReport>
     */
    private function pendingReports(Scholarship $scholarship): array
    {
        return ScholarshipInfoReport::query()
            ->where('scholarship_id', $scholarship->id)
            ->whereNull('ai_read_at')
            ->latest('id')
            ->limit(10)
            ->get()
            ->all();
    }

    /**
     * Fetch the official page as plain text and collect its file links; the raw HTML is returned too (logo lookup).
     *
     * @return array{0: string, 1: array<int, array{title: string, url: string}>, 2: bool, 3: string}
     */
    private function readOfficialPage(string $url): array
    {
        if (! $this->isPublicUrl($url)) {
            return ['', [], false, ''];
        }

        try {
            $response = Http::timeout((int) config('ai.scholarship_research.page_timeout_seconds', 12))
                ->withOptions(['allow_redirects' => ['max' => 3, 'protocols' => ['http', 'https']]])
                // Many official sites refuse unknown agents; the usual "Mozilla/5.0 (compatible; ...)" crawler form
                // is accepted more often and still says who is reading.
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; SkularBot/1.0; +https://skularship.com)', 'Accept' => 'text/html,application/xhtml+xml', 'Accept-Language' => 'id,en;q=0.8'])
                ->get($url);
        } catch (Throwable) {
            return ['', [], false, ''];
        }

        if (! $response->successful() || ! str_contains(strtolower((string) $response->header('Content-Type')), 'html')) {
            return ['', [], false, ''];
        }

        // Revisi 2026-12-05 malam: strip scripts and styles on the whole page first. Cutting first left a huge
        // inline <style> unclosed (LPDP, ~700 KB), so its CSS was read as page text.
        $html = $this->withoutCode(substr($response->body(), 0, 4000000));
        $links = $this->fileLinks($html, $url);
        $text = $this->plainText($html);

        return [mb_substr($text, 0, (int) config('ai.scholarship_research.page_chars', 12000)), $links, $text !== '', $html];
    }

    /**
     * Read up to `extra_pages` same-site pages the official page links to that look like requirement or guide pages,
     * in parallel (redirects off, public addresses only, HTML only). QC 2026-12-05 (live check): official pages often
     * only link to an index ("Who can apply") that links on to the real list ("Eligibility"), so up to `deep_pages`
     * more pages one link further are read too, but only links whose address names the requirements themselves.
     *
     * @return array<int, array{id: string, url: string, text: string}>
     */
    private function readSubpages(string $html, string $base, int $first_number): array
    {
        $limit = $this->budget('extra_pages', 2);

        if ($limit < 1 || $html === '' || $this->siteHost($base) === '') {
            return [];
        }

        $first = $this->fetchPages(array_slice($this->subpageCandidates($html, $base, [$base]), 0, $limit));
        $read = [$base, ...array_keys($first)];
        $deep_limit = $this->budget('deep_pages', 1);
        $deep_urls = [];

        foreach ($first as $url => $page) {
            foreach ($this->subpageCandidates($page['html'], $url, $read, deep: true) as $candidate) {
                if (count($deep_urls) >= $deep_limit) {
                    break 2;
                }

                $deep_urls[] = $candidate;
                $read[] = $candidate;
            }
        }

        $pages = [];

        foreach ([...$first, ...($deep_urls === [] ? [] : $this->fetchPages($deep_urls))] as $url => $page) {
            $pages[] = ['id' => 'S'.($first_number + count($pages)), 'url' => $url, 'text' => $page['text']];
        }

        return $pages;
    }

    /**
     * Same-site links of a page that look like requirement or guide pages, best first. Ranked, not in page order: a
     * page in the same section of the site (e.g. /scholarships/who-can-apply under /scholarships/) and a
     * requirement-like name come first, so a sibling programme (/fellowships/...) or a generic page does not take
     * the slot. A deep (second-hop) candidate must name the requirements in its address and may sit in another
     * section (e.g. /resource-hub/guidance/eligibility/).
     *
     * @param  array<int, string>  $exclude  Pages already read.
     * @return list<string>
     */
    private function subpageCandidates(string $html, string $base, array $exclude, bool $deep = false): array
    {
        $host = $this->siteHost($base);
        preg_match_all('#<a\s[^>]*href=["\']([^"\'\#]+)["\'][^>]*>(.*?)</a>#is', $html, $matches, PREG_SET_ORDER);
        $section = rtrim((string) preg_replace('#/[^/]*$#', '/', mb_strtolower((string) parse_url($this->withoutLanguage($base), PHP_URL_PATH))), '/').'/';
        $candidates = [];

        foreach ($matches as $order => $match) {
            $url = $this->absoluteUrl(trim(html_entity_decode($match[1])), $base);

            if ($url === null) {
                continue;
            }

            // example.org and www.example.org are one site; ask the host already read, since the other one usually
            // only redirects (and redirects are not followed).
            if ($this->siteHost($url) === $host) {
                $url = (string) preg_replace('#^(https?://)[^/]+#i', '${1}'.parse_url($base, PHP_URL_HOST), $url);
            }

            // The same page in another language (/en/..., /id/...) adds tokens, not facts.
            if (isset($candidates[$url]) || $this->sameUrl($this->withoutLanguage($url), $this->withoutLanguage($base))
                || array_any($exclude, fn (string $read): bool => $this->sameUrl($url, $read) || $this->sameUrl($this->withoutLanguage($url), $this->withoutLanguage($read)))) {
                continue;
            }

            $path = mb_strtolower((string) parse_url($url, PHP_URL_PATH));
            $haystack = mb_strtolower($url.' '.strip_tags($match[2]));

            if ($this->siteHost($url) !== $host
                || preg_match('/\.(pdf|docx?|xlsx?|pptx?|zip|rar|jpe?g|png|gif|webp|mp4)$/', $path) === 1
                || preg_match('/(privasi|privacy|cookie|login|masuk|register-account)/', $path) === 1
                || ! array_any(self::SUBPAGE_HINTS, fn (string $hint): bool => str_contains($haystack, $hint))) {
                continue;
            }

            $candidate_path = mb_strtolower((string) parse_url($this->withoutLanguage($url), PHP_URL_PATH));
            $same_section = $section !== '/' && str_starts_with($candidate_path, $section);

            if ($deep) {
                if (! array_any(self::DEEP_SUBPAGE_HINTS, fn (string $hint): bool => str_contains($candidate_path, $hint))) {
                    continue;
                }
            } elseif ($section !== '/' && ! $same_section && substr_count(trim($candidate_path, '/'), '/') > 0) {
                // Deeper pages in another section belong to another programme of the same site.
                continue;
            }

            $strong = array_any(self::STRONG_SUBPAGE_HINTS, fn (string $hint): bool => str_contains($haystack, $hint));
            $candidates[$url] = [($same_section ? 3 : 0) + ($strong ? 2 : 0), -$order];
        }

        uasort($candidates, fn (array $a, array $b): int => $b <=> $a);

        return array_values(array_filter(array_keys($candidates), fn (string $url): bool => $this->isPublicUrl($url)));
    }

    /**
     * Fetch pages in parallel (redirects off, HTML only) and keep their HTML (for the next hop) and plain text.
     *
     * @param  list<string>  $urls
     * @return array<string, array{html: string, text: string}>
     */
    private function fetchPages(array $urls): array
    {
        if ($urls === []) {
            return [];
        }

        try {
            $responses = Http::pool(fn (Pool $pool): array => array_map(
                fn (string $url) => $pool->as($url)
                    ->timeout((int) config('ai.scholarship_research.extra_page_timeout_seconds', 5))
                    ->withOptions(['allow_redirects' => false])
                    ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; SkularBot/1.0; +https://skularship.com)', 'Accept' => 'text/html,application/xhtml+xml', 'Accept-Language' => 'id,en;q=0.8'])
                    ->get($url),
                $urls,
            ));
        } catch (Throwable) {
            return [];
        }

        $pages = [];

        foreach ($urls as $url) {
            $response = $responses[$url] ?? null;

            if (! $response instanceof Response || ! $response->successful() || ! str_contains(strtolower((string) $response->header('Content-Type')), 'html')) {
                continue;
            }

            $html = $this->withoutCode(substr($response->body(), 0, 4000000));
            $text = $this->plainText($html);

            if ($text !== '') {
                $pages[$url] = ['html' => $html, 'text' => mb_substr($text, 0, $this->budget('extra_page_chars', 5000))];
            }
        }

        return $pages;
    }

    /**
     * The host of a URL without "www.", so www.example.org and example.org count as one site.
     */
    private function siteHost(string $url): string
    {
        return (string) preg_replace('/^www\./', '', mb_strtolower((string) parse_url($url, PHP_URL_HOST)));
    }

    /**
     * Whether a source id is a comparison page from the internet (W1..Wn), not an official source.
     */
    private function isComparison(string $id): bool
    {
        return str_starts_with($id, 'W');
    }

    /**
     * Independent pages about the scholarship (campus, government, news), found by an internet search and read here
     * (public addresses, no redirects, HTML only), one per site and never the official site. A page that does not
     * name the scholarship is skipped. Empty when the cross-check is off or the search fails.
     *
     * @return list<array{id: string, url: string, text: string}>
     */
    private function comparisonSources(Scholarship $scholarship): array
    {
        if (! (bool) config('ai.scholarship_research.cross_check.enabled', true)) {
            return [];
        }

        $official_host = $this->siteHost((string) $scholarship->link);

        try {
            AiConfiguration::ensureTextModelConfigured();
            $agent = new ScholarshipSourceSearchAgent(
                $scholarship->scholarship_name,
                $scholarship->institution,
                $scholarship->level->label(),
                CarbonImmutable::now()->year,
                $official_host,
            );
            $payload = $this->structuredPayload($agent->prompt($agent->buildPrompt(), model: AiConfiguration::analysisModel()));
        } catch (Throwable $exception) {
            Log::warning('Scholarship source search failed', [
                'scholarship_id' => $scholarship->id,
                'reason' => AiFailureReason::fromThrowable($exception)->value,
                'exception' => $exception::class,
            ]);

            return [];
        }

        $limit = max(1, (int) config('ai.scholarship_research.cross_check.pages', 3));
        $hosts = $official_host === '' ? [] : [$official_host => true];
        $urls = [];

        foreach ((array) ($payload['results'] ?? []) as $result) {
            $url = is_array($result) ? trim((string) ($result['url'] ?? '')) : '';
            $host = $this->siteHost($url);

            if (preg_match('#^https?://#i', $url) !== 1 || $host === '' || isset($hosts[$host]) || ! $this->isPublicUrl($url)) {
                continue;
            }

            $hosts[$host] = true;
            $urls[] = $url;

            if (count($urls) >= $limit) {
                break;
            }
        }

        $name = $this->nameCore($scholarship->scholarship_name);
        $chars = max(1000, (int) config('ai.scholarship_research.cross_check.page_chars', 20000));
        $sources = [];

        foreach ($this->fetchPages($urls) as $url => $page) {
            if ($name !== '' && ! str_contains($this->bare($this->normalize($page['text'])), $name)) {
                continue;
            }

            $sources[] = ['id' => 'W'.(count($sources) + 1), 'url' => $url, 'text' => mb_substr($page['text'], 0, $chars)];
        }

        return $sources;
    }

    /**
     * The distinctive words of a scholarship name (without "beasiswa", "program", ...), at most two, bare: what a page
     * about it must write.
     */
    private function nameCore(string $name): string
    {
        $words = array_values(array_filter(
            explode(' ', $this->bare($this->normalize($name))),
            fn (string $word): bool => $word !== '' && ! in_array($word, ['beasiswa', 'scholarship', 'scholarships', 'program', 'bantuan', 'the', 'of'], true),
        ));

        return implode(' ', array_slice($words, 0, 2));
    }

    /**
     * Funding amount and breakdown from the research (permintaan Farhan 2026-12-09). Never when the team checked the
     * funding (`funding_source` admin). An item or total is kept only when its quote is found in a source read AND
     * contains the number itself; a figure quoted from a comparison page (W) also needs at least
     * `cross_check.min_confirmations` different sites writing it. A normal run only fills what is still empty, so
     * it never shrinks what the one-time deep research found; the total never replaces a value the team entered.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<int, array{id: string, url: string, text: string}>  $sources
     * @return array<string, mixed>
     */
    private function fundingUpdates(Scholarship $scholarship, array $payload, array $sources, bool $deep): array
    {
        $funding = $payload['funding'] ?? null;

        if ($scholarship->funding_source === 'admin' || ! is_array($funding) || $sources === []) {
            return [];
        }

        $haystacks = $this->haystacks($sources);
        $hosts = [];

        foreach ($sources as $source) {
            $hosts[$source['id']] = $this->siteHost($source['url']) ?: $source['id'];
        }

        $items = [];

        foreach (array_slice(is_array($funding['items'] ?? null) ? $funding['items'] : [], 0, 8) as $item) {
            if (! is_array($item)) {
                continue;
            }

            $label = $this->text($item['label'] ?? null, 80);
            $amount = $this->amount($item['amount'] ?? null);

            if ($label === null || $amount === null) {
                continue;
            }

            $max = $this->amount($item['amount_max'] ?? null);
            $max = $max !== null && $max > $amount ? $max : null;
            $checked = $this->checkedAmount($item, $amount, $max, $haystacks, $hosts);

            if ($checked === null) {
                continue;
            }

            $currency = strtoupper(trim((string) ($item['currency'] ?? '')));
            $unit = is_string($item['unit'] ?? null) && isset(FundingAmount::UNITS[$item['unit']]) ? $item['unit'] : null;
            $items[] = [
                'label' => $label,
                'amount' => $amount,
                'amount_max' => $max,
                'unit' => $unit,
                'currency' => preg_match('/^[A-Z]{3}$/', $currency) === 1 ? $currency : 'IDR',
                'note' => null,
                'source_url' => $checked['url'],
                'confirmations' => $checked['confirmations'],
                'origin' => 'ai',
            ];
        }

        $total = null;
        $total_min = $this->amount($funding['total_min'] ?? null);

        if ($total_min !== null) {
            $total_max = $this->amount($funding['total_max'] ?? null);
            $total_max = $total_max !== null && $total_max > $total_min ? $total_max : null;
            $checked = $this->checkedAmount(['source_id' => $funding['total_source_id'] ?? null, 'source_quote' => $funding['total_quote'] ?? null], $total_min, $total_max, $haystacks, $hosts);

            if ($checked !== null) {
                $approximate = ($funding['total_precision'] ?? null) === 'around'
                    || preg_match('/(sekitar|kurang lebih|hingga|sampai|maksimal|maks\.?|up to|approximately|around|±|~)/u', $this->normalize($checked['quote'])) === 1;
                $total = [
                    'benefit_value' => $total_min,
                    'benefit_value_max' => $total_max,
                    'funding_precision' => $approximate ? 'around' : 'exact',
                    'funding_basis' => $this->text($funding['total_basis'] ?? null, 80),
                ];
            }
        }

        if ($items === [] && $total === null) {
            return [];
        }

        $year = filter_var($funding['year'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => CarbonImmutable::now()->year - 3, 'max_range' => CarbonImmutable::now()->year + 1]]);
        $updates = [];

        if ($items !== [] && ($deep || ($scholarship->funding_breakdown ?? []) === [])) {
            $updates['funding_breakdown'] = $items;
        }

        $owns_total = $scholarship->funding_source === 'ai' || (int) $scholarship->benefit_value <= 0;

        if ($total !== null && $owns_total && ($deep || $scholarship->funding_precision === null)) {
            $updates = [...$updates, ...$total];
        }

        if ($updates !== []) {
            $updates['funding_year'] = $year === false ? null : $year;
            $updates['funding_source'] = 'ai';
        }

        return $updates;
    }

    /**
     * Where a figure was read, when it checks out: the quote is in a source and writes the number (and the upper
     * bound of a range); a quote from a comparison page also needs enough different sites writing the number as
     * money. Returns the source address, the quote and how many sites write it.
     *
     * @param  array<mixed>  $item
     * @param  array<string, array{url: string, text: string, words: array<string, true>}>  $haystacks
     * @param  array<string, string>  $hosts
     * @return array{url: string, quote: string, confirmations: int}|null
     */
    private function checkedAmount(array $item, int $amount, ?int $max, array $haystacks, array $hosts): ?array
    {
        [$id, $quote] = $this->quoteSource($item, $haystacks);

        if ($id === null || $quote === null) {
            return null;
        }

        $needle = $this->normalize($quote);

        if (! FundingAmount::appearsIn($amount, $needle) || ($max !== null && ! FundingAmount::appearsIn($max, $needle))) {
            return null;
        }

        $sites = [];

        foreach ($haystacks as $source_id => $haystack) {
            if (FundingAmount::appearsAsMoneyIn($amount, $haystack['text'])) {
                $sites[$hosts[$source_id] ?? $source_id] = true;
            }
        }

        $confirmations = max(1, count($sites));

        if ($this->isComparison($id) && $confirmations < max(1, (int) config('ai.scholarship_research.cross_check.min_confirmations', 2))) {
            return null;
        }

        return ['url' => $haystacks[$id]['url'], 'quote' => $quote, 'confirmations' => $confirmations];
    }

    /**
     * A positive whole amount from the model (at most 10^12), or null.
     */
    private function amount(mixed $value): ?int
    {
        $amount = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1_000_000_000_000]]);

        return $amount === false ? null : $amount;
    }

    /**
     * The page without scripts, styles, comments and drop-down option lists (a country picker is not content), also
     * an unclosed script/style at the end, at most 600 KB.
     */
    private function withoutCode(string $html): string
    {
        foreach (['#<(script|style|noscript|template|select|datalist)\b[^>]*>.*?</\1\s*>#is', '#<!--.*?-->#s', '#<(script|style)\b.*$#is'] as $pattern) {
            // A regex limit on a huge page returns null: keep the page as it was rather than lose it.
            $html = preg_replace($pattern, ' ', $html) ?? $html;
        }

        return mb_substr($html, 0, 600000);
    }

    /**
     * Readable text of an HTML page (scripts, styles, menus and footers dropped).
     */
    private function plainText(string $html): string
    {
        $text = (string) preg_replace('#<(script|style|noscript|svg|nav|footer)[^>]*>.*?</\1>#is', ' ', $html);
        $text = html_entity_decode(strip_tags((string) preg_replace('#<(br|/p|/li|/h\d|/tr|/div)[^>]*>#i', "\n", $text)), ENT_QUOTES | ENT_HTML5);
        $text = (string) preg_replace('/[ \t\x{00A0}]+/u', ' ', $text);
        // Cookie banners repeat on every page and never hold a requirement.
        $text = (string) preg_replace('/^.*cookie.*$/mi', '', $text);

        return trim((string) preg_replace('/\n\s*\n+/u', "\n", $text));
    }

    /**
     * Links on the page that look like official files (PDF or a guide-like name).
     *
     * @return array<int, array{title: string, url: string}>
     */
    private function fileLinks(string $html, string $base): array
    {
        preg_match_all('#<a\s[^>]*href=["\']([^"\'\#]+)["\'][^>]*>(.*?)</a>#is', $html, $matches, PREG_SET_ORDER);

        $links = [];

        foreach ($matches as $match) {
            $url = $this->absoluteUrl(trim(html_entity_decode($match[1])), $base);
            $title = trim((string) preg_replace('/\s+/u', ' ', strip_tags(html_entity_decode($match[2]))));

            if ($url === null || isset($links[$url])) {
                continue;
            }

            $haystack = strtolower($url.' '.$title);
            $is_pdf = str_contains(strtolower((string) parse_url($url, PHP_URL_PATH)), '.pdf');
            $is_hint = array_any(self::FILE_HINTS, fn (string $hint): bool => str_contains($haystack, $hint));

            if ($is_pdf || $is_hint) {
                $links[$url] = ['title' => mb_substr($title === '' ? basename((string) parse_url($url, PHP_URL_PATH)) : $title, 0, 140), 'url' => $url];
            }

            if (count($links) >= 25) {
                break;
            }
        }

        return array_values($links);
    }

    /**
     * Resolve a link against the page address; only http(s) results are kept.
     */
    private function absoluteUrl(string $href, string $base): ?string
    {
        return PublicUrl::resolve($href, $base);
    }

    /**
     * Whether a URL is http(s) and every address of its host is public (no local or private network).
     */
    private function isPublicUrl(string $url): bool
    {
        return PublicUrl::isPublic($url);
    }

    /**
     * The facts the team entered, for the agent.
     *
     * @return array<string, string>
     */
    private function facts(Scholarship $scholarship): array
    {
        return [
            'Nama' => $scholarship->scholarship_name,
            'Penyelenggara' => (string) $scholarship->institution,
            'Jenjang' => $scholarship->level->label(),
            'Lokasi' => (string) $scholarship->location,
            'IPK minimal' => $scholarship->minimumGpa() === null ? '' : (string) $scholarship->minimumGpa(),
            'Usia maksimal' => $scholarship->maximum_age === null ? '' : $scholarship->maximum_age.' tahun',
            'SKTM' => $scholarship->sktm_require ? 'wajib' : '',
            'Semester pendaftar' => (string) $scholarship->semesterLabel(),
            'Syarat' => implode(', ', array_map(fn (ScholarshipRequirement $tag): string => $tag->label(), $scholarship->requirements())),
            'Dibuka' => (string) $scholarship->opening_date?->toDateString(),
            'Ditutup' => (string) $scholarship->closing_date?->toDateString(),
            'Rumpun jurusan' => implode(', ', array_map(fn (StudyField $field): string => $field->label(), $scholarship->acceptedStudyFields())),
            'Jenis kampus' => implode(', ', array_map(fn (CampusType $type): string => $type->label(), $scholarship->acceptedCampusTypes())),
            'Kampus tertentu' => implode(', ', $scholarship->campusList()),
            'Provinsi' => implode(', ', $scholarship->provinceList()),
            'Pendanaan' => (string) $scholarship->funding_type?->label(),
            'Situs resmi' => (string) $scholarship->link,
            'Catatan tim' => (string) $scholarship->note,
        ];
    }

    /**
     * Every document the agent returned, sourced ones first (revisi 2026-12-05 malam, lenient). A document is linked
     * to a source when its quote is in the source it names (or any source read), exactly or with most of its words;
     * otherwise `source_url` stays null and the mentee sees it as common for this kind of scholarship.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<int, array{id: string, url: string, text: string}>  $sources
     * @return array<int, array{key: string, name: string, detail: string|null, required: bool, example: string|null, source_url: string|null, source_quote: string|null, verified: bool}>
     */
    private function documents(array $payload, array $sources): array
    {
        $haystacks = $this->haystacks($sources);
        $sourced = [];
        $max = (int) config('ai.scholarship_research.max_documents', 16);

        foreach ((array) ($payload['documents'] ?? []) as $document) {
            if (! is_array($document)) {
                continue;
            }

            $name = $this->text($document['name'] ?? null, 80);

            if ($name === null) {
                continue;
            }

            $key = substr(md5(mb_strtolower($name)), 0, 10);

            if (isset($sourced[$key])) {
                continue;
            }

            [$source_url, $quote] = $this->traceQuote($document, $haystacks);

            if ($source_url !== null && ! $this->quoteIsAbout((string) ($document['source_quote'] ?? ''), $name.' '.($document['detail'] ?? ''))) {
                [$source_url, $quote] = [null, null];
            }

            // Strict (keputusan Farhan 2026-12-08): a document no source names is never shown.
            if ($source_url === null) {
                continue;
            }

            $sourced[$key] = [
                'key' => $key,
                'name' => $name,
                'detail' => $this->onlyFromSources($this->text($document['detail'] ?? null, 300), $haystacks),
                'required' => ($document['required'] ?? true) !== false,
                'example' => $this->onlyFromSources($this->text($document['example'] ?? null, 300), $haystacks),
                'source_url' => $source_url,
                'source_quote' => $quote,
                'verified' => false,
            ];
        }

        return array_slice(array_values($sourced), 0, $max);
    }

    /**
     * Document kinds in Indonesian and English (QC 2026-12-05, live check): a quote only links a document to a source
     * when it is about the same kind of document. Live runs linked "Bukti penerimaan universitas" to "Trying to find
     * the right courses" and an essay to a sentence about the master's course. Terms match at a word start, so stems
     * such as "translat" cover every form.
     *
     * @var array<string, list<string>>
     */
    private const DOCUMENT_KINDS = [
        'identity' => ['ktp', 'identitas', 'identity', 'passport', 'paspor', 'nik', 'kewarganegaraan', 'citizenship', 'nationality'],
        'degree' => ['ijazah', 'diploma', 'degree', 'gelar', 'graduat', 'kelulusan', 'lulus'],
        'transcript' => ['transkrip', 'transcript', 'ipk', 'gpa', 'grade', 'academic record', 'nilai akademik', 'rapor'],
        'reference' => ['rekomendasi', 'recommend', 'reference', 'referee', 'referensi'],
        'essay' => ['esai', 'essay', 'motivation', 'motivasi', 'personal statement', 'statement of purpose', 'rencana studi', 'study plan', 'kontribusi', 'contribution', 'leadership', 'kepemimpinan', 'networking', 'career plan', 'rencana karier'],
        'language' => ['ielts', 'toefl', 'english', 'bahasa inggris', 'language', 'duolingo', 'pte', 'toeic', 'jlpt', 'hsk'],
        'cv' => ['cv', 'curriculum vitae', 'resume', 'riwayat hidup'],
        'work' => ['work experience', 'pengalaman kerja', 'employment', 'bekerja', 'working', 'pekerjaan', 'izin belajar'],
        'university' => ['university', 'universitas', 'kampus', 'offer', 'loa', 'letter of acceptance', 'acceptance', 'admission', 'unconditional', 'conditional', 'perguruan tinggi'],
        'health' => ['sehat', 'kesehatan', 'health', 'medical', 'medis', 'bebas narkoba', 'drug'],
        'photo' => ['foto', 'photo', 'pas foto'],
        'declaration' => ['pernyataan', 'declaration', 'materai', 'meterai', 'surat pernyataan', 'pakta'],
        'family' => ['kartu keluarga', 'family', 'penghasilan', 'income', 'sktm', 'kip', 'tidak mampu', 'ekonomi'],
        'achievement' => ['prestasi', 'achievement', 'award', 'penghargaan', 'sertifikat', 'certificate', 'portofolio', 'portfolio'],
        'research' => ['proposal', 'research', 'riset', 'penelitian', 'publikasi', 'publication'],
        'translation' => ['terjemah', 'translat', 'penerjemah'],
    ];

    /**
     * The selection stages and what each needs, in the order the agent gave (max `max_stages`).
     *
     * @param  array<string, mixed>  $payload
     * @param  array<int, array{id: string, url: string, text: string}>  $sources
     * @return array<int, array{kind: string, title: string, body: string|null, example: string|null, timing: string|null, after_submit: bool|null, source_url: string|null, source_quote: string|null}>
     */
    private function stages(array $payload, array $sources): array
    {
        $haystacks = $this->haystacks($sources);
        $stages = [];

        foreach ((array) ($payload['stages'] ?? []) as $stage) {
            if (! is_array($stage) || count($stages) >= (int) config('ai.scholarship_research.max_stages', 8)) {
                continue;
            }

            $title = $this->text($stage['title'] ?? null, 160);

            if ($title === null) {
                continue;
            }

            [$source_url, $quote] = $this->traceQuote($stage, $haystacks);
            $kind = (ScholarshipStepKind::tryFrom(is_string($stage['kind'] ?? null) ? $stage['kind'] : '') ?? ScholarshipStepKind::Lainnya)->value;

            // Strict (keputusan Farhan 2026-12-08): a stage no source names is never shown, its quote must be about
            // that kind of stage, and every test/document term of its title must be written in the sources.
            if ($source_url === null
                || ! $this->stageQuoteIsAbout((string) $quote, $kind)
                || $this->unsupportedClaims($title, implode(' ', array_column($haystacks, 'text'))) !== []) {
                continue;
            }

            $stages[] = [
                'kind' => (ScholarshipStepKind::tryFrom(is_string($stage['kind'] ?? null) ? $stage['kind'] : '') ?? ScholarshipStepKind::Lainnya)->value,
                'title' => $title,
                'body' => $this->onlyFromSources($this->text($stage['needs'] ?? null, 600), $haystacks),
                'example' => $this->onlyFromSources($this->text($stage['example'] ?? null, 900), $haystacks),
                'timing' => $this->text($stage['timing'] ?? null, 120),
                'after_submit' => is_bool($stage['after_submit'] ?? null) ? $stage['after_submit'] : null,
                'source_url' => $source_url,
                'source_quote' => $quote,
            ];
        }

        return $stages;
    }

    /**
     * Where each eligibility and schedule value the AI filled was read (keputusan Farhan 2026-12-08: every data the AI
     * takes names its source, so a wrong value points to the source, not to Skular). A value without a traceable quote
     * is kept as "umum" (general knowledge, check again).
     *
     * @param  array<string, mixed>  $payload
     * @param  array<int, array{id: string, url: string, text: string}>  $sources
     * @return array<string, array{url: string|null, quote: string|null}> Field => source.
     */
    private function fieldSources(array $payload, array $sources): array
    {
        $haystacks = $this->haystacks($sources);
        $fields = [];

        foreach ((array) ($payload['field_sources'] ?? []) as $item) {
            $field = is_array($item) && is_string($item['field'] ?? null) ? trim($item['field']) : '';

            if (! in_array($field, self::SOURCED_FIELDS, true) || isset($fields[$field])) {
                continue;
            }

            [$url, $quote] = $this->traceQuote($item, $haystacks);
            $fields[$field] = ['url' => $url, 'quote' => $quote];
        }

        return $fields;
    }

    /**
     * The value of a research budget: the deep run's own value when it has one (config ...scholarship_research.deep),
     * else the normal one.
     */
    private function budget(string $key, int $default): int
    {
        $normal = (int) config('ai.scholarship_research.'.$key, $default);

        return $this->deep ? (int) config('ai.scholarship_research.deep.'.$key, $normal) : $normal;
    }

    /**
     * Normalized full text of every source, by id.
     *
     * @param  array<int, array{id: string, url: string, text: string}>  $sources
     * @return array<string, array{url: string, text: string, words: array<string, true>}>
     */
    private function haystacks(array $sources): array
    {
        $haystacks = [];

        foreach ($sources as $source) {
            $text = $this->normalize($source['text']);
            $haystacks[$source['id']] = ['url' => $source['url'], 'text' => $text, 'words' => array_fill_keys($this->words($text), true)];
        }

        return $haystacks;
    }

    /**
     * Find the source of an item's quote: the claimed source first, then any source; an exact match, or at least
     * 75% of the quote's words (3+ letters) in one source. Returns [source url, quote] or [null, null].
     *
     * @param  array<mixed>  $item
     * @param  array<string, array{url: string, text: string, words: array<string, true>}>  $haystacks
     * @return array{0: string|null, 1: string|null}
     */
    private function traceQuote(array $item, array $haystacks): array
    {
        [$id, $quote] = $this->quoteSource($item, $haystacks);

        return $id === null ? [null, null] : [$haystacks[$id]['url'], $quote];
    }

    /**
     * The id of the source that really contains an item's quote (the claimed source first), and the quote; or
     * [null, null].
     *
     * @param  array<mixed>  $item
     * @param  array<string, array{url: string, text: string, words: array<string, true>}>  $haystacks
     * @return array{0: string|null, 1: string|null}
     */
    private function quoteSource(array $item, array $haystacks): array
    {
        $quote = $this->text($item['source_quote'] ?? null, 300);

        if ($quote === null || $haystacks === [] || str_word_count($quote) < 2) {
            return [null, null];
        }

        $needle = $this->normalize($quote);
        $claimed = is_string($item['source_id'] ?? null) ? strtoupper(trim($item['source_id'])) : '';
        $order = isset($haystacks[$claimed]) ? [$claimed => $haystacks[$claimed], ...$haystacks] : $haystacks;

        foreach ($order as $id => $haystack) {
            if (str_contains($haystack['text'], $needle)) {
                return [(string) $id, $quote];
            }
        }

        // Keputusan Farhan 2026-12-08 (TPA dan CV di BU): the old "75% of the words anywhere on the page" match let
        // made-up quotes through, so only the quote itself counts, compared without punctuation.
        $bare = $this->bare($needle);

        foreach ($order as $id => $haystack) {
            if ($bare !== '' && str_contains($this->bare($haystack['text']), $bare)) {
                return [(string) $id, $quote];
            }
        }

        return [null, null];
    }

    /**
     * Keep only the sentences of an AI text whose document terms and numbers are written in the sources read
     * (keputusan Farhan 2026-12-08): "unggah ... SKTM/KIP ..." is dropped when no source says SKTM or KIP, and
     * "IPK minimal 3.25" when no source says 3.25. Returns null when nothing is left.
     *
     * @param  array<string, array{url: string, text: string, words: array<string, true>}>  $haystacks
     */
    private function onlyFromSources(?string $text, array $haystacks): ?string
    {
        if ($text === null || $haystacks === []) {
            return $haystacks === [] ? null : $text;
        }

        $corpus = implode(' ', array_column($haystacks, 'text'));
        $sentences = preg_split('/(?<=[.!?])\s+/u', $text) ?: [$text];
        $kept = array_filter($sentences, fn (string $sentence): bool => $this->unsupportedClaims($sentence, $corpus) === []);

        return $this->text(implode(' ', $kept), 900);
    }

    /**
     * The document terms and numbers of a sentence that do not appear in the sources' text.
     *
     * @return list<string>
     */
    private function unsupportedClaims(string $sentence, string $corpus): array
    {
        $sentence = $this->normalize($sentence);
        $missing = [];

        foreach ([...self::DOCUMENT_KINDS, 'selection_test' => self::SELECTION_TEST_TERMS] as $terms) {
            foreach ($terms as $term) {
                $pattern = '/(?<![\p{L}\p{N}])'.preg_quote($term, '/').'/u';

                if (preg_match($pattern, $sentence) === 1 && preg_match($pattern, $corpus) !== 1) {
                    $missing[] = $term;
                }
            }
        }

        preg_match_all('/\d+(?:[.,]\d+)?/u', $sentence, $numbers);

        foreach ($numbers[0] as $number) {
            $variants = array_unique([$number, str_replace(',', '.', $number), str_replace('.', ',', $number)]);
            $found = array_filter($variants, fn (string $variant): bool => preg_match('/(?<![\d.,])'.preg_quote($variant, '/').'(?![\d])/u', $corpus) === 1);

            if ($found === []) {
                $missing[] = $number;
            }
        }

        return $missing;
    }

    /**
     * The new AI documents after the ones the team verified (keputusan Farhan 2026-12-08: verifikasi bertahap). A
     * verified document is kept exactly as the team left it, and an AI document with the same key or name is dropped.
     *
     * @param  array<int, array{key: string, name: string, detail: string|null, required: bool, example: string|null, source_url: string|null, source_quote: string|null, verified: bool}>  $documents
     * @return array<int, array<string, mixed>>
     */
    private function withVerifiedDocuments(Scholarship $scholarship, array $documents): array
    {
        $verified = array_values(array_filter($scholarship->research_documents ?? [], fn (array $document): bool => (bool) ($document['verified'] ?? false)));
        $taken = [];

        foreach ($verified as $document) {
            $taken[(string) $document['key']] = true;
            $taken[mb_strtolower(trim((string) $document['name']))] = true;
        }

        $new = array_filter($documents, fn (array $document): bool => ! isset($taken[$document['key']]) && ! isset($taken[mb_strtolower(trim($document['name']))]));

        return [...$verified, ...array_values($new)];
    }

    /**
     * Names of selection tests and stages that must be written in the sources before a stage title or text may use
     * them (keputusan Farhan 2026-12-08: a made-up TPA in BU).
     *
     * @var list<string>
     */
    private const SELECTION_TEST_TERMS = ['potensi akademik', 'tpa', 'psikotes', 'psikologi', 'skolastik', 'tbs', 'cbt', 'lgd', 'leaderless', 'fgd', 'medical check', 'tes kesehatan', 'tes substansi', 'esai on the spot', 'on the spot'];

    /**
     * Words that show a requirement tag is really written in the sources.
     *
     * @var array<string, list<string>>
     */
    private const TAG_TERMS = [
        'ielts' => ['ielts'], 'toefl_ibt' => ['toefl'], 'toefl_itp' => ['toefl'], 'duolingo' => ['duolingo'], 'toeic' => ['toeic'],
        'sat' => ['sat '], 'gre' => ['gre '], 'gmat' => ['gmat'],
        'loa_unconditional' => ['loa', 'letter of acceptance', 'unconditional', 'surat penerimaan'], 'loa_conditional' => ['loa', 'letter of acceptance', 'conditional', 'surat penerimaan'],
        'rekomendasi' => ['rekomendasi', 'recommend', 'reference', 'referee'], 'esai' => ['esai', 'essay', 'motivation', 'motivasi', 'personal statement'],
        'wawancara' => ['wawancara', 'interview'], 'portofolio' => ['portofolio', 'portfolio'], 'proposal' => ['proposal'],
        'cv' => ['cv', 'curriculum vitae', 'resume', 'riwayat hidup'], 'prestasi' => ['prestasi', 'achievement', 'award'],
        'sktm' => ['sktm', 'tidak mampu', 'kip'], 'surat_sehat' => ['sehat', 'health', 'medical'],
    ];

    /**
     * Whether a requirement tag's term is written in the sources (normalized text).
     */
    private function tagIsInSources(string $tag, string $corpus): bool
    {
        foreach (self::TAG_TERMS[$tag] ?? [] as $term) {
            if (preg_match('/(?<![\p{L}\p{N}])'.preg_quote($term, '/').'/u', $corpus) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Words that show a quote really names a selection stage of that kind (a "tes" stage quoted from a sentence about
     * documents put a TPA into BU).
     *
     * @var array<string, list<string>>
     */
    private const STAGE_TERMS = [
        'esai' => ['esai', 'essay', 'motivation', 'motivasi', 'statement', 'proposal', 'rencana studi', 'study plan', 'karya tulis'],
        'tes' => ['tes', 'test', 'ujian', 'exam', 'tpa', 'potensi', 'skolastik', 'ielts', 'toefl', 'toeic', 'duolingo', 'gre', 'gmat', 'sat', 'bahasa inggris', 'english', 'cbt', 'online test'],
        'wawancara' => ['wawancara', 'interview'],
    ];

    /**
     * Whether a stage quote names a stage of that kind; kinds without terms (berkas, kirim, lainnya) need no check.
     */
    private function stageQuoteIsAbout(string $quote, string $kind): bool
    {
        $terms = self::STAGE_TERMS[$kind] ?? [];
        $quote = $this->normalize($quote);

        return $terms === [] || array_filter($terms, fn (string $term): bool => preg_match('/(?<![\p{L}\p{N}])'.preg_quote($term, '/').'/u', $quote) === 1) !== [];
    }

    /**
     * Whether a quote is about the same kind of document as the document's name and detail. A document of a kind
     * the list does not know keeps its quote (lenient).
     */
    private function quoteIsAbout(string $quote, string $document): bool
    {
        $kinds = $this->documentKinds($document);

        return $kinds === [] || array_intersect($kinds, $this->documentKinds($quote)) !== [];
    }

    /**
     * The document kinds (DOCUMENT_KINDS keys) a text mentions.
     *
     * @return list<string>
     */
    private function documentKinds(string $text): array
    {
        $text = mb_strtolower($text);
        $kinds = [];

        foreach (self::DOCUMENT_KINDS as $kind => $terms) {
            foreach ($terms as $term) {
                if (preg_match('/(?<![\p{L}\p{N}])'.preg_quote($term, '/').'/u', $text) === 1) {
                    $kinds[] = $kind;

                    break;
                }
            }
        }

        return $kinds;
    }

    /**
     * Words of 3+ letters in a normalized text.
     *
     * @return array<int, string>
     */
    private function words(string $text): array
    {
        preg_match_all('/[\p{L}\p{N}]{3,}/u', $text, $matches);

        return $matches[0];
    }

    /**
     * The relevant lines of a source (requirements, documents, stages, schedule) with one line of context, up to
     * the limit, after a short opening of the page; a short source or one without such lines is sent as it is (cut
     * to the limit).
     */
    private function focusedText(string $text, int $limit): string
    {
        if (mb_strlen($text) <= $limit) {
            return $text;
        }

        $lines = preg_split('/\n/u', $text) ?: [];
        $keep = [];

        foreach ($lines as $index => $line) {
            if (preg_match(self::FOCUS_PATTERN, mb_strtolower($line)) === 1) {
                $keep[$index - 1] = true;
                $keep[$index] = true;
                $keep[$index + 1] = true;
            }
        }

        ksort($keep);
        $focused = '';
        $previous = -2;

        foreach (array_keys($keep) as $index) {
            $line = trim($lines[$index] ?? '');

            if ($line === '') {
                continue;
            }

            $focused .= ($index > $previous + 1 && $focused !== '' ? "…\n" : '').$line."\n";
            $previous = $index;

            if (mb_strlen($focused) >= $limit) {
                break;
            }
        }

        $focused = rtrim($focused);

        if ($focused === '') {
            return mb_substr($text, 0, $limit);
        }

        // A short focus also gets the page's opening lines (what the scholarship is), within a small budget.
        $room = min(1500, $limit - mb_strlen($focused) - 2);

        return $room > 200 ? mb_substr($text, 0, $room)."\n…\n".$focused : mb_substr($focused, 0, $limit);
    }

    /**
     * Keep only files the agent picked from the links that were really on the page.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<int, array{title: string, url: string}>  $links
     * @return array<int, array{title: string, url: string, kind: string}>
     */
    private function files(array $payload, array $links): array
    {
        $known = array_column($links, 'url');
        $files = [];
        $kinds = ['guidebook', 'panduan', 'peraturan', 'formulir', 'lainnya'];

        foreach ((array) ($payload['files'] ?? []) as $file) {
            if (! is_array($file) || count($files) >= (int) config('ai.scholarship_research.max_files', 6)) {
                continue;
            }

            $url = is_string($file['url'] ?? null) ? trim($file['url']) : '';

            if (! in_array($url, $known, true)) {
                continue;
            }

            $kind = is_string($file['kind'] ?? null) && in_array($file['kind'], $kinds, true) ? $file['kind'] : 'lainnya';

            $files[$url] = [
                'title' => $this->text($file['title'] ?? null, 120) ?? 'Dokumen resmi',
                'url' => $url,
                'kind' => $kind,
            ];
        }

        return array_values($files);
    }

    /**
     * Where the research came from (shown behind "Cek sumber").
     *
     * @param  array<int, array{id: string, url: string, text: string}>  $read
     * @return array<int, array{label: string, url: string|null, note: string, read?: bool}>
     */
    private function sources(Scholarship $scholarship, bool $page_read, array $read, int $reports): array
    {
        $sources = [];

        if ((string) $scholarship->link !== '') {
            $sources[] = [
                'label' => 'Situs resmi penyelenggara',
                'url' => (string) $scholarship->link,
                'note' => $page_read ? 'Dibaca langsung oleh AI.' : 'Belum bisa dibaca otomatis (situsnya menolak dibaca mesin atau butuh JavaScript).',
                'read' => $page_read,
            ];
        }

        foreach ($read as $source) {
            if (str_starts_with($source['id'], 'B')) {
                $sources[] = ['label' => $this->booklet_label ?? 'Booklet / panduan resmi', 'url' => $source['url'], 'note' => 'Dibaca AI untuk tahapan seleksi, syarat, dan jadwal.'];
            } elseif ($this->isComparison($source['id'])) {
                $sources[] = ['label' => 'Sumber pembanding (bukan resmi)', 'url' => $source['url'], 'note' => 'Dipakai hanya untuk cek silang besaran dana.'];
            } elseif (! $this->sameUrl($source['url'], (string) $scholarship->link)) {
                $sources[] = ['label' => 'Halaman resmi terkait', 'url' => $source['url'], 'note' => 'Dibaca AI untuk cek ulang syarat dan berkas.'];
            }
        }

        $sources[] = ['label' => 'Data beasiswa dari tim Skular', 'url' => null, 'note' => 'Jenjang, syarat, dan tanggal yang diisi tim.'];

        if ($reports > 0) {
            $sources[] = ['label' => 'Laporan dari pengguna', 'url' => null, 'note' => $reports.' laporan ikut dibaca AI.'];
        }

        return $sources;
    }

    /**
     * A normalized text without punctuation, for comparing quotes.
     */
    private function bare(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text)));
    }

    /**
     * Lowercase text with collapsed whitespace and unified quotes, for quote checks.
     */
    private function normalize(string $text): string
    {
        $text = mb_strtolower(str_replace(['“', '”', '‘', '’'], ['"', '"', "'", "'"], $text));

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * The address without a leading two-letter language segment (/en/, /id/).
     */
    private function withoutLanguage(string $url): string
    {
        return (string) preg_replace('#^(https?://[^/]+)/[a-z]{2}(?=/|$)#i', '$1', $url);
    }

    /**
     * Same page despite http/https, "www.", a trailing slash or a #fragment.
     */
    private function sameUrl(string $a, string $b): bool
    {
        $clean = fn (string $url): string => rtrim((string) preg_replace(['#^https?://(www\.)?#i', '/#.*$/'], '', trim($url)), '/');

        return mb_strtolower($clean($a)) === mb_strtolower($clean($b));
    }

    /**
     * Trim a model string, drop markup and limit its length.
     */
    private function text(mixed $value, int $limit): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim(strip_tags($value));

        return $value === '' ? null : mb_substr($value, 0, $limit);
    }

    /**
     * Eligibility limits and schedule from the research (data beasiswa 2026-12-08). Limits checked by the team
     * (`eligibility_source` admin) are never touched; GPA, age and dates the team entered are only filled when empty;
     * the AI-owned lists (study fields, campus kinds, campuses, provinces) follow the latest research. An empty list
     * is stored as [] = "checked, not limited", so matching can tell it from "never checked" (null).
     *
     * Keputusan Farhan 2026-12-08: a limit is only taken when its source quote was found in a source read; an
     * AI-owned limit without a source is cleared (null = not checked yet) instead of guessed.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, array{url: string|null, quote: string|null}>  $field_sources
     * @return array<string, mixed>
     */
    private function eligibilityUpdates(Scholarship $scholarship, array $payload, array $field_sources = []): array
    {
        $sourced = fn (string $field): bool => filled($field_sources[$field]['url'] ?? null);
        $updates = [];
        $now = CarbonImmutable::now();

        // Schedule: empty dates are filled; a closed period is replaced by a newer one the source states.
        $opening = $sourced('opening_date') ? $this->sourceDate($payload['opening_date'] ?? null) : null;
        $closing = $sourced('closing_date') ? $this->sourceDate($payload['closing_date'] ?? null) : null;

        if ($opening !== null && $closing !== null && $closing->lt($opening)) {
            $opening = null;
            $closing = null;
        }

        $stale = $scholarship->closing_date !== null && $scholarship->closing_date->lt($now->startOfDay());

        if ($closing !== null && ($scholarship->closing_date === null || ($stale && $closing->gt($scholarship->closing_date)))) {
            $updates['closing_date'] = $closing->toDateString();

            if ($opening !== null) {
                $updates['opening_date'] = $opening->toDateString();
            }
        } elseif ($opening !== null && $scholarship->opening_date === null) {
            $updates['opening_date'] = $opening->toDateString();
        }

        if ($scholarship->usual_open_month === null) {
            $month = filter_var($payload['usual_open_month'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 12]]);
            $updates['usual_open_month'] = $month !== false ? $month : $opening?->month;
        }

        if ($scholarship->eligibility_source === 'admin') {
            return $updates;
        }

        $gpa = is_numeric($payload['min_gpa'] ?? null) ? round((float) $payload['min_gpa'], 2) : 0.0;

        if ($scholarship->minimum_value === null && $gpa > 0 && $gpa <= 4 && $sourced('min_gpa')) {
            $updates['minimum_value'] = number_format($gpa, 2, '.', '');
        }

        $age = filter_var($payload['max_age'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 15, 'max_range' => 70]]);

        if ($scholarship->maximum_age === null && $age !== false && $sourced('max_age')) {
            $updates['maximum_age'] = $age;
        }

        // SKTM is a fatal claim (it rules mentees out): only with a source, and an earlier AI guess is undone.
        $updates['sktm_require'] = ($payload['sktm_required'] ?? false) === true && $sourced('sktm_required');

        $fields = StudyField::sanitize(is_array($payload['study_fields'] ?? null) ? $payload['study_fields'] : []);
        $types = CampusType::sanitize(is_array($payload['campus_types'] ?? null) ? $payload['campus_types'] : []);

        return [
            ...$updates,
            'study_fields' => count($fields) === count(StudyField::cases()) ? [] : ($fields === [] || $sourced('study_fields') ? $fields : null),
            'campus_types' => count($types) === count(CampusType::scholarshipOptions()) ? [] : ($types === [] || $sourced('campus_types') ? $types : null),
            'campuses' => ($campuses = $this->campusNames($payload['campuses'] ?? null)) === [] || $sourced('campuses') ? $campuses : null,
            'provinces' => ($provinces = $this->provinceNames($payload['provinces'] ?? null)) === [] || $sourced('provinces') ? $provinces : null,
            'eligibility_source' => 'ai',
            'eligibility_checked_at' => $now,
        ];
    }

    /**
     * A YYYY-MM-DD date from the research, only within two years of today (the agent must not guess).
     */
    private function sourceDate(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($value)) !== 1) {
            return null;
        }

        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', trim($value));
        } catch (Throwable) {
            return null;
        }

        if (! $date instanceof CarbonImmutable || $date->format('Y-m-d') !== trim($value) || abs($date->year - CarbonImmutable::now()->year) > 2) {
            return null;
        }

        return $date;
    }

    /**
     * Clean campus names from the research (max 30, short, without duplicates).
     *
     * @return list<string>
     */
    private function campusNames(mixed $values): array
    {
        $names = [];

        foreach (is_array($values) ? $values : [] as $value) {
            $name = $this->text($value, 120);

            if ($name !== null && ! in_array(mb_strtolower($name), array_map('mb_strtolower', $names), true)) {
                $names[] = $name;
            }
        }

        return array_slice($names, 0, 30);
    }

    /**
     * Province names from the research, mapped onto config/regions.php (case and "Provinsi" prefix ignored).
     *
     * @return list<string>
     */
    private function provinceNames(mixed $values): array
    {
        $known = [];

        foreach ((array) config('regions.provinces', []) as $province) {
            $known[$this->provinceKey((string) $province)] = (string) $province;
        }

        $names = [];

        foreach (is_array($values) ? $values : [] as $value) {
            $key = is_string($value) ? $this->provinceKey($value) : '';

            if (isset($known[$key]) && ! in_array($known[$key], $names, true)) {
                $names[] = $known[$key];
            }
        }

        return $names;
    }

    /**
     * Comparable form of a province name.
     */
    private function provinceKey(string $name): string
    {
        $name = mb_strtolower(trim($name));
        $name = (string) preg_replace('/^provinsi\s+/u', '', $name);
        $name = str_replace(['daerah istimewa', 'daerah khusus ibukota', 'daerah khusus jakarta'], ['di', 'dki', 'dki'], $name);

        return (string) preg_replace('/[^a-z]/u', '', $name);
    }
}
