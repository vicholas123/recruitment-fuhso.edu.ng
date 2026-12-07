@extends('layouts.admin', ['title' => $vacancy->title])

@section('pretitle', $vacancy->reference.' · '.$vacancy->department->name)

@section('actions')
    @can('vacancies.edit')
    <a href="{{ route('admin.vacancies.edit', $vacancy) }}" class="btn btn-outline-secondary"><i class="ti ti-pencil me-1"></i> Edit</a>
    @if ($vacancy->status !== \App\Enums\VacancyStatus::Published)
        <form method="POST" action="{{ route('admin.vacancies.publish', $vacancy) }}" data-confirm="Publish this vacancy on the public portal?" data-confirm-button="Yes, publish">
            @csrf
            <button class="btn btn-success"><i class="ti ti-world-upload me-1"></i> Publish</button>
        </form>
    @else
        <form method="POST" action="{{ route('admin.vacancies.close', $vacancy) }}" data-confirm="Close this vacancy? It will stop accepting applications." data-confirm-variant="danger" data-confirm-button="Yes, close it">
            @csrf
            <button class="btn btn-outline-danger"><i class="ti ti-lock me-1"></i> Close</button>
        </form>
    @endif
    @endcan
@endsection

@section('content')
    <div class="row row-cards">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Applications</h3>
                    <div class="card-actions"><a href="{{ route('admin.applications.index', ['vacancy' => $vacancy->id]) }}" class="btn btn-sm btn-primary">Manage applicants</a></div>
                </div>
                <div class="card-body">
                    <div class="row g-2">
                        @foreach (\App\Enums\ApplicationStatus::cases() as $status)
                            <div class="col-6 col-md-3">
                                <a href="{{ route('admin.applications.index', ['vacancy' => $vacancy->id, 'status' => $status->value]) }}" class="card card-sm card-link text-reset">
                                    <div class="card-body">
                                        <div class="h2 mb-0">{{ $statusCounts[$status->value] }}</div>
                                        <div class="small text-secondary">{{ $status->label() }}</div>
                                    </div>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">Advert</h3></div>
                <div class="card-body">
                    <p class="text-secondary">{{ $vacancy->summary }}</p>
                    <h4>Job description</h4>
                    <div class="mb-3">{!! nl2br(e($vacancy->description)) !!}</div>
                    @if ($vacancy->responsibilities)
                        <h4>Duties and responsibilities</h4>
                        <div class="mb-3">{!! nl2br(e($vacancy->responsibilities)) !!}</div>
                    @endif
                    <h4>Qualifications and requirements</h4>
                    <div class="mb-3">{!! nl2br(e($vacancy->requirements)) !!}</div>
                    @if ($vacancy->how_to_apply)
                        <h4>Method of application</h4>
                        <div>{!! nl2br(e($vacancy->how_to_apply)) !!}</div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <dl class="row mb-0 small">
                        <dt class="col-5 fw-normal text-secondary">Status</dt><dd class="col-7"><span class="badge {{ $vacancy->status->badge() }}">{{ $vacancy->status->label() }}</span></dd>
                        <dt class="col-5 fw-normal text-secondary">Category</dt><dd class="col-7">{{ $vacancy->category->label() }}</dd>
                        <dt class="col-5 fw-normal text-secondary">Type</dt><dd class="col-7">{{ $vacancy->employment_type->label() }}</dd>
                        <dt class="col-5 fw-normal text-secondary">Grade</dt><dd class="col-7">{{ $vacancy->grade_level ?: '—' }}</dd>
                        <dt class="col-5 fw-normal text-secondary">Positions</dt><dd class="col-7">{{ $vacancy->positions ?? 'Not stated' }}</dd>
                        <dt class="col-5 fw-normal text-secondary">Opens</dt><dd class="col-7">{{ $vacancy->opens_at->format('j M Y') }}</dd>
                        <dt class="col-5 fw-normal text-secondary">Closes</dt><dd class="col-7">{{ $vacancy->closes_at->format('j M Y') }}</dd>
                        <dt class="col-5 fw-normal text-secondary">Published</dt><dd class="col-7 mb-0">{{ $vacancy->published_at?->format('j M Y, g:i a') ?? '—' }}</dd>
                    </dl>
                </div>
                @if ($vacancy->isOpen())
                    <div class="card-footer"><a href="{{ route('vacancies.show', $vacancy) }}" target="_blank" rel="noopener" class="small"><i class="ti ti-external-link"></i> View on public portal</a></div>
                @endif
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">CBT tests</h3>
                    @can('exams.create')
                    <div class="card-actions"><a href="{{ route('admin.exams.create', ['vacancy' => $vacancy->id]) }}" class="btn btn-sm btn-outline-primary"><i class="ti ti-plus"></i> New test</a></div>
                    @endcan
                </div>
                <div class="list-group list-group-flush">
                    @forelse ($vacancy->exams as $exam)
                        <a href="{{ route('admin.exams.show', $exam) }}" class="list-group-item list-group-item-action">
                            <div class="fw-semibold">{{ $exam->title }}</div>
                            <div class="small text-secondary">{{ $exam->questions_count }} questions &middot; {{ $exam->attempts_count }} invited &middot; {{ $exam->is_active ? 'Active' : 'Inactive' }}</div>
                        </a>
                    @empty
                        <div class="list-group-item text-secondary small">No test set for this vacancy.</div>
                    @endforelse
                </div>
            </div>

            @if ($statusCounts->sum() === 0 && auth()->user()->can('vacancies.delete'))
                <form method="POST" action="{{ route('admin.vacancies.destroy', $vacancy) }}" data-confirm="Delete this vacancy permanently?" class="text-end">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-link text-danger btn-sm">Delete vacancy</button>
                </form>
            @endif
        </div>
    </div>
@endsection
