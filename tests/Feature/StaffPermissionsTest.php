<?php

use App\Models\Application;
use App\Models\Department;
use App\Models\Exam;
use App\Models\User;
use App\Models\Vacancy;
use Illuminate\Support\Facades\DB;

it('lets the super administrator set what each staff member may do, with view-only as the default', function () {
    $super = User::factory()->superAdmin()->create();

    $this->actingAs($super)->get(route('admin.users.create'))->assertOk()
        ->assertSee('value="vacancies.view" class="form-check-input" aria-label="View Vacancies" checked', false)
        ->assertDontSee('value="vacancies.create" class="form-check-input" aria-label="Create Vacancies" checked', false);

    $this->post(route('admin.users.store'), [
        'name' => 'Officer One', 'email' => 'officer@example.com', 'role' => 'admin', 'password' => 'Secret123', 'password_confirmation' => 'Secret123',
        'permissions' => ['applications.edit', 'exams.view'],
    ])->assertRedirect(route('admin.users.index'));

    $officer = User::where('email', 'officer@example.com')->first();
    expect($officer->permissions)->toBe(['applications.view', 'applications.edit', 'exams.view']);

    $this->put(route('admin.users.update', $officer), [
        'name' => 'Officer One', 'email' => 'officer@example.com', 'role' => 'admin', 'is_active' => '1',
        'permissions' => ['vacancies.view', 'vacancies.create', 'vacancies.delete'],
    ])->assertRedirect(route('admin.users.index'));

    expect($officer->fresh()->permissions)->toBe(['vacancies.view', 'vacancies.create', 'vacancies.delete']);
    $this->get(route('admin.users.index'))->assertSee('Vacancies: <span class="text-secondary">View, Create, Delete</span>', false)->assertSee('Full access');

    $this->put(route('admin.users.update', $officer), [
        'name' => 'Officer One', 'email' => 'officer@example.com', 'role' => 'admin', 'is_active' => '1', 'permissions' => ['users.delete'],
    ])->assertSessionHasErrors('permissions.0');
});

it('gives existing staff view-only access when permissions are introduced', function () {
    $migration = require database_path('migrations/2026_12_07_175405_add_permissions_to_users.php');
    $migration->down();
    DB::table('users')->insert(['name' => 'Old officer', 'email' => 'old@example.com', 'password' => 'x', 'role' => 'admin', 'is_active' => true]);
    DB::table('users')->insert(['name' => 'Old super', 'email' => 'super@example.com', 'password' => 'x', 'role' => 'super_admin', 'is_active' => true]);
    $migration->up();

    expect(User::where('email', 'old@example.com')->first()->permissions)->toBe(['vacancies.view', 'applications.view', 'exams.view', 'departments.view'])
        ->and(User::where('email', 'super@example.com')->first()->permissions)->toBeNull()
        ->and(User::where('email', 'super@example.com')->first()->hasPermission('applications.delete'))->toBeTrue();
});

it('lets view-only staff see everything but change nothing', function () {
    $viewer = User::factory()->withPermissions(User::defaultPermissions())->create();
    $vacancy = Vacancy::factory()->published()->create();
    $exam = Exam::factory()->create(['vacancy_id' => $vacancy->id]);
    $application = Application::factory()->create(['vacancy_id' => $vacancy->id]);
    $department = Department::factory()->create();
    $this->actingAs($viewer);

    foreach ([
        route('admin.dashboard'), route('admin.vacancies.index'), route('admin.vacancies.show', $vacancy), route('admin.applications.index'),
        route('admin.applications.show', $application), route('admin.exams.index'), route('admin.exams.show', $exam), route('admin.exams.results', $exam),
        route('admin.departments.index'), route('admin.invitations.index'),
    ] as $url) {
        $this->get($url)->assertOk();
    }

    $this->get(route('admin.vacancies.index'))->assertDontSee('New vacancy');
    $this->get(route('admin.vacancies.show', $vacancy))->assertDontSee(route('admin.vacancies.edit', $vacancy))->assertDontSee('Delete vacancy');
    $this->get(route('admin.applications.index'))->assertDontSee('Notify selected')->assertDontSee('Delete selected')->assertDontSee('Invite from CSV');
    $this->get(route('admin.applications.show', $application))->assertDontSee('Save review')->assertDontSee('Send notification');
    $this->get(route('admin.exams.show', $exam))->assertDontSee('Add question')->assertDontSee('Results to candidates')->assertDontSee('Delete test');
    $this->get(route('admin.departments.index'))->assertDontSee('Add department');
    $this->get(route('admin.invitations.index'))->assertDontSee('Send invitations to apply');

    $this->get(route('admin.vacancies.create'))->assertForbidden();
    $this->post(route('admin.vacancies.publish', $vacancy))->assertForbidden();
    $this->put(route('admin.applications.update', $application), ['status' => 'shortlisted'])->assertForbidden();
    $this->post(route('admin.applications.notify'), ['application_ids' => [$application->id], 'subject' => 'S', 'body' => 'B'])->assertForbidden();
    $this->post(route('admin.invitations.store'), ['type' => 'apply'])->assertForbidden();
    $this->delete(route('admin.applications.destroy', $application))->assertForbidden();
    $this->post(route('admin.exams.results.visibility', $exam))->assertForbidden();
    $this->post(route('admin.exams.questions.store', $exam), [])->assertForbidden();
    $this->delete(route('admin.exams.destroy', $exam))->assertForbidden();
    $this->get(route('admin.departments.create'))->assertForbidden();
    $this->delete(route('admin.departments.destroy', $department))->assertForbidden();
    $this->get(route('admin.users.index'))->assertForbidden();

    expect($application->fresh()->status->value)->toBe('submitted')->and($exam->fresh()->show_results)->toBeFalse();
});

it('hides areas a staff member has no access to', function () {
    $staff = User::factory()->withPermissions(['exams.view', 'exams.edit'])->create();
    $exam = Exam::factory()->create();
    $this->actingAs($staff);

    $this->get(route('admin.dashboard'))->assertOk()->assertSee('CBT Tests')->assertDontSee('Latest applications')
        ->assertDontSee(route('admin.vacancies.index'))->assertDontSee(route('admin.applications.index'));
    $this->get(route('admin.applications.index'))->assertForbidden();
    $this->get(route('admin.vacancies.index'))->assertForbidden();
    $this->get(route('admin.exams.show', $exam))->assertOk()->assertSee('Add question')->assertDontSee('Invite candidates')->assertDontSee('Delete test');
    $this->post(route('admin.exams.results.visibility', $exam))->assertRedirect();
    expect($exam->fresh()->show_results)->toBeTrue();
});

it('gives the super administrator every permission without ticking anything', function () {
    $super = User::factory()->superAdmin()->withPermissions([])->create();
    $application = Application::factory()->create();

    $this->actingAs($super)->get(route('admin.applications.index'))->assertSee('Delete selected')->assertSee('Notify selected')->assertSee('Invite from CSV');
    $this->delete(route('admin.applications.destroy', $application))->assertRedirect();
    expect(Application::count())->toBe(0);
});
