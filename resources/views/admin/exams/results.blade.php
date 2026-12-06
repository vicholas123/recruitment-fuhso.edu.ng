@extends('layouts.admin', ['title' => 'Results: '.$exam->title])

@section('pretitle', $exam->vacancy->title.' · pass mark '.$exam->pass_mark.'%')

@section('actions')
    <a href="{{ route('admin.exams.show', $exam) }}" class="btn btn-outline-secondary"><i class="ti ti-arrow-left me-1"></i> Test</a>
    <a href="{{ route('admin.exams.results.export', $exam) }}" class="btn btn-primary"><i class="ti ti-download me-1"></i> Export CSV</a>
@endsection

@section('content')
    <div class="card">
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead><tr><th>#</th><th>Candidate</th><th>Status</th><th>Started</th><th>Submitted</th><th class="text-end">Score</th><th class="text-end">%</th><th>Result</th></tr></thead>
                <tbody>
                    @forelse ($attempts as $attempt)
                        <tr>
                            <td class="text-secondary">{{ $attempts->firstItem() + $loop->index }}</td>
                            <td><a href="{{ route('admin.applications.show', $attempt->application_id) }}">{{ $attempt->application->surname }} {{ $attempt->application->first_name }}</a><div class="small text-secondary">{{ $attempt->application->application_number }}</div></td>
                            <td><span class="badge {{ $attempt->status->badge() }}">{{ $attempt->status->label() }}</span></td>
                            <td class="small text-nowrap">{{ $attempt->started_at?->format('j M, g:i a') ?? '—' }}</td>
                            <td class="small text-nowrap">{{ $attempt->submitted_at?->format('j M, g:i a') ?? '—' }}</td>
                            <td class="text-end">{{ $attempt->score !== null ? $attempt->score.'/'.$attempt->total_marks : '—' }}</td>
                            <td class="text-end fw-semibold">{{ $attempt->percentage ?? '—' }}</td>
                            <td>
                                @if ($attempt->percentage !== null)
                                    <span class="badge {{ (float) $attempt->percentage >= $exam->pass_mark ? 'bg-green-lt' : 'bg-red-lt' }}">{{ (float) $attempt->percentage >= $exam->pass_mark ? 'Pass' : 'Fail' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-secondary">No candidate has been invited to this test yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($attempts->hasPages())
            <div class="card-footer">{{ $attempts->links() }}</div>
        @endif
    </div>
@endsection
