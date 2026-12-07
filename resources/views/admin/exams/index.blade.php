@extends('layouts.admin', ['title' => 'CBT Tests'])

@section('actions')
    @can('exams.create')
        <a href="{{ route('admin.exams.create') }}" class="btn btn-primary"><i class="ti ti-plus me-1"></i> New test</a>
    @endcan
@endsection

@section('content')
    <div class="card">
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead><tr><th>Test</th><th>Vacancy</th><th>Window</th><th class="text-center">Questions</th><th class="text-center">Invited</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($exams as $exam)
                        <tr>
                            <td><a href="{{ route('admin.exams.show', $exam) }}" class="fw-semibold">{{ $exam->title }}</a><div class="small text-secondary">{{ $exam->duration_minutes }} min &middot; pass mark {{ $exam->pass_mark }}%</div></td>
                            <td class="small">{{ $exam->vacancy->title }}<div class="text-secondary">{{ $exam->vacancy->reference }}</div></td>
                            <td class="small text-nowrap">{{ $exam->available_from->format('j M Y, g:i a') }}<br>{{ $exam->available_until->format('j M Y, g:i a') }}</td>
                            <td class="text-center">{{ $exam->questions_count }}</td>
                            <td class="text-center"><a href="{{ route('admin.exams.results', $exam) }}">{{ $exam->attempts_count }}</a></td>
                            <td><span class="badge {{ $exam->is_active ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $exam->is_active ? 'Active' : 'Inactive' }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-secondary">No CBT tests yet. Create a test for a vacancy, add questions, then invite shortlisted applicants from the Applications page.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($exams->hasPages())
            <div class="card-footer">{{ $exams->links() }}</div>
        @endif
    </div>
@endsection
