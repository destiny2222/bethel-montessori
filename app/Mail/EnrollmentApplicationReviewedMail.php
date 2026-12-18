<?php

namespace App\Mail;

use App\Enums\EnrollmentStatus;
use App\Models\EnrollmentApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EnrollmentApplicationReviewedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(public EnrollmentApplication $enrollment)
    {
        $this->afterCommit();
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $outcome = $this->isAccepted() ? 'Accepted' : 'Update';

        return new Envelope(
            subject: "Enrollment Application {$outcome} – {$this->enrollment->application_number}",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'mail.enrollment.reviewed',
            with: [
                'isAccepted' => $this->isAccepted(),
                'admissionNumber' => $this->enrollment->student?->admission_number,
            ],
        );
    }

    /**
     * Determine whether the application was accepted.
     */
    public function isAccepted(): bool
    {
        return $this->enrollment->status === EnrollmentStatus::Accepted;
    }
}
