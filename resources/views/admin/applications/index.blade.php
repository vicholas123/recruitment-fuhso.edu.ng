@extends('layouts.admin', ['title' => $vacancy ? 'Applicants: '.$vacancy->title : 'Applications'])

@section('pretitle', $vacancy?->reference ?? 'All vacancies')

@section('actions')
    @can('applications.create')
        <a href="{{ route('admin.invitations.index') }}" class="btn btn-outline-secondary"><i class="ti ti-user-plus me-1"></i> Invite from CSV</a>
    @endcan
    <a href="{{ route('admin.applications.export', request()->query()) }}" class="btn btn-outline-secondary"><i class="ti ti-download me-1"></i> Export CSV</a>
    @can('applications.delete')
        <form method="POST" action="{{ route('admin.applications.destroy-many') }}" class="d-inline"
              data-submit-checked="input[name='application_ids[]']"
              data-none-selected="Tick the applicants you want to delete first."
              data-confirm-template="Delete :count selected application(s)? Their CV, credentials, photo, messages and any test records will be permanently removed. This cannot be undone."
              data-confirm-title="Delete applicants?">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-outline-danger"><i class="ti ti-trash me-1"></i> Delete selected</button>
        </form>
    @endcan
    @can('applications.edit')
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#notify-modal"><i class="ti ti-mail me-1"></i> Notify selected</button>
    @endcan
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <form method="GET" class="row g-2 w-100">
                <div class="col-md-4">
                    <select name="vacancy" class="form-select" onchange="this.form.submit()">
                        <option value="">All vacancies</option>
                        @foreach ($vacancies as $option)
                            <option value="{{ $option->id }}" @selected($vacancy?->id === $option->id)>{{ $option->title }} ({{ $option->reference }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">All stages</option>
                        @foreach (\App\Enums\ApplicationStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Name, email, phone or app. no."></div>
                <div class="col-md-2 d-flex gap-2"><button class="btn btn-outline-primary">Filter</button><a href="{{ route('admin.applications.index') }}" class="btn btn-link px-1">Reset</a></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                    <tr>
                        <th class="w-1"><input type="checkbox" class="form-check-input" data-check-all="input[name='application_ids[]']" aria-label="Select all"></th>
                        <th>Applicant</th>
                        @unless ($vacancy)<th>Vacancy</th>@endunless
                        <th>Qualification</th>
                        <th class="text-center">Exp.</th>
                        <th>Stage</th>
                        <th class="text-end">CBT</th>
                        <th>Applied</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($applications as $application)
                        <tr>
                            <td><input type="checkbox" class="form-check-input" name="application_ids[]" value="{{ $application->id }}" form="notify-form" aria-label="Select"></td>
                            <td>
                                <a href="{{ route('admin.applications.show', $application) }}" class="fw-semibold">{{ $application->surname }} {{ $application->first_name }} {{ $application->other_names }}</a>
                                @if ($application->wasInvitedDirectly())<span class="badge bg-indigo-lt ms-1" title="Added by invitation, did not fill the application form">Invited</span>@endif
                                <div class="small text-secondary">{{ $application->application_number }} &middot; {{ $application->email }}</div>
                            </td>
                            @unless ($vacancy)<td class="small">{{ $application->vacancy->title }}@if ($application->department_applied)<div class="text-secondary">{{ $application->department_applied }}</div>@endif</td>@endunless
                            <td class="small">{{ $application->highest_qualification }}<div class="text-secondary">{{ $application->discipline }}</div>@if ($vacancy && $application->department_applied)<div class="text-secondary">Dept: {{ $application->department_applied }}</div>@endif</td>
                            <td class="text-center">{{ $application->wasInvitedDirectly() ? '—' : $application->years_of_experience }}</td>
                            <td><span class="badge {{ $application->status->badge() }}">{{ $application->status->label() }}</span></td>
                            <td class="text-end">{{ $application->cbt_score !== null ? $application->cbt_score.'%' : '—' }}</td>
                            <td class="text-nowrap small">{{ $application->created_at->format('j M Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-secondary">No applications match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex justify-content-between align-items-center">
            <span class="small text-secondary">{{ $applications->total() }} application(s)</span>
            {{ $applications->links() }}
        </div>
    </div>

    @can('applications.edit')
        @include('admin.applications._notify-modal', ['exams' => $exams])
    @endcan
@endsection
