import { analyseFrame, createVoiceMeter, describeMediaError, onScreenChange, openMedia, screenStatus } from './proctoring';

const panel = document.querySelector('[data-proctoring-check]');

if (panel) {
    const needsCamera = panel.dataset.camera === '1';
    const needsNoise = panel.dataset.noise === '1';
    const needsScreen = panel.dataset.screen === '1';
    const threshold = Number(panel.dataset.noiseThreshold);
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const startButton = document.querySelector('[data-start-button]');
    const startHint = document.querySelector('[data-start-hint]');
    const consent = document.getElementById('proctoring_consent');
    const state = { media: !(needsCamera || needsNoise), scan: !needsCamera, screen: !needsScreen };
    const scanned = new Set();
    let preview = null;

    const setStep = (name, status, message, ok) => {
        const step = panel.querySelector(`[data-step="${name}"]`);
        if (!step) return;
        step.dataset.state = ok === true ? 'ok' : ok === false ? 'error' : 'warn';
        step.querySelector('[data-status]').textContent = status;
        if (message !== undefined) step.querySelector('[data-message]').innerHTML = message;
    };

    const refresh = () => {
        const ready = state.media && state.scan && state.screen && consent.checked;
        startButton.disabled = !ready;
        if (startHint) {
            startHint.textContent = ready ? 'All checks passed.' : 'Complete the checks above and tick the agreement to enable this button.';
        }
    };

    consent.addEventListener('change', refresh);

    if (needsScreen) {
        const applyScreen = (status) => {
            state.screen = status === 'single';
            if (status === 'single') setStep('screen', 'Passed', 'Only one display is connected.', true);
            if (status === 'extended') setStep('screen', 'Action needed', 'A second display is connected. Disconnect the extra monitor or HDMI display, or set your display to show on one screen only.', false);
            if (status === 'unsupported') setStep('screen', 'Not supported', 'This browser cannot check your displays. Open this link in <strong>Google Chrome</strong> or <strong>Microsoft Edge</strong> on a laptop or desktop computer.', false);
            refresh();
        };
        applyScreen(screenStatus());
        onScreenChange(applyScreen);
    }

    const scanList = panel.querySelector('[data-room-scan]');
    panel.querySelectorAll('[data-scan-capture]').forEach((button) => {
        button.addEventListener('click', async () => {
            const step = button.dataset.scanCapture;
            button.disabled = true;
            button.textContent = 'Uploading...';
            const { blob, faceCount } = await analyseFrame(preview, { width: 640, height: 480 });
            const body = new FormData();
            body.append('step', step);
            body.append('image', blob, `${step}.jpg`);
            if (faceCount !== null) body.append('face_count', String(faceCount));
            const response = await fetch(panel.dataset.roomScanUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                credentials: 'same-origin',
                body,
            }).catch(() => null);
            button.disabled = false;
            if (!response?.ok) {
                button.textContent = 'Try again';
                return;
            }
            const result = await response.json();
            scanned.add(step);
            button.textContent = 'Retake';
            panel.querySelector(`[data-scan-step="${step}"]`).dataset.done = 'true';
            state.scan = result.complete === true;
            setStep('scan', state.scan ? 'Passed' : `${scanned.size} of 4`, state.scan ? 'Room scan complete.' : 'Take a photo for each item below.', state.scan ? true : undefined);
            refresh();
        });
    });

    const mediaButton = panel.querySelector('[data-request-media]');
    mediaButton?.addEventListener('click', async () => {
        mediaButton.disabled = true;
        setStep('media', 'Waiting', 'Your browser is asking for permission. Choose <strong>Allow</strong>.');
        try {
            const stream = await openMedia({ camera: needsCamera, microphone: needsNoise });
            panel.querySelector('[data-media]').hidden = false;
            mediaButton.hidden = true;

            if (needsCamera) {
                preview = panel.querySelector('[data-preview]');
                preview.srcObject = stream;
                scanList.hidden = false;
                setStep('scan', '0 of 4', 'Take a photo for each item below.');
            }

            if (!needsNoise) {
                state.media = true;
                setStep('media', 'Passed', 'Your camera is working. Make sure your face is clearly visible and well lit.', true);
                refresh();
                return;
            }

            setStep('media', 'Checking', 'Stay silent for a few seconds while we check your room.');
            const meter = panel.querySelector('[data-meter]');
            const hint = panel.querySelector('[data-noise-hint]');
            const startedAt = performance.now();
            const loudFrames = [];
            let checked = false;

            createVoiceMeter(stream, ({ level, speech }) => {
                meter.style.width = `${Math.min(100, (level / (threshold * 2)) * 100)}%`;
                meter.dataset.loud = level >= threshold || speech ? 'true' : 'false';
                loudFrames.push(level >= threshold);
                if (loudFrames.length > 30) loudFrames.shift();
                const loud = loudFrames.filter(Boolean).length / loudFrames.length > 0.7;

                if (!checked && performance.now() - startedAt > 3500) {
                    checked = true;
                    state.media = true;
                    refresh();
                }

                if (checked) {
                    const message = speech
                        ? 'We can hear talking. You must take the test alone and in silence; talking during the test is recorded for review.'
                        : loud
                            ? 'Your surroundings are noisy. Move to a quieter room if you can.'
                            : 'Your room is quiet enough.';
                    hint.textContent = message;
                    setStep('media', speech ? 'Talking heard' : loud ? 'Noisy room' : 'Passed', speech || loud
                        ? message
                        : `${needsCamera ? 'Your camera and microphone are working' : 'Your microphone is working'} and your room is quiet.`, speech || loud ? undefined : true);
                }
            });
        } catch (error) {
            mediaButton.disabled = false;
            setStep('media', 'Not allowed', describeMediaError(error), false);
        }
    });

    refresh();
}
