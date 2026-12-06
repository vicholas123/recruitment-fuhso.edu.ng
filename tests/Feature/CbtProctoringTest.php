<?php

use App\Models\Application;
use App\Models\AttemptRecording;
use App\Models\AttemptSnapshot;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\User;
use App\Services\CbtService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

function proctoredAttempt(TestCase $test, array $examAttributes = ['require_camera' => true, 'monitor_noise' => true, 'block_second_screen' => true]): array
{
    $exam = Exam::factory()->create($examAttributes);
    $question = Question::factory()->create(['exam_id' => $exam->id]);
    $question->options()->createMany([
        ['body' => 'Right', 'is_correct' => true, 'position' => 0],
        ['body' => 'Wrong', 'is_correct' => false, 'position' => 1],
    ]);
    $application = Application::factory()->create(['vacancy_id' => $exam->vacancy_id]);
    $token = app(CbtService::class)->invite($exam, $application);

    return [$exam, $application, $token];
}

function completeRoomScan(TestCase $test, string $token): void
{
    foreach (array_keys(AttemptSnapshot::ROOM_SCAN_STEPS) as $step) {
        $test->post(route('cbt.room-scan', $token), ['step' => $step, 'image' => UploadedFile::fake()->image('scan.jpg', 640, 480)])->assertOk();
    }
}

function startProctored(TestCase $test, string $token, Application $application): void
{
    if (ExamAttempt::findByToken($token)->exam->require_camera) {
        completeRoomScan($test, $token);
    }

    $response = $test->post(route('cbt.start', $token), [
        'application_number' => $application->application_number,
        'confirm' => '1',
        'proctoring_consent' => '1',
    ]);
    $attempt = ExamAttempt::findByToken($token);
    $test->withCredentials()->withCookie('cbt_device_'.$attempt->id, $response->getCookie('cbt_device_'.$attempt->id)->getValue());
}

it('explains the monitoring and requires agreement before a proctored test starts', function () {
    Storage::fake();
    [$exam, $application, $token] = proctoredAttempt($this);

    $this->get(route('cbt.welcome', $token))->assertOk()
        ->assertSee('This test is monitored')
        ->assertSee('Sound is not recorded unless talking is detected')
        ->assertSee('Room scan')
        ->assertSee('Both ears (no earpiece)')
        ->assertSee('photos and audio clips are deleted automatically 90 days', false)
        ->assertSee('name="proctoring_consent"', false);

    $this->post(route('cbt.start', $token), ['application_number' => $application->application_number, 'confirm' => '1'])
        ->assertSessionHasErrors('proctoring_consent');
    expect(ExamAttempt::sole()->status->value)->toBe('invited');

    startProctored($this, $token, $application);
    $attempt = ExamAttempt::sole();
    expect($attempt->status->value)->toBe('in_progress')->and($attempt->proctoring_consented_at)->not->toBeNull();

    $this->get(route('cbt.test', $token))->assertOk()
        ->assertSee('data-proctoring="1"', false)
        ->assertSee('data-camera-box', false);
});

it('does not ask for consent on a test without monitoring', function () {
    [$exam, $application, $token] = proctoredAttempt($this, []);

    $this->get(route('cbt.welcome', $token))->assertDontSee('This test is monitored');
    $this->post(route('cbt.start', $token), ['application_number' => $application->application_number, 'confirm' => '1'])
        ->assertRedirect(route('cbt.test', $token));
});

it('stores photos privately and flags missing or extra faces', function () {
    Storage::fake();
    [$exam, $application, $token] = proctoredAttempt($this);
    startProctored($this, $token, $application);

    $this->post(route('cbt.snapshot', $token), ['image' => UploadedFile::fake()->image('snapshot.jpg', 320, 240), 'face_count' => 0])
        ->assertOk()->assertJson(['saved' => true]);
    $this->post(route('cbt.snapshot', $token), ['image' => UploadedFile::fake()->image('snapshot.jpg', 320, 240), 'face_count' => 1])
        ->assertStatus(429);

    $this->travel(31)->seconds();
    $this->post(route('cbt.snapshot', $token), ['image' => UploadedFile::fake()->image('snapshot.jpg', 320, 240), 'face_count' => 2])->assertOk();

    $snapshots = AttemptSnapshot::where('kind', 'periodic')->orderBy('id')->get();
    expect($snapshots)->toHaveCount(2)
        ->and($snapshots[0]->flag())->toBe('No face visible')
        ->and($snapshots[1]->flag())->toBe('More than one face');
    Storage::assertExists($snapshots->pluck('path')->all());
    expect($snapshots[0]->path)->toStartWith('proctoring/'.$exam->id.'/');
});

