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

export function createNoiseMeter(stream, onLevel) {
    const context = new AudioContext();
    const source = context.createMediaStreamSource(stream);
    const analyser = context.createAnalyser();
    analyser.fftSize = 2048;
    source.connect(analyser);
    const samples = new Float32Array(analyser.fftSize);

    const timer = setInterval(() => {
        analyser.getFloatTimeDomainData(samples);
        let sum = 0;
        for (const sample of samples) {
            sum += sample * sample;
        }
        onLevel(Math.sqrt(sum / samples.length));
    }, 200);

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

export function sustainedNoise(threshold, { windowMs = 3000, ratio = 0.8 } = {}) {
    const readings = [];

    return (level) => {
        const now = performance.now();
        readings.push({ at: now, loud: level >= threshold });
        while (readings.length && now - readings[0].at > windowMs) {
            readings.shift();
        }
        const loud = readings.filter((reading) => reading.loud).length;

        return readings.length >= 10 && loud / readings.length >= ratio;
    };
}

let detectorPromise = null;

export function loadFaceDetector() {
    detectorPromise ??= FaceDetector.createFromOptions(
        { wasmLoaderPath, wasmBinaryPath },
        { baseOptions: { modelAssetPath }, runningMode: 'IMAGE', minDetectionConfidence: 0.6 },
    ).catch(() => null);

    return detectorPromise;
}

export async function captureFrame(video) {
    const canvas = document.createElement('canvas');
    canvas.width = 320;
    canvas.height = 240;
    canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

    const detector = await loadFaceDetector();
    let faceCount = null;

    if (detector) {
        try {
            faceCount = detector.detect(canvas).detections.length;
        } catch {
            faceCount = null;
        }
    }

    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.7));

    return { blob, faceCount };
}
