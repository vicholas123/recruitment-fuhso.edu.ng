@extends('layouts.admin', ['title' => $exam->title])

@section('pretitle', $exam->vacancy->title.' · '.$exam->vacancy->reference)

@section('actions')
    <a href="{{ route('admin.exams.results', $exam) }}" class="btn btn-outline-secondary"><i class="ti ti-chart-bar me-1"></i> Results</a>
    @can('exams.edit')
    <form method="POST" action="{{ route('admin.exams.results.visibility', $exam) }}" class="d-inline"
          data-confirm="{{ $exam->show_results ? 'Hide results from candidates? They will no longer see their score after submitting or on their status page.' : 'Show results to candidates? Everyone who has submitted will see their score and percentage on their status page, and new candidates will see it as soon as they submit.' }}"
          data-confirm-title="{{ $exam->show_results ? 'Hide results?' : 'Show results?' }}"
          data-confirm-button="{{ $exam->show_results ? 'Hide results' : 'Show results' }}">
        @csrf
        <button class="btn {{ $exam->show_results ? 'btn-success' : 'btn-outline-secondary' }}"><i class="ti {{ $exam->show_results ? 'ti-eye' : 'ti-eye-off' }} me-1"></i> Results to candidates: {{ $exam->show_results ? 'On' : 'Off' }}</button>
    </form>
    <a href="{{ route('admin.exams.edit', $exam) }}" class="btn btn-outline-secondary"><i class="ti ti-settings me-1"></i> Settings</a>
    @endcan
    @can('applications.edit')
        <a href="{{ route('admin.applications.index', ['vacancy' => $exam->vacancy_id, 'status' => 'shortlisted']) }}" class="btn btn-primary"><i class="ti ti-mail me-1"></i> Invite candidates</a>
    @endcan
@endsection

