<?php

use App\Mail\ApplicantNotice;
use App\Models\Application;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\User;
use App\Services\CbtService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

function examWithQuestions(int $count = 3, array $attributes = []): Exam
{
    $exam = Exam::factory()->create($attributes);

    foreach (range(1, $count) as $number) {
        $question = Question::factory()->create(['exam_id' => $exam->id, 'body' => "Question {$number}", 'mark' => 1]);
        $question->options()->createMany([
            ['body' => "Right {$number}", 'is_correct' => true, 'position' => 0],
            ['body' => "Wrong {$number}", 'is_correct' => false, 'position' => 1],
        ]);
    }

    return $exam;
}

function inviteToken(Exam $exam, Application $application): string
{
    return app(CbtService::class)->invite($exam, $application);
}

function startTest(TestCase $test, string $token, Application $application): TestResponse
{
    $response = $test->post(route('cbt.start', $token), ['application_number' => $application->application_number, 'confirm' => '1']);
    $attempt = ExamAttempt::findByToken($token);

    if ($cookie = $response->getCookie('cbt_device_'.$attempt->id)) {
        $test->withCredentials()->withCookie($cookie->getName(), $cookie->getValue());
    }

    return $response;
}

it('notifies selected applicants with a personal CBT link and records the notice', function () {
    Mail::fake();
    $exam = examWithQuestions();
    $applications = Application::factory()->count(2)->create(['vacancy_id' => $exam->vacancy_id]);

    $this->actingAs(User::factory()->create())->post(route('admin.applications.notify'), [
        'application_ids' => $applications->pluck('id')->all(),
        'subject' => 'Invitation to Computer-Based Test',
        'body' => 'You have been shortlisted.',
        'exam_id' => $exam->id,
    ])->assertSessionHas('success', 'Notification sent to 2 applicant(s).');

    Mail::assertQueued(ApplicantNotice::class, 2);
    Mail::assertQueued(ApplicantNotice::class, fn ($mail) => str_contains($mail->cbtLink, '/cbt/'));
    expect(ExamAttempt::count())->toBe(2)
        ->and($applications->first()->fresh()->status->value)->toBe('cbt_invited')
        ->and($applications->first()->messages()->count())->toBe(1);
});

it('moves applicants to a stage without a CBT link', function () {
    Mail::fake();
    $application = Application::factory()->create();

    $this->actingAs(User::factory()->create())->post(route('admin.applications.notify'), [
        'application_ids' => [$application->id],
        'subject' => 'Outcome',
        'body' => 'Not successful.',
        'status' => 'unsuccessful',
    ]);

    expect($application->fresh()->status->value)->toBe('unsuccessful');
    Mail::assertQueued(ApplicantNotice::class, fn ($mail) => $mail->cbtLink === null);
});

it('skips applicants whose vacancy differs from the test', function () {
    Mail::fake();
    $exam = examWithQuestions();
    $other = Application::factory()->create();

    $this->actingAs(User::factory()->create())->post(route('admin.applications.notify'), [
        'application_ids' => [$other->id], 'subject' => 'CBT', 'body' => 'Invite', 'exam_id' => $exam->id,
    ])->assertSessionHas('error');

    Mail::assertNothingQueued();
    expect(ExamAttempt::count())->toBe(0);
});

it('stores only a hash of the CBT token and rejects unknown links', function () {
    $exam = examWithQuestions();
    $application = Application::factory()->create(['vacancy_id' => $exam->vacancy_id]);
    $token = inviteToken($exam, $application);

    expect(ExamAttempt::sole()->token_hash)->toBe(hash('sha256', $token))->not->toBe($token);
    $this->get(route('cbt.welcome', 'not-a-real-token'))->assertNotFound();
    $this->get(route('cbt.welcome', $token))->assertOk()->assertSee($application->application_number);
});

