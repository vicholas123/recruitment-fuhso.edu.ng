@extends('layouts.admin', ['title' => 'Change Password'])

@section('content')
    <div class="row">
        <div class="col-lg-6">
            <form method="POST" action="{{ route('admin.password.update') }}" class="card">
                @csrf
                @method('PUT')
                <div class="card-body">
                    <x-form.input name="current_password" type="password" label="Current password" required />
                    <x-form.input name="password" type="password" label="New password" required hint="At least 10 characters with upper and lower case letters and a number." />
                    <x-form.input name="password_confirmation" type="password" label="Confirm new password" required />
                </div>
                <div class="card-footer text-end"><button class="btn btn-primary">Change password</button></div>
            </form>
        </div>
    </div>
@endsection
