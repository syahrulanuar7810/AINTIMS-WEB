<?php

namespace App\Mail;

use App\Models\Evaluation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AttendanceNotification extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $evaluation;

    /**
     * Cipta contoh mesej baharu.
     */
    public function __construct(Evaluation $evaluation)
    {
        $this->evaluation = $evaluation;
    }

    /**
     * Dapatkan sampul (envelope) mesej.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Training Attendance Notification - ' . $this->evaluation->fullname,
        );
    }

    /**
     * Dapatkan takrif kandungan mesej.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.attendance_notification',
        );
    }

    /**
     * Dapatkan lampiran untuk mesej.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
