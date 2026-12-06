import { captureFrame, createNoiseMeter, describeMediaError, loadFaceDetector, onScreenChange, openMedia, screenStatus, sustainedNoise } from './proctoring';

export function startProctoring(root, { setBlocker, csrf }) {
    const needsCamera = root.dataset.camera === '1';
    const needsNoise = root.dataset.noise === '1';
    const needsScreen = root.dataset.screen === '1';
    const interval = Number(root.dataset.interval) * 1000;
    const threshold = Number(root.dataset.noiseThreshold);
    const retryButton = root.querySelector('[data-retry-media]');
    const noiseWarning = root.querySelector('[data-noise-warning]');
    const cameraBox = document.querySelector('[data-camera-box]');
    const cameraVideo = document.querySelector('[data-camera-video]');
    let stream = null;
    let cameraLost = false;

    const post = (url, body) => fetch(url, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
        credentials: 'same-origin',
        body,
    }).then((response) => {
        if (response.status === 409 || response.status === 403) {
            window.location.reload();
        }
    }).catch(() => {});

    const logEvent = (type, detail = null) => {
        const body = new FormData();
        body.append('type', type);
        if (detail) body.append('detail', detail);
        post(root.dataset.eventUrl, body);
    };

    if (needsScreen) {
        let lastStatus = null;
        const applyScreen = (status) => {
            if (status === 'unsupported') {
                setBlocker('screen', 'This browser cannot confirm that only one screen is connected. Open your test link in Google Chrome or Microsoft Edge on a computer.');
            } else if (status === 'extended') {
                setBlocker('screen', 'A second display is connected. Disconnect the extra monitor or HDMI display to continue.');
            } else {
                setBlocker('screen', null);
            }
            if (lastStatus !== null && status !== lastStatus) {
                if (status === 'extended') logEvent('second_screen');
                if (lastStatus === 'extended' && status === 'single') logEvent('second_screen_removed');
            }
            if (lastStatus === null && status === 'extended') logEvent('second_screen');
            lastStatus = status;
        };
        applyScreen(screenStatus());
        onScreenChange(applyScreen);
    }

    if (!needsCamera && !needsNoise) {
        return;
    }

    const markCameraLost = () => {
        if (!needsCamera) return;
        setBlocker('camera', 'The camera is off or blocked. Turn it back on to continue.');
        retryButton.hidden = false;
        if (!cameraLost) {
            cameraLost = true;
            logEvent('camera_lost');
        }
    };

    const markCameraRestored = () => {
        setBlocker('camera', null);
        retryButton.hidden = true;
        if (cameraLost) {
            cameraLost = false;
            logEvent('camera_restored');
        }
    };

    let noiseMeter = null;
    let lastNoiseEvent = 0;
    let hideWarningTimer = null;

    const startMedia = async () => {
        try {
            stream = await openMedia({ camera: needsCamera, microphone: needsNoise });
        } catch (error) {
            if (needsCamera) {
                setBlocker('camera', describeMediaError(error));
                retryButton.hidden = false;
                if (!cameraLost) {
                    cameraLost = true;
                    logEvent('camera_lost', error?.name ?? 'error');
                }
            }
            return;
        }

        if (needsCamera) {
            cameraVideo.srcObject = stream;
            cameraBox.hidden = false;
            stream.getVideoTracks().forEach((track) => {
                track.addEventListener('ended', markCameraLost);
                track.addEventListener('mute', markCameraLost);
                track.addEventListener('unmute', markCameraRestored);
            });
            markCameraRestored();
        }

        if (needsNoise) {
            noiseMeter?.stop();
            const isNoisy = sustainedNoise(threshold);
            noiseMeter = createNoiseMeter(stream, (level) => {
                if (!isNoisy(level)) return;
                noiseWarning.hidden = false;
                clearTimeout(hideWarningTimer);
                hideWarningTimer = setTimeout(() => { noiseWarning.hidden = true; }, 8000);
                if (performance.now() - lastNoiseEvent > 30000) {
                    lastNoiseEvent = performance.now();
                    logEvent('noise', `level ${level.toFixed(2)}`);
                }
            });
        }
    };

    retryButton.addEventListener('click', startMedia);

    if (needsCamera) {
        loadFaceDetector();

        const takeSnapshot = async () => {
            const track = stream?.getVideoTracks()[0];
            if (!track || track.readyState !== 'live' || track.muted || cameraVideo.readyState < 2) {
                if (stream) markCameraLost();
                return;
            }
            const { blob, faceCount } = await captureFrame(cameraVideo);
            if (!blob) return;
            const body = new FormData();
            body.append('image', blob, 'snapshot.jpg');
            if (faceCount !== null) body.append('face_count', String(faceCount));
            post(root.dataset.snapshotUrl, body);
        };

        setTimeout(takeSnapshot, 4000);
        setInterval(takeSnapshot, interval);
    }

    startMedia();
}
