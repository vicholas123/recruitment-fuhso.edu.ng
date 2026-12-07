<?php

use App\Enums\ApplicationStatus;
use App\Mail\ApplicantNotice;
use App\Mail\VacancyInvitation;
use App\Models\Application;
use App\Models\CandidateInvitation;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use App\Models\Vacancy;
use App\Services\CbtService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

function candidatesCsv(string $contents): UploadedFile
{
    return UploadedFile::fake()->createWithContent('candidates.csv', $contents);
}

function openVacancy(): Vacancy
{
    return Vacancy::factory()->published()->create(['opens_at' => today()->subDay(), 'closes_at' => today()->addMonth()]);
}

it('offers an example CSV with the expected columns', function () {
    $response = $this->actingAs(User::factory()->create())->get(route('admin.invitations.template'))->assertOk();
    $csv = $response->streamedContent();

    expect($csv)->toStartWith("\xEF\xBB\xBF".'title,surname,first_name,other_names,email,phone')
        ->toContain('Dr,Okafor,Chinedu,Emeka,chinedu.okafor@example.com,08031234567');
});

it('invites people to apply with a prefilled form and links their application when they apply', function () {
    Mail::fake();
    Storage::fake();
    $vacancy = openVacancy();
    $admin = User::factory()->create();

    $this->actingAs($admin)->post(route('admin.invitations.store'), [
        'type' => 'apply', 'vacancy_id' => $vacancy->id, 'subject' => 'Invitation to apply', 'body' => 'Please apply.',
        'file' => candidatesCsv("\xEF\xBB\xBFtitle,surname,first_name,other_names,email,phone\nDr.,Okafor,Chinedu,Emeka,Chinedu.Okafor@Example.com,8031234567\nmrs,Adebayo,Funmi,,funmi@example.com,\n"),
    ])->assertRedirect(route('admin.invitations.index'))->assertSessionHas('success', 'Invitation sent to 2 candidate(s).')->assertSessionMissing('error');

    $invitation = CandidateInvitation::where('email', 'chinedu.okafor@example.com')->first();
    expect($invitation)->title->toBe('Dr')->phone->toBe('08031234567')->type->toBe('apply')->invited_by->toBe($admin->id)
        ->and(CandidateInvitation::where('email', 'funmi@example.com')->value('title'))->toBe('Mrs')
        ->and(Application::count())->toBe(0);

    $link = null;
    Mail::assertQueued(VacancyInvitation::class, 2);
    Mail::assertQueued(VacancyInvitation::class, function (VacancyInvitation $mail) use (&$link, $vacancy) {
        if (! $mail->hasTo('chinedu.okafor@example.com')) {
            return false;
        }
        $link = $mail->applyLink;
        $mail->assertSeeInHtml('Dear Dr Okafor')->assertSeeInHtml('Please apply.')->assertSeeInHtml($vacancy->reference)->assertSeeInHtml('Apply for this position');

        return true;
    });

    auth()->logout();
    $this->get($link)->assertOk()
        ->assertSee('value="Okafor"', false)->assertSee('value="Chinedu"', false)->assertSee('value="chinedu.okafor@example.com"', false)
        ->assertSee('value="08031234567"', false)->assertSee('name="invitation"', false);

    parse_str(parse_url($link, PHP_URL_QUERY), $query);
    $this->post(route('applications.store', $vacancy), [
        'invitation' => $query['invitation'], 'title' => 'Dr', 'surname' => 'Okafor', 'first_name' => 'Chinedu', 'email' => 'chinedu.okafor@example.com',
        'phone' => '08031234567', 'gender' => 'male', 'date_of_birth' => '1985-01-01', 'nationality' => 'Nigerian', 'state_of_origin' => 'Benue',
        'lga' => 'Otukpo', 'address' => 'Otukpo', 'highest_qualification' => 'Ph.D.', 'discipline' => 'Medicine', 'institution' => 'UNN',
        'graduation_year' => 2010, 'years_of_experience' => 10, 'declaration' => '1',
        'cv' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
        'credentials' => UploadedFile::fake()->create('credentials.pdf', 100, 'application/pdf'),
        'photo' => UploadedFile::fake()->image('photo.jpg'),
    ])->assertRedirect();

    $application = Application::where('email', 'chinedu.okafor@example.com')->first();
    expect($application->source)->toBe('applied')->and($invitation->fresh()->application_id)->toBe($application->id);

    $this->actingAs($admin)->get(route('admin.invitations.index'))->assertSee($application->application_number)->assertSee('Not applied yet');
});

