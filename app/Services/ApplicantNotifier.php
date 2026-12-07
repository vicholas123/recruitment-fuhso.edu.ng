<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Mail\ApplicantNotice;
use App\Models\Application;
use App\Models\Exam;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class ApplicantNotifier
{
    public function __construct(private CbtService $cbt) {}

    public function send(Application $application, User $sender, string $subject, string $body, ?Exam $exam = null, ?ApplicationStatus $status = null): void
    {
        DB::transaction(function () use ($application, $sender, $subject, $body, $exam, $status) {
            $cbtLink = null;

            if ($exam) {
                $cbtLink = route('cbt.welcome', $this->cbt->invite($exam, $application));
            } elseif ($status) {
                $application->moveTo($status);
            }

            $application->messages()->create([
                'sent_by' => $sender->id,
                'subject' => $subject,
                'body' => $body,
                'status_set' => $application->status,
                'emailed_at' => now(),
            ]);

            Mail::to($application->email)->queue(new ApplicantNotice($application, $subject, $body, $cbtLink, $exam));
        });
    }
}
