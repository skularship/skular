<?php

namespace App\Contracts;

use App\Enums\SupportTicketStatus;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Receives help requests and bug reports from the "Bantuan" page, builds the
 * WhatsApp help link, and records admin handling of tickets.
 */
interface SupportTicketServiceInterface
{
    /**
     * Most tickets one mentee may send within 24 hours.
     */
    public const DAILY_LIMIT = 5;

    /**
     * Longest description, in characters.
     */
    public const MAX_DESCRIPTION_LENGTH = 2000;

    /**
     * Largest screenshot accepted, in kilobytes (5 MB).
     */
    public const MAX_SCREENSHOT_KB = 5120;

    /**
     * Private disk folder holding ticket screenshots.
     */
    public const SCREENSHOT_FOLDER = 'support-tickets';

    /**
     * Store a ticket after validating, sanitising and rate limiting it.
     *
     * At most DAILY_LIMIT tickets per mentee per 24 hours (enforced in the
     * backend). Text is stored as plain text; the screenshot goes to the
     * private `local` disk.
     *
     * @param  User  $user  The mentee asking for help.
     * @param  array<string, mixed>  $input  Keys: category, subject, description, page_url, and optionally evidence
     *                                       (errors, failed, step, scholarship_id: untrusted browser facts, cleaned here).
     * @param  UploadedFile|null  $screenshot  Optional, already validated image.
     * @param  string|null  $user_agent  Browser string from the request.
     * @return SupportTicket The stored ticket with status "new", waiting for triage (Feedback T2).
     *
     * @throws ValidationException When the input is invalid or the daily limit is reached.
     */
    public function submit(User $user, array $input, ?UploadedFile $screenshot = null, ?string $user_agent = null): SupportTicket;

    /**
     * Record an admin status change on a ticket.
     *
     * @param  SupportTicket  $ticket  The ticket being handled.
     * @param  User  $admin  The handling admin.
     * @param  SupportTicketStatus  $status  New status.
     * @param  string|null  $admin_note  Optional internal note; blank keeps the previous note.
     * @return SupportTicket The updated ticket.
     */
    public function updateStatus(SupportTicket $ticket, User $admin, SupportTicketStatus $status, ?string $admin_note = null): SupportTicket;

    /**
     * Build the wa.me link of the help line with a short prefilled message.
     *
     * @param  User|null  $user  Signed-in mentee, used to greet by name.
     * @return string|null The link, or null when no number is configured.
     */
    public function whatsappUrl(?User $user = null): ?string;

    /**
     * Build the wa.me link a mentee taps right after sending a report when it is urgent: the message names the ticket
     * so the admin finds it at once (revisi 2026-12-05).
     *
     * @return string|null The link, or null when no number is configured.
     */
    public function urgentWhatsappUrl(User $user, SupportTicket $ticket): ?string;

    /**
     * Format the configured help number for display (e.g. "+62 896-0488-3024").
     *
     * @return string|null Display number, or null when none is configured.
     */
    public function whatsappDisplayNumber(): ?string;

    /**
     * Answer a ticket as the team (Feedback T2): the mentee sees it in Tanya / lapor, with a dot on the button until
     * they open it. Replaces a Mentor AI answer; a new ticket moves to "in progress".
     *
     * @param  SupportTicket  $ticket  The ticket to answer.
     * @param  User  $admin  The answering admin.
     * @param  string  $reply  Plain text, at most MAX_DESCRIPTION_LENGTH characters.
     * @return SupportTicket The updated ticket.
     *
     * @throws ValidationException When the reply is empty.
     */
    public function reply(SupportTicket $ticket, User $admin, string $reply): SupportTicket;

    /**
     * The mentee's latest tickets with their status and answer, for the "Laporanmu" list in Tanya / lapor.
     *
     * @param  User  $user  The signed-in mentee.
     * @param  int  $limit  Tickets to show.
     * @return list<array{id: int, kind: string, status: string, tone: string, at: string, reply: string|null, from_ai: bool}>
     */
    public function inbox(User $user, int $limit = 5): array;

    /**
     * Clear the unread-answer dot of the mentee.
     *
     * @param  User  $user  The signed-in mentee.
     */
    public function markRepliesRead(User $user): void;
}
