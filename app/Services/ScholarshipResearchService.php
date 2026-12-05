<?php

namespace App\Services;

use App\Ai\Agents\ScholarshipResearchAgent;
use App\Ai\AiConfiguration;
use App\Concerns\ExtractsStructuredResponse;
use App\Contracts\ScholarshipResearchServiceInterface;
use App\Enums\AiFailureReason;
use App\Enums\ScholarshipKnowledge;
use App\Enums\ScholarshipRequirement;
use App\Models\Scholarship;
use App\Models\ScholarshipInfoReport;
use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Reads a scholarship's official page and asks ScholarshipResearchAgent for the berkas checklist and the official
 * files, then saves them on the scholarship (research_* columns) for every mentee. One run per scholarship at a time
 * (Cache::lock); a closed tab does not stop it (ignore_user_abort). The page is fetched only over http(s) to a
 * public address (no internal hosts), and file links are only kept when they were really on that page.
 */
class ScholarshipResearchService implements ScholarshipResearchServiceInterface
{
    use ExtractsStructuredResponse;

    /**
     * Words that mark a link as an official file worth showing.
     */
    private const FILE_HINTS = ['guide', 'panduan', 'pedoman', 'juknis', 'booklet', 'handbook', 'faq', 'peraturan', 'ketentuan', 'persyaratan', 'requirement', 'alur', 'timeline', 'jadwal', 'formulir', 'template'];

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

            $scholarship->forceFill(['research_status' => 'processing', 'research_started_at' => CarbonImmutable::now()])->saveQuietly();

            [$page, $links, $page_read] = $this->readOfficialPage((string) $scholarship->link);
            $reports = $this->pendingReports($scholarship);
            $started_at = microtime(true);

