@extends('layouts.cbt', ['title' => 'Test submitted'])

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-status-top bg-success"></div>
                <div class="card-body text-center py-5">
                    <i class="ti ti-circle-check text-success" style="font-size: 3.5rem"></i>
                    <h2 class="mt-3">Your test has been submitted</h2>
                    <p class="text-secondary">Thank you, {{ $application->title }} {{ $application->surname }}. Your answers were received on {{ $attempt->submitted_at->format('j F Y \a\t g:i a') }}.</p>
                    <p class="mb-0">Results will be communicated by email. You may now close this page.</p>
                </div>
            </div>
        </div>
    </div>
@endsection
