<?php

use App\Models\Application;
use App\Models\Department;
use App\Models\Exam;
use App\Models\User;
use App\Models\Vacancy;
use Database\Seeders\StaffAdvertOctober2025Seeder;

it('requires staff sign in for the admin area', function () {
    $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
});

it('signs in active staff and refuses deactivated accounts', function () {
    $active = User::factory()->create(['email' => 'hr@fuhso.edu.ng']);
    User::factory()->create(['email' => 'old@fuhso.edu.ng', 'is_active' => false]);

    $this->post(route('admin.login'), ['email' => 'old@fuhso.edu.ng', 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->post(route('admin.login'), ['email' => 'hr@fuhso.edu.ng', 'password' => 'password'])->assertRedirect(route('admin.dashboard'));
    $this->assertAuthenticatedAs($active);
});

it('creates a vacancy as draft, then publishes it to the public portal', function () {
    $admin = User::factory()->create();
    $department = Department::factory()->create();

    $this->actingAs($admin)->post(route('admin.vacancies.store'), [
        'title' => 'Lecturer II',
        'department_id' => $department->id,
        'category' => 'academic',
        'employment_type' => 'permanent',
        'positions' => 2,
        'summary' => 'Teach undergraduate nursing courses.',
        'description' => 'Full description.',
        'requirements' => 'M.Sc. Nursing.',
        'opens_at' => today()->toDateString(),
        'closes_at' => today()->addWeeks(3)->toDateString(),
    ])->assertRedirect();

    $vacancy = Vacancy::sole();
    expect($vacancy->status->value)->toBe('draft')
        ->and($vacancy->reference)->toBe('FUHSO/REC/'.now()->year.'/001');
    $this->get(route('home'))->assertDontSee('Lecturer II');

    $this->actingAs($admin)->post(route('admin.vacancies.publish', $vacancy))->assertSessionHas('success');
    $this->get(route('home'))->assertSee('Lecturer II');

    $this->actingAs($admin)->post(route('admin.vacancies.close', $vacancy));
    $this->get(route('home'))->assertDontSee('Lecturer II');
});

it('will not publish a vacancy whose closing date has passed', function () {
    $vacancy = Vacancy::factory()->create(['opens_at' => today()->subWeeks(3), 'closes_at' => today()->subDay()]);

    $this->actingAs(User::factory()->create())->post(route('admin.vacancies.publish', $vacancy))->assertSessionHas('error');

    expect($vacancy->fresh()->status->value)->toBe('draft');
});

it('lets only super administrators manage staff accounts', function () {
    $this->actingAs(User::factory()->create())->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.users.index'))->assertOk();
});

it('renders every admin page', function () {
    $admin = User::factory()->superAdmin()->create();
    $vacancy = Vacancy::factory()->published()->create();
    $application = Application::factory()->create(['vacancy_id' => $vacancy->id]);
    $exam = Exam::factory()->create(['vacancy_id' => $vacancy->id]);

    foreach ([
        route('admin.dashboard'), route('admin.vacancies.index'), route('admin.vacancies.create'),
        route('admin.vacancies.show', $vacancy), route('admin.vacancies.edit', $vacancy),
        route('admin.applications.index'), route('admin.applications.index', ['vacancy' => $vacancy->id]),
        route('admin.applications.show', $application), route('admin.exams.index'), route('admin.exams.create'),
        route('admin.exams.show', $exam), route('admin.exams.edit', $exam), route('admin.exams.results', $exam),
        route('admin.departments.index'), route('admin.departments.create'), route('admin.users.index'),
        route('admin.users.create'), route('admin.password.edit'),
    ] as $url) {
        $this->actingAs($admin)->get($url)->assertOk();
    }
});

it('refuses an active test whose window closes too soon and warns when a window has ended', function () {
    $admin = User::factory()->create();
    $exam = Exam::factory()->create(['duration_minutes' => 30]);
    $payload = [
        'vacancy_id' => $exam->vacancy_id,
        'title' => $exam->title,
        'duration_minutes' => 30,
        'pass_mark' => 50,
        'available_from' => now()->subHour()->format('Y-m-d\\TH:i'),
        'is_active' => '1',
    ];

    $this->actingAs($admin)->put(route('admin.exams.update', $exam), [...$payload, 'available_until' => now()->addMinute()->format('Y-m-d\\TH:i')])
        ->assertSessionHasErrors('available_until');
    $this->actingAs($admin)->put(route('admin.exams.update', $exam), [...$payload, 'available_until' => now()->subMinute()->format('Y-m-d\\TH:i')])
        ->assertSessionHasErrors('available_until');
    $this->actingAs($admin)->put(route('admin.exams.update', $exam), [...$payload, 'available_until' => now()->addHours(3)->format('Y-m-d\\TH:i')])
        ->assertSessionHasNoErrors();

    $this->actingAs($admin)->put(route('admin.exams.update', $exam), [...$payload, 'is_active' => null, 'available_until' => now()->subMinute()->format('Y-m-d\\TH:i')])
        ->assertSessionHasNoErrors();
    $this->actingAs($admin)->get(route('admin.exams.show', $exam))->assertSee('Candidates can no longer start this test');
});

it('loads the October 2025 staff advert as 13 published vacancies and is safe to run twice', function () {
    $this->seed(StaffAdvertOctober2025Seeder::class);
    $this->seed(StaffAdvertOctober2025Seeder::class);

    expect(Vacancy::count())->toBe(13)
        ->and(Vacancy::where('category', 'academic')->count())->toBe(6)
        ->and(Vacancy::where('title', 'Professor')->sole()->department_choices)->toHaveCount(54)
        ->and(Vacancy::where('title', 'Medical Laboratory Scientist I')->sole()->grade_level)->toBe('CONHESS 8')
        ->and(Vacancy::where('status', 'published')->count())->toBe(13);

    $this->travelTo('2026-12-10');
    $this->get(route('home'))->assertSee('Associate Professor')->assertSee('Quantity Surveyor I');
    $professor = Vacancy::where('title', 'Professor')->sole();
    $this->get(route('vacancies.show', $professor))->assertOk()->assertSee('Faculty of Computing');
    $this->get(route('applications.create', $professor))->assertOk()->assertSee('Human Anatomy (Faculty of Basic Medical Sciences, College of Medicine)', false);
});
