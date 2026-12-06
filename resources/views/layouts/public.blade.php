<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' | ' : '' }}Recruitment | {{ config('recruitment.institution') }}</title>
    <meta name="description" content="Official recruitment portal of the {{ config('recruitment.institution') }}. View current vacancies and apply online.">
    <link rel="icon" type="image/png" href="{{ asset('images/fuhso-crest.png') }}">
    @vite(['resources/css/public.scss', 'resources/js/public.js'])
    @stack('head')
</head>
<body>
<a class="usa-skipnav" href="#main-content">Skip to main content</a>

<div class="fraud-ticker" role="note" aria-label="Beware of fraudsters: The University does not charge any fee at any stage of recruitment.">
    <div class="fraud-ticker__track" aria-hidden="true">
        @foreach (range(1, 2) as $group)
            <div class="fraud-ticker__group">
                @foreach (range(1, 4) as $repeat)
                    <span class="fraud-ticker__item"><x-icon name="warning" /> <strong>Beware of fraudsters:</strong> The University does not charge any fee at any stage of recruitment.</span>
                @endforeach
            </div>
        @endforeach
    </div>
</div>

<div class="utility-bar">
    <div class="grid-container utility-bar__inner">
        <span class="utility-bar__official">
            <img src="{{ asset('images/fuhso-crest.png') }}" alt="" class="utility-bar__crest">
            <span class="utility-bar__long">Official Recruitment site of the {{ config('recruitment.institution') }}</span>
            <span class="utility-bar__short">Official Recruitment site of {{ config('recruitment.short_name') }}</span>
        </span>
        <ul class="utility-bar__links">
            <li><a href="{{ config('recruitment.website') }}" target="_blank" rel="noopener">University Website</a></li>
            <li><a href="https://apply.fuhso.edu.ng" target="_blank" rel="noopener">Admissions</a></li>
            <li><a href="mailto:{{ config('recruitment.contact_email') }}"><x-icon name="mail" /> {{ config('recruitment.contact_email') }}</a></li>
        </ul>
    </div>
</div>

<header class="site-nav" data-site-nav>
    <div class="grid-container site-nav__inner">
        <a href="{{ route('home') }}" class="site-nav__brand" title="{{ config('recruitment.institution') }} Recruitment">
            <img src="{{ asset('images/fuhso-crest.png') }}" alt="FUHSO crest" class="site-nav__crest">
            <span class="site-nav__wordmark">
                <span class="site-nav__name">{{ config('recruitment.institution') }}</span>
                <span class="site-nav__unit">Staff Recruitment Portal</span>
            </span>
        </a>

        <button type="button" class="site-nav__toggle" data-nav-toggle aria-expanded="false" aria-controls="site-nav-menu">
            <span class="site-nav__toggle-bars" aria-hidden="true"></span>
            <span class="site-nav__toggle-label">Menu</span>
        </button>

        <nav class="site-nav__menu" id="site-nav-menu" aria-label="Primary navigation">
            <ul class="site-nav__links">
                <li><a href="{{ route('home') }}#vacancies" class="site-nav__link {{ request()->routeIs('home', 'vacancies.*', 'applications.*') ? 'is-current' : '' }}" @if (request()->routeIs('home', 'vacancies.*', 'applications.*')) aria-current="page" @endif>Vacancies</a></li>
                <li><a href="{{ route('home') }}#how-to-apply" class="site-nav__link">How to Apply</a></li>
                <li><a href="#contact" class="site-nav__link">Contact</a></li>
            </ul>
            <a href="{{ route('status.show') }}" class="site-nav__cta {{ request()->routeIs('status.*') ? 'is-current' : '' }}">Check Application Status</a>
        </nav>
    </div>
</header>

