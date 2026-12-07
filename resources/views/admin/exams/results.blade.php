@extends('layouts.admin', ['title' => 'Results: '.$exam->title])

@section('pretitle', $exam->vacancy->title.' · pass mark '.$exam->pass_mark.'%')

@section('actions')
    <a href="{{ route('admin.exams.show', $exam) }}" class="btn btn-outline-secondary"><i class="ti ti-arrow-left me-1"></i> Test</a>
    @can('exams.edit')
    <form method="POST" action="{{ route('admin.exams.results.visibility', $exam) }}" class="d-inline"
          data-confirm="{{ $exam->show_results ? 'Hide results from candidates? They will no longer see their score after submitting or on their status page.' : 'Show results to candidates? Everyone who has submitted will see their score and percentage on their status page, and new candidates will see it as soon as they submit.' }}"
          data-confirm-title="{{ $exam->show_results ? 'Hide results?' : 'Show results?' }}"
          data-confirm-button="{{ $exam->show_results ? 'Hide results' : 'Show results' }}">
        @csrf
        <button class="btn {{ $exam->show_results ? 'btn-success' : 'btn-outline-secondary' }}"><i class="ti {{ $exam->show_results ? 'ti-eye' : 'ti-eye-off' }} me-1"></i> Results to candidates: {{ $exam->show_results ? 'On' : 'Off' }}</button>
    </form>
    @endcan
    <a href="{{ route('admin.exams.results.export', $exam) }}" class="btn btn-primary"><i class="ti ti-download me-1"></i> Export CSV</a>
@endsection

@section('content')
    <div class="card">
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead><tr><th>#</th><th>Candidate</th><th>Status</th><th>Started</th><th>Submitted</th><th class="text-end">Score</th><th class="text-end">%</th><th>Result</th>@if ($exam->isProctored())<th>Monitoring</th>@endif</tr></thead>
                <tbody>
                    @forelse ($attempts as $attempt)
                        <tr>
                            <td class="text-secondary">{{ $attempts->firstItem() + $loop->index }}</td>
                            <td><a href="{{ route('admin.applications.show', $attempt->application_id) }}">{{ $attempt->application->surname }} {{ $attempt->application->first_name }}</a><div class="small text-secondary">{{ $attempt->application->application_number }}</div></td>
                            <td>
                                <span class="badge {{ $attempt->status->badge() }}">{{ $attempt->status->label() }}</span>
                                @if ($attempt->status === \App\Enums\AttemptStatus::InProgress && auth()->user()->can('exams.edit'))
                                    <form method="POST" action="{{ route('admin.attempts.reset-device', $attempt) }}" class="d-inline" data-confirm="Allow this candidate to continue the test on a different device? Use this only if their device failed.">
                                        @csrf
                                        <button class="btn btn-sm btn-link p-0 ms-1">Unlock device</button>
                                    </form>
                                @endif
                            </td>
                            <td class="small text-nowrap">{{ $attempt->started_at?->format('j M, g:i a') ?? '—' }}</td>
                            <td class="small text-nowrap">{{ $attempt->submitted_at?->format('j M, g:i a') ?? '—' }}</td>
                            <td class="text-end">{{ $attempt->score !== null ? $attempt->score.'/'.$attempt->total_marks : '—' }}</td>
                            <td class="text-end fw-semibold">{{ $attempt->percentage ?? '—' }}</td>
                            <td>
                                @if ($attempt->percentage !== null)
                                    <span class="badge {{ (float) $attempt->percentage >= $exam->pass_mark ? 'bg-green-lt' : 'bg-red-lt' }}">{{ (float) $attempt->percentage >= $exam->pass_mark ? 'Pass' : 'Fail' }}</span>
                                @endif
                            </td>
                            @if ($exam->isProctored())
                                <td class="small text-nowrap">
                                    @if ($attempt->started_at)
                                        <a href="{{ route('admin.attempts.proctoring', $attempt) }}">Review</a>
                                        @if ($attempt->flagged_snapshots_count + $attempt->warning_events_count > 0)
                                            <span class="badge bg-red-lt ms-1">{{ $attempt->flagged_snapshots_count + $attempt->warning_events_count }} flag(s)</span>
                                        @else
                                            <span class="badge bg-green-lt ms-1">No flags</span>
                                        @endif
                                        @if ($exam->require_camera)<div class="text-secondary">{{ $attempt->snapshots_count }} photo(s)</div>@endif
                                    @else
                                        <span class="text-secondary">&mdash;</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-secondary">No candidate has been invited to this test yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($attempts->hasPages())
            <div class="card-footer">{{ $attempts->links() }}</div>
        @endif
    </div>
@endsection
