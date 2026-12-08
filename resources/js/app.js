import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import { Html5Qrcode } from 'html5-qrcode';
import { createIsoOfficeRenderer } from './iso-office-map';

window.Alpine = Alpine;
window.Chart = Chart;
window.Html5Qrcode = Html5Qrcode;
window.createIsoOfficeRenderer = createIsoOfficeRenderer;

// Web Audio API Scan Success Chime (tanpa dependensi file audio eksternal)
let sharedAudioCtx = null;

function getAudioContext() {
    const AudioCtx = window.AudioContext || window.webkitAudioContext;
    if (!AudioCtx) return null;
    if (!sharedAudioCtx || sharedAudioCtx.state === 'closed') {
        sharedAudioCtx = new AudioCtx();
    }
    return sharedAudioCtx;
}

window.unlockScanAudio = function () {
    try {
        const ctx = getAudioContext();
        if (ctx && ctx.state === 'suspended') {
            ctx.resume().catch(() => {});
        }
    } catch (_) {}
};

document.addEventListener('pointerdown', () => window.unlockScanAudio(), { passive: true });
document.addEventListener('keydown', () => window.unlockScanAudio(), { passive: true });

function playToneSequence(tones, waveType = 'sine', peakGain = 0.22) {
    try {
        const ctx = getAudioContext();
        if (!ctx) return;
        if (ctx.state === 'suspended') {
            ctx.resume().catch(() => {});
        }

        const baseTime = ctx.currentTime + 0.01;
        tones.forEach(({ freq, offset, duration }) => {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = waveType;
            osc.frequency.setValueAtTime(freq, baseTime + offset);

            gain.gain.setValueAtTime(0.0001, baseTime + offset);
            gain.gain.exponentialRampToValueAtTime(peakGain, baseTime + offset + 0.015);
            gain.gain.exponentialRampToValueAtTime(0.0001, baseTime + offset + duration);

            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(baseTime + offset);
            osc.stop(baseTime + offset + duration + 0.02);
        });
    } catch (_) {}
}

window.playScanSuccessSound = function (variant = 'default') {
    const tones = variant === 'login'
        ? [
            { freq: 783.99, offset: 0, duration: 0.11 },
            { freq: 1046.5, offset: 0.09, duration: 0.12 },
            { freq: 1318.51, offset: 0.18, duration: 0.18 },
        ]
        : variant === 'room'
            ? [
                { freq: 880, offset: 0, duration: 0.1 },
                { freq: 1174.66, offset: 0.085, duration: 0.17 },
            ]
            : [
                { freq: 880, offset: 0, duration: 0.1 },
                { freq: 1318.51, offset: 0.085, duration: 0.18 },
            ];

    playToneSequence(tones, 'sine', 0.22);
};

window.playScanErrorSound = function () {
    playToneSequence([
        { freq: 329.63, offset: 0, duration: 0.12 },
        { freq: 220, offset: 0.11, duration: 0.2 },
    ], 'triangle', 0.24);
};

