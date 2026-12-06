@if (session('success'))
    <div class="usa-alert usa-alert--success usa-alert--slim margin-bottom-3" role="status">
        <div class="usa-alert__body"><p class="usa-alert__text">{{ session('success') }}</p></div>
    </div>
@endif
@if (session('error'))
    <div class="usa-alert usa-alert--error usa-alert--slim margin-bottom-3" role="alert">
        <div class="usa-alert__body"><p class="usa-alert__text">{{ session('error') }}</p></div>
    </div>
@endif
@if ($errors->any() && ! ($hideErrorSummary ?? false))
    <div class="usa-alert usa-alert--error margin-bottom-3" role="alert">
        <div class="usa-alert__body">
            <h2 class="usa-alert__heading">There is a problem with your submission</h2>
            <ul class="usa-list margin-top-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
