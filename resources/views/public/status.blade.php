@extends('layouts.public', ['title' => 'Application Status', 'hideErrorSummary' => true])

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            @if (! $application)
                <div class="card">
                    <div class="card-header"><h3 class="card-title"><i class="ti ti-file-search me-1"></i> Check Application Status</h3></div>
                    <form method="POST" action="{{ route('status.lookup') }}" class="card-body">
                        @csrf
                        <p class="text-secondary">Enter the application number in your confirmation email and the email address you applied with.</p>
                        <div class="row">
                            <x-form.input class="col-md-6" name="application_number" label="Application number" placeholder="FUHSO-REC-26-00001" required />
                            <x-form.input class="col-md-6" name="email" type="email" label="Email address" required />
                        </div>
                        <button type="submit" class="btn btn-primary">Check status</button>
                    </form>
                </div>
            @else
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="d-flex flex-column flex-sm-row justify-content-between gap-2">
                            <div>
                                <div class="text-secondary small">{{ $application->application_number }}</div>
                                <h2 class="mb-1">{{ $application->fullName() }}</h2>
                                <div class="text-secondary">{{ $application->vacancy->title }} &middot; {{ $application->vacancy->reference }}</div>
                            </div>
                            <div class="text-sm-end">
                                <div class="small text-secondary mb-1">Current status</div>
                                <span class="badge {{ $application->status->badge() }} fs-5">{{ $application->status->label() }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-between small text-secondary">
                        <span>Applied {{ $application->created_at->format('j F Y') }}</span>
                        <form method="POST" action="{{ route('status.clear') }}">
                            @csrf
                            <button class="btn btn-link btn-sm p-0">Check another application</button>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h3 class="card-title"><i class="ti ti-mail me-1"></i> Notices from the University</h3></div>
                    <div class="list-group list-group-flush">
                        @forelse ($application->messages as $message)
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between mb-1">
                                    <strong>{{ $message->subject }}</strong>
                                    <span class="text-secondary small">{{ $message->created_at->format('j M Y, g:i a') }}</span>
                                </div>
                                <div>{!! nl2br(e($message->body)) !!}</div>
                                @if ($message->status_set === \App\Enums\ApplicationStatus::CbtInvited)
                                    <div class="small text-secondary mt-2"><i class="ti ti-info-circle"></i> Your personal CBT link was sent to your email address. It is not shown here for security.</div>
                                @endif
                            </div>
                        @empty
                            <div class="list-group-item text-secondary">No notices yet. Your application is being processed; you will be contacted by email if you are shortlisted.</div>
                        @endforelse
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
