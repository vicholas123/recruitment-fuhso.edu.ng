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

function openVacancy(array $attributes = []): Vacancy
{
    return Vacancy::factory()->published()->create(['opens_at' => today()->subDay(), 'closes_at' => today()->addMonth(), ...$attributes]);
}

it('offers an example CSV with the expected columns and real open vacancy references', function () {
    $teaching = openVacancy(['reference' => 'FUHSO/REC/2026/001', 'department_choices' => ['Human Anatomy (Faculty of Basic Medical Sciences, College of Medicine)']]);
    openVacancy(['reference' => 'FUHSO/REC/2026/007']);
    $response = $this->actingAs(User::factory()->create())->get(route('admin.invitations.template'))->assertOk();
    $csv = $response->streamedContent();

    expect($csv)->toStartWith("\xEF\xBB\xBF".'title,surname,first_name,other_names,email,phone,vacancy_reference,department,test_id')
        ->toContain('Dr,Okafor,Chinedu,Emeka,chinedu.okafor@example.com,08031234567,FUHSO/REC/2026/001,"Human Anatomy",')
        ->toContain('funmi.adebayo@example.com,08059876543,FUHSO/REC/2026/007,,');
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
        ->toContain('Line 7: good@example.com is repeated for the same position (first on line 2)')
        ->toContain("Line 8: applied@example.com has already applied for {$vacancy->reference}");

    $send()->assertSessionHas('success', 'Invitation sent to 0 candidate(s).');
    expect(session('error'))->toContain("Line 2: good@example.com was already invited to apply for {$vacancy->reference} on");
    Mail::assertQueued(VacancyInvitation::class, 1);
});

