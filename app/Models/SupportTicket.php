<?php

namespace App\Models;

use App\Enums\SupportTicketCategory;
use App\Enums\SupportTicketStatus;
use Carbon\CarbonImmutable;
use Database\Factories\SupportTicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A help request or bug report sent from the mentee "Bantuan" page.
 *
 * Created through SupportTicketService (rate limited, plain text only) and
 * handled by admins in the Filament "Tiket bantuan" resource. The optional
 * screenshot is stored on the private `local` disk.
 *
 * @property int $id
 * @property int|null $user_id Sender; null once the account is deleted.
 * @property SupportTicketCategory $category
 * @property string $subject
 * @property string $description
 * @property string|null $page_url Page where the problem happened.
 * @property string|null $screenshot_path Private screenshot on the local disk.
 * @property string|null $user_agent Browser string captured server-side for debugging.
 * @property SupportTicketStatus $status
 * @property int|null $handled_by Admin who last changed the status.
 * @property CarbonImmutable|null $resolved_at
 * @property string|null $admin_note Internal note, never shown to the mentee.
 * @property array{errors?: list<string>, failed?: list<string>, path?: string, step?: string, scholarship_id?: int, forwarded?: bool, checks?: list<string>}|null $evidence
 *                                                                                                                                                                           Automatic facts (Feedback T2): browser errors and failed requests sent with the report, the page path, the
 *                                                                                                                                                                           Daftar step or scholarship it was about, and what the automatic check found.
 * @property string|null $triage_status pending | done | failed (null on tickets older than T2).
 * @property int $triage_attempts AI calls made for this ticket.
 * @property string|null $triage_kind bug | bingung | info_beasiswa | pertanyaan | saran | lainnya (from the AI).
 * @property string|null $triage_severity tinggi | sedang | rendah.
 * @property string|null $triage_summary One redacted sentence for the team.
 * @property string|null $verification terbukti (evidence) | pola (several mentees) | diteruskan (to the research AI) | belum.
 * @property string|null $verification_note What the automatic check saw.
 * @property int|null $duplicate_of_id The first open ticket about the same thing.
 * @property CarbonImmutable|null $triaged_at
 * @property string|null $reply Answer shown to the mentee in Tanya / lapor.
 * @property string|null $reply_source ai | admin.
 * @property CarbonImmutable|null $replied_at
 * @property string|null $agent_status T3 agent progress: dikerjakan | diperbaiki_staging | butuh_manusia.
 * @property string|null $agent_note What the agent did (admin only).
 * @property string|null $agent_ref Commit or branch of the agent's fix.
 * @property CarbonImmutable|null $agent_updated_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User|null $user
 * @property-read User|null $handler
 * @property-read SupportTicket|null $duplicateOf
 */
#[Fillable([
    'user_id',
    'category',
    'subject',
    'description',
    'page_url',
    'screenshot_path',
    'user_agent',
    'status',
    'handled_by',
    'resolved_at',
    'admin_note',
    'evidence',
    'triage_status',
    'triage_attempts',
    'triage_kind',
    'triage_severity',
    'triage_summary',
    'verification',
    'verification_note',
    'duplicate_of_id',
    'triaged_at',
    'reply',
    'reply_source',
    'replied_at',
    'agent_status',
    'agent_note',
    'agent_ref',
    'agent_updated_at',
])]
class SupportTicket extends Model
{
    /** @use HasFactory<SupportTicketFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => SupportTicketCategory::class,
            'status' => SupportTicketStatus::class,
            'resolved_at' => 'datetime',
            'evidence' => 'array',
            'triage_attempts' => 'integer',
            'triaged_at' => 'datetime',
            'replied_at' => 'datetime',
            'agent_updated_at' => 'datetime',
        ];
    }

    /**
     * Get the mentee who sent the ticket.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the admin who last handled the ticket.
     *
     * @return BelongsTo<User, $this>
     */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /**
     * Get the first open ticket this one repeats (same kind, same page or step, another mentee).
     *
     * @return BelongsTo<SupportTicket, $this>
     */
    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(SupportTicket::class, 'duplicate_of_id');
    }
}
