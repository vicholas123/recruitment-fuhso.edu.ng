<?php

namespace App\Mail;

use App\Models\CandidateInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Queue\SerializesModels;

#[DeleteWhenMissingModels]
class VacancyInvitation extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public CandidateInvitation $invitation,
        public string $noticeSubject,
        public string $body,
        public string $applyLink,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->noticeSubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.vacancy-invitation',
            with: ['vacancy' => $this->invitation->vacancy],
        );
    }
}
