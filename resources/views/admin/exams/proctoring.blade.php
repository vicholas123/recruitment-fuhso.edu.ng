@extends('layouts.admin', ['title' => 'Monitoring review'])

@section('pretitle', $attempt->application->fullName().' · '.$attempt->exam->title)

@section('actions')
    <a href="{{ route('admin.exams.results', $attempt->exam) }}" class="btn btn-outline-secondary"><i class="ti ti-arrow-left me-1"></i> Results</a>
    <a href="{{ route('admin.applications.show', $attempt->application) }}" class="btn btn-outline-secondary">Applicant</a>
@endsection

@section('content')
    @php($flaggedPhotos = $attempt->snapshots->filter(fn ($snapshot) => $snapshot->flag() !== null))
    @php($warnings = $attempt->events->filter(fn ($event) => $event->isWarning()))

    <div class="alert alert-info">
        Flags are prompts for human review, not proof of misconduct. Look at the photos and the timeline before deciding. Photos are deleted automatically {{ config('recruitment.proctoring.snapshot_retention_days') }} days after they were taken.
    </div>

    <div class="row row-cards mb-3">
        <div class="col-md-3"><div class="card card-sm stat-tile"><div class="card-body"><div class="text-secondary small text-uppercase">Status</div><div class="h3 mb-0">{{ $attempt->status->label() }}</div></div></div></div>
        <div class="col-md-3"><div class="card card-sm stat-tile"><div class="card-body"><div class="text-secondary small text-uppercase">Photos</div><div class="h3 mb-0">{{ $attempt->snapshots->count() }}</div></div></div></div>
        <div class="col-md-3"><div class="card card-sm stat-tile"><div class="card-body"><div class="text-secondary small text-uppercase">Flagged photos</div><div class="h3 mb-0 {{ $flaggedPhotos->isNotEmpty() ? 'text-danger' : '' }}">{{ $flaggedPhotos->count() }}</div></div></div></div>
        <div class="col-md-3"><div class="card card-sm stat-tile"><div class="card-body"><div class="text-secondary small text-uppercase">Warnings</div><div class="h3 mb-0 {{ $warnings->isNotEmpty() ? 'text-danger' : '' }}">{{ $warnings->count() }}</div></div></div></div>
    </div>

    <div class="row row-cards">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Photos</h3></div>
                <div class="card-body">
                    @if ($attempt->snapshots->isEmpty())
                        <p class="text-secondary mb-0">
                            @if ($attempt->exam->require_camera)
                                No photo was received from this candidate.
                            @else
                                The camera was not required for this test.
                            @endif
                        </p>
                    @else
                        <div class="row g-2">
                            @foreach ($attempt->snapshots as $snapshot)
                                <div class="col-6 col-md-4 col-xl-3">
                                    <a href="{{ route('admin.snapshots.show', $snapshot) }}" target="_blank" class="d-block border {{ $snapshot->flag() ? 'border-danger border-2' : '' }}">
                                        <img src="{{ route('admin.snapshots.show', $snapshot) }}" alt="Photo at {{ $snapshot->taken_at->format('g:i:s a') }}" class="w-100" loading="lazy" style="aspect-ratio: 4 / 3; object-fit: cover">
                                    </a>
                                    <div class="small d-flex justify-content-between mt-1">
                                        <span>{{ $snapshot->taken_at->format('g:i:s a') }}</span>
                                        @if ($snapshot->flag())
                                            <span class="text-danger fw-bold">{{ $snapshot->flag() }}</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Timeline</h3></div>
                <div class="list-group list-group-flush">
                    <div class="list-group-item small">
                        <strong>{{ $attempt->proctoring_consented_at?->format('g:i:s a') ?? '—' }}</strong> Agreed to monitoring
                    </div>
                    <div class="list-group-item small"><strong>{{ $attempt->started_at?->format('g:i:s a') ?? '—' }}</strong> Started the test</div>
                    @foreach ($attempt->events as $event)
                        <div class="list-group-item small {{ $event->isWarning() ? 'text-danger' : '' }}">
                            <strong>{{ $event->occurred_at->format('g:i:s a') }}</strong> {{ $event->label() }}@if ($event->detail) <span class="text-secondary">({{ $event->detail }})</span>@endif
                        </div>
                    @endforeach
                    <div class="list-group-item small"><strong>{{ $attempt->submitted_at?->format('g:i:s a') ?? '—' }}</strong> Submitted</div>
                </div>
            </div>
        </div>
    </div>
@endsection
