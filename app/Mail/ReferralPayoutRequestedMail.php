<?php

namespace App\Mail;

use App\Models\ReferralPayout;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells the money team (Super Admin, Co-Admin) that a mentee asked to cash out referral commissions
 * (revisi 2026-12-10). Holds only the amount, method and a link to Filament; account details stay in the panel.
 * Queued on "reminders".
 */
class ReferralPayoutRequestedMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    /**
     * Keep the request.
     */
    public function __construct(public ReferralPayout $payout)
    {
        $this->onQueue('reminders');
    }

    /**
     * Build the subject line.
     */
    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Permintaan pencairan referral baru'));
    }

    /**
     * Point to the markdown view.
     */
    public function content(): Content
    {
        return new Content(markdown: 'mail.referral-payout-requested');
    }
}
