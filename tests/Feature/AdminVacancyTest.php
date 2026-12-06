<?php

use App\Models\Application;
use App\Models\Department;
use App\Models\Exam;
use App\Models\User;
use App\Models\Vacancy;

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
