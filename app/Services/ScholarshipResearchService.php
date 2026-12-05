<?php

namespace App\Services;

use App\Ai\Agents\ScholarshipResearchAgent;
use App\Ai\AiConfiguration;
use App\Concerns\ExtractsStructuredResponse;
use App\Contracts\ScholarshipLogoServiceInterface;
use App\Contracts\ScholarshipResearchServiceInterface;
use App\Enums\AiFailureReason;
use App\Enums\ScholarshipKnowledge;
use App\Enums\ScholarshipRequirement;
use App\Models\Scholarship;
use App\Models\ScholarshipInfoReport;
use App\Models\User;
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
 * `extra_pages` requirement/guide pages it links to on the same site), the agent checks every document against
 * the sources itself, and the server checks again that each quote is really in the source it names. Only
 * documents with such a quote are kept. With no accountable document at all the status becomes "unverified" and
 * the mentee sees "Coming soon": the team writes the checklist in Filament (status "admin", never overwritten).
 */
class ScholarshipResearchService implements ScholarshipResearchServiceInterface
{
    use ExtractsStructuredResponse;

    /**
     * Words in a same-site link (address or text) that mark a page worth reading as a second source.
     */
    private const SUBPAGE_HINTS = ['persyaratan', 'syarat', 'requirement', 'eligib', 'berkas', 'dokumen', 'document', 'panduan', 'pedoman', 'juknis', 'guide', 'faq', 'how-to-apply', 'cara-daftar', 'pendaftaran', 'registration', 'apply', 'ketentuan'];

    /**
     * Words that mark a link as an official file worth showing.
     */
    private const FILE_HINTS = ['guide', 'panduan', 'pedoman', 'juknis', 'booklet', 'handbook', 'faq', 'peraturan', 'ketentuan', 'persyaratan', 'requirement', 'alur', 'timeline', 'jadwal', 'formulir', 'template'];

    /**
     * @param  ScholarshipLogoServiceInterface  $logos  Picks the scholarship logo from the page the research already read.
     */
    public function __construct(private ScholarshipLogoServiceInterface $logos) {}

    /**
     * {@inheritDoc}
     */
    public function needsResearch(Scholarship $scholarship): bool
    {
        if (! $this->enabled()) {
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
    public function research(Scholarship $scholarship, bool $force = false): bool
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

            // A checklist written by the team is never replaced by the AI.
            if ($scholarship->research_status === self::STATUS_ADMIN) {
                return $scholarship->research_documents !== null && $scholarship->research_documents !== [];
            }

            $scholarship->forceFill(['research_status' => 'processing', 'research_started_at' => CarbonImmutable::now()])->saveQuietly();

            [$page, $links, $page_read, $html] = $this->readOfficialPage((string) $scholarship->link);

            // Revisi 2026-12-05: the same page also gives the scholarship logo, unless the team already set one.
            $this->logos->captureFromHtml($scholarship, $html, (string) $scholarship->link);

            // Several sources: the official page (S1) plus requirement/guide pages it links to on the same site.
            $sources = $page_read ? [['id' => 'S1', 'url' => (string) $scholarship->link, 'text' => $page]] : [];
            $sources = [...$sources, ...$this->readSubpages($html, (string) $scholarship->link, count($sources) + 1)];
            $reports = $this->pendingReports($scholarship);
            $started_at = microtime(true);

            try {
                AiConfiguration::ensureTextModelConfigured();
                $model = AiConfiguration::analysisModel();
                $agent = new ScholarshipResearchAgent(
                    $this->facts($scholarship),
                    $sources,
                    $links,
                    array_values(array_map(fn (ScholarshipInfoReport $report): string => trim($report->field->label().': '.$report->suggested_value.' '.(string) $report->note), $reports)),
                );
                $payload = $this->structuredPayload($agent->prompt($agent->buildPrompt(), model: $model));
            } catch (Throwable $exception) {
                $scholarship->forceFill(['research_status' => 'failed'])->saveQuietly();

                Log::warning('Scholarship research failed', [
                    'scholarship_id' => $scholarship->id,
                    'reason' => AiFailureReason::fromThrowable($exception)->value,
                    'exception' => $exception::class,
                    'message' => $exception->getMessage(),
                ]);

                return false;
            }

            $documents = $this->documents($payload, $sources);

            // Not one document could be traced to a source: show "Coming soon" instead of a guess (the team writes it).
            $updates = [
                'research_documents' => $documents,
                'research_files' => $this->files($payload, $links),
                'research_sources' => $this->sources($scholarship, $page_read, $sources, count($reports)),
                'research_status' => $documents === [] ? self::STATUS_UNVERIFIED : 'done',
                'researched_at' => CarbonImmutable::now(),
            ];

            // The team's own facts win: flags and tags are only filled while the scholarship is "Hanya informasi".
            if ($scholarship->knowledge_status === ScholarshipKnowledge::Info) {
                foreach (['requires_essay', 'requires_interview', 'requires_language_test'] as $flag) {
                    if (is_bool($payload[$flag] ?? null)) {
                        $updates[$flag] = $payload[$flag];
                    }
                }

                $tags = ScholarshipRequirement::sanitize(is_array($payload['requirement_tags'] ?? null) ? $payload['requirement_tags'] : []);

                if (ScholarshipRequirement::sanitize($scholarship->requirement_tags) === [] && $tags !== []) {
                    $updates['requirement_tags'] = $tags;
                }
            }

            $scholarship->forceFill($updates)->save();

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
            $lock->release();
        }
    }

