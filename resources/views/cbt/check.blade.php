@extends('layouts.cbt', ['title' => 'Check my computer'])

@push('scripts')
    @vite('resources/js/system-check.js')
@endpush

@section('content')
    <div class="grid-row flex-justify-center">
        <div class="desktop:grid-col-8">
            <section class="cbt-panel">
                <div class="cbt-panel__header">Check my computer</div>
                <div class="cbt-panel__body">
                    <p class="margin-top-0">Use this page <strong>before the test day</strong>, on the same computer and in the same room you will use for the test, so you can fix any problem in good time.</p>
                    <div class="usa-alert usa-alert--info usa-alert--slim">
                        <div class="usa-alert__body">
                            <p class="usa-alert__text">This is only a check. <strong>It does not start your test or use any of your test time</strong>, and nothing is recorded or sent to the University. You can repeat it as often as you like.</p>
                        </div>
                    </div>

                    <dl class="detail-list margin-y-3">
                        <div><dt>Test</dt><dd>{{ $exam->title }}</dd></div>
                        <div><dt>Candidate</dt><dd>{{ $application->fullName() }}</dd></div>
                        <div><dt>Test window</dt><dd>{{ $exam->available_from->format('l, j F Y, g:i a') }} to {{ $exam->available_until->format('g:i a') }}{{ $exam->available_until->isSameDay($exam->available_from) ? '' : ' on '.$exam->available_until->format('l, j F Y') }}</dd></div>
                    </dl>

                    <section class="proctor-check" data-system-check
                        data-camera="{{ $exam->require_camera ? '1' : '0' }}"
                        data-noise="{{ $exam->monitor_noise ? '1' : '0' }}"
                        data-screen="{{ $exam->block_second_screen ? '1' : '0' }}"
                        data-noise-threshold="{{ config('recruitment.proctoring.noise_threshold') }}"
                        data-ping-url="{{ route('cbt.check.ping', $token) }}">
                        <ol class="proctor-steps">
                            <li class="proctor-step" data-step="browser">
                                <div class="proctor-step__head"><span class="proctor-step__status" data-status>Checking</span><strong>Browser and device</strong></div>
                                <p class="proctor-step__message" data-message>Checking your browser&hellip;</p>
                            </li>
                            <li class="proctor-step" data-step="connection">
                                <div class="proctor-step__head"><span class="proctor-step__status" data-status>Checking</span><strong>Internet connection</strong></div>
                                <p class="proctor-step__message" data-message>Checking your connection to the test server&hellip;</p>
                            </li>
                            <li class="proctor-step" data-step="fullscreen">
                                <div class="proctor-step__head"><span class="proctor-step__status" data-status>Not checked</span><strong>Full screen</strong></div>
                                <p class="proctor-step__message" data-message>The test runs in full screen. Click the button to try it; press <strong>Esc</strong> to come back.</p>
                                <button type="button" class="usa-button usa-button--outline margin-top-1" data-try-fullscreen>Try full screen</button>
                            </li>
                            @if ($exam->require_camera || $exam->monitor_noise)
                                <li class="proctor-step" data-step="media">
                                    <div class="proctor-step__head"><span class="proctor-step__status" data-status>Not checked</span><strong>{{ $exam->require_camera && $exam->monitor_noise ? 'Camera and microphone' : ($exam->require_camera ? 'Camera' : 'Microphone') }}</strong></div>
                                    <p class="proctor-step__message" data-message>Your browser will ask for permission. Choose <strong>Allow</strong>.</p>
                                    <div class="proctor-media" data-media hidden>
                                        @if ($exam->require_camera)
                                            <video class="proctor-media__video" data-preview autoplay muted playsinline></video>
                                        @endif
                                        @if ($exam->monitor_noise)
                                            <div class="proctor-media__meter">
                                                <span class="proctor-media__label">Room noise</span>
                                                <div class="proctor-meter"><span data-meter></span></div>
                                                <span class="proctor-media__hint" data-noise-hint>Stay silent for a few seconds while we check your room.</span>
                                            </div>
                                        @endif
                                    </div>
                                    <button type="button" class="usa-button usa-button--outline margin-top-1" data-request-media>Allow {{ $exam->require_camera ? 'camera' : 'microphone' }} access</button>
                                </li>
                            @endif
                            @if ($exam->require_camera)
                                <li class="proctor-step" data-step="face">
                                    <div class="proctor-step__head"><span class="proctor-step__status" data-status>Not checked</span><strong>Your face on camera</strong></div>
                                    <p class="proctor-step__message" data-message>Allow the camera first. Then sit facing the screen as you will during the test.</p>
                                </li>
                            @endif
                            @if ($exam->block_second_screen)
                                <li class="proctor-step" data-step="screen">
                                    <div class="proctor-step__head"><span class="proctor-step__status" data-status>Checking</span><strong>Single screen</strong></div>
                                    <p class="proctor-step__message" data-message>Checking your displays&hellip;</p>
                                </li>
                            @endif
                        </ol>

                        <div class="usa-alert usa-alert--slim margin-top-3" data-summary hidden>
                            <div class="usa-alert__body"><p class="usa-alert__text" data-summary-text></p></div>
                        </div>
                    </section>

                    @if ($exam->require_camera)
                        <p class="text-base">On the test day you will also do a short room scan (four photos of your room and ears) before the timer starts. It is not part of this check.</p>
                    @endif

                    <div class="margin-top-3">
                        <a href="{{ route('cbt.welcome', $token) }}" class="usa-button usa-button--outline">Back to the test page</a>
                    </div>
                    <p class="text-base">If a check fails and you cannot fix it, email the Office of the Registrar at <a href="mailto:{{ config('recruitment.contact_email') }}">{{ config('recruitment.contact_email') }}</a> and quote your application number ({{ $application->application_number }}).</p>
                </div>
            </section>
        </div>
    </div>
@endsection
