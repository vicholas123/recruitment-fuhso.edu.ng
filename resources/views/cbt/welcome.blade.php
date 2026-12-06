@extends('layouts.cbt', ['title' => $exam->title])

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title mb-0">{{ $exam->title }}</h2>
                        <div class="text-secondary small">{{ $application->vacancy->title }} &middot; {{ $application->vacancy->reference }}</div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3 mb-4">
                        <div class="col-sm-6"><div class="text-secondary small">Candidate</div><div class="fw-semibold">{{ $application->fullName() }}</div></div>
                        <div class="col-sm-6"><div class="text-secondary small">Application number</div><div class="fw-semibold">{{ $application->application_number }}</div></div>
                        <div class="col-sm-4"><div class="text-secondary small">Duration</div><div class="fw-semibold"><i class="ti ti-clock"></i> {{ $exam->duration_minutes }} minutes</div></div>
                        <div class="col-sm-4"><div class="text-secondary small">Questions</div><div class="fw-semibold">{{ $exam->questionCount() }}</div></div>
                        <div class="col-sm-4"><div class="text-secondary small">Available</div><div class="fw-semibold small">{{ $exam->available_from->format('j M Y, g:i a') }} &ndash; {{ $exam->available_until->format('j M Y, g:i a') }}</div></div>
                    </div>

                    @if ($exam->instructions)
                        <h3>Instructions</h3>
                        <div class="mb-4">{!! nl2br(e($exam->instructions)) !!}</div>
                    @endif

                    @if (! $exam->isAvailableNow())
                        <div class="alert alert-warning mb-0">
                            <div class="d-flex"><i class="ti ti-clock icon alert-icon"></i>
                                <div>
                                    @if (now()->lt($exam->available_from) || ! $exam->is_active)
                                        This test is not open yet. Please return at the scheduled time.
                                    @else
                                        This test closed on {{ $exam->available_until->format('j F Y, g:i a') }}.
                                    @endif
                                </div>
                            </div>
                        </div>
                    @else
                        <form method="POST" action="{{ route('cbt.start', $token) }}" data-confirm="The timer will start now and cannot be paused. Start the test?">
                            @csrf
                            <x-form.input name="application_number" label="Confirm your application number to begin" required autocomplete="off" />
                            <label class="form-check mb-3">
                                <input type="checkbox" name="confirm" value="1" class="form-check-input" required>
                                <span class="form-check-label">I have read the instructions and I am the candidate named above.</span>
                            </label>
                            <button type="submit" class="btn btn-primary btn-lg w-100"><i class="ti ti-player-play me-1"></i> Start test</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
