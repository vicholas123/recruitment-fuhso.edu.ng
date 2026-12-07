<?php

namespace App\Mail;

use App\Models\Application;
use App\Models\Exam;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Queue\SerializesModels;

#[DeleteWhenMissingModels]
class ApplicantNotice extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Application $application,
        public string $noticeSubject,
        public string $body,
        public ?string $cbtLink = null,
        public ?Exam $exam = null,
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
            markdown: 'mail.applicant-notice',
        );
    }
}
