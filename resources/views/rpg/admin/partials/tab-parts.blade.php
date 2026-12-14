<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 rounded-xl border border-slate-800 bg-slate-900/90 p-5">
        <div>
            <h3 class="font-display text-xl uppercase tracking-wider text-cyan-400">
                <i class="fas fa-cogs mr-2"></i>Pool de Piezas Oficiales y Stats (ATK / DEF / STA / SPD)
            </h3>
            <p class="text-xs text-slate-400 mt-0.5">
                Activa o desactiva qué piezas oficiales de la SBBL salen en la tienda y combates, y personaliza sus estadísticas y precio.
            </p>
        </div>
        <div class="flex flex-wrap gap-2 shrink-0">
            <button type="button" onclick="rebalanceAllParts()"
                    class="inline-flex items-center gap-2 rounded-lg bg-purple-600 px-4 py-2.5 font-display text-sm font-bold uppercase tracking-wider text-white hover:bg-purple-500 transition">
                <i class="fas fa-magic"></i> Rebalancear Stats y Rarezas
            </button>
            <button type="button" onclick="syncOfficialParts()"
                    class="inline-flex items-center gap-2 rounded-lg bg-amber-500 px-4 py-2.5 font-display text-sm font-bold uppercase tracking-wider text-slate-950 hover:bg-amber-400 transition">
                <i class="fas fa-sync-alt"></i> Sincronizar Piezas SBBL
            </button>
        </div>
    </div>

    {{-- Filtros rápidos --}}
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 rounded-xl border border-slate-800 bg-slate-900/90 p-4">
        <input type="text" id="parts-filter-search" oninput="renderPartsPoolTable()" placeholder="Buscar pieza (ej. Phoenix, 9-60, Ball)..."
               class="sm:col-span-2 rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white focus:border-cyan-500 focus:outline-none">
        <select id="parts-filter-cat" onchange="renderPartsPoolTable()" class="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            <option value="all">Todas las Categorías</option>
            <option value="blade">Blades</option>
            <option value="ratchet">Ratchets</option>
            <option value="bit">Bits</option>
        </select>
        <select id="parts-filter-enabled" onchange="renderPartsPoolTable()" class="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            <option value="all">Activas y Desactivadas</option>
            <option value="1">Solo Activas (ON)</option>
            <option value="0">Solo Desactivadas (OFF)</option>
        </select>
    </div>

    <div class="text-xs text-slate-400 flex flex-wrap items-center justify-between gap-3 px-1">
        <span id="parts-pool-counter">Mostrando piezas...</span>
        <div class="flex flex-wrap items-center gap-2">
            <span id="parts-dirty-badge" class="hidden rounded-full border border-amber-500/40 bg-amber-500/15 px-2.5 py-1 text-[11px] font-bold text-amber-300">
                0 cambios sin guardar
            </span>
            <button type="button" id="btn-parts-discard-bulk" onclick="discardPartsBulkChanges()" class="hidden rounded-lg border border-slate-700 bg-slate-800 px-3 py-1.5 text-xs font-semibold text-slate-300 hover:bg-slate-700 transition">
                Descartar
            </button>
            <button type="button" id="btn-parts-save-bulk" onclick="savePartsBulk()" disabled
                    class="inline-flex items-center gap-2 rounded-lg bg-emerald-500/40 px-4 py-2 font-display text-xs font-bold uppercase tracking-wider text-slate-950 opacity-50 cursor-not-allowed transition">
                <i class="fas fa-save"></i> Guardar Cambios en Lote (0)
            </button>
        </div>
    </div>

    {{-- Tabla editable en vivo --}}
    <div class="overflow-x-auto rounded-xl border border-slate-800 bg-slate-900/90 shadow-lg">
        <table class="min-w-full divide-y divide-slate-800 text-xs sm:text-sm">
            <thead class="bg-slate-950/90 text-xs uppercase tracking-wider text-slate-400">
                <tr>
                    <th class="px-3 py-3 text-center">Activa</th>
                    <th class="px-3 py-3 text-left">Pieza / Cat.</th>
                    <th class="px-3 py-3 text-left">Tipo</th>
                    <th class="px-2 py-3 text-center text-rose-400">ATK</th>
                    <th class="px-2 py-3 text-center text-cyan-400">DEF</th>
                    <th class="px-2 py-3 text-center text-amber-400">STA</th>
                    <th class="px-2 py-3 text-center text-emerald-400">SPD</th>
                    <th class="px-3 py-3 text-left">Rareza</th>
                    <th class="px-2 py-3 text-center text-purple-300">Pts Draft</th>
                    <th class="px-3 py-3 text-center">Precio (opc.)</th>
                    <th class="px-3 py-3 text-right">Guardar</th>
                </tr>
            </thead>
            <tbody id="parts-pool-tbody" class="divide-y divide-slate-800/80 text-slate-200"></tbody>
        </table>
    </div>
</div>
