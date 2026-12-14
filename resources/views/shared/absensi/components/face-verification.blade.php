{{-- resources/views/shared/absensi/components/face-verification.blade.php --}}
{{-- Komponen Verifikasi Wajah Cepat & Offline (Local face-api.min.js + WebGL + Immediate Warm-up) --}}
<input type="hidden" id="saved-face-descriptor" value="{{ Auth::user()->employe?->face_descriptor }}">

<script defer src="{{ asset('js/face-api.min.js') }}"></script>

<script>
    window.FaceVerifier = (function () {
        let faceapiLoaded = false;
        let loadPromise = null;
        let warmedUp = false;
        let warmupPromise = null;
        let backendInitialized = false;
        let cachedRegisteredDescriptor = null;
        let reusableCanvas = null;

        const MODEL_URL = '{{ asset("face-api-model") }}';

        function getRegisteredDescriptor() {
            if (cachedRegisteredDescriptor) return cachedRegisteredDescriptor;
            const raw = document.getElementById('saved-face-descriptor')?.value;
            if (!raw) return null;
            try {
                const parsed = JSON.parse(raw);
                if (!Array.isArray(parsed) || parsed.length === 0) return null;
                cachedRegisteredDescriptor = new Float32Array(parsed);
                return cachedRegisteredDescriptor;
            } catch (e) {
                return null;
            }
        }

        async function initBackend() {
            if (backendInitialized || typeof faceapi === 'undefined' || !faceapi.tf) return;
            try {
                if (faceapi.tf.getBackend() !== 'webgl') {
                    await faceapi.tf.setBackend('webgl');
                }
                await faceapi.tf.ready();
                backendInitialized = true;
            } catch (e) {
                try {
                    await faceapi.tf.setBackend('cpu');
                    await faceapi.tf.ready();
                    backendInitialized = true;
                } catch (_) { }
            }
        }

        async function loadModels() {
            if (faceapiLoaded) return true;
            if (loadPromise) return loadPromise;

            loadPromise = (async () => {
                let waitScript = 0;
                while (typeof faceapi === 'undefined' && waitScript < 40) {
                    await new Promise(r => setTimeout(r, 50));
                    waitScript++;
                }

                if (typeof faceapi === 'undefined') {
                    loadPromise = null;
                    return false;
                }

                try {
                    await initBackend();
                    await Promise.all([
                        faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
                        faceapi.nets.faceLandmark68TinyNet.loadFromUri(MODEL_URL),
                        faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL)
                    ]);
                    faceapiLoaded = true;
                    // Langsung warm-up WebGL shader tanpa penundaan agar scan pertama instan
                    warmUp();
                    return true;
                } catch (err) {
                    console.error('Gagal memuat model AI:', err);
                    return false;
                } finally {
                    loadPromise = null;
                }
            })();

            return loadPromise;
        }

        async function warmUp() {
            if (warmedUp || !faceapiLoaded || typeof faceapi === 'undefined') return;
            if (warmupPromise) return warmupPromise;

            warmupPromise = (async () => {
                try {
                    const c = document.createElement('canvas');
                    c.width = 160;
                    c.height = 160;
                    const ctx = c.getContext('2d', { alpha: false, willReadFrequently: true });
                    ctx.fillStyle = '#888';
                    ctx.fillRect(0, 0, 160, 160);

                    await faceapi.detectSingleFace(
                        c,
                        new faceapi.TinyFaceDetectorOptions({ inputSize: 160, scoreThreshold: 0.4 })
                    ).catch(() => { });

                    if (typeof faceapi.nets.faceLandmark68TinyNet?.detectLandmarks === 'function') {
                        await faceapi.nets.faceLandmark68TinyNet.detectLandmarks(c).catch(() => { });
                    }

                    if (typeof faceapi.nets.faceRecognitionNet?.computeFaceDescriptor === 'function') {
                        await faceapi.nets.faceRecognitionNet.computeFaceDescriptor(c).catch(() => { });
                    }

                    warmedUp = true;
                } catch (e) {
                    // Abaikan error warm-up agar tidak mengganggu alur utama
                } finally {
                    warmupPromise = null;
                }
            })();

            return warmupPromise;
        }

        async function ensureReady() {
            if (faceapiLoaded) return true;
            return await loadModels();
        }

        async function verify(inputElement) {
            const registeredDescriptor = getRegisteredDescriptor();
            if (!registeredDescriptor) {
                throw new Error('Data wajah belum didaftarkan pada profil Anda.');
            }

            const ready = await ensureReady();
            if (!ready) {
                throw new Error('Sistem AI sedang memuat model, silakan coba 1-2 detik lagi.');
            }

            if (warmupPromise) {
                await warmupPromise.catch(() => { });
            }

            let detectTarget = inputElement;
            const w = inputElement.width || inputElement.videoWidth || 0;
            const h = inputElement.height || inputElement.videoHeight || 0;

            if (w > 400 || h > 400) {
                const MAX_SIZE = 320;
                if (!reusableCanvas) reusableCanvas = document.createElement('canvas');
                if (w > h) {
                    reusableCanvas.width = MAX_SIZE;
                    reusableCanvas.height = Math.round((h / w) * MAX_SIZE);
                } else {
                    reusableCanvas.height = MAX_SIZE;
                    reusableCanvas.width = Math.round((w / h) * MAX_SIZE);
                }
                const ctx = reusableCanvas.getContext('2d', { alpha: false, willReadFrequently: true });
                ctx.drawImage(inputElement, 0, 0, reusableCanvas.width, reusableCanvas.height);
                detectTarget = reusableCanvas;
            }

            const options = new faceapi.TinyFaceDetectorOptions({
                inputSize: 160,
                scoreThreshold: 0.4
            });

            const detection = await faceapi
                .detectSingleFace(detectTarget, options)
                .withFaceLandmarks(true)
                .withFaceDescriptor();

            if (!detection) {
                throw new Error('Wajah tidak terdeteksi. Pastikan wajah tegak lurus dan pencahayaan cukup.');
            }

            const distance = faceapi.euclideanDistance(detection.descriptor, registeredDescriptor);
            if (distance > 0.5) {
                throw new Error('Wajah tidak cocok dengan data profil Anda!');
            }

            return { verified: true, distance: distance };
        }

        let liveDetectBusy = false;
        let lastMismatchAt = 0;

        /**
         * Hitung rata-rata kecerahan (luma 0-255) pada area kotak wajah di canvas.
         */
        function measureFaceBrightness(ctx, canvasW, canvasH, box) {
            try {
                const x = Math.max(0, Math.floor(box.x));
                const y = Math.max(0, Math.floor(box.y));
                const w = Math.max(1, Math.min(canvasW - x, Math.floor(box.width)));
                const h = Math.max(1, Math.min(canvasH - y, Math.floor(box.height)));
                const data = ctx.getImageData(x, y, w, h).data;
                let sum = 0;
                let count = 0;
                // Sample tiap 4 piksel agar sangat ringan
                for (let i = 0; i < data.length; i += 16) {
                    sum += 0.299 * data[i] + 0.587 * data[i + 1] + 0.114 * data[i + 2];
                    count++;
                }
                return count > 0 ? sum / count : 128;
            } catch (_) {
                return 128;
            }
        }

        /**
         * Deteksi wajah super ringan untuk Live Face Guide (hanya TinyFaceDetector, tanpa landmark/descriptor).
         */
        async function detectLive(videoEl) {
            if (!faceapiLoaded || liveDetectBusy || typeof faceapi === 'undefined') return false;
            if (!videoEl || videoEl.readyState < 2 || videoEl.videoWidth === 0) return false;
            liveDetectBusy = true;
            try {
                const res = await faceapi.detectSingleFace(
                    videoEl,
                    new faceapi.TinyFaceDetectorOptions({ inputSize: 160, scoreThreshold: 0.45 })
                );
                return Boolean(res);
            } catch (_) {
                return false;
            } finally {
                liveDetectBusy = false;
            }
        }

        /**
         * Two-Stage Auto-Verify ringan untuk kamera live:
         * Tahap 1: TinyFaceDetector + cek skor (>= 0.65) + posisi tengah oval + cek pencahayaan (brightness).
         * Tahap 2: faceLandmark68TinyNet + faceRecognitionNet (hanya jika lolos Tahap 1 & jeda adaptif 380ms pasca-mismatch).
         */
        async function verifyLive(videoEl) {
            if (!faceapiLoaded || liveDetectBusy || typeof faceapi === 'undefined') return null;
            if (!videoEl || videoEl.readyState < 2 || videoEl.videoWidth === 0) return null;
            const registeredDescriptor = getRegisteredDescriptor();
            if (!registeredDescriptor) return null;

            liveDetectBusy = true;
            try {
                const w = videoEl.videoWidth;
                const h = videoEl.videoHeight;
                const MAX_SIZE = 224;
                if (!reusableCanvas) reusableCanvas = document.createElement('canvas');
                if (w > h) {
                    reusableCanvas.width = MAX_SIZE;
                    reusableCanvas.height = Math.round((h / w) * MAX_SIZE);
                } else {
                    reusableCanvas.height = MAX_SIZE;
                    reusableCanvas.width = Math.round((w / h) * MAX_SIZE);
                }
                const cw = reusableCanvas.width;
                const ch = reusableCanvas.height;
                const ctx = reusableCanvas.getContext('2d', { alpha: false, willReadFrequently: true });
                ctx.drawImage(videoEl, 0, 0, cw, ch);

                // TAHAP 1: Deteksi cepat TinyFaceDetector saja
                const stage1 = await faceapi.detectSingleFace(
                    reusableCanvas,
                    new faceapi.TinyFaceDetectorOptions({ inputSize: 160, scoreThreshold: 0.45 })
                );

                if (!stage1) {
                    return { status: 'no_face' };
                }

                const box = stage1.box;
                const cx = (box.x + box.width / 2) / cw;
                const cy = (box.y + box.height / 2) / ch;
                const isCentered = cx >= 0.22 && cx <= 0.78 && cy >= 0.16 && cy <= 0.84;
                const isLargeEnough = box.width >= cw * 0.18;

                if (stage1.score < 0.65 || !isCentered || !isLargeEnough) {
                    return { status: 'reposition', message: 'POSISIKAN WAJAH DI TENGAH LINGKARAN' };
                }

                // Cek pencahayaan pada area wajah sebelum inferensi berat
                const brightness = measureFaceBrightness(ctx, cw, ch, box);
                if (brightness < 42) {
                    return { status: 'too_dark', message: 'CAHAYA TERLALU GELAP • CARI TEMPAT TERANG' };
                }
                if (brightness > 238) {
                    return { status: 'too_bright', message: 'CAHAYA TERLALU SILAU • HINDARI BACKLIGHT' };
                }

                // Jeda adaptif 380ms pasca-mismatch agar CPU/GPU HP tidak panas
                if (Date.now() - lastMismatchAt < 380) {
                    return { status: 'cooldown' };
                }

                // TAHAP 2: Landmark Tiny + Face Descriptor (6.3 MB) hanya saat wajah sudah stabil & terang
                const detection = await faceapi
                    .detectSingleFace(
                        reusableCanvas,
                        new faceapi.TinyFaceDetectorOptions({ inputSize: 160, scoreThreshold: 0.45 })
                    )
                    .withFaceLandmarks(true)
                    .withFaceDescriptor();

                if (!detection) {
                    return { status: 'no_face' };
                }

                const distance = faceapi.euclideanDistance(detection.descriptor, registeredDescriptor);
                if (distance <= 0.5) {
                    return { status: 'matched', distance };
                }
                lastMismatchAt = Date.now();
                return { status: 'mismatch', distance };
            } catch (_) {
                return null;
            } finally {
                liveDetectBusy = false;
            }
        }

        // Mulai preload model & WebGL segera (tanpa tunda) agar siap secepat mungkin
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => loadModels(), { once: true });
        } else {
            loadModels();
        }

        return {
            preload: loadModels,
            isReady: () => faceapiLoaded && warmedUp,
            isDetectorReady: () => faceapiLoaded,
            detectLive: detectLive,
            verifyLive: verifyLive,
            verify: verify
        };
    })();
</script>
