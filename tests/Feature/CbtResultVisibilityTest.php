<?php

use App\Models\Application;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\User;
use App\Services\CbtService;

function submittedCandidate(array $examAttributes = []): array
{
    $exam = Exam::factory()->create(['shuffle_questions' => false, ...$examAttributes]);
    $questions = collect(range(1, 2))->map(function ($number) use ($exam) {
        $question = Question::factory()->create(['exam_id' => $exam->id, 'body' => "Question {$number}", 'mark' => 1]);
        $question->options()->createMany([
            ['body' => 'Right', 'is_correct' => true, 'position' => 0],
            ['body' => 'Wrong', 'is_correct' => false, 'position' => 1],
        ]);

        return $question;
    });
    $application = Application::factory()->create(['vacancy_id' => $exam->vacancy_id]);
    $cbt = app(CbtService::class);
    $token = $cbt->invite($exam, $application);
    $attempt = $cbt->start(ExamAttempt::findByToken($token), '127.0.0.1', str_repeat('a', 64));
    $cbt->answer($attempt, $questions[0]->id, $questions[0]->options()->where('is_correct', true)->value('id'));
    $cbt->answer($attempt, $questions[1]->id, $questions[1]->options()->where('is_correct', false)->value('id'));
    $cbt->submit($attempt);

    return [$exam, $application, $token];
}

function viewStatusPage($test, Application $application)
{
    $test->post(route('status.lookup'), ['application_number' => $application->application_number, 'email' => $application->email]);

    return $test->get(route('status.show'));
}

it('hides results from candidates by default', function () {
    [$exam, $application, $token] = submittedCandidate();

    expect($exam->fresh()->show_results)->toBeFalse();
    $this->get(route('cbt.finished', $token))->assertOk()->assertSee('Results will be communicated by email.')->assertDontSee('You scored');
    viewStatusPage($this, $application)->assertOk()->assertDontSee('Your CBT result')->assertDontSee('1 out of 2');
});

it('shows the score after submitting and on the status page when the administrator switches results on, and hides it again when switched off', function () {
    [$exam, $application, $token] = submittedCandidate();
    $admin = User::factory()->create();

    $this->actingAs($admin)->post(route('admin.exams.results.visibility', $exam))->assertSessionHas('success');
    expect($exam->fresh()->show_results)->toBeTrue();
    auth()->logout();

    $this->get(route('cbt.finished', $token))->assertSee('You scored')->assertSee('1 out of 2')->assertSee('(50%)')->assertDontSee('Results will be communicated by email.');
    viewStatusPage($this, $application)->assertSee('Your CBT result')->assertSee('1 out of 2')->assertSee('(50%)');

    $this->actingAs($admin)->post(route('admin.exams.results.visibility', $exam));
    expect($exam->fresh()->show_results)->toBeFalse();
    auth()->logout();

    $this->get(route('cbt.finished', $token))->assertDontSee('You scored');
    $this->get(route('status.show'))->assertDontSee('Your CBT result');
});

it('never shows a result for a test that has not been submitted', function () {
    $exam = Exam::factory()->create(['show_results' => true]);
    Question::factory()->create(['exam_id' => $exam->id])->options()->createMany([
        ['body' => 'Right', 'is_correct' => true, 'position' => 0],
        ['body' => 'Wrong', 'is_correct' => false, 'position' => 1],
    ]);
    $application = Application::factory()->create(['vacancy_id' => $exam->vacancy_id]);
    app(CbtService::class)->invite($exam, $application);

    viewStatusPage($this, $application)->assertSee('Your Computer-Based Test')->assertDontSee('Your CBT result');
});

it('saves the results switch from the test settings form', function () {
    $exam = Exam::factory()->create();

    $this->actingAs(User::factory()->create())->put(route('admin.exams.update', $exam), [
        'vacancy_id' => $exam->vacancy_id, 'title' => $exam->title, 'duration_minutes' => 30, 'pass_mark' => 50,
        'available_from' => now()->subHour()->format('Y-m-d H:i'), 'available_until' => now()->addDay()->format('Y-m-d H:i'),
        'is_active' => '1', 'show_results' => '1',
    ])->assertRedirect(route('admin.exams.show', $exam));

    expect($exam->fresh()->show_results)->toBeTrue();
    $this->get(route('admin.exams.show', $exam))->assertSee('Results to candidates: On');
});
