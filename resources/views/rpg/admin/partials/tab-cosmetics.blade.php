<div class="space-y-6">
    {{-- Asignación manual a usuario (Premios Torneos / BeyCon) --}}
    <div class="rounded-xl border border-amber-500/40 bg-slate-900/90 p-5">
        <h3 class="font-display text-lg font-bold uppercase tracking-wider text-amber-300">
            <i class="fas fa-gift mr-2"></i>Asignar Skin a un Usuario (Premios Presenciales / BeyCon)
        </h3>
        <div class="mt-3 grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
            <div>
                <label class="block text-xs text-slate-400 mb-1">ID de Usuario (`users.id`)</label>
                <input type="number" id="grant-cos-user-id" min="1" placeholder="Ej. 1"
                       class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="block text-xs text-slate-400 mb-1">Skin / Cosmético</label>
                <select id="grant-cos-id" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    @foreach ($cosmetics as $c)
                        <option value="{{ $c->id }}">[{{ strtoupper($c->category) }}] {{ $c->name }} ({{ $c->rarity }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs text-slate-400 mb-1">Origen</label>
                <select id="grant-cos-via" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    <option value="event">Evento / Torneo Presencial</option>
                    <option value="starter">Starter</option>
                    <option value="shop_coins">Tienda Monedas</option>
                    <option value="shop_eur">Compra EUR</option>
                </select>
            </div>
            <button type="button" onclick="adminGrantCosmetic()"
                    class="rounded-lg bg-amber-500 px-4 py-2 text-sm font-bold text-slate-950 hover:bg-amber-400 transition">
                <i class="fas fa-check mr-1"></i> Asignar Skin
            </button>
        </div>
    </div>

    {{-- Crear nueva Skin --}}
    <div class="rounded-xl border border-slate-800 bg-slate-900/90 p-5">
        <h3 class="font-display text-lg font-bold uppercase tracking-wider text-cyan-300">
            <i class="fas fa-plus-circle mr-2"></i>Crear Nueva Skin / Cosmético
        </h3>
        <div class="mt-3 grid grid-cols-1 md:grid-cols-6 gap-3 items-end">
            <div>
                <label class="block text-xs text-slate-400 mb-1">Código único</label>
                <input type="text" id="new-cos-code" placeholder="outfit_nacional26"
                       class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs text-slate-400 mb-1">Nombre visible</label>
                <input type="text" id="new-cos-name" placeholder="Uniforme Nacional '26"
                       class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="block text-xs text-slate-400 mb-1">Categoría</label>
                <select id="new-cos-category" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    <option value="outfit">Atuendo (outfit)</option>
                    <option value="hat">Gorra / Cabeza (hat)</option>
                    <option value="launcher">Lanzador (launcher)</option>
                    <option value="trail">Estela (trail)</option>
                    <option value="portrait_frame">Marco Retrato</option>
                </select>
            </div>
            <div>
                <label class="block text-xs text-slate-400 mb-1">Rareza</label>
                <select id="new-cos-rarity" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    <option value="Gratis">Gratis</option>
                    <option value="Raro">Raro</option>
                    <option value="Épico">Épico</option>
                    <option value="Legendario">Legendario</option>
                </select>
            </div>
            <div>
                <label class="block text-xs text-slate-400 mb-1">Precio EUR</label>
                <input type="number" step="0.01" id="new-cos-eur" placeholder="4.99"
                       class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>
        </div>
        <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
            <label class="inline-flex items-center gap-2 text-xs text-slate-300">
                <input type="checkbox" id="new-cos-purchasable" class="rounded border-slate-700 bg-slate-950 text-amber-500">
                Activar venta inmediatamente (si no, aparecerá como "🔒 Próximamente")
            </label>
            <button type="button" onclick="adminCreateCosmetic()"
                    class="rounded-lg bg-cyan-500 px-4 py-2 text-sm font-bold text-slate-950 hover:bg-cyan-400 transition">
                <i class="fas fa-save mr-1"></i> Guardar Nueva Skin
            </button>
        </div>
    </div>

    {{-- Catálogo Actual --}}
    <div class="rounded-xl border border-slate-800 bg-slate-900/90 overflow-hidden">
        <div class="border-b border-slate-800 px-5 py-3 flex items-center justify-between">
            <h3 class="font-display text-base font-bold uppercase tracking-wider text-white">Catálogo de Skins ({{ $cosmetics->count() }})</h3>
            <span class="text-xs text-slate-400">100% cosméticas · sin ventajas de combate</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-950/80 text-slate-400 uppercase text-[11px]">
                    <tr>
                        <th class="px-4 py-2.5">Código / Nombre</th>
                        <th class="px-4 py-2.5">Categoría</th>
                        <th class="px-4 py-2.5">Rareza</th>
                        <th class="px-4 py-2.5">Precio</th>
                        <th class="px-4 py-2.5">Dueños</th>
                        <th class="px-4 py-2.5">Venta</th>
                        <th class="px-4 py-2.5">Estado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @foreach ($cosmetics as $c)
                        <tr class="hover:bg-slate-800/40">
                            <td class="px-4 py-2.5">
                                <div class="font-semibold text-white">{{ $c->name }}</div>
                                <div class="text-[11px] text-slate-400 font-mono">{{ $c->code }}</div>
                            </td>
                            <td class="px-4 py-2.5 uppercase text-cyan-300">{{ $c->category }}</td>
                            <td class="px-4 py-2.5 text-amber-300 font-semibold">{{ $c->rarity }}</td>
                            <td class="px-4 py-2.5">
                                @if ($c->price_eur)
                                    <span class="text-emerald-300 font-semibold">{{ number_format($c->price_eur, 2) }} €</span>
                                @elseif ($c->price_coins)
                                    <span class="text-amber-300">🪙 {{ $c->price_coins }}</span>
                                @else
                                    <span class="text-slate-400">Gratis</span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-slate-300">{{ $c->user_cosmetics_count ?? 0 }}</td>
                            <td class="px-4 py-2.5">
                                <button type="button"
                                        onclick="adminToggleCosmetic({{ $c->id }}, 'is_purchasable', {{ $c->is_purchasable ? 'false' : 'true' }})"
                                        class="rounded px-2.5 py-1 text-xs font-semibold {{ $c->is_purchasable ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40' : 'bg-amber-500/20 text-amber-300 border border-amber-500/40' }}">
                                    {{ $c->is_purchasable ? 'EN VENTA' : '🔒 PRÓXIMAMENTE' }}
                                </button>
                            </td>
                            <td class="px-4 py-2.5">
                                <button type="button"
                                        onclick="adminToggleCosmetic({{ $c->id }}, 'is_active', {{ $c->is_active ? 'false' : 'true' }})"
                                        class="rounded px-2.5 py-1 text-xs font-semibold {{ $c->is_active ? 'bg-cyan-500/20 text-cyan-300 border border-cyan-500/40' : 'bg-slate-800 text-slate-400 border border-slate-700' }}">
                                    {{ $c->is_active ? 'ACTIVA' : 'OCULTA' }}
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
async function adminCreateCosmetic() {
    const payload = {
        code: document.getElementById('new-cos-code').value.trim(),
        name: document.getElementById('new-cos-name').value.trim(),
        category: document.getElementById('new-cos-category').value,
        rarity: document.getElementById('new-cos-rarity').value,
        price_eur: document.getElementById('new-cos-eur').value || null,
        is_purchasable: document.getElementById('new-cos-purchasable').checked,
        is_active: true,
    };
    const res = await fetch('{{ route('admin.rpg.cosmetics.store') }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
        body: JSON.stringify(payload),
    });
    const data = await res.json();
    alert(data.message || (res.ok ? 'Skin creada.' : 'Error al crear skin.'));
    if (res.ok) location.reload();
}

async function adminToggleCosmetic(id, field, val) {
    const res = await fetch(`{{ url('/admin/rpg/cosmetics') }}/${id}`, {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
        body: JSON.stringify({ [field]: val }),
    });
    const data = await res.json();
    if (res.ok) location.reload();
    else alert(data.message || 'Error al actualizar skin.');
}

async function adminGrantCosmetic() {
    const payload = {
        user_id: Number(document.getElementById('grant-cos-user-id').value),
        rpg_cosmetic_id: Number(document.getElementById('grant-cos-id').value),
        acquired_via: document.getElementById('grant-cos-via').value,
    };
    const res = await fetch('{{ route('admin.rpg.cosmetics.grant') }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
        body: JSON.stringify(payload),
    });
    const data = await res.json();
    alert(data.message || (res.ok ? 'Skin asignada.' : 'Error al asignar skin.'));
    if (res.ok) location.reload();
}
</script>
