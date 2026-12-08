<?php

namespace App\Services;

use App\Contracts\SupportAgentServiceInterface;
use App\Enums\SupportTicketStatus;
use App\Models\SupportTicket;
use App\Support\TextRedactor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Serves the nightly repair agent (Feedback T3, 2026-12-08). The queue holds open tickets the automatic check proved
 * (browser errors, or several mentees on the same page or step), one per problem: repeats of the same report are
 * counted on the first ticket. Text is redacted with TextRedactor and nothing names the mentee. Reports from the agent
 * are stored on the ticket for the team; a person checks staging and resolves the ticket in Filament.
 */
class SupportAgentService implements SupportAgentServiceInterface
{
    /**
     * Lines of the automatic context block (QuickReport) that help reproduce a problem.
     *
     * @var list<string>
     */
    private const DEVICE_LINES = ['Layar', 'Perangkat', 'Jaringan', 'Bagian yang dilihat', 'Posisi scroll'];

    /**
     * {@inheritDoc}
     */
    public function queue(int $limit = 5): array
    {
        $tickets = SupportTicket::query()
            ->whereIn('verification', ['terbukti', 'pola'])
            ->whereIn('status', [SupportTicketStatus::New, SupportTicketStatus::InProgress])
            ->whereNull('duplicate_of_id')
            ->where(fn (Builder $query) => $query
                ->whereNull('agent_status')
                ->orWhere(fn (Builder $stale) => $stale
                    ->where('agent_status', 'dikerjakan')
                    ->where('agent_updated_at', '<', now()->subHours(self::CLAIM_HOURS))))
            ->latest('id')
            ->limit(200)
            ->get();

        $repeats = SupportTicket::query()
            ->whereIn('duplicate_of_id', $tickets->pluck('id'))
            ->selectRaw('duplicate_of_id, COUNT(*) as total')
            ->groupBy('duplicate_of_id')
            ->pluck('total', 'duplicate_of_id');

        $rank = ['tinggi' => 0, 'sedang' => 1, 'rendah' => 2];

        return array_values($tickets
            ->map(fn (SupportTicket $ticket): array => $this->item($ticket, (int) ($repeats[$ticket->id] ?? 0)))
            ->sortBy(fn (array $item): array => [$rank[$item['severity']] ?? 1, $item['verification'] === 'terbukti' ? 0 : 1, -$item['repeats'], $item['id']])
            ->take(max(1, min(20, $limit)))
            ->all());
    }

    /**
     * {@inheritDoc}
     */
    public function report(SupportTicket $ticket, array $input): SupportTicket
    {
        /** @var array{status: string, note?: string|null, ref?: string|null} $data */
        $data = Validator::make($input, [
            'status' => ['required', 'string', Rule::in(self::STATUSES)],
            'note' => ['nullable', 'string', 'max:2000'],
            'ref' => ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9._\/-]+$/'],
        ])->validate();

        if (! $ticket->status->isOpen()) {
            throw ValidationException::withMessages(['ticket' => 'Tiket ini sudah ditutup tim.']);
        }

        $note = trim(strip_tags((string) ($data['note'] ?? '')));

        $ticket->forceFill([
            'agent_status' => $data['status'],
            'agent_note' => $note === '' ? $ticket->agent_note : $note,
            'agent_ref' => $data['ref'] ?? $ticket->agent_ref,
            'agent_updated_at' => now(),
            'status' => $data['status'] === 'diperbaiki_staging' && $ticket->status === SupportTicketStatus::New
                ? SupportTicketStatus::InProgress
                : $ticket->status,
        ])->save();

        return $ticket;
    }

    /**
     * One redacted queue item.
     *
     * @return array{id: int, category: string, kind: string|null, severity: string, verification: string, summary: string|null, words: string, page: string, step: string|null, step_title: string|null, device: array<string, string>, errors: list<string>, failed: list<string>, checks: list<string>, repeats: int, has_screenshot: bool, status: string, created_at: string}
     */
    private function item(SupportTicket $ticket, int $repeats): array
    {
        $evidence = $ticket->evidence ?? [];
        [$words, $context] = array_pad(explode("\n\n".__('Konteks otomatis:'), $ticket->description, 2), 2, '');
        $step = $evidence['step'] ?? null;
        $device = [];

        foreach (self::DEVICE_LINES as $label) {
            if (preg_match('/^- '.preg_quote($label, '/').': (.+)$/m', $context, $match) === 1) {
                $device[$label] = TextRedactor::redact($match[1], 120);
            }
        }

        return [
            'id' => $ticket->id,
            'category' => $ticket->category->value,
            'kind' => $ticket->triage_kind,
            'severity' => $ticket->triage_severity ?? 'sedang',
            'verification' => (string) $ticket->verification,
            'summary' => $ticket->triage_summary,
            'words' => str_starts_with($words, __('(Tanpa catatan')) ? '' : TextRedactor::redact($words, 1200),
            'page' => (string) ($evidence['path'] ?? ''),
            'step' => $step,
            'step_title' => $step === null ? null : (string) (config('journey.path.'.$step.'.title') ?? $step),
            'device' => $device,
            'errors' => array_map(fn (string $error): string => TextRedactor::redact($error, 200), $evidence['errors'] ?? []),
            'failed' => array_map(fn (string $failed): string => TextRedactor::redact($failed, 120), $evidence['failed'] ?? []),
            'checks' => $evidence['checks'] ?? [],
            'repeats' => $repeats,
            'has_screenshot' => filled($ticket->screenshot_path),
            'status' => $ticket->status->value,
            'created_at' => (string) $ticket->created_at?->toIso8601String(),
        ];
    }
}
