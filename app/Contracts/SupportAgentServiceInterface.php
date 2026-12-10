<?php

namespace App\Contracts;

use App\Models\SupportTicket;
use Illuminate\Validation\ValidationException;

/**
 * Work queue of the nightly repair agent (Feedback T3, 2026-12-08): verified "Tanya / lapor" tickets, redacted, and the
 * agent's report on what it fixed on staging. Resolving a ticket stays a human decision.
 */
interface SupportAgentServiceInterface
{
    /**
     * Agent progress values, in the order they usually happen.
     *
     * @var list<string>
     */
    public const STATUSES = ['dikerjakan', 'diperbaiki_staging', 'butuh_manusia'];

    /**
     * Hours after which a "dikerjakan" claim without a report counts as abandoned and the ticket comes back.
     */
    public const CLAIM_HOURS = 20;

    /**
     * Open tickets with proof (terbukti or several mentees), not yet taken by the agent, worst first. Nothing that names
     * the mentee: no user id, name, email, phone or link.
     *
     * @param  int  $limit  Tickets to return (1-20).
     * @return list<array{id: int, category: string, kind: string|null, severity: string, verification: string, summary: string|null, words: string, page: string, step: string|null, step_title: string|null, device: array<string, string>, errors: list<string>, failed: list<string>, checks: list<string>, repeats: int, has_screenshot: bool, status: string, created_at: string}>
     */
    public function queue(int $limit = 5): array;

    /**
     * Store the agent's progress on one ticket. Never resolves or closes it; a ticket marked fixed on staging moves to
     * "in progress" so the mentee sees it is being handled.
     *
     * @param  SupportTicket  $ticket  The ticket worked on.
     * @param  array<string, mixed>  $input  Keys: status (STATUSES), note (what was done and how to check it), ref (commit or branch).
     * @return SupportTicket The updated ticket.
     *
     * @throws ValidationException When the input is invalid or the ticket is no longer open.
     */
    public function report(SupportTicket $ticket, array $input): SupportTicket;
}
