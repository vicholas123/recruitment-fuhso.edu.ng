<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('accepts an 8 character password and refuses 7', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('admin.password.update'), [
        'current_password' => 'password',
        'password' => 'Abcdef1',
        'password_confirmation' => 'Abcdef1',
    ])->assertSessionHasErrors('password');

    $this->actingAs($user)->put(route('admin.password.update'), [
        'current_password' => 'password',
        'password' => 'Abcdefg1',
        'password_confirmation' => 'Abcdefg1',
    ])->assertSessionHas('success');

    expect(Hash::check('Abcdefg1', $user->fresh()->password))->toBeTrue();
});

it('creates staff with an 8 character password', function () {
    $this->actingAs(User::factory()->superAdmin()->create())->post(route('admin.users.store'), [
        'name' => 'Recruitment Officer',
        'email' => 'officer@fuhso.edu.ng',
        'role' => 'admin',
        'password' => 'Abcdefg1',
        'password_confirmation' => 'Abcdefg1',
    ])->assertRedirect(route('admin.users.index'));

    $this->post(route('admin.logout'));
    $this->post(route('admin.login'), ['email' => 'officer@fuhso.edu.ng', 'password' => 'Abcdefg1'])
        ->assertRedirect(route('admin.dashboard'));
});

it('creates the first super administrator from the command with an 8 character password', function () {
    $this->artisan('recruitment:create-admin')
        ->expectsQuestion('Full name', 'Registry Admin')
        ->expectsQuestion('Email address', 'admin@fuhso.edu.ng')
        ->expectsQuestion('Password (min. 8 characters, upper and lower case, a number)', 'Abcdefg1')
        ->assertSuccessful();

    expect(User::where('email', 'admin@fuhso.edu.ng')->sole()->isSuperAdmin())->toBeTrue();
});
