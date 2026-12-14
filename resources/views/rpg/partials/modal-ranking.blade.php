{{-- Modal: Ranking de Exploradores --}}
<div id="modal-ranking" class="rpg-modal hidden" role="dialog" aria-modal="true">
    <div class="pixel-box rpg-modal-card max-w-2xl">
        <div class="rpg-modal-header">
            <h2 class="font-pixel text-xs sm:text-sm text-amber-300">RANKING DE EXPLORADORES</h2>
            <button type="button" onclick="RpgUI.closeModal('modal-ranking')" class="pixel-btn-icon" aria-label="Cerrar">X</button>
        </div>

        <div class="rpg-modal-body space-y-3">
            <div class="grid grid-cols-3 gap-1.5">
                <button type="button" id="btn-rk-tab-explorers" onclick="RpgUI.switchRankingTab('explorers')" class="pixel-btn pixel-btn-gold text-[8px] sm:text-[9px] py-2">
                    🏆 EXPLORADORES
                </button>
                <button type="button" id="btn-rk-tab-draft" onclick="RpgUI.switchRankingTab('draft')" class="pixel-btn pixel-btn-slate text-[8px] sm:text-[9px] py-2">
                    ⚖️ RACHA DRAFT
                </button>
                <button type="button" id="btn-rk-tab-national" onclick="RpgUI.switchRankingTab('national')" class="pixel-btn pixel-btn-slate text-[8px] sm:text-[9px] py-2">
                    🇪🇸 NACIONAL
                </button>
            </div>
            <p id="ranking-subtitle" class="text-sm sm:text-base text-slate-300 border-b border-slate-700/80 pb-2">
                Top 50 jugadores de <strong>rpg.sbbl.es</strong> ordenados por <strong>Sellos conseguidos</strong> y <strong>Experiencia (XP)</strong> acumulada.
            </p>
            <div id="ranking-list" class="space-y-2 text-lg">
                <div class="text-center text-slate-400 py-6">Cargando exploradores...</div>
            </div>

            <div class="flex justify-end pt-2 border-t-2 border-slate-700">
                <button type="button" onclick="RpgUI.closeModal('modal-ranking')" class="pixel-btn pixel-btn-slate">CERRAR</button>
            </div>
        </div>
    </div>
</div>