it('requires the matching application number to start', function () {
    $exam = examWithQuestions();
    $application = Application::factory()->create(['vacancy_id' => $exam->vacancy_id]);
    $token = inviteToken($exam, $application);

    $this->post(route('cbt.start', $token), ['application_number' => 'FUHSO-REC-00-99999', 'confirm' => '1'])
        ->assertSessionHasErrors('application_number');

    expect(ExamAttempt::sole()->status->value)->toBe('invited');
});

it('runs a full test: start, answer, submit and mark', function () {
    $exam = examWithQuestions(4, ['duration_minutes' => 30]);
    $application = Application::factory()->create(['vacancy_id' => $exam->vacancy_id]);
    $token = inviteToken($exam, $application);

    startTest($this, $token, $application)->assertRedirect(route('cbt.test', $token));

    $attempt = ExamAttempt::sole();
    expect($attempt->status->value)->toBe('in_progress')
        ->and($attempt->question_order)->toHaveCount(4)
        ->and($attempt->secondsLeft())->toBeGreaterThan(1790);

    $page = $this->get(route('cbt.test', $token))->assertOk()->assertSee('Question 1 of 4');
    expect($page->getContent())->not->toContain('is_correct');

    $questions = Question::with('options')->get();
    foreach ($questions->take(3) as $index => $question) {
        $option = $index < 2 ? $question->options->firstWhere('is_correct', true) : $question->options->firstWhere('is_correct', false);
        $this->postJson(route('cbt.answer', $token), ['question_id' => $question->id, 'option_id' => $option->id])->assertOk();
    }

    $first = $questions->first();
    $this->postJson(route('cbt.answer', $token), ['question_id' => $first->id, 'option_id' => $first->options->firstWhere('is_correct', false)->id]);
    $this->postJson(route('cbt.answer', $token), ['question_id' => $first->id, 'option_id' => $first->options->firstWhere('is_correct', true)->id]);

    $this->post(route('cbt.submit', $token))->assertRedirect(route('cbt.finished', $token));

    $attempt->refresh();
    expect($attempt->status->value)->toBe('submitted')
        ->and($attempt->score)->toBe(2)
        ->and($attempt->total_marks)->toBe(4)
        ->and((float) $attempt->percentage)->toBe(50.0)
        ->and($application->fresh()->status->value)->toBe('cbt_completed')
        ->and((float) $application->fresh()->cbt_score)->toBe(50.0);

    $this->get(route('cbt.test', $token))->assertRedirect(route('cbt.finished', $token));
    $this->get(route('cbt.finished', $token))->assertOk()
        ->assertSee('Return to home page')
        ->assertSee(route('home'), false)
        ->assertSee(route('status.show'), false);
    startTest($this, $token, $application);
    expect($attempt->fresh()->submitted_at->equalTo($attempt->submitted_at))->toBeTrue();
});

it('ignores answers to questions outside the candidate set or with a foreign option', function () {
    $exam = examWithQuestions(2);
    $otherQuestion = examWithQuestions(1)->questions()->with('options')->first();
    $application = Application::factory()->create(['vacancy_id' => $exam->vacancy_id]);
    $token = inviteToken($exam, $application);
    startTest($this, $token, $application);
    $own = $exam->questions()->first();

    $this->postJson(route('cbt.answer', $token), ['question_id' => $otherQuestion->id, 'option_id' => $otherQuestion->options->first()->id])->assertOk();
    $this->postJson(route('cbt.answer', $token), ['question_id' => $own->id, 'option_id' => $otherQuestion->options->first()->id])->assertOk();

    expect(ExamAttempt::sole()->answers()->count())->toBe(0);
});

it('gives each candidate only the configured number of questions', function () {
    $exam = examWithQuestions(10, ['questions_per_candidate' => 4]);
    $application = Application::factory()->create(['vacancy_id' => $exam->vacancy_id]);
    $token = inviteToken($exam, $application);

    startTest($this, $token, $application);

    expect(ExamAttempt::sole()->question_order)->toHaveCount(4);
});

