@extends('layouts.public', ['title' => 'Application submitted'])

@section('page-title', 'Application Submitted')
@section('page-lead', $application->vacancy->title.' · Ref. '.$application->vacancy->reference)

@section('content')
    <div class="grid-row">
        <div class="desktop:grid-col-8">
            <div class="usa-alert usa-alert--success">
                <div class="usa-alert__body">
                    <h2 class="usa-alert__heading">Your application has been received</h2>
                    <p class="usa-alert__text">A confirmation has been sent to {{ $application->email }}.</p>
                </div>
            </div>

            <h2 class="section-title margin-top-4">Your application number</h2>
            <div class="application-number">{{ $application->application_number }}</div>
            <p>Keep this number. You will need it, with your email address, to check the status of your application. Only shortlisted candidates will be contacted for the next stage.</p>

            <div class="margin-top-3 no-print">
                <button type="button" class="usa-button usa-button--outline" onclick="window.print()">Print this page</button>
                <a href="{{ route('status.show') }}" class="usa-button">Check application status</a>
            </div>
        </div>
    </div>
@endsection
