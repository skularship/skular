<?php

namespace App\Services;

use App\Contracts\ScholarshipLogoServiceInterface;
use App\Models\Scholarship;
use App\Support\PublicUrl;
use Carbon\CarbonImmutable;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Finds a scholarship logo on its official page without an AI call: page markup (apple-touch-icon, an <img> marked
 * "logo", og:image, icons) is read, each candidate is downloaded only from a public address (no redirects), checked
 * as a real PNG/JPEG/WebP/GIF, and re-encoded by GD into a small PNG on our own disk, so nothing from the third-party
 * file is served as is. A team upload (logo_source = admin) is only replaced on purpose.
 */
class ScholarshipLogoService implements ScholarshipLogoServiceInterface
{
    /**
     * Longest side, in pixels, of the stored logo.
     */
    private const MAX_DIMENSION = 256;

    /**
     * Smallest side accepted; favicons smaller than this look blurry on the card.
     */
    private const MIN_DIMENSION = 32;

    /**
     * Candidates tried per page.
     */
    private const MAX_CANDIDATES = 5;

    /**
     * Hours between two automatic tries for a scholarship that still has no logo.
     */
    private const RETRY_HOURS = 12;

    /**
     * {@inheritDoc}
     */
    public function fetch(Scholarship $scholarship, bool $replace_admin = false): bool
    {
        if (! $replace_admin && $scholarship->logo_source === self::SOURCE_ADMIN) {
            return false;
        }

        $url = (string) $scholarship->link;

        if ($this->fetchFrom($scholarship, $url)) {
            return true;
        }

        // Revisi 2026-12-06: a deep link (a news post, a PDF page) often has no logo; the site's home page usually does.
        $root = $this->siteRoot($url);

        return $root !== null && $root !== rtrim($url, '/') && $this->fetchFrom($scholarship, $root);
    }

    /**
     * {@inheritDoc}
     */
    public function ensure(Scholarship $scholarship): bool
    {
        if (filled($scholarship->logo_path) || blank($scholarship->link)) {
            return false;
        }

        if (! Cache::add('scholarship-logo-try:'.$scholarship->id, true, now()->addHours(self::RETRY_HOURS))) {
            return false;
        }

        try {
            return $this->fetch($scholarship);
        } catch (Throwable $exception) {
            Log::warning('Scholarship logo retry failed', ['scholarship_id' => $scholarship->id, 'exception' => $exception::class]);

            return false;
        }
    }

    /**
     * Read one page and store the best logo it links to.
     *
     * @param  Scholarship  $scholarship  The scholarship to update.
     * @param  string  $url  Page to read.
     * @return bool Whether a logo was stored.
     */
    private function fetchFrom(Scholarship $scholarship, string $url): bool
    {
        if (! PublicUrl::isPublic($url)) {
            return false;
        }

        try {
            $response = Http::timeout(10)
                ->withOptions(['allow_redirects' => ['max' => 3, 'protocols' => ['http', 'https']]])
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; SkularBot/1.0; +https://skularship.com)', 'Accept' => 'text/html,application/xhtml+xml'])
                ->get($url);
        } catch (Throwable) {
            return false;
        }

        if (! $response->successful() || ! str_contains(strtolower((string) $response->header('Content-Type')), 'html')) {
            return false;
        }

        return $this->store($scholarship, $this->candidates(mb_substr($response->body(), 0, 600000), $url));
    }

    /**
     * Home page of the site a link points to.
     *
     * @return string|null scheme://host, or null for a link that cannot be parsed.
     */
    private function siteRoot(string $url): ?string
    {
        $scheme = parse_url($url, PHP_URL_SCHEME);
        $host = parse_url($url, PHP_URL_HOST);

        return is_string($scheme) && is_string($host) ? strtolower($scheme).'://'.strtolower($host) : null;
    }

    /**
     * {@inheritDoc}
     */
    public function captureFromHtml(Scholarship $scholarship, string $html, string $base): bool
    {
        if ($html === '' || filled($scholarship->logo_path)) {
            return false;
        }

        try {
            return $this->store($scholarship, $this->candidates($html, $base));
        } catch (Throwable $exception) {
            // The logo is a nice-to-have: it never breaks the research that called it.
            Log::warning('Scholarship logo capture failed', ['scholarship_id' => $scholarship->id, 'exception' => $exception::class]);

            return false;
        }
    }

    /**
     * {@inheritDoc}
     */
    public function storeUpload(UploadedFile $file): string
    {
        $contents = $file->get();
        $source = is_string($contents) && $contents !== '' ? @imagecreatefromstring($contents) : false;
        $binary = $source instanceof GdImage ? $this->encode($source) : null;

        if ($binary === null) {
            throw new RuntimeException('Logo tidak bisa dibaca. Unggah file PNG, JPG, atau WebP.');
        }

        $path = self::DIRECTORY.'/'.Str::uuid()->toString().'.png';
        Storage::disk(self::DISK)->put($path, $binary, 'public');

        return $path;
    }

