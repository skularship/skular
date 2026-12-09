<?php

namespace App\Services;

use App\Ai\Agents\BookletSearchAgent;
use App\Ai\AiConfiguration;
use App\Concerns\ExtractsStructuredResponse;
use App\Contracts\ScholarshipBookletServiceInterface;
use App\Contracts\ScholarshipResearchServiceInterface;
use App\Enums\AiFailureReason;
use App\Models\Scholarship;
use App\Models\ScholarshipBooklet;
use App\Models\ScholarshipStep;
use App\Models\User;
use App\Support\PublicUrl;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Finds, stores and reads scholarship booklets (keputusan Farhan 2026-12-08 malam, Beasiswa Garuda):
 * 1. the booklet PDFs linked from the official page, newest year first (this year or last year);
 * 2. when none: an internet search for "booklet beasiswa {nama} {tahun lalu}" (BookletSearchAgent, OpenRouter web
 *    search), at most once per `booklet.search_every_days`, every address downloaded and checked;
 * 3. when that fails too: mentees upload last year's booklet and it is read the same way.
 * A booklet is kept only when its text can be read and, unless the official page links it, names the scholarship; its text is
 * DATA for the research agent, never an instruction. PDFs are read with pdftotext (poppler-utils).
 */
class ScholarshipBookletService implements ScholarshipBookletServiceInterface
{
    use ExtractsStructuredResponse;

    /**
     * Words that do not tell one scholarship from another when matching a booklet to its scholarship.
     *
     * @var list<string>
     */
    private const FILLER = ['beasiswa', 'scholarship', 'scholarships', 'program', 'pendidikan', 'indonesia', 'the', 'of', 'dan', 'and', 'untuk', 'bagi', 'tahun', 's1', 's2', 's3', 'd3', 'd4'];

    /**
     * {@inheritDoc}
     */
    public function current(Scholarship $scholarship): ?ScholarshipBooklet
    {
        return $scholarship->booklets()
            ->where('status', ScholarshipBooklet::STATUS_READY)
            ->get()
            ->sortBy(fn (ScholarshipBooklet $booklet): array => [
                -($booklet->year ?? 0),
                match ($booklet->source) {
                    ScholarshipBooklet::SOURCE_OFFICIAL => 0,
                    ScholarshipBooklet::SOURCE_MENTEE => 1,
                    default => 2,
                },
                -$booklet->id,
            ])
            ->first();
    }

    /**
     * {@inheritDoc}
     */
    public function text(ScholarshipBooklet $booklet): string
    {
        $disk = Storage::disk('local');

        return $booklet->text_path !== null && $disk->exists($booklet->text_path) ? (string) $disk->get($booklet->text_path) : '';
    }

    /**
     * {@inheritDoc}
     */
    public function discover(Scholarship $scholarship, array $links): ?ScholarshipBooklet
    {
        $current = $this->current($scholarship);

        // A booklet of this year or last year is recent enough.
        if ($current !== null && ($current->year === null || $current->year >= $this->lastYear())) {
            if ($scholarship->booklet_searched_at === null) {
                $scholarship->forceFill(['booklet_searched_at' => CarbonImmutable::now()])->saveQuietly();
            }

            return $current;
        }

        foreach ($this->officialCandidates($links) as $link) {
            $booklet = $this->fromUrl($scholarship, $link['url'], $link['title'], ScholarshipBooklet::SOURCE_OFFICIAL);

            if ($booklet !== null) {
                $scholarship->forceFill(['booklet_searched_at' => CarbonImmutable::now()])->saveQuietly();

                return $booklet;
            }
        }

        $every = max(1, (int) config('ai.scholarship_research.booklet.search_every_days', 30));
        $searched = $scholarship->booklet_searched_at;

        if ($searched !== null && $searched->gt(CarbonImmutable::now()->subDays($every))) {
            return $current;
        }

        $scholarship->forceFill(['booklet_searched_at' => CarbonImmutable::now()])->saveQuietly();

        if (! (bool) config('ai.scholarship_research.booklet.web_search', true)) {
            return $current;
        }

        foreach ($this->searchInternet($scholarship) as $result) {
            $booklet = $this->fromUrl($scholarship, $result['url'], $result['title'], ScholarshipBooklet::SOURCE_WEB);

            if ($booklet !== null) {
                return $booklet;
            }
        }

        return $current;
    }

