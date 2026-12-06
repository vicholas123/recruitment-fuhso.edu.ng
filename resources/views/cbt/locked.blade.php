@extends('layouts.cbt', ['title' => 'Test in progress on another device'])

@section('content')
    <div class="grid-row flex-justify-center">
        <div class="desktop:grid-col-8">
            <div class="usa-alert usa-alert--error">
                <div class="usa-alert__body">
                    <h2 class="usa-alert__heading">This test is open on another device</h2>
                    <p class="usa-alert__text">The test for application {{ $application->application_number }} was started on a different device or browser. For security, it can only be continued on the device where it was started.</p>
                    <p class="usa-alert__text">If that device has failed, contact the Office of the Registrar at <a href="mailto:{{ config('recruitment.contact_email') }}">{{ config('recruitment.contact_email') }}</a> and quote your application number. Your timer keeps running.</p>
                </div>
            </div>

            <div class="margin-top-4">
                <a href="{{ route('home') }}" class="usa-button usa-button--big">Return to home page</a>
            </div>
        </div>
    </div>
@endsection
