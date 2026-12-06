import { FaceDetector } from '@mediapipe/tasks-vision';
import wasmLoaderPath from '@mediapipe/tasks-vision/vision_wasm_internal.js?url';
import wasmBinaryPath from '@mediapipe/tasks-vision/vision_wasm_internal.wasm?url';
import modelAssetPath from '../models/blaze_face_short_range.tflite?url';

export function screenStatus() {
    if (!('isExtended' in window.screen)) {
        return 'unsupported';
    }

    return window.screen.isExtended ? 'extended' : 'single';
}

export function onScreenChange(callback) {
    if ('onchange' in window.screen) {
        window.screen.addEventListener('change', () => callback(screenStatus()));
    }

    setInterval(() => callback(screenStatus()), 5000);
}

export async function openMedia({ camera, microphone }) {
    return navigator.mediaDevices.getUserMedia({
        video: camera ? { width: { ideal: 640 }, height: { ideal: 480 }, facingMode: 'user' } : false,
        audio: microphone ? { echoCancellation: false, noiseSuppression: false, autoGainControl: false } : false,
    });
}

export function describeMediaError(error) {
    if (!window.isSecureContext || !navigator.mediaDevices) {
        return 'This browser cannot use the camera or microphone. Open the link in Chrome or Edge on a computer.';
    }

    switch (error?.name) {
        case 'NotAllowedError':
        case 'SecurityError':
            return 'Access was blocked. Click the camera icon in the address bar, choose "Allow", then try again.';
        case 'NotFoundError':
        case 'OverconstrainedError':
            return 'No camera or microphone was found. Connect one and try again.';
        case 'NotReadableError':
            return 'The camera or microphone is being used by another application (for example Zoom or Teams). Close it and try again.';
        default:
            return 'The camera or microphone could not be started. Try again, or use Chrome or Edge on a computer.';
    }
}

function percentile(values, fraction) {
    const sorted = [...values].sort((a, b) => a - b);

    return sorted[Math.min(sorted.length - 1, Math.floor(fraction * sorted.length))];
}

export function createVoiceMeter(stream, onFrame, { windowMs = 2000 } = {}) {
    const context = new AudioContext();
    const source = context.createMediaStreamSource(stream);
    const analyser = context.createAnalyser();
    analyser.fftSize = 2048;
    analyser.smoothingTimeConstant = 0.2;
    source.connect(analyser);

    const timeData = new Float32Array(analyser.fftSize);
    const freqData = new Float32Array(analyser.frequencyBinCount);
    const binHz = context.sampleRate / analyser.fftSize;
    const lowBin = Math.floor(300 / binHz);
    const highBin = Math.ceil(3400 / binHz);
    const frames = [];

    const timer = setInterval(() => {
        analyser.getFloatTimeDomainData(timeData);
        analyser.getFloatFrequencyData(freqData);

        let sum = 0;
        for (const sample of timeData) {
            sum += sample * sample;
        }
        const level = Math.sqrt(sum / timeData.length);

        const bins = [];
        let band = 0;
        for (let i = lowBin; i <= highBin; i++) {
            const power = 10 ** (freqData[i] / 10);
            band += power;
            bins.push(power);
        }
        bins.sort((a, b) => b - a);
        const tonal = (bins[0] + bins[1] + bins[2]) / (band + 1e-15) > 0.6;

        const now = performance.now();
        frames.push({ at: now, bandDb: 10 * Math.log10(band + 1e-15), tonal });
        while (frames.length && now - frames[0].at > windowMs) {
            frames.shift();
        }

        const levels = frames.map((frame) => frame.bandDb);
        const peak = percentile(levels, 0.9);
        const trough = percentile(levels, 0.15);
        const middle = (peak + trough) / 2;
        let crossings = 0;
        for (let i = 1; i < levels.length; i++) {
            if ((levels[i - 1] < middle) !== (levels[i] < middle)) crossings++;
        }
        const syllableRate = crossings / 2 / (windowMs / 1000);
        const tonalShare = frames.filter((frame) => frame.tonal).length / frames.length;

        const speech = frames.length >= 30
            && peak > -50
            && peak - trough > 6
            && tonalShare < 0.5
            && syllableRate >= 1.5
            && syllableRate <= 9;

        onFrame({ level, speech });
    }, 50);

    const resume = () => context.state === 'suspended' && context.resume();
    ['click', 'keydown', 'touchstart'].forEach((type) => document.addEventListener(type, resume, { passive: true }));
    resume();

    return {
        stop() {
            clearInterval(timer);
            context.close();
        },
    };
}

export function recordClip(stream, seconds) {
    const audio = new MediaStream(stream.getAudioTracks());
    const mimeType = ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4'].find((type) => window.MediaRecorder?.isTypeSupported(type));

    if (!mimeType) {
        return Promise.resolve(null);
    }

    return new Promise((resolve) => {
        const chunks = [];
        const recorder = new MediaRecorder(audio, { mimeType, audioBitsPerSecond: 32000 });
        recorder.addEventListener('dataavailable', (event) => event.data.size && chunks.push(event.data));
        recorder.addEventListener('stop', () => resolve(new Blob(chunks, { type: mimeType.split(';')[0] })));
        recorder.start();
        setTimeout(() => recorder.state !== 'inactive' && recorder.stop(), seconds * 1000);
    });
}

let detectorPromise = null;

export function loadFaceDetector() {
    detectorPromise ??= FaceDetector.createFromOptions(
        { wasmLoaderPath, wasmBinaryPath },
        { baseOptions: { modelAssetPath }, runningMode: 'IMAGE', minDetectionConfidence: 0.6 },
    ).catch(() => null);

    return detectorPromise;
}

function isLookingAway(detection) {
    const points = detection?.keypoints;
    if (!points || points.length < 3) return null;
    const [rightEye, leftEye, nose] = points;
    const eyeDistance = Math.abs(leftEye.x - rightEye.x);
    if (eyeDistance < 0.01) return true;
    const offset = (nose.x - (rightEye.x + leftEye.x) / 2) / eyeDistance;

    return Math.abs(offset) > 0.45;
}

export async function analyseFrame(video, { width = 320, height = 240, withImage = true } = {}) {
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

    const detector = await loadFaceDetector();
    let faceCount = null;
    let lookingAway = null;

    if (detector) {
        try {
            const detections = detector.detect(canvas).detections;
            faceCount = detections.length;
            lookingAway = faceCount === 1 ? isLookingAway(detections[0]) : null;
        } catch {
            faceCount = null;
        }
    }

    const blob = withImage ? await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.7)) : null;

    return { blob, faceCount, lookingAway };
}

export function captureFrame(video) {
    return analyseFrame(video);
}