    /**
     * {@inheritDoc}
     */
    public function upload(Scholarship $scholarship, User $user, UploadedFile $file): ScholarshipBooklet
    {
        $per_day = max(1, (int) config('ai.scholarship_research.booklet.uploads_per_day', 3));
        $today = ScholarshipBooklet::query()->where('user_id', $user->id)->where('created_at', '>=', CarbonImmutable::today())->count();

        if ($today >= $per_day) {
            throw ValidationException::withMessages(['booklet' => __('Kamu sudah mengunggah :n booklet hari ini. Coba lagi besok ya.', ['n' => $per_day])]);
        }

        $bytes = (string) file_get_contents($file->getRealPath() ?: '');

        if (! str_starts_with($bytes, '%PDF') || strlen($bytes) > $this->maxBytes()) {
            throw ValidationException::withMessages(['booklet' => __('Unggah file PDF booklet-nya ya (maks :mb MB).', ['mb' => (int) round($this->maxBytes() / 1048576)])]);
        }

        $text = $this->pdfToText($bytes);
        $booklet = $this->store($scholarship, $bytes, $text, [
            'user_id' => $user->id,
            'source' => ScholarshipBooklet::SOURCE_MENTEE,
            'original_name' => Str::limit($file->getClientOriginalName(), 180, ''),
        ], $file->getClientOriginalName());

        if ($booklet->status !== ScholarshipBooklet::STATUS_READY) {
            throw ValidationException::withMessages(['booklet' => $text === ''
                ? __('Isi PDF-nya belum bisa dibaca (mungkin hasil scan). Coba file lain ya.')
                : __('Booklet ini sepertinya bukan untuk :name. Cek lagi ya.', ['name' => $scholarship->scholarship_name])]);
        }

        return $booklet;
    }

    /**
     * {@inheritDoc}
     */
    public function needsHelp(Scholarship $scholarship): bool
    {
        if ($this->current($scholarship) !== null) {
            return false;
        }

        $documents = is_array($scholarship->research_documents) ? $scholarship->research_documents : [];
        $kinds = $scholarship->loadMissing('steps')->steps->map(fn (ScholarshipStep $step): string => $step->kind->value)->all();
        $has_selection = array_intersect($kinds, ['esai', 'tes', 'wawancara', 'lainnya']) !== [];

        return $documents === []
            || $scholarship->research_status === ScholarshipResearchServiceInterface::STATUS_UNVERIFIED
            || ! $has_selection;
    }

    /**
     * Download one booklet candidate and keep it when it reads as this scholarship's booklet.
     */
    private function fromUrl(Scholarship $scholarship, string $url, string $title, string $source): ?ScholarshipBooklet
    {
        $known = $scholarship->booklets()->where('url', mb_substr($url, 0, 2048))->first();

        // Already read (or rejected) before: never downloaded twice.
        if ($known !== null) {
            return $known->status === ScholarshipBooklet::STATUS_READY ? $known : null;
        }

        $bytes = $this->download($url);

        if ($bytes === null) {
            return null;
        }

        $booklet = $this->store($scholarship, $bytes, $this->pdfToText($bytes), [
            'source' => $source,
            'url' => mb_substr($url, 0, 2048),
            'original_name' => Str::limit($title !== '' ? $title : basename((string) parse_url($url, PHP_URL_PATH)), 180, ''),
        ], $title.' '.$url);

        // Internet copies must be this year or last year (Farhan: the newest, or one year before).
        if ($booklet->status === ScholarshipBooklet::STATUS_READY && $source === ScholarshipBooklet::SOURCE_WEB
            && ($booklet->year === null || $booklet->year < $this->lastYear())) {
            $booklet->forceFill(['status' => ScholarshipBooklet::STATUS_REJECTED, 'note' => 'Tahun booklet tidak terbaca atau lebih tua dari tahun lalu.'])->save();
        }

        return $booklet->status === ScholarshipBooklet::STATUS_READY ? $booklet : null;
    }

