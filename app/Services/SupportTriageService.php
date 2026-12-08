<?php

namespace App\Services;

use App\Ai\Agents\SupportTriageAgent;
use App\Ai\AiConfiguration;
use App\Concerns\ExtractsStructuredResponse;
use App\Contracts\ScholarshipReportServiceInterface;
use App\Contracts\SupportTriageServiceInterface;
use App\Enums\AiFailureReason;
use App\Enums\ReportedField;
use App\Enums\ScholarshipStatus;
use App\Enums\SupportTicketCategory;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\StepFeedback;
use App\Models\SupportTicket;
use App\Models\User;
use App\Support\TextRedactor;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

use function Illuminate\Support\defer;

/**
 * Feedback T2 (2026-12-08): every "Tanya / lapor" ticket is checked without AI first (browser errors and failed
 * requests sent with it, other mentees reporting the same page or step, scholarship reports forwarded to the research
 * AI as a ScholarshipInfoReport), then sorted by SupportTriageAgent, which also writes a first answer the mentee sees.
 * Only redacted words go to the AI: no name, email, phone number or link. An admin reply is never replaced.
 */
class SupportTriageService implements SupportTriageServiceInterface
{
    use ExtractsStructuredResponse;

    /**
     * Fixed Skular guide lines the AI may answer from (true for Langkah v2, 2026-12-08).
     *
     * @var list<string>
     */
    private const GUIDE = [
        'Menu Daftar: jalan persiapan untuk tiap beasiswa pilihanmu. Tombol "Langkah hari ini" membuka langkah yang perlu dikerjakan sekarang. Semua langkah sudah terbuka sejak awal, ketuk langkahnya untuk membuka lembarnya.',
        'Menu Beasiswa: Pilihanku di atas, Rekomendasi sesuai Profil Diri, lalu semua beasiswa. Ketuk tombol centang di kartu untuk memasukkan atau melepas beasiswa dari pilihanmu. Jumlah beasiswa pilihan mengikuti paketmu.',
        'Cek Kecocokanmu: syarat beasiswa dicocokkan dengan Profil Diri-mu. Kalau datamu salah, perbaiki di Pengaturan > Profil Diri lalu cek lagi.',
        'Pengaturan > Rumah Data: data yang kamu isi sekali lalu dipakai ulang di semua beasiswa pilihanmu (profil, CV, berkas, cerita).',
        'Latihan: Try Out, Tes IQ, dan Game.',
        'Skular tidak pernah mendaftar atas namamu. Kamu kirim pendaftaran sendiri di situs resmi beasiswanya, lalu catat hasilnya di langkah terakhir di Daftar.',
        'Tombol Mentor di kanan bawah bisa menjawab pertanyaan tentang halaman yang sedang kamu buka.',
    ];

    /**
     * Pages whose path tells which Daftar step a report is about.
     *
     * @var array<string, string>
     */
    private const PAGE_STEPS = [
        '/jalur/{id}/berkas' => 'berkas',
        '/jalur/{id}/esai' => 'esai',
        '/jalur/{id}/tes' => 'tes',
        '/jalur/{id}/paket' => 'export',
        '/jalur/{id}' => 'kirim',
        '/kenali-diri' => 'cerita',
        '/scholarships' => 'pilih',
    ];

    public function __construct(private ScholarshipReportServiceInterface $scholarship_reports) {}

    /**
     * {@inheritDoc}
     */
    public function triage(SupportTicket $ticket): bool
    {
        $lock = Cache::lock('support-triage:'.$ticket->id, 60);

        if (! $lock->get()) {
            return false;
        }

        try {
            $ticket->refresh();

            if ($ticket->triage_status === 'done') {
                return true;
            }

            $checks = $this->check($ticket);

            if (! (bool) config('support.triage.enabled', true) || $ticket->triage_attempts >= (int) config('support.triage.max_attempts', 3)) {
                $ticket->forceFill(['triage_status' => $ticket->triage_status ?? 'pending'])->save();

                return false;
            }

            return $this->sort($ticket, $checks);
        } finally {
            $lock->release();
        }
    }

    /**
     * {@inheritDoc}
     */
    public function triageAfterResponse(SupportTicket $ticket): void
    {
        defer(fn (): bool => $this->triage($ticket));
    }

    /**
     * {@inheritDoc}
     */
    public function triagePending(int $limit = 10): int
    {
        $done = 0;

        SupportTicket::query()
            ->whereIn('triage_status', ['pending', 'failed'])
            ->where('triage_attempts', '<', (int) config('support.triage.max_attempts', 3))
            ->oldest('id')
            ->limit(max(1, $limit))
            ->get()
            ->each(function (SupportTicket $ticket) use (&$done): void {
                $done += $this->triage($ticket) ? 1 : 0;
            });

        return $done;
    }

