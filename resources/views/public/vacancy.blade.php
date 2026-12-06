@extends('layouts.public', ['title' => $vacancy->title])

@section('breadcrumb')
    <li class="usa-breadcrumb__list-item usa-current" aria-current="page"><span>{{ $vacancy->title }}</span></li>
@endsection

@section('page-title', $vacancy->title)
@section('page-lead', $vacancy->department->name.' · '.$vacancy->category->label())

@section('content')
    <div class="grid-row grid-gap-5">
        <div class="desktop:grid-col-8">
            <div class="usa-prose job-prose maxw-none">
                <p class="font-sans-md">{{ $vacancy->summary }}</p>

                <h2>Job description</h2>
                <p>{!! nl2br(e($vacancy->description)) !!}</p>

                @if ($vacancy->responsibilities)
                    <h2>Duties and responsibilities</h2>
                    <p>{!! nl2br(e($vacancy->responsibilities)) !!}</p>
                @endif

                <h2>Qualifications and requirements</h2>
                <p>{!! nl2br(e($vacancy->requirements)) !!}</p>

                @if ($vacancy->how_to_apply)
                    <h2>Method of application</h2>
                    <p>{!! nl2br(e($vacancy->how_to_apply)) !!}</p>
                @endif
            </div>
        </div>
        <aside class="desktop:grid-col-4">
            <section class="side-panel">
                <h2>Position details</h2>
                <dl class="detail-list">
                    <div><dt>Reference</dt><dd>{{ $vacancy->reference }}</dd></div>
                    <div><dt>Employment type</dt><dd>{{ $vacancy->employment_type->label() }}</dd></div>
                    @if ($vacancy->grade_level)
                        <div><dt>Grade / salary scale</dt><dd>{{ $vacancy->grade_level }}</dd></div>
                    @endif
                    @if ($vacancy->positions)
                        <div><dt>Number of positions</dt><dd>{{ $vacancy->positions }}</dd></div>
                    @endif
                    @if ($vacancy->department_choices)
                        <div><dt>Departments</dt><dd>{{ count($vacancy->department_choices) }}</dd></div>
                    @endif
                    <div><dt>Opening date</dt><dd>{{ $vacancy->opens_at->format('j F Y') }}</dd></div>
                    <div><dt>Closing date</dt><dd>{{ $vacancy->closes_at->format('j F Y') }}</dd></div>
                </dl>
                <div class="margin-top-3">
                    @if ($vacancy->isOpen())
                        <a href="{{ route('applications.create', $vacancy) }}" class="usa-button usa-button--big width-full">Apply for this position</a>
                        <p class="text-center text-base margin-bottom-0">{{ $vacancy->daysLeft() === 0 ? 'Applications close today.' : $vacancy->daysLeft().' '.Str::plural('day', $vacancy->daysLeft()).' remaining.' }}</p>
                    @else
                        <div class="usa-alert usa-alert--info usa-alert--slim usa-alert--no-icon"><div class="usa-alert__body"><p class="usa-alert__text">Applications for this position are closed.</p></div></div>
                    @endif
                </div>
            </section>
            <section class="side-panel">
                <h2>Documents required</h2>
                <ul class="usa-list margin-0">
                    <li>Curriculum Vitae (PDF)</li>
                    <li>All credentials and certificates in one PDF</li>
                    <li>Recent passport photograph (JPG or PNG)</li>
                </ul>
            </section>
        </aside>
    </div>
@endsection