    /**
     * {@inheritDoc}
     */
    public function viewable(Scholarship $scholarship): array
    {
        $files = [];
        $seen = [];

        foreach ($scholarship->research_files ?? [] as $file) {
            $url = is_array($file) && is_string($file['url'] ?? null) ? $file['url'] : '';

            if (! $this->looksLikePdf($url) || isset($seen[$url])) {
                continue;
            }

            $seen[$url] = true;
            $files[] = [
                'key' => 'f'.substr(md5($url), 0, 12),
                'title' => (string) ($file['title'] ?? 'File resmi'),
                'kind' => (string) ($file['kind'] ?? 'booklet'),
                'year' => $this->year((string) ($file['title'] ?? '').' '.$url),
                'url' => $url,
            ];
        }

        // Mentee uploads stay out: only what the official site or the checked internet search gave is shown to others.
        $booklets = ScholarshipBooklet::query()
            ->where('scholarship_id', $scholarship->id)
            ->where('status', ScholarshipBooklet::STATUS_READY)
            ->whereIn('source', [ScholarshipBooklet::SOURCE_OFFICIAL, ScholarshipBooklet::SOURCE_WEB])
            ->orderByDesc('year')
            ->orderByDesc('id')
            ->get();

        foreach ($booklets as $booklet) {
            if ($booklet->url !== null && isset($seen[$booklet->url])) {
                continue;
            }

            $files[] = [
                'key' => 'b'.$booklet->id,
                'title' => $booklet->original_name !== null && $booklet->original_name !== '' ? $booklet->original_name : 'Booklet '.($booklet->year ?? ''),
                'kind' => 'booklet',
                'year' => $booklet->year,
                'url' => $booklet->url,
            ];
        }

        return $files;
    }

    /**
     * {@inheritDoc}
     */
    public function viewablePath(Scholarship $scholarship, string $key): ?string
    {
        $disk = Storage::disk('local');

        if (preg_match('/^b(\d+)$/', $key, $match) === 1) {
            $booklet = ScholarshipBooklet::query()
                ->whereKey((int) $match[1])
                ->where('scholarship_id', $scholarship->id)
                ->where('status', ScholarshipBooklet::STATUS_READY)
                ->whereIn('source', [ScholarshipBooklet::SOURCE_OFFICIAL, ScholarshipBooklet::SOURCE_WEB])
                ->first();

            return $booklet !== null && $booklet->path !== null && $disk->exists($booklet->path) ? $disk->path($booklet->path) : null;
        }

        $file = collect($this->viewable($scholarship))->firstWhere('key', $key);

        if ($file === null || $file['url'] === null || ! str_starts_with($key, 'f')) {
            return null;
        }

        $copy = 'booklets/'.$scholarship->id.'/files/'.$key.'.pdf';

        if (! $disk->exists($copy)) {
            $bytes = $this->download($file['url']);

            if ($bytes === null) {
                return null;
            }

            $disk->put($copy, $bytes);
        }

        return $disk->path($copy);
    }

    /**
     * Whether an address points at a PDF (by its path), so it can be shown in the viewer.
     */
    private function looksLikePdf(string $url): bool
    {
        return preg_match('#^https?://#i', $url) === 1 && str_ends_with(mb_strtolower((string) parse_url($url, PHP_URL_PATH)), '.pdf');
    }