    /**
     * The automatic check without AI: evidence, duplicates and forwarding. Saves the verification and returns the
     * findings as short lines for the AI prompt.
     *
     * @return list<string>
     */
    private function check(SupportTicket $ticket): array
    {
        $evidence = $ticket->evidence ?? [];
        $path = (string) ($evidence['path'] ?? SkularDashboardReports::normalisePath((string) (parse_url((string) $ticket->page_url, PHP_URL_PATH) ?: '')));
        $step = $evidence['step'] ?? (self::PAGE_STEPS[$path] ?? null);
        $evidence['path'] = $path;

        if (is_string($step) && is_array(config('journey.path.'.$step))) {
            $evidence['step'] = $step;
        }

        $checks = [];
        $problems = count($evidence['errors'] ?? []) + count($evidence['failed'] ?? []);

        if ($problems > 0) {
            $checks[] = "Browser mencatat {$problems} error atau request gagal di halaman ini.";
        }

        [$mentees, $duplicate_of] = $this->sameReports($ticket, $path, $evidence['step'] ?? null);

        if ($mentees > 1) {
            $checks[] = "{$mentees} mentee melaporkan hal yang sama dalam ".(int) config('support.triage.duplicate_days', 14).' hari.';
        }

        $forwarded = (bool) ($evidence['forwarded'] ?? false) || $this->forward($ticket, $evidence);

        if ($forwarded) {
            $evidence['forwarded'] = true;
            $checks[] = 'Diteruskan ke AI riset beasiswa untuk dicek ulang dari situs resminya.';
        }

        $verification = match (true) {
            // Browser errors prove a technical problem, not that a step is confusing or a scholarship fact is wrong.
            $problems > 0 && ! in_array($ticket->category, [SupportTicketCategory::Scholarship, SupportTicketCategory::Confusing], true) => 'terbukti',
            $mentees >= (int) config('support.triage.pattern_min_mentees', 2) => 'pola',
            $forwarded => 'diteruskan',
            default => $ticket->verification === 'ragu' ? 'ragu' : 'belum',
        };

        $evidence['checks'] = $checks;

        $ticket->forceFill([
            'evidence' => $evidence,
            'verification' => $verification,
            'verification_note' => $checks === [] ? null : mb_substr(implode(' ', $checks), 0, 300),
            'duplicate_of_id' => $ticket->duplicate_of_id ?? $duplicate_of,
        ])->save();

        return $checks;
    }

    /**
     * Distinct mentees (this one included) with the same kind of report on the same page or step, counting "Bingung"
     * answers on that step, and the first open ticket from another mentee.
     *
     * @return array{0: int, 1: int|null}
     */
    private function sameReports(SupportTicket $ticket, string $path, ?string $step): array
    {
        $since = now()->subDays((int) config('support.triage.duplicate_days', 14));

        $others = SupportTicket::query()
            ->whereKeyNot($ticket->id)
            ->where('category', $ticket->category)
            ->where('created_at', '>=', $since)
            ->where('user_id', '!=', (int) $ticket->user_id)
            // Daftar reports share one page, so a known step is compared instead of the page.
            ->where($step !== null ? 'evidence->step' : 'evidence->path', $step ?? $path)
            ->get(['id', 'user_id', 'status', 'duplicate_of_id']);

        $users = $others->pluck('user_id')->filter()->all();

        if ($step !== null && $ticket->category === SupportTicketCategory::Confusing) {
            $users = [...$users, ...StepFeedback::query()
                ->where('step_key', $step)
                ->where('verdict', 'confused')
                ->where('updated_at', '>=', $since)
                ->where('user_id', '!=', (int) $ticket->user_id)
                ->pluck('user_id')
                ->all()];
        }

        $first = $others
            ->filter(fn (SupportTicket $other): bool => $other->duplicate_of_id === null && $other->status->isOpen())
            ->sortBy('id')
            ->first();

        return [count(array_unique($users)) + 1, $first?->id];
    }

    /**
     * Pass a "Info beasiswa salah" ticket to the research AI as a scholarship report, so the next refresh rereads
     * the official page with the mentee's words (aturan 18). Once per ticket.
     *
     * @param  array<string, mixed>  $evidence
     * @return bool True when a report was stored.
     */
    private function forward(SupportTicket $ticket, array $evidence): bool
    {
        $user = $ticket->user;

        if ($ticket->category !== SupportTicketCategory::Scholarship || ! $user instanceof User) {
            return false;
        }

        $scholarship = $this->scholarshipOf($ticket, $user, $evidence);

        if (! $scholarship instanceof Scholarship) {
            return false;
        }

        try {
            $this->scholarship_reports->submit($user, $scholarship, [
                'field' => ReportedField::Other->value,
                'suggested_value' => TextRedactor::redact($this->menteeWords($ticket), 1000) ?: __('Info beasiswa ini dilaporkan kurang tepat.'),
                'note' => __('Dari Tanya / lapor #:id', ['id' => $ticket->id]),
            ]);
        } catch (ValidationException) {
            // The mentee already has an open report for it, or reached the daily cap: the earlier report still counts.
            return true;
        }

        return true;
    }