    /**
     * {@inheritDoc}
     */
    public function candidates(string $html, string $base): array
    {
        $found = ['touch' => [], 'logo' => [], 'og' => [], 'icon' => []];

        preg_match_all('#<link\b[^>]*>#i', $html, $links);

        foreach ($links[0] as $tag) {
            $rel = strtolower($this->attribute($tag, 'rel'));
            $href = $this->attribute($tag, 'href');

            if ($href === '') {
                continue;
            }

            if (str_contains($rel, 'apple-touch-icon')) {
                $found['touch'][] = $href;
            } elseif (preg_match('/(^|\s)icon(\s|$)/', $rel) === 1) {
                $found['icon'][] = $href;
            }
        }

        preg_match_all('#<meta\b[^>]*>#i', $html, $metas);

        foreach ($metas[0] as $tag) {
            $key = strtolower($this->attribute($tag, 'property').$this->attribute($tag, 'name'));

            if (in_array($key, ['og:logo', 'og:image'], true) && ($content = $this->attribute($tag, 'content')) !== '') {
                $found['og'][] = $content;
            }
        }

        preg_match_all('#<img\b[^>]*>#i', $html, $images);

        foreach ($images[0] as $tag) {
            $src = $this->attribute($tag, 'src');
            $marks = strtolower($src.' '.$this->attribute($tag, 'alt').' '.$this->attribute($tag, 'class').' '.$this->attribute($tag, 'id'));

            if ($src !== '' && str_contains($marks, 'logo')) {
                $found['logo'][] = $src;
            }
        }

        $urls = [];

        foreach (array_merge($found['touch'], $found['logo'], $found['og'], $found['icon']) as $href) {
            $absolute = PublicUrl::resolve(trim(html_entity_decode($href)), $base);

            // SVG can carry scripts and ICO cannot be re-encoded by GD, so both are skipped.
            if ($absolute === null || preg_match('/\.(svg|ico)(\?|#|$)/i', $absolute) === 1) {
                continue;
            }

            $urls[$absolute] = true;
        }

        return array_slice(array_keys($urls), 0, self::MAX_CANDIDATES);
    }

    /**
     * Try the candidates in order and keep the first real image.
     *
     * @param  array<int, string>  $candidates  Absolute URLs, best first.
     */
    private function store(Scholarship $scholarship, array $candidates): bool
    {
        foreach ($candidates as $candidate) {
            $binary = $this->download($candidate);

            if ($binary === null) {
                continue;
            }

            $path = self::DIRECTORY.'/'.$scholarship->id.'-'.Str::lower(Str::random(10)).'.png';

            Storage::disk(self::DISK)->put($path, $binary, 'public');

            $scholarship->forceFill([
                'logo_path' => $path,
                'logo_source' => self::SOURCE_AI,
                'logo_source_url' => mb_substr($candidate, 0, 500),
                'logo_fetched_at' => CarbonImmutable::now(),
            ])->save();

            // The replaced file is removed by the Scholarship model's updated hook.
            return true;
        }

        return false;
    }

    /**
     * Download one candidate and return it re-encoded as a small PNG, or null when it is not a usable image.
     */
    private function download(string $url): ?string
    {
        if (! PublicUrl::isPublic($url)) {
            return null;
        }

        try {
            // No redirects: a redirect could point at a private address that was never checked.
            $response = Http::timeout(8)
                ->withOptions(['allow_redirects' => false])
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; SkularBot/1.0; +https://skularship.com)', 'Accept' => 'image/png,image/jpeg,image/webp,image/gif'])
                ->get($url);
        } catch (Throwable) {
            return null;
        }

        $body = $response->successful() ? $response->body() : '';

        if ($body === '' || strlen($body) > self::MAX_KB * 1024) {
            return null;
        }

        $info = @getimagesizefromstring($body);

        if (! is_array($info) || ! in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true)
            || min($info[0], $info[1]) < self::MIN_DIMENSION) {
            return null;
        }

        $source = @imagecreatefromstring($body);

        if (! $source instanceof GdImage) {
            return null;
        }

        return $this->encode($source);
    }

    /**
     * Downscale to MAX_DIMENSION and encode as PNG, keeping transparency.
     */
    private function encode(GdImage $source): ?string
    {
        $width = imagesx($source);
        $height = imagesy($source);
        $ratio = min(1, self::MAX_DIMENSION / max($width, $height));
        $target = imagecreatetruecolor(max(1, (int) round($width * $ratio)), max(1, (int) round($height * $ratio)));

        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagefill($target, 0, 0, (int) imagecolorallocatealpha($target, 0, 0, 0, 127));
        imagecopyresampled($target, $source, 0, 0, 0, 0, imagesx($target), imagesy($target), $width, $height);

        ob_start();
        $encoded = imagepng($target, null, 7);
        $binary = (string) ob_get_clean();

        return $encoded && $binary !== '' ? $binary : null;
    }

    /**
     * Read one attribute of an HTML tag ('' when missing).
     */
    private function attribute(string $tag, string $name): string
    {
        return preg_match('#\b'.preg_quote($name, '#').'\s*=\s*(["\'])(.*?)\1#is', $tag, $match) === 1 ? trim($match[2]) : '';
    }
}