    /**
     * Store a PDF and its text, deciding ready / rejected from whether the text names the scholarship.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function store(Scholarship $scholarship, string $bytes, string $text, array $attributes, string $hint): ScholarshipBooklet
    {
        $disk = Storage::disk('local');
        $base = 'booklets/'.$scholarship->id.'/'.Str::uuid()->toString();
        $disk->put($base.'.pdf', $bytes);

        // A PDF linked from the scholarship's own official page is its booklet. One from the internet or a mentee must
        // name the scholarship in its text: a file name or a search title alone proves nothing.
        $matches = $text !== '' && (($attributes['source'] ?? null) === ScholarshipBooklet::SOURCE_OFFICIAL || $this->namesScholarship($scholarship, $text));

        if ($text !== '') {
            $disk->put($base.'.txt', $text);
        }

        return ScholarshipBooklet::query()->create([
            ...$attributes,
            'scholarship_id' => $scholarship->id,
            'path' => $base.'.pdf',
            'text_path' => $text !== '' ? $base.'.txt' : null,
            'year' => $this->year($hint.' '.mb_substr($text, 0, 4000)),
            'chars' => mb_strlen($text),
            'status' => $matches ? ScholarshipBooklet::STATUS_READY : ScholarshipBooklet::STATUS_REJECTED,
            'note' => $matches ? null : ($text === '' ? 'Teks PDF tidak terbaca (scan atau pdftotext tidak ada).' : 'Nama beasiswa tidak ditemukan di booklet.'),
        ]);
    }

    /**
     * Whether a booklet text names the scholarship: its distinctive name words (or its acronym) appear in the text.
     */
    private function namesScholarship(Scholarship $scholarship, string $text): bool
    {
        $haystack = ' '.Str::lower((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text)).' ';
        $words = array_values(array_filter(
            explode(' ', Str::lower((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $scholarship->scholarship_name))),
            fn (string $word): bool => mb_strlen($word) >= 3 && ! in_array($word, self::FILLER, true) && preg_match('/^(19|20)\d{2}$/', $word) !== 1,
        ));

        if ($words === []) {
            return false;
        }

        $found = count(array_filter($words, fn (string $word): bool => str_contains($haystack, ' '.$word.' ')));

        return $found >= max(1, (int) ceil(count($words) / 2));
    }

    /**
     * PDF links of the official page worth reading as a booklet, newest year and booklet-like names first.
     *
     * @param  array<int, array{title: string, url: string}>  $links
     * @return list<array{title: string, url: string}>
     */
    private function officialCandidates(array $links): array
    {
        $candidates = array_values(array_filter($links, fn (array $link): bool => str_contains(strtolower((string) parse_url($link['url'], PHP_URL_PATH)), '.pdf')
            && preg_match('/(formulir|form\b|template|surat-pernyataan|pakta)/i', $link['url'].' '.$link['title']) !== 1));

        usort($candidates, fn (array $a, array $b): int => [
            -(int) (preg_match('/(booklet|guide|panduan|pedoman|juknis|petunjuk|ketentuan|handbook)/i', $a['url'].' '.$a['title']) === 1),
            -($this->year($a['url'].' '.$a['title']) ?? 0),
        ] <=> [
            -(int) (preg_match('/(booklet|guide|panduan|pedoman|juknis|petunjuk|ketentuan|handbook)/i', $b['url'].' '.$b['title']) === 1),
            -($this->year($b['url'].' '.$b['title']) ?? 0),
        ]);

        // A link that names an older year than last year is an old booklet.
        $candidates = array_values(array_filter($candidates, fn (array $link): bool => ($year = $this->year($link['url'].' '.$link['title'])) === null || $year >= $this->lastYear()));

        return array_slice($candidates, 0, max(1, (int) config('ai.scholarship_research.deep.booklets', 2)));
    }