    /**
     * {@inheritDoc}
     */
    public function canRefresh(Scholarship $scholarship, User $user): bool
    {
        if (! $this->enabled() || $this->isRunning($scholarship) || $scholarship->research_status === self::STATUS_ADMIN) {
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

        $next = $scholarship->researched_at->addDays((int) config('ai.scholarship_research.refresh_days', 7));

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

        $html = mb_substr($response->body(), 0, 600000);
        $links = $this->fileLinks($html, $url);
        $text = $this->plainText($html);

        return [mb_substr($text, 0, (int) config('ai.scholarship_research.page_chars', 12000)), $links, $text !== '', $html];
    }

    /**
     * Read up to `extra_pages` same-site pages the official page links to that look like requirement or guide pages,
     * in parallel (redirects off, public addresses only, HTML only).
     *
     * @return array<int, array{id: string, url: string, text: string}>
     */
    private function readSubpages(string $html, string $base, int $first_number): array
    {
        $limit = (int) config('ai.scholarship_research.extra_pages', 2);
        $host = mb_strtolower((string) parse_url($base, PHP_URL_HOST));

        if ($limit < 1 || $html === '' || $host === '') {
            return [];
        }

        preg_match_all('#<a\s[^>]*href=["\']([^"\'\#]+)["\'][^>]*>(.*?)</a>#is', $html, $matches, PREG_SET_ORDER);

        $urls = [];

        foreach ($matches as $match) {
            $url = $this->absoluteUrl(trim(html_entity_decode($match[1])), $base);

            if ($url === null || $this->sameUrl($url, $base) || in_array($url, $urls, true)) {
                continue;
            }

            $path = mb_strtolower((string) parse_url($url, PHP_URL_PATH));
            $haystack = mb_strtolower($url.' '.strip_tags($match[2]));

            if (mb_strtolower((string) parse_url($url, PHP_URL_HOST)) !== $host
                || preg_match('/\.(pdf|docx?|xlsx?|pptx?|zip|rar|jpe?g|png|gif|webp|mp4)$/', $path) === 1
                || ! array_any(self::SUBPAGE_HINTS, fn (string $hint): bool => str_contains($haystack, $hint))
                || ! $this->isPublicUrl($url)) {
                continue;
            }

            $urls[] = $url;

            if (count($urls) >= $limit) {
                break;
            }
        }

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

            $text = $this->plainText(mb_substr($response->body(), 0, 400000));

            if ($text !== '') {
                $pages[] = [
                    'id' => 'S'.($first_number + count($pages)),
                    'url' => $url,
                    'text' => mb_substr($text, 0, (int) config('ai.scholarship_research.extra_page_chars', 5000)),
                ];
            }
        }

        return $pages;
    }

