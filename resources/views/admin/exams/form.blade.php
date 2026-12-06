@extends('layouts.admin', ['title' => $exam->exists ? 'Edit Test' : 'New CBT Test'])

@section('content')
    <form method="POST" action="{{ $exam->exists ? route('admin.exams.update', $exam) : route('admin.exams.store') }}">
        @csrf
        @if ($exam->exists)
            @method('PUT')
        @endif
        <div class="row">
            <div class="col-lg-8">
                <div class="card mb-3">
                    <div class="card-body">
                        <x-form.select name="vacancy_id" label="Vacancy" :options="$vacancies->mapWithKeys(fn ($vacancy) => [$vacancy->id => $vacancy->title.' ('.$vacancy->reference.')'])" :value="$exam->vacancy_id" required />
                        <x-form.input name="title" label="Test title" :value="$exam->title" required placeholder="e.g. Screening Test for Lecturer II" />
                        <x-form.input name="instructions" type="textarea" rows="7" label="Instructions shown to candidates" :value="$exam->instructions" class="mb-0" />
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="row">
                            <x-form.input class="col-6" name="duration_minutes" type="number" min="5" max="300" label="Duration (min)" :value="$exam->duration_minutes" required />
                            <x-form.input class="col-6" name="pass_mark" type="number" min="0" max="100" label="Pass mark (%)" :value="$exam->pass_mark" required />
                        </div>
                        <x-form.input name="questions_per_candidate" type="number" min="1" label="Questions per candidate" :value="$exam->questions_per_candidate" hint="Leave empty to give every question. Set a number to pick that many at random from the bank." />
                        <x-form.input name="available_from" type="datetime-local" label="Opens" :value="$exam->available_from?->format('Y-m-d\TH:i')" required />
                        <x-form.input name="available_until" type="datetime-local" label="Closes" :value="$exam->available_until?->format('Y-m-d\TH:i')" required hint="A candidate who starts late still has to finish by this time." />
                        <label class="form-check form-switch">
                            <input type="checkbox" name="shuffle_questions" value="1" class="form-check-input" @checked(old('shuffle_questions', $exam->shuffle_questions))>
                            <span class="form-check-label">Shuffle question order</span>
                        </label>
                        <label class="form-check form-switch">
                            <input type="checkbox" name="shuffle_options" value="1" class="form-check-input" @checked(old('shuffle_options', $exam->shuffle_options))>
                            <span class="form-check-label">Shuffle answer options</span>
                        </label>
                        <label class="form-check form-switch mb-0">
                            <input type="checkbox" name="is_active" value="1" class="form-check-input" @checked(old('is_active', $exam->is_active))>
                            <span class="form-check-label">Active (candidates can sit it in the window)</span>
                        </label>
                    </div>
                    <div class="card-footer d-flex justify-content-between">
                        <a href="{{ $exam->exists ? route('admin.exams.show', $exam) : route('admin.exams.index') }}" class="btn btn-link">Cancel</a>
                        <button class="btn btn-primary">Save test</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
