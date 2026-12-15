{{-- Modal: Creador de Personaje Completo Estilo Pokémon DS + Skins y Equipo Visual --}}
<div id="modal-creator" class="rpg-modal hidden" role="dialog" aria-modal="true">
    <div class="pixel-box rpg-modal-card max-w-4xl">
        <div class="rpg-modal-header">
            <h2 id="creator-modal-title" class="font-epic text-sm sm:text-base font-bold text-amber-300">CREAR ENTRENADOR BLADER</h2>
            <button type="button" onclick="RpgUI.closeModal('modal-creator')" class="pixel-btn-icon" aria-label="Cerrar">X</button>
        </div>

        <div class="rpg-modal-body">
            {{-- PASO 1: CREADOR POKÉMON DS --}}
            <div id="creator-step-1" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-start">
                    {{-- Columna Izquierda: Maniquí Animado 4 Direcciones + Género + Nombre --}}
                    <div class="md:col-span-5 flex flex-col items-center pixel-inset p-3.5 space-y-3">
                        {{-- Selector de Género --}}
                        <div class="grid grid-cols-2 gap-2 w-full">
                            <button type="button" id="btn-gender-male" onclick="RpgUI.setGender('male')"
                                    class="pixel-btn pixel-btn-cyan text-xs py-1.5 w-full">
                                👦 Chico
                            </button>
                            <button type="button" id="btn-gender-female" onclick="RpgUI.setGender('female')"
                                    class="pixel-btn pixel-btn-slate text-xs py-1.5 w-full">
                                👧 Chica
                            </button>
                        </div>

                        {{-- Canvas Preview Animado 4 Direcciones --}}
                        <div class="relative flex flex-col items-center">
                            <canvas id="paperdoll-preview-canvas" width="160" height="192" class="pixelated rounded bg-gradient-to-b from-slate-900 to-slate-950 border border-amber-400/50 shadow-inner"></canvas>
                            <div id="creator-locked-banner" class="hidden mt-1.5 px-2.5 py-1 rounded bg-amber-950/80 border border-amber-400 text-[11px] text-amber-200 text-center">
                                🔒 Vista previa de Skin Premium (Próximamente)
                            </div>
                        </div>

                        {{-- Controles de Giro 4 Direcciones y Caminar --}}
                        <div class="flex items-center justify-center gap-1.5 flex-wrap">
                            <button type="button" onclick="RpgUI.setPreviewDir('down')" class="pixel-btn pixel-btn-slate text-[10px] px-2 py-1">▼ Frente</button>
                            <button type="button" onclick="RpgUI.setPreviewDir('left')" class="pixel-btn pixel-btn-slate text-[10px] px-2 py-1">◀ Izq</button>
                            <button type="button" onclick="RpgUI.setPreviewDir('right')" class="pixel-btn pixel-btn-slate text-[10px] px-2 py-1">▶ Der</button>
                            <button type="button" onclick="RpgUI.setPreviewDir('up')" class="pixel-btn pixel-btn-slate text-[10px] px-2 py-1">▲ Atrás</button>
                            <button type="button" id="btn-preview-walk" onclick="RpgUI.togglePreviewWalk()" class="pixel-btn pixel-btn-emerald text-[10px] px-2 py-1">🏃 Caminar</button>
                        </div>

                        <div class="w-full">
                            <label class="block font-pixel text-[11px] text-cyan-300 mb-1">NOMBRE DEL BLADER</label>
                            <input type="text" id="creator-blader-name" maxlength="60"
                                   value="{{ $profileSummary['blader_name'] ?? ($user->name ?? 'Blader') }}"
                                   class="pixel-input w-full" placeholder="Tu nombre...">
                        </div>
                    </div>

                    {{-- Columna Derecha: 3 Pestañas de Personalización --}}
                    <div class="md:col-span-7 space-y-3">
                        <div class="grid grid-cols-3 gap-1.5">
                            <button type="button" id="ctab-btn-traits" onclick="RpgUI.switchCreatorTab('traits')" class="pixel-btn pixel-btn-gold text-[11px] py-1.5">1. Rasgos</button>
                            <button type="button" id="ctab-btn-outfits" onclick="RpgUI.switchCreatorTab('outfits')" class="pixel-btn pixel-btn-slate text-[11px] py-1.5">2. Atuendo y Skins</button>
                            <button type="button" id="ctab-btn-gear" onclick="RpgUI.switchCreatorTab('gear')" class="pixel-btn pixel-btn-slate text-[11px] py-1.5">3. Equipo Visual</button>
                        </div>

                        {{-- PESTAÑA 1: RASGOS (6 pieles, 6 ojos, 8 peinados, 8 colores pelo) --}}
                        <div id="ctab-pane-traits" class="pixel-inset p-3 space-y-3">
                            <div>
                                <label class="block font-pixel text-[10px] text-slate-300 mb-1.5">TONO DE PIEL (6)</label>
                                <div class="flex flex-wrap gap-2">
                                    @foreach (['tone_1' => '#fde2c4', 'tone_2' => '#f2c29b', 'tone_3' => '#d99a6c', 'tone_4' => '#b87b52', 'tone_5' => '#8d5524', 'tone_6' => '#5c341d'] as $k => $hex)
                                        <button type="button" onclick="RpgUI.setAvatarProp('skin','{{ $k }}')"
                                                class="swatch-btn" style="background:{{ $hex }}" title="{{ $k }}"></button>
                                    @endforeach
                                </div>
                            </div>

                            <div>
                                <label class="block font-pixel text-[10px] text-slate-300 mb-1.5">COLOR DE OJOS (6)</label>
                                <div class="flex flex-wrap gap-2">
                                    @foreach (['#2563eb' => 'Azul', '#059669' => 'Esmeralda', '#b45309' => 'Ámbar', '#7c3aed' => 'Violeta', '#dc2626' => 'Carmesí', '#334155' => 'Acero'] as $hex => $lbl)
                                        <button type="button" onclick="RpgUI.setAvatarProp('eye_color','{{ $hex }}')"
                                                class="swatch-btn-sm" style="background:{{ $hex }}" title="{{ $lbl }}"></button>
                                    @endforeach
                                </div>
                            </div>

                            <div>
                                <label class="block font-pixel text-[10px] text-slate-300 mb-1">PEINADO (8)</label>
                                <select id="avatar-hairStyle" onchange="RpgUI.setAvatarProp('hairStyle', this.value)" class="pixel-input w-full">
                                    <option value="spiky">Pelo Punta (Estilo Rojo/Ash)</option>
                                    <option value="short">Corto Deportivo</option>
                                    <option value="undercut">Undercut Urbano</option>
                                    <option value="cap">Gorra SBBL</option>
                                    <option value="bob">Melena Media</option>
                                    <option value="long_wave">Melena Larga Ondulada</option>
                                    <option value="ponytail">Coleta Alta</option>
                                    <option value="twintails">Dos Coletas</option>
                                </select>
                            </div>

                            <div>
                                <label class="block font-pixel text-[10px] text-slate-300 mb-1.5">COLOR DE PELO (8)</label>
                                <div class="flex flex-wrap gap-2">
                                    @foreach (['#1f2937','#78350f','#f59e0b','#dc2626','#2563eb','#10b981','#a855f7','#f8fafc'] as $hex)
                                        <button type="button" onclick="RpgUI.setAvatarProp('hairColor','{{ $hex }}')"
                                                class="swatch-btn-sm" style="background:{{ $hex }}"></button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        {{-- PESTAÑA 2: ATUENDO Y SKINS (Gratuitos + Premium con candado 🔒 Próximamente) --}}
                        <div id="ctab-pane-outfits" class="hidden pixel-inset p-3 space-y-3">
                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block font-pixel text-[10px] text-slate-300 mb-1">ATUENDO BASE</label>
                                    <select id="avatar-outfitStyle" onchange="RpgUI.setAvatarProp('outfitStyle', this.value)" class="pixel-input w-full">
                                        <option value="street">Urbano SBBL</option>
                                        <option value="jacket">Chaqueta Entrenador</option>
                                        <option value="hoodie">Sudadera Parque</option>
                                        <option value="pro">Capa de Capitán</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-pixel text-[10px] text-slate-300 mb-1">ACCESORIO</label>
                                    <select id="avatar-accessory" onchange="RpgUI.setAvatarProp('accessory', this.value)" class="pixel-input w-full">
                                        <option value="none">Ninguno</option>
                                        <option value="visor">Visor Xtreme</option>
                                        <option value="scarf">Bufanda de Campeón</option>
                                        <option value="headband">Cinta Deportiva</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="block font-pixel text-[10px] text-slate-300 mb-1.5">COLOR PRINCIPAL</label>
                                <div class="flex flex-wrap gap-2">
                                    @foreach (['#ef4444','#0284c7','#eab308','#8b5cf6','#10b981','#334155'] as $hex)
                                        <button type="button" onclick="RpgUI.setAvatarProp('outfitColor','{{ $hex }}')"
                                                class="swatch-btn-sm" style="background:{{ $hex }}"></button>
                                    @endforeach
                                </div>
                            </div>

                            <div>
                                <label class="block font-pixel text-[10px] text-amber-300 mb-1.5">SKINS ESPECIALES (TOCA PARA PROBAR EN EL MANIQUÍ)</label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-40 overflow-y-auto pr-1">
                                    @foreach (($cosmeticsCatalog ?? collect())->whereIn('category', ['outfit', 'hat']) as $skin)
                                        @php
                                            $isOwned = in_array($skin->code, $ownedCosmeticCodes ?? [], true);
                                            $pData = $skin->preview_data ?? [];
                                        @endphp
                                        <button type="button"
                                                onclick='RpgUI.tryCosmeticSkin(@json($skin->code), @json($pData), {{ $isOwned ? "true" : "false" }})'
                                                class="pixel-inset p-2 text-left flex items-center justify-between gap-2 hover:border-amber-400 transition {{ $isOwned ? 'border-emerald-500/50' : 'border-amber-500/40 bg-amber-950/15' }}">
                                            <div class="min-w-0">
                                                <div class="text-xs font-semibold text-white truncate">{{ $skin->name }}</div>
                                                <div class="text-[11px] text-slate-400">{{ $skin->rarity }}</div>
                                            </div>
                                            @if ($isOwned)
                                                <span class="font-pixel text-[9px] px-1.5 py-0.5 rounded bg-emerald-500/20 text-emerald-300 shrink-0">✔ TUYA</span>
                                            @else
                                                <span class="font-pixel text-[9px] px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-300 shrink-0">🔒 Próximamente</span>
                                            @endif
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        {{-- PESTAÑA 3: EQUIPO VISUAL (Skin de Lanzador + Estela del Beyblade) --}}
                        <div id="ctab-pane-gear" class="hidden pixel-inset p-3 space-y-3">
                            <div>
                                <label class="block font-pixel text-[10px] text-cyan-300 mb-1.5">SKIN DE LANZADOR BEYBLADE X</label>
                                <div class="grid grid-cols-2 gap-2">
                                    @php
                                        $launchers = [
                                            ['code' => 'launcher_standard', 'val' => 'standard', 'label' => 'Winder SBBL', 'color' => '#38bdf8', 'free' => true],
                                            ['code' => 'launcher_crimson',  'val' => 'crimson',  'label' => 'String Carmesí', 'color' => '#f43f5e', 'free' => true],
                                            ['code' => 'launcher_gold',     'val' => 'gold',     'label' => 'Xtreme Oro Macizo', 'color' => '#fbbf24', 'free' => false],
                                        ];
                                    @endphp
                                    @foreach ($launchers as $l)
                                        @php $lOwned = $l['free'] || in_array($l['code'], $ownedCosmeticCodes ?? [], true); @endphp
                                        <button type="button"
                                                onclick="RpgUI.setVisualGear('launcher_skin', '{{ $l['val'] }}', {{ $lOwned ? 'true' : 'false' }})"
                                                class="pixel-inset p-2 text-left flex items-center justify-between gap-2 hover:border-cyan-400">
                                            <span class="flex items-center gap-2 text-xs text-white">
                                                <span class="w-3.5 h-3.5 rounded-full inline-block" style="background:{{ $l['color'] }}"></span>
                                                {{ $l['label'] }}
                                            </span>
                                            <span class="font-pixel text-[9px] {{ $lOwned ? 'text-emerald-300' : 'text-amber-300' }}">
                                                {{ $lOwned ? '✔' : '🔒 Próx.' }}
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <div>
                                <label class="block font-pixel text-[10px] text-amber-300 mb-1.5">ESTELA DEL BEYBLADE EN EL ESTADIO</label>
                                <div class="grid grid-cols-2 gap-2">
                                    @php
                                        $trails = [
                                            ['code' => 'trail_classic',          'val' => 'classic',          'label' => 'Clásica por Tipo', 'color' => '#22d3ee', 'free' => true],
                                            ['code' => 'trail_solar_gold',       'val' => 'solar_gold',       'label' => 'Destello Solar', 'color' => '#fbbf24', 'free' => true],
                                            ['code' => 'trail_violet_lightning', 'val' => 'violet_lightning', 'label' => 'Relámpago Violeta', 'color' => '#c084fc', 'free' => false],
                                        ];
                                    @endphp
                                    @foreach ($trails as $t)
                                        @php $tOwned = $t['free'] || in_array($t['code'], $ownedCosmeticCodes ?? [], true); @endphp
                                        <button type="button"
                                                onclick="RpgUI.setVisualGear('trail_skin', '{{ $t['val'] }}', {{ $tOwned ? 'true' : 'false' }})"
                                                class="pixel-inset p-2 text-left flex items-center justify-between gap-2 hover:border-amber-400">
                                            <span class="flex items-center gap-2 text-xs text-white">
                                                <span class="w-3.5 h-3.5 rounded-full inline-block" style="background:{{ $t['color'] }}"></span>
                                                {{ $t['label'] }}
                                            </span>
                                            <span class="font-pixel text-[9px] {{ $tOwned ? 'text-emerald-300' : 'text-amber-300' }}">
                                                {{ $tOwned ? '✔' : '🔒 Próx.' }}
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3 pt-3 border-t border-slate-700">
                    <button type="button" onclick="RpgUI.closeModal('modal-creator')" class="pixel-btn pixel-btn-slate">CANCELAR</button>
                    <button type="button" id="btn-creator-save-only" onclick="RpgUI.saveAvatarOnly()" class="pixel-btn pixel-btn-cyan hidden">GUARDAR APARIENCIA</button>
                    <button type="button" id="btn-creator-next-draft" onclick="RpgUI.goToDraftStep()" class="pixel-btn pixel-btn-gold">SIGUIENTE: DRAFT (3/3) &gt;</button>
                </div>
            </div>

            {{-- PASO 2: DRAFT INICIAL DE 3 BLADERS REALES (0 PIEZAS REPETIDAS) --}}
            <div id="creator-step-2" class="hidden space-y-4">
                <div class="pixel-inset p-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <div class="font-pixel text-xs text-amber-300">DRAFT INICIAL: ELIGE 3 BLADERS REALES</div>
                        <div class="text-sm text-slate-300">Regla 3on3 oficial: no se puede repetir ningún Blade, Ratchet ni Bit.</div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="RpgUI.rerollDraftCandidates()" class="pixel-btn pixel-btn-cyan py-1.5 px-2.5 text-[10px]">
                            🎲 OTROS 6
                        </button>
                        <div id="draft-counter-badge" class="font-pixel text-xs px-2.5 py-1 bg-slate-800 border border-amber-400 text-amber-300">
                            0 / 3 ELEGIDOS
                        </div>
                    </div>
                </div>

                <div id="draft-candidates-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    {{-- Rellenado por JS desde /api/draft-candidates --}}
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-700">
                    <button type="button" onclick="RpgUI.backToAvatarStep()" class="pixel-btn pixel-btn-slate">&lt; VOLVER</button>
                    <button type="button" id="btn-start-adventure" disabled onclick="RpgUI.submitNewGame()" class="pixel-btn pixel-btn-emerald opacity-50 cursor-not-allowed">
                        ¡EMPEZAR AVENTURA!
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
