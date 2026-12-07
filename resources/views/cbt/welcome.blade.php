@extends('layouts.cbt', ['title' => $exam->title])

@if ($exam->isProctored() && $exam->isAvailableNow())
    @push('scripts')
        @vite('resources/js/proctoring-check.js')
    @endpush
@endif

@section('content')
    <div class="grid-row flex-justify-center">
        <div class="desktop:grid-col-8">
            <section class="cbt-panel">
                <div class="cbt-panel__header">{{ $exam->title }}</div>
                <div class="cbt-panel__body">
                    <dl class="detail-list margin-bottom-3">
                        <div><dt>Position</dt><dd>{{ $application->vacancy->title }} ({{ $application->vacancy->reference }})</dd></div>
                        <div><dt>Candidate</dt><dd>{{ $application->fullName() }}</dd></div>
                        <div><dt>Application number</dt><dd>{{ $application->application_number }}</dd></div>
                        <div><dt>Duration</dt><dd>{{ $exam->duration_minutes }} minutes</dd></div>
                        <div><dt>Number of questions</dt><dd>{{ $exam->questionCount() }}</dd></div>
                        <div><dt>Test window</dt><dd>{{ $exam->available_from->format('j M Y, g:i a') }} to {{ $exam->available_until->format('j M Y, g:i a') }}</dd></div>
                    </dl>

                    @if ($exam->instructions)
                        <h2 class="font-serif-md margin-bottom-1">Instructions</h2>
                        <p class="margin-top-0">{!! nl2br(e($exam->instructions)) !!}</p>
                    @endif
                    <div class="usa-alert usa-alert--info usa-alert--slim">
                        <div class="usa-alert__body">
                            <p class="usa-alert__text">The test runs in full screen and can only be taken on the device you start it on. Copying and pasting are disabled.@if ($exam->isProctored()) Sit the test alone, in a quiet, well-lit room.@endif</p>
                        </div>
                    </div>

                    <p class="margin-top-2"><a href="{{ route('cbt.check', $token) }}" class="usa-button usa-button--outline">Check my computer</a> <span class="text-base">Test your browser, connection{{ $exam->require_camera ? ', camera' : '' }}{{ $exam->monitor_noise ? ', microphone' : '' }} and full screen before the test. It does not start the test.</span></p>

                    @if (! $exam->isAvailableNow())
                        <div class="usa-alert usa-alert--warning margin-top-3">
                            <div class="usa-alert__body">
                                <p class="usa-alert__text">
                                    @if (now()->lt($exam->available_from) || ! $exam->is_active)
                                        This test is not open yet. Please return at the scheduled time.
                                    @else
                                        This test closed on {{ $exam->available_until->format('j F Y, g:i a') }}.
                                    @endif
                                </p>
                            </div>
                        </div>
                    @else
                        @if ($exam->isProctored())
                            @include('cbt._proctoring-check')
                        @endif
                        <form method="POST" action="{{ route('cbt.start', $token) }}" id="start-form" data-confirm="The timer will start as soon as you continue and cannot be paused." data-confirm-title="Start the test now?" data-confirm-button="Start test" class="maxw-none">
                            @csrf
                            <x-usa.input name="application_number" label="Confirm your application number to begin" required autocomplete="off" />
                            <div class="usa-checkbox margin-top-2">
                                <input class="usa-checkbox__input" id="confirm" type="checkbox" name="confirm" value="1" required>
                                <label class="usa-checkbox__label" for="confirm">I have read the instructions and I am the candidate named above.</label>
                            </div>
                            <button type="submit" class="usa-button usa-button--big margin-top-3" data-start-button @if ($exam->isProctored()) disabled @endif>Start test</button>
                            @if ($exam->isProctored())
                                <p class="text-base margin-top-1" data-start-hint>Complete the checks above to enable this button.</p>
                            @endif
                        </form>
                    @endif
                </div>
            </section>
        </div>
    </div>
@endsection