    /**
     * Readable text of an HTML page (scripts, styles, menus and footers dropped).
     */
    private function plainText(string $html): string
    {
        $text = (string) preg_replace('#<(script|style|noscript|svg|nav|footer)[^>]*>.*?</\1>#is', ' ', $html);
        $text = html_entity_decode(strip_tags((string) preg_replace('#<(br|/p|/li|/h\d|/tr|/div)[^>]*>#i', "\n", $text)), ENT_QUOTES | ENT_HTML5);
        $text = (string) preg_replace('/[ \t\x{00A0}]+/u', ' ', $text);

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
            'Syarat' => implode(', ', array_map(fn (ScholarshipRequirement $tag): string => $tag->label(), $scholarship->requirements())),
            'Ditutup' => (string) $scholarship->closing_date?->toDateString(),
            'Situs resmi' => (string) $scholarship->link,
            'Catatan tim' => (string) $scholarship->note,
        ];
    }

    /**
     * Keep only the documents the server can trace to a source (revisi 2026-12-05): the quote the agent copied must
     * really be in the text of the source it names (whitespace and case ignored), or failing that in any source
     * read. A document without such a quote is dropped, never shown as a guess.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<int, array{id: string, url: string, text: string}>  $sources
     * @return array<int, array{key: string, name: string, detail: string|null, required: bool, example: string|null, source_url: string, source_quote: string}>
     */
    private function documents(array $payload, array $sources): array
    {
        $haystacks = [];

        foreach ($sources as $source) {
            $haystacks[$source['id']] = ['url' => $source['url'], 'text' => $this->normalize($source['text'])];
        }

        $documents = [];
        $max = (int) config('ai.scholarship_research.max_documents', 16);

        foreach ((array) ($payload['documents'] ?? []) as $document) {
            if (! is_array($document) || count($documents) >= $max || $haystacks === []) {
                continue;
            }

            $name = $this->text($document['name'] ?? null, 80);
            $quote = $this->text($document['source_quote'] ?? null, 300);

            if ($name === null || $quote === null || str_word_count($quote) < 2) {
                continue;
            }

            $key = substr(md5(mb_strtolower($name)), 0, 10);

            if (isset($documents[$key])) {
                continue;
            }

            $needle = $this->normalize($quote);
            $claimed = is_string($document['source_id'] ?? null) ? strtoupper(trim($document['source_id'])) : '';
            $found = isset($haystacks[$claimed]) && str_contains($haystacks[$claimed]['text'], $needle) ? $claimed : null;

            foreach ($haystacks as $id => $haystack) {
                if ($found === null && str_contains($haystack['text'], $needle)) {
                    $found = $id;
                }
            }

            if ($found === null) {
                continue;
            }

            $documents[$key] = [
                'key' => $key,
                'name' => $name,
                'detail' => $this->text($document['detail'] ?? null, 300),
                'required' => ($document['required'] ?? true) !== false,
                'example' => $this->text($document['example'] ?? null, 300),
                'source_url' => $haystacks[$found]['url'],
                'source_quote' => $quote,
            ];
        }

        return array_values($documents);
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
            if (! $this->sameUrl($source['url'], (string) $scholarship->link)) {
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
     * Lowercase text with collapsed whitespace and unified quotes, for quote checks.
     */
    private function normalize(string $text): string
    {
        $text = mb_strtolower(str_replace(['“', '”', '‘', '’'], ['"', '"', "'", "'"], $text));

        return trim((string) preg_replace('/\s+/u', ' ', $text));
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
}