it('refuses photos and events from another device, after submission, or when monitoring is off', function () {
    Storage::fake();
    [$exam, $application, $token] = proctoredAttempt($this);
    startProctored($this, $token, $application);
    $image = fn () => UploadedFile::fake()->image('snapshot.jpg', 320, 240);

    $cookies = $this->defaultCookies;
    $this->defaultCookies = [];
    $this->post(route('cbt.snapshot', $token), ['image' => $image()])->assertForbidden();
    $this->post(route('cbt.event', $token), ['type' => 'noise'])->assertForbidden();
    $this->defaultCookies = $cookies;

    $this->post(route('cbt.submit', $token));
    $this->post(route('cbt.snapshot', $token), ['image' => $image()])->assertStatus(409);

    [$plainExam, $plainApplication, $plainToken] = proctoredAttempt($this, []);
    startProctored($this, $plainToken, $plainApplication);
    $this->post(route('cbt.snapshot', $plainToken), ['image' => $image()])->assertNotFound();
    $this->post(route('cbt.event', $plainToken), ['type' => 'noise'])->assertNotFound();

    expect(AttemptSnapshot::where('kind', 'periodic')->count())->toBe(0);
});

it('records proctoring events once per type within ten seconds and rejects unknown types', function () {
    Storage::fake();
    [$exam, $application, $token] = proctoredAttempt($this);
    startProctored($this, $token, $application);

    $this->post(route('cbt.event', $token), ['type' => 'noise', 'detail' => 'level 0.12'])->assertJson(['saved' => true]);
    $this->post(route('cbt.event', $token), ['type' => 'noise'])->assertJson(['saved' => false]);
    $this->post(route('cbt.event', $token), ['type' => 'second_screen'])->assertJson(['saved' => true]);
    $this->postJson(route('cbt.event', $token), ['type' => 'opened_google'])->assertUnprocessable();

    $this->travel(11)->seconds();
    $this->post(route('cbt.event', $token), ['type' => 'noise'])->assertJson(['saved' => true]);

    expect(ExamAttempt::sole()->events()->pluck('type')->all())->toBe(['noise', 'second_screen', 'noise']);
});

it('shows monitoring flags to admins only and deletes photos after the retention period', function () {
    Storage::fake();
    [$exam, $application, $token] = proctoredAttempt($this);
    startProctored($this, $token, $application);
    $this->post(route('cbt.snapshot', $token), ['image' => UploadedFile::fake()->image('snapshot.jpg', 320, 240), 'face_count' => 0]);
    $this->post(route('cbt.event', $token), ['type' => 'camera_lost']);
    $attempt = ExamAttempt::sole();
    $snapshot = AttemptSnapshot::where('kind', 'periodic')->sole();

    $this->get(route('admin.snapshots.show', $snapshot))->assertRedirect(route('admin.login'));

    $admin = User::factory()->create();
    $this->actingAs($admin)->get(route('admin.exams.results', $exam))->assertSee('2 flag(s)');
    $this->actingAs($admin)->get(route('admin.attempts.proctoring', $attempt))->assertOk()
        ->assertSee('No face visible')
        ->assertSee('Camera stopped or was blocked');
    $this->actingAs($admin)->get(route('admin.snapshots.show', $snapshot))->assertOk();

    $this->travel(89)->days();
    $this->artisan('cbt:purge-snapshots')->assertSuccessful();
    expect(AttemptSnapshot::count())->toBe(5);

    $this->travel(2)->days();
    $this->artisan('cbt:purge-snapshots')->expectsOutputToContain('5 proctoring photo(s)')->assertSuccessful();
    expect(AttemptSnapshot::count())->toBe(0);
    Storage::assertMissing($snapshot->path);
});

it('saves the monitoring switches on a test', function () {
    $exam = Exam::factory()->create();

    $this->actingAs(User::factory()->create())->put(route('admin.exams.update', $exam), [
        'vacancy_id' => $exam->vacancy_id,
        'title' => $exam->title,
        'duration_minutes' => 30,
        'pass_mark' => 50,
        'available_from' => now()->format('Y-m-d\TH:i'),
        'available_until' => now()->addDay()->format('Y-m-d\TH:i'),
        'is_active' => '1',
        'require_camera' => '1',
        'block_second_screen' => '1',
    ])->assertSessionHasNoErrors();

    $exam->refresh();
    expect($exam->require_camera)->toBeTrue()
        ->and($exam->monitor_noise)->toBeFalse()
        ->and($exam->block_second_screen)->toBeTrue()
        ->and($exam->isProctored())->toBeTrue();
});