it('submits automatically when time runs out', function () {
    $exam = examWithQuestions(2, ['duration_minutes' => 10]);
    $application = Application::factory()->create(['vacancy_id' => $exam->vacancy_id]);
    $token = inviteToken($exam, $application);
    startTest($this, $token, $application);

    $this->travel(11)->minutes();

    $this->postJson(route('cbt.answer', $token), ['question_id' => $exam->questions()->first()->id, 'option_id' => null])
        ->assertStatus(409)->assertJson(['submitted' => true]);
    expect(ExamAttempt::sole()->status->value)->toBe('submitted');
});

it('marks abandoned attempts from the scheduled command', function () {
    $exam = examWithQuestions(2, ['duration_minutes' => 10]);
    $application = Application::factory()->create(['vacancy_id' => $exam->vacancy_id]);
    $token = inviteToken($exam, $application);
    startTest($this, $token, $application);

    $this->travel(11)->minutes();
    $this->artisan('cbt:submit-expired')->expectsOutput('1 expired attempt(s) submitted.')->assertSuccessful();

    expect(ExamAttempt::sole()->status->value)->toBe('submitted')
        ->and($application->fresh()->status->value)->toBe('cbt_completed');
});

it('ends the clock at the close of the test window', function () {
    $exam = examWithQuestions(2, ['duration_minutes' => 60, 'available_until' => now()->addMinutes(15)]);
    $application = Application::factory()->create(['vacancy_id' => $exam->vacancy_id]);
    $token = inviteToken($exam, $application);

    startTest($this, $token, $application);

    expect(ExamAttempt::sole()->secondsLeft())->toBeLessThanOrEqual(15 * 60);
});

it('does not let a candidate start outside the test window or when inactive', function () {
    $exam = examWithQuestions(2, ['is_active' => false]);
    $application = Application::factory()->create(['vacancy_id' => $exam->vacancy_id]);
    $token = inviteToken($exam, $application);

    $this->post(route('cbt.start', $token), ['application_number' => $application->application_number, 'confirm' => '1'])
        ->assertSessionHasErrors('application_number');
    expect(ExamAttempt::sole()->status->value)->toBe('invited');
});

it('freezes questions once a candidate has started', function () {
    $exam = examWithQuestions(2);
    $application = Application::factory()->create(['vacancy_id' => $exam->vacancy_id]);
    $token = inviteToken($exam, $application);
    startTest($this, $token, $application);

    $this->actingAs(User::factory()->create())
        ->delete(route('admin.questions.destroy', $exam->questions()->first()))
        ->assertSessionHas('error');

    expect($exam->questions()->count())->toBe(2);
});

it('imports questions from CSV and reports bad lines', function () {
    $exam = Exam::factory()->create();
    $csv = "question,option_a,option_b,option_c,option_d,option_e,answer,mark\n"
        ."What is 2+2?,3,4,5,,,B,2\n"
        ."Missing answer,Yes,No,,,,,1\n"
        ."Answer not filled,Yes,No,,,,D,1\n";
    $file = UploadedFile::fake()->createWithContent('questions.csv', $csv);

    $this->actingAs(User::factory()->create())
        ->post(route('admin.exams.questions.import', $exam), ['file' => $file])
        ->assertSessionHas('success', '1 question(s) imported.')
        ->assertSessionHas('error');

    $question = $exam->questions()->with('options')->sole();
    expect($question->mark)->toBe(2)
        ->and($question->options)->toHaveCount(3)
        ->and($question->options->firstWhere('is_correct', true)->body)->toBe('4');
});

