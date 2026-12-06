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

<section class="official-strip" aria-label="Official website">
    <div class="grid-container">
        <img src="{{ asset('images/fuhso-crest.png') }}" alt="" class="official-strip__crest">
        An official website of the {{ config('recruitment.institution') }}, Benue State, Nigeria
    </div>
</section>

<div class="usa-overlay"></div>
<header class="usa-header usa-header--extended site-header">
    <div class="usa-navbar">
        <div class="usa-logo site-logo">
            <a href="{{ route('home') }}" title="{{ config('recruitment.institution') }} Recruitment">
                <img src="{{ asset('images/fuhso-crest.png') }}" alt="FUHSO crest" class="site-logo__crest">
                <span class="site-logo__text">
                    <span class="site-logo__name">{{ config('recruitment.institution') }}</span>
                    <span class="site-logo__unit">Office of the Registrar &middot; Staff Recruitment</span>
                </span>
            </a>
        </div>
        <button type="button" class="usa-menu-btn">Menu</button>
    </div>
    <nav aria-label="Primary navigation" class="usa-nav">
        <div class="usa-nav__inner">
            <button type="button" class="usa-nav__close" aria-label="Close menu"><x-icon name="close" /></button>
            <ul class="usa-nav__primary usa-accordion">
                <li class="usa-nav__primary-item">
                    <a href="{{ route('home') }}" class="usa-nav-link {{ request()->routeIs('home', 'vacancies.*', 'applications.*') ? 'usa-current' : '' }}"><span>Current Vacancies</span></a>
                </li>
                <li class="usa-nav__primary-item">
                    <a href="{{ route('status.show') }}" class="usa-nav-link {{ request()->routeIs('status.*') ? 'usa-current' : '' }}"><span>Application Status</span></a>
                </li>
                <li class="usa-nav__primary-item">
                    <a href="{{ route('home') }}#how-to-apply" class="usa-nav-link"><span>How to Apply</span></a>
                </li>
                <li class="usa-nav__primary-item">
                    <a href="#contact" class="usa-nav-link"><span>Contact</span></a>
                </li>
            </ul>
            <div class="usa-nav__secondary">
                <ul class="usa-nav__secondary-links">
                    <li class="usa-nav__secondary-item"><a href="{{ config('recruitment.website') }}" target="_blank" rel="noopener">University Website</a></li>
                    <li class="usa-nav__secondary-item"><a href="mailto:{{ config('recruitment.contact_email') }}">{{ config('recruitment.contact_email') }}</a></li>
                </ul>
            </div>
        </div>
    </nav>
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
