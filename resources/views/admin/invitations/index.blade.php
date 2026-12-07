@extends('layouts.admin', ['title' => 'Invite Candidates'])

@section('pretitle', 'Bulk invitations from a CSV file')

@section('actions')
    <a href="{{ route('admin.invitations.template') }}" class="btn btn-outline-secondary"><i class="ti ti-download me-1"></i> Example CSV</a>
@endsection

@php
    $activeType = old('type', 'apply');
    $forms = [
        'apply' => [
            'tab' => 'Invite to apply',
            'icon' => 'ti-file-text',
            'intro' => 'Each person receives an email inviting them to apply for the vacancy, with a link to the application form that already has their name, email and phone filled in. They still upload their own CV, credentials and photograph.',
            'subject' => 'Invitation to Apply for a Position at '.config('recruitment.short_name'),
            'body' => 'The '.config('recruitment.institution').' invites you to apply for the position below. If you are interested, please complete the online application form before the closing date.',
            'button' => 'Send invitations to apply',
        ],
        'cbt' => [
            'tab' => 'Invite to a CBT test',
            'icon' => 'ti-device-desktop-analytics',
            'intro' => 'Each person is added as a candidate for the test\'s vacancy (marked "Invited", without a CV or documents) and receives the CBT invitation with their personal test link, application number, test window and instructions. People who have already applied for that vacancy are invited with their existing application.',
            'subject' => 'Invitation to Computer-Based Test',
            'body' => "You have been invited to sit a Computer-Based Test (CBT) for the position below.\n\nThe date and time of the test, your personal link and instructions to help you prepare are set out below. Please read them carefully.",
            'button' => 'Send CBT invitations',
        ],
    ];
@endphp