// Global helper for acquiring freshest high-precision GPS fix
window.getCurrentGps = function (timeoutMs = 7000, targetAccuracyMeters = 20) {
    return new Promise((resolve) => {
        if (!('geolocation' in navigator)) {
            resolve({
                latitude: null,
                longitude: null,
                accuracy: null,
                error: 'Perangkat atau browser tidak mendukung GPS. Gunakan browser modern dengan lokasi aktif.',
            });
            return;
        }

        let best = null;
        let lastErr = null;
        let settled = false;
        let watchId = null;
        let refineTimer = null;

        const finish = () => {
            if (settled) return;
            settled = true;
            if (watchId !== null) {
                navigator.geolocation.clearWatch(watchId);
            }
            if (best) {
                resolve({
                    latitude: best.coords.latitude,
                    longitude: best.coords.longitude,
                    accuracy: best.coords.accuracy,
                    error: null,
                });
                return;
            }
            const msg = lastErr?.code === 1
                ? 'Izin lokasi GPS ditolak. Izinkan akses lokasi di browser agar bisa absen / scan ruangan.'
                : 'GPS perangkat tidak aktif atau sinyal lokasi tidak ditemukan. Aktifkan GPS terlebih dahulu.';
            resolve({ latitude: null, longitude: null, accuracy: null, error: msg });
        };

        const timer = setTimeout(finish, timeoutMs);

        watchId = navigator.geolocation.watchPosition(
            (pos) => {
                if (!best || (pos.coords.accuracy ?? Infinity) <= (best.coords.accuracy ?? Infinity)) {
                    best = pos;
                }
                if ((pos.coords.accuracy ?? Infinity) <= targetAccuracyMeters) {
                    clearTimeout(timer);
                    if (refineTimer) clearTimeout(refineTimer);
                    finish();
                } else if (!refineTimer) {
                    refineTimer = setTimeout(() => {
                        clearTimeout(timer);
                        finish();
                    }, Math.min(2200, Math.max(800, timeoutMs - 500)));
                }
            },
            (err) => {
                lastErr = err;
                if (err?.code === 1) {
                    clearTimeout(timer);
                    if (refineTimer) clearTimeout(refineTimer);
                    finish();
                }
            },
            {
                enableHighAccuracy: true,
                timeout: timeoutMs,
                maximumAge: 0,
            }
        );
    });
};

window.watchGpsAvailability = function (isAdmin, onUpdate) {
    if (isAdmin) {
        onUpdate({ ready: true, warning: '' });
        return;
    }

    if (!('geolocation' in navigator)) {
        onUpdate({ ready: false, warning: 'Browser ini tidak mendukung GPS. Absensi dan scan ruangan memerlukan GPS aktif.' });
        return;
    }

    if (navigator.permissions?.query) {
        navigator.permissions.query({ name: 'geolocation' }).then((status) => {
            const sync = () => {
                if (status.state === 'denied') {
                    onUpdate({
                        ready: false,
                        warning: 'Izin lokasi GPS diblokir browser. Aktifkan izin lokasi agar bisa melakukan absen atau scan ruangan.',
                    });
                } else {
                    onUpdate({ ready: true, warning: '' });
                }
            };
            sync();
            status.addEventListener('change', sync);
        }).catch(() => {});
    }
};

// Reusable QR Scanner controller (Camera only)
window.createQrScanner = function (elementId, onDecoded, onError) {
    let html5Qr = null;
    let running = false;
    let lastDecoded = '';
    let lastAt = 0;

    return {
        async startCamera() {
            window.unlockScanAudio();
            if (running) return;
            html5Qr = new Html5Qrcode(elementId);
            const config = { fps: 10, qrbox: { width: 230, height: 230 }, aspectRatio: 1.0 };

            try {
                await html5Qr.start({ facingMode: 'environment' }, config, (text) => {
                    const now = Date.now();
                    if (text === lastDecoded && now - lastAt < 3000) {
                        return;
                    }
                    lastDecoded = text;
                    lastAt = now;
                    onDecoded(text);
                });
                running = true;
            } catch (err) {
                try {
                    const cameras = await Html5Qrcode.getCameras();
                    if (cameras && cameras.length > 0) {
                        await html5Qr.start(cameras[0].id, config, (text) => {
                            const now = Date.now();
                            if (text === lastDecoded && now - lastAt < 3000) {
                                return;
                            }
                            lastDecoded = text;
                            lastAt = now;
                            onDecoded(text);
                        });
                        running = true;
                        return;
                    }
                } catch (_) {}
                if (onError) {
                    onError('Kamera tidak tersedia atau izin kamera ditolak. Pastikan akses kamera diizinkan.');
                }
            }
        },
        async stopCamera() {
            if (html5Qr && running) {
                try {
                    await html5Qr.stop();
                    await html5Qr.clear();
                } catch (_) {}
                running = false;
            }
        },
    };
};

// PWA Service Worker registration
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}

Alpine.start();
