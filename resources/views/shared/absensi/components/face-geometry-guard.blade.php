{{-- resources/views/shared/absensi/components/face-geometry-guard.blade.php --}}
{{-- Validator Geometri, Posisi Oval, Pencahayaan, & Pose Wajah Seragam (Registrasi, Absen Masuk, Absen Keluar) --}}
<script>
    window.FaceGeometryGuard = window.FaceGeometryGuard || (function () {
        const MAX_AI_SIZE = 224;
        let guardCanvas = null;
        let guardCtx = null;

        function drawFrameToCanvas(videoEl) {
            const vw = videoEl?.videoWidth || 0;
            const vh = videoEl?.videoHeight || 0;
            if (!vw || !vh) return null;

            const scale = Math.min(1, MAX_AI_SIZE / Math.max(vw, vh));
            const cw = Math.max(1, Math.round(vw * scale));
            const ch = Math.max(1, Math.round(vh * scale));

            if (!guardCanvas) {
                guardCanvas = document.createElement('canvas');
                guardCtx = guardCanvas.getContext('2d', { alpha: false, willReadFrequently: true });
            }
            if (guardCanvas.width !== cw || guardCanvas.height !== ch) {
                guardCanvas.width = cw;
                guardCanvas.height = ch;
            }
            guardCtx.drawImage(videoEl, 0, 0, cw, ch);
            return { canvas: guardCanvas, ctx: guardCtx, cw, ch, vw, vh };
        }

        function measureFaceBrightness(ctx, cw, ch, box) {
            try {
                const x = Math.max(0, Math.floor(box.x));
                const y = Math.max(0, Math.floor(box.y));
                const w = Math.max(1, Math.min(cw - x, Math.floor(box.width)));
                const h = Math.max(1, Math.min(ch - y, Math.floor(box.height)));
                const data = ctx.getImageData(x, y, w, h).data;
                let sum = 0;
                let count = 0;
                for (let i = 0; i < data.length; i += 16) {
                    sum += 0.299 * data[i] + 0.587 * data[i + 1] + 0.114 * data[i + 2];
                    count++;
                }
                return count > 0 ? (sum / count) : 128;
            } catch (_) {
                return 128;
            }
        }

        function avgPoint(pts) {
            if (!pts || !pts.length) return { x: 0, y: 0 };
            let sx = 0, sy = 0;
            for (let i = 0; i < pts.length; i++) {
                sx += pts[i].x;
                sy += pts[i].y;
            }
            return { x: sx / pts.length, y: sy / pts.length };
        }

        /**
         * Cek bounding-box wajah terhadap lingkaran oval nyata di layar
         * dengan memperhitungkan CSS object-cover dan mirroring kamera depan (scaleX(-1)).
         */
        function checkOvalPlacement(videoEl, ovalRingEl, box, cw, ch, vw, vh, isMirrored) {
            const vRect = videoEl.getBoundingClientRect ? videoEl.getBoundingClientRect() : null;
            const oRect = ovalRingEl && ovalRingEl.getBoundingClientRect ? ovalRingEl.getBoundingClientRect() : null;

            if (vRect && vRect.width > 0 && vRect.height > 0 && oRect && oRect.width > 0 && oRect.height > 0) {
                const coverScale = Math.max(vRect.width / vw, vRect.height / vh);
                const rw = vw * coverScale;
                const rh = vh * coverScale;
                const offX = (vRect.width - rw) / 2;
                const offY = (vRect.height - rh) / 2;

                const nx1 = box.x / cw;
                const nx2 = (box.x + box.width) / cw;
                const ny1 = box.y / ch;
                const ny2 = (box.y + box.height) / ch;

                const mx1 = isMirrored ? (1 - nx2) : nx1;
                const mx2 = isMirrored ? (1 - nx1) : nx2;

                const sx1 = vRect.left + offX + mx1 * rw;
                const sx2 = vRect.left + offX + mx2 * rw;
                const sy1 = vRect.top + offY + ny1 * rh;
                const sy2 = vRect.top + offY + ny2 * rh;

                const faceW = sx2 - sx1;
                const faceH = sy2 - sy1;
                const faceCx = (sx1 + sx2) / 2;
                const faceCy = (sy1 + sy2) / 2;

                const ovalW = oRect.width;
                const ovalH = oRect.height;
                const ovalCx = oRect.left + ovalW / 2;
                const ovalCy = oRect.top + ovalH / 2;

                const widthRatio = faceW / ovalW;
                const heightRatio = faceH / ovalH;
                const dx = (faceCx - ovalCx) / ovalW;
                const dy = (faceCy - ovalCy) / ovalH;

                if (widthRatio < 0.36 || heightRatio < 0.28) {
                    return {
                        ok: false,
                        code: 'too_far',
                        state: 'warning',
                        badge: 'DEKATKAN WAJAH',
                        message: 'Dekatkan wajah ke dalam lingkaran'
                    };
                }

                if (widthRatio > 1.12 || heightRatio > 1.02) {
                    return {
                        ok: false,
                        code: 'too_close',
                        state: 'warning',
                        badge: 'JAUHKAN SEDIKIT',
                        message: 'Jauhkan sedikit agar wajah utuh di lingkaran'
                    };
                }

                if (Math.abs(dx) > 0.18) {
                    return {
                        ok: false,
                        code: 'off_center_x',
                        state: 'warning',
                        badge: dx > 0 ? 'GESER SEDIKIT KE KIRI' : 'GESER SEDIKIT KE KANAN',
                        message: 'Geser wajah ke tengah lingkaran'
                    };
                }

                if (Math.abs(dy) > 0.18) {
                    return {
                        ok: false,
                        code: 'off_center_y',
                        state: 'warning',
                        badge: dy < 0 ? 'TURUNKAN POSISI WAJAH' : 'NAIKKAN POSISI WAJAH',
                        message: dy < 0 ? 'Turunkan posisi wajah ke tengah lingkaran' : 'Naikkan posisi wajah ke tengah lingkaran'
                    };
                }

                const padX = ovalW * 0.12;
                const padY = ovalH * 0.10;
                const outsideOval =
                    sx1 < (oRect.left - padX) ||
                    sx2 > (oRect.right + padX) ||
                    sy1 < (oRect.top - padY) ||
                    sy2 > (oRect.bottom + padY);
                const clippedViewport =
                    sx1 < (vRect.left + 2) ||
                    sx2 > (vRect.right - 2) ||
                    sy1 < (vRect.top + 2) ||
                    sy2 > (vRect.bottom - 2);

                if (outsideOval || clippedViewport) {
                    return {
                        ok: false,
                        code: 'out_of_oval',
                        state: 'warning',
                        badge: 'WAJAH TERPOTONG TEPI',
                        message: 'Jauhkan sedikit agar wajah utuh di lingkaran'
                    };
                }

                return { ok: true };
            }

            // Fallback rasio frame jika DOM rect belum tersedia
            const wr = box.width / cw;
            const cxRaw = (box.x + box.width / 2) / cw;
            const cx = isMirrored ? (1 - cxRaw) : cxRaw;
            const cy = (box.y + box.height / 2) / ch;

            if (wr < 0.24) {
                return { ok: false, code: 'too_far', state: 'warning', badge: 'DEKATKAN WAJAH', message: 'Dekatkan wajah ke dalam lingkaran' };
            }
            if (wr > 0.85) {
                return { ok: false, code: 'too_close', state: 'warning', badge: 'JAUHKAN SEDIKIT', message: 'Jauhkan sedikit agar wajah utuh di lingkaran' };
            }
            if (Math.abs(cx - 0.5) > 0.18) {
                return {
                    ok: false,
                    code: 'off_center_x',
                    state: 'warning',
                    badge: (cx - 0.5) > 0 ? 'GESER SEDIKIT KE KIRI' : 'GESER SEDIKIT KE KANAN',
                    message: 'Geser wajah ke tengah lingkaran'
                };
            }
            if (Math.abs(cy - 0.5) > 0.18) {
                return {
                    ok: false,
                    code: 'off_center_y',
                    state: 'warning',
                    badge: (cy - 0.5) < 0 ? 'TURUNKAN POSISI WAJAH' : 'NAIKKAN POSISI WAJAH',
                    message: (cy - 0.5) < 0 ? 'Turunkan posisi wajah ke tengah lingkaran' : 'Naikkan posisi wajah ke tengah lingkaran'
                };
            }
            return { ok: true };
        }

        function checkHeadPose(landmarks) {
            if (!landmarks || typeof landmarks.getLeftEye !== 'function') {
                return { ok: false, code: 'pose_invalid', state: 'warning', badge: 'HADAPKAN WAJAH LURUS', message: 'Hadapkan wajah lurus ke depan' };
            }

            const leftEye = avgPoint(landmarks.getLeftEye());
            const rightEye = avgPoint(landmarks.getRightEye());
            const nosePts = landmarks.getNose();
            const noseTip = (nosePts && nosePts[3]) ? nosePts[3] : avgPoint(nosePts);
            const mouth = avgPoint(landmarks.getMouth());

            const eyeDx = rightEye.x - leftEye.x;
            const eyeDy = rightEye.y - leftEye.y;
            const eyeDist = Math.hypot(eyeDx, eyeDy);
            if (eyeDist < 8) {
                return { ok: false, code: 'pose_invalid', state: 'warning', badge: 'HADAPKAN WAJAH LURUS', message: 'Hadapkan wajah lurus ke depan' };
            }

            // 1. Kemiringan kepala (Roll): maks 16 derajat
            const rollDeg = Math.abs(Math.atan2(eyeDy, Math.max(1, Math.abs(eyeDx))) * (180 / Math.PI));
            if (rollDeg > 16) {
                return { ok: false, code: 'pose_tilted', state: 'warning', badge: 'KEPALA TERLALU MIRING', message: 'Hadapkan wajah lurus ke depan' };
            }

            // 2. Arah pandang horizontal (Yaw): hidung proporsional di antara mata kiri & kanan
            const eyeMidX = (leftEye.x + rightEye.x) / 2;
            const yawRatio = Math.abs(noseTip.x - eyeMidX) / eyeDist;
            if (yawRatio > 0.28) {
                return { ok: false, code: 'pose_turned', state: 'warning', badge: 'WAJAH MENOLEH', message: 'Hadapkan wajah lurus ke depan' };
            }

            // 3. Arah pandang vertikal dasar (Pitch): tidak menunduk/mendongak ekstrem
            const eyeMidY = (leftEye.y + rightEye.y) / 2;
            const eyeToMouthY = mouth.y - eyeMidY;
            const noseRelY = eyeToMouthY > 4 ? ((noseTip.y - eyeMidY) / eyeToMouthY) : 0.5;
            if (eyeToMouthY <= 4 || noseRelY < 0.18 || noseRelY > 0.84) {
                return { ok: false, code: 'pose_pitch', state: 'warning', badge: 'POSISI WAJAH TIDAK LURUS', message: 'Hadapkan wajah lurus ke depan' };
            }

            return { ok: true };
        }

        async function extractLandmarksForDetection(canvas, det) {
            if (
                typeof faceapi.extractFaces === 'function' &&
                typeof faceapi.extendWithFaceLandmarks === 'function' &&
                typeof faceapi.nets?.faceLandmark68TinyNet?.detectLandmarks === 'function'
            ) {
                const faces = await faceapi.extractFaces(canvas, [det]);
                if (!faces || !faces.length) return null;
                const unshifted = await faceapi.nets.faceLandmark68TinyNet.detectLandmarks(faces[0]);
                if (!unshifted) return null;
                return faceapi.extendWithFaceLandmarks({ detection: det }, unshifted);
            }
            return null;
        }

        /**
         * Validasi menyeluruh 1 frame video:
         * 1) detectAllFaces -> wajib tepat 1 wajah (score >= 0.62)
         * 2) Bounding-box pas di dalam lingkaran oval (ukuran 42%-82%, centering <= 13%, tidak terpotong tepi)
         * 3) Pencahayaan area wajah cukup (luma 42..238)
         * 4) Pose wajah lurus (roll <= 13°, yaw <= 0.24, pitch normal) via faceLandmark68TinyNet
         */
        async function validate(videoEl, ovalRingEl, options) {
            const opts = options || {};
            const isMirrored = opts.mirrored !== false;

            if (typeof faceapi === 'undefined') {
                return { ok: false, code: 'loading', state: 'warning', badge: 'MENYIAPKAN AI WAJAH...', message: 'Mohon tunggu sebentar...' };
            }

            const frame = drawFrameToCanvas(videoEl);
            if (!frame) {
                return { ok: false, code: 'no_frame', state: 'warning', badge: 'MENYIAPKAN KAMERA...', message: 'Posisikan wajah Anda di dalam lingkaran' };
            }

            const detectorOpts = new faceapi.TinyFaceDetectorOptions({
                inputSize: 224,
                scoreThreshold: 0.45
            });

            // 1. Cek jumlah wajah (wajib tepat 1)
            const detections = await faceapi.detectAllFaces(frame.canvas, detectorOpts);
            if (!detections || detections.length === 0) {
                return {
                    ok: false,
                    code: 'no_face',
                    state: 'warning',
                    badge: 'POSISIKAN WAJAH DI LINGKARAN',
                    message: 'Posisikan wajah Anda di dalam lingkaran'
                };
            }

            if (detections.length > 1) {
                return {
                    ok: false,
                    code: 'multiple_faces',
                    state: 'error',
                    badge: 'LEBIH DARI 1 WAJAH',
                    message: 'Pastikan hanya 1 wajah di dalam lingkaran'
                };
            }

            const det = detections[0];
            if (det.score < 0.62) {
                return {
                    ok: false,
                    code: 'low_score',
                    state: 'warning',
                    badge: 'WAJAH KURANG JELAS',
                    message: 'Posisikan wajah jelas di dalam lingkaran'
                };
            }

            // 2. Cek posisi & ukuran terhadap lingkaran oval
            const placement = checkOvalPlacement(
                videoEl,
                ovalRingEl,
                det.box,
                frame.cw,
                frame.ch,
                frame.vw,
                frame.vh,
                isMirrored
            );
            if (!placement.ok) {
                return placement;
            }

            // 3. Cek kecerahan pencahayaan area wajah
            const brightness = measureFaceBrightness(frame.ctx, frame.cw, frame.ch, det.box);
            if (brightness < 42) {
                return {
                    ok: false,
                    code: 'too_dark',
                    state: 'warning',
                    badge: 'CAHAYA TERLALU GELAP',
                    message: 'Cari tempat dengan pencahayaan lebih terang'
                };
            }
            if (brightness > 238) {
                return {
                    ok: false,
                    code: 'too_bright',
                    state: 'warning',
                    badge: 'CAHAYA TERLALU SILAU',
                    message: 'Hindari cahaya berlebih / backlight di wajah'
                };
            }

            // 4. Cek kemiringan & arah pandang (roll/yaw/pitch) memakai faceLandmark68TinyNet
            const withLandmarks = await extractLandmarksForDetection(frame.canvas, det);
            if (!withLandmarks || !withLandmarks.landmarks) {
                return {
                    ok: false,
                    code: 'landmarks_missing',
                    state: 'warning',
                    badge: 'WAJAH KURANG JELAS',
                    message: 'Hadapkan wajah lurus ke depan'
                };
            }

            const pose = checkHeadPose(withLandmarks.landmarks);
            if (!pose.ok) {
                return pose;
            }

            return {
                ok: true,
                code: 'valid',
                state: 'ready',
                badge: 'WAJAH PAS!',
                message: 'Wajah pas di dalam lingkaran',
                detection: det,
                withLandmarks: withLandmarks,
                canvas: frame.canvas
            };
        }

        async function computeDescriptorFromLandmarks(canvas, withLandmarks) {
            if (
                !canvas ||
                !withLandmarks ||
                typeof faceapi.extractFaces !== 'function' ||
                typeof faceapi.nets?.faceRecognitionNet?.computeFaceDescriptor !== 'function'
            ) {
                return null;
            }
            const alignedBox = withLandmarks.landmarks?.align(null, { useDlibAlignment: true }) || withLandmarks.detection;
            const alignedFaces = await faceapi.extractFaces(canvas, [alignedBox]);
            if (!alignedFaces || !alignedFaces.length) return null;
            return await faceapi.nets.faceRecognitionNet.computeFaceDescriptor(alignedFaces[0]);
        }

        return {
            validate: validate,
            computeDescriptorFromLandmarks: computeDescriptorFromLandmarks
        };
    })();
</script>
