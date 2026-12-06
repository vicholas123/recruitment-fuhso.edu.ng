import { createNoiseMeter, describeMediaError, onScreenChange, openMedia, screenStatus, sustainedNoise } from './proctoring';

const panel = document.querySelector('[data-proctoring-check]');

if (panel) {
    const needsCamera = panel.dataset.camera === '1';
    const needsNoise = panel.dataset.noise === '1';
    const needsScreen = panel.dataset.screen === '1';
    const threshold = Number(panel.dataset.noiseThreshold);
    const startButton = document.querySelector('[data-start-button]');
    const startHint = document.querySelector('[data-start-hint]');
    const consent = document.getElementById('proctoring_consent');
    const state = { media: !(needsCamera || needsNoise), screen: !needsScreen };

    const setStep = (name, status, message, ok) => {
        const step = panel.querySelector(`[data-step="${name}"]`);
        if (!step) return;
        step.dataset.state = ok === true ? 'ok' : ok === false ? 'error' : 'warn';
        step.querySelector('[data-status]').textContent = status;
        if (message !== undefined) step.querySelector('[data-message]').innerHTML = message;
    };

    const refresh = () => {
        const ready = state.media && state.screen && consent.checked;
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

    const mediaButton = panel.querySelector('[data-request-media]');
    mediaButton?.addEventListener('click', async () => {
        mediaButton.disabled = true;
        setStep('media', 'Waiting', 'Your browser is asking for permission. Choose <strong>Allow</strong>.');
        try {
            const stream = await openMedia({ camera: needsCamera, microphone: needsNoise });
            panel.querySelector('[data-media]').hidden = false;
            mediaButton.hidden = true;

            if (needsCamera) {
                panel.querySelector('[data-preview]').srcObject = stream;
            }

            if (!needsNoise) {
                state.media = true;
                setStep('media', 'Passed', 'Your camera is working. Make sure your face is clearly visible and well lit.', true);
                refresh();
                return;
            }

            setStep('media', 'Checking', 'Stay quiet for a few seconds while we check your room.');
            const meter = panel.querySelector('[data-meter]');
            const hint = panel.querySelector('[data-noise-hint]');
            const isNoisy = sustainedNoise(threshold);
            const startedAt = performance.now();
            let checked = false;

            createNoiseMeter(stream, (level) => {
                meter.style.width = `${Math.min(100, (level / (threshold * 2)) * 100)}%`;
                meter.dataset.loud = level >= threshold ? 'true' : 'false';
                const noisy = isNoisy(level);

                if (!checked && performance.now() - startedAt > 3500) {
                    checked = true;
                    state.media = true;
                    refresh();
                }

                if (checked) {
                    hint.textContent = noisy
                        ? 'Your surroundings are noisy. Move to a quiet room before you start; noise during the test is recorded as a warning.'
                        : 'Your room is quiet enough.';
                    setStep('media', noisy ? 'Noisy room' : 'Passed', noisy
                        ? 'The check found sustained noise. Please move to a quiet room.'
                        : `${needsCamera ? 'Your camera and microphone are working' : 'Your microphone is working'} and your room is quiet.`, noisy ? undefined : true);
                }
            });
        } catch (error) {
            mediaButton.disabled = false;
            setStep('media', 'Not allowed', describeMediaError(error), false);
        }
    });

    refresh();
}
