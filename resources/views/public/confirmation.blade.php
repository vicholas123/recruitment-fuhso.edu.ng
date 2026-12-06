@extends('layouts.public', ['title' => 'Application submitted'])

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-status-top bg-success"></div>
                <div class="card-body text-center py-5">
                    <div class="mb-3"><i class="ti ti-circle-check text-success" style="font-size: 3.5rem"></i></div>
                    <h1 class="mb-2">Application Submitted</h1>
                    <p class="text-secondary mb-4">Your application for <strong>{{ $application->vacancy->title }}</strong> ({{ $application->vacancy->reference }}) has been received.</p>
                    <div class="mb-1 text-secondary small text-uppercase">Your application number</div>
                    <div class="display-6 fw-bold mb-4">{{ $application->application_number }}</div>
                    <p class="mb-4">A confirmation has been sent to <strong>{{ $application->email }}</strong>. Keep your application number; you need it with your email address to check your status.</p>
                    <div class="d-flex justify-content-center gap-2 d-print-none">
                        <button type="button" onclick="window.print()" class="btn btn-outline-secondary"><i class="ti ti-printer me-1"></i> Print</button>
                        <a href="{{ route('status.show') }}" class="btn btn-primary">Check application status</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