it('ignores an invitation link for another vacancy or with a wrong token', function () {
    $vacancy = openVacancy();
    $other = openVacancy();
    CandidateInvitation::factory()->create(['vacancy_id' => $vacancy->id, 'surname' => 'Okafor', 'token_hash' => ExamAttempt::hashToken('right-token')]);

    $this->get(route('applications.create', [$other, 'invitation' => 'right-token']))->assertOk()->assertDontSee('value="Okafor"', false);
    $this->get(route('applications.create', [$vacancy, 'invitation' => 'wrong-token']))->assertOk()->assertDontSee('value="Okafor"', false);
    $this->get(route('applications.create', [$vacancy, 'invitation' => 'right-token']))->assertOk()->assertSee('value="Okafor"', false);
});

it('reports bad rows, sends the good ones, and does not invite the same person twice', function () {
    Mail::fake();
    $vacancy = openVacancy();
    Application::factory()->create(['vacancy_id' => $vacancy->id, 'email' => 'applied@example.com']);
    $csv = "title,surname,first_name,other_names,email,phone\n"
        ."Dr,Good,One,,good@example.com,08031234567\n"
        .",Missing,,,missing@example.com,\n"
        ."Dr,Bad,Email,,not-an-email,\n"
        ."Chief,Odd,Title,,odd@example.com,\n"
        ."Dr,Bad,Phone,,phone@example.com,12ab\n"
        ."Dr,Good,Again,,GOOD@example.com,\n"
        ."Dr,Already,Applied,,applied@example.com,\n"
        ."\n";
    $send = fn () => $this->actingAs(User::factory()->create())->post(route('admin.invitations.store'), [
        'type' => 'apply', 'vacancy_id' => $vacancy->id, 'subject' => 'Apply', 'body' => 'Please apply.', 'file' => candidatesCsv($csv),
    ]);

    $send()->assertSessionHas('success', 'Invitation sent to 1 candidate(s).');
    $error = session('error');
    expect($error)->toContain('6 row(s) not sent')
        ->toContain('Line 3: surname and first name are required')
        ->toContain('Line 4: "not-an-email" is not a valid email address')
        ->toContain('Line 5: title "Chief" is not one of')
        ->toContain('Line 6: phone "12ab" is not a valid phone number')
        ->toContain('Line 7: good@example.com is repeated (first on line 2)')
        ->toContain('Line 8: applied@example.com has already applied');

    $send()->assertSessionHas('success', 'Invitation sent to 0 candidate(s).');
    expect(session('error'))->toContain('Line 2: good@example.com was already invited to apply on');
    Mail::assertQueued(VacancyInvitation::class, 1);
});

it('refuses a vacancy that is not open and a file without the required columns', function () {
    Mail::fake();
    $closed = Vacancy::factory()->published()->create(['opens_at' => today()->subMonth(), 'closes_at' => today()->subDay()]);
    $admin = User::factory()->create();

    $this->actingAs($admin)->post(route('admin.invitations.store'), [
        'type' => 'apply', 'vacancy_id' => $closed->id, 'subject' => 'Apply', 'body' => 'Body', 'file' => candidatesCsv("surname,first_name,email\nA,B,a@example.com\n"),
    ])->assertSessionHas('error', 'That vacancy is not open for applications. Publish it and check its opening and closing dates first.');

    $this->actingAs($admin)->post(route('admin.invitations.store'), [
        'type' => 'apply', 'vacancy_id' => openVacancy()->id, 'subject' => 'Apply', 'body' => 'Body', 'file' => candidatesCsv("name,mail\nA,a@example.com\n"),
    ])->assertSessionHas('error', fn ($error) => str_contains($error, 'The file must have the columns from the example'));

    $this->actingAs($admin)->post(route('admin.invitations.store'), ['type' => 'cbt', 'subject' => 'CBT', 'body' => 'Body'])
        ->assertSessionHasErrors(['exam_id' => 'Choose the CBT test to invite candidates to.', 'file']);

    Mail::assertNothingQueued();
    expect(CandidateInvitation::count())->toBe(0);
});

