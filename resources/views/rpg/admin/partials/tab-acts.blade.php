@php
    $isOn = fn (string $k, bool $def = false) => in_array(strtolower((string) ($settingsMap[$k] ?? ($def ? '1' : '0'))), ['1', 'true', 'yes', 'on'], true);
@endphp

<form id="form-tab-acts" class="space-y-6" onsubmit="saveSettingsForm(event, 'form-tab-acts')">
    {{-- Interruptor Maestro --}}
    <div class="rounded-xl border border-amber-500/40 bg-gradient-to-r from-slate-900 via-slate-900 to-amber-950/20 p-5 shadow-lg">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex h-2.5 w-2.5 rounded-full {{ $isOn('rpg_enabled', true) ? 'bg-emerald-400 animate-pulse' : 'bg-rose-500' }}" id="master-status-dot"></span>
                    <h3 class="font-display text-xl tracking-wide text-amber-400 uppercase">Estado Global de rpg.sbbl.es</h3>
                </div>
                <p class="mt-1 text-sm text-slate-400">Activa o desactiva el acceso público al RPG (modo mantenimiento instantáneo en caché).</p>
            </div>
            <label class="relative inline-flex cursor-pointer items-center">
                <input type="checkbox" data-setting-key="rpg_enabled" data-setting-type="bool" class="peer sr-only" {{ $isOn('rpg_enabled', true) ? 'checked' : '' }}>
                <div class="h-7 w-14 rounded-full bg-slate-700 transition peer-checked:bg-emerald-500 after:absolute after:left-1 after:top-1 after:h-5 after:w-5 after:rounded-full after:bg-white after:transition-all peer-checked:after:translate-x-7"></div>
            </label>
        </div>
        <div class="mt-4 pt-3 border-t border-slate-800">
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1">Mensaje de Mantenimiento Personalizado</label>
            <input type="text" data-setting-key="maintenance_message" value="{{ $settingsMap['maintenance_message'] ?? 'Las Murallas del Reino están en mantenimiento por el Consejo SBBL.' }}"
                   class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100 focus:border-amber-500 focus:outline-none">
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Actos Abiertos --}}
        <div class="rounded-xl border border-slate-800 bg-slate-900/90 p-5 shadow-lg">
            <h4 class="font-display text-lg uppercase tracking-wider text-cyan-400 mb-1">
                <i class="fas fa-map-marked-alt mr-2"></i>Actos Desbloqueados
            </h4>
            <p class="text-xs text-slate-400 mb-4">Controla qué capítulos de la campaña están abiertos a los bladers.</p>

            <div class="space-y-3">
                @foreach ([
                    ['key' => 'act_1_enabled', 'title' => 'Acto 1: Jerez', 'desc' => 'Plaza del Arenal, Jardín Escénico El Atillo y Estadio Real.', 'def' => true],
                    ['key' => 'act_2_enabled', 'title' => 'Acto 2: Sevilla', 'desc' => 'Alameda de Hércules y Estadio Guadalquivir.', 'def' => false],
                    ['key' => 'act_3_enabled', 'title' => 'Acto 3: Málaga', 'desc' => 'Muelle Uno y Arena Costa del Sol.', 'def' => false],
                    ['key' => 'act_4_enabled', 'title' => 'Acto 4: Circuito Nacional', 'desc' => 'Gran Estadio SBBL y fase final nacional.', 'def' => false],
                ] as $act)
                    <div class="flex items-center justify-between rounded-lg border border-slate-800 bg-slate-950/70 px-4 py-3">
                        <div>
                            <div class="font-semibold text-slate-100">{{ $act['title'] }}</div>
                            <div class="text-xs text-slate-400">{{ $act['desc'] }}</div>
                        </div>
                        <label class="relative inline-flex cursor-pointer items-center shrink-0 ml-4">
                            <input type="checkbox" data-setting-key="{{ $act['key'] }}" data-setting-type="bool" class="peer sr-only" {{ $isOn($act['key'], $act['def']) ? 'checked' : '' }}>
                            <div class="h-6 w-11 rounded-full bg-slate-700 transition peer-checked:bg-cyan-500 after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:transition-all peer-checked:after:translate-x-5"></div>
                        </label>
                    </div>
                @endforeach
            </div>

            <div class="mt-4 pt-4 border-t border-slate-800">
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">Mapa Inicial por Defecto</label>
                <select data-setting-key="starting_map_id" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100 focus:border-cyan-500 focus:outline-none">
                    @foreach ($mapCatalog as $map)
                        <option value="{{ $map['id'] }}" {{ ($settingsMap['starting_map_id'] ?? 'jerez_plaza') === $map['id'] ? 'selected' : '' }}>
                            {{ $map['label'] }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Módulos / Feature Flags --}}
        <div class="rounded-xl border border-slate-800 bg-slate-900/90 p-5 shadow-lg">
            <h4 class="font-display text-lg uppercase tracking-wider text-amber-400 mb-1">
                <i class="fas fa-sliders-h mr-2"></i>Módulos y Feature Flags
            </h4>
            <p class="text-xs text-slate-400 mb-4">Enciende o apaga sistemas de juego en vivo sin desplegar código.</p>

            <div class="space-y-3">
                @foreach ([
                    ['key' => 'feature_regional_tournaments', 'title' => 'Torneos Regionales', 'desc' => 'Llaves eliminatorias regionales y sellos oficiales.', 'def' => true],
                    ['key' => 'feature_upgrade_workshop', 'title' => 'Taller de Mejora (+0 a +5)', 'desc' => 'Mejora de piezas con chatarra y monedas RPG.', 'def' => true],
                    ['key' => 'feature_wanted_posters', 'title' => 'Carteles Se Busca', 'desc' => 'Contratos de caza diarios y recompensas por objetivos.', 'def' => true],
                    ['key' => 'feature_special_events', 'title' => 'Eventos Especiales', 'desc' => 'Jefes temporales, estadios corruptos y drops exclusivos.', 'def' => false],
                    ['key' => 'feature_fast_travel', 'title' => 'Mapa y Viaje Rápido', 'desc' => 'Permite viajar en 1 clic a distritos ya visitados desde el HUD.', 'def' => true],
                    ['key' => 'allow_boss_recruitment', 'title' => 'Permitir Reclutar Jueces y Jefes', 'desc' => 'Habilita ofrecer contratos a Jueces y Jefes de historia.', 'def' => false],
                    ['key' => 'allow_real_bladers_pool', 'title' => 'Pool de Bladers Reales SBBL', 'desc' => 'Poblar encuentros con jugadores reales (respetando opt-out).', 'def' => true],
                    ['key' => 'real_bladers_season_only', 'title' => 'Filtrar Bladers por Temporada Activa', 'desc' => 'Usar config(sbbl.season_start) para combos y estadísticas reales.', 'def' => true],
                ] as $flag)
                    <div class="flex items-center justify-between rounded-lg border border-slate-800 bg-slate-950/70 px-4 py-3">
                        <div>
                            <div class="font-semibold text-slate-100">{{ $flag['title'] }}</div>
                            <div class="text-xs text-slate-400">{{ $flag['desc'] }}</div>
                        </div>
                        <label class="relative inline-flex cursor-pointer items-center shrink-0 ml-4">
                            <input type="checkbox" data-setting-key="{{ $flag['key'] }}" data-setting-type="bool" class="peer sr-only" {{ $isOn($flag['key'], $flag['def']) ? 'checked' : '' }}>
                            <div class="h-6 w-11 rounded-full bg-slate-700 transition peer-checked:bg-amber-500 after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:transition-all peer-checked:after:translate-x-5"></div>
                        </label>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Recursos Iniciales de Nueva Partida --}}
    <div class="rounded-xl border border-slate-800 bg-slate-900/90 p-5 shadow-lg">
        <h4 class="font-display text-lg uppercase tracking-wider text-emerald-400 mb-1">
            <i class="fas fa-seedling mr-2"></i>Recursos Iniciales al Crear Partida
        </h4>
        <p class="text-xs text-slate-400 mb-4">Define los recursos y el ritmo de progresión con el que comienza cada nuevo jugador.</p>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            @foreach ([
                ['key' => 'initial_coins', 'label' => 'Monedas Iniciales', 'def' => 300],
                ['key' => 'initial_scrap', 'label' => 'Chatarra Inicial', 'def' => 25],
                ['key' => 'initial_kits', 'label' => 'Kits Iniciales', 'def' => 2],
                ['key' => 'initial_standard_contracts', 'label' => 'Contratos Estándar', 'def' => 2],
                ['key' => 'initial_pro_contracts', 'label' => 'Contratos Pro', 'def' => 0],
                ['key' => 'xp_per_level', 'label' => 'XP por Nivel', 'def' => 100],
            ] as $init)
                <div class="rounded-lg border border-slate-800 bg-slate-950/70 p-3">
                    <label class="block text-xs font-semibold text-slate-300 mb-1">{{ $init['label'] }}</label>
                    <input type="number" min="0" max="100000" step="1" data-setting-key="{{ $init['key'] }}"
                           value="{{ $settingsMap[$init['key']] ?? $init['def'] }}"
                           class="w-full rounded-md border border-slate-700 bg-slate-900 px-3 py-1.5 font-bold text-emerald-300 focus:border-emerald-500 focus:outline-none">
                </div>
            @endforeach
        </div>
    </div>

    {{-- Endgame: Modo Nacional (Libre + Draft por Puntos) --}}
    <div class="rounded-xl border border-purple-500/40 bg-gradient-to-br from-slate-900 via-slate-900 to-purple-950/25 p-5 shadow-lg space-y-4">
        <div>
            <h4 class="font-display text-lg uppercase tracking-wider text-purple-300 mb-1">
                <i class="fas fa-trophy mr-2"></i>Endgame: Modo Nacional (Libre + Draft por Puntos)
            </h4>
            <p class="text-xs text-slate-400">
                Configura el modo competitivo que se desbloquea al completar el último Acto abierto (los administradores siempre tienen acceso).
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @foreach ([
                ['key' => 'feature_national_mode', 'title' => 'Activar Modo Nacional (Global)', 'desc' => 'Habilita el botón y modal de Modo Nacional en el juego.', 'def' => true],
                ['key' => 'national_unlock_require_act_clear', 'title' => 'Exigir Completar Último Acto Abierto', 'desc' => 'Si está OFF, cualquier blader puede jugar Modo Nacional desde el inicio.', 'def' => true],
                ['key' => 'feature_national_free_mode', 'title' => 'Submodo 1: Nacional Libre (Tu Deck vs España)', 'desc' => 'Combates 3on3 con tu equipo contra jugadores reales de todas las provincias.', 'def' => true],
                ['key' => 'feature_national_draft_mode', 'title' => 'Submodo 2: Draft Estratégico por Puntos', 'desc' => 'Construye un 3on3 con presupuesto cerrado de puntos contra la IA.', 'def' => true],
            ] as $natFlag)
                <div class="flex items-center justify-between rounded-lg border border-slate-800 bg-slate-950/70 px-4 py-3">
                    <div>
                        <div class="font-semibold text-slate-100 text-sm">{{ $natFlag['title'] }}</div>
                        <div class="text-xs text-slate-400">{{ $natFlag['desc'] }}</div>
                    </div>
                    <label class="relative inline-flex cursor-pointer items-center shrink-0 ml-4">
                        <input type="checkbox" data-setting-key="{{ $natFlag['key'] }}" data-setting-type="bool" class="peer sr-only" {{ $isOn($natFlag['key'], $natFlag['def']) ? 'checked' : '' }}>
                        <div class="h-6 w-11 rounded-full bg-slate-700 transition peer-checked:bg-purple-500 after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:transition-all peer-checked:after:translate-x-5"></div>
                    </label>
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
            <div class="rounded-lg border border-slate-800 bg-slate-950/70 p-3">
                <label class="block text-xs font-semibold text-slate-300 mb-1">Presupuesto Base Draft (Pts)</label>
                <input type="number" min="40" max="500" step="1" data-setting-key="national_draft_budget"
                       value="{{ $settingsMap['national_draft_budget'] ?? 100 }}"
                       class="w-full rounded-md border border-slate-700 bg-slate-900 px-3 py-1.5 font-bold text-purple-300 focus:border-purple-500 focus:outline-none">
                <div class="text-[11px] text-slate-500 mt-1">Puntos iniciales para armar tu 3on3 (y el de la IA).</div>
            </div>
            <div class="rounded-lg border border-slate-800 bg-slate-950/70 p-3">
                <label class="block text-xs font-semibold text-slate-300 mb-1">Bono de Puntos por Racha (+Pts)</label>
                <input type="number" min="0" max="100" step="1" data-setting-key="national_draft_round_bonus"
                       value="{{ $settingsMap['national_draft_round_bonus'] ?? 10 }}"
                       class="w-full rounded-md border border-slate-700 bg-slate-900 px-3 py-1.5 font-bold text-purple-300 focus:border-purple-500 focus:outline-none">
                <div class="text-[11px] text-slate-500 mt-1">Puntos extra por cada victoria consecutiva en Draft.</div>
            </div>
            <div class="rounded-lg border border-slate-800 bg-slate-950/70 p-3">
                <label class="block text-xs font-semibold text-slate-300 mb-1">Multiplicador Recompensas Nacional</label>
                <input type="number" min="0.5" max="5" step="0.05" data-setting-key="national_reward_mult"
                       value="{{ $settingsMap['national_reward_mult'] ?? 1.35 }}"
                       class="w-full rounded-md border border-slate-700 bg-slate-900 px-3 py-1.5 font-bold text-amber-300 focus:border-amber-500 focus:outline-none">
                <div class="text-[11px] text-slate-500 mt-1">Ej. 1.35 = +35% Monedas/XP en duelos Nacionales.</div>
            </div>
        </div>
    </div>

    <div class="flex justify-end">
        <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-amber-500 px-6 py-2.5 font-display text-sm font-bold uppercase tracking-wider text-slate-950 shadow-lg shadow-amber-500/20 hover:bg-amber-400 transition">
            <i class="fas fa-save"></i> Guardar Actos y Módulos
        </button>
    </div>
</form>
