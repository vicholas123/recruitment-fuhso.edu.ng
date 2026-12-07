<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ isset($title) ? $title.' | ' : '' }}Recruitment Admin | {{ config('recruitment.short_name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/fuhso-crest.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@php
    $nav = [
        ['route' => 'admin.dashboard', 'match' => 'admin.dashboard', 'icon' => 'ti-layout-dashboard', 'label' => 'Dashboard'],
        ['can' => 'vacancies.view', 'route' => 'admin.vacancies.index', 'match' => 'admin.vacancies.*', 'icon' => 'ti-briefcase', 'label' => 'Vacancies'],
        ['can' => 'applications.view', 'route' => 'admin.applications.index', 'match' => 'admin.applications.*', 'icon' => 'ti-users', 'label' => 'Applications'],
        ['can' => 'exams.view', 'route' => 'admin.exams.index', 'match' => ['admin.exams.*', 'admin.questions.*'], 'icon' => 'ti-device-desktop-analytics', 'label' => 'CBT Tests'],
        ['can' => 'departments.view', 'route' => 'admin.departments.index', 'match' => 'admin.departments.*', 'icon' => 'ti-building', 'label' => 'Departments'],
    ];
    $nav = array_values(array_filter($nav, fn ($item) => ! isset($item['can']) || auth()->user()->can($item['can'])));
    if (auth()->user()->can('manage-users')) {
        $nav[] = ['route' => 'admin.users.index', 'match' => 'admin.users.*', 'icon' => 'ti-user-shield', 'label' => 'Staff Accounts'];
    }
@endphp
<div class="page">
    <aside class="navbar navbar-vertical navbar-expand-lg navbar-dark" data-bs-theme="dark">
        <div class="container-fluid">
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar-menu" aria-controls="sidebar-menu" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <a href="{{ route('admin.dashboard') }}" class="navbar-brand d-flex align-items-center gap-2 text-decoration-none">
                <img src="{{ asset('images/fuhso-crest.png') }}" alt="FUHSO crest" style="height: 2.25rem">
                <span class="lh-sm text-start">
                    <span class="d-block fw-bold">{{ config('recruitment.short_name') }} Recruitment</span>
                    <span class="d-block small fw-normal opacity-75">Administration</span>
                </span>
            </a>
            <div class="collapse navbar-collapse" id="sidebar-menu">
                <ul class="navbar-nav pt-lg-3">
                    @foreach ($nav as $item)
                        <li class="nav-item {{ request()->routeIs($item['match']) ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route($item['route']) }}">
                                <span class="nav-link-icon"><i class="ti {{ $item['icon'] }} icon"></i></span>
                                <span class="nav-link-title">{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                    <li class="nav-item mt-lg-4">
                        <a class="nav-link" href="{{ route('home') }}" target="_blank" rel="noopener">
                            <span class="nav-link-icon"><i class="ti ti-world icon"></i></span>
                            <span class="nav-link-title">View public portal</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </aside>

    <header class="navbar navbar-expand-md d-none d-lg-flex d-print-none bg-white border-bottom">
        <div class="container-xl">
            <div class="navbar-nav flex-row order-md-last ms-auto">
                <div class="nav-item dropdown">
                    <a href="#" class="nav-link d-flex lh-1 text-reset p-0" data-bs-toggle="dropdown" aria-label="Open user menu">
                        <span class="avatar avatar-sm bg-primary-lt">{{ Str::of(auth()->user()->name)->explode(' ')->map(fn ($part) => Str::substr($part, 0, 1))->take(2)->implode('') }}</span>
                        <div class="ps-2">
                            <div>{{ auth()->user()->name }}</div>
                            <div class="mt-1 small text-secondary">{{ auth()->user()->role->label() }}</div>
                        </div>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
                        <a href="{{ route('admin.password.edit') }}" class="dropdown-item"><i class="ti ti-lock me-2"></i> Change password</a>
                        <div class="dropdown-divider"></div>
                        <form method="POST" action="{{ route('admin.logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item"><i class="ti ti-logout me-2"></i> Sign out</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="page-wrapper">
        <div class="page-header d-print-none">
            <div class="container-xl">
                <div class="row g-2 align-items-center">
                    <div class="col">
                        @hasSection('pretitle')
                            <div class="page-pretitle">@yield('pretitle')</div>
                        @endif
                        <h2 class="page-title">{{ $title ?? 'Dashboard' }}</h2>
                    </div>
                    <div class="col-auto ms-auto d-flex gap-2">
                        @yield('actions')
                    </div>
                </div>
            </div>
        </div>
        <div class="page-body">
            <div class="container-xl">
                @include('partials.flash')
                @yield('content')
            </div>
        </div>
        <footer class="footer footer-transparent d-print-none">
            <div class="container-xl small text-secondary">&copy; {{ now()->year }} {{ config('recruitment.institution') }}</div>
        </footer>
    </div>
</div>
<div class="d-lg-none position-fixed bottom-0 end-0 m-3">
    <form method="POST" action="{{ route('admin.logout') }}">
        @csrf
        <button class="btn btn-sm btn-outline-secondary bg-white"><i class="ti ti-logout"></i> Sign out</button>
    </form>
</div>
</body>
</html>
