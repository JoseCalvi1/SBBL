<form id="form-tab-combat" class="space-y-6" onsubmit="saveSettingsForm(event, 'form-tab-combat')">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Puntos por Final --}}
        <div class="rounded-xl border border-slate-800 bg-slate-900/90 p-5 shadow-lg">
            <h4 class="font-display text-lg uppercase tracking-wider text-rose-400 mb-1">
                <i class="fas fa-bolt mr-2"></i>Puntuación por Final Oficial
            </h4>
            <p class="text-xs text-slate-400 mb-4">Puntos otorgados por cada tipo de finalización (estándar SBBL: 1 / 2 / 2 / 3).</p>

            <div class="grid grid-cols-2 gap-4">
                @foreach ([
                    ['key' => 'points_spin', 'label' => 'Spin Finish', 'def' => 1, 'color' => 'text-sky-400'],
                    ['key' => 'points_over', 'label' => 'Over Finish', 'def' => 2, 'color' => 'text-amber-400'],
                    ['key' => 'points_burst', 'label' => 'Burst Finish', 'def' => 2, 'color' => 'text-orange-400'],
                    ['key' => 'points_xtreme', 'label' => 'Xtreme Finish', 'def' => 3, 'color' => 'text-rose-400'],
                ] as $item)
                    <div class="rounded-lg border border-slate-800 bg-slate-950/70 p-3">
                        <label class="block text-xs font-bold uppercase tracking-wider {{ $item['color'] }} mb-1">{{ $item['label'] }}</label>
                        <input type="number" min="1" max="5" step="1" data-setting-key="{{ $item['key'] }}"
                               value="{{ $settingsMap[$item['key']] ?? $item['def'] }}"
                               class="w-full rounded-md border border-slate-700 bg-slate-900 px-3 py-2 text-lg font-bold text-white focus:border-rose-500 focus:outline-none">
                    </div>
                @endforeach
            </div>

            <div class="mt-4 rounded-lg border border-slate-800 bg-slate-950/70 p-3 flex items-center justify-between">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-300">Puntos Objetivo por Combate</label>
                    <span class="text-xs text-slate-500">Por defecto 4 puntos (regla oficial Beyblade X).</span>
                </div>
                <input type="number" min="1" max="15" step="1" data-setting-key="match_target_points"
                       value="{{ $settingsMap['match_target_points'] ?? 4 }}"
                       class="w-24 rounded-md border border-slate-700 bg-slate-900 px-3 py-2 text-center text-lg font-bold text-amber-400 focus:border-amber-500 focus:outline-none">
            </div>
        </div>

        {{-- Probabilidades Base de Final --}}
        <div class="rounded-xl border border-slate-800 bg-slate-900/90 p-5 shadow-lg">
            <div class="flex items-center justify-between mb-1">
                <h4 class="font-display text-lg uppercase tracking-wider text-cyan-400">
                    <i class="fas fa-percentage mr-2"></i>Probabilidades Base de Final
                </h4>
                <span id="prob-sum-badge" class="rounded-full px-2.5 py-0.5 text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/40">
                    Total: 100%
                </span>
            </div>
            <p class="text-xs text-slate-400 mb-4">Pesos porcentuales base antes de aplicar stats, tipo y estadio (recomendado sumar 100%).</p>

            <div class="grid grid-cols-2 gap-4">
                @foreach ([
                    ['key' => 'prob_spin', 'label' => 'Spin (%)', 'def' => 45],
                    ['key' => 'prob_over', 'label' => 'Over (%)', 'def' => 25],
                    ['key' => 'prob_burst', 'label' => 'Burst (%)', 'def' => 18],
                    ['key' => 'prob_xtreme', 'label' => 'Xtreme (%)', 'def' => 12],
                ] as $prob)
                    <div class="rounded-lg border border-slate-800 bg-slate-950/70 p-3">
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1">{{ $prob['label'] }}</label>
                        <input type="number" min="0" max="100" step="1" data-setting-key="{{ $prob['key'] }}" data-prob-input="1"
                               value="{{ $settingsMap[$prob['key']] ?? $prob['def'] }}"
                               oninput="updateProbSum()"
                               class="w-full rounded-md border border-slate-700 bg-slate-900 px-3 py-2 text-lg font-bold text-white focus:border-cyan-500 focus:outline-none">
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Multiplicadores de Estadio --}}
        <div class="rounded-xl border border-slate-800 bg-slate-900/90 p-5 shadow-lg">
            <h4 class="font-display text-lg uppercase tracking-wider text-amber-400 mb-1">
                <i class="fas fa-ring mr-2"></i>Multiplicadores de Estadio
            </h4>
            <p class="text-xs text-slate-400 mb-4">Factor multiplicador de daño e intensidad según el tipo de estadio.</p>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                @foreach ([
                    ['key' => 'stadium_mult_street', 'label' => 'Callejero', 'def' => '1.00', 'badge' => 'text-slate-300'],
                    ['key' => 'stadium_mult_xtreme', 'label' => 'Xtreme', 'def' => '1.25', 'badge' => 'text-cyan-400'],
                    ['key' => 'stadium_mult_corrupted', 'label' => 'Corrupto', 'def' => '1.40', 'badge' => 'text-purple-400'],
                ] as $st)
                    <div class="rounded-lg border border-slate-800 bg-slate-950/70 p-3">
                        <label class="block text-xs font-bold uppercase tracking-wider {{ $st['badge'] }} mb-1">{{ $st['label'] }}</label>
                        <input type="number" min="0.5" max="3" step="0.05" data-setting-key="{{ $st['key'] }}"
                               value="{{ $settingsMap[$st['key']] ?? $st['def'] }}"
                               class="w-full rounded-md border border-slate-700 bg-slate-900 px-3 py-2 text-lg font-bold text-white focus:border-amber-500 focus:outline-none">
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Bonos y Desgaste --}}
        <div class="rounded-xl border border-slate-800 bg-slate-900/90 p-5 shadow-lg">
            <h4 class="font-display text-lg uppercase tracking-wider text-purple-400 mb-1">
                <i class="fas fa-fire mr-2"></i>Bonos de Combate y Desgaste
            </h4>
            <p class="text-xs text-slate-400 mb-4">Ajusta las bonificaciones tácticas y el desgaste de integridad en torneos.</p>

            <div class="space-y-3">
                <div class="flex items-center justify-between rounded-lg border border-slate-800 bg-slate-950/70 px-4 py-3">
                    <div>
                        <div class="text-sm font-semibold text-slate-100">Bono Ventaja de Tipo (decimal)</div>
                        <div class="text-xs text-slate-400">Ej. <code>0.15</code> equivale a +15% de daño/potencia.</div>
                    </div>
                    <input type="number" min="0" max="1" step="0.01" data-setting-key="type_advantage_bonus"
                           value="{{ $settingsMap['type_advantage_bonus'] ?? '0.15' }}"
                           class="w-28 rounded-md border border-slate-700 bg-slate-900 px-3 py-1.5 text-right font-bold text-white focus:border-purple-500 focus:outline-none">
                </div>

                <div class="flex items-center justify-between rounded-lg border border-slate-800 bg-slate-950/70 px-4 py-3">
                    <div>
                        <div class="text-sm font-semibold text-slate-100">Bono Estado On Fire (decimal)</div>
                        <div class="text-xs text-slate-400">Ej. <code>0.20</code> equivale a +20% en racha activa.</div>
                    </div>
                    <input type="number" min="0" max="1" step="0.01" data-setting-key="on_fire_bonus"
                           value="{{ $settingsMap['on_fire_bonus'] ?? '0.20' }}"
                           class="w-28 rounded-md border border-slate-700 bg-slate-900 px-3 py-1.5 text-right font-bold text-orange-400 focus:border-orange-500 focus:outline-none">
                </div>

                <div class="flex items-center justify-between rounded-lg border border-slate-800 bg-slate-950/70 px-4 py-3">
                    <div>
                        <div class="text-sm font-semibold text-slate-100">Desgaste de Integridad en Torneos</div>
                        <div class="text-xs text-slate-400">Puntos perdidos (sobre 100) por ronda disputada.</div>
                    </div>
                    <input type="number" min="0" max="50" step="1" data-setting-key="tournament_integrity_wear"
                           value="{{ $settingsMap['tournament_integrity_wear'] ?? '12' }}"
                           class="w-28 rounded-md border border-slate-700 bg-slate-900 px-3 py-1.5 text-right font-bold text-rose-400 focus:border-rose-500 focus:outline-none">
                </div>
            </div>
        </div>

        {{-- Maniobras Tácticas y Mini-Juego de Lanzamiento --}}
        <div class="lg:col-span-2 rounded-xl border border-slate-800 bg-slate-900/90 p-5 shadow-lg">
            <h4 class="font-display text-lg uppercase tracking-wider text-emerald-400 mb-1">
                <i class="fas fa-chess-knight mr-2"></i>Maniobras Tácticas por Turnos y Lanzamiento (Go Shoot!)
            </h4>
            <p class="text-xs text-slate-400 mb-4">Balancea en vivo los multiplicadores del triángulo táctico, la Técnica Firma (100% Hype) y el bono de lanzamiento perfecto.</p>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                @foreach ([
                    ['key' => 'move_xtreme_mult', 'label' => 'Xtreme Dash (Mult.)', 'desc' => 'Rompe Guardia Central', 'def' => '1.30', 'step' => '0.05', 'min' => '1', 'max' => '3', 'color' => 'text-amber-400'],
                    ['key' => 'move_guard_reduction', 'label' => 'Guardia Central (Red.)', 'desc' => 'Mitiga daño (0.35 = -35%)', 'def' => '0.35', 'step' => '0.05', 'min' => '0.05', 'max' => '0.85', 'color' => 'text-cyan-400'],
                    ['key' => 'move_counter_bonus', 'label' => 'Contraataque (Mult.)', 'desc' => 'Intercepta Xtreme Dash', 'def' => '1.35', 'step' => '0.05', 'min' => '1', 'max' => '3', 'color' => 'text-emerald-400'],
                    ['key' => 'signature_move_mult', 'label' => 'Técnica Firma (Mult.)', 'desc' => 'Requiere 100% Hype', 'def' => '1.65', 'step' => '0.05', 'min' => '1.1', 'max' => '4', 'color' => 'text-rose-400'],
                    ['key' => 'perfect_launch_bonus', 'label' => 'Go Shoot Perfecto', 'desc' => 'Bono decimal (+0.18 = +18%)', 'def' => '0.18', 'step' => '0.01', 'min' => '0', 'max' => '1', 'color' => 'text-yellow-300'],
                    ['key' => 'triangle_advantage_mult', 'label' => 'Triángulo Táctico', 'desc' => 'Mult. al ganar cruce', 'def' => '1.26', 'step' => '0.02', 'min' => '1', 'max' => '2', 'color' => 'text-sky-300'],
                    ['key' => 'hype_gain_base', 'label' => 'Hype Base / Turno', 'desc' => 'Puntos de Hype ganados', 'def' => '26', 'step' => '1', 'min' => '5', 'max' => '100', 'color' => 'text-orange-300'],
                    ['key' => 'max_exchanges_per_bout', 'label' => 'Máx. Choques/Asalto', 'desc' => 'Antes de Spin Finish', 'def' => '3', 'step' => '1', 'min' => '1', 'max' => '10', 'color' => 'text-slate-300'],
                    ['key' => 'upgrade_power_per_level', 'label' => 'Poder por Nivel Forja', 'desc' => 'Decimal (0.025 = +2.5%)', 'def' => '0.025', 'step' => '0.005', 'min' => '0', 'max' => '0.25', 'color' => 'text-cyan-300'],
                    ['key' => 'passive_bonus_pct', 'label' => 'Potencia de Pasivas', 'desc' => 'Decimal (0.12 = +12%)', 'def' => '0.12', 'step' => '0.01', 'min' => '0', 'max' => '0.5', 'color' => 'text-purple-300'],
                    ['key' => 'clause_fortress_atk_reduction', 'label' => 'Cláusula Califa (Red.)', 'desc' => 'fortress_defense (-20% = 0.20)', 'def' => '0.20', 'step' => '0.05', 'min' => '0', 'max' => '0.6', 'color' => 'text-amber-300'],
                    ['key' => 'clause_overdrive_burst_bonus', 'label' => 'Cláusula Eclipse (Burst)', 'desc' => 'overdrive_burst (+35% = 0.35)', 'def' => '0.35', 'step' => '0.05', 'min' => '0', 'max' => '1', 'color' => 'text-purple-400'],
                    ['key' => 'clause_overdrive_enemy_atk_bonus', 'label' => 'Cláusula Eclipse (ATK)', 'desc' => 'Bono ATK rival (+20% = 0.20)', 'def' => '0.20', 'step' => '0.05', 'min' => '0', 'max' => '0.8', 'color' => 'text-rose-300'],
                    ['key' => 'clause_corrupt_rail_dmg_bonus', 'label' => 'Cláusula Carguero (Dash)', 'desc' => 'corrupt_rail (+25% = 0.25)', 'def' => '0.25', 'step' => '0.05', 'min' => '0', 'max' => '1', 'color' => 'text-rose-400'],
                ] as $mv)
                    <div class="rounded-lg border border-slate-800 bg-slate-950/70 p-3">
                        <label class="block text-xs font-bold uppercase tracking-wider {{ $mv['color'] }} mb-0.5">{{ $mv['label'] }}</label>
                        <div class="text-[11px] text-slate-400 mb-2">{{ $mv['desc'] }}</div>
                        <input type="number" min="{{ $mv['min'] }}" max="{{ $mv['max'] }}" step="{{ $mv['step'] }}"
                               data-setting-key="{{ $mv['key'] }}"
                               value="{{ $settingsMap[$mv['key']] ?? $mv['def'] }}"
                               class="w-full rounded-md border border-slate-700 bg-slate-900 px-3 py-1.5 text-lg font-bold text-white focus:border-emerald-500 focus:outline-none">
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Recompensas de Combate, Se Busca y Torneos --}}
        <div class="lg:col-span-2 rounded-xl border border-slate-800 bg-slate-900/90 p-5 shadow-lg">
            <h4 class="font-display text-lg uppercase tracking-wider text-amber-400 mb-1">
                <i class="fas fa-trophy mr-2"></i>Recompensas Base de Combates, Cazas y Torneos
            </h4>
            <p class="text-xs text-slate-400 mb-4">Balancea la velocidad de progresión y economía de victorias en parques, Tablón Se Busca y Estadios Reales.</p>
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                @foreach ([
                    ['key' => 'battle_win_xp_base', 'label' => 'XP Base Victoria', 'def' => '45', 'step' => '1'],
                    ['key' => 'battle_win_coins_base', 'label' => 'Monedas Base Victoria', 'def' => '60', 'step' => '1'],
                    ['key' => 'battle_win_scrap_base', 'label' => 'Chatarra Base Victoria', 'def' => '8', 'step' => '1'],
                    ['key' => 'bounty_reward_mult', 'label' => 'Mult. Se Busca (x)', 'def' => '1.75', 'step' => '0.05'],
                    ['key' => 'tournament_seal_bonus_coins', 'label' => 'Premio Sello Regional', 'def' => '300', 'step' => '10'],
                ] as $rw)
                    <div class="rounded-lg border border-slate-800 bg-slate-950/70 p-3">
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ $rw['label'] }}</label>
                        <input type="number" min="0" max="100000" step="{{ $rw['step'] }}" data-setting-key="{{ $rw['key'] }}"
                               value="{{ $settingsMap[$rw['key']] ?? $rw['def'] }}"
                               class="w-full rounded-md border border-slate-700 bg-slate-900 px-3 py-1.5 font-bold text-amber-300 focus:border-amber-500 focus:outline-none">
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="flex justify-end">
        <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-rose-500 px-6 py-2.5 font-display text-sm font-bold uppercase tracking-wider text-white shadow-lg shadow-rose-500/20 hover:bg-rose-400 transition">
            <i class="fas fa-save"></i> Guardar Parámetros de Combate
        </button>
    </div>
</form>
