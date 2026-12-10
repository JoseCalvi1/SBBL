{{-- Modal: Menú de Configuración (⚙️) conectado vía AJAX a RpgProfileController@updateSettings --}}
<div id="modal-settings" class="rpg-modal hidden" role="dialog" aria-modal="true">
    <div class="pixel-box rpg-modal-card max-w-xl">
        <div class="rpg-modal-header">
            <h2 class="font-pixel text-xs sm:text-sm text-cyan-300">CONFIGURACIÓN</h2>
            <button type="button" onclick="RpgUI.closeModal('modal-settings')" class="pixel-btn-icon" aria-label="Cerrar">X</button>
        </div>

        <form id="rpg-user-settings-form" class="rpg-modal-body space-y-4" onsubmit="RpgUI.saveUserSettings(event)">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label class="pixel-inset p-3 flex items-center justify-between cursor-pointer">
                    <span class="font-pixel text-[9px] text-slate-200">SONIDO SFX</span>
                    <input type="checkbox" id="set-sfx" class="pixel-check" {{ ($userSettings->sfx_enabled ?? true) ? 'checked' : '' }}>
                </label>

                <label class="pixel-inset p-3 flex items-center justify-between cursor-pointer">
                    <span class="font-pixel text-[9px] text-slate-200">MÚSICA BGM</span>
                    <input type="checkbox" id="set-bgm" class="pixel-check" {{ ($userSettings->bgm_enabled ?? true) ? 'checked' : '' }}>
                </label>

                <label class="pixel-inset p-3 flex items-center justify-between cursor-pointer">
                    <span class="font-pixel text-[9px] text-slate-200">CRUCETA D-PAD</span>
                    <input type="checkbox" id="set-dpad" class="pixel-check" {{ ($userSettings->show_dpad ?? true) ? 'checked' : '' }}>
                </label>

                <div class="pixel-inset p-3">
                    <label class="block font-pixel text-[9px] text-slate-300 mb-1">VELOCIDAD TEXTO</label>
                    <select id="set-text-speed" class="pixel-input w-full">
                        @php $ts = $userSettings->text_speed ?? 'normal'; @endphp
                        <option value="slow" {{ $ts === 'slow' ? 'selected' : '' }}>Lenta</option>
                        <option value="normal" {{ $ts === 'normal' ? 'selected' : '' }}>Normal</option>
                        <option value="fast" {{ $ts === 'fast' ? 'selected' : '' }}>Rápida</option>
                    </select>
                </div>
            </div>

            <div class="pixel-inset p-3">
                <label class="block font-pixel text-[9px] text-slate-300 mb-1.5">MODO DE COMBATE PREFERIDO</label>
                <select id="set-battle-mode" class="pixel-input w-full">
                    @php $bm = $userSettings->default_battle_mode ?? 'tactical'; @endphp
                    <option value="tactical" {{ $bm === 'tactical' ? 'selected' : '' }}>Táctico (Decisiones turno a turno)</option>
                    <option value="auto" {{ $bm === 'auto' ? 'selected' : '' }}>Auto-Rol (Simulación rápida)</option>
                </select>
            </div>

            <div class="pixel-inset p-3">
                <div class="flex items-center justify-between mb-1">
                    <label class="font-pixel text-[9px] text-amber-300">GRITO DE GUERRA</label>
                    <span id="battle-cry-count" class="text-sm text-slate-400">0/120</span>
                </div>
                <input type="text" id="set-battle-cry" maxlength="120"
                       value="{{ $userSettings->battle_cry ?? '' }}"
                       oninput="RpgUI.updateBattleCryCounter()"
                       placeholder="Frase que dirás cuando otros bladers te encuentren..."
                       class="pixel-input w-full">
            </div>

            <label class="pixel-inset p-3 flex items-start justify-between gap-3 cursor-pointer">
                <div>
                    <div class="font-pixel text-[9px] text-emerald-300">PRIVACIDAD EN PARQUES Y TORNEOS</div>
                    <div class="text-base text-slate-300 leading-tight mt-1">Permitir que otros bladers me encuentren en parques y torneos.</div>
                </div>
                <input type="checkbox" id="set-allow-npc" class="pixel-check shrink-0 mt-1" {{ ($userSettings->allow_as_npc ?? true) ? 'checked' : '' }}>
            </label>

            @if ($rpgProfile)
                <div class="pixel-inset p-3 flex flex-wrap items-center justify-between gap-2 border-cyan-500/40">
                    <div>
                        <div class="font-pixel text-[9px] text-cyan-300">APARIENCIA PIXEL ART</div>
                        <div class="text-base text-slate-300">Edita tu Paper Doll modular cuando quieras.</div>
                    </div>
                    <button type="button" onclick="RpgUI.openAvatarEditorFromSettings()" class="pixel-btn pixel-btn-cyan text-[10px]">
                        EDITAR AVATAR
                    </button>
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-end gap-3 pt-3 border-t-2 border-slate-700">
                <button type="button" onclick="RpgUI.closeModal('modal-settings')" class="pixel-btn pixel-btn-slate">CERRAR</button>
                <button type="submit" class="pixel-btn pixel-btn-gold">GUARDAR CAMBIOS</button>
            </div>
        </form>
    </div>
</div>