@section('content')
    @can('applications.create')
    <div class="row row-cards">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">
                    <ul class="nav nav-tabs card-header-tabs" role="tablist">
                        @foreach ($forms as $type => $form)
                            <li class="nav-item" role="presentation">
                                <a href="#invite-{{ $type }}" class="nav-link {{ $activeType === $type ? 'active' : '' }}" data-bs-toggle="tab" role="tab" aria-selected="{{ $activeType === $type ? 'true' : 'false' }}"><i class="ti {{ $form['icon'] }} me-1"></i> {{ $form['tab'] }}</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <div class="tab-content">
                    @foreach ($forms as $type => $form)
                        <form method="POST" action="{{ route('admin.invitations.store') }}" enctype="multipart/form-data" id="invite-{{ $type }}" class="tab-pane {{ $activeType === $type ? 'active show' : '' }}" role="tabpanel">
                            @csrf
                            <input type="hidden" name="type" value="{{ $type }}">
                            <div class="card-body">
                                <p class="text-secondary">{{ $form['intro'] }}</p>
                                @if ($type === 'apply')
                                    @if ($vacancies->isEmpty())
                                        <div class="alert alert-warning">No vacancy is open for applications at the moment. Publish a vacancy first.</div>
                                    @endif
                                    <x-form.select name="vacancy_id" label="Vacancy" :options="$vacancies->mapWithKeys(fn ($vacancy) => [$vacancy->id => $vacancy->title.' ('.$vacancy->reference.') · closes '.$vacancy->closes_at->format('j M Y')])" :value="$activeType === $type ? old('vacancy_id') : null" required placeholder="Choose an open vacancy" />
                                @else
                                    <x-form.select name="exam_id" label="CBT test" :options="$exams->mapWithKeys(fn ($exam) => [$exam->id => $exam->title.' · '.$exam->vacancy->title.' ('.$exam->vacancy->reference.') · '.$exam->available_from->format('j M Y').($exam->is_active ? '' : ' · inactive')])" :value="$activeType === $type ? old('exam_id') : null" required placeholder="Choose a test" />
                                @endif
                                <div class="mb-3">
                                    <label class="form-label required" for="file-{{ $type }}">Candidates (CSV file)</label>
                                    <input type="file" name="file" id="file-{{ $type }}" accept=".csv,text/csv" class="form-control {{ $activeType === $type && $errors->has('file') ? 'is-invalid' : '' }}" required>
                                    @if ($activeType === $type)
                                        @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    @endif
                                    <div class="form-hint">Columns: {{ implode(', ', \App\Services\CandidateInviter::COLUMNS) }}. Surname, first name and email are required. Up to {{ \App\Services\CandidateInviter::MAX_ROWS }} people per file. <a href="{{ route('admin.invitations.template') }}">Download the example</a>.</div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label required" for="subject-{{ $type }}">Email subject</label>
                                    <input type="text" name="subject" id="subject-{{ $type }}" value="{{ $activeType === $type ? old('subject', $form['subject']) : $form['subject'] }}" maxlength="200" class="form-control" required>
                                </div>
                                <div class="mb-0">
                                    <label class="form-label required" for="body-{{ $type }}">Message</label>
                                    <textarea name="body" id="body-{{ $type }}" rows="5" class="form-control" required>{{ $activeType === $type ? old('body', $form['body']) : $form['body'] }}</textarea>
                                    <div class="form-hint">Starts with "Dear [title] [surname],". {{ $type === 'apply' ? 'The position, closing date and the Apply button are added below your message.' : 'The position, application number, test window, link and instructions are added below your message.' }}</div>
                                </div>
                            </div>
                            <div class="card-footer text-end">
                                <button class="btn btn-primary"><i class="ti ti-send me-1"></i> {{ $form['button'] }}</button>
                            </div>
                        </form>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Preparing the CSV file</h3></div>
                <div class="card-body">
                    <ol class="mb-0 ps-3">
                        <li class="mb-2">Download the <a href="{{ route('admin.invitations.template') }}">example CSV</a> and open it in Excel or Google Sheets.</li>
                        <li class="mb-2">Replace the three example rows with your candidates, one person per row. Keep the first row (the column names) as it is.</li>
                        <li class="mb-2"><strong>title</strong> is optional: {{ implode(', ', \App\Http\Requests\StoreApplicationRequest::TITLES) }}. <strong>other_names</strong> and <strong>phone</strong> are optional.</li>
                        <li class="mb-2">Save as <strong>CSV (Comma delimited)</strong>. If Excel removes the leading 0 from phone numbers, that is corrected automatically.</li>
                        <li>Rows with a problem are listed after sending; the other rows are still sent. Uploading the same file again does not send a second email to people already invited.</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    @endcan

    <div class="card mt-3">
        <div class="card-header"><h3 class="card-title">Invitations sent</h3></div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead><tr><th>Sent</th><th>Candidate</th><th>Invited to</th><th>Progress</th><th>By</th></tr></thead>
                <tbody>
                    @forelse ($invitations as $invitation)
                        <tr>
                            <td class="small text-nowrap">{{ $invitation->created_at->format('j M Y, g:i a') }}</td>
                            <td>{{ trim($invitation->title.' '.$invitation->fullName()) }}<div class="small text-secondary">{{ $invitation->email }}@if ($invitation->phone) &middot; {{ $invitation->phone }}@endif</div></td>
                            <td class="small">
                                @if ($invitation->type === \App\Models\CandidateInvitation::CBT)
                                    <span class="badge bg-indigo-lt">CBT</span> {{ $invitation->exam?->title ?? 'Deleted test' }}
                                @else
                                    <span class="badge bg-blue-lt">Apply</span>
                                @endif
                                <div class="text-secondary">{{ $invitation->vacancy->title }} ({{ $invitation->vacancy->reference }})</div>
                            </td>
                            <td class="small">
                                @if ($invitation->application)
                                    <a href="{{ route('admin.applications.show', $invitation->application) }}">{{ $invitation->application->application_number }}</a>
                                    <div><span class="badge {{ $invitation->application->status->badge() }}">{{ $invitation->application->status->label() }}</span></div>
                                @elseif ($invitation->type === \App\Models\CandidateInvitation::APPLY)
                                    <span class="text-secondary">Not applied yet</span>
                                @else
                                    <span class="text-secondary">Candidate deleted</span>
                                @endif
                            </td>
                            <td class="small">{{ $invitation->inviter?->name ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-secondary">No invitations have been sent yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($invitations->hasPages())
            <div class="card-footer">{{ $invitations->links() }}</div>
        @endif
    </div>
@endsection
