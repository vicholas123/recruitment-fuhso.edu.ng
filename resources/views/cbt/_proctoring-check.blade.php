<section class="proctor-check" data-proctoring-check
    data-camera="{{ $exam->require_camera ? '1' : '0' }}"
    data-noise="{{ $exam->monitor_noise ? '1' : '0' }}"
    data-screen="{{ $exam->block_second_screen ? '1' : '0' }}"
    data-noise-threshold="{{ config('recruitment.proctoring.noise_threshold') }}"
    data-room-scan-url="{{ route('cbt.room-scan', $token) }}">
    <h2 class="proctor-check__title">This test is monitored</h2>

    <div class="proctor-notice">
        <p class="margin-top-0"><strong>Before you start, please read how you will be monitored.</strong></p>
        <ul class="usa-list">
            @if ($exam->require_camera)
                <li><strong>Room scan:</strong> before the timer starts, you will show your surroundings and both ears to the camera. Four photos are taken.</li>
                <li><strong>Camera:</strong> a still photo of you is taken about every {{ config('recruitment.proctoring.snapshot_interval_seconds') }} seconds while you write the test, and when you look away from the screen for a while. No video is recorded. Photos are checked automatically for whether one face is visible and facing the screen; any flag is reviewed by a person.</li>
            @endif
            @if ($exam->monitor_noise)
                <li><strong>Microphone:</strong> listens for talking. <strong>Sound is not recorded unless talking is detected</strong>; then a short audio clip (about {{ config('recruitment.proctoring.clip_seconds') }} seconds) is recorded for review. Sit the test alone, in silence, in a quiet room.</li>
            @endif
            @if ($exam->block_second_screen)
                <li><strong>Screen:</strong> only one display may be connected. Disconnect any extra monitor or HDMI display before you start.</li>
            @endif
            <li><strong>Purpose:</strong> to make sure the test is taken fairly by the invited candidate.</li>
            <li><strong>Who can see it:</strong> only authorised recruitment staff of the University.</li>
            @if ($exam->require_camera)
                <li><strong>Retention:</strong> photos and audio clips are deleted automatically {{ config('recruitment.proctoring.snapshot_retention_days') }} days after the test.</li>
            @endif
            <li><strong>Browser:</strong> use Google Chrome or Microsoft Edge on a laptop or desktop computer.</li>
        </ul>
        <p class="margin-bottom-0">If you have a question about this, contact the Office of the Registrar at <a href="mailto:{{ config('recruitment.contact_email') }}">{{ config('recruitment.contact_email') }}</a> before you start.</p>
    </div>

    <ol class="proctor-steps">
        @if ($exam->require_camera || $exam->monitor_noise)
            <li class="proctor-step" data-step="media">
                <div class="proctor-step__head">
                    <span class="proctor-step__status" data-status>Not checked</span>
                    <strong>{{ $exam->require_camera && $exam->monitor_noise ? 'Camera and microphone' : ($exam->require_camera ? 'Camera' : 'Microphone') }}</strong>
                </div>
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
            <li class="proctor-step" data-step="scan">
                <div class="proctor-step__head">
                    <span class="proctor-step__status" data-status>Not started</span>
                    <strong>Room scan</strong>
                </div>
                <p class="proctor-step__message" data-message>Allow the camera first. You will then show your room and both ears, one photo at a time.</p>
                <div class="room-scan" data-room-scan hidden>
                    <ol class="room-scan__list">
                        @foreach (\App\Models\AttemptSnapshot::ROOM_SCAN_STEPS as $step => $label)
                            <li class="room-scan__item" data-scan-step="{{ $step }}">
                                <span class="room-scan__label">{{ $label }}</span>
                                <span class="room-scan__hint">
                                    @switch($step)
                                        @case('left') Turn your laptop or camera slowly to show the area to your left. @break
                                        @case('behind') Turn the camera to show the area behind your screen, including any other screen or person. @break
                                        @case('right') Turn the camera to show the area to your right. @break
                                        @default Turn your head left, then right, so both ears are clearly visible.
                                    @endswitch
                                </span>
                                <button type="button" class="usa-button usa-button--outline room-scan__button" data-scan-capture="{{ $step }}">Take photo</button>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </li>
        @endif
        @if ($exam->block_second_screen)
            <li class="proctor-step" data-step="screen">
                <div class="proctor-step__head">
                    <span class="proctor-step__status" data-status>Checking</span>
                    <strong>Single screen</strong>
                </div>
                <p class="proctor-step__message" data-message>Checking your displays&hellip;</p>
            </li>
        @endif
    </ol>

    <div class="usa-checkbox margin-top-2">
        <input class="usa-checkbox__input" id="proctoring_consent" type="checkbox" name="proctoring_consent" value="1" form="start-form" required>
        <label class="usa-checkbox__label" for="proctoring_consent">I have read how this test is monitored and I agree to it.</label>
    </div>
</section>
