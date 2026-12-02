<?php

namespace App\Mail;

use App\Models\Tms\TeeEvaluation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Emel Peringatan TEE TMS
 *
 * Dihantar melalui perintah SendTeeReminders pada 14, 7, 3 hari sebelum tarikh tamat tempoh
 * dan sekali lagi pada tarikh tamat tempoh itu sendiri. Bendera $label dan $isUrgent
 * mengawal baris subjek serta persembahan visual dalam templat.
 */
class TmsTeReminderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public TeeEvaluation $tee;
    public string  $reminderLabel;
    public bool    $isUrgent;
    public int     $daysUntilDue;

    public function __construct(
        TeeEvaluation $tee,
        string $reminderLabel,
        bool $isUrgent,
        int $daysUntilDue
    ) {
        $this->tee           = $tee;
        $this->reminderLabel = $reminderLabel;
        $this->isUrgent      = $isUrgent;
        $this->daysUntilDue  = $daysUntilDue;
    }

    public function envelope(): Envelope
    {
        $prefix   = $this->isUrgent ? '🚨 URGENT' : '📋 ACTION REQUIRED';
        $emp      = $this->tee->userTraining?->emp_no ?? 'Employee';
        $dueStr   = $this->tee->due_date->format('d M Y');

        return new Envelope(
            subject: "{$prefix}: Training Effectiveness Evaluation Due — {$emp} ({$dueStr})"
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.tms_tee_reminder',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
