

<input type="hidden" id="saved-face-descriptor" value="<?php echo e(Auth::user()->employe?->face_descriptor); ?>">

<script>
    (function () {
        const origGetContext = HTMLCanvasElement.prototype.getContext;
        HTMLCanvasElement.prototype.getContext = function (contextType, contextAttributes) {
            if (contextType === '2d') {
                contextAttributes = Object.assign({}, contextAttributes, { willReadFrequently: true });
            }
            return origGetContext.call(this, contextType, contextAttributes);
        };
    })();
</script>

<script defer src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api/dist/face-api.min.js"></script>

<script>
    window.FaceVerifier = (function () {
        let faceapiLoaded = false;
        let faceapiLoading = false;
        let loadPromise = null;
        let warmedUp = false;
        let warmupTimer = null;
        let warmupPromise = null;
        let cachedRegisteredDescriptor = null;
        let reusableCanvas = null;

        const MODEL_URL = '<?php echo e(asset("face-api-model")); ?>';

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

        function scheduleWarmUp(delayMs = 800) {
            if (warmedUp || warmupTimer || warmupPromise) return;
            const run = () => {
                warmupTimer = null;
                warmUp();
            };

            warmupTimer = setTimeout(() => {
                if (typeof requestIdleCallback === 'function') {
                    requestIdleCallback(run, { timeout: 1200 });
                } else {
                    run();
                }
            }, delayMs);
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
                    faceapiLoading = true;
                    await Promise.all([
                        faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
                        faceapi.nets.faceLandmark68TinyNet.loadFromUri(MODEL_URL),
                        faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL)
                    ]);
                    faceapiLoaded = true;
                    scheduleWarmUp(900);
                    return true;
                } catch (err) {
                    console.error('Gagal memuat model AI:', err);
                    return false;
                } finally {
                    faceapiLoading = false;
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

        // Jadwalkan preload ringan saat halaman siap tanpa memblokir render awal
        if (document.readyState === 'complete') {
            setTimeout(() => loadModels(), 300);
        } else {
            window.addEventListener('load', () => {
                setTimeout(() => loadModels(), 300);
            }, { once: true });
        }

        return {
            preload: loadModels,
            verify: verify
        };
    })();
</script><?php /**PATH C:\Users\hi\web_absen\resources\views/shared/absensi/components/face-verification.blade.php ENDPATH**/ ?>