<main id="main-content">
    @yield('hero')
    @hasSection('page-title')
        <section class="page-heading">
            <div class="grid-container">
                @hasSection('breadcrumb')
                    <nav class="usa-breadcrumb usa-breadcrumb--wrap" aria-label="Breadcrumbs">
                        <ol class="usa-breadcrumb__list">
                            <li class="usa-breadcrumb__list-item"><a href="{{ route('home') }}" class="usa-breadcrumb__link"><span>Recruitment</span></a></li>
                            @yield('breadcrumb')
                        </ol>
                    </nav>
                @endif
                <h1 class="page-heading__title">@yield('page-title')</h1>
                @hasSection('page-lead')
                    <p class="page-heading__lead">@yield('page-lead')</p>
                @endif
            </div>
        </section>
    @endif
    <div class="grid-container padding-y-5">
        @include('partials.usa-flash', ['hideErrorSummary' => $hideErrorSummary ?? false])
        @yield('content')
    </div>
    @yield('after-content')
</main>

<footer class="usa-footer usa-footer--big site-footer" id="contact">
    <div class="grid-container usa-footer__return-to-top">
        <a href="#main-content">Return to top</a>
    </div>
    <div class="usa-footer__primary-section">
        <div class="grid-container">
            <div class="grid-row grid-gap-4">
                <div class="tablet:grid-col-4">
                    <section class="usa-footer__primary-content">
                        <h2 class="usa-footer__primary-link">Recruitment</h2>
                        <ul class="usa-list usa-list--unstyled">
                            <li class="usa-footer__secondary-link"><a href="{{ route('home') }}">Current vacancies</a></li>
                            <li class="usa-footer__secondary-link"><a href="{{ route('status.show') }}">Check application status</a></li>
                            <li class="usa-footer__secondary-link"><a href="{{ route('home') }}#how-to-apply">How to apply</a></li>
                        </ul>
                    </section>
                </div>
                <div class="tablet:grid-col-4">
                    <section class="usa-footer__primary-content">
                        <h2 class="usa-footer__primary-link">The University</h2>
                        <ul class="usa-list usa-list--unstyled">
                            <li class="usa-footer__secondary-link"><a href="{{ config('recruitment.website') }}" target="_blank" rel="noopener">University website</a></li>
                            <li class="usa-footer__secondary-link"><a href="https://apply.fuhso.edu.ng" target="_blank" rel="noopener">Admissions portal</a></li>
                            <li class="usa-footer__secondary-link"><a href="https://eportal.fuhso.edu.ng" target="_blank" rel="noopener">Student e-portal</a></li>
                        </ul>
                    </section>
                </div>
                <div class="tablet:grid-col-4">
                    <section class="usa-footer__primary-content">
                        <h2 class="usa-footer__primary-link">Enquiries</h2>
                        <address class="site-footer__address">
                            Office of the Registrar<br>
                            {{ config('recruitment.institution') }}<br>
                            {{ config('recruitment.address') }}<br>
                            <a href="mailto:{{ config('recruitment.contact_email') }}">{{ config('recruitment.contact_email') }}</a>
                        </address>
                    </section>
                </div>
            </div>
        </div>
    </div>
    <div class="usa-footer__secondary-section">
        <div class="grid-container">
            <div class="grid-row grid-gap">
                <div class="usa-footer__logo grid-row mobile-lg:grid-col-8 mobile-lg:grid-gap-2">
                    <div class="mobile-lg:grid-col-auto">
                        <img class="usa-footer__logo-img site-footer__crest" src="{{ asset('images/fuhso-crest.png') }}" alt="">
                    </div>
                    <div class="mobile-lg:grid-col-auto">
                        <p class="usa-footer__logo-heading">{{ config('recruitment.institution') }}</p>
                        <p class="site-footer__notice">The University does not charge any fee at any stage of its recruitment process. Report any demand for payment to the Office of the Registrar.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</footer>
<div class="usa-identifier">
    <section class="usa-identifier__section usa-identifier__section--masthead" aria-label="Agency identifier">
        <div class="usa-identifier__container">
            <p class="usa-identifier__identity-disclaimer">
                &copy; {{ now()->year }} {{ config('recruitment.institution') }}. All rights reserved. This is the official recruitment portal of the University.
            </p>
        </div>
    </section>
</div>
</body>
</html>
