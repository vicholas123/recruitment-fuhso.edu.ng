<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Staff Sign In | {{ config('recruitment.short_name') }} Recruitment</title>
    <link rel="icon" type="image/png" href="{{ asset('images/fuhso-crest.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="d-flex flex-column auth-page">
<div class="page page-center">
    <div class="container container-tight py-4">
        <div class="text-center mb-4 text-white">
            <img src="{{ asset('images/fuhso-crest.png') }}" alt="FUHSO crest" style="height: 4.5rem" class="mb-2">
            <div class="fw-bold">{{ config('recruitment.institution') }}</div>
            <div class="small opacity-75">Recruitment Portal Administration</div>
        </div>
        <div class="card card-md">
            <div class="card-body">
                <h2 class="h2 text-center mb-4">Staff sign in</h2>
                <form method="POST" action="{{ route('admin.login') }}" autocomplete="off">
                    @csrf
                    <x-form.input name="email" type="email" label="Email address" required autofocus />
                    <x-form.input name="password" type="password" label="Password" required />
                    <label class="form-check mb-3">
                        <input type="checkbox" name="remember" value="1" class="form-check-input">
                        <span class="form-check-label">Keep me signed in on this device</span>
                    </label>
                    <button type="submit" class="btn btn-primary w-100">Sign in</button>
                </form>
            </div>
        </div>
        <div class="text-center mt-3"><a href="{{ route('home') }}" class="text-white small">Back to the recruitment portal</a></div>
    </div>
</div>
</body>
</html>
