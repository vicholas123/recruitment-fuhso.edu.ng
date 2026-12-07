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
                        <div class="border-top pt-3 mt-3 mb-2">
                            <div class="fw-bold mb-1">Monitoring</div>
                            <div class="text-secondary small mb-2">Candidates must agree to the monitoring before they start. Chrome or Edge on a computer is required when any monitoring is on.</div>
                        </div>
                        <label class="form-check form-switch">
                            <input type="checkbox" name="require_camera" value="1" class="form-check-input" @checked(old('require_camera', $exam->require_camera))>
                            <span class="form-check-label">Require camera <span class="text-secondary small d-block">A still photo every {{ config('recruitment.proctoring.snapshot_interval_seconds') }} seconds; photos with no face or more than one face are flagged. Photos are deleted after {{ config('recruitment.proctoring.snapshot_retention_days') }} days.</span></span>
                        </label>
                        <label class="form-check form-switch">
                            <input type="checkbox" name="monitor_noise" value="1" class="form-check-input" @checked(old('monitor_noise', $exam->monitor_noise))>
                            <span class="form-check-label">Monitor noise <span class="text-secondary small d-block">Uses the microphone to measure loudness only. Nothing is recorded; sustained noise is noted.</span></span>
                        </label>
                        <label class="form-check form-switch">
                            <input type="checkbox" name="block_second_screen" value="1" class="form-check-input" @checked(old('block_second_screen', $exam->block_second_screen))>
                            <span class="form-check-label">Block second screen <span class="text-secondary small d-block">The test will not run while an extended display is connected.</span></span>
                        </label>
                        <label class="form-check form-switch border-top pt-3">
                            <input type="checkbox" name="show_results" value="1" class="form-check-input" @checked(old('show_results', $exam->show_results))>
                            <span class="form-check-label">Show results to candidates <span class="text-secondary small d-block">Candidates see their score and percentage as soon as they submit, and on their status page. Switch off to hide results again.</span></span>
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
