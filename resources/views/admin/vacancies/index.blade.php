@extends('layouts.admin', ['title' => 'Vacancies'])

@section('actions')
    @can('vacancies.create')
    <a href="{{ route('admin.vacancies.create') }}" class="btn btn-primary"><i class="ti ti-plus me-1"></i> New vacancy</a>
    @endcan
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <form method="GET" class="row g-2 w-100">
                <div class="col-md-6"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search title or reference"></div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">All statuses</option>
                        @foreach (\App\Enums\VacancyStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2"><button class="btn btn-outline-primary">Filter</button><a href="{{ route('admin.vacancies.index') }}" class="btn btn-link">Reset</a></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead><tr><th>Vacancy</th><th>Department</th><th>Window</th><th>Status</th><th class="text-end">Applications</th></tr></thead>
                <tbody>
                    @forelse ($vacancies as $vacancy)
                        <tr>
                            <td><a href="{{ route('admin.vacancies.show', $vacancy) }}" class="fw-semibold">{{ $vacancy->title }}</a><div class="small text-secondary">{{ $vacancy->reference }}</div></td>
                            <td>{{ $vacancy->department->name }}</td>
                            <td class="text-nowrap small">{{ $vacancy->opens_at->format('j M') }} &ndash; {{ $vacancy->closes_at->format('j M Y') }}</td>
                            <td><span class="badge {{ $vacancy->status->badge() }}">{{ $vacancy->status->label() }}</span></td>
                            <td class="text-end"><a href="{{ route('admin.applications.index', ['vacancy' => $vacancy->id]) }}">{{ $vacancy->applications_count }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-secondary">No vacancies found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($vacancies->hasPages())
            <div class="card-footer">{{ $vacancies->links() }}</div>
        @endif
    </div>
@endsection
