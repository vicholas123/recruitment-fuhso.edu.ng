@extends('layouts.public', ['title' => 'Apply: '.$vacancy->title])

@php
    $titles = array_combine(\App\Http\Requests\StoreApplicationRequest::TITLES, \App\Http\Requests\StoreApplicationRequest::TITLES);
    $qualifications = array_combine(\App\Http\Requests\StoreApplicationRequest::QUALIFICATIONS, \App\Http\Requests\StoreApplicationRequest::QUALIFICATIONS);
    $states = ['Abia', 'Adamawa', 'Akwa Ibom', 'Anambra', 'Bauchi', 'Bayelsa', 'Benue', 'Borno', 'Cross River', 'Delta', 'Ebonyi', 'Edo', 'Ekiti', 'Enugu', 'FCT', 'Gombe', 'Imo', 'Jigawa', 'Kaduna', 'Kano', 'Katsina', 'Kebbi', 'Kogi', 'Kwara', 'Lagos', 'Nasarawa', 'Niger', 'Ogun', 'Ondo', 'Osun', 'Oyo', 'Plateau', 'Rivers', 'Sokoto', 'Taraba', 'Yobe', 'Zamfara', 'Not applicable (non-Nigerian)'];
@endphp

@section('breadcrumb')
    <li class="usa-breadcrumb__list-item"><a href="{{ route('vacancies.show', $vacancy) }}" class="usa-breadcrumb__link"><span>{{ $vacancy->title }}</span></a></li>
    <li class="usa-breadcrumb__list-item usa-current" aria-current="page"><span>Application form</span></li>
@endsection

@section('page-title', 'Application Form')
@section('page-lead', $vacancy->title.' · '.$vacancy->department->name.' · Ref. '.$vacancy->reference.' · Closes '.$vacancy->closes_at->format('j F Y'))

@section('content')
    <p class="margin-top-0">All fields marked <abbr title="required" class="usa-hint usa-hint--required">*</abbr> are required. Your application can only be submitted once for this position, so check every entry before you submit.</p>

    <form method="POST" action="{{ route('applications.store', $vacancy) }}" enctype="multipart/form-data" class="maxw-none">
        @csrf
        @if ($invitationToken)
            <input type="hidden" name="invitation" value="{{ $invitationToken }}">
        @endif

        @if ($vacancy->department_choices)
            <fieldset class="usa-fieldset form-section">
                <legend class="usa-legend">Department applied to</legend>
                <x-usa.select name="department_applied" label="Department you are applying to" :options="array_combine($vacancy->department_choices, $vacancy->department_choices)" :value="$invitation?->department" required placeholder="- Select department -" />
            </fieldset>
        @endif

        <fieldset class="usa-fieldset form-section">
            <legend class="usa-legend">Section A: Personal information</legend>
            <div class="grid-row grid-gap-2">
                <x-usa.select class="tablet:grid-col-2" name="title" label="Title" :options="$titles" :value="$invitation?->title" required />
                <x-usa.input class="tablet:grid-col-4" name="surname" label="Surname" :value="$invitation?->surname" required />
                <x-usa.input class="tablet:grid-col-3" name="first_name" label="First name" :value="$invitation?->first_name" required />
                <x-usa.input class="tablet:grid-col-3" name="other_names" label="Other names" :value="$invitation?->other_names" />
                <x-usa.input class="tablet:grid-col-6" name="email" type="email" label="Email address" :value="$invitation?->email" required hint="All notices, including any CBT invitation, are sent to this address." />
                <x-usa.input class="tablet:grid-col-6" name="phone" type="tel" label="Phone number" :value="$invitation?->phone" required hint="For example, 08031234567" />
                <x-usa.select class="tablet:grid-col-3" name="gender" label="Gender" :options="['male' => 'Male', 'female' => 'Female']" required />
                <x-usa.input class="tablet:grid-col-3" name="date_of_birth" type="date" label="Date of birth" required />
                <x-usa.select class="tablet:grid-col-3" name="marital_status" label="Marital status" :options="['single' => 'Single', 'married' => 'Married', 'divorced' => 'Divorced', 'widowed' => 'Widowed']" />
                <x-usa.input class="tablet:grid-col-3" name="nationality" label="Nationality" value="Nigerian" required />
                <x-usa.select class="tablet:grid-col-6" name="state_of_origin" label="State of origin" :options="array_combine($states, $states)" required />
                <x-usa.input class="tablet:grid-col-6" name="lga" label="Local government area" required />
                <x-usa.input class="tablet:grid-col-12" name="address" type="textarea" rows="2" label="Contact address" required />
            </div>
        </fieldset>

        <fieldset class="usa-fieldset form-section">
            <legend class="usa-legend">Section B: Education and experience</legend>
            <div class="grid-row grid-gap-2">
                <x-usa.select class="tablet:grid-col-4" name="highest_qualification" label="Highest qualification" :options="$qualifications" required />
                <x-usa.input class="tablet:grid-col-4" name="discipline" label="Course / discipline" required />
                <x-usa.input class="tablet:grid-col-4" name="institution" label="Awarding institution" required />
                <x-usa.input class="tablet:grid-col-3" name="graduation_year" type="number" min="1970" :max="now()->year" label="Year obtained" required />
                <x-usa.input class="tablet:grid-col-3" name="years_of_experience" type="number" min="0" max="50" value="0" label="Years of relevant experience" required />
                <x-usa.input class="tablet:grid-col-3" name="current_employer" label="Current employer" />
                <x-usa.input class="tablet:grid-col-3" name="current_position" label="Current position / rank" />
                <x-usa.input class="tablet:grid-col-12" name="professional_body" label="Professional registration / membership" hint="For example MDCN, NMCN, MLSCN or PCN, with your registration number." />
                <x-usa.input class="tablet:grid-col-12" name="cover_letter" type="textarea" rows="6" label="Cover letter" hint="State briefly why you are suitable for this position (optional, up to 5,000 characters)." maxlength="5000" />
            </div>
        </fieldset>

        <fieldset class="usa-fieldset form-section">
            <legend class="usa-legend">Section C: Documents</legend>
            <div class="grid-row grid-gap-2">
                <x-usa.input class="tablet:grid-col-4" name="cv" type="file" accept="application/pdf" label="Curriculum Vitae" required hint="PDF, not more than 5 MB." />
                <x-usa.input class="tablet:grid-col-4" name="credentials" type="file" accept="application/pdf" label="Credentials" required hint="All certificates scanned into one PDF, not more than 5 MB." />
                <x-usa.input class="tablet:grid-col-4" name="photo" type="file" accept="image/jpeg,image/png" label="Passport photograph" required hint="JPG or PNG, not more than 1 MB." />
            </div>
        </fieldset>

        <fieldset class="usa-fieldset form-section">
            <legend class="usa-legend">Section D: Declaration</legend>
            <div class="usa-checkbox margin-top-2 @error('declaration') usa-form-group--error @enderror">
                <input class="usa-checkbox__input" id="declaration" type="checkbox" name="declaration" value="1" @checked(old('declaration')) required>
                <label class="usa-checkbox__label" for="declaration">I declare that the information I have given in this application is true and complete. I understand that any false statement will lead to disqualification or, if discovered after appointment, to termination of the appointment.</label>
            </div>
        </fieldset>

        <div class="display-flex flex-justify flex-align-center">
            <a href="{{ route('vacancies.show', $vacancy) }}">Back to the vacancy</a>
            <button type="submit" class="usa-button usa-button--big">Submit application</button>
        </div>
    </form>
@endsection
