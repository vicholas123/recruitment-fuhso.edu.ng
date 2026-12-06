<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' | ' : '' }}Recruitment Portal | {{ config('recruitment.institution') }}</title>
    <meta name="description" content="Official recruitment portal of the {{ config('recruitment.institution') }}. View current vacancies and apply online.">
    <link rel="icon" type="image/png" href="{{ asset('images/fuhso-crest.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="page">
    <div class="topbar py-1 d-none d-md-block">
        <div class="container-xl d-flex justify-content-between">
            <span><i class="ti ti-map-pin"></i> {{ config('recruitment.address') }}</span>
            <span>
                <i class="ti ti-mail"></i> <a href="mailto:{{ config('recruitment.contact_email') }}">{{ config('recruitment.contact_email') }}</a>
                <span class="mx-2">|</span>
                <a href="{{ config('recruitment.website') }}" target="_blank" rel="noopener">University Website</a>
            </span>
        </div>
    </div>

    <header class="navbar navbar-expand-md d-print-none bg-white border-bottom">
        <div class="container-xl">
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#public-menu" aria-controls="public-menu" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <a href="{{ route('home') }}" class="navbar-brand d-flex align-items-center gap-2 me-md-4 text-decoration-none">
                <img src="{{ asset('images/fuhso-crest.png') }}" alt="FUHSO crest" class="brand-crest">
                <span class="lh-sm">
                    <span class="d-block fw-bold text-body" style="font-size: .95rem">{{ config('recruitment.institution') }}</span>
                    <span class="d-block text-secondary small fw-normal">Recruitment Portal</span>
                </span>
            </a>
            <div class="collapse navbar-collapse" id="public-menu">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item {{ request()->routeIs('home', 'vacancies.*', 'applications.*') ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('home') }}"><i class="ti ti-briefcase me-1"></i> Vacancies</a>
                    </li>
                    <li class="nav-item {{ request()->routeIs('status.*') ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('status.show') }}"><i class="ti ti-file-search me-1"></i> Check Application Status</a>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <div class="page-wrapper">
        @yield('hero')
        <div class="page-body">
            <div class="container-xl">
                @include('partials.flash', ['hideErrorSummary' => $hideErrorSummary ?? false])
                @yield('content')
            </div>
        </div>

        <footer class="site-footer py-5 mt-auto d-print-none">
            <div class="container-xl">
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <img src="{{ asset('images/fuhso-crest.png') }}" alt="" style="height: 2rem">
                            <strong class="text-white">{{ config('recruitment.institution') }}</strong>
                        </div>
                        <p class="small mb-0">This is the only official recruitment portal of the University. The University does not charge any fee for job applications. Report any request for payment to the Registry.</p>
                    </div>
                    <div class="col-6 col-md-3">
                        <h4 class="text-white small text-uppercase">Portal</h4>
                        <ul class="list-unstyled small">
                            <li><a href="{{ route('home') }}">Current Vacancies</a></li>
                            <li><a href="{{ route('status.show') }}">Application Status</a></li>
                        </ul>
                    </div>
                    <div class="col-6 col-md-3">
                        <h4 class="text-white small text-uppercase">Contact</h4>
                        <ul class="list-unstyled small">
                            <li>Office of the Registrar</li>
                            <li><a href="mailto:{{ config('recruitment.contact_email') }}">{{ config('recruitment.contact_email') }}</a></li>
                        </ul>
                    </div>
                </div>
                <hr class="my-3 opacity-25">
                <div class="small">&copy; {{ now()->year }} {{ config('recruitment.institution') }}. All rights reserved.</div>
            </div>
        </footer>
    </div>
</div>
</body>
</html>
