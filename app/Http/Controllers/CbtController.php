<?php

namespace App\Http\Controllers;

use App\Enums\AttemptStatus;
use App\Models\ExamAttempt;
use App\Services\CbtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CbtController extends Controller
{
    public function __construct(private CbtService $cbt) {}

    public function welcome(string $token): View|RedirectResponse
    {
        $attempt = $this->attempt($token);

        if ($attempt->status === AttemptStatus::InProgress) {
            return redirect()->route('cbt.test', $token);
        }

        if ($attempt->status === AttemptStatus::Submitted) {
            return redirect()->route('cbt.finished', $token);
        }

        return view('cbt.welcome', [
            'token' => $token,
            'attempt' => $attempt,
            'exam' => $attempt->exam,
            'application' => $attempt->application,
        ]);
    }

    public function start(Request $request, string $token): RedirectResponse
    {
        $attempt = $this->attempt($token);

        $request->validate([
            'application_number' => ['required', 'string'],
            'confirm' => ['accepted'],
        ], ['confirm.accepted' => 'Please confirm that you have read the instructions.']);

        if (strtoupper(trim($request->string('application_number'))) !== $attempt->application->application_number) {
            return back()->withErrors(['application_number' => 'The application number does not match this test invitation.']);
        }

        if ($attempt->status === AttemptStatus::Invited && ! $attempt->exam->isAvailableNow()) {
            return back()->withErrors(['application_number' => 'This test is not open at the moment. Check the date and time in your invitation.']);
        }

        $this->cbt->start($attempt, $request->ip());

        return redirect()->route('cbt.test', $token);
    }

    public function test(string $token): View|RedirectResponse
    {
        $attempt = $this->attempt($token);

        if ($attempt->status === AttemptStatus::Invited) {
            return redirect()->route('cbt.welcome', $token);
        }

        if (! $attempt->hasTimeLeft()) {
            $this->cbt->submit($attempt);

            return redirect()->route('cbt.finished', $token);
        }

        $order = $attempt->question_order;
        $questions = $attempt->exam->questions()
            ->whereIn('id', $order)
            ->with('options:id,question_id,body,position')
            ->get(['id', 'body'])
            ->sortBy(fn ($question) => array_search($question->id, $order, true))
            ->values();

        if ($attempt->exam->shuffle_options) {
            $questions->each(fn ($question) => $question->setRelation(
                'options',
                $question->options->sortBy(fn ($option) => crc32($attempt->id.'-'.$option->id))->values(),
            ));
        }

        return view('cbt.test', [
            'token' => $token,
            'attempt' => $attempt,
            'exam' => $attempt->exam,
            'application' => $attempt->application,
            'questions' => $questions,
            'answers' => $attempt->answers()->pluck('question_option_id', 'question_id'),
        ]);
    }

    public function answer(Request $request, string $token): JsonResponse
    {
        $attempt = $this->attempt($token);

        if (! $attempt->hasTimeLeft()) {
            $this->cbt->submit($attempt);

            return response()->json(['submitted' => true, 'redirect' => route('cbt.finished', $token)], 409);
        }

        $data = $request->validate([
            'question_id' => ['required', 'integer'],
            'option_id' => ['nullable', 'integer'],
        ]);

        $this->cbt->answer($attempt, $data['question_id'], $data['option_id'] ?? null);

        return response()->json(['saved' => true, 'seconds_left' => $attempt->secondsLeft()]);
    }

    public function submit(string $token): RedirectResponse
    {
        $attempt = $this->attempt($token);

        if ($attempt->status !== AttemptStatus::Invited) {
            $this->cbt->submit($attempt);
        }

        return redirect()->route('cbt.finished', $token);
    }

    public function finished(string $token): View|RedirectResponse
    {
        $attempt = $this->attempt($token);

        if ($attempt->status !== AttemptStatus::Submitted) {
            return redirect()->route('cbt.welcome', $token);
        }

        return view('cbt.finished', ['attempt' => $attempt, 'application' => $attempt->application]);
    }

    private function attempt(string $token): ExamAttempt
    {
        $attempt = ExamAttempt::findByToken($token);

        abort_unless($attempt, 404, 'This test link is not valid. Use the exact link in your invitation email.');

        return $attempt->load(['exam', 'application.vacancy']);
    }
}
