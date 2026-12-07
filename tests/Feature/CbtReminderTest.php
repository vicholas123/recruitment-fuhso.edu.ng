<?php

use App\Enums\ApplicationStatus;
use App\Mail\CbtReminder;
use App\Models\Application;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\User;
use App\Services\CbtService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

function reminderExam(array $attributes = []): Exam
{
    $exam = Exam::factory()->create(array_merge([
        'duration_minutes' => 30,
        'available_from' => Carbon::parse('2026-12-10 09:00'),
        'available_until' => Carbon::parse('2026-12-10 17:00'),
    ], $attributes));

    $question = Question::factory()->create(['exam_id' => $exam->id, 'mark' => 1]);
    $question->options()->createMany([
        ['body' => 'Right', 'is_correct' => true, 'position' => 0],
        ['body' => 'Wrong', 'is_correct' => false, 'position' => 1],
    ]);

    return $exam;
}

function invitedCandidate(Exam $exam): array
{
    $application = Application::factory()->create(['vacancy_id' => $exam->vacancy_id]);

    return [$application, app(CbtService::class)->invite($exam, $application)];
}

function startReminderTest(TestCase $test, string $token, Application $application): TestResponse
{
    $response = $test->post(route('cbt.start', $token), ['application_number' => $application->application_number, 'confirm' => '1']);
    $attempt = ExamAttempt::findByToken($token);

    if ($cookie = $response->getCookie('cbt_device_'.$attempt->id)) {
        $test->withCredentials()->withCookie($cookie->getName(), $cookie->getValue());
    }

    return $response;
}

function runReminders(): void
{
    test()->artisan('cbt:send-reminders')->assertSuccessful();
}

it('reminds invited candidates the day before the test opens, once, with their own link', function () {
    Mail::fake();
    $this->travelTo(Carbon::parse('2026-12-05 10:00'));
    $exam = reminderExam();
    [$application, $token] = invitedCandidate($exam);

    $this->travelTo(Carbon::parse('2026-12-09 08:55'));
    runReminders();
    Mail::assertNothingQueued();

    $this->travelTo(Carbon::parse('2026-12-09 09:05'));
    runReminders();
    runReminders();

    Mail::assertQueuedCount(1);
    Mail::assertQueued(CbtReminder::class, function (CbtReminder $mail) use ($application, $token) {
        expect($mail->kind)->toBe(CbtReminder::OPENING)
            ->and($mail->cbtLink)->toBe(route('cbt.welcome', $token))
            ->and($mail->hasTo($application->email))->toBeTrue();
        $mail->assertHasSubject('Reminder: your Computer-Based Test opens tomorrow')
            ->assertSeeInHtml('Thursday, 10 December 2026 at 9:00 am')
            ->assertSeeInHtml($application->application_number)
            ->assertSeeInHtml('Open my Computer-Based Test');

        return true;
    });

    $this->get(route('cbt.welcome', $token))->assertOk();
});

it('reminds candidates who have not started one hour before the last full-time start', function () {
    Mail::fake();
    $this->travelTo(Carbon::parse('2026-12-05 10:00'));
    $exam = reminderExam();
    [$application] = invitedCandidate($exam);

    $this->travelTo(Carbon::parse('2026-12-10 15:29'));
    runReminders();
    Mail::assertNothingQueued();

    $this->travelTo(Carbon::parse('2026-12-10 15:31'));
    runReminders();
    runReminders();

    Mail::assertQueuedCount(1);
    Mail::assertQueued(CbtReminder::class, function (CbtReminder $mail) {
        expect($mail->kind)->toBe(CbtReminder::CLOSING);
        $mail->assertHasSubject('Reminder: your Computer-Based Test closes soon')
            ->assertSeeInHtml('4:30 pm on Thursday, 10 December')
            ->assertSeeInHtml('5:00 pm');

        return true;
    });
});

it('tells candidates to start now when the window is shorter than the reminder lead time', function () {
    Mail::fake();
    $this->travelTo(Carbon::parse('2026-12-05 10:00'));
    $exam = reminderExam(['duration_minutes' => 60, 'available_until' => Carbon::parse('2026-12-10 10:00')]);
    invitedCandidate($exam);

    $this->travelTo(Carbon::parse('2026-12-10 09:02'));
    runReminders();

    Mail::assertQueued(CbtReminder::class, function (CbtReminder $mail) {
        expect($mail->kind)->toBe(CbtReminder::CLOSING);
        $mail->assertSeeInHtml('Please start now')->assertSeeInHtml('10:00 am on Thursday, 10 December');

        return true;
    });
});

