<?php

use App\Enums\AttemptStatus;
use App\Mail\ApplicantNotice;
use App\Mail\CbtReminder;
use App\Models\Application;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\User;
use App\Services\CbtService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

function checkCandidate(array $examAttributes = []): array
{
    $exam = Exam::factory()->create($examAttributes);
    Question::factory()->create(['exam_id' => $exam->id])->options()->createMany([
        ['body' => 'Right', 'is_correct' => true, 'position' => 0],
        ['body' => 'Wrong', 'is_correct' => false, 'position' => 1],
    ]);
    $application = Application::factory()->create(['vacancy_id' => $exam->vacancy_id]);

    return [$exam, $application, app(CbtService::class)->invite($exam, $application)];
}

it('lets an invited candidate check their computer before the test opens without starting the test', function () {
    [$exam, , $token] = checkCandidate([
        'available_from' => now()->addDays(3), 'available_until' => now()->addDays(3)->addHours(8),
        'require_camera' => true, 'monitor_noise' => true, 'block_second_screen' => true,
    ]);

    $this->get(route('cbt.welcome', $token))->assertOk()->assertSee('This test is not open yet')->assertSee(route('cbt.check', $token));
    $this->get(route('cbt.check', $token))->assertOk()
        ->assertSee('Check my computer')->assertSee('does not start your test or use any of your test time')
        ->assertSee('Browser and device')->assertSee('Internet connection')->assertSee('Full screen')
        ->assertSee('Camera and microphone')->assertSee('Your face on camera')->assertSee('Single screen')
        ->assertSee('system-check');
    $this->get(route('cbt.check.ping', $token))->assertOk()->assertJson(['ok' => true]);

    $attempt = ExamAttempt::findByToken($token);
    expect($attempt->status)->toBe(AttemptStatus::Invited)->and($attempt->started_at)->toBeNull()->and($attempt->snapshots()->count())->toBe(0);
});

it('shows only the checks a test needs', function () {
    [, , $token] = checkCandidate();

    $this->get(route('cbt.check', $token))->assertOk()
        ->assertSee('Browser and device')->assertSee('Full screen')
        ->assertDontSee('Camera and microphone')->assertDontSee('Your face on camera')->assertDontSee('Single screen');
});

it('sends candidates who have started or finished to their test instead of the check', function () {
    [$exam, $application, $token] = checkCandidate();
    $cbt = app(CbtService::class);
    $attempt = $cbt->start(ExamAttempt::findByToken($token), '127.0.0.1', str_repeat('a', 64));

    $this->get(route('cbt.check', $token))->assertRedirect(route('cbt.test', $token));
    $cbt->submit($attempt);
    $this->get(route('cbt.check', $token))->assertRedirect(route('cbt.finished', $token));
    $this->get(route('cbt.check', 'not-a-real-token'))->assertNotFound();
    $this->get(route('cbt.check.ping', 'not-a-real-token'))->assertNotFound();
});

it('puts the check link in the invitation and the day-before reminder', function () {
    Mail::fake();
    $this->travelTo(Carbon::parse('2026-12-05 10:00'));
    [$exam, $application] = checkCandidate(['available_from' => Carbon::parse('2026-12-10 09:00'), 'available_until' => Carbon::parse('2026-12-10 17:00'), 'require_camera' => true]);
    ExamAttempt::query()->delete();

    $this->actingAs(User::factory()->create())->post(route('admin.applications.notify'), [
        'application_ids' => [$application->id], 'subject' => 'CBT', 'body' => 'Invite', 'exam_id' => $exam->id,
    ]);
    Mail::assertQueued(ApplicantNotice::class, function (ApplicantNotice $mail) {
        $mail->assertSeeInHtml($mail->cbtLink.'/check')->assertSeeInHtml('Check my computer')->assertSeeInHtml('camera');

        return true;
    });

    $this->travelTo(Carbon::parse('2026-12-09 10:00'));
    $this->artisan('cbt:send-reminders');
    Mail::assertQueued(CbtReminder::class, function (CbtReminder $mail) {
        $mail->assertSeeInHtml($mail->cbtLink.'/check');

        return true;
    });
});