    /**
     * The scholarship a ticket is about: sent with the report, or read from a scholarship or track page address.
     *
     * @param  array<string, mixed>  $evidence
     */
    private function scholarshipOf(SupportTicket $ticket, User $user, array $evidence): ?Scholarship
    {
        $id = is_int($evidence['scholarship_id'] ?? null) ? $evidence['scholarship_id'] : null;
        $path = (string) (parse_url((string) $ticket->page_url, PHP_URL_PATH) ?: '');

        if ($id === null && preg_match('#^/scholarships/(\d+)$#', $path, $match) === 1) {
            $id = (int) $match[1];
        }

        if ($id === null && preg_match('#^/jalur/(\d+)#', $path, $match) === 1) {
            $found = ScholarshipApplication::query()->where('user_id', $user->id)->whereKey((int) $match[1])->value('scholarship_id');
            $id = is_numeric($found) ? (int) $found : null;
        }

        return $id === null ? null : Scholarship::query()->whereIn('status', ScholarshipStatus::publiclyVisible())->find($id);
    }

    /**
     * Ask SupportTriageAgent for kind, severity, summary and a first answer, then save them.
     *
     * @param  list<string>  $checks  Findings of the automatic check.
     */
    private function sort(SupportTicket $ticket, array $checks): bool
    {
        $ticket->forceFill(['triage_attempts' => $ticket->triage_attempts + 1])->save();
        $started_at = microtime(true);

        try {
            AiConfiguration::ensureTextModelConfigured();
            $agent = new SupportTriageAgent([
                'category' => $ticket->category->getLabel(),
                'page' => (string) ($ticket->evidence['path'] ?? ''),
                'note' => TextRedactor::redact($this->menteeWords($ticket), 1200),
                'checks' => [...$checks, ...array_map(fn (string $error): string => 'Error: '.TextRedactor::redact($error, 160), array_slice($ticket->evidence['errors'] ?? [], -2))],
                'guide' => $this->guide($ticket),
            ]);
            $payload = $this->structuredPayload($agent->prompt($agent->buildPrompt()));
        } catch (Throwable $exception) {
            $ticket->forceFill(['triage_status' => 'failed'])->save();

            Log::warning('Support triage failed', [
                'ticket_id' => $ticket->id,
                'reason' => AiFailureReason::fromThrowable($exception)->value,
                'exception' => $exception::class,
            ]);

            return false;
        }

        $kind = in_array($payload['kind'] ?? null, SupportTriageAgent::KINDS, true) ? (string) $payload['kind'] : 'lainnya';
        $severity = in_array($payload['severity'] ?? null, SupportTriageAgent::SEVERITIES, true) ? (string) $payload['severity'] : 'sedang';
        $proven = in_array($ticket->verification, ['terbukti', 'pola'], true);

        if ($proven && $severity === 'rendah') {
            $severity = 'sedang';
        }

        $verification = ($payload['credible'] ?? true) === false && $ticket->verification === 'belum' ? 'ragu' : $ticket->verification;
        $reply = TextRedactor::redact(strip_tags((string) ($payload['reply'] ?? '')), 600);

        $ticket->forceFill([
            'triage_status' => 'done',
            'triage_kind' => $kind,
            'triage_severity' => $severity,
            'triage_summary' => TextRedactor::redact(strip_tags((string) ($payload['summary'] ?? '')), 300) ?: null,
            'verification' => $verification,
            'triaged_at' => now(),
        ]);

        if ((bool) config('support.triage.auto_reply', true) && $reply !== '' && $ticket->reply_source !== 'admin' && $ticket->status->isOpen()) {
            $ticket->forceFill(['reply' => $reply, 'reply_source' => 'ai', 'replied_at' => now()]);
            $ticket->user?->forceFill(['support_reply_unread_at' => now()])->save();
        }

        $ticket->save();

        Log::debug('ai.request', [
            'feature' => 'support_triage',
            'ticket_id' => $ticket->id,
            'provider' => AiConfiguration::provider(),
            'model' => AiConfiguration::textModel(),
            'duration_ms' => (int) round((microtime(true) - $started_at) * 1000),
        ]);

        return true;
    }

    /**
     * Skular guide lines for the prompt: the fixed map plus the Daftar step the report is about.
     *
     * @return list<string>
     */
    private function guide(SupportTicket $ticket): array
    {
        $guide = self::GUIDE;
        $step = $ticket->evidence['step'] ?? null;
        $config = is_string($step) ? config('journey.path.'.$step) : null;

        if (is_array($config)) {
            $guide[] = 'Langkah "'.($config['title'] ?? $step).'": '.implode(' ', array_filter([
                $config['why'] ?? null,
                isset($config['inside']) ? 'Isinya: '.$config['inside'] : null,
                isset($config['result']) ? 'Hasilnya: '.$config['result'] : null,
            ], fn (mixed $part): bool => is_string($part) && $part !== ''));
        }

        return $guide;
    }

    /**
     * The mentee's own words: the description without the automatic context block QuickReport appends.
     */
    private function menteeWords(SupportTicket $ticket): string
    {
        $words = explode("\n\n".__('Konteks otomatis:'), $ticket->description)[0];

        return str_starts_with($words, __('(Tanpa catatan')) ? '' : $words;
    }
}
