<div class="space-y-6">
    {{-- Cabecera de acción --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 rounded-xl border border-slate-800 bg-slate-900/90 p-5">
        <div>
            <h3 class="font-display text-xl uppercase tracking-wider text-cyan-400">
                <i class="fas fa-users-cog mr-2"></i>Bladers Influyentes y Diálogos
            </h3>
            <p class="text-xs text-slate-400 mt-0.5">Gestiona NPCs, jueces y jefes de parque/torneo vinculados a jugadores reales de la SBBL.</p>
        </div>
        <button type="button" onclick="openFeaturedModal(null)"
                class="inline-flex items-center gap-2 rounded-lg bg-cyan-500 px-4 py-2.5 font-display text-sm font-bold uppercase tracking-wider text-slate-950 hover:bg-cyan-400 transition">
            <i class="fas fa-plus"></i> Nuevo Blader Influyente
        </button>
    </div>

    {{-- Tabla de Featured Bladers --}}
    <div class="overflow-x-auto rounded-xl border border-slate-800 bg-slate-900/90 shadow-lg">
        <table class="min-w-full divide-y divide-slate-800 text-sm">
            <thead class="bg-slate-950/90 text-xs uppercase tracking-wider text-slate-400">
                <tr>
                    <th class="px-4 py-3 text-left">Blader / Rol</th>
                    <th class="px-4 py-3 text-left">Tipo</th>
                    <th class="px-4 py-3 text-left">Ubicación</th>
                    <th class="px-4 py-3 text-left">Combo / Deck</th>
                    <th class="px-4 py-3 text-center">Recompensa</th>
                    <th class="px-4 py-3 text-center">Estado</th>
                    <th class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody id="featured-bladers-tbody" class="divide-y divide-slate-800/80 text-slate-200">
                {{-- Renderizado dinámico vía JS para reflejar CRUD en vivo --}}
            </tbody>
        </table>
    </div>
</div>

{{-- Modal CRUD Blader Influyente --}}
<div id="featured-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/80 p-4 backdrop-blur-sm overflow-y-auto">
    <div class="w-full max-w-4xl rounded-2xl border border-slate-700 bg-slate-900 shadow-2xl my-8 max-h-[92vh] overflow-y-auto">
        <div class="sticky top-0 z-10 flex items-center justify-between border-b border-slate-800 bg-slate-950/95 px-6 py-4">
            <h3 id="featured-modal-title" class="font-display text-xl uppercase tracking-wider text-amber-400">Nuevo Blader Influyente</h3>
            <button type="button" onclick="closeFeaturedModal()" class="text-slate-400 hover:text-white text-xl">&times;</button>
        </div>

        <form id="featured-blader-form" class="p-6 space-y-6" onsubmit="submitFeaturedBlader(event)">
            <input type="hidden" id="fb-id" value="">

            {{-- Buscador de usuario real SBBL --}}
            <div class="rounded-xl border border-slate-800 bg-slate-950/70 p-4">
                <label class="block text-xs font-bold uppercase tracking-wider text-cyan-400 mb-2">
                    <i class="fas fa-search mr-1"></i>Vincular a Blader Real de SBBL (opcional)
                </label>
                <div class="relative">
                    <input type="text" id="fb-user-search" placeholder="Escribe nombre o ID del blader (mín. 2 letras)..."
                           oninput="searchRealUsers(this.value)"
                           class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white focus:border-cyan-500 focus:outline-none">
                    <div id="fb-user-results" class="hidden absolute left-0 right-0 mt-1 max-h-56 overflow-y-auto rounded-lg border border-slate-700 bg-slate-900 shadow-xl z-20 divide-y divide-slate-800"></div>
                </div>
                <div id="fb-linked-user-chip" class="hidden mt-3 flex items-center justify-between rounded-lg border border-cyan-500/40 bg-cyan-950/30 px-3 py-2 text-xs">
                    <span id="fb-linked-user-text" class="text-cyan-200 font-semibold"></span>
                    <button type="button" onclick="clearLinkedUser()" class="text-rose-400 hover:text-rose-300 font-bold">Desvincular</button>
                </div>
                <input type="hidden" id="fb-user-id" value="">
            </div>

            {{-- Identidad y Ubicación --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-300 mb-1">Nombre Visible *</label>
                    <input type="text" id="fb-display-name" required maxlength="80"
                           class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white focus:border-amber-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-300 mb-1">Título / Rol *</label>
                    <input type="text" id="fb-title-role" required maxlength="100" placeholder="Ej. Referente de Cádiz, Juez Oficial"
                           class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white focus:border-amber-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-300 mb-1">Tipo de Aparición *</label>
                    <select id="fb-npc-type" required class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white focus:border-amber-500 focus:outline-none">
                        <option value="dialogue_npc">NPC con Diálogo (Comunidad)</option>
                        <option value="judge">Juez Oficial</option>
                        <option value="park_boss">Rival / Jefe de Parque</option>
                        <option value="tournament_ace">Rival / As de Torneo</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-300 mb-1">Mapa y Acto *</label>
                    <select id="fb-map-id" required onchange="syncActFromMap()" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white focus:border-amber-500 focus:outline-none">
                        @foreach ($mapCatalog as $map)
                            <option value="{{ $map['id'] }}" data-act="{{ $map['act'] }}">{{ $map['label'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-300 mb-1">Acto</label>
                    <input type="number" id="fb-act-number" min="1" max="20" value="1" required
                           class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-300 mb-1">Coord. X</label>
                    <input type="number" id="fb-pos-x" min="0" max="500" value="10" required
                           class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-300 mb-1">Coord. Y</label>
                    <input type="number" id="fb-pos-y" min="0" max="500" value="10" required
                           class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-300 mb-1">Recompensa</label>
                    <input type="number" id="fb-reward-coins" min="0" max="100000" value="100"
                           class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-amber-300 font-bold">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-300 mb-1">Avatar Seed</label>
                    <input type="text" id="fb-avatar-seed" maxlength="100" placeholder="seed_npc"
                           class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                </div>
            </div>

            {{-- Rol Narrativo + Aspecto Pixel Art Editable --}}
            <div class="rounded-xl border border-slate-800 bg-slate-950/70 p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h4 class="font-display text-base uppercase tracking-wider text-purple-400">
                        <i class="fas fa-user-astronaut mr-1.5"></i>Rol Narrativo y Aspecto Pixel Art
                    </h4>
                    <span class="text-xs text-slate-400">Cambiar el nombre o aspecto actualiza diálogos, mapa y cinemáticas automáticamente.</span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="col-span-2">
                        <label class="block text-xs font-bold uppercase text-slate-300 mb-1">Rol en la Historia</label>
                        <select id="fb-story-role-key" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
                            <option value="">Ninguno (NPC estándar)</option>
                            <option value="friend_partner">Compañero / Amigo (Dani)</option>
                            <option value="hq_judge">Juez Principal de Sede</option>
                            <option value="park_judge">Juez / Jefe del Parque</option>
                            <option value="plaza_judge">Árbitro de Plaza</option>
                            <option value="plaza_mentor">Referente / Mentor de Plaza</option>
                            <option value="frontier_spy">Espía en la Frontera Norte</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-300 mb-1">Piel</label>
                        <select id="fb-av-skin" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-2 text-sm text-white">
                            <option value="">(Por Seed)</option>
                            <option value="tone_1">Tono 1</option>
                            <option value="tone_2">Tono 2</option>
                            <option value="tone_3">Tono 3</option>
                            <option value="tone_4">Tono 4</option>
                            <option value="tone_5">Tono 5</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-300 mb-1">Accesorio</label>
                        <select id="fb-av-accessory" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-2 text-sm text-white">
                            <option value="none">Ninguno</option>
                            <option value="visor">Visor</option>
                            <option value="scarf">Bufanda</option>
                            <option value="headband">Cinta</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-300 mb-1">Peinado</label>
                        <select id="fb-av-hair-style" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-2 text-sm text-white">
                            <option value="spiky">Punta (Spiky)</option>
                            <option value="short">Corto</option>
                            <option value="bob">Media melena</option>
                            <option value="ponytail">Coleta</option>
                            <option value="cap">Gorra</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-300 mb-1">Color Pelo</label>
                        <input type="color" id="fb-av-hair-color" value="#1f2937" class="h-9 w-full rounded border border-slate-700 bg-slate-900 p-1">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-300 mb-1">Estilo Ropa</label>
                        <select id="fb-av-outfit-style" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-2 text-sm text-white">
                            <option value="street">Callejero</option>
                            <option value="jacket">Chaqueta</option>
                            <option value="hoodie">Sudadera</option>
                            <option value="pro">Oficial Pro</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-300 mb-1">Color Ropa</label>
                        <input type="color" id="fb-av-outfit-color" value="#06b6d4" class="h-9 w-full rounded border border-slate-700 bg-slate-900 p-1">
                    </div>
                </div>
            </div>

            {{-- Editor Dinámico de Diálogos --}}
            <div class="rounded-xl border border-slate-800 bg-slate-950/70 p-4 space-y-4">
                <div class="flex items-center justify-between">
                    <h4 class="font-display text-base uppercase tracking-wider text-amber-400">
                        <i class="fas fa-comments mr-1.5"></i>Líneas de Diálogo (Intro)
                    </h4>
                    <button type="button" onclick="addDialogueLine('')"
                            class="rounded-md border border-amber-500/40 bg-amber-500/10 px-2.5 py-1 text-xs font-bold text-amber-300 hover:bg-amber-500/20">
                        + Añadir línea
                    </button>
                </div>
                <div id="fb-dialogue-intro-list" class="space-y-2"></div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-slate-800">
                    <div>
                        <label class="block text-xs font-bold uppercase text-emerald-400 mb-1">Diálogo al Ganar el Jugador</label>
                        <textarea id="fb-dialogue-win" rows="2" maxlength="500"
                                  class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-rose-400 mb-1">Diálogo al Perder el Jugador</label>
                        <textarea id="fb-dialogue-lose" rows="2" maxlength="500"
                                  class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white focus:border-rose-500 focus:outline-none"></textarea>
                    </div>
                </div>
            </div>

            {{-- Configurador de Combo / Deck (hasta 3 Beys) --}}
            <div class="rounded-xl border border-slate-800 bg-slate-950/70 p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <h4 class="font-display text-base uppercase tracking-wider text-cyan-400">
                        <i class="fas fa-compact-disc mr-1.5"></i>Configuración de Combo / Deck (Máx. 3)
                    </h4>
                    <button type="button" onclick="addDeckSlot()"
                            class="rounded-md border border-cyan-500/40 bg-cyan-500/10 px-2.5 py-1 text-xs font-bold text-cyan-300 hover:bg-cyan-500/20">
                        + Añadir Bey
                    </button>
                </div>
                <div id="fb-deck-list" class="space-y-2"></div>
            </div>

            {{-- Activo + Botones --}}
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pt-2 border-t border-slate-800">
                <label class="inline-flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" id="fb-is-active" checked class="h-4 w-4 rounded border-slate-600 bg-slate-800 text-emerald-500">
                    <span class="text-sm font-semibold text-slate-200">Activo y visible en el mapa</span>
                </label>

                <div class="flex items-center gap-3">
                    <button type="button" onclick="closeFeaturedModal()"
                            class="rounded-lg border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-300 hover:bg-slate-800">
                        Cancelar
                    </button>
                    <button type="submit"
                            class="rounded-lg bg-amber-500 px-5 py-2 font-display text-sm font-bold uppercase tracking-wider text-slate-950 hover:bg-amber-400">
                        Guardar Blader
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Datalists ligeros desde catálogo oficial SBBL --}}
<datalist id="sbbl-blades-list">
    @foreach ($parts['blades'] as $blade)
        <option value="{{ $blade }}"></option>
    @endforeach
</datalist>
<datalist id="sbbl-ratchets-list">
    @foreach ($parts['ratchets'] as $ratchet)
        <option value="{{ $ratchet }}"></option>
    @endforeach
</datalist>
<datalist id="sbbl-bits-list">
    @foreach ($parts['bits'] as $bit)
        <option value="{{ $bit }}"></option>
    @endforeach
</datalist>