it('does not remind candidates who started, finished, were moved on, or whose test is inactive', function () {
    Mail::fake();
    $this->travelTo(Carbon::parse('2026-12-10 08:00'));
    $exam = reminderExam();
    [$started, $startedToken] = invitedCandidate($exam);
    [$finished, $finishedToken] = invitedCandidate($exam);
    [$rejected] = invitedCandidate($exam);
    $rejected->moveTo(ApplicationStatus::Unsuccessful);

    $inactive = reminderExam(['is_active' => false]);
    invitedCandidate($inactive);

    $this->travelTo(Carbon::parse('2026-12-10 09:30'));
    startReminderTest($this, $startedToken, $started)->assertRedirect(route('cbt.test', $startedToken));
    startReminderTest($this, $finishedToken, $finished);
    $this->post(route('cbt.submit', $finishedToken));
    expect(ExamAttempt::findByToken($finishedToken)->status->value)->toBe('submitted');

    $this->travelTo(Carbon::parse('2026-12-10 15:45'));
    runReminders();

    Mail::assertNothingQueued();
});

it('skips the opening reminder for late invitations and the closing reminder for invitations under an hour old', function () {
    Mail::fake();
    $this->travelTo(Carbon::parse('2026-12-09 20:00'));
    $exam = reminderExam();
    invitedCandidate($exam);

    $this->travelTo(Carbon::parse('2026-12-09 21:00'));
    runReminders();
    Mail::assertNothingQueued();

    $this->travelTo(Carbon::parse('2026-12-10 15:40'));
    [$lateApplication] = invitedCandidate($exam);
    $this->travelTo(Carbon::parse('2026-12-10 16:00'));
    runReminders();

    Mail::assertQueuedCount(1);
    Mail::assertQueued(CbtReminder::class, fn (CbtReminder $mail) => ! $mail->hasTo($lateApplication->email));
});

it('reminds again when the test is rescheduled or the candidate is re-invited', function () {
    Mail::fake();
    $this->travelTo(Carbon::parse('2026-12-05 10:00'));
    $exam = reminderExam();
    [$application] = invitedCandidate($exam);

    $this->travelTo(Carbon::parse('2026-12-09 10:00'));
    runReminders();
    Mail::assertQueuedCount(1);

    $exam->update(['available_from' => Carbon::parse('2026-12-10 12:00'), 'available_until' => Carbon::parse('2026-12-10 18:00')]);
    runReminders();
    Mail::assertQueuedCount(1);

    $this->travelTo(Carbon::parse('2026-12-09 12:05'));
    runReminders();
    Mail::assertQueuedCount(2);

    $this->travelTo(Carbon::parse('2026-12-10 16:31'));
    runReminders();
    Mail::assertQueuedCount(3);

    $this->actingAs(User::factory()->create())->post(route('admin.applications.notify'), [
        'application_ids' => [$application->id], 'subject' => 'CBT', 'body' => 'New link', 'exam_id' => $exam->id,
    ]);
    $attempt = ExamAttempt::where('application_id', $application->id)->first();
    expect($attempt->closing_reminded_for)->toBeNull();

    $this->travelTo(Carbon::parse('2026-12-10 17:35'));
    runReminders();
    Mail::assertQueued(CbtReminder::class, 4);
});

it('points older invitations without a stored link back to the invitation email', function () {
    Mail::fake();
    $this->travelTo(Carbon::parse('2026-12-05 10:00'));
    $exam = reminderExam();
    invitedCandidate($exam);
    ExamAttempt::query()->update(['token_encrypted' => null]);

    $this->travelTo(Carbon::parse('2026-12-09 10:00'));
    runReminders();

    Mail::assertQueued(CbtReminder::class, function (CbtReminder $mail) {
        expect($mail->cbtLink)->toBeNull();
        $mail->assertSeeInHtml('in your invitation email');

        return true;
    });
});

it('keeps the CBT link encrypted at rest and out of serialised attempts', function () {
    $exam = reminderExam();
    [, $token] = invitedCandidate($exam);
    $attempt = ExamAttempt::findByToken($token);

    expect($attempt->getRawOriginal('token_encrypted'))->not->toContain($token)
        ->and($attempt->token_encrypted)->toBe($token)
        ->and($attempt->toArray())->not->toHaveKeys(['token_hash', 'token_encrypted', 'device_hash']);
});

it('schedules the reminder command', function () {
    $commands = collect(app(Schedule::class)->events())->map->command->implode(' ');

    expect($commands)->toContain('cbt:send-reminders');
});