it('locks a started test to the device that started it', function () {
    $exam = examWithQuestions(2);
    $application = Application::factory()->create(['vacancy_id' => $exam->vacancy_id]);
    $token = inviteToken($exam, $application);
    startTest($this, $token, $application);
    $question = $exam->questions()->with('options')->first();

    $this->get(route('cbt.test', $token))->assertOk()->assertSee('Question 1 of 2');

    $this->defaultCookies = [];

    $this->get(route('cbt.test', $token))->assertForbidden()->assertSee('This test is open on another device');
    $this->postJson(route('cbt.answer', $token), ['question_id' => $question->id, 'option_id' => $question->options->first()->id])
        ->assertForbidden()->assertJson(['locked' => true]);
    $this->post(route('cbt.submit', $token))->assertForbidden();
    $this->post(route('cbt.start', $token), ['application_number' => $application->application_number, 'confirm' => '1']);
    $this->get(route('cbt.test', $token))->assertForbidden();

    $attempt = ExamAttempt::sole();
    expect($attempt->status->value)->toBe('in_progress')->and($attempt->answers()->count())->toBe(0);
});

it('lets an administrator move a test in progress to a new device', function () {
    $exam = examWithQuestions(2);
    $application = Application::factory()->create(['vacancy_id' => $exam->vacancy_id]);
    $token = inviteToken($exam, $application);
    startTest($this, $token, $application);
    $attempt = ExamAttempt::sole();
    $endsAt = $attempt->ends_at;
    $this->defaultCookies = [];

    $this->get(route('cbt.test', $token))->assertForbidden();

    $this->actingAs(User::factory()->create())
        ->post(route('admin.attempts.reset-device', $attempt))
        ->assertSessionHas('success');

    $newDevice = $this->get(route('cbt.test', $token))->assertOk();
    $this->withCookie('cbt_device_'.$attempt->id, $newDevice->getCookie('cbt_device_'.$attempt->id)->getValue());
    $this->get(route('cbt.test', $token))->assertOk();

    $this->defaultCookies = [];
    $this->get(route('cbt.test', $token))->assertForbidden();
    expect($attempt->fresh()->ends_at->equalTo($endsAt))->toBeTrue();
});

it('shows the full screen gate and copy protection on the test page', function () {
    $exam = examWithQuestions(1);
    $application = Application::factory()->create(['vacancy_id' => $exam->vacancy_id]);
    $token = inviteToken($exam, $application);
    startTest($this, $token, $application);

    $this->get(route('cbt.test', $token))->assertOk()
        ->assertSee('data-gate', false)
        ->assertSee('data-enter-fullscreen', false)
        ->assertSee('cbt-protected', false)
        ->assertSee('The test is paused');
});

it('imports its own template with sections and groups each candidate test by section', function () {
    $admin = User::factory()->create();
    $exam = Exam::factory()->create(['shuffle_questions' => true]);
    $template = $this->actingAs($admin)->get(route('admin.exams.questions.template'))->streamedContent();
    $file = UploadedFile::fake()->createWithContent('template.csv', $template);

    $this->actingAs($admin)->post(route('admin.exams.questions.import', $exam), ['file' => $file])
        ->assertSessionHas('success', '8 question(s) imported.')
        ->assertSessionMissing('error');

    expect($exam->questions()->distinct()->pluck('section')->all())
        ->toBe(['Numerical Reasoning', 'Verbal Reasoning', 'Logical & Abstract Reasoning', 'Mechanical Reasoning'])
        ->and($exam->questions()->where('body', 'like', '%₦2,000,000%')->exists())->toBeTrue();

    $application = Application::factory()->create(['vacancy_id' => $exam->vacancy_id]);
    $token = inviteToken($exam, $application);
    startTest($this, $token, $application);

    $sectionsInOrder = collect(ExamAttempt::sole()->question_order)
        ->map(fn ($id) => Question::find($id)->section)
        ->unique()->values()->all();
    expect($sectionsInOrder)->toBe(['Numerical Reasoning', 'Verbal Reasoning', 'Logical & Abstract Reasoning', 'Mechanical Reasoning']);

    $this->get(route('cbt.test', $token))->assertSee('Numerical Reasoning &middot;', false);
});