it('requires the room scan, taken before the timer starts, when the camera is required', function () {
    Storage::fake();
    [$exam, $application, $token] = proctoredAttempt($this);

    $this->post(route('cbt.room-scan', $token), ['step' => 'left', 'image' => UploadedFile::fake()->image('scan.jpg', 640, 480)])
        ->assertJson(['saved' => true, 'complete' => false]);
    $this->post(route('cbt.room-scan', $token), ['step' => 'left', 'image' => UploadedFile::fake()->image('again.jpg', 640, 480)]);
    $this->postJson(route('cbt.room-scan', $token), ['step' => 'kitchen', 'image' => UploadedFile::fake()->image('scan.jpg')])->assertUnprocessable();

    $this->post(route('cbt.start', $token), ['application_number' => $application->application_number, 'confirm' => '1', 'proctoring_consent' => '1'])
        ->assertSessionHasErrors('application_number');
    expect(ExamAttempt::sole()->status->value)->toBe('invited')
        ->and(AttemptSnapshot::where('label', 'left')->count())->toBe(1);

    completeRoomScan($this, $token);
    expect(ExamAttempt::sole()->hasCompletedRoomScan())->toBeTrue();

    startProctored($this, $token, $application);
    expect(ExamAttempt::sole()->status->value)->toBe('in_progress');

    $this->post(route('cbt.room-scan', $token), ['step' => 'left', 'image' => UploadedFile::fake()->image('late.jpg')])->assertStatus(409);

    $this->actingAs(User::factory()->create())->get(route('admin.attempts.proctoring', ExamAttempt::sole()))
        ->assertSee('Room scan')->assertSee('Both ears (no earpiece)');
});

it('flags photos where the candidate is looking away', function () {
    Storage::fake();
    [$exam, $application, $token] = proctoredAttempt($this);
    startProctored($this, $token, $application);

    $this->post(route('cbt.snapshot', $token), ['image' => UploadedFile::fake()->image('snapshot.jpg', 320, 240), 'face_count' => 1, 'looking_away' => '1'])->assertOk();

    $snapshot = AttemptSnapshot::where('kind', 'periodic')->sole();
    expect($snapshot->looking_away)->toBeTrue()->and($snapshot->flag())->toBe('Looking away');
    $this->actingAs(User::factory()->create())->get(route('admin.exams.results', $exam))->assertSee('1 flag(s)');
});

it('keeps short audio clips when talking is detected, with limits, for admins only', function () {
    Storage::fake();
    [$exam, $application, $token] = proctoredAttempt($this);
    startProctored($this, $token, $application);
    $clip = fn () => UploadedFile::fake()->create('clip.webm', 40, 'audio/webm');

    $this->post(route('cbt.event', $token), ['type' => 'speech']);
    $this->post(route('cbt.recording', $token), ['audio' => $clip(), 'duration' => 8])->assertOk()->assertJson(['saved' => true]);
    $this->post(route('cbt.recording', $token), ['audio' => $clip(), 'duration' => 8])->assertStatus(429);
    $this->postJson(route('cbt.recording', $token), ['audio' => UploadedFile::fake()->create('clip.exe', 40, 'application/x-msdownload'), 'duration' => 8])->assertUnprocessable();

    $recording = AttemptRecording::sole();
    Storage::assertExists($recording->path);
    $this->get(route('admin.recordings.show', $recording))->assertRedirect(route('admin.login'));

    $admin = User::factory()->create();
    $this->actingAs($admin)->get(route('admin.attempts.proctoring', ExamAttempt::sole()))->assertSee('Talking detected')->assertSee('<audio', false);
    $this->actingAs($admin)->get(route('admin.recordings.show', $recording))->assertOk();

    $this->travel(91)->days();
    $this->artisan('cbt:purge-snapshots')->expectsOutputToContain('1 audio clip(s)')->assertSuccessful();
    Storage::assertMissing($recording->path);
});

it('does not accept audio clips when noise monitoring is off', function () {
    Storage::fake();
    [$exam, $application, $token] = proctoredAttempt($this, ['require_camera' => true]);
    startProctored($this, $token, $application);

    $this->post(route('cbt.recording', $token), ['audio' => UploadedFile::fake()->create('clip.webm', 40, 'audio/webm'), 'duration' => 8])->assertNotFound();
});
