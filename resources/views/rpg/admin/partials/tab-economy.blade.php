<form id="form-tab-economy" class="space-y-6" onsubmit="saveSettingsForm(event, 'form-tab-economy')">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Probabilidades Base de Reclutamiento por Rareza --}}
        <div class="rounded-xl border border-slate-800 bg-slate-900/90 p-5 shadow-lg">
            <h4 class="font-display text-lg uppercase tracking-wider text-emerald-400 mb-1">
                <i class="fas fa-user-plus mr-2"></i>Captura Base por Rareza (%)
            </h4>
            <p class="text-xs text-slate-400 mb-4">Probabilidad base de reclutar a un rival derrotado antes de aplicar multiplicador de contrato.</p>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                @foreach ([
                    ['key' => 'recruit_rate_silver', 'label' => 'Plata', 'def' => 55, 'color' => 'text-slate-300 border-slate-600'],
                    ['key' => 'recruit_rate_gold', 'label' => 'Oro', 'def' => 35, 'color' => 'text-amber-400 border-amber-500/40'],
                    ['key' => 'recruit_rate_epic', 'label' => 'Épico', 'def' => 20, 'color' => 'text-purple-400 border-purple-500/40'],
                    ['key' => 'recruit_rate_legendary', 'label' => 'Legendario', 'def' => 10, 'color' => 'text-orange-400 border-orange-500/40'],
                    ['key' => 'recruit_rate_xtreme', 'label' => 'Xtreme', 'def' => 5, 'color' => 'text-rose-400 border-rose-500/40'],
                ] as $r)
                    <div class="rounded-lg border {{ $r['color'] }} bg-slate-950/70 p-3">
                        <label class="block text-xs font-bold uppercase tracking-wider mb-1">{{ $r['label'] }} (%)</label>
                        <input type="number" min="1" max="100" step="1" data-setting-key="{{ $r['key'] }}"
                               value="{{ $settingsMap[$r['key']] ?? $r['def'] }}"
                               class="w-full rounded-md border border-slate-700 bg-slate-900 px-3 py-1.5 text-lg font-bold text-white focus:border-emerald-500 focus:outline-none">
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Multiplicadores de Contratos --}}
        <div class="rounded-xl border border-slate-800 bg-slate-900/90 p-5 shadow-lg">
            <h4 class="font-display text-lg uppercase tracking-wider text-cyan-400 mb-1">
                <i class="fas fa-file-signature mr-2"></i>Multiplicadores de Contratos
            </h4>
            <p class="text-xs text-slate-400 mb-4">Factor aplicado a la captura base según el contrato utilizado en combate.</p>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                @foreach ([
                    ['key' => 'contract_mult_standard', 'label' => 'Estándar', 'def' => '1.00', 'color' => 'text-slate-300'],
                    ['key' => 'contract_mult_pro', 'label' => 'Pro', 'def' => '1.50', 'color' => 'text-cyan-400'],
                    ['key' => 'contract_mult_master', 'label' => 'Maestro', 'def' => '2.25', 'color' => 'text-amber-400'],
                ] as $c)
                    <div class="rounded-lg border border-slate-800 bg-slate-950/70 p-3">
                        <label class="block text-xs font-bold uppercase tracking-wider {{ $c['color'] }} mb-1">{{ $c['label'] }}</label>
                        <input type="number" min="0.5" max="10" step="0.05" data-setting-key="{{ $c['key'] }}"
                               value="{{ $settingsMap[$c['key']] ?? $c['def'] }}"
                               class="w-full rounded-md border border-slate-700 bg-slate-900 px-3 py-2 text-lg font-bold text-white focus:border-cyan-500 focus:outline-none">
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Topes de Nivel por Sellos --}}
        <div class="rounded-xl border border-slate-800 bg-slate-900/90 p-5 shadow-lg">
            <h4 class="font-display text-lg uppercase tracking-wider text-amber-400 mb-1">
                <i class="fas fa-award mr-2"></i>Topes de Nivel por Sellos
            </h4>
            <p class="text-xs text-slate-400 mb-4">Nivel máximo alcanzable por los reclutas según los sellos regionales obtenidos.</p>

            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                @foreach ([
                    ['key' => 'level_cap_0_seals', 'label' => '0 Sellos', 'def' => 10],
                    ['key' => 'level_cap_1_seals', 'label' => '1 Sello', 'def' => 20],
                    ['key' => 'level_cap_2_seals', 'label' => '2 Sellos', 'def' => 30],
                    ['key' => 'level_cap_3_seals', 'label' => '3 Sellos', 'def' => 40],
                    ['key' => 'level_cap_4_seals', 'label' => '4+ Sellos', 'def' => 50],
                ] as $cap)
                    <div class="rounded-lg border border-slate-800 bg-slate-950/70 p-3 text-center">
                        <label class="block text-xs font-bold uppercase text-amber-300 mb-1">{{ $cap['label'] }}</label>
                        <input type="number" min="1" max="100" step="1" data-setting-key="{{ $cap['key'] }}"
                               value="{{ $settingsMap[$cap['key']] ?? $cap['def'] }}"
                               class="w-full rounded-md border border-slate-700 bg-slate-900 px-2 py-1.5 text-center text-lg font-bold text-white focus:border-amber-500 focus:outline-none">
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Precios de Tienda y Taller --}}
        <div class="rounded-xl border border-slate-800 bg-slate-900/90 p-5 shadow-lg">
            <h4 class="font-display text-lg uppercase tracking-wider text-yellow-400 mb-1">
                <i class="fas fa-coins mr-2"></i>Precios de Tienda y Taller
            </h4>
            <p class="text-xs text-slate-400 mb-4">Costes base en monedas RPG y chatarra.</p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach ([
                    ['key' => 'repair_kit_cost', 'label' => 'Kit de Reparación (Monedas)', 'def' => 40],
                    ['key' => 'scrap_pack_cost', 'label' => 'Lote Chatarra (Monedas)', 'def' => 60],
                    ['key' => 'scrap_pack_amount', 'label' => 'Unidades por Lote Chatarra', 'def' => 10],
                    ['key' => 'upgrade_scrap_base_cost', 'label' => 'Mejora Taller Base (Chatarra)', 'def' => 10],
                    ['key' => 'upgrade_coins_base_cost', 'label' => 'Mejora Taller Base (Monedas)', 'def' => 75],
                    ['key' => 'workshop_max_upgrade_level', 'label' => 'Nivel Máximo Forja (+N)', 'def' => 5],
                    ['key' => 'contract_standard_cost', 'label' => 'Contrato Estándar (Monedas)', 'def' => 150],
                    ['key' => 'contract_pro_cost', 'label' => 'Contrato Pro (Monedas)', 'def' => 350],
                    ['key' => 'contract_master_cost', 'label' => 'Contrato Maestro (Monedas)', 'def' => 800],
                    ['key' => 'daily_blade_price', 'label' => 'Blade Diario Rotativo (Monedas)', 'def' => 260],
                    ['key' => 'daily_ratchet_price', 'label' => 'Ratchet Diario Rotativo (Monedas)', 'def' => 145],
                    ['key' => 'daily_bit_price', 'label' => 'Bit Diario Rotativo (Monedas)', 'def' => 155],
                    ['key' => 'recruit_max_chance_cap', 'label' => 'Tope Máximo Captura (%)', 'def' => 95],
                    ['key' => 'duplicate_affinity_xp', 'label' => 'Bono XP Duplicado (+1★)', 'def' => 60],
                ] as $p)
                    <div class="rounded-lg border border-slate-800 bg-slate-950/70 p-3">
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ $p['label'] }}</label>
                        <input type="number" min="0" max="100000" step="1" data-setting-key="{{ $p['key'] }}"
                               value="{{ $settingsMap[$p['key']] ?? $p['def'] }}"
                               class="w-full rounded-md border border-slate-700 bg-slate-900 px-3 py-1.5 font-bold text-amber-300 focus:border-amber-500 focus:outline-none">
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="flex justify-end">
        <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-emerald-500 px-6 py-2.5 font-display text-sm font-bold uppercase tracking-wider text-slate-950 shadow-lg shadow-emerald-500/20 hover:bg-emerald-400 transition">
            <i class="fas fa-save"></i> Guardar Economía y Captura
        </button>
    </div>
</form>