it('invites people straight to a CBT test as invited candidates who can sit the test and check their status', function () {
    Mail::fake();
    $exam = Exam::factory()->create();
    $existing = Application::factory()->create(['vacancy_id' => $exam->vacancy_id, 'email' => 'existing@example.com']);
    $admin = User::factory()->create();

    $this->actingAs($admin)->post(route('admin.invitations.store'), [
        'type' => 'cbt', 'exam_id' => $exam->id, 'subject' => 'Invitation to Computer-Based Test', 'body' => 'You are invited.',
        'file' => candidatesCsv("title,surname,first_name,other_names,email,phone\nMr,Ochai,Samuel,Ojonugwa,samuel@example.com,07061112233\nDr,Existing,Person,,existing@example.com,\n"),
    ])->assertSessionHas('success', 'Invitation sent to 2 candidate(s).')->assertSessionMissing('error');

    $invited = Application::where('email', 'samuel@example.com')->first();
    expect($invited)->source->toBe('invited')->status->toBe(ApplicationStatus::CbtInvited)->vacancy_id->toBe($exam->vacancy_id)
        ->phone->toBe('07061112233')->cv_path->toBeNull()
        ->and($invited->application_number)->toStartWith('FUHSO-REC-')
        ->and(Application::count())->toBe(2)
        ->and($existing->fresh()->status)->toBe(ApplicationStatus::CbtInvited)
        ->and($existing->fresh()->source)->toBe('applied')
        ->and(CandidateInvitation::where('type', 'cbt')->pluck('application_id')->sort()->values()->all())->toBe(collect([$existing->id, $invited->id])->sort()->values()->all());

    $link = null;
    Mail::assertQueued(ApplicantNotice::class, 2);
    Mail::assertQueued(ApplicantNotice::class, function (ApplicantNotice $mail) use (&$link, $invited) {
        if (! $mail->hasTo('samuel@example.com')) {
            return false;
        }
        $link = $mail->cbtLink;
        $mail->assertSeeInHtml('You are invited.')->assertSeeInHtml($invited->application_number)->assertSeeInHtml('Your test');

        return true;
    });

    $this->actingAs($admin)->get(route('admin.applications.show', $invited))->assertOk()->assertSee('added by invitation')->assertDontSee('Curriculum Vitae');
    $this->get(route('admin.applications.index'))->assertOk()->assertSee('Invited');
    $this->get(route('admin.applications.export'))->assertOk();
    $this->get(route('admin.applications.document', [$invited, 'cv']))->assertNotFound();
    auth()->logout();

    $this->get($link)->assertOk();
    $this->post(route('cbt.start', basename(parse_url($link, PHP_URL_PATH))), ['application_number' => $invited->application_number, 'confirm' => '1'])
        ->assertRedirect(route('cbt.test', basename(parse_url($link, PHP_URL_PATH))));

    $this->post(route('status.lookup'), ['application_number' => $invited->application_number, 'email' => 'samuel@example.com']);
    $this->get(route('status.show'))->assertOk()->assertSee('Invited on')->assertSee('Invitation to Computer-Based Test');
});

it('skips candidates who have already started the test', function () {
    Mail::fake();
    $exam = Exam::factory()->create();
    $application = Application::factory()->create(['vacancy_id' => $exam->vacancy_id, 'email' => 'started@example.com']);
    $cbt = app(CbtService::class);
    $cbt->start(ExamAttempt::findByToken($cbt->invite($exam, $application)), '127.0.0.1', str_repeat('a', 64));

    $this->actingAs(User::factory()->create())->post(route('admin.invitations.store'), [
        'type' => 'cbt', 'exam_id' => $exam->id, 'subject' => 'CBT', 'body' => 'Body', 'file' => candidatesCsv("surname,first_name,email\nStarted,Person,started@example.com\n"),
    ])->assertSessionHas('success', 'Invitation sent to 0 candidate(s).');

    expect(session('error'))->toContain('started@example.com (This candidate has already started the test.)')
        ->and(CandidateInvitation::count())->toBe(0);
    Mail::assertNothingQueued();
});
