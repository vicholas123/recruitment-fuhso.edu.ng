@extends('layouts.cbt', ['title' => 'Test in progress on another device'])

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-status-top bg-danger"></div>
                <div class="card-body text-center py-5">
                    <i class="ti ti-device-desktop-off text-danger" style="font-size: 3.5rem"></i>
                    <h2 class="mt-3">This test is open on another device</h2>
                    <p class="text-secondary">The test for application <strong>{{ $application->application_number }}</strong> was started on a different device or browser. For security, it can only be continued on the device where it was started.</p>
                    <p class="mb-0">If that device has failed, contact the Registry at <a href="mailto:{{ config('recruitment.contact_email') }}">{{ config('recruitment.contact_email') }}</a> and quote your application number. Your timer keeps running.</p>
                </div>
            </div>
        </div>
    </div>
@endsection
