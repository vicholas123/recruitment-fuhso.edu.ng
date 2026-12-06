@extends('layouts.admin', ['title' => $user->exists ? 'Edit Staff Account' : 'Add Staff Account'])

@section('content')
    <div class="row">
        <div class="col-lg-6">
            <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="card" autocomplete="off">
                @csrf
                @if ($user->exists)
                    @method('PUT')
                @endif
                <div class="card-body">
                    <x-form.input name="name" label="Full name" :value="$user->name" required />
                    <x-form.input name="email" type="email" label="Email address" :value="$user->email" required />
                    <x-form.select name="role" label="Role" :options="collect(\App\Enums\UserRole::cases())->mapWithKeys(fn ($role) => [$role->value => $role->label()])" :value="$user->role" required :disabled="$user->is(auth()->user())" />
                    <x-form.input name="password" type="password" :label="$user->exists ? 'New password (leave empty to keep)' : 'Password'" :required="! $user->exists" hint="At least 10 characters with upper and lower case letters and a number." />
                    <x-form.input name="password_confirmation" type="password" label="Confirm password" :required="! $user->exists" />
                    @if ($user->exists && ! $user->is(auth()->user()))
                        <label class="form-check form-switch mb-0">
                            <input type="checkbox" name="is_active" value="1" class="form-check-input" @checked(old('is_active', $user->is_active))>
                            <span class="form-check-label">Account active</span>
                        </label>
                    @endif
                    @if ($user->is(auth()->user()))
                        <input type="hidden" name="role" value="{{ $user->role->value }}">
                    @endif
                </div>
                <div class="card-footer d-flex justify-content-between">
                    <a href="{{ route('admin.users.index') }}" class="btn btn-link">Cancel</a>
                    <button class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
@endsection