@section('content')
    <div class="row row-cards mb-3">
        <div class="col-md-3"><div class="card card-sm"><div class="card-body"><div class="text-secondary small">Status</div><div class="fw-semibold">{{ $exam->is_active ? 'Active' : 'Inactive' }}</div>
            <div class="small mt-1">
                @if ($exam->require_camera)<span class="badge bg-purple-lt">Camera</span>@endif
                @if ($exam->monitor_noise)<span class="badge bg-purple-lt">Noise</span>@endif
                @if ($exam->block_second_screen)<span class="badge bg-purple-lt">Single screen</span>@endif
                @unless ($exam->isProctored())<span class="text-secondary">No monitoring</span>@endunless
            </div>
        </div></div></div>
        <div class="col-md-3"><div class="card card-sm"><div class="card-body"><div class="text-secondary small">Questions in bank</div><div class="fw-semibold">{{ $exam->questions_count }} (each candidate gets {{ $exam->questionCount() }})</div></div></div></div>
        <div class="col-md-3"><div class="card card-sm"><div class="card-body"><div class="text-secondary small">Duration / pass mark</div><div class="fw-semibold">{{ $exam->duration_minutes }} min / {{ $exam->pass_mark }}%</div></div></div></div>
        <div class="col-md-3"><div class="card card-sm"><div class="card-body"><div class="text-secondary small">Window</div><div class="fw-semibold small">{{ $exam->available_from->format('j M, g:i a') }} &ndash; {{ $exam->available_until->format('j M Y, g:i a') }}</div></div></div></div>
    </div>

    @if ($exam->available_until->isPast())
        <div class="alert alert-danger">
            <div class="d-flex"><i class="ti ti-clock-off icon alert-icon"></i>
                <div>The test window ended on {{ $exam->available_until->format('j M Y, g:i a') }}. Candidates can no longer start this test. To reopen it, set a later closing time in <a href="{{ route('admin.exams.edit', $exam) }}">Settings</a>; invited candidates keep the same link.</div>
            </div>
        </div>
    @elseif ($exam->available_from->isFuture())
        <div class="alert alert-info">
            <div class="d-flex"><i class="ti ti-clock icon alert-icon"></i>
                <div>The test opens on {{ $exam->available_from->format('j M Y, g:i a') }}. Candidates who open their link before then are asked to come back at that time.</div>
            </div>
        </div>
    @endif

    @if (! $exam->is_active)
        <div class="alert alert-warning">This test is inactive. Candidates who open their link will be told it is not open yet. Turn it on in <a href="{{ route('admin.exams.edit', $exam) }}">Settings</a> when the questions are ready.</div>
    @endif

    <div class="row row-cards">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Question bank</h3></div>
                <div class="list-group list-group-flush">
                    @forelse ($questions as $index => $question)
                        @if ($index === 0 || $questions[$index - 1]->section !== $question->section)
                            <div class="list-group-item bg-light fw-bold text-uppercase small">{{ $question->section ?? 'No section' }} <span class="text-secondary fw-normal">({{ $questions->where('section', $question->section)->count() }})</span></div>
                        @endif
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between gap-2">
                                <div class="fw-semibold">{{ $index + 1 }}. {!! nl2br(e($question->body)) !!}</div>
                                <div class="text-nowrap">
                                    <span class="badge bg-secondary-lt">{{ $question->mark }} {{ Str::plural('mark', $question->mark) }}</span>
                                    @can('exams.edit')
                                    <a href="{{ route('admin.questions.edit', $question) }}" class="btn btn-sm btn-ghost-secondary" title="Edit"><i class="ti ti-pencil"></i></a>
                                    <form method="POST" action="{{ route('admin.questions.destroy', $question) }}" class="d-inline" data-confirm="Delete this question?">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-ghost-danger" title="Delete"><i class="ti ti-trash"></i></button>
                                    </form>
                                    @endcan
                                </div>
                            </div>
                            <ol type="A" class="mb-0 mt-1 small">
                                @foreach ($question->options as $option)
                                    <li class="{{ $option->is_correct ? 'text-success fw-semibold' : '' }}">{{ $option->body }} @if ($option->is_correct)<i class="ti ti-check"></i>@endif</li>
                                @endforeach
                            </ol>
                        </div>
                    @empty
                        <div class="list-group-item text-secondary">No questions yet. Add them one by one or import a CSV file.</div>
                    @endforelse
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            @can('exams.edit')
            <form method="POST" action="{{ route('admin.exams.questions.store', $exam) }}" class="card">
                @csrf
                <div class="card-header"><h3 class="card-title">Add question</h3></div>
                <div class="card-body">@include('admin.exams._question-fields')</div>
                <div class="card-footer text-end"><button class="btn btn-primary">Add question</button></div>
            </form>

            <form method="POST" action="{{ route('admin.exams.questions.import', $exam) }}" enctype="multipart/form-data" class="card">
                @csrf
                <div class="card-header"><h3 class="card-title">Import from CSV</h3></div>
                <div class="card-body">
                    <p class="small text-secondary">Columns: section, question, option_a to option_e, answer (A&ndash;E), mark. The section column is optional (e.g. Numerical Reasoning, Verbal Reasoning). Fill it in Excel and save as <strong>CSV UTF-8</strong>. <a href="{{ route('admin.exams.questions.template') }}">Download template with examples</a></p>
                    <input type="file" name="file" accept=".csv,text/csv" class="form-control" required>
                </div>
                <div class="card-footer text-end"><button class="btn btn-outline-primary"><i class="ti ti-upload me-1"></i> Import</button></div>
            </form>
            @endcan

            @if ($exam->attempts_count === 0 && auth()->user()->can('exams.delete'))
                <form method="POST" action="{{ route('admin.exams.destroy', $exam) }}" data-confirm="Delete this test and all its questions?" class="text-end">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-link text-danger btn-sm">Delete test</button>
                </form>
            @endif
        </div>
    </div>
@endsection
