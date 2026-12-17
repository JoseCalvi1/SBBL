<div id="arbitrajeModal" class="modal-overlay fixed inset-0 z-[70] items-end sm:items-center justify-center p-0 sm:p-4">
    <div class="arbitraje-panel bg-gray-900 w-full sm:w-[540px] h-[96vh] sm:h-[88vh] rounded-t-2xl sm:rounded-2xl flex flex-col border border-gray-700 shadow-[0_0_30px_rgba(0,0,0,0.95)] overflow-hidden">

        <!-- Cabecera del Panel -->
        <div class="arbitraje-header p-3.5 sm:p-4 border-b border-gray-800 flex justify-between items-center bg-gray-950 rounded-t-2xl shrink-0">
            <div class="truncate pr-2">
                <div class="flex items-center gap-2">
                    <span class="flex h-2 w-2 relative">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-yellow-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-yellow-500"></span>
                    </span>
                    <h3 class="text-white font-black text-base sm:text-lg font-mono leading-none tracking-wide">CONTROL DE ARENA</h3>
                </div>
                <p id="arbitraje_event_name" class="text-[10px] text-cyan-400 font-bold tracking-widest uppercase mt-1 truncate">Cargando...</p>
            </div>

            <div class="flex items-center gap-1.5 shrink-0">
                <!-- Botón Copiar Link Público (Discord) -->
                <button onclick="copiarEnlaceCuadroPublico()" title="Copiar enlace público para Discord" class="bg-indigo-950/80 hover:bg-indigo-900 text-indigo-300 border border-indigo-500/40 px-2.5 h-9 rounded-lg text-[10px] font-bold tracking-wider flex items-center gap-1.5 transition-all active:scale-95 shadow-sm">
                    <i class="fas fa-share-alt text-indigo-400"></i> <span class="hidden sm:inline">DISCORD</span>
                </button>
                <button type="button" onclick="abrirModoTvEstadio()" class="bg-gray-800 hover:bg-gray-700 active:scale-95 text-cyan-400 border border-cyan-500/40 px-2.5 py-1.5 rounded-lg text-xs font-bold transition-all" title="Abrir Modo Pantalla de Estadio (TV)">
                    <i class="fas fa-tv"></i>
                </button>
                <!-- Botón Cámara / Grabación / VAR -->
                <button type="button" id="btnArenaCamToggle" onclick="HubCamera.toggleArenaBar()" class="bg-gray-800 hover:bg-gray-700 active:scale-95 text-rose-400 border border-rose-500/40 px-2.5 h-9 rounded-lg text-xs font-bold transition-all flex items-center gap-1" title="Cámara, Grabación y VAR">
                    <i class="fas fa-video"></i>
                    <span id="arenaCamBtnDot" class="hidden w-2 h-2 rounded-full bg-red-500 animate-ping"></span>
                </button>
                <!-- Botón Refrescar Arena -->
                <button onclick="refrescarVistaArenaActual()" title="Sincronizar Arena" class="bg-gray-800 hover:bg-gray-700 text-cyan-400 border border-gray-700 w-9 h-9 rounded-lg flex items-center justify-center transition-all active:scale-90">
                    <i class="fas fa-sync-alt text-xs"></i>
                </button>
                <!-- Botón Cerrar -->
                <button onclick="cerrarPanelArbitraje()" class="text-gray-400 hover:text-white text-xl w-9 h-9 flex items-center justify-center rounded-lg bg-gray-800 hover:bg-red-900/60 border border-gray-700 transition-colors">&times;</button>
            </div>
        </div>

        <!-- Barra de Cámara / Grabación del Torneo (Oculta por defecto hasta pulsar el botón de cámara) -->
        <div id="arenaCameraBar" class="hidden px-3 py-2 bg-gray-900/95 border-b border-gray-800 shrink-0 space-y-1.5">
            <div class="flex flex-wrap items-center justify-between gap-1.5">
                <div class="flex items-center gap-2 min-w-0">
                    <span id="arenaCamStatusBadge" class="text-[10px] font-mono font-black px-2 py-0.5 rounded bg-gray-800 text-gray-400 border border-gray-700 uppercase">CAM OFF</span>
                    <span id="arenaCamTimer" class="text-xs font-mono font-black text-red-400 hidden">00:00</span>
                    <span id="arenaCamModeHint" class="text-[10px] font-mono text-gray-400 truncate"></span>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button" id="btnArenaRecToggle" onclick="HubCamera.toggleTournamentRecording()" class="bg-red-700 hover:bg-red-600 text-white border border-red-500 px-2.5 py-1 rounded-lg text-[10px] font-mono font-black uppercase tracking-wider flex items-center gap-1">
                        <i class="fas fa-circle text-[8px]"></i> <span>REC TORNEO</span>
                    </button>
                    <button type="button" id="btnArenaCutPart" onclick="HubCamera.cutTournamentSegmentNow()" class="hidden bg-gray-800 hover:bg-gray-700 text-cyan-300 border border-cyan-500/40 px-2 py-1 rounded-lg text-[10px] font-mono font-bold" title="Guardar parte actual y seguir grabando">
                        <i class="fas fa-cut"></i> PARTE
                    </button>
                    <button type="button" id="btnArenaVar" onclick="HubCamera.openVarModal()" class="bg-amber-950/70 hover:bg-amber-800/70 text-amber-300 border border-amber-500/50 px-2 py-1 rounded-lg text-[10px] font-mono font-black">
                        <i class="fas fa-film mr-0.5"></i> VAR
                    </button>
                    <button type="button" onclick="HubCamera.openFramingModal()" class="bg-gray-800 hover:bg-gray-700 text-cyan-300 border border-gray-700 px-2 py-1 rounded-lg text-[10px] font-mono font-bold" title="Encuadre y ajustes de cámara">
                        <i class="fas fa-sliders-h"></i>
                    </button>
                    <button type="button" onclick="abrirModoCamaraRemota()" class="bg-indigo-950/80 hover:bg-indigo-900 text-indigo-300 border border-indigo-500/50 px-2 py-1 rounded-lg text-[10px] font-mono font-bold" title="Abrir/Copiar enlace de Modo Cámara para 2º móvil en trípode">
                        <i class="fas fa-mobile-alt mr-0.5"></i> 2º MÓVIL
                    </button>
                </div>
            </div>
        </div>

        <!-- Área Dinámica (Cruces / Tabla / Cuadro) -->
        <div class="p-3.5 sm:p-4 overflow-y-auto flex-1 bg-[#060911] no-scrollbar relative" id="arbitrajeContent">
            <div class="text-center mt-10">
                <i class="fas fa-circle-notch fa-spin text-yellow-500 text-3xl mb-3"></i>
                <p class="text-gray-500 text-sm font-bold tracking-widest">SINTONIZANDO ARENA...</p>
            </div>
        </div>

        <!-- Botonera Inferior del Juez (Ronda 1) -->
        <div id="arbitrajeFooter" class="p-3.5 bg-gray-950 border-t border-gray-800 shrink-0 hidden space-y-2.5">
            <div id="swissGroupsSelectorBox" class="hidden bg-gray-900 border border-gray-800 rounded-xl p-2.5">
                <div class="flex items-center justify-between gap-2 mb-1.5">
                    <label for="swiss_groups_count" class="text-[10px] text-cyan-400 font-mono font-bold uppercase tracking-wider">
                        <i class="fas fa-layer-group mr-1"></i> Nº DE GRUPOS SUIZO
                    </label>
                    <span class="text-[10px] text-gray-400 font-mono">Reparto aleatorio equilibrado</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <button type="button" onclick="setSwissGroupsCount(1)" class="swiss-grp-preset flex-1 py-1.5 rounded-lg text-xs font-mono font-bold border border-cyan-500 bg-cyan-900/50 text-cyan-300 transition-colors" data-groups="1">1</button>
                    <button type="button" onclick="setSwissGroupsCount(2)" class="swiss-grp-preset flex-1 py-1.5 rounded-lg text-xs font-mono font-bold border border-gray-700 bg-gray-950 text-gray-400 hover:text-white transition-colors" data-groups="2">2</button>
                    <button type="button" onclick="setSwissGroupsCount(3)" class="swiss-grp-preset flex-1 py-1.5 rounded-lg text-xs font-mono font-bold border border-gray-700 bg-gray-950 text-gray-400 hover:text-white transition-colors" data-groups="3">3</button>
                    <button type="button" onclick="setSwissGroupsCount(4)" class="swiss-grp-preset flex-1 py-1.5 rounded-lg text-xs font-mono font-bold border border-gray-700 bg-gray-950 text-gray-400 hover:text-white transition-colors" data-groups="4">4</button>
                    <input type="number" id="swiss_groups_count" min="1" max="16" value="1" oninput="syncSwissGroupsPresetUI()" class="w-16 bg-gray-950 border border-gray-700 text-white text-center font-mono font-black text-xs rounded-lg py-1.5 outline-none focus:border-cyan-400" title="Número personalizado de grupos">
                </div>
                <div id="swissRecommendedRoundsHint" class="text-[10px] font-mono text-cyan-300/90 mt-2 text-center hidden"></div>

                <div class="mt-2.5 pt-2.5 border-t border-gray-800">
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <label for="swiss_topcut_select" class="text-[10px] text-amber-400 font-mono font-bold uppercase tracking-wider">
                            <i class="fas fa-trophy mr-1"></i> TOP CUT AL FINALIZAR SUIZO
                        </label>
                        <span class="text-[9px] text-gray-400 font-mono">Fijado desde Ronda 1</span>
                    </div>
                    <select id="swiss_topcut_select" class="w-full bg-gray-950 border border-gray-700 text-white text-xs font-mono font-bold rounded-lg px-2.5 py-2 outline-none focus:border-amber-400">
                        <option value="none">Sin Top Cut (solo Suizo)</option>
                        <option value="4">Top 4</option>
                        <option value="6">Top 6</option>
                        <option value="8" selected>Top 8</option>
                        <option value="10">Top 10</option>
                        <option value="12">Top 12</option>
                        <option value="16">Top 16</option>
                        <option value="32">Top 32</option>
                    </select>
                </div>
            </div>
            <button onclick="generarSiguienteRonda()" id="btnGenerarRonda" class="w-full bg-green-700 hover:bg-green-600 active:bg-green-800 text-white font-black py-3.5 rounded-xl text-sm tracking-widest uppercase shadow-[0_0_15px_rgba(22,163,74,0.4)] border border-green-500 transition-all">
                <i class="fas fa-cogs mr-2"></i> GENERAR RONDA 1
            </button>
        </div>
    </div>
</div>
