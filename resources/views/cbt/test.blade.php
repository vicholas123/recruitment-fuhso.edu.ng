@extends('layouts.cbt', ['title' => $exam->title])

@push('scripts')
    @vite('resources/js/cbt.js')
@endpush

@section('header-right')
    <div class="d-flex align-items-center gap-3">
        <span class="small text-secondary d-none d-sm-inline" data-save-status></span>
        <div class="cbt-timer" data-timer data-seconds="{{ $attempt->secondsLeft() }}"><i class="ti ti-clock"></i> <span>--:--</span></div>
    </div>
@endsection

@section('content')
    <div id="cbt" class="cbt-protected" data-answer-url="{{ route('cbt.answer', $token) }}" data-total="{{ $questions->count() }}">
        <div class="card" data-fullscreen-gate hidden>
            <div class="card-body text-center py-5">
                <i class="ti ti-maximize text-primary" style="font-size: 3rem"></i>
                <h2 class="mt-3">Full screen is required</h2>
                <p class="text-secondary mb-4">The test must be taken in full screen. The questions are hidden whenever you leave full screen, and your timer keeps running.</p>
                <button type="button" class="btn btn-primary btn-lg" data-enter-fullscreen><i class="ti ti-maximize me-1"></i> Enter full screen and continue</button>
            </div>
        </div>
        <div class="row g-3" data-cbt-content>
            <div class="col-lg-8">
                @foreach ($questions as $index => $question)
                    <div class="card" data-question="{{ $index }}" data-question-id="{{ $question->id }}" @if ($index > 0) hidden @endif>
                        <div class="card-header">
                            <h3 class="card-title">Question {{ $index + 1 }} of {{ $questions->count() }}</h3>
                        </div>
                        <div class="card-body">
                            <div class="fs-3 mb-4">{!! nl2br(e($question->body)) !!}</div>
                            <div class="d-grid gap-2">
                                @foreach ($question->options as $optionIndex => $option)
                                    <label class="cbt-option d-flex align-items-start gap-2">
                                        <input type="radio" class="form-check-input mt-1" name="q{{ $question->id }}" value="{{ $option->id }}" @checked(($answers[$question->id] ?? null) === $option->id)>
                                        <span><strong class="me-1">{{ chr(65 + $optionIndex) }}.</strong> {{ $option->body }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <div class="card-footer d-flex justify-content-between">
                            <button type="button" class="btn btn-outline-secondary" data-prev @disabled($index === 0)><i class="ti ti-chevron-left"></i> Previous</button>
                            @if ($index < $questions->count() - 1)
                                <button type="button" class="btn btn-primary" data-next>Next <i class="ti ti-chevron-right"></i></button>
                            @else
                                <button type="button" class="btn btn-success" data-open-submit>Finish and submit</button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="col-lg-4">
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="text-secondary small">Candidate</div>
                        <div class="fw-semibold">{{ $application->fullName() }}</div>
                        <div class="small text-secondary">{{ $application->application_number }}</div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header d-flex justify-content-between">
                        <h3 class="card-title">Questions</h3>
                        <span class="small text-secondary"><span data-answered-count>0</span> / {{ $questions->count() }} answered</span>
                    </div>
                    <div class="card-body">
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($questions as $index => $question)
                                <button type="button" class="btn btn-outline-secondary cbt-nav-btn" data-goto="{{ $index }}">{{ $index + 1 }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="button" class="btn btn-success w-100" data-open-submit><i class="ti ti-send me-1"></i> Submit test</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('cbt.submit', $token) }}" id="submit-form">
        @csrf
    </form>

    <div class="modal fade" id="submit-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Submit your test?</h5></div>
                <div class="modal-body">
                    <p class="mb-1">You have answered <strong data-answered-count>0</strong> of {{ $questions->count() }} questions.</p>
                    <p class="mb-0 text-secondary">After submitting you cannot change any answer.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-bs-dismiss="modal">Return to test</button>
                    <button type="submit" form="submit-form" class="btn btn-success">Yes, submit</button>
                </div>
            </div>
        </div>
    </div>
@endsection
