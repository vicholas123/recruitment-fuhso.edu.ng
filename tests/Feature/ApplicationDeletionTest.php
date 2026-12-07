<?php

use App\Mail\ApplicantNotice;
use App\Models\Application;
use App\Models\ApplicationMessage;
use App\Models\AttemptRecording;
use App\Models\AttemptSnapshot;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use App\Services\CbtService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

function applicationWithFiles(array $attributes = []): Application
{
    $application = Application::factory()->create($attributes);
    $folder = 'applications/'.$application->id;
    $application->forceFill([
        'cv_path' => "{$folder}/cv/cv.pdf",
        'credentials_path' => "{$folder}/credentials/credentials.pdf",
        'photo_path' => "{$folder}/photos/photo.jpg",
    ])->save();

    foreach (['cv_path', 'credentials_path', 'photo_path'] as $column) {
        Storage::put($application->{$column}, 'file');
    }

    return $application;
}

it('lets a super administrator delete one applicant with their files, messages and test records', function () {
    Storage::fake();
    $application = applicationWithFiles();
    $other = applicationWithFiles(['vacancy_id' => $application->vacancy_id]);
    $admin = User::factory()->superAdmin()->create();

    $exam = Exam::factory()->create(['vacancy_id' => $application->vacancy_id]);
    app(CbtService::class)->invite($exam, $application);
    $attempt = ExamAttempt::where('application_id', $application->id)->first();
    $snapshot = AttemptSnapshot::create(['exam_attempt_id' => $attempt->id, 'kind' => 'periodic', 'path' => 'proctoring/1/1/photo.jpg', 'face_count' => 1, 'taken_at' => now()]);
    $recording = AttemptRecording::create(['exam_attempt_id' => $attempt->id, 'path' => 'proctoring/1/1/clip.webm', 'mime_type' => 'audio/webm', 'duration_seconds' => 8, 'recorded_at' => now()]);
    Storage::put($snapshot->path, 'jpg');
    Storage::put($recording->path, 'webm');
    $application->messages()->create(['sent_by' => $admin->id, 'subject' => 'CBT', 'body' => 'Invite', 'status_set' => $application->status, 'emailed_at' => now()]);
    $files = [$application->cv_path, $application->credentials_path, $application->photo_path, $snapshot->path, $recording->path];

    $this->actingAs($admin)->get(route('admin.applications.show', $application))->assertSee('Delete applicant?');

    $this->actingAs($admin)->delete(route('admin.applications.destroy', $application))
        ->assertRedirect(route('admin.applications.index', ['vacancy' => $application->vacancy_id]))
        ->assertSessionHas('success', "Application {$application->application_number} deleted.");

    expect(Application::find($application->id))->toBeNull()
        ->and(ExamAttempt::count())->toBe(0)
        ->and(AttemptSnapshot::count())->toBe(0)
        ->and(AttemptRecording::count())->toBe(0)
        ->and(ApplicationMessage::count())->toBe(0)
        ->and(Application::find($other->id))->not->toBeNull();

    foreach ($files as $file) {
        Storage::assertMissing($file);
    }
    Storage::assertExists($other->cv_path);
});

it('deletes only the selected applicants from the list', function () {
    Storage::fake();
    $admin = User::factory()->superAdmin()->create();
    [$first, $second, $kept] = [applicationWithFiles(), applicationWithFiles(), applicationWithFiles()];

    $this->actingAs($admin)->get(route('admin.applications.index'))
        ->assertSee('Delete selected')
        ->assertSee(route('admin.applications.destroy-many'));

    $this->actingAs($admin)->from(route('admin.applications.index'))
        ->delete(route('admin.applications.destroy-many'), ['application_ids' => [$first->id, $second->id]])
        ->assertRedirect(route('admin.applications.index'))
        ->assertSessionHas('success', '2 application(s) deleted.');

    expect(Application::pluck('id')->all())->toBe([$kept->id]);
    Storage::assertMissing($first->cv_path);
    Storage::assertMissing($second->photo_path);
    Storage::assertExists($kept->cv_path);
});

it('asks for a selection before deleting', function () {
    $admin = User::factory()->superAdmin()->create();
    Application::factory()->create();

    $this->actingAs($admin)->from(route('admin.applications.index'))
        ->delete(route('admin.applications.destroy-many'), ['application_ids' => []])
        ->assertSessionHasErrors(['application_ids' => 'Select at least one applicant to delete.']);

    expect(Application::count())->toBe(1);
});

it('does not let staff without the delete permission delete applicants', function () {
    $officer = User::factory()->withPermissions(['applications.view', 'applications.edit'])->create();
    $application = Application::factory()->create();

    $this->actingAs($officer)->get(route('admin.applications.index'))->assertOk()->assertDontSee('Delete selected');
    $this->actingAs($officer)->get(route('admin.applications.show', $application))->assertOk()->assertDontSee('Delete applicant?');
    $this->actingAs($officer)->delete(route('admin.applications.destroy', $application))->assertForbidden();
    $this->actingAs($officer)->delete(route('admin.applications.destroy-many'), ['application_ids' => [$application->id]])->assertForbidden();

    expect(Application::count())->toBe(1);
});

it('lets a deleted applicant apply again for the same vacancy', function () {
    Storage::fake();
    $admin = User::factory()->superAdmin()->create();
    $application = applicationWithFiles();

    $this->actingAs($admin)->delete(route('admin.applications.destroy', $application));

    $again = Application::factory()->create(['vacancy_id' => $application->vacancy_id, 'email' => $application->email]);

    expect($again->application_number)->not->toBe($application->application_number);
});

it('drops queued emails for an applicant who was deleted before they were sent', function () {
    Storage::fake();
    config(['queue.default' => 'database']);
    $admin = User::factory()->superAdmin()->create();
    $application = applicationWithFiles();

    Mail::to($application->email)->queue(new ApplicantNotice($application, 'Shortlisted', 'Body'));
    expect(DB::table('jobs')->count())->toBe(1);

    $this->actingAs($admin)->delete(route('admin.applications.destroy', $application));
    $this->artisan('queue:work', ['--once' => true, '--stop-when-empty' => true])->assertSuccessful();

    expect(DB::table('jobs')->count())->toBe(0)
        ->and(DB::table('failed_jobs')->count())->toBe(0);
});