it('refuses a default vacancy that is not open and a file without the required columns', function () {
    Mail::fake();
    $closed = Vacancy::factory()->published()->create(['opens_at' => today()->subMonth(), 'closes_at' => today()->subDay()]);
    $admin = User::factory()->create();

    $this->actingAs($admin)->post(route('admin.invitations.store'), [
        'type' => 'apply', 'vacancy_id' => $closed->id, 'subject' => 'Apply', 'body' => 'Body', 'file' => candidatesCsv("surname,first_name,email\nA,B,a@example.com\n"),
    ])->assertSessionHas('error', 'The default vacancy is not open for applications. Publish it and check its opening and closing dates first.');

    $this->actingAs($admin)->post(route('admin.invitations.store'), [
        'type' => 'apply', 'vacancy_id' => openVacancy()->id, 'subject' => 'Apply', 'body' => 'Body', 'file' => candidatesCsv("name,mail\nA,a@example.com\n"),
    ])->assertSessionHas('error', fn ($error) => str_contains($error, 'The file must have the columns from the example'));

    $this->actingAs($admin)->post(route('admin.invitations.store'), ['type' => 'cbt', 'subject' => 'CBT', 'body' => 'Body'])
        ->assertSessionHasErrors(['file' => 'Choose the CSV file with the candidates.'])->assertSessionDoesntHaveErrors('exam_id');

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

it('invites each person to the vacancy and department in their own row', function () {
    Mail::fake();
    $teaching = openVacancy(['reference' => 'FUHSO/REC/2026/001', 'department_choices' => [
        'Human Anatomy (Faculty of Basic Medical Sciences, College of Medicine)',
        'Nursing Science (Faculty of Nursing Sciences, College of Health Sciences)',
    ]]);
    $secretary = openVacancy(['reference' => 'FUHSO/REC/2026/007']);
    $closed = Vacancy::factory()->published()->create(['reference' => 'FUHSO/REC/2026/009', 'opens_at' => today()->subMonth(), 'closes_at' => today()->subDay()]);
    $csv = "title,surname,first_name,other_names,email,phone,vacancy_reference,department,test_id\n"
        ."Dr,Okafor,Chinedu,,chinedu@example.com,,fuhso/rec/2026/001,human anatomy,\n"
        ."Dr,Okafor,Chinedu,,chinedu@example.com,,FUHSO/REC/2026/007,,\n"
        ."Mrs,Bello,Aisha,,aisha@example.com,,FUHSO/REC/2026/001,\"Nursing Science (Faculty of Nursing Sciences, College of Health Sciences)\",\n"
        ."Mr,No,Department,,nodept@example.com,,FUHSO/REC/2026/001,,\n"
        ."Mr,Wrong,Department,,wrongdept@example.com,,FUHSO/REC/2026/001,Astronomy,\n"
        ."Mr,Bad,Reference,,badref@example.com,,FUHSO/REC/2026/999,,\n"
        ."Mr,Closed,Vacancy,,closed@example.com,,FUHSO/REC/2026/009,,\n"
        ."Mr,No,Vacancy,,novacancy@example.com,,,,\n";

    $this->actingAs(User::factory()->create())->post(route('admin.invitations.store'), [
        'type' => 'apply', 'subject' => 'Apply', 'body' => 'Please apply.', 'file' => candidatesCsv($csv),
    ])->assertSessionHas('success', 'Invitation sent to 4 candidate(s).');

    expect(session('error'))->toContain('4 row(s) not sent')
        ->toContain('Line 6: department "Astronomy" is not one of the departments for FUHSO/REC/2026/001')
        ->toContain('Line 7: vacancy reference FUHSO/REC/2026/999 does not exist')
        ->toContain('Line 8: vacancy FUHSO/REC/2026/009 is not open for applications')
        ->toContain('Line 9: no vacancy_reference, and no default vacancy was chosen');

    $invitations = CandidateInvitation::orderBy('id')->get();
    expect($invitations->map(fn ($invitation) => [$invitation->email, $invitation->vacancy_id, $invitation->department])->all())->toBe([
        ['chinedu@example.com', $teaching->id, 'Human Anatomy (Faculty of Basic Medical Sciences, College of Medicine)'],
        ['chinedu@example.com', $secretary->id, null],
        ['aisha@example.com', $teaching->id, 'Nursing Science (Faculty of Nursing Sciences, College of Health Sciences)'],
        ['nodept@example.com', $teaching->id, null],
    ]);

    $link = null;
    Mail::assertQueued(VacancyInvitation::class, function (VacancyInvitation $mail) use (&$link, $secretary) {
        if ($mail->invitation->vacancy_id === $secretary->id) {
            $mail->assertSeeInHtml('FUHSO/REC/2026/007');
        }
        if ($mail->hasTo('aisha@example.com')) {
            $link = $mail->applyLink;
        }

        return true;
    });
    auth()->logout();
    $this->get($link)->assertOk()->assertSee('<option value="Nursing Science (Faculty of Nursing Sciences, College of Health Sciences)" selected', false);
});

it('invites each person to the open test of their own vacancy, or the test_id given', function () {
    Mail::fake();
    $lecturer = openVacancy(['reference' => 'FUHSO/REC/2026/005', 'department_choices' => ['Human Anatomy (Faculty of Basic Medical Sciences, College of Medicine)']]);
    $lecturerTest = Exam::factory()->create(['vacancy_id' => $lecturer->id]);
    Exam::factory()->create(['vacancy_id' => $lecturer->id, 'available_from' => now()->subWeek(), 'available_until' => now()->subDay()]);
    $secretary = openVacancy(['reference' => 'FUHSO/REC/2026/007']);
    $secretaryMorning = Exam::factory()->create(['vacancy_id' => $secretary->id]);
    $secretaryAfternoon = Exam::factory()->create(['vacancy_id' => $secretary->id]);
    $noTest = openVacancy(['reference' => 'FUHSO/REC/2026/010']);
    $csv = "title,surname,first_name,other_names,email,phone,vacancy_reference,department,test_id\n"
        ."Dr,One,Lecturer,,lecturer@example.com,,FUHSO/REC/2026/005,Human Anatomy,\n"
        ."Mrs,Two,Secretary,,secretary@example.com,,FUHSO/REC/2026/007,,{$secretaryAfternoon->id}\n"
        ."Mrs,Three,Unclear,,unclear@example.com,,FUHSO/REC/2026/007,,\n"
        ."Mr,Four,Mismatch,,mismatch@example.com,,FUHSO/REC/2026/005,,{$secretaryMorning->id}\n"
        ."Mr,Five,Notest,,notest@example.com,,FUHSO/REC/2026/010,,\n"
        ."Mr,Six,Byid,,byid@example.com,,,,{$secretaryMorning->id}\n"
        ."Mr,Seven,Missing,,missing@example.com,,,,99999\n";

    $this->actingAs(User::factory()->create())->post(route('admin.invitations.store'), [
        'type' => 'cbt', 'subject' => 'CBT', 'body' => 'You are invited.', 'file' => candidatesCsv($csv),
    ])->assertSessionHas('success', 'Invitation sent to 3 candidate(s).');

    expect(session('error'))->toContain('4 row(s) not sent')
        ->toContain('Line 4: vacancy FUHSO/REC/2026/007 has 2 open tests; put the test ID in the test_id column')
        ->toContain("Line 5: test_id {$secretaryMorning->id} is for FUHSO/REC/2026/007, not FUHSO/REC/2026/005")
        ->toContain('Line 6: vacancy FUHSO/REC/2026/010 has no CBT test that is still open; create one first')
        ->toContain('Line 8: test_id 99999 does not exist');

    $lecturerApplication = Application::where('email', 'lecturer@example.com')->first();
    expect($lecturerApplication)->vacancy_id->toBe($lecturer->id)->department_applied->toBe('Human Anatomy (Faculty of Basic Medical Sciences, College of Medicine)')
        ->and(ExamAttempt::where('application_id', $lecturerApplication->id)->value('exam_id'))->toBe($lecturerTest->id)
        ->and(ExamAttempt::where('application_id', Application::where('email', 'secretary@example.com')->value('id'))->value('exam_id'))->toBe($secretaryAfternoon->id)
        ->and(ExamAttempt::where('application_id', Application::where('email', 'byid@example.com')->value('id'))->value('exam_id'))->toBe($secretaryMorning->id)
        ->and(Application::where('email', 'byid@example.com')->value('vacancy_id'))->toBe($secretary->id)
        ->and(Application::count())->toBe(3);

    $this->get(route('admin.invitations.index'))->assertOk()
        ->assertSee('FUHSO/REC/2026/005')->assertSee((string) $secretaryAfternoon->id)->assertSee('Human Anatomy');
});

it('uses the default vacancy or test for rows without their own', function () {
    Mail::fake();
    $vacancy = openVacancy();
    $exam = Exam::factory()->create();
    $admin = User::factory()->create();

    $this->actingAs($admin)->post(route('admin.invitations.store'), [
        'type' => 'apply', 'vacancy_id' => $vacancy->id, 'subject' => 'Apply', 'body' => 'Body', 'file' => candidatesCsv("surname,first_name,email\nA,B,a@example.com\n"),
    ])->assertSessionHas('success', 'Invitation sent to 1 candidate(s).');
    $this->actingAs($admin)->post(route('admin.invitations.store'), [
        'type' => 'cbt', 'exam_id' => $exam->id, 'subject' => 'CBT', 'body' => 'Body', 'file' => candidatesCsv("surname,first_name,email\nC,D,c@example.com\n"),
    ])->assertSessionHas('success', 'Invitation sent to 1 candidate(s).');

    expect(CandidateInvitation::where('email', 'a@example.com')->value('vacancy_id'))->toBe($vacancy->id)
        ->and(ExamAttempt::where('application_id', Application::where('email', 'c@example.com')->value('id'))->value('exam_id'))->toBe($exam->id);
});