            try {
                AiConfiguration::ensureTextModelConfigured();
                $model = AiConfiguration::analysisModel();
                $agent = new ScholarshipResearchAgent(
                    $this->facts($scholarship),
                    $page,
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

            $documents = $this->documents($payload, (string) $scholarship->link, $page);

            if ($documents === []) {
                $scholarship->forceFill(['research_status' => 'failed'])->saveQuietly();

                return false;
            }

            $updates = [
                'research_documents' => $documents,
                'research_files' => $this->files($payload, $links),
                'research_sources' => $this->sources($scholarship, $page_read, count($reports)),
                'research_status' => 'done',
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

            return true;
        } finally {
            $lock->release();
        }
    }

    /**
     * {@inheritDoc}
     */
    public function canRefresh(Scholarship $scholarship, User $user): bool
    {
        if (! $this->enabled() || $this->isRunning($scholarship)) {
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
     * Fetch the official page as plain text and collect its file links.
     *
     * @return array{0: string, 1: array<int, array{title: string, url: string}>, 2: bool}
     */
    private function readOfficialPage(string $url): array
    {
        if (! $this->isPublicUrl($url)) {
            return ['', [], false];
        }

        try {
            $response = Http::timeout((int) config('ai.scholarship_research.page_timeout_seconds', 12))
                ->withOptions(['allow_redirects' => ['max' => 3, 'protocols' => ['http', 'https']]])
                // Many official sites refuse unknown agents; the usual "Mozilla/5.0 (compatible; ...)" crawler form
                // is accepted more often and still says who is reading.
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; SkularBot/1.0; +https://skularship.com)', 'Accept' => 'text/html,application/xhtml+xml', 'Accept-Language' => 'id,en;q=0.8'])
                ->get($url);
        } catch (Throwable) {
            return ['', [], false];
        }

        if (! $response->successful() || ! str_contains(strtolower((string) $response->header('Content-Type')), 'html')) {
            return ['', [], false];
        }

        $html = mb_substr($response->body(), 0, 600000);
        $links = $this->fileLinks($html, $url);
        $text = (string) preg_replace('#<(script|style|noscript|svg|nav|footer)[^>]*>.*?</\1>#is', ' ', $html);
        $text = html_entity_decode(strip_tags((string) preg_replace('#<(br|/p|/li|/h\d|/tr|/div)[^>]*>#i', "\n", $text)), ENT_QUOTES | ENT_HTML5);
        $text = (string) preg_replace('/[ \t\x{00A0}]+/u', ' ', $text);
        $text = trim((string) preg_replace('/\n\s*\n+/u', "\n", $text));

        return [mb_substr($text, 0, (int) config('ai.scholarship_research.page_chars', 12000)), $links, $text !== ''];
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
        if (preg_match('#^https?://#i', $href) === 1) {
            return mb_substr($href, 0, 500);
        }

        if (str_starts_with($href, 'mailto:') || str_starts_with($href, 'javascript:') || str_starts_with($href, 'tel:')) {
            return null;
        }

        $parts = parse_url($base);

        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        $origin = $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');

        if (str_starts_with($href, '//')) {
            return $parts['scheme'].':'.$href;
        }

        if (str_starts_with($href, '/')) {
            return $origin.$href;
        }

        $dir = rtrim(dirname($parts['path'] ?? '/'), '/');

        return $origin.$dir.'/'.$href;
    }

    /**
     * Whether a URL is http(s) and every address of its host is public (no local or private network).
     */
    private function isPublicUrl(string $url): bool
    {
        $parts = parse_url($url);

        if (! is_array($parts) || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || ! isset($parts['host'])) {
            return false;
        }

        $host = $parts['host'];
        $addresses = filter_var($host, FILTER_VALIDATE_IP) !== false ? [$host] : (gethostbynamel($host) ?: []);

        if ($addresses === []) {
            return false;
        }

        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return false;
            }
        }

        return true;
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
     * Validate the documents the agent proposed.
     *
     * @param  array<string, mixed>  $payload
     *                                         A document counts as "from the official page" only when the server can check it: the quote the model copied is
     *                                         really in the page text (whitespace and case ignored), or the model gave the official URL itself. Anything else
     *                                         is marked as a pattern of similar scholarships, never as sourced.
     * @return array<int, array{key: string, name: string, detail: string|null, required: bool, example: string|null, source_url: string|null, source_quote: string|null}>
     */
    private function documents(array $payload, string $official, string $page = ''): array
    {
        $haystack = $this->normalize($page);

        $documents = [];
        $max = (int) config('ai.scholarship_research.max_documents', 16);

        foreach ((array) ($payload['documents'] ?? []) as $document) {
            if (! is_array($document) || count($documents) >= $max) {
                continue;
            }

            $name = $this->text($document['name'] ?? null, 80);

            if ($name === null) {
                continue;
            }

            $key = substr(md5(mb_strtolower($name)), 0, 10);

            if (isset($documents[$key])) {
                continue;
            }

            $source = $this->text($document['source_url'] ?? null, 500);
            $quote = $this->text($document['source_quote'] ?? null, 300);
            $quote_found = $quote !== null && $haystack !== '' && str_word_count($quote) >= 2 && str_contains($haystack, $this->normalize($quote));
            $url_given = $source !== null && $official !== '' && $this->sameUrl($source, $official);

            $documents[$key] = [
                'key' => $key,
                'name' => $name,
                'detail' => $this->text($document['detail'] ?? null, 300),
                'required' => ($document['required'] ?? true) !== false,
                'example' => $this->text($document['example'] ?? null, 300),
                // Only the official page itself is accepted as a source link: the model cannot invent one.
                'source_url' => $official !== '' && ($quote_found || $url_given) ? $official : null,
                'source_quote' => $quote_found ? $quote : null,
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
     * @return array<int, array{label: string, url: string|null, note: string, read?: bool}>
     */
    private function sources(Scholarship $scholarship, bool $page_read, int $reports): array
    {
        $sources = [];

        if ((string) $scholarship->link !== '') {
            $sources[] = [
                'label' => 'Situs resmi penyelenggara',
                'url' => (string) $scholarship->link,
                'note' => $page_read ? 'Dibaca langsung oleh AI.' : 'Belum bisa dibaca otomatis (situsnya menolak dibaca mesin atau butuh JavaScript), jadi AI memakai info tim dan pola beasiswa sejenis.',
                'read' => $page_read,
            ];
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
