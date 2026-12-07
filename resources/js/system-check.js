import { analyseFrame, createVoiceMeter, describeMediaError, onScreenChange, openMedia, screenStatus } from './proctoring';

const panel = document.querySelector('[data-system-check]');

if (panel) {
    const needsCamera = panel.dataset.camera === '1';
    const needsNoise = panel.dataset.noise === '1';
    const needsScreen = panel.dataset.screen === '1';
    const threshold = Number(panel.dataset.noiseThreshold);
    const results = {};

    const setStep = (name, status, message, ok) => {
        const step = panel.querySelector(`[data-step="${name}"]`);
        if (!step) return;
        step.dataset.state = ok === true ? 'ok' : ok === false ? 'error' : 'warn';
        if (ok === 'warn') ok = true;
        step.querySelector('[data-status]').textContent = status;
        if (message !== undefined) step.querySelector('[data-message]').innerHTML = message;
        if (ok !== undefined) results[name] = ok;
        summarise();
    };

    const summarise = () => {
        const steps = [...panel.querySelectorAll('[data-step]')].map((step) => step.dataset.step);
        const done = steps.filter((name) => name in results);
        const summary = panel.querySelector('[data-summary]');
        if (done.length < steps.length) return;
        const failed = steps.filter((name) => results[name] === false);
        summary.hidden = false;
        summary.classList.toggle('usa-alert--success', failed.length === 0);
        summary.classList.toggle('usa-alert--error', failed.length > 0);
        panel.querySelector('[data-summary-text]').innerHTML = failed.length === 0
            ? '<strong>Your computer is ready for the test.</strong> Use the same computer, browser and room on the test day.'
            : `<strong>${failed.length} check${failed.length > 1 ? 's' : ''} need${failed.length > 1 ? '' : 's'} attention.</strong> Follow the advice above, then reload this page to check again.`;
    };

    const brands = navigator.userAgentData?.brands?.map((brand) => brand.brand) ?? [];
    const isMobile = navigator.userAgentData?.mobile ?? /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent);
    const isEdge = brands.includes('Microsoft Edge') || /Edg\//.test(navigator.userAgent);
    const isChrome = brands.includes('Google Chrome') || (/Chrome\//.test(navigator.userAgent) && !/Edg\/|OPR\/|SamsungBrowser/.test(navigator.userAgent));
    if (isMobile) {
        setStep('browser', 'Not suitable', 'You are using a phone or tablet. Use a <strong>laptop or desktop computer</strong> for the test.', false);
    } else if (isChrome || isEdge) {
        setStep('browser', 'Passed', `You are using ${isEdge ? 'Microsoft Edge' : 'Google Chrome'} on a computer.`, true);
    } else {
        setStep('browser', 'Change browser', 'Open your test link in <strong>Google Chrome</strong> or <strong>Microsoft Edge</strong>. Other browsers may not run the test correctly.', false);
    }

    const checkConnection = async () => {
        const times = [];
        for (let i = 0; i < 3; i++) {
            const started = performance.now();
            const response = await fetch(`${panel.dataset.pingUrl}?t=${Date.now()}`, { cache: 'no-store', credentials: 'same-origin' }).catch(() => null);
            if (!response?.ok) {
                setStep('connection', 'Failed', 'The test server could not be reached. Check your internet connection and reload this page.', false);
                return;
            }
            times.push(performance.now() - started);
        }
        const average = Math.round(times.reduce((sum, time) => sum + time, 0) / times.length);
        if (average > 2000) {
            setStep('connection', 'Slow', `Your connection is slow (about ${(average / 1000).toFixed(1)} seconds per request). Your answers are saved as you go, but use a stronger connection if you can.`, 'warn');
        } else {
            setStep('connection', 'Passed', 'Your connection to the test server is working.', true);
        }
    };
    checkConnection();

    const fullscreenButton = panel.querySelector('[data-try-fullscreen]');
    if (!document.documentElement.requestFullscreen) {
        fullscreenButton.hidden = true;
        setStep('fullscreen', 'Not supported', 'This browser cannot show the test in full screen. Use Google Chrome or Microsoft Edge on a computer.', false);
    } else {
        fullscreenButton.addEventListener('click', async () => {
            try {
                await document.documentElement.requestFullscreen();
                setStep('fullscreen', 'Passed', 'Full screen works. Press <strong>Esc</strong> to come back.', true);
                setTimeout(() => document.fullscreenElement && document.exitFullscreen(), 3000);
            } catch {
                setStep('fullscreen', 'Failed', 'Full screen was blocked. Use Google Chrome or Microsoft Edge, and do not block full screen in the browser settings.', false);
            }
        });
    }

    if (needsScreen) {
        const applyScreen = (status) => {
            if (status === 'single') setStep('screen', 'Passed', 'Only one display is connected.', true);
            if (status === 'extended') setStep('screen', 'Action needed', 'A second display is connected. Disconnect the extra monitor or HDMI display before the test.', false);
            if (status === 'unsupported') setStep('screen', 'Not supported', 'This browser cannot check your displays. Use Google Chrome or Microsoft Edge on a laptop or desktop computer.', false);
        };
        applyScreen(screenStatus());
        onScreenChange(applyScreen);
    }

    const checkFace = async (video) => {
        let lastCount = null;
        for (let i = 0; i < 20; i++) {
            await new Promise((resolve) => setTimeout(resolve, 1500));
            if (video.readyState < 2) continue;
            const { faceCount } = await analyseFrame(video, { withImage: false });
            if (faceCount === null) {
                setStep('face', 'Passed', 'Your camera is showing a picture. Make sure your face is clearly visible and well lit.', true);
                return;
            }
            lastCount = faceCount;
            if (faceCount === 1) {
                setStep('face', 'Passed', 'Your face is clearly visible. Sit like this during the test.', true);
                return;
            }
            setStep('face', 'Adjust', faceCount === 0
                ? 'We cannot see your face. Sit facing the screen, in good light, with nothing covering the camera.'
                : 'We can see more than one face. Sit the test alone.');
        }
        setStep('face', 'Needs attention', lastCount === 0
            ? 'Your face could not be seen clearly. Improve the lighting (light in front of you, not behind) and sit facing the camera, then reload this page.'
            : 'More than one face was seen. You must take the test alone.', false);
    };

    const mediaButton = panel.querySelector('[data-request-media]');
    mediaButton?.addEventListener('click', async () => {
        mediaButton.disabled = true;
        setStep('media', 'Waiting', 'Your browser is asking for permission. Choose <strong>Allow</strong>.');
        try {
            const stream = await openMedia({ camera: needsCamera, microphone: needsNoise });
            panel.querySelector('[data-media]').hidden = false;
            mediaButton.hidden = true;

            if (needsCamera) {
                const preview = panel.querySelector('[data-preview]');
                preview.srcObject = stream;
                setStep('face', 'Checking', 'Looking for your face&hellip;');
                checkFace(preview);
            }

            if (!needsNoise) {
                setStep('media', 'Passed', 'Your camera is working.', true);
                return;
            }

            setStep('media', 'Checking', 'Stay silent for a few seconds while we check your room.');
            const meter = panel.querySelector('[data-meter]');
            const hint = panel.querySelector('[data-noise-hint]');
            const startedAt = performance.now();
            const loudFrames = [];

            createVoiceMeter(stream, ({ level, speech }) => {
                meter.style.width = `${Math.min(100, (level / (threshold * 2)) * 100)}%`;
                meter.dataset.loud = level >= threshold || speech ? 'true' : 'false';
                loudFrames.push(level >= threshold);
                if (loudFrames.length > 30) loudFrames.shift();
                if (performance.now() - startedAt < 3500) return;

                const loud = loudFrames.filter(Boolean).length / loudFrames.length > 0.7;
                const message = speech
                    ? 'We can hear talking. On the test day you must be alone and silent; talking is recorded for review.'
                    : loud
                        ? 'Your surroundings are noisy. Choose a quieter room for the test.'
                        : 'Your room is quiet enough.';
                hint.textContent = message;
                setStep('media', speech ? 'Talking heard' : loud ? 'Noisy room' : 'Passed', speech || loud
                    ? message
                    : `${needsCamera ? 'Your camera and microphone are working' : 'Your microphone is working'} and your room is quiet.`, speech || loud ? 'warn' : true);
            });
        } catch (error) {
            mediaButton.disabled = false;
            setStep('media', 'Not allowed', describeMediaError(error), false);
        }
    });
}
