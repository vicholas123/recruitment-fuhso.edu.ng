@extends('layouts.cbt', ['title' => $exam->title])

@push('scripts')
    @vite('resources/js/cbt.js')
@endpush

@section('header-right')
    <div class="display-flex flex-align-center" style="gap: 1rem">
        <span class="text-base font-sans-2xs" data-save-status></span>
        <div class="cbt-timer" data-timer data-seconds="{{ $attempt->secondsLeft() }}" aria-label="Time remaining"><span>--:--</span></div>
    </div>
@endsection

@section('content')
    <div id="cbt" class="cbt-protected" data-answer-url="{{ route('cbt.answer', $token) }}"
        @if ($exam->isProctored())
            data-proctoring="1"
            data-camera="{{ $exam->require_camera ? '1' : '0' }}"
            data-noise="{{ $exam->monitor_noise ? '1' : '0' }}"
            data-screen="{{ $exam->block_second_screen ? '1' : '0' }}"
            data-snapshot-url="{{ route('cbt.snapshot', $token) }}"
            data-event-url="{{ route('cbt.event', $token) }}"
            data-interval="{{ config('recruitment.proctoring.snapshot_interval_seconds') }}"
            data-recording-url="{{ route('cbt.recording', $token) }}"
            data-clip-seconds="{{ config('recruitment.proctoring.clip_seconds') }}"
        @endif>
        <section class="cbt-panel" data-gate hidden>
            <div class="cbt-panel__header">The test is paused</div>
            <div class="cbt-panel__body">
                <p class="margin-top-0">The questions are hidden until the following is resolved. Your timer keeps running.</p>
                <ul class="usa-list cbt-gate-reasons" data-gate-reasons></ul>
                <button type="button" class="usa-button usa-button--big" data-enter-fullscreen hidden>Enter full screen and continue</button>
                <button type="button" class="usa-button usa-button--big usa-button--outline" data-retry-media hidden>Turn the camera back on</button>
            </div>
        </section>
        @if ($exam->isProctored())
            <div class="cbt-noise-warning" data-noise-warning role="status" hidden>Talking detected. You must take this test alone and in silence. This has been recorded for review.</div>
        @endif

        <div class="grid-row grid-gap-4" data-cbt-content>
            <div class="desktop:grid-col-8">
                @foreach ($questions as $index => $question)
                    <section class="cbt-panel" data-question="{{ $index }}" data-question-id="{{ $question->id }}" @if ($index > 0) hidden @endif>
                        <div class="cbt-panel__header">@if ($question->section){{ $question->section }} &middot; @endif Question {{ $index + 1 }} of {{ $questions->count() }}</div>
                        <div class="cbt-panel__body">
                            <p class="cbt-question">{!! nl2br(e($question->body)) !!}</p>
                            <fieldset class="usa-fieldset">
                                <legend class="usa-sr-only">Options for question {{ $index + 1 }}</legend>
                                @foreach ($question->options as $optionIndex => $option)
                                    <div class="usa-radio">
                                        <input class="usa-radio__input usa-radio__input--tile" id="q{{ $question->id }}-o{{ $option->id }}" type="radio" name="q{{ $question->id }}" value="{{ $option->id }}" @checked(($answers[$question->id] ?? null) === $option->id)>
                                        <label class="usa-radio__label" for="q{{ $question->id }}-o{{ $option->id }}"><strong>{{ chr(65 + $optionIndex) }}.</strong> {{ $option->body }}</label>
                                    </div>
                                @endforeach
                            </fieldset>
                        </div>
                        <div class="cbt-panel__footer">
                            <button type="button" class="usa-button usa-button--outline" data-prev @disabled($index === 0)>Previous</button>
                            @if ($index < $questions->count() - 1)
                                <button type="button" class="usa-button" data-next>Next</button>
                            @else
                                <button type="button" class="usa-button" data-open-submit>Finish and submit</button>
                            @endif
                        </div>
                    </section>
                @endforeach
            </div>

            <aside class="desktop:grid-col-4">
                <section class="cbt-panel">
                    <div class="cbt-panel__header">Candidate</div>
                    <div class="cbt-panel__body">
                        <strong>{{ $application->fullName() }}</strong><br>
                        <span class="text-base">{{ $application->application_number }}</span>
                    </div>
                </section>
                <section class="cbt-panel">
                    <div class="cbt-panel__header">Questions &middot; <span data-answered-count>0</span> of {{ $questions->count() }} answered</div>
                    <div class="cbt-panel__body">
                        <div class="cbt-nav">
                            @foreach ($questions as $index => $question)
                                <button type="button" class="cbt-nav-btn" data-goto="{{ $index }}" aria-label="Go to question {{ $index + 1 }}">{{ $index + 1 }}</button>
                            @endforeach
                        </div>
                        <button type="button" class="usa-button width-full margin-top-3" data-open-submit>Submit test</button>
                    </div>
                </section>
            </aside>
        </div>
    </div>

    @if ($exam->require_camera)
        <div class="cbt-camera" data-camera-box hidden>
            <video data-camera-video autoplay muted playsinline></video>
            <span class="cbt-camera__label">Camera on</span>
        </div>
    @endif

    <form method="POST" action="{{ route('cbt.submit', $token) }}" id="submit-form">
        @csrf
    </form>

    <dialog class="cbt-dialog" id="submit-dialog" aria-labelledby="submit-dialog-title">
        <h2 id="submit-dialog-title" class="margin-top-0">Submit your test?</h2>
        <p>You have answered <strong data-answered-count>0</strong> of {{ $questions->count() }} questions. After submitting you cannot change any answer.</p>
        <div class="display-flex flex-justify-end" style="gap: .5rem">
            <button type="button" class="usa-button usa-button--outline" data-close-dialog>Return to test</button>
            <button type="submit" form="submit-form" class="usa-button">Yes, submit</button>
        </div>
    </dialog>
@endsection
