@extends('layouts.admin', ['title' => $vacancy->exists ? 'Edit Vacancy' : 'New Vacancy'])

@section('pretitle', $vacancy->exists ? $vacancy->reference : 'Saved as draft until published')

@section('content')
    @if ($departments->isEmpty())
        <div class="alert alert-warning">Add a department first. <a href="{{ route('admin.departments.create') }}">Add department</a></div>
    @endif
    <form method="POST" action="{{ $vacancy->exists ? route('admin.vacancies.update', $vacancy) : route('admin.vacancies.store') }}">
        @csrf
        @if ($vacancy->exists)
            @method('PUT')
        @endif
        <div class="row">
            <div class="col-lg-8">
                <div class="card mb-3">
                    <div class="card-body">
                        <x-form.input name="title" label="Job title" :value="$vacancy->title" required placeholder="e.g. Lecturer II, Nursing Science" />
                        <x-form.input name="summary" type="textarea" rows="2" label="Short summary" :value="$vacancy->summary" required maxlength="400" hint="Shown on the vacancy list (max 400 characters)." />
                        <x-form.input name="description" type="textarea" rows="6" label="Job description" :value="$vacancy->description" required />
                        <x-form.input name="responsibilities" type="textarea" rows="6" label="Duties and responsibilities" :value="$vacancy->responsibilities" />
                        <x-form.input name="requirements" type="textarea" rows="6" label="Qualifications and requirements" :value="$vacancy->requirements" required />
                        <x-form.input name="how_to_apply" type="textarea" rows="3" label="Method of application / additional notes" :value="$vacancy->how_to_apply" />
                        <x-form.input name="department_choices" type="textarea" rows="6" label="Departments applicants choose from (one per line)" :value="implode(PHP_EOL, $vacancy->department_choices ?? [])" hint="Use when one advert covers several departments, e.g. a teaching rank. Applicants must pick one. Leave empty for a single-department post." class="mb-0" />
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card mb-3">
                    <div class="card-body">
                        <x-form.select name="department_id" label="Department / unit" :options="$departments->pluck('name', 'id')" :value="$vacancy->department_id" required />
                        <x-form.select name="category" label="Staff category" :options="collect(\App\Enums\JobCategory::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])" :value="$vacancy->category" required />
                        <x-form.select name="employment_type" label="Employment type" :options="collect(\App\Enums\EmploymentType::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])" :value="$vacancy->employment_type" required />
                        <x-form.input name="grade_level" label="Grade / salary scale" :value="$vacancy->grade_level" placeholder="e.g. CONUASS 2 / CONHESS 9" />
                        <x-form.input name="positions" type="number" min="1" label="Number of positions" :value="$vacancy->positions" hint="Leave empty if the advert does not state a number." />
                        <x-form.input name="opens_at" type="date" label="Opening date" :value="$vacancy->opens_at?->format('Y-m-d')" required />
                        <x-form.input name="closes_at" type="date" label="Closing date" :value="$vacancy->closes_at?->format('Y-m-d')" required class="mb-0" />
                    </div>
                    <div class="card-footer d-flex justify-content-between">
                        <a href="{{ $vacancy->exists ? route('admin.vacancies.show', $vacancy) : route('admin.vacancies.index') }}" class="btn btn-link">Cancel</a>
                        <button class="btn btn-primary">Save vacancy</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
