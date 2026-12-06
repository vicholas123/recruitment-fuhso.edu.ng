@extends('layouts.public')

@section('hero')
    <section class="usa-hero site-hero" aria-label="Introduction">
        <div class="grid-container">
            <div class="usa-hero__callout">
                <h1 class="usa-hero__heading">
                    <span class="usa-hero__heading--alt">Staff Recruitment</span>
                    Employment Opportunities
                </h1>
                <p>Applications are invited from suitably qualified candidates for academic, clinical and administrative positions at the {{ config('recruitment.institution') }}.</p>
                <a class="usa-button usa-button--big margin-top-2" href="#vacancies">View current vacancies</a>
            </div>
        </div>
    </section>
@endsection

@section('content')
    <div class="grid-row grid-gap-5">
        <div class="desktop:grid-col-8" id="vacancies">
            <h2 class="section-title">Current Vacancies</h2>

            <form method="GET" action="{{ route('home') }}#vacancies" class="vacancy-search" role="search">
                <div class="grid-row grid-gap-2">
                    <div class="tablet:grid-col-12 desktop:grid-col-12">
                        <div class="usa-form-group">
                            <label class="usa-label" for="q">Keyword</label>
                            <input class="usa-input" id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Job title, reference number or department">
                        </div>
                    </div>
                    <div class="tablet:grid-col-4">
                        <div class="usa-form-group">
                            <label class="usa-label" for="department">Department / unit</label>
                            <select class="usa-select" id="department" name="department">
                                <option value="">All departments</option>
                                @foreach ($departments as $department)
                                    <option value="{{ $department->id }}" @selected(($filters['department'] ?? null) == $department->id)>{{ $department->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="tablet:grid-col-3">
                        <div class="usa-form-group">
                            <label class="usa-label" for="category">Staff category</label>
                            <select class="usa-select" id="category" name="category">
                                <option value="">All categories</option>
                                @foreach (\App\Enums\JobCategory::cases() as $category)
                                    <option value="{{ $category->value }}" @selected(($filters['category'] ?? null) === $category->value)>{{ $category->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="tablet:grid-col-3">
                        <div class="usa-form-group">
                            <label class="usa-label" for="type">Employment type</label>
                            <select class="usa-select" id="type" name="type">
                                <option value="">All types</option>
                                @foreach (\App\Enums\EmploymentType::cases() as $type)
                                    <option value="{{ $type->value }}" @selected(($filters['type'] ?? null) === $type->value)>{{ $type->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="tablet:grid-col-2 display-flex flex-align-end">
                        <button class="usa-button" type="submit">Search</button>
                    </div>
                </div>
            </form>

            <p class="text-base margin-top-0">
                {{ $vacancies->total() }} {{ Str::plural('vacancy', $vacancies->total()) }} open
                @if (array_filter($filters))
                    matching your search &middot; <a href="{{ route('home') }}#vacancies">clear search</a>
                @endif
            </p>

            @if ($vacancies->isEmpty())
                <div class="usa-alert usa-alert--info">
                    <div class="usa-alert__body">
                        <h3 class="usa-alert__heading">No open vacancies</h3>
                        <p class="usa-alert__text">
                            @if (array_filter($filters))
                                No open vacancy matches your search.
                            @else
                                There are no open vacancies at present. Vacancies are advertised here and on the University website when they become available.
                            @endif
                        </p>
                    </div>
                </div>
            @else
                <table class="usa-table usa-table--stacked-header vacancy-table">
                    <caption class="usa-sr-only">Current vacancies</caption>
                    <thead>
                        <tr>
                            <th scope="col">Position</th>
                            <th scope="col">Reference</th>
                            <th scope="col">Category</th>
                            <th scope="col">Closing date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($vacancies as $vacancy)
                            <tr>
                                <th scope="row" data-label="Position">
                                    <a href="{{ route('vacancies.show', $vacancy) }}" class="vacancy-table__title">{{ $vacancy->title }}</a>
                                    <span class="vacancy-table__meta">{{ $vacancy->department->name }} &middot; {{ $vacancy->employment_type->label() }}@if ($vacancy->grade_level) &middot; {{ $vacancy->grade_level }}@endif</span>
                                </th>
                                <td data-label="Reference" class="vacancy-table__ref">{{ $vacancy->reference }}</td>
                                <td data-label="Category">{{ $vacancy->category->label() }}</td>
                                <td data-label="Closing date" class="text-no-wrap">
                                    <span class="{{ $vacancy->daysLeft() <= 7 ? 'closing-soon' : '' }}">{{ $vacancy->closes_at->format('j M Y') }}</span>
                                    @if ($vacancy->daysLeft() <= 7)
                                        <span class="vacancy-table__meta">{{ $vacancy->daysLeft() === 0 ? 'Closes today' : $vacancy->daysLeft().' '.Str::plural('day', $vacancy->daysLeft()).' left' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                {{ $vacancies->links('partials.usa-pagination') }}
            @endif
        </div>

        <aside class="desktop:grid-col-4">
            <section class="side-panel" id="how-to-apply">
                <h2>How to apply</h2>
                <ol class="usa-process-list">
                    <li class="usa-process-list__item">
                        <h3 class="usa-process-list__heading">Select a vacancy</h3>
                        <p class="margin-top-05">Read the job description and requirements in full.</p>
                    </li>
                    <li class="usa-process-list__item">
                        <h3 class="usa-process-list__heading">Prepare your documents</h3>
                        <p class="margin-top-05">Your CV and all credentials, each as one PDF, and a recent passport photograph.</p>
                    </li>
                    <li class="usa-process-list__item">
                        <h3 class="usa-process-list__heading">Submit the online form</h3>
                        <p class="margin-top-05">You will receive an application number by email.</p>
                    </li>
                    <li class="usa-process-list__item">
                        <h3 class="usa-process-list__heading">Await shortlisting</h3>
                        <p class="margin-top-05">Shortlisted candidates are contacted by email for screening, which may include a Computer-Based Test.</p>
                    </li>
                </ol>
            </section>

            <section class="side-panel">
                <h2>Already applied?</h2>
                <p>Use your application number and email address to see the status of your application and any notice from the University.</p>
                <a href="{{ route('status.show') }}" class="usa-button usa-button--outline width-full">Check application status</a>
            </section>

            <div class="usa-alert usa-alert--warning usa-alert--slim">
                <div class="usa-alert__body">
                    <p class="usa-alert__text">The University does not charge any fee at any stage of recruitment.</p>
                </div>
            </div>
        </aside>
    </div>
@endsection

@section('after-content')
    <section class="institution-band">
        <div class="grid-row">
            <div class="tablet:grid-col-6">
                <img src="{{ asset('images/campus/university-management.jpg') }}" alt="University officials">
            </div>
            <div class="tablet:grid-col-6 institution-band__text">
                <h2>The recruitment process</h2>
                <p>Every application is received and reviewed through this portal by the Office of the Registrar. Candidates are assessed on the requirements published for each position.</p>
                <ol class="institution-band__steps">
                    <li>Application and screening</li>
                    <li>Computer-Based Test, where required</li>
                    <li>Interview</li>
                    <li>Offer of appointment</li>
                </ol>
            </div>
        </div>
    </section>
@endsection
