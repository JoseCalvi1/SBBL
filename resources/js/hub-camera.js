/**
 * SBBL HUB — Motor de Cámara Local, VAR Instantáneo y Capítulos YouTube (Fase 1)
 * Soporta Android (Chrome) e iOS (Safari) con detección automática de códec,
 * buffer circular VAR con cabeceras válidas y diferenciación Equipos vs Ranking Individual.
 */
(function (window, document) {
    'use strict';

    const VAR_SEGMENT_MS = 12000;          // Segmentos VAR de 12s (ventana útil de 12-24s)
    const TOURNAMENT_AUTO_CUT_MS = 25 * 60 * 1000; // Auto-corte cada 25 min para proteger RAM en torneos largos

    const state = {
        stream: null,
        quality: '720p60', // '720p60' | '1080p30'
        audioEnabled: true,
        overlayEnabled: true,
        mimeType: '',
        fileExt: 'webm',

        // Compositor Canvas (HUD en directo)
        sourceVideo: null,
        compCanvas: null,
        compCtx: null,
        compStream: null,
        compTimerId: null,
        logoImg: null,
        logoLoaded: false,

        // Contexto actual del Hub
        eventId: null,
        eventName: 'Torneo_SBBL',
        isTeamEvent: false,
        currentRound: null,
        matchId: null,
        matchLabel: '',
        isTeamMatch: false,
        p1Name: 'P1',
        p2Name: 'P2',
        p1Score: 0,
        p2Score: 0,
        lastFinishBanner: null, // { text, color, expiresAt }

        // Grabación principal ('none' | 'tournament' | 'duel')
        recMode: 'none',
        mainRecorder: null,
        mainChunks: [],
        recStartedAt: null,
        segmentIndex: 1,
        segmentTimerId: null,
        uiTimerId: null,
        chapters: [],
        lastLoggedMatchId: null,

        // VAR Rolling Buffer (dos segmentos completos con cabeceras válidas)
        varRecorder: null,
        varChunks: [],
        varRotateTimerId: null,
        prevVarBlob: null,
        currVarBlob: null,
        activeVarSegment: 'curr',
        varObjectUrl: null,
        varSpeed: 0.5,
        varModalOpen: false,

        // UI flags
        batallaPreviewVisible: false
    };

    // --- UTILIDADES ---
    function toast(msg, isError = false) {
        if (typeof window.mostrarToast === 'function') {
            window.mostrarToast(msg, isError);
        } else {
            console.log('[HubCamera]', msg);
        }
    }

    function slugify(text) {
        return String(text || 'SBBL')
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-zA-Z0-9_-]+/g, '_')
            .replace(/^_+|_+$/g, '')
            .substring(0, 48) || 'SBBL';
    }

    function formatDuration(ms) {
        const totalSec = Math.max(0, Math.floor(ms / 1000));
        const h = Math.floor(totalSec / 3600);
        const m = Math.floor((totalSec % 3600) / 60);
        const s = totalSec % 60;
        const pad = n => String(n).padStart(2, '0');
        return h > 0 ? `${h}:${pad(m)}:${pad(s)}` : `${pad(m)}:${pad(s)}`;
    }

    function detectBestMimeType() {
        if (typeof MediaRecorder === 'undefined') {
            return { mimeType: '', ext: 'mp4' };
        }
        const candidates = [
            { mimeType: 'video/mp4;codecs=avc1.42E01E,mp4a.40.2', ext: 'mp4' },
            { mimeType: 'video/mp4', ext: 'mp4' },
            { mimeType: 'video/webm;codecs=vp9,opus', ext: 'webm' },
            { mimeType: 'video/webm;codecs=vp8,opus', ext: 'webm' },
            { mimeType: 'video/webm', ext: 'webm' }
        ];
        for (const c of candidates) {
            try {
                if (MediaRecorder.isTypeSupported(c.mimeType)) return c;
            } catch (e) {}
        }
        return { mimeType: '', ext: 'webm' };
    }

    function downloadBlob(blob, filename) {
        if (!blob || blob.size === 0) return;
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.style.display = 'none';
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        setTimeout(() => {
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        }, 2000);
    }

    function downloadTextFile(text, filename) {
        const blob = new Blob([text], { type: 'text/plain;charset=utf-8' });
        downloadBlob(blob, filename);
    }

    function getOutputStream() {
        if (state.overlayEnabled && state.compStream) return state.compStream;
        return state.stream;
    }

    function bindVideoPreviews() {
        const out = getOutputStream();
        const framingVid = document.getElementById('cameraFramingVideo');
        const batallaVid = document.getElementById('batallaCamPreview');
        const mainVid = document.getElementById('cameraMainPreview');
        if (framingVid) framingVid.srcObject = out || null;
        if (batallaVid) batallaVid.srcObject = out || null;
        if (mainVid) mainVid.srcObject = out || null;
    }

    // --- COMPOSITOR CANVAS (OVERLAY MARCADOR SBBL EN DIRECTO) ---
    function loadLogoOnce() {
        if (state.logoImg) return;
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => { state.logoLoaded = true; };
        img.src = '/images/logo_new.png';
        state.logoImg = img;
    }

    function drawRoundedRect(ctx, x, y, w, h, r) {
        const radius = Math.min(r, w / 2, h / 2);
        ctx.beginPath();
        ctx.moveTo(x + radius, y);
        ctx.arcTo(x + w, y, x + w, y + h, radius);
        ctx.arcTo(x + w, y + h, x, y + h, radius);
        ctx.arcTo(x, y + h, x, y, radius);
        ctx.arcTo(x, y, x + w, y, radius);
        ctx.closePath();
    }

    function drawOverlayHUD(ctx, W, H) {
        const scale = W / 1280;
        const pad = Math.round(16 * scale);

        if (state.matchId) {
            // Barra superior de marcador en partida activa
            const barW = Math.min(W - pad * 2, Math.round(760 * scale));
            const barH = Math.round(62 * scale);
            const barX = Math.round((W - barW) / 2);
            const barY = pad;

            ctx.save();
            drawRoundedRect(ctx, barX, barY, barW, barH, Math.round(12 * scale));
            ctx.fillStyle = 'rgba(5, 7, 14, 0.84)';
            ctx.fill();
            ctx.lineWidth = Math.max(1.5, 2 * scale);
            ctx.strokeStyle = 'rgba(34, 211, 238, 0.55)';
            ctx.stroke();

            // Acentos laterales P1 (cian) y P2 (rojo)
            ctx.fillStyle = '#06b6d4';
            ctx.fillRect(barX + Math.round(4 * scale), barY + Math.round(8 * scale), Math.round(5 * scale), barH - Math.round(16 * scale));
            ctx.fillStyle = '#ef4444';
            ctx.fillRect(barX + barW - Math.round(9 * scale), barY + Math.round(8 * scale), Math.round(5 * scale), barH - Math.round(16 * scale));

            // Centro: badge ronda/duelo
            const centerW = Math.round(112 * scale);
            const centerX = Math.round(W / 2 - centerW / 2);
            drawRoundedRect(ctx, centerX, barY + Math.round(8 * scale), centerW, barH - Math.round(16 * scale), Math.round(8 * scale));
            ctx.fillStyle = 'rgba(17, 24, 39, 0.95)';
            ctx.fill();

            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillStyle = '#facc15';
            ctx.font = `900 ${Math.round(13 * scale)}px monospace`;
            const midTop = state.isTeamMatch ? 'DUELO' : (state.currentRound ? `RONDA ${state.currentRound}` : 'ARENA');
            ctx.fillText(midTop, W / 2, barY + Math.round(22 * scale));
            ctx.fillStyle = '#9ca3af';
            ctx.font = `700 ${Math.round(10 * scale)}px monospace`;
            ctx.fillText('SBBL LIVE', W / 2, barY + Math.round(42 * scale));

            // Puntuaciones
            ctx.font = `900 ${Math.round(34 * scale)}px monospace`;
            ctx.fillStyle = '#22d3ee';
            ctx.fillText(String(state.p1Score ?? 0), centerX - Math.round(34 * scale), barY + Math.round(barH / 2 + 2 * scale));
            ctx.fillStyle = '#f87171';
            ctx.fillText(String(state.p2Score ?? 0), centerX + centerW + Math.round(34 * scale), barY + Math.round(barH / 2 + 2 * scale));

            // Nombres P1 y P2
            const maxNameW = Math.round((barW - centerW) / 2 - 76 * scale);
            ctx.font = `800 ${Math.round(18 * scale)}px sans-serif`;
            ctx.fillStyle = '#ffffff';
            ctx.textAlign = 'left';
            ctx.fillText(String(state.p1Name || 'P1').toUpperCase().substring(0, 18), barX + Math.round(18 * scale), barY + Math.round(barH / 2 + 1 * scale), maxNameW);
            ctx.textAlign = 'right';
            ctx.fillText(String(state.p2Name || 'P2').toUpperCase().substring(0, 18), barX + barW - Math.round(18 * scale), barY + Math.round(barH / 2 + 1 * scale), maxNameW);

            // Banner temporal de último final (Spin / Over / Burst / Xtreme)
            if (state.lastFinishBanner && Date.now() < state.lastFinishBanner.expiresAt) {
                const fW = Math.round(250 * scale);
                const fH = Math.round(28 * scale);
                const fX = Math.round((W - fW) / 2);
                const fY = barY + barH + Math.round(8 * scale);
                drawRoundedRect(ctx, fX, fY, fW, fH, Math.round(8 * scale));
                ctx.fillStyle = state.lastFinishBanner.bg;
                ctx.fill();
                ctx.fillStyle = '#ffffff';
                ctx.textAlign = 'center';
                ctx.font = `900 ${Math.round(13 * scale)}px monospace`;
                ctx.fillText(state.lastFinishBanner.text, W / 2, fY + Math.round(fH / 2 + 1 * scale));
            }
            ctx.restore();
        } else {
            // Faldón de espera entre rondas (Torneo Individual continuo)
            const pillW = Math.min(W - pad * 2, Math.round(460 * scale));
            const pillH = Math.round(44 * scale);
            ctx.save();
            drawRoundedRect(ctx, pad, pad, pillW, pillH, Math.round(10 * scale));
            ctx.fillStyle = 'rgba(5, 7, 14, 0.80)';
            ctx.fill();
            ctx.lineWidth = Math.max(1.5, 1.5 * scale);
            ctx.strokeStyle = 'rgba(234, 179, 8, 0.55)';
            ctx.stroke();

            ctx.fillStyle = '#ef4444';
            ctx.beginPath();
            ctx.arc(pad + Math.round(18 * scale), pad + Math.round(pillH / 2), Math.round(5 * scale), 0, Math.PI * 2);
            ctx.fill();

            ctx.textAlign = 'left';
            ctx.textBaseline = 'middle';
            ctx.fillStyle = '#ffffff';
            ctx.font = `800 ${Math.round(15 * scale)}px monospace`;
            const roundTxt = state.currentRound ? ` · R${state.currentRound}` : '';
            ctx.fillText(`${String(state.eventName || 'SBBL').toUpperCase().substring(0, 26)}${roundTxt}`, pad + Math.round(32 * scale), pad + Math.round(pillH / 2 + 1 * scale), pillW - Math.round(44 * scale));
            ctx.restore();
        }

        // Marca de agua SBBL abajo a la derecha
        ctx.save();
        ctx.globalAlpha = 0.72;
        if (state.logoLoaded && state.logoImg) {
            const logoH = Math.round(34 * scale);
            const logoW = Math.round((state.logoImg.naturalWidth / Math.max(1, state.logoImg.naturalHeight)) * logoH);
            ctx.drawImage(state.logoImg, W - logoW - pad, H - logoH - pad, logoW, logoH);
        } else {
            ctx.textAlign = 'right';
            ctx.textBaseline = 'bottom';
            ctx.fillStyle = '#66fcf1';
            ctx.font = `900 ${Math.round(14 * scale)}px monospace`;
            ctx.fillText('SBBL.ES', W - pad, H - pad);
        }
        ctx.restore();
    }

    async function startCanvasCompositor() {
        stopCanvasCompositor();
        if (!state.stream || !state.overlayEnabled) return;

        const canvas = document.createElement('canvas');
        if (typeof canvas.captureStream !== 'function') {
            state.overlayEnabled = false;
            return;
        }

        loadLogoOnce();

        const vid = document.createElement('video');
        vid.muted = true;
        vid.playsInline = true;
        vid.autoplay = true;
        vid.srcObject = state.stream;

        await new Promise((resolve) => {
            const done = () => resolve();
            vid.onloadedmetadata = done;
            setTimeout(done, 1200);
        });
        try { await vid.play(); } catch (e) {}

        const rawW = vid.videoWidth || (state.quality === '720p60' ? 1280 : 1920);
        const rawH = vid.videoHeight || (state.quality === '720p60' ? 720 : 1080);
        canvas.width = rawW;
        canvas.height = rawH;

        const ctx = canvas.getContext('2d', { alpha: false });
        state.sourceVideo = vid;
        state.compCanvas = canvas;
        state.compCtx = ctx;

        const fps = state.quality === '720p60' ? 30 : 30; // 30fps estables en canvas evita sobrecalentamiento en móviles
        const drawFrame = () => {
            if (!state.compCtx || !state.sourceVideo) return;
            const W = canvas.width;
            const H = canvas.height;
            const vw = vid.videoWidth || W;
            const vh = vid.videoHeight || H;

            // Cover sin deformar si gira el móvil
            const scale = Math.max(W / vw, H / vh);
            const dw = vw * scale;
            const dh = vh * scale;
            const dx = (W - dw) / 2;
            const dy = (H - dh) / 2;

            ctx.fillStyle = '#000000';
            ctx.fillRect(0, 0, W, H);
            try { ctx.drawImage(vid, dx, dy, dw, dh); } catch (e) {}

            if (state.overlayEnabled) {
                drawOverlayHUD(ctx, W, H);
            }
        };

        drawFrame();
        state.compTimerId = setInterval(drawFrame, Math.round(1000 / fps));

        const cStream = canvas.captureStream(fps);
        if (state.audioEnabled && state.stream) {
            state.stream.getAudioTracks().forEach(track => cStream.addTrack(track));
        }
        state.compStream = cStream;
    }

    function stopCanvasCompositor() {
        if (state.compTimerId) {
            clearInterval(state.compTimerId);
            state.compTimerId = null;
        }
        if (state.compStream) {
            state.compStream.getVideoTracks().forEach(t => t.stop());
            state.compStream = null;
        }
        if (state.sourceVideo) {
            state.sourceVideo.pause();
            state.sourceVideo.srcObject = null;
            state.sourceVideo = null;
        }
        state.compCanvas = null;
        state.compCtx = null;
    }

    // --- CÁMARA (GETUSERMEDIA) ---
    async function startCamera() {
        if (state.stream) return true;
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            toast('Tu navegador no soporta acceso a cámara (requiere HTTPS).', true);
            return false;
        }

        const is60 = state.quality === '720p60';
        const videoConstraints = {
            facingMode: { ideal: 'environment' },
            width: { ideal: is60 ? 1280 : 1920 },
            height: { ideal: is60 ? 720 : 1080 },
            frameRate: { ideal: is60 ? 60 : 30 }
        };

        try {
            state.stream = await navigator.mediaDevices.getUserMedia({
                video: videoConstraints,
                audio: state.audioEnabled
            });
        } catch (err) {
            // Fallback sin audio o con constraints relajadas (muy útil en algunos Android/iOS)
            try {
                state.stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: { ideal: 'environment' } },
                    audio: false
                });
                state.audioEnabled = false;
                toast('Cámara iniciada en modo compatible (sin audio).');
            } catch (err2) {
                toast('No se pudo activar la cámara. Revisa permisos del navegador.', true);
                console.error('[HubCamera] getUserMedia error:', err2);
                return false;
            }
        }

        const detected = detectBestMimeType();
        state.mimeType = detected.mimeType;
        state.fileExt = detected.ext;

        if (typeof window.acquireHubWakeLock === 'function') {
            window.acquireHubWakeLock('camera');
        }

        if (state.overlayEnabled) {
            await startCanvasCompositor();
        }
        bindVideoPreviews();
        startVarBuffer();
        syncUI();
        return true;
    }

    async function stopCamera() {
        if (state.recMode !== 'none') {
            const ok = confirm('Hay una grabación en curso. ¿Detener, guardar el vídeo y apagar la cámara?');
            if (!ok) return;
            await stopMainRecording(true);
        }

        stopVarBuffer();
        stopCanvasCompositor();
        if (state.stream) {
            state.stream.getTracks().forEach(t => t.stop());
            state.stream = null;
        }
        state.prevVarBlob = null;
        state.currVarBlob = null;

        bindVideoPreviews();
        if (typeof window.releaseHubWakeLock === 'function') {
            window.releaseHubWakeLock('camera');
        }
        syncUI();
    }

    async function toggleCameraPower() {
        if (state.stream) {
            await stopCamera();
        } else {
            await startCamera();
        }
    }

    async function setQuality(q) {
        state.quality = q;
        if (state.stream && state.recMode === 'none') {
            await stopCamera();
            await startCamera();
            toast(`Calidad ajustada a ${q === '720p60' ? '720p 60fps' : '1080p 30fps'}`);
        } else if (state.recMode !== 'none') {
            toast('La nueva calidad se aplicará en la próxima grabación.');
        }
        syncUI();
    }

    async function toggleAudio() {
        state.audioEnabled = !state.audioEnabled;
        if (state.stream && state.recMode === 'none') {
            await stopCamera();
            await startCamera();
        }
        syncUI();
    }

    async function toggleOverlay() {
        state.overlayEnabled = !state.overlayEnabled;
        if (state.stream && state.recMode === 'none') {
            stopVarBuffer();
            if (state.overlayEnabled) {
                await startCanvasCompositor();
            } else {
                stopCanvasCompositor();
            }
            bindVideoPreviews();
            startVarBuffer();
        } else if (state.recMode !== 'none') {
            // Si ya estamos grabando con canvas, activar/desactivar overlay funciona al instante en el siguiente frame
            toast(state.overlayEnabled ? 'Marcador en vídeo activado.' : 'Marcador en vídeo ocultado.');
        }
        syncUI();
    }

    // --- VAR INSTANTÁNEO (BUFFER CIRCULAR CON CABECERAS VÁLIDAS) ---
    function createMediaRecorder(stream) {
        const opts = {};
        if (state.mimeType) opts.mimeType = state.mimeType;
        return new MediaRecorder(stream, opts);
    }

    function startVarBuffer() {
        stopVarBuffer();
        const outStream = getOutputStream();
        if (!outStream || typeof MediaRecorder === 'undefined') return;

        const launchVarSegment = () => {
            const currentOut = getOutputStream();
            if (!currentOut || state.varModalOpen) return;
            state.varChunks = [];
            try {
                const rec = createMediaRecorder(currentOut);
                state.varRecorder = rec;

                rec.ondataavailable = (ev) => {
                    if (ev.data && ev.data.size > 0) state.varChunks.push(ev.data);
                };

                rec.onstop = () => {
                    if (state.varChunks.length > 0) {
                        const blob = new Blob(state.varChunks, { type: state.mimeType || 'video/webm' });
                        state.prevVarBlob = state.currVarBlob;
                        state.currVarBlob = blob;
                    }
                    state.varChunks = [];
                    if (state.stream && !state.varModalOpen && state.varRecorder === rec) {
                        state.varRecorder = null;
                        launchVarSegment();
                    }
                };

                rec.start(1000);
                state.varRotateTimerId = setTimeout(() => {
                    if (state.varRecorder === rec && rec.state === 'recording') {
                        rec.stop();
                    }
                }, VAR_SEGMENT_MS);
            } catch (e) {
                console.warn('[HubCamera] VAR buffer no disponible:', e);
            }
        };

        launchVarSegment();
    }

    function stopVarBuffer() {
        if (state.varRotateTimerId) {
            clearTimeout(state.varRotateTimerId);
            state.varRotateTimerId = null;
        }
        if (state.varRecorder && state.varRecorder.state !== 'inactive') {
            const rec = state.varRecorder;
            state.varRecorder = null;
            try { rec.stop(); } catch (e) {}
        }
        state.varRecorder = null;
    }

    function flushCurrentVarSegment() {
        return new Promise((resolve) => {
            if (state.varRotateTimerId) {
                clearTimeout(state.varRotateTimerId);
                state.varRotateTimerId = null;
            }
            const rec = state.varRecorder;
            if (!rec || rec.state !== 'recording') {
                resolve();
                return;
            }
            const prevOnStop = rec.onstop;
            rec.onstop = () => {
                if (state.varChunks.length > 0) {
                    const blob = new Blob(state.varChunks, { type: state.mimeType || 'video/webm' });
                    state.prevVarBlob = state.currVarBlob;
                    state.currVarBlob = blob;
                }
                state.varChunks = [];
                state.varRecorder = null;
                resolve();
            };
            try {
                rec.stop();
            } catch (e) {
                if (typeof prevOnStop === 'function') prevOnStop();
                resolve();
            }
        });
    }

    async function openVarModal() {
        if (!state.stream) {
            const started = await startCamera();
            if (!started) return;
            toast('Cámara activada. El VAR necesita unos segundos de buffer para grabar la jugada.');
            return;
        }

        state.varModalOpen = true;
        await flushCurrentVarSegment();

        if (!state.currVarBlob && !state.prevVarBlob) {
            state.varModalOpen = false;
            startVarBuffer();
            toast('Aún no hay suficientes segundos grabados para el VAR.', true);
            return;
        }

        const modal = document.getElementById('varReplayModal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        const btnPrev = document.getElementById('btnVarSegPrev');
        const btnCurr = document.getElementById('btnVarSegCurr');
        if (btnPrev) btnPrev.classList.toggle('hidden', !state.prevVarBlob);
        if (btnCurr) btnCurr.classList.toggle('hidden', !state.currVarBlob);

        // Si el segmento actual es muy corto (<150KB) y existe el anterior, abrir el anterior por defecto
        const defaultSeg = (state.currVarBlob && state.currVarBlob.size > 150000) || !state.prevVarBlob ? 'curr' : 'prev';
        selectVarSegment(defaultSeg);
    }

    function selectVarSegment(seg) {
        const blob = seg === 'prev' ? state.prevVarBlob : state.currVarBlob;
        if (!blob) return;
        state.activeVarSegment = seg;

        const video = document.getElementById('varReplayVideo');
        if (!video) return;

        if (state.varObjectUrl) {
            URL.revokeObjectURL(state.varObjectUrl);
            state.varObjectUrl = null;
        }

        state.varObjectUrl = URL.createObjectURL(blob);
        video.src = state.varObjectUrl;
        video.load();
        video.playbackRate = state.varSpeed;
        video.play().catch(() => {});

        const sub = document.getElementById('varReplaySubtitle');
        if (sub) {
            sub.innerText = seg === 'curr'
                ? 'Últimos segundos capturados (cámara lenta)'
                : 'Segmento anterior (~12–24 s atrás)';
        }

        const btnPrev = document.getElementById('btnVarSegPrev');
        const btnCurr = document.getElementById('btnVarSegCurr');
        if (btnPrev && btnCurr) {
            const activeCls = 'bg-amber-600/30 text-amber-300 border border-amber-500/60 px-2 py-1 rounded-lg text-[10px] font-mono font-bold';
            const idleCls = 'bg-gray-800 hover:bg-gray-700 text-gray-300 border border-gray-700 px-2 py-1 rounded-lg text-[10px] font-mono font-bold';
            btnCurr.className = (seg === 'curr' ? activeCls : idleCls) + (state.currVarBlob ? '' : ' hidden');
            btnPrev.className = (seg === 'prev' ? activeCls : idleCls) + (state.prevVarBlob ? '' : ' hidden');
        }
    }

    function setVarSpeed(speed) {
        state.varSpeed = speed;
        const video = document.getElementById('varReplayVideo');
        if (video) video.playbackRate = speed;

        const badge = document.getElementById('varSpeedBadge');
        if (badge) badge.innerText = `${speed}x`;

        document.querySelectorAll('.var-speed-btn').forEach(btn => {
            const isSel = parseFloat(btn.getAttribute('data-var-speed')) === speed;
            btn.className = isSel
                ? 'var-speed-btn px-2.5 py-1.5 rounded-lg text-[11px] font-mono font-black bg-amber-500 text-gray-950 border border-amber-400'
                : 'var-speed-btn px-2.5 py-1.5 rounded-lg text-[11px] font-mono font-black bg-gray-800 text-gray-300 border border-gray-700';
        });
    }

    function seekVar(deltaSec) {
        const video = document.getElementById('varReplayVideo');
        if (!video) return;
        const target = Math.max(0, Math.min((video.duration || 999), (video.currentTime || 0) + deltaSec));
        video.currentTime = target;
    }

    function toggleVarPlay() {
        const video = document.getElementById('varReplayVideo');
        if (!video) return;
        if (video.paused) {
            video.playbackRate = state.varSpeed;
            video.play().catch(() => {});
        } else {
            video.pause();
        }
    }

    function downloadCurrentVarClip() {
        const blob = state.activeVarSegment === 'prev' ? state.prevVarBlob : state.currVarBlob;
        if (!blob) return;
        const stamp = new Date().toISOString().slice(11, 19).replace(/:/g, '-');
        const label = state.matchId ? `${slugify(state.p1Name)}_vs_${slugify(state.p2Name)}` : slugify(state.eventName);
        downloadBlob(blob, `VAR_${label}_${stamp}.${state.fileExt}`);
        toast('Clip VAR guardado en el dispositivo.');
    }

    function closeVarModal() {
        const modal = document.getElementById('varReplayModal');
        const video = document.getElementById('varReplayVideo');
        if (video) {
            video.pause();
            video.removeAttribute('src');
            video.load();
        }
        if (state.varObjectUrl) {
            URL.revokeObjectURL(state.varObjectUrl);
            state.varObjectUrl = null;
        }
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
        state.varModalOpen = false;
        if (state.stream) startVarBuffer();
    }

    // --- GRABACIÓN PRINCIPAL (TORNEO INDIVIDUAL CONTINUO vs DUELO DE EQUIPOS) ---
    async function startMainRecording(mode) {
        const ok = await startCamera();
        if (!ok) return;

        if (typeof MediaRecorder === 'undefined') {
            toast('MediaRecorder no está soportado en este navegador.', true);
            return;
        }

        state.recMode = mode;
        state.recStartedAt = Date.now();
        state.segmentIndex = 1;
        state.chapters = [];
        state.lastLoggedMatchId = null;

        if (mode === 'tournament') {
            state.chapters.push({ tsMs: 0, label: `Inicio - ${state.eventName}` });
            if (state.matchId) {
                logChapter(`R${state.currentRound || '?'} - ${state.matchLabel || `${state.p1Name} vs ${state.p2Name}`}`, state.matchId);
            }
        }

        launchMainSegmentRecorder();
        startUiTimer();
        syncUI();

        if (mode === 'tournament') {
            toast('🔴 Grabando torneo continuo (auto-guardado cada 25 min).');
        } else {
            toast(`🔴 Grabando duelo: ${state.p1Name} vs ${state.p2Name}`);
        }
    }

    function launchMainSegmentRecorder() {
        const outStream = getOutputStream();
        if (!outStream || state.recMode === 'none') return;
        state.mainChunks = [];
        const rec = createMediaRecorder(outStream);
        state.mainRecorder = rec;

        rec.ondataavailable = (ev) => {
            if (ev.data && ev.data.size > 0) state.mainChunks.push(ev.data);
        };

        rec.start(2000);

        if (state.segmentTimerId) clearTimeout(state.segmentTimerId);
        if (state.recMode === 'tournament') {
            state.segmentTimerId = setTimeout(() => {
                cutTournamentSegmentNow(true);
            }, TOURNAMENT_AUTO_CUT_MS);
        }
    }

    function buildVideoFilename(partSuffix = '') {
        const dateStr = new Date().toISOString().slice(0, 10);
        if (state.recMode === 'duel') {
            return `Duelo_${slugify(state.p1Name)}_vs_${slugify(state.p2Name)}_${dateStr}.${state.fileExt}`;
        }
        return `Torneo_${slugify(state.eventName)}_${dateStr}${partSuffix}.${state.fileExt}`;
    }

    function cutTournamentSegmentNow(isAuto = false) {
        if (state.recMode !== 'tournament' || !state.mainRecorder || state.mainRecorder.state !== 'recording') return;

        if (state.segmentTimerId) {
            clearTimeout(state.segmentTimerId);
            state.segmentTimerId = null;
        }

        const finishedPart = state.segmentIndex;
        const rec = state.mainRecorder;
        const chunksRef = state.mainChunks;

        rec.onstop = () => {
            const blob = new Blob(chunksRef, { type: state.mimeType || 'video/webm' });
            downloadBlob(blob, buildVideoFilename(`_Parte${finishedPart}`));
            toast(isAuto
                ? `💾 Parte ${finishedPart} guardada automáticamente. Continúa Parte ${finishedPart + 1}...`
                : `💾 Parte ${finishedPart} guardada. Grabando Parte ${finishedPart + 1}...`);
        };

        state.segmentIndex += 1;
        state.mainRecorder = null;
        try { rec.stop(); } catch (e) {}

        // Arrancar inmediatamente el siguiente segmento
        launchMainSegmentRecorder();
        syncUI();
    }

    function stopMainRecording(saveFile = true) {
        return new Promise((resolve) => {
            if (state.segmentTimerId) {
                clearTimeout(state.segmentTimerId);
                state.segmentTimerId = null;
            }
            stopUiTimer();

            const mode = state.recMode;
            const partNum = state.segmentIndex;
            const rec = state.mainRecorder;
            const chunksRef = state.mainChunks;
            const chaptersSnapshot = state.chapters.slice();

            state.recMode = 'none';
            state.mainRecorder = null;
            state.mainChunks = [];
            state.recStartedAt = null;
            syncUI();

            const finalizeDownloads = () => {
                if (saveFile && chunksRef.length > 0) {
                    const blob = new Blob(chunksRef, { type: state.mimeType || 'video/webm' });
                    const partSuffix = (mode === 'tournament' && partNum > 1) ? `_Parte${partNum}` : '';
                    const fname = mode === 'duel'
                        ? `Duelo_${slugify(state.p1Name)}_vs_${slugify(state.p2Name)}_${new Date().toISOString().slice(0, 10)}.${state.fileExt}`
                        : `Torneo_${slugify(state.eventName)}_${new Date().toISOString().slice(0, 10)}${partSuffix}.${state.fileExt}`;
                    downloadBlob(blob, fname);
                }

                if (saveFile && mode === 'tournament' && chaptersSnapshot.length > 0) {
                    const lines = chaptersSnapshot.map(c => `${formatDuration(c.tsMs)} ${c.label}`);
                    const txt = `CAPÍTULOS YOUTUBE — ${state.eventName}\n${'='.repeat(40)}\n` + lines.join('\n') + '\n';
                    downloadTextFile(txt, `Capitulos_${slugify(state.eventName)}_${new Date().toISOString().slice(0, 10)}.txt`);
                }
                resolve();
            };

            if (rec && rec.state !== 'inactive') {
                rec.onstop = finalizeDownloads;
                try { rec.stop(); } catch (e) { finalizeDownloads(); }
            } else {
                finalizeDownloads();
            }
        });
    }

    async function toggleTournamentRecording() {
        if (state.isTeamEvent) {
            toast('Modo Equipos: entra en cada duelo para grabar partida a partida.');
            return;
        }
        if (state.recMode === 'tournament') {
            if (!confirm('¿Detener la grabación del torneo y descargar el vídeo + capítulos de YouTube?')) return;
            await stopMainRecording(true);
            toast('Grabación del torneo guardada junto con los capítulos.');
        } else if (state.recMode === 'none') {
            await startMainRecording('tournament');
        }
    }

    async function toggleBatallaRecording() {
        if (state.recMode === 'tournament') {
            toast('El torneo individual se está grabando de forma continua. Detenlo desde el Panel de Arena.');
            return;
        }
        if (state.recMode === 'duel') {
            await stopMainRecording(true);
            toast('Vídeo del duelo guardado en el dispositivo.');
        } else {
            if (!state.isTeamMatch) {
                // En torneo individual, permitimos iniciar directamente la grabación continua del torneo desde aquí
                await startMainRecording('tournament');
            } else {
                await startMainRecording('duel');
            }
        }
    }

    // --- CAPÍTULOS YOUTUBE ---
    function logChapter(label, matchId = null) {
        if (state.recMode !== 'tournament' || !state.recStartedAt) return;
        const tsMs = Date.now() - state.recStartedAt;
        state.chapters.push({ tsMs, label, matchId });
        if (matchId) state.lastLoggedMatchId = matchId;
    }

    // --- TIMERS & UI ---
    function startUiTimer() {
        stopUiTimer();
        state.uiTimerId = setInterval(() => {
            if (!state.recStartedAt) return;
            const txt = formatDuration(Date.now() - state.recStartedAt);
            const t1 = document.getElementById('arenaCamTimer');
            const t2 = document.getElementById('batallaCamTimer');
            if (t1) t1.innerText = txt;
            if (t2) t2.innerText = txt;
        }, 1000);
    }

    function stopUiTimer() {
        if (state.uiTimerId) {
            clearInterval(state.uiTimerId);
            state.uiTimerId = null;
        }
    }

    function syncUI() {
        const camOn = Boolean(state.stream);
        const isRec = state.recMode !== 'none';

        // Puntos rojos parpadeantes en cabeceras
        const arenaDot = document.getElementById('arenaCamBtnDot');
        const batallaDot = document.getElementById('batallaCamBtnDot');
        if (arenaDot) arenaDot.classList.toggle('hidden', !isRec);
        if (batallaDot) batallaDot.classList.toggle('hidden', !isRec);

        // Barra Arena
        const arenaBadge = document.getElementById('arenaCamStatusBadge');
        const arenaTimer = document.getElementById('arenaCamTimer');
        const arenaHint = document.getElementById('arenaCamModeHint');
        const btnArenaRec = document.getElementById('btnArenaRecToggle');
        const btnArenaCut = document.getElementById('btnArenaCutPart');

        if (arenaBadge) {
            if (state.recMode === 'tournament') {
                arenaBadge.innerText = `REC P${state.segmentIndex}`;
                arenaBadge.className = 'text-[10px] font-mono font-black px-2 py-0.5 rounded bg-red-600 text-white border border-red-400 uppercase animate-pulse';
            } else if (state.recMode === 'duel') {
                arenaBadge.innerText = 'REC DUELO';
                arenaBadge.className = 'text-[10px] font-mono font-black px-2 py-0.5 rounded bg-red-600 text-white border border-red-400 uppercase animate-pulse';
            } else if (camOn) {
                arenaBadge.innerText = 'CAM + VAR LISTO';
                arenaBadge.className = 'text-[10px] font-mono font-black px-2 py-0.5 rounded bg-emerald-950 text-emerald-300 border border-emerald-500/50 uppercase';
            } else {
                arenaBadge.innerText = 'CAM OFF';
                arenaBadge.className = 'text-[10px] font-mono font-black px-2 py-0.5 rounded bg-gray-800 text-gray-400 border border-gray-700 uppercase';
            }
        }
        if (arenaTimer) arenaTimer.classList.toggle('hidden', !isRec);
        if (btnArenaCut) btnArenaCut.classList.toggle('hidden', state.recMode !== 'tournament');

        if (arenaHint) {
            arenaHint.innerText = state.isTeamEvent
                ? 'Modo Equipos: grabación duelo a duelo'
                : (state.recMode === 'tournament' ? `Capítulos: ${state.chapters.length}` : 'Modo Ranking: grabación continua');
        }

        if (btnArenaRec) {
            if (state.isTeamEvent) {
                btnArenaRec.classList.add('hidden');
            } else {
                btnArenaRec.classList.remove('hidden');
                if (state.recMode === 'tournament') {
                    btnArenaRec.className = 'bg-gray-800 hover:bg-red-700 text-red-300 border border-red-500 px-2.5 py-1 rounded-lg text-[10px] font-mono font-black uppercase tracking-wider flex items-center gap-1';
                    btnArenaRec.innerHTML = '<i class="fas fa-stop text-[8px]"></i> <span>PARAR Y GUARDAR</span>';
                } else {
                    btnArenaRec.className = 'bg-red-700 hover:bg-red-600 text-white border border-red-500 px-2.5 py-1 rounded-lg text-[10px] font-mono font-black uppercase tracking-wider flex items-center gap-1';
                    btnArenaRec.innerHTML = '<i class="fas fa-circle text-[8px]"></i> <span>REC TORNEO</span>';
                }
            }
        }

        // Barra Batalla
        const bBadge = document.getElementById('batallaCamBadge');
        const bTimer = document.getElementById('batallaCamTimer');
        const btnBRec = document.getElementById('btnBatallaRec');
        const strip = document.getElementById('batallaCameraStrip');

        if (strip && (camOn || isRec)) {
            strip.classList.remove('hidden');
        }
        if (bBadge) {
            if (state.recMode === 'tournament') {
                bBadge.innerText = 'REC TORNEO';
                bBadge.className = 'text-[9px] font-mono font-black px-1.5 py-0.5 rounded bg-red-600 text-white border border-red-400 uppercase animate-pulse shrink-0';
            } else if (state.recMode === 'duel') {
                bBadge.innerText = 'REC DUELO';
                bBadge.className = 'text-[9px] font-mono font-black px-1.5 py-0.5 rounded bg-red-600 text-white border border-red-400 uppercase animate-pulse shrink-0';
            } else if (camOn) {
                bBadge.innerText = 'VAR LISTO';
                bBadge.className = 'text-[9px] font-mono font-black px-1.5 py-0.5 rounded bg-emerald-950 text-emerald-300 border border-emerald-500/50 uppercase shrink-0';
            } else {
                bBadge.innerText = 'CAM OFF';
                bBadge.className = 'text-[9px] font-mono font-black px-1.5 py-0.5 rounded bg-gray-800 text-gray-400 border border-gray-700 uppercase shrink-0';
            }
        }
        if (bTimer) bTimer.classList.toggle('hidden', !isRec);

        if (btnBRec) {
            if (state.recMode === 'tournament') {
                btnBRec.className = 'bg-gray-800 text-red-300 border border-red-500/50 px-2 py-1 rounded-lg text-[10px] font-mono font-black uppercase flex items-center gap-1';
                btnBRec.innerHTML = '<i class="fas fa-circle text-[7px] animate-pulse"></i> <span>EN CURSO</span>';
            } else if (state.recMode === 'duel') {
                btnBRec.className = 'bg-gray-800 hover:bg-red-700 text-red-300 border border-red-500 px-2 py-1 rounded-lg text-[10px] font-mono font-black uppercase flex items-center gap-1';
                btnBRec.innerHTML = '<i class="fas fa-stop text-[7px]"></i> <span>PARAR</span>';
            } else {
                btnBRec.className = 'bg-red-700 hover:bg-red-600 text-white border border-red-500 px-2 py-1 rounded-lg text-[10px] font-mono font-black uppercase flex items-center gap-1';
                btnBRec.innerHTML = `<i class="fas fa-circle text-[7px]"></i> <span>${state.isTeamMatch ? 'REC DUELO' : 'REC TORNEO'}</span>`;
            }
        }

        // Modal Encuadre
        const fBadge = document.getElementById('camFramingStatusBadge');
        const fPower = document.getElementById('btnCamPowerToggle');
        const fAudio = document.getElementById('btnCamAudioToggle');
        if (fBadge) {
            fBadge.innerText = camOn ? (isRec ? 'GRABANDO' : 'ACTIVA') : 'APAGADA';
            fBadge.className = camOn
                ? 'text-[10px] font-mono px-2 py-0.5 rounded bg-emerald-950 text-emerald-300 border border-emerald-500/50 font-bold'
                : 'text-[10px] font-mono px-2 py-0.5 rounded bg-gray-800 text-gray-400 border border-gray-700';
        }
        if (fPower) {
            fPower.className = camOn
                ? 'bg-red-700 hover:bg-red-600 text-white font-black px-3 py-1.5 rounded-lg text-xs font-mono tracking-wider'
                : 'bg-cyan-600 hover:bg-cyan-500 text-white font-black px-3 py-1.5 rounded-lg text-xs font-mono tracking-wider';
            fPower.innerHTML = camOn
                ? '<i class="fas fa-power-off mr-1"></i> APAGAR CÁMARA'
                : '<i class="fas fa-power-off mr-1"></i> ENCENDER CÁMARA';
        }
        if (fAudio) {
            fAudio.className = state.audioEnabled
                ? 'bg-gray-800 text-emerald-300 border border-emerald-600/50 px-2.5 py-1.5 rounded-lg text-[11px] font-mono font-bold'
                : 'bg-gray-800 text-gray-400 border border-gray-700 px-2.5 py-1.5 rounded-lg text-[11px] font-mono font-bold';
            fAudio.innerHTML = state.audioEnabled
                ? '<i class="fas fa-microphone mr-1"></i> AUDIO ON'
                : '<i class="fas fa-microphone-slash mr-1"></i> AUDIO OFF';
        }
        const fOverlay = document.getElementById('btnCamOverlayToggle');
        if (fOverlay) {
            fOverlay.className = state.overlayEnabled
                ? 'bg-gray-800 text-cyan-300 border border-cyan-500/60 px-2.5 py-1.5 rounded-lg text-[11px] font-mono font-bold'
                : 'bg-gray-800 text-gray-400 border border-gray-700 px-2.5 py-1.5 rounded-lg text-[11px] font-mono font-bold';
            fOverlay.innerHTML = state.overlayEnabled
                ? '<i class="fas fa-layer-group mr-1"></i> MARCADOR ON'
                : '<i class="fas fa-layer-group mr-1"></i> MARCADOR OFF';
        }
    }

    // --- ACCIONES DE UI ---
    function toggleArenaBar() {
        const bar = document.getElementById('arenaCameraBar');
        if (!bar) return;
        bar.classList.toggle('hidden');
        syncUI();
    }

    function toggleBatallaStrip() {
        const strip = document.getElementById('batallaCameraStrip');
        if (!strip) return;
        strip.classList.toggle('hidden');
        syncUI();
    }

    async function toggleBatallaPreview() {
        if (!state.stream) {
            const ok = await startCamera();
            if (!ok) return;
        }
        const box = document.getElementById('batallaCamPreviewBox');
        if (!box) return;
        state.batallaPreviewVisible = !state.batallaPreviewVisible;
        box.classList.toggle('hidden', !state.batallaPreviewVisible);
        bindVideoPreviews();
    }

    async function openFramingModal() {
        const modal = document.getElementById('cameraFramingModal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
        if (!state.stream) {
            await startCamera();
        } else {
            bindVideoPreviews();
        }
        syncUI();
    }

    function closeFramingModal() {
        const modal = document.getElementById('cameraFramingModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    // --- HOOKS DESDE HUB.JS ---
    function onArenaOpened(info) {
        state.eventId = info.eventId;
        state.eventName = info.eventName || 'Torneo_SBBL';
        state.isTeamEvent = Boolean(info.isTeamEvent);
        state.currentRound = info.round || null;
        syncUI();
    }

    function onMatchOpened(info) {
        state.matchId = info.matchId;
        state.isTeamMatch = Boolean(info.isTeamMatch);
        state.p1Name = info.p1Name || 'P1';
        state.p2Name = info.p2Name || 'P2';
        state.p1Score = Number(info.p1Score || 0);
        state.p2Score = Number(info.p2Score || 0);
        state.matchLabel = info.matchLabel || `${state.p1Name} vs ${state.p2Name}`;

        if (state.recMode === 'tournament' && state.lastLoggedMatchId !== info.matchId) {
            const rLabel = state.currentRound ? `R${state.currentRound} · ` : '';
            logChapter(`${rLabel}${state.matchLabel}`, info.matchId);
        }
        syncUI();
    }

    function onBattleRecorded(info) {
        if (info) {
            if (typeof info.p1Score !== 'undefined') state.p1Score = Number(info.p1Score);
            if (typeof info.p2Score !== 'undefined') state.p2Score = Number(info.p2Score);

            const finishMap = {
                spin: { text: 'SPIN FINISH +1', bg: 'rgba(37, 99, 235, 0.92)' },
                over: { text: 'OVER FINISH +2', bg: 'rgba(202, 138, 4, 0.92)' },
                burst: { text: 'BURST FINISH +2', bg: 'rgba(234, 88, 12, 0.92)' },
                xtreme: { text: 'XTREME FINISH +3', bg: 'rgba(192, 38, 211, 0.92)' }
            };
            if (info.finishType && finishMap[info.finishType]) {
                state.lastFinishBanner = {
                    text: finishMap[info.finishType].text,
                    bg: finishMap[info.finishType].bg,
                    expiresAt: Date.now() + 3200
                };
            }
        }

        if (state.recMode !== 'tournament') return;
        if (info && info.matchCompleted) {
            logChapter(`Fin ${state.p1Name} ${info.p1Score}-${info.p2Score} ${state.p2Name}`, state.matchId);
        }
    }

    function onBattleUndone() {
        if (state.recMode !== 'tournament' || state.chapters.length <= 1) return;
        const last = state.chapters[state.chapters.length - 1];
        if (last && last.matchId === state.matchId && last.label.startsWith('Fin ')) {
            state.chapters.pop();
        }
    }

    async function onMatchCompleted() {
        if (state.recMode === 'duel') {
            await stopMainRecording(true);
            toast('🎬 Duelo finalizado: vídeo guardado en el dispositivo.');
        }
    }

    function onMatchClosed() {
        state.matchId = null;
        syncUI();
    }

    // API pública global
    window.HubCamera = {
        toggleArenaBar,
        toggleBatallaStrip,
        toggleBatallaPreview,
        openFramingModal,
        closeFramingModal,
        toggleCameraPower,
        setQuality,
        toggleAudio,
        toggleOverlay,
        toggleTournamentRecording,
        cutTournamentSegmentNow,
        toggleBatallaRecording,
        openVarModal,
        closeVarModal,
        selectVarSegment,
        setVarSpeed,
        seekVar,
        toggleVarPlay,
        downloadCurrentVarClip,
        onArenaOpened,
        onMatchOpened,
        onBattleRecorded,
        onBattleUndone,
        onMatchCompleted,
        onMatchClosed
    };
})(window, document);
