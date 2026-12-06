@extends('layouts.public')

@section('hero')
    <section class="hero bg-fuhso">
        <div class="container-xl">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <div class="text-uppercase small fw-semibold text-gold mb-2">Careers at {{ config('recruitment.short_name') }}</div>
                    <h1 class="mb-3">Join the {{ config('recruitment.institution') }}</h1>
                    <p class="lead mb-0 text-white" style="opacity: .85">Explore current academic, clinical and administrative vacancies and apply online. Applications are free of charge.</p>
                </div>
                <div class="col-lg-4 d-none d-lg-block">
                    <div class="row g-3 text-center">
                        <div class="col-6">
                            <div class="border border-white border-opacity-25 rounded-3 p-3">
                                <div class="h1 mb-0">{{ $openCount }}</div>
                                <div class="small opacity-75">Open vacancies</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="border border-white border-opacity-25 rounded-3 p-3">
                                <div class="h1 mb-0">{{ $positionCount }}</div>
                                <div class="small opacity-75">Positions</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <div class="container-xl hero-search">
        <form method="GET" action="{{ route('home') }}" class="card card-body shadow-sm">
            <div class="row g-2">
                <div class="col-lg-4">
                    <div class="input-icon">
                        <span class="input-icon-addon"><i class="ti ti-search"></i></span>
                        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Job title, reference or department" aria-label="Search">
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <select name="department" class="form-select" aria-label="Department">
                        <option value="">All departments</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected(($filters['department'] ?? null) == $department->id)>{{ $department->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-2">
                    <select name="category" class="form-select" aria-label="Staff category">
                        <option value="">All categories</option>
                        @foreach (\App\Enums\JobCategory::cases() as $category)
                            <option value="{{ $category->value }}" @selected(($filters['category'] ?? null) === $category->value)>{{ $category->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-2">
                    <select name="type" class="form-select" aria-label="Employment type">
                        <option value="">All types</option>
                        @foreach (\App\Enums\EmploymentType::cases() as $type)
                            <option value="{{ $type->value }}" @selected(($filters['type'] ?? null) === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-1 d-grid">
                    <button class="btn btn-primary" type="submit">Search</button>
                </div>
            </div>
        </form>
    </div>
@endsection

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h2 class="mb-0">Current Vacancies</h2>
        <span class="text-secondary small">{{ $vacancies->total() }} {{ Str::plural('vacancy', $vacancies->total()) }} found</span>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            @forelse ($vacancies as $vacancy)
                <div class="card job-card mb-3">
                    <div class="card-body">
                        <div class="d-flex flex-column flex-sm-row justify-content-between gap-2">
                            <div>
                                <h3 class="card-title mb-1">
                                    <a href="{{ route('vacancies.show', $vacancy) }}" class="text-reset">{{ $vacancy->title }}</a>
                                </h3>
                                <div class="text-secondary mb-2">{{ $vacancy->department->name }}</div>
                            </div>
                            <div class="text-sm-end">
                                <span class="badge bg-primary-lt">{{ $vacancy->category->label() }}</span>
                            </div>
                        </div>
                        <p class="mb-2">{{ $vacancy->summary }}</p>
                        <div class="job-meta d-flex flex-wrap gap-3">
                            <span><i class="ti ti-hash"></i>{{ $vacancy->reference }}</span>
                            <span><i class="ti ti-briefcase"></i>{{ $vacancy->employment_type->label() }}</span>
                            @if ($vacancy->grade_level)
                                <span><i class="ti ti-certificate"></i>{{ $vacancy->grade_level }}</span>
                            @endif
                            <span><i class="ti ti-users"></i>{{ $vacancy->positions }} {{ Str::plural('position', $vacancy->positions) }}</span>
                            <span class="{{ $vacancy->daysLeft() <= 7 ? 'text-danger' : '' }}"><i class="ti ti-calendar-event"></i>Closes {{ $vacancy->closes_at->format('j M Y') }}</span>
                        </div>
                    </div>
                    <div class="card-footer bg-transparent d-flex justify-content-end gap-2">
                        <a href="{{ route('vacancies.show', $vacancy) }}" class="btn btn-outline-secondary btn-sm">View details</a>
                        <a href="{{ route('applications.create', $vacancy) }}" class="btn btn-primary btn-sm">Apply now</a>
                    </div>
                </div>
            @empty
                <div class="card">
                    <div class="empty">
                        <div class="empty-icon"><i class="ti ti-briefcase-off icon"></i></div>
                        <p class="empty-title">No vacancies found</p>
                        <p class="empty-subtitle text-secondary">
                            @if (array_filter($filters))
                                No open vacancy matches your search. <a href="{{ route('home') }}">Clear the filters</a> to see all vacancies.
                            @else
                                There are no open vacancies at the moment. Please check back later.
                            @endif
                        </p>
                    </div>
                </div>
            @endforelse

            {{ $vacancies->links() }}
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title"><i class="ti ti-list-check me-1"></i> How to apply</h3></div>
                <div class="card-body">
                    <ol class="ps-3 mb-0">
                        <li class="mb-2">Choose a vacancy and read the requirements carefully.</li>
                        <li class="mb-2">Prepare your CV and your credentials scanned into <strong>one PDF</strong>, plus a recent passport photograph.</li>
                        <li class="mb-2">Complete the online form and submit. You will receive an application number by email.</li>
                        <li>Shortlisted candidates will be notified by email for the next stage, which may include a Computer-Based Test.</li>
                    </ol>
                </div>
            </div>
            <div class="card mb-3">
                <div class="card-body">
                    <h3 class="card-title"><i class="ti ti-file-search me-1"></i> Already applied?</h3>
                    <p class="text-secondary">Use your application number and email address to see your status and any notices from the University.</p>
                    <a href="{{ route('status.show') }}" class="btn btn-outline-primary w-100">Check application status</a>
                </div>
            </div>
            <div class="alert alert-warning mb-0">
                <div class="d-flex">
                    <i class="ti ti-shield-check icon alert-icon"></i>
                    <div>The University does not charge any fee at any stage of recruitment. Beware of fraudsters.</div>
                </div>
            </div>
        </div>
    </div>
@endsection
