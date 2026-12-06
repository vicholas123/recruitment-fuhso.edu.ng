<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? 'Computer-Based Test' }} | {{ config('recruitment.short_name') }} Recruitment</title>
    <link rel="icon" type="image/png" href="{{ asset('images/fuhso-crest.png') }}">
    @vite(['resources/css/public.scss', 'resources/js/public.js'])
    @stack('scripts')
</head>
<body class="cbt-shell">
    <header class="cbt-masthead">
        <div class="grid-container">
            <div class="site-logo margin-0">
                <a href="#" onclick="return false">
                    <img src="{{ asset('images/fuhso-crest.png') }}" alt="FUHSO crest" class="site-logo__crest" style="height: 3rem">
                    <span class="site-logo__text">
                        <span class="site-logo__name">{{ config('recruitment.institution') }}</span>
                        <span class="site-logo__unit">Recruitment Computer-Based Test</span>
                    </span>
                </a>
            </div>
            @yield('header-right')
        </div>
    </header>
    <main class="grid-container padding-y-4">
        @include('partials.usa-flash')
        @yield('content')
    </main>
</body>
</html>
