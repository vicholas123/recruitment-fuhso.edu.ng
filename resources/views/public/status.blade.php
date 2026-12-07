@extends('layouts.public', ['title' => 'Application Status', 'hideErrorSummary' => true])

@php
    $statusClass = match ($application?->status) {
        \App\Enums\ApplicationStatus::Offered => 'status-tag--success',
        \App\Enums\ApplicationStatus::Unsuccessful => 'status-tag--danger',
        default => '',
    };
@endphp

@section('breadcrumb')
    <li class="usa-breadcrumb__list-item usa-current" aria-current="page"><span>Application status</span></li>
@endsection

@section('page-title', 'Application Status')
@section('page-lead', 'View the progress of your application and any notice sent to you by the University.')

@section('content')
    <div class="grid-row">
        <div class="desktop:grid-col-8">
            @if (! $application)
                <form method="POST" action="{{ route('status.lookup') }}" class="usa-form usa-form--large">
                    @csrf
                    <fieldset class="usa-fieldset form-section">
                        <legend class="usa-legend">Find your application</legend>
                        <x-usa.input name="application_number" label="Application number" hint="As shown in your confirmation email, for example FUHSO-REC-26-00001" required />
                        <x-usa.input name="email" type="email" label="Email address used to apply" required />
                        <button type="submit" class="usa-button margin-top-3">Check status</button>
                    </fieldset>
                </form>
            @else
                <section class="side-panel">
                    <div class="grid-row grid-gap">
                        <div class="tablet:grid-col-8">
                            <p class="margin-0 text-base">{{ $application->application_number }}</p>
                            <h2 class="margin-y-05">{{ $application->fullName() }}</h2>
                            <p class="margin-0">{{ $application->vacancy->title }} &middot; Ref. {{ $application->vacancy->reference }}</p>
                            <p class="margin-0 text-base">{{ $application->wasInvitedDirectly() ? 'Invited on' : 'Applied on' }} {{ $application->created_at->format('j F Y') }}</p>
                        </div>
                        <div class="tablet:grid-col-4 tablet:text-right margin-top-2 tablet:margin-top-0">
                            <p class="margin-0 text-base">Current stage</p>
                            <span class="usa-tag status-tag {{ $statusClass }}">{{ $application->status->label() }}</span>
                        </div>
                    </div>
                </section>

                @foreach ($application->attempts->where('status', \App\Enums\AttemptStatus::Invited) as $attempt)
                    <section class="side-panel">
                        <h2>Your Computer-Based Test</h2>
                        <dl class="detail-list">
                            <div><dt>Test</dt><dd>{{ $attempt->exam->title }}</dd></div>
                            <div><dt>Opens</dt><dd>{{ $attempt->exam->available_from->format('l, j F Y, g:i a') }}</dd></div>
                            <div><dt>Closes</dt><dd>{{ $attempt->exam->available_until->format('l, j F Y, g:i a') }}</dd></div>
                            <div><dt>Duration</dt><dd>{{ $attempt->exam->duration_minutes }} minutes</dd></div>
                        </dl>
                        <p class="margin-bottom-0">Use the personal link in your invitation email, on Google Chrome or Microsoft Edge on a laptop or desktop computer.@if ($attempt->exam->isProctored()) The test is monitored: have a working camera and microphone and sit alone in a quiet room.@endif The test ends at the closing time, so start early enough to use your full time.</p>
                    </section>
                @endforeach

                @foreach ($application->attempts->filter->resultIsVisible() as $attempt)
                    <section class="side-panel">
                        <h2>Your CBT result</h2>
                        <dl class="detail-list">
                            <div><dt>Test</dt><dd>{{ $attempt->exam->title }}</dd></div>
                            <div><dt>Submitted</dt><dd>{{ $attempt->submitted_at->format('l, j F Y, g:i a') }}</dd></div>
                            <div><dt>Score</dt><dd><strong>{{ $attempt->score }} out of {{ $attempt->total_marks }}</strong> ({{ $attempt->percentageLabel() }})</dd></div>
                        </dl>
                    </section>
                @endforeach

                <h2 class="section-title">Notices from the University</h2>
                @if ($application->messages->isEmpty())
                    <p>No notice has been sent yet. Your application is being processed; you will be contacted by email if you are shortlisted.</p>
                @else
                    <ul class="notice-list">
                        @foreach ($application->messages as $message)
                            <li>
                                <span class="notice-list__date">{{ $message->created_at->format('j F Y, g:i a') }}</span>
                                <h3 class="margin-y-05">{{ $message->subject }}</h3>
                                <p class="margin-0">{!! nl2br(e($message->body)) !!}</p>
                                @if ($message->status_set === \App\Enums\ApplicationStatus::CbtInvited)
                                    <p class="text-base margin-bottom-0">Your personal CBT link was sent to your email address. For security it is not shown here.</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif

                <form method="POST" action="{{ route('status.clear') }}" class="margin-top-3">
                    @csrf
                    <button class="usa-button usa-button--outline">Check another application</button>
                </form>
            @endif
        </div>
    </div>
@endsection
