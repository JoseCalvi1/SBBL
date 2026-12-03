<div id="topCutModal" class="modal-overlay fixed inset-0 z-[80] items-center justify-center p-4 hidden">
    <div class="bg-gray-950 w-full max-w-sm rounded-2xl flex flex-col border border-gray-700 shadow-2xl p-5 text-center">
        <h3 class="text-white font-bold text-lg mb-1 text-cyan-400 font-mono">CERRAR SUIZO Y GENERAR TOP CUT</h3>
        <p id="topCutSubtitle" class="text-gray-400 text-[11px] mb-4 leading-relaxed">
            Jugadores activos: <span id="total_jugadores_top" class="text-white font-bold">0</span>. Si eliges un Top intermedio (ej. Top 10 o Top 12), los mejores clasificados recibirán <b class="text-cyan-400">BYE automático</b> en 1ª ronda.
        </p>

        <div id="topCutTieWarningBox" class="hidden bg-amber-950/60 border border-amber-500/70 text-amber-200 rounded-xl p-2.5 mb-3 text-[10px] font-mono text-left leading-relaxed"></div>

        <div id="topCutLockedSection" class="hidden mb-3">
            <div class="bg-cyan-950/50 border border-cyan-500/70 rounded-xl p-3 mb-3">
                <div class="text-[10px] font-mono font-bold text-cyan-300 uppercase tracking-wider mb-1">
                    <i class="fas fa-lock mr-1"></i> TOP CUT FIJADO AL INICIAR EL SUIZO
                </div>
                <div id="topCutLockedLabel" class="text-white font-black text-xl font-mono">TOP 8</div>
            </div>
            <button type="button" id="btnRunLockedTopCut" onclick="ejecutarTopCutFijado()" class="w-full bg-cyan-600 hover:bg-cyan-500 text-gray-950 font-black py-3 rounded-xl text-xs uppercase tracking-wider">
                <i class="fas fa-trophy mr-1"></i> GENERAR TOP CUT FIJADO
            </button>
        </div>

        <div id="topCutSingleGroupSection">
            <div class="grid grid-cols-4 gap-2 mb-4">
                <button onclick="ejecutarTopCut(4)" id="btn_top_4" class="bg-gray-900 border border-gray-700 text-white font-bold py-2.5 rounded-lg text-xs hover:bg-cyan-900 hover:border-cyan-500 transition-colors">TOP 4</button>
                <button onclick="ejecutarTopCut(6)" id="btn_top_6" class="bg-gray-900 border border-gray-700 text-white font-bold py-2.5 rounded-lg text-xs hover:bg-cyan-900 hover:border-cyan-500 transition-colors">TOP 6</button>
                <button onclick="ejecutarTopCut(8)" id="btn_top_8" class="bg-gray-900 border border-gray-700 text-white font-bold py-2.5 rounded-lg text-xs hover:bg-cyan-900 hover:border-cyan-500 transition-colors">TOP 8</button>
                <button onclick="ejecutarTopCut(10)" id="btn_top_10" class="bg-gray-900 border border-gray-700 text-white font-bold py-2.5 rounded-lg text-xs hover:bg-cyan-900 hover:border-cyan-500 transition-colors">TOP 10</button>
                <button onclick="ejecutarTopCut(12)" id="btn_top_12" class="bg-gray-900 border border-gray-700 text-white font-bold py-2.5 rounded-lg text-xs hover:bg-cyan-900 hover:border-cyan-500 transition-colors">TOP 12</button>
                <button onclick="ejecutarTopCut(14)" id="btn_top_14" class="bg-gray-900 border border-gray-700 text-white font-bold py-2.5 rounded-lg text-xs hover:bg-cyan-900 hover:border-cyan-500 transition-colors">TOP 14</button>
                <button onclick="ejecutarTopCut(16)" id="btn_top_16" class="bg-gray-900 border border-gray-700 text-white font-bold py-2.5 rounded-lg text-xs hover:bg-cyan-900 hover:border-cyan-500 transition-colors">TOP 16</button>
                <button onclick="ejecutarTopCut(32)" id="btn_top_32" class="bg-gray-900 border border-gray-700 text-white font-bold py-2.5 rounded-lg text-xs hover:bg-cyan-900 hover:border-cyan-500 transition-colors">TOP 32</button>
            </div>

            <div class="bg-gray-900 border border-gray-800 rounded-xl p-2.5 mb-3">
                <label class="text-[10px] text-gray-400 font-mono font-bold uppercase block mb-1.5">O INDICA UN NÚMERO PERSONALIZADO DE CLASIFICADOS</label>
                <div class="flex gap-2">
                    <input type="number" id="custom_top_cut_input" min="4" max="64" placeholder="Ej. 10" class="flex-1 bg-gray-950 border border-gray-700 text-white text-center font-mono font-black text-sm rounded-lg p-2 outline-none focus:border-cyan-400">
                    <button type="button" onclick="ejecutarTopCutPersonalizado()" class="bg-cyan-600 hover:bg-cyan-500 text-gray-950 font-black text-xs px-4 rounded-lg uppercase tracking-wider">
                        GENERAR
                    </button>
                </div>
            </div>
        </div>

        <div id="topCutMultiGroupSection" class="hidden">
            <div class="grid grid-cols-3 gap-2 mb-4">
                <button onclick="ejecutarTopCutPorGrupo(1)" id="btn_top_grp_1" class="bg-gray-900 border border-gray-700 text-white font-bold py-2.5 rounded-lg text-xs hover:bg-cyan-900 hover:border-cyan-500 transition-colors">TOP 1 / GRP</button>
                <button onclick="ejecutarTopCutPorGrupo(2)" id="btn_top_grp_2" class="bg-gray-900 border border-gray-700 text-white font-bold py-2.5 rounded-lg text-xs hover:bg-cyan-900 hover:border-cyan-500 transition-colors">TOP 2 / GRP</button>
                <button onclick="ejecutarTopCutPorGrupo(3)" id="btn_top_grp_3" class="bg-gray-900 border border-gray-700 text-white font-bold py-2.5 rounded-lg text-xs hover:bg-cyan-900 hover:border-cyan-500 transition-colors">TOP 3 / GRP</button>
                <button onclick="ejecutarTopCutPorGrupo(4)" id="btn_top_grp_4" class="bg-gray-900 border border-gray-700 text-white font-bold py-2.5 rounded-lg text-xs hover:bg-cyan-900 hover:border-cyan-500 transition-colors">TOP 4 / GRP</button>
                <button onclick="ejecutarTopCutPorGrupo(6)" id="btn_top_grp_6" class="bg-gray-900 border border-gray-700 text-white font-bold py-2.5 rounded-lg text-xs hover:bg-cyan-900 hover:border-cyan-500 transition-colors">TOP 6 / GRP</button>
                <button onclick="ejecutarTopCutPorGrupo(8)" id="btn_top_grp_8" class="bg-gray-900 border border-gray-700 text-white font-bold py-2.5 rounded-lg text-xs hover:bg-cyan-900 hover:border-cyan-500 transition-colors">TOP 8 / GRP</button>
            </div>

            <div class="bg-gray-900 border border-gray-800 rounded-xl p-2.5 mb-3">
                <label class="text-[10px] text-gray-400 font-mono font-bold uppercase block mb-1.5">O INDICA TOP X PERSONALIZADO POR GRUPO</label>
                <div class="flex gap-2">
                    <input type="number" id="custom_top_per_group_input" min="1" max="32" placeholder="Ej. 2" class="flex-1 bg-gray-950 border border-gray-700 text-white text-center font-mono font-black text-sm rounded-lg p-2 outline-none focus:border-cyan-400">
                    <button type="button" onclick="ejecutarTopCutPorGrupoPersonalizado()" class="bg-cyan-600 hover:bg-cyan-500 text-gray-950 font-black text-xs px-4 rounded-lg uppercase tracking-wider">
                        GENERAR
                    </button>
                </div>
            </div>
        </div>

        <button onclick="document.getElementById('topCutModal').classList.remove('flex', 'active'); document.getElementById('topCutModal').classList.add('hidden');" class="text-gray-500 hover:text-white font-bold text-xs uppercase tracking-widest mt-1">CANCELAR</button>
    </div>
</div>
