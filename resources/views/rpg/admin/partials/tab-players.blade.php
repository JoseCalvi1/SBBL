<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 rounded-xl border border-slate-800 bg-slate-900/90 p-5">
        <div>
            <h3 class="font-display text-xl uppercase tracking-wider text-purple-400">
                <i class="fas fa-user-shield mr-2"></i>Jugadores y Perfiles RPG en Vivo
            </h3>
            <p class="text-xs text-slate-400 mt-0.5">Inspecciona exploradores, ajusta monedas/chatarra/sellos/contratos o desatasca a un jugador moviéndolo de mapa.</p>
        </div>
        <button type="button" onclick="clearRpgCache()"
                class="inline-flex items-center gap-2 rounded-lg bg-cyan-500 px-4 py-2.5 font-display text-sm font-bold uppercase tracking-wider text-slate-950 hover:bg-cyan-400 transition">
            <i class="fas fa-broom"></i> Limpiar Caché RPG
        </button>
    </div>

    <div class="overflow-x-auto rounded-xl border border-slate-800 bg-slate-900/90 shadow-lg">
        <table class="min-w-full divide-y divide-slate-800 text-xs sm:text-sm">
            <thead class="bg-slate-950/90 text-xs uppercase tracking-wider text-slate-400">
                <tr>
                    <th class="px-3 py-3 text-left">Blader / Usuario</th>
                    <th class="px-3 py-3 text-left">Mapa Actual</th>
                    <th class="px-3 py-3 text-center">Sellos</th>
                    <th class="px-3 py-3 text-center">XP</th>
                    <th class="px-3 py-3 text-center">Monedas</th>
                    <th class="px-3 py-3 text-center">Chatarra</th>
                    <th class="px-3 py-3 text-center">Kits</th>
                    <th class="px-3 py-3 text-center">Contratos (E/P/M)</th>
                    <th class="px-3 py-3 text-right">Guardar</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/80 text-slate-200">
                @forelse ($rpgProfiles as $p)
                    @php $ct = (array) ($p->contracts_json ?? []); @endphp
                    <tr id="player-row-{{ $p->id }}" class="hover:bg-slate-800/40">
                        <td class="px-3 py-2.5">
                            <div class="font-bold text-white">{{ $p->blader_name }}</div>
                            <div class="text-xs text-slate-400">SBBL #{{ $p->user_id }} ({{ optional($p->user)->name }})</div>
                        </td>
                        <td class="px-3 py-2.5">
                            <select id="pl-map-{{ $p->id }}" class="rounded border border-slate-700 bg-slate-950 px-2 py-1 text-xs text-white">
                                @foreach ($mapCatalog as $m)
                                    <option value="{{ $m['id'] }}" {{ $p->map_id === $m['id'] ? 'selected' : '' }}>{{ $m['label'] }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="px-3 py-2.5 text-center">
                            <input type="number" id="pl-seals-{{ $p->id }}" min="0" max="20" value="{{ $p->seals }}" class="w-14 rounded border border-slate-700 bg-slate-950 px-1.5 py-1 text-center font-bold text-amber-300">
                        </td>
                        <td class="px-3 py-2.5 text-center">
                            <input type="number" id="pl-xp-{{ $p->id }}" min="0" value="{{ $p->xp_total }}" class="w-20 rounded border border-slate-700 bg-slate-950 px-1.5 py-1 text-center text-cyan-300">
                        </td>
                        <td class="px-3 py-2.5 text-center">
                            <input type="number" id="pl-coins-{{ $p->id }}" min="0" value="{{ $p->coins }}" class="w-20 rounded border border-slate-700 bg-slate-950 px-1.5 py-1 text-center text-amber-300">
                        </td>
                        <td class="px-3 py-2.5 text-center">
                            <input type="number" id="pl-scrap-{{ $p->id }}" min="0" value="{{ $p->scrap }}" class="w-16 rounded border border-slate-700 bg-slate-950 px-1.5 py-1 text-center">
                        </td>
                        <td class="px-3 py-2.5 text-center">
                            <input type="number" id="pl-kits-{{ $p->id }}" min="0" value="{{ $p->kits }}" class="w-14 rounded border border-slate-700 bg-slate-950 px-1.5 py-1 text-center">
                        </td>
                        <td class="px-3 py-2.5 text-center whitespace-nowrap">
                            <input type="number" id="pl-cstd-{{ $p->id }}" min="0" value="{{ $ct['standard'] ?? 0 }}" title="Estándar" class="w-12 rounded border border-slate-700 bg-slate-950 px-1 py-1 text-center">
                            <input type="number" id="pl-cpro-{{ $p->id }}" min="0" value="{{ $ct['pro'] ?? 0 }}" title="Pro" class="w-12 rounded border border-slate-700 bg-slate-950 px-1 py-1 text-center text-cyan-300">
                            <input type="number" id="pl-cmas-{{ $p->id }}" min="0" value="{{ $ct['master'] ?? 0 }}" title="Maestro" class="w-12 rounded border border-slate-700 bg-slate-950 px-1 py-1 text-center text-amber-300">
                        </td>
                        <td class="px-3 py-2.5 text-right">
                            <button type="button" onclick="savePlayerProfile({{ $p->id }})"
                                    class="rounded-md bg-emerald-500 px-3 py-1.5 text-xs font-bold text-slate-950 hover:bg-emerald-400">
                                Guardar
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-8 text-center text-slate-500">Todavía no hay perfiles RPG creados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
