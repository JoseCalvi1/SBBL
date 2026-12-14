<!DOCTYPE html>
<html lang="es" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin RPG · SBBL</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        display: ['Oswald', 'sans-serif'],
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                    }
                }
            }
        };
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Oswald:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="min-h-screen bg-[#070b14] text-slate-100 antialiased selection:bg-amber-500 selection:text-slate-950">
    {{-- Topbar --}}
    <header class="sticky top-0 z-30 border-b border-slate-800/90 bg-slate-950/90 backdrop-blur">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3.5 sm:px-6">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-amber-400 to-rose-600 text-slate-950 shadow-lg shadow-amber-500/20">
                    <i class="fas fa-gamepad text-lg"></i>
                </div>
                <div>
                    <h1 class="font-display text-xl sm:text-2xl font-bold uppercase tracking-wider text-white">
                        SBBL RPG <span class="text-amber-400">Admin Console</span>
                    </h1>
                    <p class="text-xs text-slate-400">Control en vivo de rpg.sbbl.es · Caché sincronizada</p>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                <a href="{{ route('rpg.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-amber-500/40 bg-amber-500/10 px-3 py-2 text-xs font-semibold text-amber-300 hover:bg-amber-500/20 transition">
                    <i class="fas fa-gamepad"></i> Ir al RPG
                </a>
                <button type="button" onclick="clearRpgCache()" class="inline-flex items-center gap-2 rounded-lg border border-cyan-500/40 bg-cyan-500/10 px-3 py-2 text-xs font-semibold text-cyan-300 hover:bg-cyan-500/20 transition">
                    <i class="fas fa-broom"></i> Caché
                </button>
                <a href="{{ url('/dashboard') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-xs font-semibold text-slate-200 hover:border-amber-500/60 hover:text-amber-300 transition">
                    <i class="fas fa-arrow-left"></i> Dashboard
                </a>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 space-y-6">
        {{-- KPI Cards --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-xl border border-slate-800 bg-slate-900/90 p-4">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Estado Global</div>
                <div class="mt-1 font-display text-2xl font-bold {{ $stats['rpg_enabled'] ? 'text-emerald-400' : 'text-rose-400' }}" id="kpi-global-status">
                    {{ $stats['rpg_enabled'] ? 'ACTIVO' : 'MANTENIMIENTO' }}
                </div>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-900/90 p-4">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Actos Abiertos</div>
                <div class="mt-1 font-display text-2xl font-bold text-cyan-400">{{ $stats['active_acts_count'] }} / 4</div>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-900/90 p-4">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Bladers Influyentes</div>
                <div class="mt-1 font-display text-2xl font-bold text-amber-400" id="kpi-featured-count">
                    {{ $stats['featured_active'] }} <span class="text-sm font-normal text-slate-400">/ {{ $stats['featured_count'] }}</span>
                </div>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-900/90 p-4">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Perfiles RPG Creados</div>
                <div class="mt-1 font-display text-2xl font-bold text-purple-400">{{ $stats['profiles_count'] }}</div>
            </div>
        </section>

        {{-- Navegación de 4 Pestañas --}}
        <nav class="flex flex-wrap gap-2 border-b border-slate-800 pb-3" role="tablist">
            <button type="button" data-tab-btn="acts" onclick="switchTab('acts')"
                    class="tab-btn inline-flex items-center gap-2 rounded-lg px-4 py-2.5 font-display text-sm uppercase tracking-wider font-semibold transition">
                <i class="fas fa-flag"></i> 1. Actos y Módulos
            </button>
            <button type="button" data-tab-btn="combat" onclick="switchTab('combat')"
                    class="tab-btn inline-flex items-center gap-2 rounded-lg px-4 py-2.5 font-display text-sm uppercase tracking-wider font-semibold transition">
                <i class="fas fa-crosshairs"></i> 2. Combate y Daños
            </button>
            <button type="button" data-tab-btn="economy" onclick="switchTab('economy')"
                    class="tab-btn inline-flex items-center gap-2 rounded-lg px-4 py-2.5 font-display text-sm uppercase tracking-wider font-semibold transition">
                <i class="fas fa-coins"></i> 3. Economía y Captura
            </button>
            <button type="button" data-tab-btn="featured" onclick="switchTab('featured')"
                    class="tab-btn inline-flex items-center gap-2 rounded-lg px-4 py-2.5 font-display text-sm uppercase tracking-wider font-semibold transition">
                <i class="fas fa-users"></i> 4. Bladers Influyentes y Diálogos
            </button>
            <button type="button" data-tab-btn="players" onclick="switchTab('players')"
                    class="tab-btn inline-flex items-center gap-2 rounded-lg px-4 py-2.5 font-display text-sm uppercase tracking-wider font-semibold transition">
                <i class="fas fa-user-shield"></i> 5. Jugadores y Perfiles
            </button>
            <button type="button" data-tab-btn="parts" onclick="switchTab('parts')"
                    class="tab-btn inline-flex items-center gap-2 rounded-lg px-4 py-2.5 font-display text-sm uppercase tracking-wider font-semibold transition">
                <i class="fas fa-cogs"></i> 6. Pool de Piezas y Stats
            </button>
            <button type="button" data-tab-btn="cosmetics" onclick="switchTab('cosmetics')"
                    class="tab-btn inline-flex items-center gap-2 rounded-lg px-4 py-2.5 font-display text-sm uppercase tracking-wider font-semibold transition">
                <i class="fas fa-tshirt"></i> 7. Skins y Cosméticos
            </button>
        </nav>

        {{-- Contenido de Pestañas --}}
        <section id="tab-acts" class="tab-panel">
            @include('rpg.admin.partials.tab-acts')
        </section>

        <section id="tab-combat" class="tab-panel hidden">
            @include('rpg.admin.partials.tab-combat')
        </section>

        <section id="tab-economy" class="tab-panel hidden">
            @include('rpg.admin.partials.tab-economy')
        </section>

        <section id="tab-featured" class="tab-panel hidden">
            @include('rpg.admin.partials.tab-featured')
        </section>

        <section id="tab-players" class="tab-panel hidden">
            @include('rpg.admin.partials.tab-players')
        </section>

        <section id="tab-parts" class="tab-panel hidden">
            @include('rpg.admin.partials.tab-parts')
        </section>

        <section id="tab-cosmetics" class="tab-panel hidden">
            @include('rpg.admin.partials.tab-cosmetics')
        </section>
    </main>

    {{-- Toast de feedback --}}
    <div id="rpg-toast" class="fixed bottom-5 right-5 z-50 hidden max-w-sm rounded-xl border px-4 py-3 text-sm font-semibold shadow-2xl transition"></div>

    <script>
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const ROUTES = {
            updateSettings: @json(route('admin.rpg.settings.update')),
            searchUsers: @json(route('admin.rpg.users.search')),
            storeFeatured: @json(route('admin.rpg.featured.store')),
            featuredBase: @json(url('/admin/rpg/featured-bladers')),
            clearCache: @json(route('admin.rpg.cache.clear')),
            profilesBase: @json(url('/admin/rpg/profiles')),
            partsSync: @json(route('admin.rpg.parts.sync')),
            partsRebalance: @json(route('admin.rpg.parts.rebalance')),
            partsBulk: @json(route('admin.rpg.parts.bulk')),
            partsBase: @json(url('/admin/rpg/parts')),
        };
        const MAP_CATALOG = @json($mapCatalog);
        let featuredBladers = @json($featuredBladers);
        let partsPool = @json($partsPool);
        let originalPartsPool = JSON.parse(JSON.stringify(partsPool));
        const dirtyPartIds = new Set();
        let searchDebounce = null;

        function showToast(message, isError = false) {
            const toast = document.getElementById('rpg-toast');
            toast.textContent = message;
            toast.className = 'fixed bottom-5 right-5 z-50 max-w-sm rounded-xl border px-4 py-3 text-sm font-semibold shadow-2xl ' +
                (isError
                    ? 'border-rose-500/60 bg-rose-950/95 text-rose-200'
                    : 'border-emerald-500/60 bg-emerald-950/95 text-emerald-200');
            toast.classList.remove('hidden');
            clearTimeout(window._toastTimer);
            window._toastTimer = setTimeout(() => toast.classList.add('hidden'), 3500);
        }

        function switchTab(tabKey) {
            document.querySelectorAll('.tab-panel').forEach(el => el.classList.add('hidden'));
            document.getElementById('tab-' + tabKey)?.classList.remove('hidden');

            document.querySelectorAll('.tab-btn').forEach(btn => {
                const active = btn.dataset.tabBtn === tabKey;
                btn.className = 'tab-btn inline-flex items-center gap-2 rounded-lg px-4 py-2.5 font-display text-sm uppercase tracking-wider font-semibold transition ' +
                    (active
                        ? 'bg-amber-500 text-slate-950 shadow-lg shadow-amber-500/20'
                        : 'bg-slate-900 text-slate-300 border border-slate-800 hover:border-slate-600 hover:text-white');
            });

            localStorage.setItem('sbbl_rpg_admin_tab', tabKey);
        }

        function updateProbSum() {
            const inputs = document.querySelectorAll('[data-prob-input="1"]');
            let sum = 0;
            inputs.forEach(i => sum += Number(i.value || 0));
            const badge = document.getElementById('prob-sum-badge');
            if (!badge) return;
            badge.textContent = `Total: ${sum}%`;
            badge.className = 'rounded-full px-2.5 py-0.5 text-xs font-bold border ' + (sum === 100
                ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40'
                : 'bg-amber-500/20 text-amber-300 border-amber-500/40');
        }

        async function saveSettingsForm(event, formId) {
            event.preventDefault();
            const form = document.getElementById(formId);
            const values = {};

            form.querySelectorAll('[data-setting-key]').forEach(el => {
                const key = el.dataset.settingKey;
                if (el.dataset.settingType === 'bool') {
                    values[key] = el.checked ? '1' : '0';
                } else {
                    values[key] = el.value;
                }
            });

            try {
                const res = await fetch(ROUTES.updateSettings, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                    },
                    body: JSON.stringify({ values }),
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Error al guardar.');

                if ('rpg_enabled' in values) {
                    const enabled = values.rpg_enabled === '1';
                    const kpi = document.getElementById('kpi-global-status');
                    kpi.textContent = enabled ? 'ACTIVO' : 'MANTENIMIENTO';
                    kpi.className = 'mt-1 font-display text-2xl font-bold ' + (enabled ? 'text-emerald-400' : 'text-rose-400');
                    const dot = document.getElementById('master-status-dot');
                    if (dot) dot.className = 'inline-flex h-2.5 w-2.5 rounded-full ' + (enabled ? 'bg-emerald-400 animate-pulse' : 'bg-rose-500');
                }

                showToast(data.message || 'Configuración guardada.');
            } catch (err) {
                showToast(err.message || 'Error de conexión.', true);
            }
        }

        // =========================================================================
        // PESTAÑA 4: CRUD BLADERS INFLUYENTES
        // =========================================================================
        const NPC_TYPE_LABELS = {
            dialogue_npc: { text: 'NPC Diálogo', cls: 'bg-sky-500/15 text-sky-300 border-sky-500/40' },
            judge:        { text: 'Juez Oficial', cls: 'bg-amber-500/15 text-amber-300 border-amber-500/40' },
            park_boss:    { text: 'Jefe de Parque', cls: 'bg-rose-500/15 text-rose-300 border-rose-500/40' },
            tournament_ace: { text: 'As de Torneo', cls: 'bg-purple-500/15 text-purple-300 border-purple-500/40' },
        };

        function escapeHtml(str) {
            return String(str ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;' }[m]));
        }

        function renderFeaturedTable() {
            const tbody = document.getElementById('featured-bladers-tbody');
            const activeCount = featuredBladers.filter(b => b.is_active).length;
            const kpi = document.getElementById('kpi-featured-count');
            if (kpi) kpi.innerHTML = `${activeCount} <span class="text-sm font-normal text-slate-400">/ ${featuredBladers.length}</span>`;

            if (!featuredBladers.length) {
                tbody.innerHTML = `<tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">No hay bladers influyentes registrados todavía.</td></tr>`;
                return;
            }

            tbody.innerHTML = featuredBladers.map(b => {
                const badge = NPC_TYPE_LABELS[b.npc_type] || NPC_TYPE_LABELS.dialogue_npc;
                const mapInfo = MAP_CATALOG.find(m => m.id === b.map_id);
                const deckHtml = (b.custom_deck || []).map(d =>
                    `<span class="inline-block rounded bg-slate-800 px-2 py-0.5 text-xs text-slate-200 mr-1 mb-1">${escapeHtml(d.blade)} ${escapeHtml(d.ratchet || '')} ${escapeHtml(d.bit || '')}</span>`
                ).join('') || '<span class="text-xs text-slate-500">Sin combo</span>';

                const linked = b.user
                    ? `<span class="ml-1.5 rounded bg-cyan-500/15 px-1.5 py-0.5 text-[10px] font-bold text-cyan-300">SBBL #${b.user.id} (${escapeHtml(b.user.name)})</span>`
                    : '';

                return `
                    <tr class="hover:bg-slate-800/40 transition">
                        <td class="px-4 py-3">
                            <div class="font-bold text-white">${escapeHtml(b.display_name)} ${linked}</div>
                            <div class="text-xs text-slate-400">${escapeHtml(b.title_role)}</div>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold ${badge.cls}">${badge.text}</span>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <div class="font-semibold text-slate-200">${escapeHtml(mapInfo ? mapInfo.label : b.map_id)}</div>
                            <div class="text-slate-400">Acto ${b.act_number} · (${b.pos_x}, ${b.pos_y})</div>
                        </td>
                        <td class="px-4 py-3 max-w-xs">${deckHtml}</td>
                        <td class="px-4 py-3 text-center font-bold text-amber-400">${b.reward_coins ?? 0}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-bold ${b.is_active ? 'bg-emerald-500/20 text-emerald-300' : 'bg-slate-700 text-slate-400'}">
                                ${b.is_active ? 'Activo' : 'Oculto'}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                            <button type="button" onclick="openFeaturedModal(${b.id})" class="rounded-md bg-slate-800 px-2.5 py-1.5 text-xs font-semibold text-cyan-300 hover:bg-slate-700">
                                <i class="fas fa-edit"></i> Editar
                            </button>
                            <button type="button" onclick="deleteFeaturedBlader(${b.id})" class="rounded-md bg-rose-950/70 px-2.5 py-1.5 text-xs font-semibold text-rose-300 hover:bg-rose-900">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        function openFeaturedModal(bladerId) {
            const blader = bladerId ? featuredBladers.find(x => x.id === bladerId) : null;
            document.getElementById('featured-modal-title').textContent = blader ? 'Editar Blader Influyente' : 'Nuevo Blader Influyente';
            document.getElementById('fb-id').value = blader ? blader.id : '';
            document.getElementById('fb-display-name').value = blader ? blader.display_name : '';
            document.getElementById('fb-title-role').value = blader ? blader.title_role : '';
            document.getElementById('fb-npc-type').value = blader ? blader.npc_type : 'dialogue_npc';
            document.getElementById('fb-map-id').value = blader ? blader.map_id : 'jerez_plaza';
            document.getElementById('fb-act-number').value = blader ? blader.act_number : 1;
            document.getElementById('fb-pos-x').value = blader ? blader.pos_x : 10;
            document.getElementById('fb-pos-y').value = blader ? blader.pos_y : 10;
            document.getElementById('fb-reward-coins').value = blader ? (blader.reward_coins ?? 0) : 100;
            document.getElementById('fb-avatar-seed').value = blader ? (blader.avatar_seed ?? '') : '';
            document.getElementById('fb-story-role-key').value = blader ? (blader.story_role_key ?? '') : '';
            const av = (blader && blader.avatar_config) ? blader.avatar_config : null;
            document.getElementById('fb-av-skin').value = av?.skin || '';
            document.getElementById('fb-av-hair-style').value = av?.hairStyle || 'spiky';
            document.getElementById('fb-av-hair-color').value = av?.hairColor || '#1f2937';
            document.getElementById('fb-av-outfit-style').value = av?.outfitStyle || 'street';
            document.getElementById('fb-av-outfit-color').value = av?.outfitColor || '#06b6d4';
            document.getElementById('fb-av-accessory').value = av?.accessory || 'none';
            document.getElementById('fb-dialogue-win').value = blader ? (blader.dialogue_win ?? '') : '';
            document.getElementById('fb-dialogue-lose').value = blader ? (blader.dialogue_lose ?? '') : '';
            document.getElementById('fb-is-active').checked = blader ? Boolean(blader.is_active) : true;

            // Usuario vinculado
            document.getElementById('fb-user-search').value = '';
            document.getElementById('fb-user-results').classList.add('hidden');
            if (blader && blader.user) {
                setLinkedUser(blader.user.id, blader.user.name, blader.user.profile?.region?.name || 'SBBL');
            } else {
                clearLinkedUser();
            }

            // Líneas de diálogo
            const linesList = document.getElementById('fb-dialogue-intro-list');
            linesList.innerHTML = '';
            const introLines = (blader && Array.isArray(blader.dialogue_intro) && blader.dialogue_intro.length)
                ? blader.dialogue_intro
                : [''];
            introLines.forEach(line => addDialogueLine(line));

            // Deck
            const deckList = document.getElementById('fb-deck-list');
            deckList.innerHTML = '';
            const deck = (blader && Array.isArray(blader.custom_deck) && blader.custom_deck.length)
                ? blader.custom_deck
                : [{ blade: '', ratchet: '', bit: '' }];
            deck.forEach(slot => addDeckSlot(slot));

            const modal = document.getElementById('featured-modal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeFeaturedModal() {
            const modal = document.getElementById('featured-modal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function syncActFromMap() {
            const sel = document.getElementById('fb-map-id');
            const opt = sel.options[sel.selectedIndex];
            if (opt && opt.dataset.act) {
                document.getElementById('fb-act-number').value = opt.dataset.act;
            }
        }

        function addDialogueLine(text = '') {
            const container = document.getElementById('fb-dialogue-intro-list');
            const row = document.createElement('div');
            row.className = 'flex items-center gap-2';
            row.innerHTML = `
                <input type="text" class="fb-intro-line w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white focus:border-amber-500 focus:outline-none"
                       placeholder="Línea de diálogo..." value="${escapeHtml(text)}">
                <button type="button" onclick="this.parentElement.remove()" class="rounded-lg border border-slate-700 px-2.5 py-2 text-xs text-rose-400 hover:bg-rose-950/60">&times;</button>
            `;
            container.appendChild(row);
        }

        function addDeckSlot(slot = { blade: '', ratchet: '', bit: '' }) {
            const container = document.getElementById('fb-deck-list');
            if (container.children.length >= 3) {
                showToast('Máximo 3 Beys por deck.', true);
                return;
            }
            const row = document.createElement('div');
            row.className = 'fb-deck-row grid grid-cols-1 sm:grid-cols-10 gap-2 items-center';
            row.innerHTML = `
                <input type="text" list="sbbl-blades-list" placeholder="Blade" value="${escapeHtml(slot.blade || '')}"
                       class="fb-deck-blade sm:col-span-4 rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
                <input type="text" list="sbbl-ratchets-list" placeholder="Ratchet" value="${escapeHtml(slot.ratchet || '')}"
                       class="fb-deck-ratchet sm:col-span-2 rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
                <input type="text" list="sbbl-bits-list" placeholder="Bit" value="${escapeHtml(slot.bit || '')}"
                       class="fb-deck-bit sm:col-span-3 rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
                <button type="button" onclick="this.parentElement.remove()" class="sm:col-span-1 rounded-lg border border-slate-700 px-2.5 py-2 text-xs text-rose-400 hover:bg-rose-950/60">&times;</button>
            `;
            container.appendChild(row);
        }

        function searchRealUsers(q) {
            clearTimeout(searchDebounce);
            const box = document.getElementById('fb-user-results');
            if (!q || q.trim().length < 2) {
                box.classList.add('hidden');
                return;
            }
            searchDebounce = setTimeout(async () => {
                try {
                    const res = await fetch(`${ROUTES.searchUsers}?q=${encodeURIComponent(q.trim())}`, {
                        headers: { 'Accept': 'application/json' }
                    });
                    const users = await res.json();
                    if (!users.length) {
                        box.innerHTML = `<div class="px-3 py-2 text-xs text-slate-400">Sin resultados.</div>`;
                    } else {
                        box.innerHTML = users.map(u => `
                            <button type="button" onclick="selectRealUser(${u.id}, '${escapeHtml(u.name).replace(/'/g, "\\'")}', '${escapeHtml(u.region_name).replace(/'/g, "\\'")}')"
                                    class="flex w-full items-center justify-between px-3 py-2 text-left text-xs hover:bg-slate-800">
                                <span class="font-semibold text-white">${escapeHtml(u.name)} <span class="text-slate-400">#${u.id}</span></span>
                                <span class="text-cyan-300">${escapeHtml(u.region_name)} · ${u.points_x3} pts</span>
                            </button>
                        `).join('');
                    }
                    box.classList.remove('hidden');
                } catch (e) {
                    box.classList.add('hidden');
                }
            }, 250);
        }

        function selectRealUser(id, name, region) {
            setLinkedUser(id, name, region);
            if (!document.getElementById('fb-display-name').value.trim()) {
                document.getElementById('fb-display-name').value = name;
            }
            document.getElementById('fb-user-results').classList.add('hidden');
            document.getElementById('fb-user-search').value = '';
        }

        function setLinkedUser(id, name, region) {
            document.getElementById('fb-user-id').value = id;
            document.getElementById('fb-linked-user-text').textContent = `Vinculado a: ${name} (#${id}) · ${region}`;
            document.getElementById('fb-linked-user-chip').classList.remove('hidden');
        }

        function clearLinkedUser() {
            document.getElementById('fb-user-id').value = '';
            document.getElementById('fb-linked-user-chip').classList.add('hidden');
        }

        async function submitFeaturedBlader(event) {
            event.preventDefault();
            const id = document.getElementById('fb-id').value;
            const userIdVal = document.getElementById('fb-user-id').value;

            const dialogueIntro = Array.from(document.querySelectorAll('.fb-intro-line'))
                .map(i => i.value.trim())
                .filter(Boolean);

            const customDeck = Array.from(document.querySelectorAll('.fb-deck-row'))
                .map(row => ({
                    blade: row.querySelector('.fb-deck-blade').value.trim(),
                    ratchet: row.querySelector('.fb-deck-ratchet').value.trim(),
                    bit: row.querySelector('.fb-deck-bit').value.trim(),
                }))
                .filter(s => s.blade !== '');

            const avSkin = document.getElementById('fb-av-skin').value;
            const avatarConfig = avSkin ? {
                skin: avSkin,
                hairStyle: document.getElementById('fb-av-hair-style').value,
                hairColor: document.getElementById('fb-av-hair-color').value,
                outfitStyle: document.getElementById('fb-av-outfit-style').value,
                outfitColor: document.getElementById('fb-av-outfit-color').value,
                accessory: document.getElementById('fb-av-accessory').value,
            } : null;

            const payload = {
                user_id: userIdVal ? Number(userIdVal) : null,
                display_name: document.getElementById('fb-display-name').value.trim(),
                title_role: document.getElementById('fb-title-role').value.trim(),
                npc_type: document.getElementById('fb-npc-type').value,
                story_role_key: document.getElementById('fb-story-role-key').value || null,
                map_id: document.getElementById('fb-map-id').value,
                act_number: Number(document.getElementById('fb-act-number').value),
                pos_x: Number(document.getElementById('fb-pos-x').value),
                pos_y: Number(document.getElementById('fb-pos-y').value),
                reward_coins: Number(document.getElementById('fb-reward-coins').value || 0),
                avatar_seed: document.getElementById('fb-avatar-seed').value.trim() || null,
                avatar_config: avatarConfig,
                dialogue_intro: dialogueIntro,
                dialogue_win: document.getElementById('fb-dialogue-win').value.trim() || null,
                dialogue_lose: document.getElementById('fb-dialogue-lose').value.trim() || null,
                custom_deck: customDeck,
                is_active: document.getElementById('fb-is-active').checked,
            };

            const url = id ? `${ROUTES.featuredBase}/${id}` : ROUTES.storeFeatured;
            const method = id ? 'PUT' : 'POST';

            try {
                const res = await fetch(url, {
                    method,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                    },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Error al guardar blader.');

                if (id) {
                    const idx = featuredBladers.findIndex(b => b.id === Number(id));
                    if (idx !== -1) featuredBladers[idx] = data.blader;
                } else {
                    featuredBladers.push(data.blader);
                }

                renderFeaturedTable();
                closeFeaturedModal();
                showToast(data.message || 'Blader guardado.');
            } catch (err) {
                showToast(err.message || 'Error de validación.', true);
            }
        }

        async function deleteFeaturedBlader(id) {
            if (!confirm('¿Eliminar este Blader Influyente del mapa?')) return;
            try {
                const res = await fetch(`${ROUTES.featuredBase}/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                    },
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'No se pudo eliminar.');

                featuredBladers = featuredBladers.filter(b => b.id !== id);
                renderFeaturedTable();
                showToast(data.message || 'Blader eliminado.');
            } catch (err) {
                showToast(err.message || 'Error al eliminar.', true);
            }
        }

        async function clearRpgCache() {
            try {
                const res = await fetch(ROUTES.clearCache, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                });
                const data = await res.json();
                showToast(data.message || 'Caché limpiada.');
            } catch (err) {
                showToast('Error al limpiar la caché.', true);
            }
        }

        async function savePlayerProfile(profileId) {
            const payload = {
                map_id: document.getElementById('pl-map-' + profileId).value,
                seals: Number(document.getElementById('pl-seals-' + profileId).value || 0),
                xp_total: Number(document.getElementById('pl-xp-' + profileId).value || 0),
                coins: Number(document.getElementById('pl-coins-' + profileId).value || 0),
                scrap: Number(document.getElementById('pl-scrap-' + profileId).value || 0),
                kits: Number(document.getElementById('pl-kits-' + profileId).value || 0),
                contract_standard: Number(document.getElementById('pl-cstd-' + profileId).value || 0),
                contract_pro: Number(document.getElementById('pl-cpro-' + profileId).value || 0),
                contract_master: Number(document.getElementById('pl-cmas-' + profileId).value || 0),
            };
            try {
                const res = await fetch(`${ROUTES.profilesBase}/${profileId}`, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Error al actualizar perfil.');
                showToast(data.message || 'Perfil actualizado.');
            } catch (err) {
                showToast(err.message || 'Error de validación.', true);
            }
        }

        // =========================================================================
        // PESTAÑA 6: POOL DE PIEZAS Y STATS (ATK / DEF / STA / SPD)
        // =========================================================================
        function renderPartsPoolTable() {
            const tbody = document.getElementById('parts-pool-tbody');
            const counter = document.getElementById('parts-pool-counter');
            if (!tbody) return;

            const q = (document.getElementById('parts-filter-search')?.value || '').trim().toLowerCase();
            const cat = document.getElementById('parts-filter-cat')?.value || 'all';
            const en = document.getElementById('parts-filter-enabled')?.value || 'all';

            const filtered = partsPool.filter(p => {
                if (cat !== 'all' && p.part_category !== cat) return false;
                if (en === '1' && !p.is_enabled) return false;
                if (en === '0' && p.is_enabled) return false;
                if (q && !p.part_code.toLowerCase().includes(q)) return false;
                return true;
            });

            if (counter) {
                const activeTotal = partsPool.filter(p => p.is_enabled).length;
                counter.textContent = `Mostrando ${filtered.length} de ${partsPool.length} piezas (${activeTotal} activas en el juego)`;
            }

            const slice = filtered.slice(0, 120);
            tbody.innerHTML = slice.map(p => {
                const isDirty = dirtyPartIds.has(p.id);
                return `
                <tr id="pt-row-${p.id}" class="hover:bg-slate-800/40 ${p.is_enabled ? '' : 'opacity-60'} ${isDirty ? 'bg-amber-950/25 ring-1 ring-inset ring-amber-500/40' : ''}">
                    <td class="px-3 py-2 text-center">
                        <input type="checkbox" id="pt-en-${p.id}" ${p.is_enabled ? 'checked' : ''} onchange="markPartDirty(${p.id}, 'is_enabled', this.checked)" class="h-4 w-4 accent-emerald-500 cursor-pointer">
                    </td>
                    <td class="px-3 py-2">
                        <div class="flex items-center gap-1.5">
                            <span class="font-bold text-white">${escapeHtml(p.part_code)}</span>
                            ${isDirty ? '<span class="rounded bg-amber-500/20 px-1.5 py-0.5 text-[9px] font-bold uppercase text-amber-300">Editado</span>' : ''}
                        </div>
                        <div class="text-[10px] uppercase text-cyan-400">${escapeHtml(p.part_category)}</div>
                    </td>
                    <td class="px-3 py-2">
                        <select id="pt-type-${p.id}" onchange="markPartDirty(${p.id}, 'part_type', this.value)" class="rounded border border-slate-700 bg-slate-950 px-2 py-1 text-xs text-white">
                            ${['attack','defense','stamina','balance'].map(t => `<option value="${t}" ${p.part_type === t ? 'selected' : ''}>${t.toUpperCase()}</option>`).join('')}
                        </select>
                    </td>
                    <td class="px-2 py-2 text-center"><input type="number" id="pt-atk-${p.id}" min="1" max="99" value="${p.atk}" oninput="markPartDirty(${p.id}, 'atk', Number(this.value || 10))" class="w-14 rounded border border-slate-700 bg-slate-950 px-1 py-1 text-center font-bold text-rose-300"></td>
                    <td class="px-2 py-2 text-center"><input type="number" id="pt-def-${p.id}" min="1" max="99" value="${p.def}" oninput="markPartDirty(${p.id}, 'def', Number(this.value || 10))" class="w-14 rounded border border-slate-700 bg-slate-950 px-1 py-1 text-center font-bold text-cyan-300"></td>
                    <td class="px-2 py-2 text-center"><input type="number" id="pt-sta-${p.id}" min="1" max="99" value="${p.sta}" oninput="markPartDirty(${p.id}, 'sta', Number(this.value || 10))" class="w-14 rounded border border-slate-700 bg-slate-950 px-1 py-1 text-center font-bold text-amber-300"></td>
                    <td class="px-2 py-2 text-center"><input type="number" id="pt-spd-${p.id}" min="1" max="99" value="${p.spd}" oninput="markPartDirty(${p.id}, 'spd', Number(this.value || 10))" class="w-14 rounded border border-slate-700 bg-slate-950 px-1 py-1 text-center font-bold text-emerald-300"></td>
                    <td class="px-3 py-2">
                        <select id="pt-rar-${p.id}" onchange="markPartDirty(${p.id}, 'rarity', this.value)" class="rounded border border-slate-700 bg-slate-950 px-2 py-1 text-xs text-white">
                            ${['silver','gold','epic','legendary','xtreme'].map(r => `<option value="${r}" ${p.rarity === r ? 'selected' : ''}>${r.toUpperCase()}</option>`).join('')}
                        </select>
                    </td>
                    <td class="px-2 py-2 text-center">
                        <input type="number" id="pt-pts-${p.id}" min="1" max="100" value="${p.point_cost ?? 10}" oninput="markPartDirty(${p.id}, 'point_cost', Number(this.value || 10))" class="w-16 rounded border border-purple-700/70 bg-slate-950 px-1 py-1 text-center font-bold text-purple-300">
                    </td>
                    <td class="px-3 py-2 text-center">
                        <input type="number" id="pt-prc-${p.id}" min="10" max="50000" placeholder="Auto" value="${p.shop_price ?? ''}" oninput="markPartDirty(${p.id}, 'shop_price', this.value.trim() !== '' ? Number(this.value) : null)" class="w-20 rounded border border-slate-700 bg-slate-950 px-1.5 py-1 text-center text-amber-300">
                    </td>
                    <td class="px-3 py-2 text-right">
                        <button type="button" onclick="savePartConfig(${p.id})" class="rounded-md bg-cyan-500 px-2.5 py-1 text-xs font-bold text-slate-950 hover:bg-cyan-400">
                            Guardar
                        </button>
                    </td>
                </tr>`;
            }).join('') || '<tr><td colspan="11" class="px-4 py-8 text-center text-slate-500">Sin piezas que coincidan con el filtro.</td></tr>';
            updatePartsBulkUI();
        }

        function markPartDirty(partId, field, value) {
            const p = partsPool.find(x => x.id === partId);
            if (!p) return;
            p[field] = value;
            dirtyPartIds.add(partId);
            const row = document.getElementById('pt-row-' + partId);
            if (row) {
                row.classList.add('bg-amber-950/25', 'ring-1', 'ring-inset', 'ring-amber-500/40');
                if (field === 'is_enabled') {
                    row.classList.toggle('opacity-60', !value);
                }
            }
            updatePartsBulkUI();
        }

        function updatePartsBulkUI() {
            const count = dirtyPartIds.size;
            const badge = document.getElementById('parts-dirty-badge');
            const saveBtn = document.getElementById('btn-parts-save-bulk');
            const discBtn = document.getElementById('btn-parts-discard-bulk');
            if (badge) {
                badge.textContent = `${count} cambio(s) sin guardar`;
                badge.classList.toggle('hidden', count === 0);
            }
            if (discBtn) {
                discBtn.classList.toggle('hidden', count === 0);
            }
            if (saveBtn) {
                saveBtn.disabled = count === 0;
                saveBtn.innerHTML = `<i class="fas fa-save"></i> Guardar Cambios en Lote (${count})`;
                saveBtn.className = count > 0
                    ? 'inline-flex items-center gap-2 rounded-lg bg-emerald-500 px-4 py-2 font-display text-xs font-bold uppercase tracking-wider text-slate-950 hover:bg-emerald-400 transition shadow-lg shadow-emerald-500/20'
                    : 'inline-flex items-center gap-2 rounded-lg bg-emerald-500/40 px-4 py-2 font-display text-xs font-bold uppercase tracking-wider text-slate-950 opacity-50 cursor-not-allowed transition';
            }
        }

        function discardPartsBulkChanges() {
            if (dirtyPartIds.size === 0) return;
            partsPool = JSON.parse(JSON.stringify(originalPartsPool));
            dirtyPartIds.clear();
            renderPartsPoolTable();
            showToast('Cambios pendientes descartados.');
        }

        async function savePartsBulk() {
            if (dirtyPartIds.size === 0) return;
            const btn = document.getElementById('btn-parts-save-bulk');
            if (btn) btn.disabled = true;

            const payloadParts = partsPool
                .filter(p => dirtyPartIds.has(p.id))
                .map(p => ({
                    id: p.id,
                    is_enabled: Boolean(p.is_enabled),
                    part_type: p.part_type,
                    atk: Number(p.atk || 10),
                    def: Number(p.def || 10),
                    sta: Number(p.sta || 10),
                    spd: Number(p.spd || 10),
                    rarity: p.rarity,
                    point_cost: Number(p.point_cost ?? 10),
                    shop_price: (p.shop_price !== null && p.shop_price !== '' && p.shop_price !== undefined) ? Number(p.shop_price) : null,
                }));

            try {
                const res = await fetch(ROUTES.partsBulk, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                    body: JSON.stringify({ parts: payloadParts }),
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Error al guardar cambios en lote.');
                partsPool = data.parts || partsPool;
                originalPartsPool = JSON.parse(JSON.stringify(partsPool));
                dirtyPartIds.clear();
                renderPartsPoolTable();
                showToast(data.message || 'Piezas actualizadas en lote.');
            } catch (err) {
                showToast(err.message, true);
                updatePartsBulkUI();
            }
        }

        async function syncOfficialParts() {
            try {
                const res = await fetch(ROUTES.partsSync, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Error al sincronizar.');
                partsPool = data.parts || partsPool;
                originalPartsPool = JSON.parse(JSON.stringify(partsPool));
                dirtyPartIds.clear();
                renderPartsPoolTable();
                showToast(data.message || 'Piezas sincronizadas.');
            } catch (err) {
                showToast(err.message, true);
            }
        }

        async function rebalanceAllParts() {
            if (!confirm('¿Recalcular ATK, DEF, STA, SPD, rareza y puntos Draft de todas las piezas según su tier competitivo?')) return;
            try {
                const res = await fetch(ROUTES.partsRebalance, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Error al rebalancear.');
                partsPool = data.parts || partsPool;
                originalPartsPool = JSON.parse(JSON.stringify(partsPool));
                dirtyPartIds.clear();
                renderPartsPoolTable();
                showToast(data.message || 'Piezas rebalanceadas.');
            } catch (err) {
                showToast(err.message, true);
            }
        }

        async function savePartConfig(partId) {
            const rawPrice = document.getElementById('pt-prc-' + partId).value.trim();
            const payload = {
                is_enabled: document.getElementById('pt-en-' + partId).checked,
                part_type: document.getElementById('pt-type-' + partId).value,
                atk: Number(document.getElementById('pt-atk-' + partId).value || 10),
                def: Number(document.getElementById('pt-def-' + partId).value || 10),
                sta: Number(document.getElementById('pt-sta-' + partId).value || 10),
                spd: Number(document.getElementById('pt-spd-' + partId).value || 10),
                rarity: document.getElementById('pt-rar-' + partId).value,
                point_cost: Number(document.getElementById('pt-pts-' + partId)?.value || 10),
                shop_price: rawPrice !== '' ? Number(rawPrice) : null,
            };

            try {
                const res = await fetch(`${ROUTES.partsBase}/${partId}`, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Error al guardar pieza.');
                const idx = partsPool.findIndex(x => x.id === partId);
                if (idx !== -1 && data.part) {
                    partsPool[idx] = data.part;
                    const oIdx = originalPartsPool.findIndex(x => x.id === partId);
                    if (oIdx !== -1) originalPartsPool[oIdx] = JSON.parse(JSON.stringify(data.part));
                }
                dirtyPartIds.delete(partId);
                renderPartsPoolTable();
                showToast(data.message || 'Pieza actualizada.');
            } catch (err) {
                showToast(err.message, true);
            }
        }

        // Inicialización
        document.addEventListener('DOMContentLoaded', () => {
            const savedTab = localStorage.getItem('sbbl_rpg_admin_tab') || 'acts';
            switchTab(['acts', 'combat', 'economy', 'featured', 'players', 'parts'].includes(savedTab) ? savedTab : 'acts');
            updateProbSum();
            renderFeaturedTable();
            renderPartsPoolTable();
        });
    </script>
</body>
</html>