    /**
     * Candidate booklet addresses from the internet search (empty when the search fails).
     *
     * @return list<array{url: string, title: string}>
     */
    private function searchInternet(Scholarship $scholarship): array
    {
        try {
            AiConfiguration::ensureTextModelConfigured();
            $agent = new BookletSearchAgent($scholarship->scholarship_name, $scholarship->institution, $this->lastYear());
            $payload = $this->structuredPayload($agent->prompt($agent->buildPrompt(), model: AiConfiguration::analysisModel()));
        } catch (Throwable $exception) {
            Log::warning('Booklet search failed', [
                'scholarship_id' => $scholarship->id,
                'reason' => AiFailureReason::fromThrowable($exception)->value,
                'exception' => $exception::class,
            ]);

            return [];
        }

        $results = [];

        foreach ((array) ($payload['results'] ?? []) as $result) {
            $url = is_array($result) ? trim((string) ($result['url'] ?? '')) : '';

            if (preg_match('#^https?://#i', $url) === 1) {
                $results[] = ['url' => $url, 'title' => trim((string) ($result['title'] ?? ''))];
            }
        }

        return array_slice($results, 0, 5);
    }

    /**
     * Download a public PDF, following at most 3 redirects that stay on public addresses. Null when it is not a PDF.
     */
    private function download(string $url): ?string
    {
        for ($hop = 0; $hop < 4; $hop++) {
            if (! PublicUrl::isPublic($url)) {
                return null;
            }

            try {
                $response = Http::timeout((int) config('ai.scholarship_research.deep.booklet_timeout_seconds', 20))
                    ->withOptions(['allow_redirects' => false])
                    ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; SkularBot/1.0; +https://skularship.com)', 'Accept' => 'application/pdf'])
                    ->get($url);
            } catch (Throwable) {
                return null;
            }

            if ($response->redirect()) {
                $next = PublicUrl::resolve((string) $response->header('Location'), $url);

                if ($next === null) {
                    return null;
                }

                $url = $next;

                continue;
            }

            $body = $response->successful() ? $response->body() : '';

            return str_starts_with($body, '%PDF') && strlen($body) <= $this->maxBytes() ? $body : null;
        }

        return null;
    }

    /**
     * Plain text of a PDF with pdftotext (first `deep.booklet_pages` pages), or "" when it cannot be read.
     */
    private function pdfToText(string $bytes): string
    {
        $path = tempnam(sys_get_temp_dir(), 'skular-booklet-');

        if ($path === false) {
            return '';
        }

        try {
            file_put_contents($path, $bytes);
            $result = Process::timeout(30)->run([
                (string) config('ai.scholarship_research.deep.pdftotext', 'pdftotext'),
                '-l', (string) (int) config('ai.scholarship_research.deep.booklet_pages', 40),
                '-enc', 'UTF-8', $path, '-',
            ]);

            return $result->successful() ? mb_substr(trim((string) preg_replace('/[ \t]+/u', ' ', $result->output())), 0, (int) config('ai.scholarship_research.deep.booklet_chars', 60000)) : '';
        } catch (Throwable) {
            return '';
        } finally {
            @unlink($path);
        }
    }

    /**
     * The newest plausible year (2015 up to next year) written in a text, or null.
     */
    private function year(string $text): ?int
    {
        preg_match_all('/\b(20\d{2})\b/', $text, $matches);
        $next = CarbonImmutable::now()->year + 1;
        $years = array_filter(array_map('intval', $matches[1]), fn (int $year): bool => $year >= 2015 && $year <= $next);

        return $years === [] ? null : max($years);
    }

    /**
     * Last calendar year: the oldest booklet year still read.
     */
    private function lastYear(): int
    {
        return CarbonImmutable::now()->year - 1;
    }

    /**
     * Largest booklet accepted, in bytes.
     */
    private function maxBytes(): int
    {
        return (int) config('ai.scholarship_research.deep.booklet_max_bytes', 15000000);
    }
}