it('reports a score per section in the results export', function () {
    $exam = Exam::factory()->create();
    foreach (['Numerical Reasoning', 'Verbal Reasoning'] as $section) {
        foreach (range(1, 2) as $n) {
            $question = Question::factory()->create(['exam_id' => $exam->id, 'section' => $section, 'mark' => 1]);
            $question->options()->createMany([
                ['body' => 'Right', 'is_correct' => true, 'position' => 0],
                ['body' => 'Wrong', 'is_correct' => false, 'position' => 1],
            ]);
        }
    }
    $application = Application::factory()->create(['vacancy_id' => $exam->vacancy_id]);
    $token = inviteToken($exam, $application);
    startTest($this, $token, $application);

    foreach (Question::with('options')->get() as $question) {
        $pick = $question->section === 'Numerical Reasoning' ? 'Right' : 'Wrong';
        $this->postJson(route('cbt.answer', $token), ['question_id' => $question->id, 'option_id' => $question->options->firstWhere('body', $pick)->id]);
    }
    $this->post(route('cbt.submit', $token));

    $csv = $this->actingAs(User::factory()->create())->get(route('admin.exams.results.export', $exam))->streamedContent();

    expect($csv)->toContain('Numerical Reasoning (score/total)')
        ->toContain('Verbal Reasoning (score/total)')
        ->toContain(',2/2,0/2');
});

it('puts the test window and preparation instructions in the CBT invitation', function () {
    Mail::fake();
    $exam = examWithQuestions(3, [
        'title' => 'Lecturer II Screening Test',
        'duration_minutes' => 30,
        'available_from' => Carbon::parse('2026-12-10 09:00'),
        'available_until' => Carbon::parse('2026-12-10 17:00'),
        'require_camera' => true,
        'monitor_noise' => true,
        'block_second_screen' => true,
    ]);
    $application = Application::factory()->create(['vacancy_id' => $exam->vacancy_id]);

    $this->actingAs(User::factory()->create())->post(route('admin.applications.notify'), [
        'application_ids' => [$application->id], 'subject' => 'Invitation to Computer-Based Test', 'body' => 'You have been shortlisted.', 'exam_id' => $exam->id,
    ]);

    Mail::assertQueued(ApplicantNotice::class, function (ApplicantNotice $mail) use ($application) {
        $mail->assertSeeInHtml('Thursday, 10 December 2026 at 9:00 am')
            ->assertSeeInHtml('Thursday, 10 December 2026 at 5:00 pm')
            ->assertSeeInHtml('30 minutes')
            ->assertSeeInHtml('4:30 pm on Thursday, 10 December')
            ->assertSeeInHtml('Google Chrome or Microsoft Edge')
            ->assertSeeInHtml('room scan')
            ->assertSeeInHtml('Disconnect any extra monitor')
            ->assertSeeInHtml($application->application_number)
            ->assertDontSeeInHtml('can be used only once');

        return true;
    });

    $this->post(route('status.lookup'), ['application_number' => $application->application_number, 'email' => $application->email]);
    $this->get(route('status.show'))->assertSee('Your Computer-Based Test')->assertSee('Thursday, 10 December 2026, 9:00 am');
});

it('leaves monitoring instructions out of invitations for unmonitored tests', function () {
    Mail::fake();
    $exam = examWithQuestions(2);
    $application = Application::factory()->create(['vacancy_id' => $exam->vacancy_id]);

    $this->actingAs(User::factory()->create())->post(route('admin.applications.notify'), [
        'application_ids' => [$application->id], 'subject' => 'CBT', 'body' => 'Invite', 'exam_id' => $exam->id,
    ]);

    Mail::assertQueued(ApplicantNotice::class, function (ApplicantNotice $mail) {
        $mail->assertSeeInHtml('Your test')->assertDontSeeInHtml('room scan')->assertDontSeeInHtml('This test is <strong>monitored</strong>', false);

        return true;
    });
});
