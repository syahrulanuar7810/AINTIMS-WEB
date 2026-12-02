<?php

namespace App\Mail;

use App\Models\Evaluation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EvaluationNotification extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $evaluation;

    public function __construct(Evaluation $evaluation)
    {
        $this->evaluation = $evaluation;
    }

    public function envelope(): Envelope
    {
        $isOjt = str_starts_with($this->evaluation->refnum ?? '', 'OJT')
            || stripos($this->evaluation->radiocom ?? '', 'job') !== false
            || stripos($this->evaluation->radiocom ?? '', 'ojt') !== false;

        $subject = $isOjt
            ? 'Action Required: On-Job Observation Evaluation (Within 7 Working Days) for ' . $this->evaluation->fullname
            : 'Action Required: Training Effectiveness Evaluation (6-Month Observation) for ' . $this->evaluation->fullname;

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.evaluation_notification',
        );
    }
}
