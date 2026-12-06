<?php

use App\Mail\ApplicationReceived;
use App\Models\Application;
use App\Models\Vacancy;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

function applicationPayload(array $overrides = []): array
{
    return [
        'title' => 'Dr',
        'surname' => 'Okpe',
        'first_name' => 'Ada',
        'email' => 'Ada.Okpe@example.com',
        'phone' => '08031234567',
        'gender' => 'female',
        'date_of_birth' => '1988-02-10',
        'nationality' => 'Nigerian',
        'state_of_origin' => 'Benue',
        'lga' => 'Otukpo',
        'address' => '12 Hospital Road, Otukpo',
        'highest_qualification' => 'Ph.D.',
        'discipline' => 'Nursing Science',
        'institution' => 'University of Ibadan',
        'graduation_year' => 2015,
        'years_of_experience' => 8,
        'cv' => UploadedFile::fake()->create('cv.pdf', 200, 'application/pdf'),
        'credentials' => UploadedFile::fake()->create('credentials.pdf', 400, 'application/pdf'),
        'photo' => UploadedFile::fake()->image('photo.jpg'),
        'declaration' => '1',
        ...$overrides,
    ];
}

it('lists only open published vacancies on the home page', function () {
    $open = Vacancy::factory()->published()->create(['title' => 'Lecturer II Nursing']);
    $draft = Vacancy::factory()->create(['title' => 'Draft Registrar']);
    $expired = Vacancy::factory()->published()->create(['title' => 'Expired Post', 'closes_at' => today()->subDay()]);
    $future = Vacancy::factory()->published()->create(['title' => 'Future Post', 'opens_at' => today()->addDays(2)]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee($open->title)
        ->assertDontSee($draft->title)
        ->assertDontSee($expired->title)
        ->assertDontSee($future->title);
});

it('searches vacancies by keyword and category', function () {
    Vacancy::factory()->published()->create(['title' => 'Senior Lecturer Anatomy', 'category' => 'academic']);
    Vacancy::factory()->published()->create(['title' => 'Assistant Registrar', 'category' => 'senior_non_teaching']);

    $this->get(route('home', ['q' => 'anatomy']))->assertSee('Senior Lecturer Anatomy')->assertDontSee('Assistant Registrar');
    $this->get(route('home', ['category' => 'senior_non_teaching']))->assertSee('Assistant Registrar')->assertDontSee('Senior Lecturer Anatomy');
});

it('hides draft vacancies from the public', function () {
    $this->get(route('vacancies.show', Vacancy::factory()->create()))->assertNotFound();
});

it('accepts an application, stores documents privately and emails the applicant', function () {
    Storage::fake();
    Mail::fake();
    $vacancy = Vacancy::factory()->published()->create();

    $response = $this->post(route('applications.store', $vacancy), applicationPayload());

    $application = Application::sole();
    $response->assertRedirect();
    expect($application->email)->toBe('ada.okpe@example.com')
        ->and($application->application_number)->toStartWith('FUHSO-REC-')
        ->and($application->status->value)->toBe('submitted');
    Storage::assertExists([$application->cv_path, $application->credentials_path, $application->photo_path]);
    Mail::assertQueued(ApplicationReceived::class, fn ($mail) => $mail->hasTo('ada.okpe@example.com'));

    $this->get($response->headers->get('Location'))->assertOk()->assertSee($application->application_number);
});

it('refuses a second application with the same email for the same vacancy', function () {
    Storage::fake();
    Mail::fake();
    $vacancy = Vacancy::factory()->published()->create();
    $this->post(route('applications.store', $vacancy), applicationPayload());

    $this->post(route('applications.store', $vacancy), applicationPayload(['email' => 'ada.okpe@example.com']))
        ->assertSessionHasErrors('email');

    expect(Application::count())->toBe(1);
});

it('refuses applications to a closed vacancy', function () {
    Storage::fake();
    $vacancy = Vacancy::factory()->closed()->create();

    $this->post(route('applications.store', $vacancy), applicationPayload())->assertForbidden();
    $this->get(route('applications.create', $vacancy))->assertRedirect(route('vacancies.show', $vacancy));
});

it('rejects non-PDF documents', function () {
    Storage::fake();
    $vacancy = Vacancy::factory()->published()->create();

    $this->post(route('applications.store', $vacancy), applicationPayload(['cv' => UploadedFile::fake()->create('cv.docx', 100)]))
        ->assertSessionHasErrors('cv');
});

it('shows application status only with the right number and email', function () {
    $application = Application::factory()->create(['email' => 'ade@example.com']);
    $application->messages()->create(['subject' => 'Shortlisted for interview', 'body' => 'Congratulations']);

    $this->post(route('status.lookup'), ['application_number' => $application->application_number, 'email' => 'wrong@example.com'])
        ->assertSessionHasErrors('application_number');

    $this->post(route('status.lookup'), ['application_number' => strtolower($application->application_number), 'email' => 'ADE@example.com'])
        ->assertRedirect(route('status.show'));

    $this->get(route('status.show'))->assertSee('Submitted')->assertSee('Shortlisted for interview');
});

it('makes applicants to a multi-department vacancy choose one of its departments', function () {
    Storage::fake();
    Mail::fake();
    $vacancy = Vacancy::factory()->published()->create(['department_choices' => ['Human Anatomy', 'Nursing Sciences']]);

    $this->get(route('applications.create', $vacancy))->assertSee('Department you are applying to')->assertSee('Human Anatomy');

    $this->post(route('applications.store', $vacancy), applicationPayload())->assertSessionHasErrors('department_applied');
    $this->post(route('applications.store', $vacancy), applicationPayload(['department_applied' => 'Astronomy']))->assertSessionHasErrors('department_applied');
    $this->post(route('applications.store', $vacancy), applicationPayload(['department_applied' => 'Nursing Sciences']))->assertRedirect();

    expect(Application::sole()->department_applied)->toBe('Nursing Sciences');
});

it('does not accept a department for a single-department vacancy', function () {
    Storage::fake();
    $vacancy = Vacancy::factory()->published()->create();

    $this->post(route('applications.store', $vacancy), applicationPayload(['department_applied' => 'Human Anatomy']))
        ->assertSessionHasErrors('department_applied');
});
