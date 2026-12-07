<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\AttemptStatus;
use App\Mail\CbtReminder;
use App\Models\Application;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\QuestionOption;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class CbtService
{
    public function invite(Exam $exam, Application $application): string
    {
        $token = Str::random(48);

        $attempt = ExamAttempt::firstOrNew([
            'exam_id' => $exam->id,
            'application_id' => $application->id,
        ]);

        if ($attempt->exists && $attempt->status !== AttemptStatus::Invited) {
            throw new \LogicException('This candidate has already started the test.');
        }

        $attempt->fill([
            'token_hash' => ExamAttempt::hashToken($token),
            'token_encrypted' => $token,
            'invited_at' => now(),
            'opening_reminded_for' => null,
            'closing_reminded_for' => null,
        ])->save();
        $application->moveTo(ApplicationStatus::CbtInvited);

        return $token;
    }

    public function start(ExamAttempt $attempt, ?string $ipAddress, string $deviceHash): ExamAttempt
    {
        return DB::transaction(function () use ($attempt, $ipAddress, $deviceHash) {
            $attempt = ExamAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            if ($attempt->status !== AttemptStatus::Invited) {
                return $attempt;
            }

            $exam = $attempt->exam;
            $questions = $exam->questions()->orderBy('id')->get(['id', 'section']);
            $sectionOrder = $questions->map(fn ($question) => (string) $question->section)->unique()->values()->flip();

            if ($exam->shuffle_questions) {
                $questions = $questions->shuffle();
            }

            $questionIds = $questions->take($exam->questionCount())
                ->sortBy(fn ($question) => $sectionOrder[(string) $question->section])
                ->pluck('id');

            $attempt->forceFill([
                'status' => AttemptStatus::InProgress,
                'question_order' => $questionIds->values()->all(),
                'started_at' => now(),
                'ends_at' => now()->addMinutes($exam->duration_minutes)->min($exam->available_until),
                'ip_address' => $ipAddress,
                'device_hash' => $deviceHash,
            ])->save();

            return $attempt;
        });
    }

    public function claimDevice(ExamAttempt $attempt, string $deviceHash): bool
    {
        return ExamAttempt::whereKey($attempt->id)->whereNull('device_hash')->update(['device_hash' => $deviceHash]) === 1;
    }

    public function resetDevice(ExamAttempt $attempt): void
    {
        $attempt->forceFill(['device_hash' => null])->save();
    }

    public function answer(ExamAttempt $attempt, int $questionId, ?int $optionId): void
    {
        if (! in_array($questionId, $attempt->question_order ?? [], true)) {
            return;
        }

        if ($optionId !== null && ! QuestionOption::whereKey($optionId)->where('question_id', $questionId)->exists()) {
            return;
        }

        $attempt->answers()->updateOrCreate(
            ['question_id' => $questionId],
            ['question_option_id' => $optionId],
        );
    }

    public function submit(ExamAttempt $attempt): ExamAttempt
    {
        return DB::transaction(function () use ($attempt) {
            $attempt = ExamAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            if ($attempt->status === AttemptStatus::Submitted) {
                return $attempt;
            }

            $questionIds = $attempt->question_order ?? [];
            $questions = $attempt->exam->questions()->whereIn('id', $questionIds)->get(['id', 'mark']);

            $correctQuestionIds = $attempt->answers()
                ->join('question_options', 'question_options.id', '=', 'attempt_answers.question_option_id')
                ->where('question_options.is_correct', true)
                ->pluck('attempt_answers.question_id');

            $total = (int) $questions->sum('mark');
            $score = (int) $questions->whereIn('id', $correctQuestionIds)->sum('mark');

            $attempt->forceFill([
                'status' => AttemptStatus::Submitted,
                'submitted_at' => now(),
                'score' => $score,
                'total_marks' => $total,
                'percentage' => $total > 0 ? round($score / $total * 100, 2) : 0,
            ])->save();

            $application = $attempt->application;
            $application->forceFill(['cbt_score' => $attempt->percentage])->save();
            $application->moveTo(ApplicationStatus::CbtCompleted);

            return $attempt;
        });
    }

    public function submitExpired(): int
    {
        $expired = ExamAttempt::where('status', AttemptStatus::InProgress)->where('ends_at', '<=', now())->get();

        $expired->each(fn (ExamAttempt $attempt) => $this->submit($attempt));

        return $expired->count();
    }

    public function sendReminders(): int
    {
        $attempts = ExamAttempt::with(['exam', 'application.vacancy'])
            ->where('status', AttemptStatus::Invited)
            ->whereHas('exam', fn ($query) => $query->where('is_active', true)
                ->where('available_from', '<=', now()->addDay())
                ->where('available_until', '>', now()))
            ->get();

        $sent = 0;

        foreach ($attempts as $attempt) {
            if ($attempt->application->status !== ApplicationStatus::CbtInvited) {
                continue;
            }

            $exam = $attempt->exam;

            if ($this->dueForOpeningReminder($attempt)) {
                $attempt->forceFill(['opening_reminded_for' => $exam->available_from])->save();
                $this->queueReminder($attempt, CbtReminder::OPENING);
                $sent++;
            } elseif ($this->dueForClosingReminder($attempt)) {
                $attempt->forceFill(['closing_reminded_for' => $exam->available_until])->save();
                $this->queueReminder($attempt, CbtReminder::CLOSING);
                $sent++;
            }
        }

        return $sent;
    }

    public function closingReminderTime(Exam $exam): Carbon
    {
        $latestFullStart = $exam->available_until->copy()->subMinutes($exam->duration_minutes);

        return $latestFullStart->subHour()->max($exam->available_from);
    }

    private function dueForOpeningReminder(ExamAttempt $attempt): bool
    {
        $exam = $attempt->exam;
        $remindAt = $exam->available_from->copy()->subDay();

        return now()->between($remindAt, $exam->available_from)
            && $attempt->invited_at?->lt($remindAt)
            && ! $attempt->opening_reminded_for?->eq($exam->available_from);
    }

    private function dueForClosingReminder(ExamAttempt $attempt): bool
    {
        $exam = $attempt->exam;
        $remindAt = $this->closingReminderTime($exam);

        return now()->gte($remindAt)
            && now()->lt($exam->available_until->copy()->subMinutes(10))
            && $attempt->invited_at?->lte(now()->subHour())
            && ! $attempt->closing_reminded_for?->eq($exam->available_until);
    }

    private function queueReminder(ExamAttempt $attempt, string $kind): void
    {
        $link = $attempt->token_encrypted ? route('cbt.welcome', $attempt->token_encrypted) : null;

        Mail::to($attempt->application->email)->queue(new CbtReminder($attempt, $kind, $link));
    }
}
