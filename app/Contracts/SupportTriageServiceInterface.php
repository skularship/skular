<?php

namespace App\Contracts;

use App\Models\SupportTicket;

/**
 * Checks and sorts "Tanya / lapor" tickets automatically (Feedback T2, 2026-12-08): evidence from the browser, the same
 * report from other mentees, scholarship reports passed to the research AI, then SupportTriageAgent for kind, severity,
 * a one-line summary and a first answer to the mentee.
 */
interface SupportTriageServiceInterface
{
    /**
     * Ticket verification values, strongest first.
     *
     * @var list<string>
     */
    public const VERIFICATIONS = ['terbukti', 'pola', 'diteruskan', 'belum', 'ragu'];

    /**
     * Check one ticket and, when AI triage is on, sort and answer it. Safe to call twice: a ticket already sorted is
     * left alone, and a scholarship report is forwarded once.
     *
     * @param  SupportTicket  $ticket  A ticket waiting for triage.
     * @return bool True when the AI part finished.
     */
    public function triage(SupportTicket $ticket): bool;

    /**
     * Run triage right after the response reached the mentee, so sending stays instant. support:triage picks the ticket
     * up later if this does not finish.
     *
     * @param  SupportTicket  $ticket  A ticket just stored.
     */
    public function triageAfterResponse(SupportTicket $ticket): void;

    /**
     * Triage tickets still waiting or failed (under the attempt limit), oldest first.
     *
     * @param  int  $limit  Tickets per run.
     * @return int Tickets whose AI part finished.
     */
    public function triagePending(int $limit = 10): int;
}
