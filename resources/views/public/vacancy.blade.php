@extends('layouts.public', ['title' => $vacancy->title])

@section('content')
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Vacancies</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $vacancy->title }}</li>
        </ol>
    </nav>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <span class="badge bg-primary-lt mb-2">{{ $vacancy->category->label() }}</span>
                    <h1 class="mb-1">{{ $vacancy->title }}</h1>
                    <div class="text-secondary mb-4">{{ $vacancy->department->name }}</div>

                    <h3>Job Description</h3>
                    <div class="prose-job mb-4">{!! nl2br(e($vacancy->description)) !!}</div>

                    @if ($vacancy->responsibilities)
                        <h3>Duties and Responsibilities</h3>
                        <div class="prose-job mb-4">{!! nl2br(e($vacancy->responsibilities)) !!}</div>
                    @endif

                    <h3>Qualifications and Requirements</h3>
                    <div class="prose-job mb-4">{!! nl2br(e($vacancy->requirements)) !!}</div>

                    @if ($vacancy->how_to_apply)
                        <h3>Method of Application</h3>
                        <div class="prose-job">{!! nl2br(e($vacancy->how_to_apply)) !!}</div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-5 text-secondary fw-normal">Reference</dt><dd class="col-7">{{ $vacancy->reference }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Type</dt><dd class="col-7">{{ $vacancy->employment_type->label() }}</dd>
                        @if ($vacancy->grade_level)
                            <dt class="col-5 text-secondary fw-normal">Grade / Level</dt><dd class="col-7">{{ $vacancy->grade_level }}</dd>
                        @endif
                        <dt class="col-5 text-secondary fw-normal">Positions</dt><dd class="col-7">{{ $vacancy->positions }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Opens</dt><dd class="col-7">{{ $vacancy->opens_at->format('j F Y') }}</dd>
                        <dt class="col-5 text-secondary fw-normal">Closes</dt><dd class="col-7 mb-0">{{ $vacancy->closes_at->format('j F Y') }}</dd>
                    </dl>
                </div>
                <div class="card-footer">
                    @if ($vacancy->isOpen())
                        <a href="{{ route('applications.create', $vacancy) }}" class="btn btn-primary w-100"><i class="ti ti-send me-1"></i> Apply for this position</a>
                        <div class="text-center small text-secondary mt-2">{{ $vacancy->daysLeft() === 0 ? 'Closes today' : $vacancy->daysLeft().' '.Str::plural('day', $vacancy->daysLeft()).' left' }}</div>
                    @else
                        <div class="alert alert-secondary mb-0 text-center">Applications for this position are closed.</div>
                    @endif
                </div>
            </div>
            <div class="card">
                <div class="card-body small">
                    <h4><i class="ti ti-paperclip me-1"></i> Documents you will need</h4>
                    <ul class="ps-3 mb-0">
                        <li>Curriculum Vitae (PDF)</li>
                        <li>Credentials and certificates in one PDF</li>
                        <li>Recent passport photograph (JPG or PNG)</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection
