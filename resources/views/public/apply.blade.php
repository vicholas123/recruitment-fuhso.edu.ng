@extends('layouts.public', ['title' => 'Apply: '.$vacancy->title])

@php
    $titles = array_combine(\App\Http\Requests\StoreApplicationRequest::TITLES, \App\Http\Requests\StoreApplicationRequest::TITLES);
    $qualifications = array_combine(\App\Http\Requests\StoreApplicationRequest::QUALIFICATIONS, \App\Http\Requests\StoreApplicationRequest::QUALIFICATIONS);
    $states = ['Abia', 'Adamawa', 'Akwa Ibom', 'Anambra', 'Bauchi', 'Bayelsa', 'Benue', 'Borno', 'Cross River', 'Delta', 'Ebonyi', 'Edo', 'Ekiti', 'Enugu', 'FCT', 'Gombe', 'Imo', 'Jigawa', 'Kaduna', 'Kano', 'Katsina', 'Kebbi', 'Kogi', 'Kwara', 'Lagos', 'Nasarawa', 'Niger', 'Ogun', 'Ondo', 'Osun', 'Oyo', 'Plateau', 'Rivers', 'Sokoto', 'Taraba', 'Yobe', 'Zamfara', 'Not applicable (non-Nigerian)'];
@endphp

@section('content')
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Vacancies</a></li>
            <li class="breadcrumb-item"><a href="{{ route('vacancies.show', $vacancy) }}">{{ $vacancy->title }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">Application form</li>
        </ol>
    </nav>

    <div class="page-header mb-3">
        <h1 class="page-title">Application for {{ $vacancy->title }}</h1>
        <div class="text-secondary">{{ $vacancy->department->name }} &middot; {{ $vacancy->reference }} &middot; Closes {{ $vacancy->closes_at->format('j F Y') }}</div>
    </div>

    <form method="POST" action="{{ route('applications.store', $vacancy) }}" enctype="multipart/form-data">
        @csrf

        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-user me-1"></i> Personal Information</h3></div>
            <div class="card-body">
                <div class="row">
                    <x-form.select class="col-md-2" name="title" label="Title" :options="$titles" required />
                    <x-form.input class="col-md-4" name="surname" label="Surname" required />
                    <x-form.input class="col-md-3" name="first_name" label="First name" required />
                    <x-form.input class="col-md-3" name="other_names" label="Other names" />
                    <x-form.input class="col-md-4" name="email" type="email" label="Email address" required hint="All notices, including CBT invitations, will be sent here." />
                    <x-form.input class="col-md-4" name="phone" type="tel" label="Phone number" required placeholder="08031234567" />
                    <x-form.select class="col-md-2" name="gender" label="Gender" :options="['male' => 'Male', 'female' => 'Female']" required />
                    <x-form.input class="col-md-2" name="date_of_birth" type="date" label="Date of birth" required />
                    <x-form.select class="col-md-3" name="marital_status" label="Marital status" :options="['single' => 'Single', 'married' => 'Married', 'divorced' => 'Divorced', 'widowed' => 'Widowed']" />
                    <x-form.input class="col-md-3" name="nationality" label="Nationality" value="Nigerian" required />
                    <x-form.select class="col-md-3" name="state_of_origin" label="State of origin" :options="array_combine($states, $states)" required />
                    <x-form.input class="col-md-3" name="lga" label="Local government area" required />
                    <x-form.input class="col-12" name="address" type="textarea" rows="2" label="Contact address" required />
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-school me-1"></i> Education and Experience</h3></div>
            <div class="card-body">
                <div class="row">
                    <x-form.select class="col-md-4" name="highest_qualification" label="Highest qualification" :options="$qualifications" required />
                    <x-form.input class="col-md-4" name="discipline" label="Course / discipline" required />
                    <x-form.input class="col-md-4" name="institution" label="Awarding institution" required />
                    <x-form.input class="col-md-3" name="graduation_year" type="number" min="1970" :max="now()->year" label="Year obtained" required />
                    <x-form.input class="col-md-3" name="years_of_experience" type="number" min="0" max="50" value="0" label="Years of relevant experience" required />
                    <x-form.input class="col-md-3" name="current_employer" label="Current employer" />
                    <x-form.input class="col-md-3" name="current_position" label="Current position / rank" />
                    <x-form.input class="col-12" name="professional_body" label="Professional registration / membership" placeholder="e.g. MDCN, NMCN, MLSCN, PCN, with registration number" />
                    <x-form.input class="col-12" name="cover_letter" type="textarea" rows="6" label="Cover letter" hint="Briefly state why you are suitable for this position (optional, up to 5,000 characters)." maxlength="5000" />
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-paperclip me-1"></i> Documents</h3></div>
            <div class="card-body">
                <div class="row">
                    <x-form.input class="col-md-4" name="cv" type="file" accept="application/pdf" label="Curriculum Vitae (PDF)" required hint="PDF, max 5 MB." />
                    <x-form.input class="col-md-4" name="credentials" type="file" accept="application/pdf" label="Credentials (one PDF)" required hint="Scan all certificates into one PDF, max 5 MB." />
                    <x-form.input class="col-md-4" name="photo" type="file" accept="image/jpeg,image/png" label="Passport photograph" required hint="JPG or PNG, max 1 MB." />
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <label class="form-check mb-0">
                    <input type="checkbox" name="declaration" value="1" class="form-check-input @error('declaration') is-invalid @enderror" @checked(old('declaration')) required>
                    <span class="form-check-label">I declare that the information I have given is true and complete. I understand that any false information will lead to disqualification or, if discovered after appointment, termination of appointment.</span>
                </label>
            </div>
            <div class="card-footer d-flex justify-content-between align-items-center">
                <a href="{{ route('vacancies.show', $vacancy) }}" class="btn btn-link">Cancel</a>
                <button type="submit" class="btn btn-primary"><i class="ti ti-send me-1"></i> Submit application</button>
            </div>
        </div>
    </form>
@endsection
