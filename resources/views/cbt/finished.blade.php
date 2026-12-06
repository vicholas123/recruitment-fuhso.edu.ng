@extends('layouts.cbt', ['title' => 'Test submitted'])

@section('content')
    <div class="grid-row flex-justify-center">
        <div class="desktop:grid-col-8">
            <div class="usa-alert usa-alert--success">
                <div class="usa-alert__body">
                    <h2 class="usa-alert__heading">Your test has been submitted</h2>
                    <p class="usa-alert__text">Thank you, {{ $application->title }} {{ $application->surname }}. Your answers were received on {{ $attempt->submitted_at->format('j F Y \a\t g:i a') }}. Results will be communicated by email.</p>
                </div>
            </div>

            <div class="margin-top-4">
                <a href="{{ route('home') }}" class="usa-button usa-button--big">Return to home page</a>
                <a href="{{ route('status.show') }}" class="usa-button usa-button--big usa-button--outline">Check application status</a>
            </div>
        </div>
    </div>
@endsection
