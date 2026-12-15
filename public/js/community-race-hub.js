(function () {
    let crState = {
        data: null,
        selectedCycle: '',
        subTab: 'squads', // 'squads' | 'standings' | 'history'
        chatOpen: false,
        chatSquadId: null,
        chatInterval: null,
        countdownInterval: null
    };

    const COLOR_STYLES = {
        cyan:    { border: 'border-cyan-500/50',    bg: 'from-cyan-950/70 to-gray-900',    text: 'text-cyan-400',    badge: 'bg-cyan-900/60 text-cyan-300 border-cyan-500/40',       bar: 'bg-cyan-400' },
        amber:   { border: 'border-amber-500/50',   bg: 'from-amber-950/70 to-gray-900',   text: 'text-amber-400',   badge: 'bg-amber-900/60 text-amber-300 border-amber-500/40',    bar: 'bg-amber-400' },
        emerald: { border: 'border-emerald-500/50', bg: 'from-emerald-950/70 to-gray-900', text: 'text-emerald-400', badge: 'bg-emerald-900/60 text-emerald-300 border-emerald-500/40', bar: 'bg-emerald-400' },
        purple:  { border: 'border-purple-500/50',  bg: 'from-purple-950/70 to-gray-900',  text: 'text-purple-400',  badge: 'bg-purple-900/60 text-purple-300 border-purple-500/40', bar: 'bg-purple-400' },
        rose:    { border: 'border-rose-500/50',    bg: 'from-rose-950/70 to-gray-900',    text: 'text-rose-400',    badge: 'bg-rose-900/60 text-rose-300 border-rose-500/40',       bar: 'bg-rose-400' },
        indigo:  { border: 'border-indigo-500/50',  bg: 'from-indigo-950/70 to-gray-900',  text: 'text-indigo-400',  badge: 'bg-indigo-900/60 text-indigo-300 border-indigo-500/40', bar: 'bg-indigo-400' },
        orange:  { border: 'border-orange-500/50',  bg: 'from-orange-950/70 to-gray-900',  text: 'text-orange-400',  badge: 'bg-orange-900/60 text-orange-300 border-orange-500/40', bar: 'bg-orange-400' },
        teal:    { border: 'border-teal-500/50',    bg: 'from-teal-950/70 to-gray-900',    text: 'text-teal-400',    badge: 'bg-teal-900/60 text-teal-300 border-teal-500/40',       bar: 'bg-teal-400' }
    };

    function getTheme(token) {
        return COLOR_STYLES[token] || COLOR_STYLES.cyan;
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function stopCountdown() {
        if (crState.countdownInterval) {
            clearInterval(crState.countdownInterval);
            crState.countdownInterval = null;
        }
    }

    function startCountdowns(targetTimestampMs) {
        stopCountdown();
        if (!targetTimestampMs) return;

        const update = () => {
            const diff = targetTimestampMs - Date.now();
            if (diff <= 0) {
                stopCountdown();
                window.cargarCommunityRace(crState.selectedCycle);
                return;
            }
            const d = Math.floor(diff / 86400000);
            const h = Math.floor((diff % 86400000) / 3600000);
            const m = Math.floor((diff % 3600000) / 60000);
            const s = Math.floor((diff % 60000) / 1000);

            const pad = (n) => String(n).padStart(2, '0');
            document.querySelectorAll('[data-cr-days]').forEach(el => el.textContent = pad(d));
            document.querySelectorAll('[data-cr-hours]').forEach(el => el.textContent = pad(h));
            document.querySelectorAll('[data-cr-mins]').forEach(el => el.textContent = pad(m));
            document.querySelectorAll('[data-cr-secs]').forEach(el => el.textContent = pad(s));
            document.querySelectorAll('[data-cr-compact]').forEach(el => el.textContent = `${d}d ${pad(h)}h ${pad(m)}m ${pad(s)}s`);
        };

        update();
        crState.countdownInterval = setInterval(update, 1000);
    }

    window.abrirCommunityRaceDesdeArena = function () {
        const rankingBtn = document.querySelector('#nav-container button[data-target="ranking"]');
        if (typeof window.switchView === 'function') {
            window.switchView('ranking', rankingBtn);
        }
        if (typeof window.switchRankTab === 'function') {
            window.switchRankTab('alianzas');
        }
    };

    window.cargarCommunityRace = async function (cycleCode = '') {
        crState.selectedCycle = cycleCode || '';
        const contenedor = document.getElementById('lista-ranking-alianzas');
        if (contenedor && !crState.data) {
            contenedor.innerHTML = '<div class="text-center mt-10"><i class="fas fa-circle-notch fa-spin text-cyan-400 text-3xl mb-3"></i><p class="text-gray-500 text-xs font-bold tracking-widest uppercase">CARGANDO COMMUNITY RACE...</p></div>';
        }

        try {
            const url = crState.selectedCycle
                ? `/api/community-race?cycle=${encodeURIComponent(crState.selectedCycle)}`
                : '/api/community-race';
            const res = await fetch(url);
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();
            crState.data = data;

            renderArenaBanner(data);
            renderAlianzasTab(data);

            if (data.launch && !data.launch.is_active && data.launch.next_start_timestamp) {
                startCountdowns(data.launch.next_start_timestamp);
            } else {
                stopCountdown();
            }
        } catch (err) {
            console.error('Error Community Race:', err);
            if (contenedor) {
                contenedor.innerHTML = '<p class="text-center text-red-400 text-xs py-6">No se pudo cargar Community Race.</p>';
            }
        }
    };

    function renderArenaBanner(data) {
        const banner = document.getElementById('hub-community-race-banner');
        if (!banner || !data || !data.launch) return;

        if (!data.launch.is_active) {
            banner.innerHTML = `
                <button type="button" onclick="abrirCommunityRaceDesdeArena()" class="w-full text-left bg-gradient-to-r from-cyan-950/90 via-gray-900 to-purple-950/80 border border-cyan-500/40 rounded-xl p-3 shadow-lg active:scale-[0.99] transition-all">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-9 h-9 rounded-lg bg-cyan-500/15 border border-cyan-400/40 flex items-center justify-center shrink-0">
                                <i class="fas fa-flag-checkered text-cyan-400 text-sm"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-[9px] font-black uppercase tracking-widest text-cyan-300">PRÓXIMAMENTE</span>
                                    <span class="text-[9px] bg-purple-900/70 text-purple-200 border border-purple-500/40 px-1.5 py-0.5 rounded font-bold">ENE–MAY</span>
                                </div>
                                <p class="text-white font-black text-xs font-mono truncate">COMMUNITY RACE · RUTA DE ALIANZAS</p>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="block text-[9px] text-gray-400 uppercase font-bold">ARRANQUE EN</span>
                            <span data-cr-compact class="text-xs font-mono font-black text-cyan-300">--d --h --m</span>
                        </div>
                    </div>
                </button>
            `;
            return;
        }

        const mySquad = data.my_squad;
        const mem = data.my_membership;

        if (mySquad) {
            const theme = getTheme(mySquad.color_token);
            const eligibleBadge = mem && mem.is_eligible
                ? '<span class="text-[9px] bg-emerald-900/70 text-emerald-300 border border-emerald-500/40 px-1.5 py-0.5 rounded font-bold"><i class="fas fa-check mr-0.5"></i>VALIDADO</span>'
                : '<span class="text-[9px] bg-amber-900/70 text-amber-300 border border-amber-500/40 px-1.5 py-0.5 rounded font-bold"><i class="fas fa-lock mr-0.5"></i>JUEGA 1 TORNEO</span>';

            banner.innerHTML = `
                <button type="button" onclick="abrirCommunityRaceDesdeArena()" class="w-full text-left bg-gradient-to-r ${theme.bg} border ${theme.border} rounded-xl p-3 shadow-lg active:scale-[0.99] transition-all">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-9 h-9 rounded-lg bg-black/50 border ${theme.border} flex items-center justify-center shrink-0">
                                <i class="${escapeHtml(mySquad.icon)} ${theme.text} text-sm"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="text-[9px] font-black uppercase tracking-widest ${theme.text}">TU ALIANZA · #${mySquad.rank}</span>
                                    ${eligibleBadge}
                                </div>
                                <p class="text-white font-black text-xs font-mono truncate">${escapeHtml(mySquad.name)}</p>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="block text-[9px] text-gray-400 uppercase font-bold">BOLSA</span>
                            <span class="text-sm font-mono font-black text-white">${mySquad.effective_points} <span class="text-[10px] ${theme.text}">PTS</span></span>
                        </div>
                    </div>
                </button>
            `;
        } else {
            const subMsg = data.is_pending_draft
                ? 'Estás inscrito este mes: entrarás en un escuadrón en la próxima oleada automática.'
                : 'Inscríbete a tu primer torneo ranking del mes para entrar automáticamente en un escuadrón.';
            banner.innerHTML = `
                <button type="button" onclick="abrirCommunityRaceDesdeArena()" class="w-full text-left bg-gradient-to-r from-cyan-950/70 to-gray-900 border border-cyan-500/40 rounded-xl p-3 shadow-lg active:scale-[0.99] transition-all">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-9 h-9 rounded-lg bg-cyan-500/15 border border-cyan-400/40 flex items-center justify-center shrink-0">
                                <i class="fas fa-users text-cyan-400 text-sm"></i>
                            </div>
                            <div class="min-w-0">
                                <span class="text-[9px] font-black uppercase tracking-widest text-cyan-300">COMMUNITY RACE ACTIVA</span>
                                <p class="text-gray-200 text-[11px] leading-tight mt-0.5">${subMsg}</p>
                            </div>
                        </div>
                        <i class="fas fa-chevron-right text-cyan-400 text-xs shrink-0"></i>
                    </div>
                </button>
            `;
        }
    }

    function renderAlianzasTab(data) {
        const contenedor = document.getElementById('lista-ranking-alianzas');
        if (!contenedor || !data) return;

        // MODO PRE-LANZAMIENTO (CONTADOR REGRESIVO)
        if (!data.launch.is_active) {
            contenedor.innerHTML = `
                <div class="bg-gradient-to-b from-gray-900 via-gray-900 to-cyan-950/40 border border-cyan-500/40 rounded-2xl p-4 shadow-xl text-center">
                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-cyan-900/50 border border-cyan-500/40 text-cyan-300 text-[10px] font-black tracking-widest uppercase mb-3">
                        <i class="fas fa-flag-checkered"></i> MODO PARALELO · ENERO A MAYO
                    </div>
                    <h3 class="text-xl font-black text-white font-mono tracking-wider">COMMUNITY RACE</h3>
                    <p class="text-[11px] text-cyan-300 font-bold tracking-widest uppercase mb-4">RUTA DE ALIANZAS</p>

                    <div class="grid grid-cols-4 gap-2 max-w-xs mx-auto mb-4">
                        <div class="bg-black/70 border border-gray-800 rounded-xl py-2.5 px-1">
                            <div data-cr-days class="text-xl font-black font-mono text-white">--</div>
                            <div class="text-[9px] text-gray-400 font-bold uppercase">Días</div>
                        </div>
                        <div class="bg-black/70 border border-gray-800 rounded-xl py-2.5 px-1">
                            <div data-cr-hours class="text-xl font-black font-mono text-cyan-400">--</div>
                            <div class="text-[9px] text-gray-400 font-bold uppercase">Horas</div>
                        </div>
                        <div class="bg-black/70 border border-gray-800 rounded-xl py-2.5 px-1">
                            <div data-cr-mins class="text-xl font-black font-mono text-cyan-400">--</div>
                            <div class="text-[9px] text-gray-400 font-bold uppercase">Min</div>
                        </div>
                        <div class="bg-black/70 border border-gray-800 rounded-xl py-2.5 px-1">
                            <div data-cr-secs class="text-xl font-black font-mono text-yellow-400">--</div>
                            <div class="text-[9px] text-gray-400 font-bold uppercase">Seg</div>
                        </div>
                    </div>

                    <p class="text-[11px] text-gray-300 mb-4">
                        Algo nuevo se está gestando para la comunidad SBBL. El <strong class="text-white">${escapeHtml(data.launch.next_start_label || '1 de Enero')}</strong> se desbloqueará automáticamente.
                    </p>

                    <div class="grid grid-cols-1 gap-2 text-left">
                        <div class="bg-black/50 border border-gray-800 rounded-xl p-2.5 flex items-start gap-2.5">
                            <i class="fas fa-bolt text-cyan-400 mt-0.5"></i>
                            <div>
                                <p class="text-xs font-bold text-white">Un Desafío Paralelo (Enero – Mayo)</p>
                                <p class="text-[10px] text-gray-400">No sustituye ni altera el Ranking Nacional. Es una carrera aparte con sus propias reglas.</p>
                            </div>
                        </div>
                        <div class="bg-black/50 border border-gray-800 rounded-xl p-2.5 flex items-start gap-2.5">
                            <i class="fas fa-compass text-yellow-400 mt-0.5"></i>
                            <div>
                                <p class="text-xs font-bold text-white">Más allá de tu zona</p>
                                <p class="text-[10px] text-gray-400">Prepárate para cruzar caminos con bladers de toda España a partir del primer torneo del año.</p>
                            </div>
                        </div>
                        <div class="bg-black/50 border border-gray-800 rounded-xl p-2.5 flex items-start gap-2.5">
                            <i class="fas fa-lock text-purple-400 mt-0.5"></i>
                            <div>
                                <p class="text-xs font-bold text-white">Detalles clasificados</p>
                                <p class="text-[10px] text-gray-400">Todo se activará de forma automática cuando la cuenta atrás llegue a cero.</p>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            return;
        }

        // MODO ACTIVO (ENERO–MAYO)
        let html = '';

        // Cabecera + Selector de mes
        const cyclesOptions = (data.available_cycles || []).map(c =>
            `<option value="${escapeHtml(c.code)}" ${(data.cycle && data.cycle.code === c.code) ? 'selected' : ''}>${escapeHtml(c.month_name.toUpperCase())} ${c.status === 'closed' ? '(CERRADO)' : '(EN CURSO)'}</option>`
        ).join('');

        html += `
            <div class="flex items-center justify-between gap-2 bg-gray-900 border border-gray-800 rounded-xl p-2.5">
                <div class="min-w-0">
                    <p class="text-[10px] font-black tracking-widest text-cyan-400 uppercase"><i class="fas fa-flag-checkered mr-1"></i>COMMUNITY RACE ${data.launch.season_year}</p>
                    <p class="text-[11px] text-gray-400 truncate">Ruta de Alianzas · Bolsa compartida mensual</p>
                </div>
                ${cyclesOptions ? `
                    <select onchange="cargarCommunityRace(this.value)" class="bg-black border border-gray-700 text-cyan-300 text-[10px] font-bold uppercase rounded-lg px-2 py-1.5 outline-none">
                        ${cyclesOptions}
                    </select>
                ` : ''}
            </div>
        `;

        // Tarjeta de Tu Escuadrón
        if (data.my_squad) {
            const sq = data.my_squad;
            const mem = data.my_membership || {};
            const theme = getTheme(sq.color_token);
            const isClosed = data.cycle && data.cycle.status === 'closed';

            const lockPill = mem.is_eligible
                ? `<div class="bg-emerald-950/70 border border-emerald-500/40 text-emerald-300 text-[10px] font-bold px-2.5 py-1.5 rounded-lg flex items-center gap-1.5"><i class="fas fa-check-circle"></i> Participación validada (${mem.tournaments_played} torneo/s): cobrarás el 100% de la bolsa.</div>`
                : `<div class="bg-amber-950/70 border border-amber-500/40 text-amber-300 text-[10px] font-bold px-2.5 py-1.5 rounded-lg flex items-center gap-1.5"><i class="fas fa-lock"></i> Candado anti-carreo: juega al menos ${mem.min_tournaments || 1} torneo este mes para cobrar la bolsa.</div>`;

            const membersHtml = (sq.members || []).map(m => `
                <div onclick="if(typeof abrirPerfil==='function') abrirPerfil('${m.user_id}')" class="flex items-center justify-between gap-2 bg-black/50 hover:bg-black/80 border border-gray-800 rounded-lg p-2 cursor-pointer transition-colors">
                    <div class="flex items-center gap-2 min-w-0">
                        <img src="${escapeHtml(m.avatar_url)}" class="w-8 h-8 rounded-full object-cover border border-gray-700 shrink-0" alt="">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-white truncate">${escapeHtml(m.name)}</p>
                            <p class="text-[10px] text-gray-400 truncate"><i class="fas fa-map-marker-alt ${theme.text} mr-1"></i>${escapeHtml(m.location_label || 'España')}</p>
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="block text-xs font-mono font-black ${m.contributed_points > 0 ? 'text-white' : 'text-gray-500'}">+${m.contributed_points} pts</span>
                        <span class="text-[9px] ${m.is_eligible ? 'text-emerald-400' : 'text-gray-500'} font-bold uppercase">${m.tournaments_played} torn.</span>
                    </div>
                </div>
            `).join('');

            html += `
                <div class="bg-gradient-to-b ${theme.bg} border ${theme.border} rounded-2xl p-3.5 shadow-xl space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-11 h-11 rounded-xl bg-black/60 border ${theme.border} flex items-center justify-center shrink-0">
                                <i class="${escapeHtml(sq.icon)} ${theme.text} text-lg"></i>
                            </div>
                            <div class="min-w-0">
                                <span class="text-[9px] font-black uppercase tracking-widest ${theme.text}">TU ALIANZA · PUESTO #${sq.rank}</span>
                                <h4 class="text-base font-black text-white font-mono truncate">${escapeHtml(sq.name)}</h4>
                            </div>
                        </div>
                        <div class="text-right shrink-0 bg-black/60 border border-gray-800 rounded-xl px-3 py-1.5">
                            <span class="block text-[9px] text-gray-400 font-bold uppercase">BOLSA</span>
                            <span class="text-lg font-mono font-black text-white">${sq.effective_points}</span>
                        </div>
                    </div>

                    ${lockPill}

                    <div class="space-y-1.5">
                        ${membersHtml}
                    </div>

                    <!-- CHAT PRIVADO DEL ESCUADRÓN -->
                    <div class="border-t border-gray-800 pt-2.5">
                        <button type="button" onclick="toggleCrSquadChat(${sq.id})" class="w-full flex items-center justify-between bg-black/60 hover:bg-black border border-gray-700 rounded-xl px-3 py-2 text-xs font-bold text-white transition-colors">
                            <span><i class="fas fa-comments ${theme.text} mr-2"></i>CHAT DE ALIANZA</span>
                            <i id="cr-chat-chevron-${sq.id}" class="fas fa-chevron-${crState.chatOpen && crState.chatSquadId === sq.id ? 'up' : 'down'} text-gray-400 text-xs"></i>
                        </button>
                        <div id="cr-chat-box-${sq.id}" class="${crState.chatOpen && crState.chatSquadId === sq.id ? '' : 'hidden'} mt-2 bg-black/80 border border-gray-800 rounded-xl p-2.5 space-y-2">
                            <div id="cr-chat-messages-${sq.id}" class="max-h-52 overflow-y-auto space-y-2 pr-1 text-xs">
                                <p class="text-center text-gray-500 text-[10px] py-3">Cargando chat...</p>
                            </div>
                            ${!isClosed ? `
                                <form onsubmit="enviarMensajeCrSquad(event, ${sq.id})" class="flex gap-1.5 pt-1 border-t border-gray-800">
                                    <input id="cr-chat-input-${sq.id}" type="text" maxlength="500" placeholder="Saluda a tus compañeros de alianza..." class="flex-1 bg-gray-900 border border-gray-700 rounded-lg px-2.5 py-2 text-xs text-white outline-none focus:border-cyan-400">
                                    <button type="submit" class="bg-cyan-600 hover:bg-cyan-500 text-white font-black text-xs px-3 rounded-lg transition-colors">
                                        <i class="fas fa-paper-plane"></i>
                                    </button>
                                </form>
                            ` : '<p class="text-[10px] text-center text-gray-500">Ciclo cerrado · Chat en modo lectura.</p>'}
                        </div>
                    </div>
                </div>
            `;
        } else {
            html += `
                <div class="bg-gray-900 border border-cyan-500/40 rounded-2xl p-4 text-center space-y-2">
                    <i class="fas fa-user-astronaut text-cyan-400 text-2xl"></i>
                    <h4 class="text-sm font-black text-white font-mono">
                        ${data.is_pending_draft ? 'EN COLA PARA LA PRÓXIMA OLEADA' : 'AÚN NO ESTÁS EN UNA ALIANZA ESTE MES'}
                    </h4>
                    <p class="text-[11px] text-gray-400">
                        ${data.is_pending_draft
                            ? 'Ya tienes inscripción este mes. El sistema te asignará automáticamente un escuadrón equilibrado en el próximo draft.'
                            : 'Apúntate a tu primer torneo ranking del mes en la pestaña ARENA para entrar automáticamente en un escuadrón.'}
                    </p>
                </div>
            `;
        }

        // Sub-conmutador interno: Escuadrones del Mes / Ranking General / Mi Historial
        html += `
            <div class="flex bg-gray-900 border border-gray-800 rounded-xl p-1 gap-1">
                <button type="button" onclick="setCrSubTab('squads')" class="flex-1 py-1.5 rounded-lg text-[10px] font-black tracking-wider uppercase transition-all ${crState.subTab === 'squads' ? 'bg-cyan-900/60 text-cyan-300 border border-cyan-500/40' : 'text-gray-400'}">ESCUADRONES</button>
                <button type="button" onclick="setCrSubTab('standings')" class="flex-1 py-1.5 rounded-lg text-[10px] font-black tracking-wider uppercase transition-all ${crState.subTab === 'standings' ? 'bg-yellow-900/60 text-yellow-300 border border-yellow-500/40' : 'text-gray-400'}">GENERAL</button>
                <button type="button" onclick="setCrSubTab('history')" class="flex-1 py-1.5 rounded-lg text-[10px] font-black tracking-wider uppercase transition-all ${crState.subTab === 'history' ? 'bg-purple-900/60 text-purple-300 border border-purple-500/40' : 'text-gray-400'}">HISTORIAL</button>
            </div>
        `;

        if (crState.subTab === 'squads') {
            const squads = data.squads || [];
            if (squads.length === 0) {
                html += '<p class="text-center text-gray-500 text-xs py-6">Aún no se han formado escuadrones en este ciclo.</p>';
            } else {
                const maxPts = Math.max(1, squads[0].effective_points || 1);
                html += '<div class="space-y-2">';
                squads.forEach(sq => {
                    const theme = getTheme(sq.color_token);
                    const pct = Math.min(100, Math.round(((sq.effective_points || 0) / maxPts) * 100));
                    const chips = (sq.provinces || []).slice(0, 4).map(p =>
                        `<span class="text-[9px] bg-black/60 border border-gray-800 text-gray-300 px-1.5 py-0.5 rounded">${escapeHtml(p)}</span>`
                    ).join('');

                    html += `
                        <div class="bg-gray-900 border border-gray-800 rounded-xl p-3 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-6 text-center font-mono font-black text-xs ${sq.rank <= 3 ? 'text-yellow-400' : 'text-gray-500'}">#${sq.rank}</span>
                                    <i class="${escapeHtml(sq.icon)} ${theme.text} text-sm"></i>
                                    <span class="text-xs font-black text-white truncate">${escapeHtml(sq.name)}</span>
                                </div>
                                <span class="text-xs font-mono font-black text-white shrink-0">${sq.effective_points} <span class="text-[10px] ${theme.text}">PTS</span></span>
                            </div>
                            <div class="w-full h-1.5 bg-black rounded-full overflow-hidden">
                                <div class="h-full ${theme.bar} rounded-full" style="width:${pct}%"></div>
                            </div>
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <div class="flex flex-wrap gap-1">${chips}</div>
                                <span class="text-[9px] text-gray-500 font-bold">${sq.members_count} bladers</span>
                            </div>
                        </div>
                    `;
                });
                html += '</div>';
            }
        } else if (crState.subTab === 'standings') {
            const standings = data.standings || [];
            if (standings.length === 0) {
                html += '<p class="text-center text-gray-500 text-xs py-6">El Ranking General Acumulativo se actualiza al cierre de cada mes (Ene–May).</p>';
            } else {
                html += '<div class="space-y-1.5">';
                standings.forEach(row => {
                    html += `
                        <div onclick="if(typeof abrirPerfil==='function') abrirPerfil('${row.user_id}')" class="flex items-center justify-between bg-gray-900 border border-gray-800 rounded-xl p-2.5 cursor-pointer">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-6 text-center font-mono font-black text-xs ${row.rank <= 3 ? 'text-yellow-400' : 'text-gray-500'}">#${row.rank}</span>
                                <img src="${escapeHtml(row.avatar_url)}" class="w-8 h-8 rounded-full object-cover border border-gray-700 shrink-0" alt="">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-white truncate">${escapeHtml(row.name)}</p>
                                    <p class="text-[10px] text-gray-400 truncate">${escapeHtml(row.province || row.region || 'España')} · ${row.cycles_played} mes(es)</p>
                                </div>
                            </div>
                            <span class="text-sm font-mono font-black text-yellow-400 shrink-0">${row.total_points} <span class="text-[9px] text-gray-400">PTS</span></span>
                        </div>
                    `;
                });
                html += '</div>';
            }
        } else {
            const history = data.my_history || [];
            if (history.length === 0) {
                html += '<p class="text-center text-gray-500 text-xs py-6">Todavía no tienes historial en meses anteriores.</p>';
            } else {
                html += '<div class="space-y-2">';
                history.forEach(h => {
                    const theme = getTheme(h.squad_color);
                    html += `
                        <div class="bg-gray-900 border border-gray-800 rounded-xl p-3 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <span class="text-[9px] font-black uppercase tracking-widest text-gray-400">${escapeHtml(h.month_name)} ${h.season_year || ''}</span>
                                <p class="text-xs font-black text-white truncate"><i class="${escapeHtml(h.squad_icon)} ${theme.text} mr-1.5"></i>${escapeHtml(h.squad_name)}</p>
                                <p class="text-[10px] text-gray-400">Tu aporte: +${h.contributed_points} pts (${h.tournaments_played} torn.)</p>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="block text-sm font-mono font-black ${h.is_eligible ? 'text-emerald-400' : 'text-gray-500'}">+${h.cycle_status === 'closed' ? h.awarded_points : h.squad_points}</span>
                                <span class="text-[9px] uppercase font-bold ${h.is_eligible ? 'text-emerald-400' : 'text-amber-400'}">${h.cycle_status === 'closed' ? (h.is_eligible ? 'COBRADO' : '0 PTS') : 'EN CURSO'}</span>
                            </div>
                        </div>
                    `;
                });
                html += '</div>';
            }
        }

        contenedor.innerHTML = html;

        if (crState.chatOpen && crState.chatSquadId && data.my_squad && data.my_squad.id === crState.chatSquadId) {
            cargarMensajesCrSquad(crState.chatSquadId);
        }
    }

    window.setCrSubTab = function (tab) {
        crState.subTab = tab;
        if (crState.data) renderAlianzasTab(crState.data);
    };

    window.toggleCrSquadChat = function (squadId) {
        const box = document.getElementById(`cr-chat-box-${squadId}`);
        const chev = document.getElementById(`cr-chat-chevron-${squadId}`);
        if (!box) return;

        const willOpen = box.classList.contains('hidden');
        box.classList.toggle('hidden', !willOpen);
        if (chev) chev.className = `fas fa-chevron-${willOpen ? 'up' : 'down'} text-gray-400 text-xs`;

        crState.chatOpen = willOpen;
        crState.chatSquadId = willOpen ? squadId : null;

        if (crState.chatInterval) {
            clearInterval(crState.chatInterval);
            crState.chatInterval = null;
        }

        if (willOpen) {
            cargarMensajesCrSquad(squadId);
            crState.chatInterval = setInterval(() => {
                if (crState.chatOpen && crState.chatSquadId === squadId) {
                    cargarMensajesCrSquad(squadId, true);
                }
            }, 10000);
        }
    };

    async function cargarMensajesCrSquad(squadId, silent = false) {
        const list = document.getElementById(`cr-chat-messages-${squadId}`);
        if (!list) return;
        try {
            const res = await fetch(`/api/community-race/squads/${squadId}/chat`);
            if (!res.ok) return;
            const json = await res.json();
            const msgs = json.messages || [];

            if (msgs.length === 0) {
                list.innerHTML = '<p class="text-center text-gray-500 text-[10px] py-3">Aún no hay mensajes. ¡Rompe el hielo con tu alianza!</p>';
                return;
            }

            list.innerHTML = msgs.map(m => {
                if (m.is_system) {
                    return `
                        <div class="bg-cyan-950/50 border border-cyan-500/30 rounded-lg px-2.5 py-1.5 text-[10px] text-cyan-200">
                            <span class="font-bold">${escapeHtml(m.message)}</span>
                            <span class="block text-[9px] text-cyan-400/70 mt-0.5">${escapeHtml(m.time)}</span>
                        </div>
                    `;
                }
                return `
                    <div class="flex items-start gap-2 ${m.is_mine ? 'flex-row-reverse text-right' : ''}">
                        <img src="${escapeHtml(m.avatar_url)}" class="w-6 h-6 rounded-full object-cover border border-gray-700 shrink-0 mt-0.5" alt="">
                        <div class="max-w-[82%] ${m.is_mine ? 'bg-cyan-900/50 border-cyan-500/40' : 'bg-gray-900 border-gray-800'} border rounded-xl px-2.5 py-1.5">
                            <div class="flex items-center gap-1.5 ${m.is_mine ? 'justify-end' : ''}">
                                <span class="text-[10px] font-black text-white">${escapeHtml(m.user_name)}</span>
                                ${m.location ? `<span class="text-[8px] bg-black/60 text-cyan-300 px-1 rounded">${escapeHtml(m.location)}</span>` : ''}
                            </div>
                            <p class="text-[11px] text-gray-200 break-words mt-0.5">${escapeHtml(m.message)}</p>
                            <span class="block text-[8px] text-gray-500 mt-0.5">${escapeHtml(m.time)}</span>
                        </div>
                    </div>
                `;
            }).join('');

            if (!silent) {
                list.scrollTop = list.scrollHeight;
            }
        } catch (err) {
            console.error('Error cargando chat escuadrón:', err);
        }
    }

    window.enviarMensajeCrSquad = async function (event, squadId) {
        event.preventDefault();
        const input = document.getElementById(`cr-chat-input-${squadId}`);
        if (!input) return;
        const message = input.value.trim();
        if (!message) return;

        input.disabled = true;
        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || (window.SBBL_CONFIG && window.SBBL_CONFIG.csrfToken) || '';
            const res = await fetch(`/api/community-race/squads/${squadId}/chat`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify({ message })
            });

            if (!res.ok) {
                const errData = await res.json().catch(() => ({}));
                if (typeof window.mostrarToast === 'function') {
                    window.mostrarToast(errData.error || 'No se pudo enviar el mensaje');
                }
                return;
            }

            input.value = '';
            await cargarMensajesCrSquad(squadId);
        } finally {
            input.disabled = false;
            input.focus();
        }
    };
})();
