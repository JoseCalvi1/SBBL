<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>MODO CÁMARA - {{ $event->name }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #000; color: #fff; overflow: hidden; user-select: none; -webkit-user-select: none; }
    </style>
</head>
<body class="h-screen w-screen flex flex-col bg-black relative">

    <!-- VISOR PRINCIPAL A PANTALLA COMPLETA (MUESTRA EL STREAM CON OVERLAY EN DIRECTO) -->
    <div class="flex-1 relative flex items-center justify-center bg-black overflow-hidden">
        <video id="cameraMainPreview" playsinline autoplay muted class="w-full h-full object-contain bg-black"></video>

        <!-- Placeholder cuando la cámara aún está apagada -->
        <div id="camIdleOverlay" class="absolute inset-0 flex flex-col items-center justify-center bg-gray-950/90 text-center p-6">
            <div class="w-16 h-16 rounded-2xl bg-cyan-950/60 border border-cyan-500/40 flex items-center justify-center mb-3">
                <i class="fas fa-video text-cyan-400 text-2xl"></i>
            </div>
            <h1 class="text-white font-black font-mono text-lg uppercase tracking-wider">{{ $event->name }}</h1>
            <p class="text-xs text-gray-400 font-mono mt-1 mb-5 max-w-md">
                {{ $isTeamEvent ? 'MODO DUELOS DE EQUIPOS · Grabación automática duelo a duelo' : 'MODO TORNEO INDIVIDUAL · Grabación continua + Capítulos YouTube' }}
            </p>
            <button type="button" onclick="iniciarCamaraRemota()" class="bg-cyan-500 hover:bg-cyan-400 text-gray-950 font-black px-6 py-3 rounded-xl text-xs font-mono tracking-widest uppercase shadow-lg active:scale-95 transition-all">
                <i class="fas fa-power-off mr-2"></i> ACTIVAR CÁMARA DE MESA
            </button>
        </div>

        <!-- Barra superior flotante con estado de sincronización -->
        <div class="absolute top-2.5 left-2.5 right-2.5 flex items-center justify-between gap-2 pointer-events-none z-20">
            <div class="bg-gray-950/85 border border-gray-700/80 backdrop-blur-md px-2.5 py-1.5 rounded-xl flex items-center gap-2 pointer-events-auto max-w-[70%]">
                <select id="camChannelSelect" onchange="cambiarCanalCamara(this.value)" class="bg-gray-900 border border-indigo-500/60 text-indigo-300 text-[10px] font-mono font-black rounded-lg px-1.5 py-0.5 outline-none shrink-0">
                    @for($c = 1; $c <= 4; $c++)
                        <option value="{{ $c }}" {{ ($camChannel ?? 1) === $c ? 'selected' : '' }}>CAM {{ $c }}</option>
                    @endfor
                </select>
                <span id="arenaCamStatusBadge" class="text-[10px] font-mono font-black px-2 py-0.5 rounded bg-gray-800 text-gray-400 border border-gray-700 uppercase shrink-0">CAM OFF</span>
                <span id="arenaCamTimer" class="text-xs font-mono font-black text-red-400 hidden shrink-0">00:00</span>
                <span id="remoteMatchStatus" class="text-[11px] font-mono font-bold text-cyan-300 truncate">Sincronizando mesa...</span>
            </div>

            <div class="flex items-center gap-1.5 pointer-events-auto">
                <button type="button" onclick="activarAhorroPantalla(true)" class="bg-gray-950/85 hover:bg-gray-800 text-gray-300 border border-gray-700 px-2.5 py-1.5 rounded-xl text-[10px] font-mono font-bold" title="Oscurece la pantalla para ahorrar batería y temperatura">
                    <i class="fas fa-moon mr-1"></i> AHORRO
                </button>
                <button type="button" onclick="togglePantallaCompletaCam()" class="bg-gray-950/85 hover:bg-gray-800 text-cyan-300 border border-gray-700 px-2.5 py-1.5 rounded-xl text-xs">
                    <i class="fas fa-expand"></i>
                </button>
            </div>
        </div>

        <!-- Barra inferior flotante de acciones (REC / PARTE / VAR / AJUSTES) -->
        <div class="absolute bottom-3 left-3 right-3 flex flex-wrap items-center justify-center gap-2 z-20">
            <button type="button" id="btnRemoteRec" onclick="toggleGrabacionRemota()" class="bg-red-700 hover:bg-red-600 text-white border border-red-500 px-4 py-2.5 rounded-xl text-xs font-mono font-black uppercase tracking-wider shadow-xl flex items-center gap-1.5">
                <i class="fas fa-circle text-[9px]"></i>
                <span>{{ $isTeamEvent ? 'REC DUELO' : 'REC TORNEO' }}</span>
            </button>

            @if(!$isTeamEvent)
            <button type="button" id="btnArenaCutPart" onclick="HubCamera.cutTournamentSegmentNow()" class="hidden bg-gray-900/90 hover:bg-gray-800 text-cyan-300 border border-cyan-500/50 px-3 py-2.5 rounded-xl text-xs font-mono font-bold shadow-xl">
                <i class="fas fa-cut mr-1"></i> GUARDAR PARTE
            </button>
            @endif

            <button type="button" onclick="HubCamera.openVarModal()" class="bg-amber-600/90 hover:bg-amber-500 text-gray-950 border border-amber-400 px-4 py-2.5 rounded-xl text-xs font-mono font-black uppercase tracking-wider shadow-xl flex items-center gap-1.5">
                <i class="fas fa-film"></i> VAR
            </button>

            <button type="button" onclick="HubCamera.openFramingModal()" class="bg-gray-900/90 hover:bg-gray-800 text-gray-200 border border-gray-700 px-3.5 py-2.5 rounded-xl text-xs font-mono font-bold shadow-xl">
                <i class="fas fa-sliders-h mr-1"></i> AJUSTES
            </button>
        </div>
    </div>

    <!-- CAPA MODO AHORRO PANTALLA (PARA TORNEOS LARGOS EN TRÍPODE) -->
    <div id="batterySaverOverlay" onclick="activarAhorroPantalla(false)" class="hidden fixed inset-0 bg-black/95 z-[105] flex-col items-center justify-center text-center p-6 cursor-pointer">
        <div class="flex items-center gap-2 mb-2">
            <span class="w-2.5 h-2.5 rounded-full bg-red-600 animate-pulse"></span>
            <span class="text-xs font-mono font-bold text-gray-500 uppercase tracking-widest">MODO AHORRO ACTIVO</span>
        </div>
        <p id="batterySaverTimer" class="text-2xl font-mono font-black text-gray-600">00:00</p>
        <p class="text-[11px] font-mono text-gray-600 mt-4">La cámara y el marcador siguen activos · Toca para volver al visor</p>
    </div>

    <!-- Toast -->
    <div id="toast" style="pointer-events: none !important;" class="fixed top-16 left-1/2 transform -translate-x-1/2 bg-gray-800 text-white px-4 py-3 rounded-lg shadow-2xl z-[120] font-bold border-l-4 transition-opacity duration-300 opacity-0 pointer-events-none text-sm w-11/12 max-w-sm text-center"></div>

    <!-- Reutilización directa de los modales VAR y Encuadre -->
    @include('hub.modals.camera_var')

    <script>
        // Shim mínimo de Toast y WakeLock para que HubCamera funcione standalone en /camara
        let _toastTimer = null;
        window.mostrarToast = function (msg, isError = false) {
            const el = document.getElementById('toast');
            if (!el) return;
            el.innerText = msg;
            el.classList.remove('border-cyan-400', 'border-red-500', 'opacity-0');
            el.classList.add(isError ? 'border-red-500' : 'border-cyan-400', 'opacity-100');
            if (_toastTimer) clearTimeout(_toastTimer);
            _toastTimer = setTimeout(() => { el.classList.remove('opacity-100'); el.classList.add('opacity-0'); }, 3200);
        };

        let _wakeSentinel = null;
        const _wakeReasons = new Set();
        async function _syncWake() {
            if (!('wakeLock' in navigator)) return;
            try {
                if (_wakeReasons.size > 0 && document.visibilityState === 'visible') {
                    if (!_wakeSentinel) {
                        _wakeSentinel = await navigator.wakeLock.request('screen');
                        _wakeSentinel.addEventListener('release', () => { _wakeSentinel = null; });
                    }
                } else if (_wakeReasons.size === 0 && _wakeSentinel) {
                    const s = _wakeSentinel; _wakeSentinel = null; await s.release();
                }
            } catch (e) {}
        }
        window.acquireHubWakeLock = (r) => { _wakeReasons.add(r); _syncWake(); };
        window.releaseHubWakeLock = (r) => { _wakeReasons.delete(r); _syncWake(); };
        document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') _syncWake(); });
    </script>

    <script src="/js/hub-camera.js?v={{ file_exists(public_path('js/hub-camera.js')) ? filemtime(public_path('js/hub-camera.js')) : '1' }}"></script>

    <script>
        const REMOTE_EVENT_ID = {{ (int) $event->id }};
        const REMOTE_IS_TEAM = {{ $isTeamEvent ? 'true' : 'false' }};
        let currentCamChannel = {{ (int) ($camChannel ?? 1) }};
        let lastFocusedMatchId = null;
        let lastBattleId = null;
        let lastMatchStatus = null;
        let lastP1Score = null;
        let lastP2Score = null;
        let remoteCamStarted = false;

        async function iniciarCamaraRemota() {
            await HubCamera.toggleCameraPower();
            const v = document.getElementById('cameraMainPreview');
            if (v && v.srcObject) {
                remoteCamStarted = true;
                document.getElementById('camIdleOverlay').classList.add('hidden');
            }
        }

        async function toggleGrabacionRemota() {
            if (!remoteCamStarted) {
                await iniciarCamaraRemota();
            }
            if (REMOTE_IS_TEAM) {
                await HubCamera.toggleBatallaRecording();
            } else {
                await HubCamera.toggleTournamentRecording();
            }
            syncRemoteRecButton();
        }

        function syncRemoteRecButton() {
            const btn = document.getElementById('btnRemoteRec');
            const timer = document.getElementById('arenaCamTimer');
            const isRec = timer && !timer.classList.contains('hidden');
            if (btn) {
                if (isRec) {
                    btn.className = 'bg-gray-900 hover:bg-red-700 text-red-300 border border-red-500 px-4 py-2.5 rounded-xl text-xs font-mono font-black uppercase tracking-wider shadow-xl flex items-center gap-1.5';
                    btn.innerHTML = '<i class="fas fa-stop text-[9px]"></i> <span>PARAR Y GUARDAR</span>';
                } else {
                    btn.className = 'bg-red-700 hover:bg-red-600 text-white border border-red-500 px-4 py-2.5 rounded-xl text-xs font-mono font-black uppercase tracking-wider shadow-xl flex items-center gap-1.5';
                    btn.innerHTML = `<i class="fas fa-circle text-[9px]"></i> <span>${REMOTE_IS_TEAM ? 'REC DUELO' : 'REC TORNEO'}</span>`;
                }
            }
            const saverTimer = document.getElementById('batterySaverTimer');
            if (saverTimer && timer) saverTimer.innerText = timer.innerText || '00:00';
        }

        function activarAhorroPantalla(on) {
            const ov = document.getElementById('batterySaverOverlay');
            if (!ov) return;
            ov.classList.toggle('hidden', !on);
            ov.classList.toggle('flex', on);
        }

        function togglePantallaCompletaCam() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().catch(() => {});
            } else {
                document.exitFullscreen().catch(() => {});
            }
        }

        function cambiarCanalCamara(val) {
            currentCamChannel = Math.max(1, Math.min(6, parseInt(val, 10) || 1));
            lastFocusedMatchId = null;
            lastBattleId = null;
            lastMatchStatus = null;
            const url = new URL(window.location.href);
            url.searchParams.set('cam', currentCamChannel);
            window.history.replaceState({}, '', url.toString());
            mostrarToast(`📹 Conectado como CÁMARA ${currentCamChannel}`);
            pollCameraState();
        }

        async function pollCameraState() {
            try {
                const res = await fetch(`/api/torneos/${REMOTE_EVENT_ID}/camara/estado?cam=${currentCamChannel}`, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();

                HubCamera.onArenaOpened({
                    eventId: data.event_id,
                    eventName: data.event_name,
                    isTeamEvent: data.is_team_event,
                    round: data.current_round
                });

                const statusEl = document.getElementById('remoteMatchStatus');
                const m = data.focused_match;

                if (m) {
                    if (statusEl) {
                        statusEl.innerText = `MESA #${m.match_number} · ${m.p1_name} ${m.p1_score}-${m.p2_score} ${m.p2_name}`;
                    }

                    if (lastFocusedMatchId !== m.id) {
                        lastFocusedMatchId = m.id;
                        lastBattleId = m.last_battle ? m.last_battle.id : null;
                        lastMatchStatus = m.status;
                        lastP1Score = m.p1_score;
                        lastP2Score = m.p2_score;

                        HubCamera.onMatchOpened({
                            matchId: m.id,
                            isTeamMatch: m.is_team_match,
                            p1Name: m.p1_name,
                            p2Name: m.p2_name,
                            p1Score: m.p1_score,
                            p2Score: m.p2_score,
                            matchLabel: `Mesa #${m.match_number}: ${m.p1_name} vs ${m.p2_name}`
                        });
                    } else {
                        const newBattleId = m.last_battle ? m.last_battle.id : null;
                        const scoreChanged = (m.p1_score !== lastP1Score) || (m.p2_score !== lastP2Score);

                        if ((newBattleId && newBattleId !== lastBattleId) || scoreChanged) {
                            lastBattleId = newBattleId;
                            lastP1Score = m.p1_score;
                            lastP2Score = m.p2_score;
                            HubCamera.onBattleRecorded({
                                p1Score: m.p1_score,
                                p2Score: m.p2_score,
                                finishType: m.last_battle ? m.last_battle.finish_type : null,
                                matchCompleted: m.status === 'completed'
                            });
                        }

                        if (lastMatchStatus !== 'completed' && m.status === 'completed') {
                            lastMatchStatus = 'completed';
                            await HubCamera.onMatchCompleted();
                        }
                    }
                } else {
                    if (statusEl) statusEl.innerText = `R${data.current_round || '-'} · Esperando mesa enfocada`;
                    if (lastFocusedMatchId !== null) {
                        lastFocusedMatchId = null;
                        lastBattleId = null;
                        lastMatchStatus = null;
                        HubCamera.onMatchClosed();
                    }
                }

                syncRemoteRecButton();
            } catch (e) {}
        }

        window.acquireHubWakeLock('camera-page');
        pollCameraState();
        setInterval(pollCameraState, 2000);
        setInterval(syncRemoteRecButton, 1000);
    </script>
</body>
</html>
