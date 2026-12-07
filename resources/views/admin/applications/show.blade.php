@extends('layouts.admin', ['title' => $application->fullName()])

@section('pretitle', $application->application_number.' · '.$application->vacancy->title)

@section('actions')
    <a href="{{ route('admin.applications.index', ['vacancy' => $application->vacancy_id]) }}" class="btn btn-outline-secondary"><i class="ti ti-arrow-left me-1"></i> Applicants</a>
    @can('applications.delete')
        <form method="POST" action="{{ route('admin.applications.destroy', $application) }}" class="d-inline"
              data-confirm="Delete the application of {{ $application->fullName() }} ({{ $application->application_number }})? Their CV, credentials, photo, messages and any test records will be permanently removed. This cannot be undone."
              data-confirm-title="Delete applicant?">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-outline-danger"><i class="ti ti-trash me-1"></i> Delete</button>
        </form>
    @endcan
    @can('applications.edit')
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#notify-modal"><i class="ti ti-mail me-1"></i> Send notification</button>
    @endcan
@endsection

@section('content')
    <div class="row row-cards">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex gap-3 align-items-start">
                        @if ($application->photo_path)
                            <img src="{{ route('admin.applications.document', [$application, 'photo']) }}" alt="Passport photograph" class="rounded border" style="width: 110px; height: 130px; object-fit: cover">
                        @else
                            <span class="avatar avatar-xl rounded border" style="width: 110px; height: 130px">{{ mb_substr($application->first_name, 0, 1) }}{{ mb_substr($application->surname, 0, 1) }}</span>
                        @endif
                        <div class="flex-fill">
                            <h3 class="mb-1">{{ $application->fullName() }}</h3>
                            <div class="text-secondary mb-2"><i class="ti ti-mail"></i> {{ $application->email }}@if ($application->phone) &nbsp; <i class="ti ti-phone"></i> {{ $application->phone }}@endif</div>
                            <span class="badge {{ $application->status->badge() }}">{{ $application->status->label() }}</span>
                            @if ($application->cbt_score !== null)
                                <span class="badge bg-blue-lt">CBT {{ $application->cbt_score }}%</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            @if ($application->wasInvitedDirectly())
                <div class="alert alert-info">
                    <div class="d-flex"><i class="ti ti-user-plus icon alert-icon"></i>
                        <div>This candidate was added by invitation on {{ $application->created_at->format('j M Y') }} and did not fill the application form, so there are no personal details, qualifications or documents on record.</div>
                    </div>
                </div>
            @else
            <div class="card">
                <div class="card-header"><h3 class="card-title">Personal details</h3></div>
                <div class="card-body">
                    <div class="datagrid">
                        @if ($application->department_applied)
                            <div class="datagrid-item" style="grid-column: 1 / -1"><div class="datagrid-title">Department applied to</div><div class="datagrid-content fw-bold">{{ $application->department_applied }}</div></div>
                        @endif
                        <div class="datagrid-item"><div class="datagrid-title">Gender</div><div class="datagrid-content">{{ ucfirst($application->gender) }}</div></div>
                        <div class="datagrid-item"><div class="datagrid-title">Date of birth</div><div class="datagrid-content">{{ $application->date_of_birth->format('j M Y') }} ({{ $application->date_of_birth->age }} yrs)</div></div>
                        <div class="datagrid-item"><div class="datagrid-title">Marital status</div><div class="datagrid-content">{{ ucfirst($application->marital_status ?? '—') }}</div></div>
                        <div class="datagrid-item"><div class="datagrid-title">Nationality</div><div class="datagrid-content">{{ $application->nationality }}</div></div>
                        <div class="datagrid-item"><div class="datagrid-title">State of origin</div><div class="datagrid-content">{{ $application->state_of_origin }}</div></div>
                        <div class="datagrid-item"><div class="datagrid-title">LGA</div><div class="datagrid-content">{{ $application->lga }}</div></div>
                        <div class="datagrid-item" style="grid-column: 1 / -1"><div class="datagrid-title">Address</div><div class="datagrid-content">{{ $application->address }}</div></div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">Education and experience</h3></div>
                <div class="card-body">
                    <div class="datagrid mb-3">
                        <div class="datagrid-item"><div class="datagrid-title">Highest qualification</div><div class="datagrid-content">{{ $application->highest_qualification }}</div></div>
                        <div class="datagrid-item"><div class="datagrid-title">Discipline</div><div class="datagrid-content">{{ $application->discipline }}</div></div>
                        <div class="datagrid-item"><div class="datagrid-title">Institution</div><div class="datagrid-content">{{ $application->institution }} ({{ $application->graduation_year }})</div></div>
                        <div class="datagrid-item"><div class="datagrid-title">Experience</div><div class="datagrid-content">{{ $application->years_of_experience }} year(s)</div></div>
                        <div class="datagrid-item"><div class="datagrid-title">Current employer</div><div class="datagrid-content">{{ $application->current_employer ?: '—' }}</div></div>
                        <div class="datagrid-item"><div class="datagrid-title">Current position</div><div class="datagrid-content">{{ $application->current_position ?: '—' }}</div></div>
                        <div class="datagrid-item" style="grid-column: 1 / -1"><div class="datagrid-title">Professional registration</div><div class="datagrid-content">{{ $application->professional_body ?: '—' }}</div></div>
                    </div>
                    @if ($application->cover_letter)
                        <h4>Cover letter</h4>
                        <div class="text-secondary">{!! nl2br(e($application->cover_letter)) !!}</div>
                    @endif
                </div>
            </div>

            @endif

            <div class="card">
                <div class="card-header"><h3 class="card-title">Notices sent</h3></div>
                <div class="list-group list-group-flush">
                    @forelse ($application->messages as $message)
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between">
                                <strong>{{ $message->subject }}</strong>
                                <span class="small text-secondary">{{ $message->created_at->format('j M Y, g:i a') }}</span>
                            </div>
                            <div class="small text-secondary mb-1">By {{ $message->sender?->name ?? 'System' }}@if ($message->status_set) &middot; stage: {{ $message->status_set->label() }}@endif</div>
                            <div>{!! nl2br(e($message->body)) !!}</div>
                        </div>
                    @empty
                        <div class="list-group-item text-secondary">No notice has been sent to this applicant.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            @unless ($application->wasInvitedDirectly())
            <div class="card">
                <div class="card-header"><h3 class="card-title">Documents</h3></div>
                <div class="list-group list-group-flush">
                    <a href="{{ route('admin.applications.document', [$application, 'cv']) }}" target="_blank" class="list-group-item list-group-item-action"><i class="ti ti-file-text me-2"></i> Curriculum Vitae</a>
                    <a href="{{ route('admin.applications.document', [$application, 'credentials']) }}" target="_blank" class="list-group-item list-group-item-action"><i class="ti ti-certificate me-2"></i> Credentials</a>
                    <a href="{{ route('admin.applications.document', [$application, 'photo']) }}" target="_blank" class="list-group-item list-group-item-action"><i class="ti ti-photo me-2"></i> Passport photograph</a>
                </div>
            </div>

            @endunless

            @can('applications.edit')
            <form method="POST" action="{{ route('admin.applications.update', $application) }}" class="card">
                @csrf
                @method('PUT')
                <div class="card-header"><h3 class="card-title">Review</h3></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Stage</label>
                        <select name="status" class="form-select">
                            @if (! in_array($application->status, \App\Enums\ApplicationStatus::manual(), true))
                                <option value="" disabled selected>{{ $application->status->label() }}</option>
                            @endif
                            @foreach (\App\Enums\ApplicationStatus::manual() as $status)
                                <option value="{{ $status->value }}" @selected($application->status === $status)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-form.input name="admin_note" type="textarea" rows="4" label="Internal note (not shown to applicant)" :value="$application->admin_note" class="mb-0" />
                </div>
                <div class="card-footer text-end"><button class="btn btn-primary">Save review</button></div>
            </form>
            @endcan

            @if ($application->attempts->isNotEmpty())
                <div class="card">
                    <div class="card-header"><h3 class="card-title">CBT</h3></div>
                    <div class="list-group list-group-flush">
                        @foreach ($application->attempts as $attempt)
                            <div class="list-group-item">
                                <div class="fw-semibold">{{ $attempt->exam->title }}</div>
                                <div class="small">
                                    <span class="badge {{ $attempt->status->badge() }}">{{ $attempt->status->label() }}</span>
                                    @if ($attempt->percentage !== null)
                                        {{ $attempt->score }}/{{ $attempt->total_marks }} ({{ $attempt->percentage }}%)
                                    @endif
                                </div>
                                <div class="small text-secondary">Invited {{ $attempt->invited_at?->format('j M Y, g:i a') }}@if ($attempt->submitted_at) &middot; submitted {{ $attempt->submitted_at->format('j M Y, g:i a') }}@endif</div>
                                @if ($attempt->exam->isProctored() && $attempt->started_at)
                                    <a href="{{ route('admin.attempts.proctoring', $attempt) }}" class="small">Review monitoring</a>
                                @endif
                                @if ($attempt->status === \App\Enums\AttemptStatus::InProgress && auth()->user()->can('exams.edit'))
                                    <form method="POST" action="{{ route('admin.attempts.reset-device', $attempt) }}" class="mt-2" data-confirm="Allow this candidate to continue the test on a different device? Use this only if their device failed.">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-warning"><i class="ti ti-device-desktop me-1"></i> Unlock device</button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-body small text-secondary">
                    Applied {{ $application->created_at->format('j M Y, g:i a') }}<br>
                    Stage last changed {{ $application->status_changed_at?->format('j M Y, g:i a') ?? '—' }}
                </div>
            </div>
        </div>
    </div>

    @can('applications.edit')
        @include('admin.applications._notify-modal', ['exams' => $exams, 'singleApplicationId' => $application->id])
    @endcan
@endsection
