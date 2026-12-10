{{-- Modal: Creador de Avatar Modular Paper Doll + Draft Inicial de 3 Bladers --}}
<div id="modal-creator" class="rpg-modal hidden" role="dialog" aria-modal="true">
    <div class="pixel-box rpg-modal-card max-w-3xl">
        <div class="rpg-modal-header">
            <h2 id="creator-modal-title" class="font-pixel text-xs sm:text-sm text-amber-300">CREAR BLADER</h2>
            <button type="button" onclick="RpgUI.closeModal('modal-creator')" class="pixel-btn-icon" aria-label="Cerrar">X</button>
        </div>

        <div class="rpg-modal-body">
            {{-- PASO 1: CREADOR PAPER DOLL --}}
            <div id="creator-step-1" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-start">
                    {{-- Preview Canvas 16-bit --}}
                    <div class="md:col-span-5 flex flex-col items-center justify-center pixel-inset p-4">
                        <canvas id="paperdoll-preview-canvas" width="144" height="192" class="pixelated bg-[#0f172a] border-2 border-slate-700"></canvas>
                        <div class="mt-3 w-full">
                            <label class="block font-pixel text-[10px] text-cyan-300 mb-1.5">NOMBRE DEL BLADER</label>
                            <input type="text" id="creator-blader-name" maxlength="60"
                                   value="{{ $profileSummary['blader_name'] ?? ($user->name ?? 'Blader') }}"
                                   class="pixel-input w-full text-lg" placeholder="Tu nombre...">
                        </div>
                    </div>

                    {{-- Selectores Modulares --}}
                    <div class="md:col-span-7 space-y-3 text-lg">
                        <div>
                            <label class="block font-pixel text-[9px] text-slate-300 mb-1">TONO DE PIEL</label>
                            <div class="flex flex-wrap gap-2" id="opt-skin">
                                @foreach (['tone_1' => '#fde2c4', 'tone_2' => '#f2c29b', 'tone_3' => '#d99a6c', 'tone_4' => '#a5673f', 'tone_5' => '#6e3f24'] as $k => $hex)
                                    <button type="button" data-attr="skin" data-val="{{ $k }}" onclick="RpgUI.setAvatarProp('skin','{{ $k }}')"
                                            class="swatch-btn" style="background:{{ $hex }}" title="{{ $k }}"></button>
                                @endforeach
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-pixel text-[9px] text-slate-300 mb-1">PEINADO</label>
                                <select id="avatar-hairStyle" onchange="RpgUI.setAvatarProp('hairStyle', this.value)" class="pixel-input w-full">
                                    <option value="spiky">Puntas Shonen</option>
                                    <option value="bob">Media Melena</option>
                                    <option value="ponytail">Coleta Alta</option>
                                    <option value="cap">Gorra Blader</option>
                                    <option value="short">Corto Clásico</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-pixel text-[9px] text-slate-300 mb-1">COLOR PELO</label>
                                <div class="flex flex-wrap gap-1.5 pt-1">
                                    @foreach (['#1f2937','#f59e0b','#dc2626','#2563eb','#10b981','#f8fafc'] as $hex)
                                        <button type="button" data-attr="hairColor" data-val="{{ $hex }}" onclick="RpgUI.setAvatarProp('hairColor','{{ $hex }}')"
                                                class="swatch-btn-sm" style="background:{{ $hex }}"></button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-pixel text-[9px] text-slate-300 mb-1">ATUENDO</label>
                                <select id="avatar-outfitStyle" onchange="RpgUI.setAvatarProp('outfitStyle', this.value)" class="pixel-input w-full">
                                    <option value="street">Urbano SBBL</option>
                                    <option value="jacket">Chaqueta Táctica</option>
                                    <option value="hoodie">Sudadera Parque</option>
                                    <option value="pro">Uniforme Pro</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-pixel text-[9px] text-slate-300 mb-1">COLOR ROPA</label>
                                <div class="flex flex-wrap gap-1.5 pt-1">
                                    @foreach (['#ef4444','#06b6d4','#eab308','#8b5cf6','#22c55e','#334155'] as $hex)
                                        <button type="button" data-attr="outfitColor" data-val="{{ $hex }}" onclick="RpgUI.setAvatarProp('outfitColor','{{ $hex }}')"
                                                class="swatch-btn-sm" style="background:{{ $hex }}"></button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block font-pixel text-[9px] text-slate-300 mb-1">ACCESORIO</label>
                            <select id="avatar-accessory" onchange="RpgUI.setAvatarProp('accessory', this.value)" class="pixel-input w-full">
                                <option value="none">Ninguno</option>
                                <option value="visor">Visor Xtreme</option>
                                <option value="scarf">Bufanda de Campeón</option>
                                <option value="headband">Cinta Roja</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3 pt-3 border-t-2 border-slate-700">
                    <button type="button" onclick="RpgUI.closeModal('modal-creator')" class="pixel-btn pixel-btn-slate">CANCELAR</button>
                    <button type="button" id="btn-creator-save-only" onclick="RpgUI.saveAvatarOnly()" class="pixel-btn pixel-btn-cyan hidden">GUARDAR APARIENCIA</button>
                    <button type="button" id="btn-creator-next-draft" onclick="RpgUI.goToDraftStep()" class="pixel-btn pixel-btn-gold">SIGUIENTE: DRAFT (3/3) &gt;</button>
                </div>
            </div>

            {{-- PASO 2: DRAFT INICIAL DE 3 BLADERS REALES (0 PIEZAS REPETIDAS) --}}
            <div id="creator-step-2" class="hidden space-y-4">
                <div class="pixel-inset p-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <div class="font-pixel text-[10px] text-amber-300">DRAFT INICIAL: ELIGE 3 BLADERS REALES</div>
                        <div class="text-base text-slate-300">Regla 3on3 oficial: no se puede repetir ningún Blade, Ratchet ni Bit.</div>
                    </div>
                    <div id="draft-counter-badge" class="font-pixel text-[10px] px-2.5 py-1 bg-slate-800 border-2 border-amber-400 text-amber-300">
                        0 / 3 ELEGIDOS
                    </div>
                </div>

                <div id="draft-candidates-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    {{-- Rellenado por JS desde /api/draft-candidates --}}
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t-2 border-slate-700">
                    <button type="button" onclick="RpgUI.backToAvatarStep()" class="pixel-btn pixel-btn-slate">&lt; VOLVER</button>
                    <button type="button" id="btn-start-adventure" disabled onclick="RpgUI.submitNewGame()" class="pixel-btn pixel-btn-emerald opacity-50 cursor-not-allowed">
                        ¡EMPEZAR AVENTURA!
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
