<?php

namespace App\Mail;

use App\Models\ExamAttempt;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Queue\SerializesModels;

#[DeleteWhenMissingModels]
class CbtReminder extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public const OPENING = 'opening';

    public const CLOSING = 'closing';

    public function __construct(
        public ExamAttempt $attempt,
        public string $kind,
        public ?string $cbtLink = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->kind === self::OPENING
                ? 'Reminder: your Computer-Based Test opens tomorrow'
                : 'Reminder: your Computer-Based Test closes soon',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.cbt-reminder',
            with: [
                'application' => $this->attempt->application,
                'exam' => $this->attempt->exam,
            ],
        );
    }
}
