<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? 'Computer-Based Test' }} | {{ config('recruitment.short_name') }} Recruitment</title>
    <link rel="icon" type="image/png" href="{{ asset('images/fuhso-crest.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('scripts')
</head>
<body class="cbt-shell">
    <header class="navbar bg-white border-bottom sticky-top">
        <div class="container-xl">
            <div class="d-flex align-items-center gap-2">
                <img src="{{ asset('images/fuhso-crest.png') }}" alt="FUHSO crest" class="brand-crest">
                <div class="lh-sm">
                    <div class="fw-bold">{{ config('recruitment.institution') }}</div>
                    <div class="small text-secondary">Recruitment Computer-Based Test</div>
                </div>
            </div>
            @yield('header-right')
        </div>
    </header>
    <main class="container-xl py-4">
        @include('partials.flash')
        @yield('content')
    </main>
</body>
</html>
