<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\AttemptStatus;
use App\Models\Application;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\QuestionOption;
use Illuminate\Support\Facades\DB;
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

        $attempt->fill(['token_hash' => ExamAttempt::hashToken($token), 'invited_at' => now()])->save();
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
}
