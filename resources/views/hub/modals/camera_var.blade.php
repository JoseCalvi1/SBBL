<!-- MODAL VAR INSTANTÁNEO (REPLAY CÁMARA LENTA SIN CORTAR GRABACIÓN) -->
<div id="varReplayModal" class="fixed inset-0 bg-black/95 z-[110] hidden flex-col p-3 sm:p-5 select-none">
    <div class="max-w-3xl w-full mx-auto flex flex-col h-full justify-between gap-2.5">
        <!-- Cabecera VAR -->
        <div class="flex items-center justify-between gap-2 bg-gray-900 border border-amber-500/40 rounded-xl px-3 py-2 shrink-0">
            <div class="flex items-center gap-2 min-w-0">
                <span class="bg-amber-500 text-gray-950 font-black text-[10px] px-2 py-0.5 rounded font-mono tracking-wider shrink-0">
                    <i class="fas fa-film mr-1"></i>VAR
                </span>
                <span id="varReplaySubtitle" class="text-xs text-gray-300 font-mono truncate">Repetición instantánea</span>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <button type="button" id="btnVarSegPrev" onclick="HubCamera.selectVarSegment('prev')" class="hidden bg-gray-800 hover:bg-gray-700 text-gray-300 border border-gray-700 px-2 py-1 rounded-lg text-[10px] font-mono font-bold">
                    -15s ANT
                </button>
                <button type="button" id="btnVarSegCurr" onclick="HubCamera.selectVarSegment('curr')" class="hidden bg-amber-600/30 text-amber-300 border border-amber-500/60 px-2 py-1 rounded-lg text-[10px] font-mono font-bold">
                    ÚLTIMOS
                </button>
                <button type="button" onclick="HubCamera.closeVarModal()" class="w-8 h-8 rounded-lg bg-gray-800 hover:bg-red-600 text-gray-200 flex items-center justify-center border border-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>

        <!-- Visor de vídeo VAR -->
        <div class="flex-1 min-h-0 flex items-center justify-center bg-black rounded-xl border border-gray-800 overflow-hidden relative">
            <video id="varReplayVideo" playsinline controls class="w-full h-full max-h-full object-contain bg-black"></video>
            <div id="varSpeedBadge" class="absolute top-2 left-2 bg-black/75 border border-amber-500/50 text-amber-300 text-[10px] font-mono font-black px-2 py-0.5 rounded pointer-events-none">
                0.5x
            </div>
        </div>

        <!-- Controles de Cámara Lenta y Descarga -->
        <div class="bg-gray-900 border border-gray-800 rounded-xl p-2.5 space-y-2 shrink-0">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <!-- Velocidad -->
                <div class="flex items-center gap-1">
                    <span class="text-[9px] font-mono text-gray-500 uppercase mr-1">VEL:</span>
                    <button type="button" data-var-speed="0.25" onclick="HubCamera.setVarSpeed(0.25)" class="var-speed-btn px-2.5 py-1.5 rounded-lg text-[11px] font-mono font-black bg-gray-800 text-gray-300 border border-gray-700">0.25x</button>
                    <button type="button" data-var-speed="0.5" onclick="HubCamera.setVarSpeed(0.5)" class="var-speed-btn px-2.5 py-1.5 rounded-lg text-[11px] font-mono font-black bg-amber-500 text-gray-950 border border-amber-400">0.5x</button>
                    <button type="button" data-var-speed="1" onclick="HubCamera.setVarSpeed(1)" class="var-speed-btn px-2.5 py-1.5 rounded-lg text-[11px] font-mono font-black bg-gray-800 text-gray-300 border border-gray-700">1x</button>
                </div>

                <!-- Saltos rápidos -->
                <div class="flex items-center gap-1">
                    <button type="button" onclick="HubCamera.seekVar(-3)" class="px-2.5 py-1.5 rounded-lg text-[11px] font-mono font-bold bg-gray-800 hover:bg-gray-700 text-cyan-300 border border-gray-700">-3s</button>
                    <button type="button" onclick="HubCamera.seekVar(-0.4)" class="px-2.5 py-1.5 rounded-lg text-[11px] font-mono font-bold bg-gray-800 hover:bg-gray-700 text-cyan-300 border border-gray-700">-0.4s</button>
                    <button type="button" onclick="HubCamera.toggleVarPlay()" class="px-3 py-1.5 rounded-lg text-[11px] font-mono font-black bg-cyan-600 hover:bg-cyan-500 text-white border border-cyan-400">
                        <i class="fas fa-play"></i> / <i class="fas fa-pause"></i>
                    </button>
                    <button type="button" onclick="HubCamera.seekVar(0.4)" class="px-2.5 py-1.5 rounded-lg text-[11px] font-mono font-bold bg-gray-800 hover:bg-gray-700 text-cyan-300 border border-gray-700">+0.4s</button>
                </div>

                <!-- Guardar clip -->
                <button type="button" onclick="HubCamera.downloadCurrentVarClip()" class="bg-emerald-700 hover:bg-emerald-600 text-white font-black px-3 py-1.5 rounded-lg text-[11px] font-mono tracking-wider border border-emerald-500 flex items-center gap-1.5">
                    <i class="fas fa-download"></i> GUARDAR CLIP VAR
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL DE ENCUADRE Y AJUSTES DE CÁMARA -->
<div id="cameraFramingModal" class="fixed inset-0 bg-black/95 z-[110] hidden flex-col p-3 sm:p-5 select-none">
    <div class="max-w-3xl w-full mx-auto flex flex-col h-full justify-between gap-2.5">
        <div class="flex items-center justify-between gap-2 bg-gray-900 border border-cyan-500/40 rounded-xl px-3 py-2 shrink-0">
            <div class="flex items-center gap-2 min-w-0">
                <i class="fas fa-video text-cyan-400"></i>
                <span class="text-xs font-black font-mono text-white uppercase tracking-wider truncate">ENCUADRE Y AJUSTES DE CÁMARA</span>
                <span id="camFramingStatusBadge" class="text-[10px] font-mono px-2 py-0.5 rounded bg-gray-800 text-gray-400 border border-gray-700">APAGADA</span>
            </div>
            <button type="button" onclick="HubCamera.closeFramingModal()" class="w-8 h-8 rounded-lg bg-gray-800 hover:bg-red-600 text-gray-200 flex items-center justify-center border border-gray-700">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- Visor con rejilla de encuadre para el estadio -->
        <div class="flex-1 min-h-0 flex items-center justify-center bg-black rounded-xl border border-gray-800 overflow-hidden relative">
            <video id="cameraFramingVideo" playsinline autoplay muted class="w-full h-full object-contain bg-black"></video>
            <!-- Rejilla de tercios + centro del estadio -->
            <div class="pointer-events-none absolute inset-0 opacity-30">
                <div class="absolute inset-x-0 top-1/3 border-t border-cyan-400/70"></div>
                <div class="absolute inset-x-0 top-2/3 border-t border-cyan-400/70"></div>
                <div class="absolute inset-y-0 left-1/3 border-l border-cyan-400/70"></div>
                <div class="absolute inset-y-0 left-2/3 border-l border-cyan-400/70"></div>
                <div class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 w-16 h-16 rounded-full border-2 border-cyan-400/80"></div>
            </div>
        </div>

        <!-- Ajustes rápidos -->
        <div class="bg-gray-900 border border-gray-800 rounded-xl p-3 flex flex-wrap items-center justify-between gap-2 shrink-0">
            <div class="flex flex-wrap items-center gap-2">
                <select id="camQualitySelect" onchange="HubCamera.setQuality(this.value)" class="bg-gray-950 border border-gray-700 text-cyan-300 text-xs font-mono font-bold rounded-lg px-2.5 py-1.5 outline-none">
                    <option value="720p60" selected>720p · 60fps (VAR Pro)</option>
                    <option value="1080p30">1080p · 30fps (HD)</option>
                </select>
                <button type="button" id="btnCamAudioToggle" onclick="HubCamera.toggleAudio()" class="bg-gray-800 text-emerald-300 border border-emerald-600/50 px-2.5 py-1.5 rounded-lg text-[11px] font-mono font-bold">
                    <i class="fas fa-microphone mr-1"></i> AUDIO ON
                </button>
                <button type="button" id="btnCamOverlayToggle" onclick="HubCamera.toggleOverlay()" class="bg-gray-800 text-cyan-300 border border-cyan-500/60 px-2.5 py-1.5 rounded-lg text-[11px] font-mono font-bold" title="Incrustar marcador SBBL en directo sobre el vídeo">
                    <i class="fas fa-layer-group mr-1"></i> MARCADOR ON
                </button>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" id="btnCamPowerToggle" onclick="HubCamera.toggleCameraPower()" class="bg-cyan-600 hover:bg-cyan-500 text-white font-black px-3 py-1.5 rounded-lg text-xs font-mono tracking-wider">
                    <i class="fas fa-power-off mr-1"></i> ENCENDER CÁMARA
                </button>
                <button type="button" onclick="HubCamera.closeFramingModal()" class="bg-gray-800 hover:bg-gray-700 text-gray-200 font-bold px-3 py-1.5 rounded-lg text-xs font-mono border border-gray-700">
                    LISTO
                </button>
            </div>
        </div>
    </div>
</div>
