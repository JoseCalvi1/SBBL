/**
 * SBBL RPG — Motor Overworld 2D Top-Down en Canvas + Diálogos, Prólogo, Pantalla VS,
 * Combate Autoritativo 3on3, Reclutamiento, Torneo, Bodegón (+0 a +5) y Guardado en la Nube.
 */
(function (global) {
    'use strict';

    const { MAPS, SOLID_TILES, COLS, ROWS, TILE_SIZE } = global.RPG_ACT1_MAPS;

    // Sintetizador Chiptune 16-bit ligero (sin archivos externos, respeta sfx_enabled)
    const Sfx = {
        ctx: null,
        enabled: true,
        ensure() {
            if (!this.ctx && (global.AudioContext || global.webkitAudioContext)) {
                this.ctx = new (global.AudioContext || global.webkitAudioContext)();
            }
            if (this.ctx && this.ctx.state === 'suspended') {
                this.ctx.resume().catch(() => {});
            }
        },
        beep(freq = 440, dur = 0.07, type = 'square', vol = 0.05) {
            if (!this.enabled) return;
            try {
                this.ensure();
                if (!this.ctx) return;
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();
                osc.type = type;
                osc.frequency.setValueAtTime(freq, this.ctx.currentTime);
                gain.gain.setValueAtTime(vol, this.ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.001, this.ctx.currentTime + dur);
                osc.connect(gain);
                gain.connect(this.ctx.destination);
                osc.start();
                osc.stop(this.ctx.currentTime + dur);
            } catch (_) {}
        },
        step() { this.beep(190, 0.03, 'triangle', 0.03); },
        talk() { this.beep(520 + Math.random() * 140, 0.035, 'square', 0.03); },
        confirm() { this.beep(660, 0.06, 'square', 0.05); setTimeout(() => this.beep(880, 0.08, 'square', 0.05), 55); },
        hit(xtreme = false) {
            this.beep(xtreme ? 980 : 320, xtreme ? 0.16 : 0.09, 'sawtooth', 0.07);
        },
        fanfare() {
            [523, 659, 784, 1046].forEach((f, i) => setTimeout(() => this.beep(f, 0.11, 'square', 0.06), i * 95));
        },
        alert() {
            this.beep(880, 0.06, 'square', 0.06);
            setTimeout(() => this.beep(1174, 0.09, 'square', 0.06), 65);
        },
        questUnlock() {
            [587, 740, 880, 1174].forEach((f, i) => setTimeout(() => this.beep(f, 0.08, 'triangle', 0.06), i * 70));
        },
        purchase() {
            this.beep(784, 0.05, 'square', 0.05);
            setTimeout(() => this.beep(1046, 0.09, 'square', 0.05), 55);
        },
        forge() {
            this.beep(260, 0.07, 'sawtooth', 0.06);
            setTimeout(() => this.beep(520, 0.08, 'square', 0.06), 75);
            setTimeout(() => this.beep(880, 0.12, 'triangle', 0.06), 150);
        },
        defeat() {
            [392, 349, 311, 261].forEach((f, i) => setTimeout(() => this.beep(f, 0.14, 'sawtooth', 0.05), i * 115));
        },
        mystery() {
            [220, 207, 196, 155].forEach((f, i) => setTimeout(() => this.beep(f, 0.18, 'triangle', 0.06), i * 140));
        },
    };

    // Sintetizador musical Chiptune 16-bit multi-tema (Overworld relajado vs Combate tenso vs Jefe/Final)
    const Bgm = {
        enabled: true,
        mode: 'overworld',
        timer: null,
        stepIdx: 0,
        tracks: {
            overworld: {
                tempoMs: 420,
                leadWave: 'triangle',
                leadVol: 0.018,
                lead: [293.66, 329.63, 349.23, 440.00, 392.00, 349.23, 329.63, 293.66, 261.63, 293.66, 349.23, 329.63],
                bass: null,
            },
            battle: {
                tempoMs: 185,
                leadWave: 'square',
                leadVol: 0.022,
                // Tema tenso de combate 16-bit en Mi menor / Frigio
                lead: [329.63, 0, 392.00, 349.23, 329.63, 493.88, 440.00, 392.00, 349.23, 0, 440.00, 392.00, 349.23, 329.63, 293.66, 311.13],
                bass: [164.81, 164.81, 196.00, 164.81, 174.61, 174.61, 196.00, 146.83],
            },
            boss: {
                tempoMs: 155,
                leadWave: 'sawtooth',
                leadVol: 0.020,
                // Tema dramático de Jefe / Final de Torneo
                lead: [293.66, 311.13, 349.23, 440.00, 466.16, 440.00, 349.23, 311.13, 293.66, 440.00, 523.25, 466.16, 440.00, 392.00, 349.23, 329.63],
                bass: [146.83, 146.83, 155.56, 146.83, 174.61, 164.81, 155.56, 130.81],
            },
        },
        playTone(freq, wave, vol, dur) {
            if (!freq || !Sfx.ctx || Sfx.ctx.state !== 'running') return;
            const osc = Sfx.ctx.createOscillator();
            const gain = Sfx.ctx.createGain();
            osc.type = wave;
            osc.frequency.setValueAtTime(freq, Sfx.ctx.currentTime);
            gain.gain.setValueAtTime(vol, Sfx.ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, Sfx.ctx.currentTime + dur);
            osc.connect(gain);
            gain.connect(Sfx.ctx.destination);
            osc.start();
            osc.stop(Sfx.ctx.currentTime + dur + 0.01);
        },
        start() {
            if (!this.enabled || this.timer) return;
            const track = this.tracks[this.mode] || this.tracks.overworld;
            this.timer = setInterval(() => {
                if (!this.enabled || document.hidden) return;
                const tr = this.tracks[this.mode] || this.tracks.overworld;
                const leadFreq = tr.lead[this.stepIdx % tr.lead.length];
                const bassFreq = tr.bass ? tr.bass[this.stepIdx % tr.bass.length] : 0;
                this.stepIdx++;
                try {
                    Sfx.ensure();
                    if (!Sfx.ctx || Sfx.ctx.state !== 'running') return;
                    const dur = (tr.tempoMs / 1000) * 0.85;
                    if (leadFreq) this.playTone(leadFreq, tr.leadWave, tr.leadVol, dur);
                    if (bassFreq) this.playTone(bassFreq, 'triangle', 0.024, dur * 0.9);
                } catch (_) {}
            }, track.tempoMs);
        },
        stop() {
            clearInterval(this.timer);
            this.timer = null;
        },
        setMode(newMode) {
            const target = this.tracks[newMode] ? newMode : 'overworld';
            if (this.mode === target && this.timer) return;
            this.mode = target;
            this.stepIdx = 0;
            if (this.enabled) {
                this.stop();
                this.start();
            }
        },
        sync(on) {
            this.enabled = Boolean(on);
            if (this.enabled) this.start();
            else this.stop();
        },
    };

    const RpgGame = {
        loader: null,
        canvas: null,
        ctx: null,
        tick: 0,

        // Estado sincronizado con la nube
        profile: null,
        flags: {},
        userSettings: null,
        globalSettings: null,
        currentMap: null,

        // Jugador en coordenadas de tile + interpolación visual
        player: {
            x: 10, y: 9,
            renderX: 10, renderY: 9,
            dir: 'down', // up, down, left, right
            moving: false,
            path: [],
            pendingInteract: null,
        },

        // NPCs del mapa actual (Featured Bladers + Cameos reales de la comunidad SBBL)
        npcs: [],
        keysDown: {},
        dpadDir: null,
        moveCooldown: 0,
        stepsSinceAutosave: 0,

        // Sistema de diálogos con retratos Pixel Art
        dialogue: {
            active: false,
            speaker: '',
            role: '',
            avatarSeed: null,
            avatarConfig: null,
            lines: [],
            lineIdx: 0,
            charIdx: 0,
            timer: null,
            onFinish: null,
            actionButton: null,
        },

        // Encuentro / Combate / Torneo activo
        activeEncounter: null,
        battleOrderIds: [],
        battleMode: 'tactical',
        selectedTactic: 'balanced',
        battleStadium: 'street',
        tournamentState: null, // { active, round, totalRounds, opponents }

        async init() {
            const boot = global.RPG_PLAY_BOOT;
            this.profile = boot.profile;
            this.flags = boot.flags || {};
            this.userSettings = boot.user_settings || {};
            this.globalSettings = boot.global_settings || {};
            Sfx.enabled = this.userSettings.sfx_enabled !== false;
            Bgm.enabled = this.userSettings.bgm_enabled !== false;
            const unlockAudio = () => {
                if (Bgm.enabled) Bgm.start();
                window.removeEventListener('pointerdown', unlockAudio);
                window.removeEventListener('keydown', unlockAudio);
            };
            window.addEventListener('pointerdown', unlockAudio);
            window.addEventListener('keydown', unlockAudio);
            this.battleMode = this.userSettings.default_battle_mode || 'tactical';

            this.loader = await new global.RpgAssetLoader('/rpg/assets/manifest.json').init();

            this.canvas = document.getElementById('overworld-canvas');
            this.ctx = this.canvas.getContext('2d');
            this.camera = { x: 0, y: 0, lastLabelX: -999, lastLabelY: -999 };
            this.updateViewportSize();
            window.addEventListener('resize', () => this.updateViewportSize());

            this.applySettingsUI();
            this.loadMapLocal(this.profile.map_id || 'jerez_plaza', this.profile.pos_x, this.profile.pos_y);
            this.bindInputs();
            this.refreshHud();

            requestAnimationFrame(() => this.loop());

            // Cargar cameos reales de la comunidad y Featured Bladers del mapa
            await this.fetchMapEntities(this.currentMap.id);

            // Restaurar torneo activo en curso si el jugador recargó el navegador entre rondas
            if (boot.active_tournament && Array.isArray(boot.active_tournament.opponents)) {
                this.tournamentState = {
                    active: true,
                    round: Math.max(1, Number(boot.active_tournament.current_round || 1)),
                    totalRounds: Number(boot.active_tournament.rounds || boot.active_tournament.opponents.length || 3),
                    opponents: boot.active_tournament.opponents,
                    bracketTree: boot.active_tournament.bracket_tree || null,
                };
            }

            // Inicializar Arena Interactiva por Turnos (con reconexión automática si había combate activo)
            if (global.RpgBattleArena) {
                global.RpgBattleArena.init(this);
            }

            // Disparar Prólogo Animado o presentación de Dani si es la primera vez del jugador
            if (!this.flags.prologue_seen && !global.RPG_PLAY_BOOT.active_battle) {
                this.openPrologue();
            } else if (!this.flags.intro_friend_seen && !global.RPG_PLAY_BOOT.active_battle) {
                this.playCinematic('dani_intro');
            }
        },

        setBgmMode(mode) {
            Bgm.setMode(mode);
        },

        // =========================================================================
        // CARGA DE MAPAS Y TRANSICIONES CON GUARDADO EN LA NUBE
        // =========================================================================
        loadMapLocal(mapId, spawnX = null, spawnY = null) {
            const map = MAPS[mapId] || MAPS.jerez_plaza;
            this.currentMap = map;

            let px = (spawnX !== null && spawnX !== undefined) ? Number(spawnX) : map.spawn.x;
            let py = (spawnY !== null && spawnY !== undefined) ? Number(spawnY) : map.spawn.y;
            if (!this.isWalkable(px, py, true)) {
                px = map.spawn.x;
                py = map.spawn.y;
            }

            this.player.x = px;
            this.player.y = py;
            this.player.renderX = px;
            this.player.renderY = py;
            this.player.path = [];
            this.player.pendingInteract = null;

            document.getElementById('hud-map-name').textContent = map.name;
            document.getElementById('hud-map-sub').textContent = map.subtitle;

            // Sembrar personal fijo del mapa (dependientes/herreros/técnicos) al instante y capa DOM nítida de carteles
            this.npcs = this.buildStaffNpcsForMap(map);
            this.renderMapLabelsLayer(map);
        },

        buildStaffNpcsForMap(map) {
            return (map?.staffNpcs || []).map((s) => ({
                kind: 'staff',
                staffId: s.id,
                npcType: s.staffRole || 'shop_clerk',
                actionType: s.actionType || 'shop_counter',
                name: s.name,
                role: s.role,
                x: s.x,
                y: s.y,
                renderX: s.x,
                renderY: s.y,
                avatarSeed: 'staff_' + s.id,
                onFire: false,
                battleCry: s.battleCry || '',
            }));
        },

        updateViewportSize() {
            if (!this.canvas || !this.ctx) return;
            // En móvil vertical: 11x10 tiles (~1.8x zoom); en móvil horizontal o PC: 15x10 tiles (~1.33x zoom)
            const isMobilePortrait = window.innerWidth < 768 && window.innerHeight >= window.innerWidth;
            const viewCols = isMobilePortrait ? 11 : 15;
            const viewRows = 10;
            this.canvas.width = viewCols * TILE_SIZE;
            this.canvas.height = viewRows * TILE_SIZE;
            this.ctx.imageSmoothingEnabled = false;
            if (this.camera) {
                this.camera.lastLabelX = -999;
                this.camera.lastLabelY = -999;
            }
        },

        toggleFullscreen() {
            const docEl = document.documentElement;
            const isFs = Boolean(document.fullscreenElement || document.webkitFullscreenElement);
            if (!isFs) {
                const req = docEl.requestFullscreen || docEl.webkitRequestFullscreen || docEl.msRequestFullscreen;
                if (typeof req === 'function') {
                    try {
                        const res = req.call(docEl);
                        if (res && typeof res.catch === 'function') {
                            res.catch(() => this.toast('En iOS añade la web a Pantalla de Inicio para pantalla completa.'));
                        }
                    } catch (_) {
                        this.toast('En iOS añade la web a Pantalla de Inicio para pantalla completa.');
                    }
                } else {
                    // Fallback iOS Safari: intentar ocultar barra de dirección y avisar
                    window.scrollTo(0, 1);
                    this.toast('En iPhone/iPad usa Compartir → "Añadir a pantalla de inicio" para pantalla completa.');
                }
            } else {
                const exit = document.exitFullscreen || document.webkitExitFullscreen || document.msExitFullscreen;
                if (typeof exit === 'function') {
                    try {
                        const res = exit.call(document);
                        if (res && typeof res.catch === 'function') res.catch(() => {});
                    } catch (_) {}
                }
            }
        },

        openMobileMenu() {
            const prof = this.profile || global.RPG_PLAY_BOOT?.profile || {};
            const lvl = this.getPlayerLevel ? this.getPlayerLevel() : 1;
            const cap = this.getPlayerLevelCap ? this.getPlayerLevelCap() : 15;
            const bladerEl = document.getElementById('mob-menu-blader');
            if (bladerEl) bladerEl.textContent = `${prof.blader_name || 'BLADER'} · NV.${lvl}/${cap}`;
            const kitsEl = document.getElementById('mob-menu-kits');
            if (kitsEl) kitsEl.textContent = prof.kits ?? 0;
            const sealsEl = document.getElementById('mob-menu-seals');
            if (sealsEl) sealsEl.textContent = prof.seals ?? 0;
            const quests = this.getAct1Quests ? this.getAct1Quests() : [];
            const doneCount = quests.filter(q => q.done).length;
            const qEl = document.getElementById('mob-quests-count');
            if (qEl) qEl.textContent = `${doneCount}/${quests.length || 6}`;
            const bBtn = document.getElementById('mob-btn-bracket');
            if (bBtn) bBtn.classList.toggle('hidden', !Boolean(this.tournamentState?.active));
            this.openOverlay('modal-mobile-menu');
        },

        getStoryChar(roleKey) {
            const list = global.RPG_PLAY_BOOT?.featured_bladers || [];
            return list.find(b => b.story_role_key === roleKey) || null;
        },

        getStoryName(roleKey, fallback) {
            const c = this.getStoryChar(roleKey);
            return (c && c.display_name) ? c.display_name : fallback;
        },

        getStoryAvatar(roleKey, fallbackSeed = 'npc', fallbackType = null) {
            const c = this.getStoryChar(roleKey);
            if (c && c.avatar_config && c.avatar_config.skin) {
                return c.avatar_config;
            }
            return this.seedToAvatar(c?.avatar_seed || fallbackSeed, c?.npc_type || fallbackType);
        },

        closeDialogue() {
            clearInterval(this.dialogue.timer);
            this.dialogue.active = false;
            document.getElementById('dlg-box')?.classList.add('hidden');
            document.getElementById('dlg-choices')?.classList.add('hidden');
        },

        updateCamera() {
            if (!this.canvas || !this.camera) return;
            const worldW = COLS * TILE_SIZE;
            const worldH = ROWS * TILE_SIZE;
            const targetX = (this.player.renderX + 0.5) * TILE_SIZE - this.canvas.width / 2;
            const targetY = (this.player.renderY + 0.5) * TILE_SIZE - this.canvas.height / 2;
            this.camera.x = Math.max(0, Math.min(Math.max(0, worldW - this.canvas.width), targetX));
            this.camera.y = Math.max(0, Math.min(Math.max(0, worldH - this.canvas.height), targetY));
        },

        renderMapLabelsLayer(map) {
            const layer = document.getElementById('overworld-labels-layer');
            if (!layer || !map) return;
            layer.innerHTML = '';

            const addPill = (tileX, tileY, text, extraClass = '', below = false) => {
                const el = document.createElement('div');
                el.className = `map-label-pill ${extraClass}${below ? ' below' : ''}`;
                el.textContent = text;
                el.dataset.tx = String(tileX);
                el.dataset.ty = String(tileY);
                layer.appendChild(el);
            };

            // 1. Carteles de salidas / edificios (deduplicados por etiqueta)
            const seenPortals = new Set();
            (map.portals || []).forEach((p) => {
                if (!p.label || seenPortals.has(p.label)) return;
                seenPortals.add(p.label);
                const isTopEdge = p.y === 0;
                const isBottomEdge = p.y >= ROWS - 2;
                const ty = isTopEdge ? 1.15 : (isBottomEdge ? ROWS - 1.35 : p.y - 0.15);
                addPill(p.x, ty, p.label, 'portal', isTopEdge);
            });

            // 2. Insignias de Estadios 2x2
            (map.stadiumArenas || []).forEach((st) => {
                if (!st.badge) return;
                const cls = st.kind === 'corrupted' ? 'stadium-corrupt' : 'stadium';
                addPill(st.x + 0.5, st.y - 0.15, st.badge, cls, false);
            });

            // 3. Puestos y mostradores (Tienda, Forja, Reparación, Tablón Se Busca)
            (map.stationLabels || []).forEach((sl) => {
                addPill(sl.x, sl.y, sl.text, sl.cls || 'station-sign', false);
            });

            // 4. Etiquetas DOM nítidas solo con el nombre del blader (se actualizan en DOM)
            layer.querySelectorAll('.npc-name-pill').forEach(el => el.remove());
            (this.npcs || []).forEach((n, idx) => {
                // Los trabajadores detrás del mostrador ya tienen su cartel de estación
                if (n.kind === 'staff' && n.npcType !== 'friend_dani') return;
                const el = document.createElement('div');
                let cls = 'npc-name-pill';
                if (n.npcType === 'friend_dani') cls += ' friend';
                else if (n.npcType === 'park_boss' || n.npcType === 'tournament_ace') cls += ' boss';
                else if (n.onFire) cls += ' on-fire';
                el.className = cls;
                el.dataset.npcIdx = String(idx);
                el.textContent = (n.onFire ? '🔥 ' : '') + n.name;
                layer.appendChild(el);
            });

            if (this.camera) {
                this.camera.lastLabelX = -999;
                this.camera.lastLabelY = -999;
            }
            this.updateCamera();
            this.updateMapLabelsPositions(true);
        },

        updateMapLabelsPositions(force = false) {
            const layer = document.getElementById('overworld-labels-layer');
            if (!layer || !this.canvas || !this.camera) return;

            const vw = this.canvas.width;
            const vh = this.canvas.height;

            // Actualizar nombres de NPCs (pueden moverse aunque la cámara esté quieta)
            layer.querySelectorAll('.npc-name-pill').forEach((el) => {
                const idx = Number(el.dataset.npcIdx);
                const n = this.npcs?.[idx];
                if (!n) {
                    el.style.display = 'none';
                    return;
                }
                const sx = (n.renderX + 0.5) * TILE_SIZE - this.camera.x;
                const sy = (n.renderY - 0.35) * TILE_SIZE - this.camera.y;
                const leftPct = (sx / vw) * 100;
                const topPct = (sy / vh) * 100;
                if (leftPct < 4 || leftPct > 96 || topPct < 4 || topPct > 96) {
                    el.style.display = 'none';
                } else {
                    el.style.display = '';
                    el.style.left = `${leftPct.toFixed(2)}%`;
                    el.style.top = `${topPct.toFixed(2)}%`;
                }
            });

            if (!force && Math.abs(this.camera.x - this.camera.lastLabelX) < 0.4 && Math.abs(this.camera.y - this.camera.lastLabelY) < 0.4) {
                return;
            }
            this.camera.lastLabelX = this.camera.x;
            this.camera.lastLabelY = this.camera.y;

            layer.querySelectorAll('.map-label-pill').forEach((el) => {
                const tx = parseFloat(el.dataset.tx || '0');
                const ty = parseFloat(el.dataset.ty || '0');
                const sx = (tx + 0.5) * TILE_SIZE - this.camera.x;
                const sy = ty * TILE_SIZE - this.camera.y;
                const leftPct = (sx / vw) * 100;
                const topPct = (sy / vh) * 100;

                if (leftPct < -6 || leftPct > 106 || topPct < -6 || topPct > 106) {
                    el.style.display = 'none';
                } else {
                    el.style.display = '';
                    el.style.left = `${Math.max(12, Math.min(88, leftPct)).toFixed(2)}%`;
                    el.style.top = `${Math.max(6, Math.min(95, topPct)).toFixed(2)}%`;
                }
            });
        },

        async transitionToMap(toMap, toX, toY) {
            this.setSaveIndicator('GUARDANDO...');
            try {
                const res = await fetch(global.RPG_PLAY_BOOT.routes.mapTransition, {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({ map_id: toMap, pos_x: toX, pos_y: toY }),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.setSaveIndicator('NUBE OK');
                    Sfx.beep(160, 0.14, 'sawtooth');
                    this.startDialogue({
                        speaker: 'Guardia de las Murallas',
                        role: 'Decreto del Reino SBBL',
                        avatarSeed: 'guard_wall',
                        lines: [data.message || 'El paso está cerrado.'],
                    });
                    return;
                }

                this.profile = data.profile;
                this.flags = data.flags || this.flags;
                this.loadMapLocal(toMap, toX, toY);
                this.refreshHud();
                this.setSaveIndicator('☁ GUARDADO');
                Sfx.confirm();
                await this.fetchMapEntities(toMap);
                this.triggerMapEntryMicroScene(toMap);
            } catch (e) {
                this.setSaveIndicator('REINTENTAR');
            }
        },

        triggerMapEntryMicroScene(mapId) {
            if (this.isOverlayBlocking() || this.dialogue.active) return;
            const parkJudge = this.getStoryName('park_judge', 'Comandante Vega');
            const hqJudge = this.getStoryName('hq_judge', 'Juez Curro');
            const friend = this.getStoryName('friend_partner', 'Dani');

            if (mapId === 'jerez_parque' && !this.flags.seen_intro_atillo) {
                Sfx.alert();
                this.flags.seen_intro_atillo = 'true';
                this.autosavePosition({ seen_intro_atillo: 'true' });
                this.startDialogue({
                    speaker: parkJudge,
                    role: 'Juez Fundador · Jardín Escénico El Atillo',
                    avatarConfig: this.getStoryAvatar('park_judge', 'jerez_boss_vega', 'park_boss'),
                    lines: [
                        `¡Eh, novato! Así que tú eres el compañero de ${friend} que viene preguntando por lo de BCN.`,
                        `Junto con ${hqJudge} levantamos el beyblade aquí en El Atillo para que todo el mundo pueda jugar y disfrutar. Acércate cuando quieras probar tu pulso.`,
                    ],
                });
            } else if (mapId === 'jerez_estadio' && !this.flags.seen_intro_estadio) {
                Sfx.alert();
                this.flags.seen_intro_estadio = 'true';
                this.autosavePosition({ seen_intro_estadio: 'true' });
                this.startDialogue({
                    speaker: 'Comisario del Estadio Real',
                    role: 'Estadio Real de Jerez',
                    avatarSeed: 'stadium_comm',
                    lines: [
                        '¡Bienvenido al Estadio Real de Jerez! Aquí solo cuentan el pulso limpio y tu estrategia 3on3.',
                        'Cuando te veas preparado, acércate a la Arena Central para inscribirte en el cuadro de 8 bladers por el Sello Real.',
                    ],
                });
            }
        },

        async fetchMapEntities(mapId) {
            try {
                const url = `${global.RPG_PLAY_BOOT.routes.roamers}?map_id=${encodeURIComponent(mapId)}&act_number=${this.profile.current_act || 1}`;
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();

                const map = this.currentMap;
                const list = this.buildStaffNpcsForMap(map);

                // 1. Featured Bladers fijos del mapa (Juez Curro, Comandante Vega, Kiko, Marcos, Vex...)
                (data.featured_bladers || []).forEach((fb) => {
                    let fx = Number(fb.pos_x);
                    let fy = Number(fb.pos_y);
                    if (fx < 1 || fx >= COLS - 1 || fy < 1 || fy >= ROWS - 1 || SOLID_TILES.has(map.grid[fy]?.[fx])) {
                        // Buscar casilla transitable segura en lugar de caer sobre agua/muros
                        const safeCandidates = [[16, 11], [15, 11], [6, 11], [10, 11], [10, 8], [8, 8]];
                        const found = safeCandidates.find(([sx, sy]) => !SOLID_TILES.has(map.grid[sy]?.[sx]));
                        fx = found ? found[0] : map.spawn.x;
                        fy = found ? found[1] : map.spawn.y;
                    }
                    list.push({
                        kind: 'featured',
                        featuredId: fb.id,
                        npcType: fb.npc_type,
                        storyRoleKey: fb.story_role_key || null,
                        avatarConfig: (fb.avatar_config && fb.avatar_config.skin) ? fb.avatar_config : null,
                        name: fb.display_name,
                        role: fb.title_role,
                        x: fx,
                        y: fy,
                        renderX: fx,
                        renderY: fy,
                        avatarSeed: fb.avatar_seed || ('fb_' + fb.id),
                        onFire: fb.npc_type === 'park_boss' || fb.npc_type === 'tournament_ace',
                        battleCry: (fb.dialogue_intro && fb.dialogue_intro[0]) ? fb.dialogue_intro[0] : fb.title_role,
                        dialogueIntro: fb.dialogue_intro || [fb.title_role],
                        defeated: Boolean(this.flags['defeated_featured_' + fb.id]),
                    });
                });

                // 2. Cameos reales de la comunidad SBBL con su Grito de Guerra real
                const waypoints = map.roamerWaypoints || [];
                (data.roamers || []).forEach((r, idx) => {
                    const wp = waypoints[idx % Math.max(1, waypoints.length)] || { x: 6 + idx * 2, y: 8 };
                    if (list.some(n => n.x === wp.x && n.y === wp.y)) return;
                    list.push({
                        kind: 'roamer',
                        roamerKey: r.roamer_key,
                        realUserId: r.real_user_id,
                        name: r.display_name,
                        role: `${r.region} · ${r.points_x3} pts`,
                        x: wp.x,
                        y: wp.y,
                        homeX: wp.x,
                        homeY: wp.y,
                        renderX: wp.x,
                        renderY: wp.y,
                        avatarSeed: r.avatar_seed || ('user_' + idx),
                        onFire: Boolean(r.on_fire),
                        battleCry: r.battle_cry || '¡3, 2, 1... Go Shoot!',
                        rarity: r.rarity || 'silver',
                        wanderTimer: 90 + idx * 45,
                    });
                });

                this.npcs = list;
                this.renderMapLabelsLayer(this.currentMap);
            } catch (_) {
                this.npcs = this.buildStaffNpcsForMap(this.currentMap);
                this.renderMapLabelsLayer(this.currentMap);
            }
        },

        async autosavePosition(extraFlags = null) {
            this.setSaveIndicator('GUARDANDO...');
            try {
                const payload = {
                    map_id: this.currentMap.id,
                    pos_x: this.player.x,
                    pos_y: this.player.y,
                };
                if (extraFlags) payload.flags = extraFlags;

                const res = await fetch(global.RPG_PLAY_BOOT.routes.save, {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                if (res.ok && data.profile) {
                    this.profile = data.profile;
                    this.flags = data.flags || this.flags;
                    this.refreshHud();
                    this.setSaveIndicator('☁ GUARDADO');
                }
            } catch (_) {
                this.setSaveIndicator('OFFLINE');
            }
        },

        setSaveIndicator(text) {
            const el = document.getElementById('hud-save-badge');
            if (el) el.textContent = text;
        },

        // =========================================================================
        // CONTROLES: TECLADO (WASD/FLECHAS + E/ESPACIO), D-PAD MÓVIL Y TAP EN MAPA
        // =========================================================================
        bindInputs() {
            window.addEventListener('keydown', (e) => {
                if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) return;

                const key = e.key.toLowerCase();
                if (['arrowup', 'arrowdown', 'arrowleft', 'arrowright', ' '].includes(key) || e.key === ' ') {
                    e.preventDefault();
                }

                if (key === 'e' || e.key === ' ' || key === 'enter') {
                    this.handleActionButton();
                    return;
                }

                this.keysDown[key] = true;
                this.player.path = [];
            });

            window.addEventListener('keyup', (e) => {
                delete this.keysDown[e.key.toLowerCase()];
            });

            // Tap / Click directo sobre el Canvas para caminar (BFS) e interactuar
            this.canvas.addEventListener('pointerdown', (e) => {
                if (this.isOverlayBlocking()) return;
                if (this.dialogue.active) {
                    this.advanceDialogue();
                    return;
                }

                const rect = this.canvas.getBoundingClientRect();
                const scaleX = this.canvas.width / rect.width;
                const scaleY = this.canvas.height / rect.height;
                const camX = this.camera ? this.camera.x : 0;
                const camY = this.camera ? this.camera.y : 0;
                const tx = Math.floor(((e.clientX - rect.left) * scaleX + camX) / TILE_SIZE);
                const ty = Math.floor(((e.clientY - rect.top) * scaleY + camY) / TILE_SIZE);

                if (tx < 0 || tx >= COLS || ty < 0 || ty >= ROWS) return;

                // Si tocó exactamente la casilla adyacente interactuable, interactuar ya
                const dist = Math.abs(tx - this.player.x) + Math.abs(ty - this.player.y);
                const targetObj = this.getEntityOrObjectAt(tx, ty);

                if (targetObj && dist <= 1) {
                    this.faceTowards(tx, ty);
                    this.triggerTarget(targetObj);
                    return;
                }

                // Si tocó un NPC/objeto lejano, caminar hasta una casilla adyacente libre e interactuar al llegar
                if (targetObj) {
                    const adj = this.findBestAdjacentTile(tx, ty);
                    if (adj) {
                        this.player.path = this.findPath(this.player.x, this.player.y, adj.x, adj.y);
                        this.player.pendingInteract = { x: tx, y: ty };
                    }
                    return;
                }

                // Caminar a casilla transitable (incluyendo portales)
                this.player.pendingInteract = null;
                this.player.path = this.findPath(this.player.x, this.player.y, tx, ty);
            });

            // Botones D-Pad táctil
            document.querySelectorAll('[data-dpad]').forEach((btn) => {
                const dir = btn.dataset.dpad;
                const start = (ev) => { ev.preventDefault(); this.dpadDir = dir; this.player.path = []; };
                const end = (ev) => { ev.preventDefault(); if (this.dpadDir === dir) this.dpadDir = null; };
                btn.addEventListener('pointerdown', start);
                btn.addEventListener('pointerup', end);
                btn.addEventListener('pointerleave', end);
                btn.addEventListener('pointercancel', end);
            });
        },

        handleActionButton() {
            if (this.isOverlayBlocking()) return;
            try { if (navigator.vibrate) navigator.vibrate(12); } catch (_) {}
            if (this.dialogue.active) {
                this.advanceDialogue();
                return;
            }
            const front = this.getFacingTile();
            const target = this.getEntityOrObjectAt(front.x, front.y);
            if (target) {
                this.triggerTarget(target);
            }
        },

        getFacingTile() {
            const d = { up: [0, -1], down: [0, 1], left: [-1, 0], right: [1, 0] }[this.player.dir] || [0, 1];
            return { x: this.player.x + d[0], y: this.player.y + d[1] };
        },

        faceTowards(tx, ty) {
            const dx = tx - this.player.x;
            const dy = ty - this.player.y;
            if (Math.abs(dx) >= Math.abs(dy)) {
                this.player.dir = dx >= 0 ? 'right' : 'left';
            } else {
                this.player.dir = dy >= 0 ? 'down' : 'up';
            }
        },

        isWalkable(x, y, ignoreNpcs = false) {
            if (!this.currentMap || x < 0 || x >= COLS || y < 0 || y >= ROWS) return false;
            const ch = this.currentMap.grid[y]?.[x];
            if (!ch || SOLID_TILES.has(ch)) return false;
            if (!ignoreNpcs && this.npcs.some(n => n.x === x && n.y === y)) return false;
            return true;
        },

        findBestAdjacentTile(tx, ty) {
            const dirs = [[0, 1], [0, -1], [-1, 0], [1, 0]];
            let best = null;
            let bestDist = 999;
            for (const [dx, dy] of dirs) {
                const nx = tx + dx;
                const ny = ty + dy;
                if (nx === this.player.x && ny === this.player.y) return { x: nx, y: ny };
                if (this.isWalkable(nx, ny)) {
                    const d = Math.abs(nx - this.player.x) + Math.abs(ny - this.player.y);
                    if (d < bestDist) {
                        bestDist = d;
                        best = { x: nx, y: ny };
                    }
                }
            }
            return best;
        },

        findPath(sx, sy, gx, gy) {
            if (!this.isWalkable(gx, gy)) return [];
            if (sx === gx && sy === gy) return [];
            const queue = [[sx, sy]];
            const cameFrom = new Map();
            const key = (x, y) => `${x},${y}`;
            cameFrom.set(key(sx, sy), null);

            while (queue.length) {
                const [cx, cy] = queue.shift();
                if (cx === gx && cy === gy) break;
                for (const [dx, dy] of [[0, 1], [0, -1], [-1, 0], [1, 0]]) {
                    const nx = cx + dx;
                    const ny = cy + dy;
                    const k = key(nx, ny);
                    if (!cameFrom.has(k) && this.isWalkable(nx, ny)) {
                        cameFrom.set(k, [cx, cy]);
                        queue.push([nx, ny]);
                    }
                }
            }

            if (!cameFrom.has(key(gx, gy))) return [];
            const path = [];
            let cur = [gx, gy];
            while (cur && !(cur[0] === sx && cur[1] === sy)) {
                path.unshift({ x: cur[0], y: cur[1] });
                cur = cameFrom.get(key(cur[0], cur[1]));
            }
            return path.slice(0, 35);
        },

        getEntityOrObjectAt(x, y) {
            const npc = this.npcs.find(n => n.x === x && n.y === y);
            if (npc) return { kind: 'npc', npc };

            const inter = (this.currentMap?.interactables || []).find(i => i.x === x && i.y === y);
            if (inter) return { kind: 'interactable', inter };

            return null;
        },

        // =========================================================================
        // LOOP PRINCIPAL (MOVIMIENTO, CAMEOS Y RENDER 16-BIT)
        // =========================================================================
        loop() {
            this.tick++;
            this.updateMovement();
            this.updateNpcWander();
            this.renderWorld();
            requestAnimationFrame(() => this.loop());
        },

        updateMovement() {
            // Interpolación suave hacia la casilla lógica
            const speed = 0.22;
            this.player.renderX += (this.player.x - this.player.renderX) * speed;
            this.player.renderY += (this.player.y - this.player.renderY) * speed;

            if (Math.abs(this.player.x - this.player.renderX) < 0.03) this.player.renderX = this.player.x;
            if (Math.abs(this.player.y - this.player.renderY) < 0.03) this.player.renderY = this.player.y;

            if (this.moveCooldown > 0) {
                this.moveCooldown--;
                return;
            }

            if (this.dialogue.active || this.isOverlayBlocking()) return;

            let dx = 0;
            let dy = 0;

            if (this.dpadDir === 'up' || this.keysDown['w'] || this.keysDown['arrowup']) { dy = -1; this.player.dir = 'up'; }
            else if (this.dpadDir === 'down' || this.keysDown['s'] || this.keysDown['arrowdown']) { dy = 1; this.player.dir = 'down'; }
            else if (this.dpadDir === 'left' || this.keysDown['a'] || this.keysDown['arrowleft']) { dx = -1; this.player.dir = 'left'; }
            else if (this.dpadDir === 'right' || this.keysDown['d'] || this.keysDown['arrowright']) { dx = 1; this.player.dir = 'right'; }
            else if (this.player.path.length > 0) {
                const next = this.player.path.shift();
                dx = next.x - this.player.x;
                dy = next.y - this.player.y;
                this.faceTowards(next.x, next.y);
            }

            if (dx !== 0 || dy !== 0) {
                const nx = this.player.x + dx;
                const ny = this.player.y + dy;

                if (this.isWalkable(nx, ny)) {
                    this.player.x = nx;
                    this.player.y = ny;
                    this.moveCooldown = 8;
                    Sfx.step();

                    // Comprobar si pisó un Portal a otro mapa
                    const portal = (this.currentMap.portals || []).find(p => p.x === nx && p.y === ny);
                    if (portal) {
                        this.player.path = [];
                        this.transitionToMap(portal.toMap, portal.toX, portal.toY);
                        return;
                    }

                    // Autosave ligero cada 14 pasos
                    this.stepsSinceAutosave++;
                    if (this.stepsSinceAutosave >= 14) {
                        this.stepsSinceAutosave = 0;
                        this.autosavePosition();
                    }
                } else {
                    this.player.path = [];
                }
            }

            // Si llegó al destino de un tap con interacción pendiente
            if (this.player.path.length === 0 && this.player.pendingInteract) {
                const t = this.player.pendingInteract;
                this.player.pendingInteract = null;
                if (Math.abs(t.x - this.player.x) + Math.abs(t.y - this.player.y) <= 1) {
                    this.faceTowards(t.x, t.y);
                    const obj = this.getEntityOrObjectAt(t.x, t.y);
                    if (obj) this.triggerTarget(obj);
                }
            }

            this.updateActionPrompt();
        },

        updateNpcWander() {
            this.npcs.forEach((n) => {
                n.renderX += (n.x - n.renderX) * 0.18;
                n.renderY += (n.y - n.renderY) * 0.18;

                if (n.kind !== 'roamer' || this.dialogue.active || this.isOverlayBlocking()) return;
                n.wanderTimer--;
                if (n.wanderTimer <= 0) {
                    n.wanderTimer = 110 + Math.floor(Math.random() * 120);
                    const dirs = [[0, 1], [0, -1], [1, 0], [-1, 0]];
                    const [dx, dy] = dirs[Math.floor(Math.random() * dirs.length)];
                    const nx = n.x + dx;
                    const ny = n.y + dy;
                    if (
                        Math.abs(nx - n.homeX) <= 2 &&
                        Math.abs(ny - n.homeY) <= 2 &&
                        !(nx === this.player.x && ny === this.player.y) &&
                        this.isWalkable(nx, ny)
                    ) {
                        n.x = nx;
                        n.y = ny;
                    }
                }
            });
        },

        updateActionPrompt() {
            const promptEl = document.getElementById('hud-interact-hint');
            if (!promptEl) return;
            const front = this.getFacingTile();
            const obj = this.getEntityOrObjectAt(front.x, front.y);
            if (!obj) {
                promptEl.classList.add('hidden');
                return;
            }
            const label = obj.kind === 'npc' ? `${obj.npc.name} (${obj.npc.role})` : obj.inter.label;
            promptEl.textContent = `[A / E] ${label}`;
            promptEl.classList.remove('hidden');
        },

        // =========================================================================
        // RENDERIZADO PIXEL ART 16-BIT DEL MUNDO Y BOCADILLOS DE LA COMUNIDAD
        // =========================================================================
        renderWorld() {
            const ctx = this.ctx;
            const map = this.currentMap;
            if (!ctx || !map) return;

            ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);

            // Actualizar cámara centrada en el jugador y sincronizar etiquetas DOM
            this.updateCamera();
            this.updateMapLabelsPositions(false);

            ctx.save();
            ctx.translate(-Math.round(this.camera.x), -Math.round(this.camera.y));

            // 1. Suelo y tiles del mapa
            for (let y = 0; y < ROWS; y++) {
                const rowStr = map.grid[y] || '';
                for (let x = 0; x < COLS; x++) {
                    const ch = rowStr[x] || '.';
                    this.drawTile(ctx, ch, x, y, map.theme);
                }
            }

            // 1.b Estadios Beyblade 2x2 grandes con Beys girando y chocando en vivo
            this.drawStadiumArenas(ctx, map);

            // 2. Indicadores luminosos sobre portales + resaltado del objetivo interactuable frente al jugador
            (map.portals || []).forEach((p) => {
                const px = p.x * TILE_SIZE;
                const py = p.y * TILE_SIZE;
                const pulse = Math.sin(this.tick * 0.12) * 2;
                ctx.fillStyle = '#fde047';
                ctx.fillRect(px + 8, py + 8 + pulse, 8, 8);
                ctx.fillStyle = '#090d1c';
                ctx.fillRect(px + 10, py + 10 + pulse, 4, 4);
            });

            const facingTile = this.getFacingTile();
            const facingTarget = this.getEntityOrObjectAt(facingTile.x, facingTile.y);
            if (facingTarget) {
                const tx = facingTile.x * TILE_SIZE;
                const ty = facingTile.y * TILE_SIZE;
                const alpha = 0.55 + Math.sin(this.tick * 0.18) * 0.35;
                ctx.save();
                ctx.strokeStyle = `rgba(250, 204, 21, ${alpha.toFixed(2)})`;
                ctx.lineWidth = 2;
                ctx.strokeRect(tx + 1, ty + 1, TILE_SIZE - 2, TILE_SIZE - 2);
                ctx.restore();
            }

            // 3. Entidades ordenadas por eje Y (profundidad Top-Down)
            const entities = [
                ...this.npcs.map(n => ({ type: 'npc', y: n.renderY, data: n })),
                { type: 'player', y: this.player.renderY, data: this.player },
            ].sort((a, b) => a.y - b.y);

            const isPlayerWalking = Math.hypot(this.player.x - this.player.renderX, this.player.y - this.player.renderY) > 0.05;
            const walkFrame = isPlayerWalking ? ((Math.floor(this.tick / 5) % 2) + 1) : 0;

            entities.forEach((ent) => {
                if (ent.type === 'player') {
                    this.drawSpriteCharacter(ctx, ent.data.renderX, ent.data.renderY, this.profile.avatar_config, true, false, null, {
                        dir: this.player.dir,
                        walkFrame,
                    });
                } else {
                    const n = ent.data;
                    const cfg = n.avatarConfig || this.seedToAvatar(n.avatarSeed, n.npcType);
                    const npcWalk = Math.hypot(n.x - n.renderX, n.y - n.renderY) > 0.05 ? ((Math.floor(this.tick / 6) % 2) + 1) : 0;
                    this.drawSpriteCharacter(ctx, n.renderX, n.renderY, cfg, false, n.onFire, n.npcType, {
                        dir: 'down',
                        walkFrame: npcWalk,
                    });
                    // Emote Pixel Art sobre personajes con misión/evento activo
                    const emote = this.getNpcEmote(n);
                    if (emote) {
                        const ex = Math.floor(n.renderX * TILE_SIZE + 6);
                        const ey = Math.floor(n.renderY * TILE_SIZE - 24 + Math.sin(this.tick * 0.16) * 2);
                        ctx.fillStyle = '#020617';
                        ctx.fillRect(ex - 1, ey - 1, 14, 13);
                        ctx.fillStyle = emote.bg;
                        ctx.fillRect(ex, ey, 12, 11);
                        ctx.fillStyle = emote.fg;
                        ctx.font = 'bold 10px monospace';
                        ctx.fillText(emote.char, ex + 3, ey + 9);
                    }
                }
            });

            // 3.b Partículas ambientales según distrito (hojas en El Atillo, corrupción violeta en Frontera)
            this.drawAmbientFx(ctx, map);

            ctx.restore();
        },

        drawTile(ctx, ch, gx, gy, theme) {
            const x = gx * TILE_SIZE;
            const y = gy * TILE_SIZE;

            // Base de suelo según tema
            if (theme === 'park') {
                ctx.fillStyle = ((gx + gy) % 2 === 0) ? '#155e3b' : '#166534';
            } else if (theme === 'bodegon') {
                ctx.fillStyle = ((gx + gy) % 2 === 0) ? '#3f2718' : '#4a2e1b';
            } else if (theme === 'frontier') {
                ctx.fillStyle = ((gx + gy) % 2 === 0) ? '#1e1b2e' : '#26213b';
            } else {
                ctx.fillStyle = ((gx + gy) % 2 === 0) ? '#334155' : '#3b495e';
            }
            ctx.fillRect(x, y, TILE_SIZE, TILE_SIZE);

            if (ch === ',') {
                // Camino de albero gaditano
                ctx.fillStyle = '#b45309';
                ctx.fillRect(x, y, TILE_SIZE, TILE_SIZE);
                ctx.fillStyle = '#d97706';
                ctx.fillRect(x + 2, y + 2, TILE_SIZE - 4, TILE_SIZE - 4);
            } else if (ch === 'c') {
                // Alfombra real carmesí
                ctx.fillStyle = '#991b1b';
                ctx.fillRect(x, y, TILE_SIZE, TILE_SIZE);
                ctx.fillStyle = '#f59e0b';
                ctx.fillRect(x, y, 2, TILE_SIZE);
                ctx.fillRect(x + TILE_SIZE - 2, y, 2, TILE_SIZE);
            } else if (ch === '#') {
                // Muralla del Reino con almenas
                ctx.fillStyle = '#1e293b';
                ctx.fillRect(x, y, TILE_SIZE, TILE_SIZE);
                ctx.fillStyle = '#475569';
                ctx.fillRect(x + 1, y + 1, TILE_SIZE - 2, 10);
                ctx.fillStyle = '#64748b';
                ctx.fillRect(x + 2, y + 13, 9, 8);
                ctx.fillRect(x + 13, y + 13, 9, 8);
            } else if (ch === 'B') {
                // Fachada andaluza encalada con tejado
                ctx.fillStyle = '#7c2d12';
                ctx.fillRect(x, y, TILE_SIZE, 8);
                ctx.fillStyle = '#f1f5f9';
                ctx.fillRect(x, y + 8, TILE_SIZE, 16);
                ctx.fillStyle = '#0f172a';
                ctx.fillRect(x + 8, y + 12, 8, 8);
            } else if (ch === 'T') {
                // Palmera / Árbol de Jerez
                ctx.fillStyle = '#78350f';
                ctx.fillRect(x + 9, y + 12, 6, 11);
                ctx.fillStyle = '#15803d';
                ctx.fillRect(x + 3, y + 3, 18, 12);
                ctx.fillStyle = '#22c55e';
                ctx.fillRect(x + 6, y + 1, 12, 8);
            } else if (ch === 'W') {
                // Fuente / Agua animada
                const wave = (Math.floor(this.tick / 15) + gx) % 2 === 0;
                ctx.fillStyle = '#0284c7';
                ctx.fillRect(x, y, TILE_SIZE, TILE_SIZE);
                ctx.fillStyle = wave ? '#38bdf8' : '#7dd3fc';
                ctx.fillRect(x + 4, y + 6, 8, 3);
                ctx.fillRect(x + 12, y + 15, 7, 3);
            } else if (ch === 'K') {
                // Mostrador de Tienda / Grada: en El Bodegón (lado izquierdo) lleva tapete azul/dorado de tienda
                ctx.fillStyle = '#78350f';
                ctx.fillRect(x + 1, y + 2, TILE_SIZE - 2, TILE_SIZE - 3);
                if (theme === 'bodegon' && gx <= 8 && gy === 3) {
                    ctx.fillStyle = '#1d4ed8';
                    ctx.fillRect(x + 2, y + 3, TILE_SIZE - 4, 9);
                    ctx.fillStyle = '#facc15';
                    ctx.fillRect(x + 2, y + 12, TILE_SIZE - 4, 2);
                    // Cápsulas/cajas en el mostrador
                    ctx.fillStyle = '#e0f2fe';
                    ctx.fillRect(x + 6, y + 5, 4, 4);
                    ctx.fillStyle = '#f97316';
                    ctx.fillRect(x + 14, y + 5, 4, 4);
                } else {
                    ctx.fillStyle = '#b45309';
                    ctx.fillRect(x + 2, y + 4, TILE_SIZE - 4, 8);
                }
            } else if (ch === 'A') {
                // Yunque de Forja (+0 a +5) con acero y chispas animadas
                ctx.fillStyle = '#431407';
                ctx.fillRect(x + 2, y + 14, TILE_SIZE - 4, 8);
                ctx.fillStyle = '#475569';
                ctx.fillRect(x + 3, y + 6, TILE_SIZE - 6, 9);
                ctx.fillStyle = '#94a3b8';
                ctx.fillRect(x + 2, y + 4, TILE_SIZE - 4, 4);
                // Brasas y chispas animadas
                const spark = (Math.floor(this.tick / 6) + gx) % 3;
                ctx.fillStyle = '#f97316';
                ctx.fillRect(x + 6 + spark * 4, y + 2, 3, 2);
                ctx.fillStyle = '#fde047';
                ctx.fillRect(x + 14 - spark * 3, y + 1, 2, 2);
            } else if (ch === 'M') {
                // Tablón / Cartel de Madera con pergamino
                ctx.fillStyle = '#78350f';
                ctx.fillRect(x + 9, y + 13, 6, 10);
                ctx.fillRect(x + 2, y + 2, 20, 13);
                ctx.fillStyle = '#fef3c7';
                ctx.fillRect(x + 4, y + 4, 16, 9);
                ctx.fillStyle = '#dc2626';
                ctx.fillRect(x + 6, y + 6, 12, 2);
            } else if (ch === 'R') {
                // Banco Técnico de Reparación (Caja roja/acero con llave)
                ctx.fillStyle = '#334155';
                ctx.fillRect(x + 2, y + 4, 20, 17);
                ctx.fillStyle = '#dc2626';
                ctx.fillRect(x + 3, y + 5, 18, 8);
                ctx.fillStyle = '#f8fafc';
                ctx.fillRect(x + 8, y + 8, 8, 2);
            } else if (ch === 'S') {
                // Pedestal base del estadio 2x2 (la arena circular y Beys girando los dibuja drawStadiumArenas)
                ctx.fillStyle = '#1e293b';
                ctx.fillRect(x, y, TILE_SIZE, TILE_SIZE);
            } else if (ch === 'G') {
                // Portón Norte de las Murallas
                ctx.fillStyle = '#0f172a';
                ctx.fillRect(x, y, TILE_SIZE, TILE_SIZE);
                ctx.fillStyle = '#f59e0b';
                for (let bx = 3; bx < TILE_SIZE; bx += 6) {
                    ctx.fillRect(x + bx, y, 3, TILE_SIZE);
                }
            } else if (ch === 'P') {
                ctx.fillStyle = 'rgba(250, 204, 21, 0.22)';
                ctx.fillRect(x, y, TILE_SIZE, TILE_SIZE);
            }
        },

        /**
         * Dibuja los Estadios Beyblade 2x2 (48x48 px) bien diferenciados con riel dentado,
         * bolsillos en las esquinas, insignia superior y 2 Beys girando y chocando dentro en tiempo real.
         */
        drawStadiumArenas(ctx, map) {
            const arenas = map.stadiumArenas || [];
            arenas.forEach((st, idx) => {
                const px = st.x * TILE_SIZE;
                const py = st.y * TILE_SIZE;
                const size = TILE_SIZE * 2; // 48x48 px
                const cx = px + TILE_SIZE;
                const cy = py + TILE_SIZE;

                const ringColor = st.kind === 'corrupt'
                    ? '#c084fc'
                    : (st.kind === 'tournament' ? '#facc15' : (st.kind === 'xtreme' ? '#22d3ee' : '#38bdf8'));
                const rimShadow = st.kind === 'corrupt' ? '#581c87' : '#0f172a';

                ctx.save();

                // Carcasa cuadrada exterior con bisel y 4 bolsillos (Over Pockets)
                ctx.fillStyle = '#020617';
                ctx.fillRect(px + 1, py + 1, size - 2, size - 2);
                ctx.strokeStyle = ringColor;
                ctx.lineWidth = 2;
                ctx.strokeRect(px + 2, py + 2, size - 4, size - 4);

                // Bolsillos de esquina
                ctx.fillStyle = rimShadow;
                ctx.fillRect(px + 3, py + 3, 8, 8);
                ctx.fillRect(px + size - 11, py + 3, 8, 8);
                ctx.fillRect(px + 3, py + size - 11, 8, 8);
                ctx.fillRect(px + size - 11, py + size - 11, 8, 8);

                // Plato cóncavo circular grande
                ctx.beginPath();
                ctx.arc(cx, cy, 19, 0, Math.PI * 2);
                ctx.fillStyle = st.kind === 'corrupt' ? '#1e1035' : '#0b1324';
                ctx.fill();
                ctx.lineWidth = 2;
                ctx.strokeStyle = ringColor;
                ctx.stroke();

                // Riel dentado X-Line interior
                for (let d = 0; d < 16; d++) {
                    const da = (Math.PI * 2 * d) / 16;
                    const dx = Math.round(cx + Math.cos(da) * 15);
                    const dy = Math.round(cy + Math.sin(da) * 15);
                    ctx.fillStyle = ringColor;
                    ctx.fillRect(dx - 1, dy - 1, 2, 2);
                }

                // 2 Beyblades animados orbitando y chocando dentro del estadio
                const t = this.tick * 0.13 + idx * 1.7;
                const clashWave = Math.abs(Math.sin(t * 0.55));
                const orbitR = 3 + clashWave * 8;

                const b1x = Math.round(cx + Math.cos(t) * orbitR);
                const b1y = Math.round(cy + Math.sin(t) * orbitR);
                const b2x = Math.round(cx - Math.cos(t) * orbitR);
                const b2y = Math.round(cy - Math.sin(t) * orbitR);

                // Estelas circulares
                ctx.fillStyle = 'rgba(34, 211, 238, 0.35)';
                ctx.fillRect(b1x - 3, b1y - 3, 6, 6);
                ctx.fillStyle = 'rgba(244, 63, 94, 0.35)';
                ctx.fillRect(b2x - 3, b2y - 3, 6, 6);

                // Bey 1 (Cian/Oro)
                ctx.fillStyle = '#22d3ee';
                ctx.fillRect(b1x - 3, b1y - 3, 6, 6);
                ctx.fillStyle = '#fde047';
                ctx.fillRect(b1x - 1, b1y - 1, 2, 2);

                // Bey 2 (Rojo/Plata)
                ctx.fillStyle = '#f43f5e';
                ctx.fillRect(b2x - 3, b2y - 3, 6, 6);
                ctx.fillStyle = '#f8fafc';
                ctx.fillRect(b2x - 1, b2y - 1, 2, 2);

                // Chispa periódica cuando los 2 Beys se cruzan en el centro
                if (orbitR < 4.4) {
                    ctx.fillStyle = '#fde047';
                    ctx.fillRect(cx - 4, cy - 1, 8, 2);
                    ctx.fillRect(cx - 1, cy - 4, 2, 8);
                }

                ctx.restore();
            });
        },

        drawExitSignposts() {
            // Reemplazado por capa DOM nítida (#overworld-labels-layer) para evitar distorsión en PC.
        },

        drawAmbientFx(ctx, map) {
            const worldW = COLS * TILE_SIZE;
            const worldH = ROWS * TILE_SIZE;
            if (map.theme === 'park') {
                // Hojas suaves cayendo en el Jardín Escénico El Atillo
                ctx.fillStyle = 'rgba(134, 239, 172, 0.55)';
                for (let i = 0; i < 8; i++) {
                    const lx = (i * 73 + Math.floor(this.tick * 0.4)) % worldW;
                    const ly = (i * 47 + Math.floor(this.tick * 0.6)) % worldH;
                    ctx.fillRect(lx, ly, 3, 2);
                }
            } else if (map.theme === 'frontier') {
                // Partículas violetas del Equipo Aberración en la Frontera Norte
                ctx.fillStyle = 'rgba(192, 132, 252, 0.55)';
                for (let i = 0; i < 10; i++) {
                    const mx = (i * 59 + Math.floor(Math.sin(this.tick * 0.04 + i) * 14)) % worldW;
                    const my = (worldH - ((i * 41 + this.tick) % worldH));
                    ctx.fillRect(mx, my, 2, 2);
                }
            }
        },

        drawSpriteCharacter(ctx, gx, gy, cfg, isPlayer, onFire = false, npcType = null, animOpts = {}) {
            const px = Math.floor(gx * TILE_SIZE);
            const py = Math.floor(gy * TILE_SIZE) - 6;

            // Aura On Fire (+15% podio real SBBL) o Jefe
            if (onFire) {
                const pulse = (Math.floor(this.tick / 6) % 2 === 0);
                ctx.fillStyle = pulse ? 'rgba(249, 115, 22, 0.45)' : 'rgba(250, 204, 21, 0.35)';
                ctx.fillRect(px - 2, py + 4, TILE_SIZE + 4, TILE_SIZE);
            }

            if (this.loader) {
                this.loader.drawPaperDoll(ctx, cfg, px, py - 2, 1, animOpts);
            }

            // Indicador sobre el jugador o rol especial
            if (isPlayer) {
                ctx.fillStyle = '#22d3ee';
                ctx.fillRect(px + 9, py - 4, 6, 3);
            } else if (npcType === 'park_boss' || npcType === 'tournament_ace') {
                ctx.fillStyle = '#ef4444';
                ctx.fillRect(px + 8, py - 5, 8, 4);
            } else if (npcType === 'judge') {
                ctx.fillStyle = '#f59e0b';
                ctx.fillRect(px + 8, py - 5, 8, 4);
            }
        },

        drawSpeechBubble(ctx, npc) {
            const text = npc.battleCry.length > 36 ? npc.battleCry.slice(0, 35) + '…' : npc.battleCry;
            const label = (npc.onFire ? '🔥 ' : '') + npc.name + ': "' + text + '"';

            ctx.save();
            ctx.font = '12px VT323, monospace';
            const w = Math.min(240, Math.max(84, ctx.measureText(label).width + 12));
            const h = 18;
            let bx = Math.floor(npc.renderX * TILE_SIZE + TILE_SIZE / 2 - w / 2);
            let by = Math.floor(npc.renderY * TILE_SIZE - 26);

            const worldW = COLS * TILE_SIZE;
            bx = Math.max(4, Math.min(worldW - w - 4, bx));
            by = Math.max(4, by);

            ctx.fillStyle = 'rgba(2, 6, 23, 0.92)';
            ctx.fillRect(bx, by, w, h);
            ctx.strokeStyle = npc.onFire ? '#f97316' : '#cbd5e1';
            ctx.lineWidth = 1.5;
            ctx.strokeRect(bx, by, w, h);

            ctx.fillStyle = npc.onFire ? '#fed7aa' : '#f8fafc';
            ctx.fillText(label, bx + 5, by + 13);
            ctx.restore();
        },

        seedToAvatar(seed = 'npc', npcType = null) {
            let h = 0;
            const s = String(seed);
            for (let i = 0; i < s.length; i++) h = ((h << 5) - h + s.charCodeAt(i)) | 0;
            h = Math.abs(h);

            const skins = ['tone_1', 'tone_2', 'tone_3', 'tone_4', 'tone_5'];
            const hairs = ['spiky', 'bob', 'ponytail', 'cap', 'short'];
            const hairCols = ['#1f2937', '#f59e0b', '#dc2626', '#2563eb', '#e2e8f0'];
            const outfits = ['street', 'jacket', 'hoodie', 'pro'];
            const outfitCols = ['#ef4444', '#06b6d4', '#eab308', '#8b5cf6', '#10b981'];

            if (npcType === 'shop_clerk') {
                return {
                    skin: 'tone_2',
                    hairStyle: 'cap',
                    hairColor: '#f59e0b',
                    outfitStyle: 'pro',
                    outfitColor: '#2563eb',
                    accessory: 'none',
                };
            }
            if (npcType === 'forge_smith') {
                return {
                    skin: 'tone_3',
                    hairStyle: 'short',
                    hairColor: '#1f2937',
                    outfitStyle: 'jacket',
                    outfitColor: '#ea580c',
                    accessory: 'visor',
                };
            }
            if (npcType === 'repair_tech') {
                return {
                    skin: 'tone_1',
                    hairStyle: 'cap',
                    hairColor: '#10b981',
                    outfitStyle: 'pro',
                    outfitColor: '#059669',
                    accessory: 'none',
                };
            }

            if (npcType === 'friend_dani') {
                return {
                    skin: 'tone_2',
                    hairStyle: 'spiky',
                    hairColor: '#f59e0b',
                    outfitStyle: 'hoodie',
                    outfitColor: '#06b6d4',
                    accessory: 'scarf',
                };
            }
            if (npcType === 'descarriado' || npcType === 'corrupt_judge') {
                return {
                    skin: 'tone_1',
                    hairStyle: npcType === 'corrupt_judge' ? 'short' : 'spiky',
                    hairColor: '#a855f7',
                    outfitStyle: 'jacket',
                    outfitColor: npcType === 'corrupt_judge' ? '#581c87' : '#7e22ce',
                    accessory: 'visor',
                };
            }

            return {
                skin: skins[h % skins.length],
                hairStyle: npcType === 'judge' ? 'short' : hairs[(h >> 2) % hairs.length],
                hairColor: hairCols[(h >> 4) % hairCols.length],
                outfitStyle: npcType === 'judge' ? 'pro' : outfits[(h >> 6) % outfits.length],
                outfitColor: npcType === 'park_boss' ? '#dc2626' : (npcType === 'judge' ? '#f59e0b' : outfitCols[(h >> 8) % outfitCols.length]),
                accessory: npcType === 'park_boss' ? 'scarf' : (npcType === 'tournament_ace' ? 'visor' : 'none'),
            };
        },

        getNpcEmote(n) {
            if (!n) return null;
            if (n.storyRoleKey === 'friend_partner') {
                if (!this.flags.story_stance) return { char: '!', bg: '#f59e0b', fg: '#090d1c' };
                if (!this.flags.sq_dani_done) return { char: '?', bg: '#06b6d4', fg: '#090d1c' };
            }
            if (n.storyRoleKey === 'hq_judge' && !this.flags.talked_hq_judge) {
                return { char: '!', bg: '#f59e0b', fg: '#090d1c' };
            }
            if (n.storyRoleKey === 'park_judge' && !this.flags.boss_jerez_parque_defeated) {
                return { char: '!', bg: '#ef4444', fg: '#ffffff' };
            }
            if ((n.storyRoleKey === 'plaza_judge' || n.storyRoleKey === 'plaza_mentor') && !this.flags.sq_marcos_unlocked) {
                return { char: '?', bg: '#38bdf8', fg: '#090d1c' };
            }
            if (n.kind === 'staff' && n.actionType === 'workshop_anvil' && !this.flags.sq_blas_unlocked) {
                return { char: '?', bg: '#fb923c', fg: '#090d1c' };
            }
            if (n.storyRoleKey === 'frontier_spy' && !this.flags.aberracion_vex_defeated) {
                const hasSeal = (Number(this.profile?.seals || 0) >= 1) || Boolean(this.flags?.jerez_tournament_champion);
                return hasSeal ? { char: '!', bg: '#a855f7', fg: '#ffffff' } : { char: '…', bg: '#475569', fg: '#e2e8f0' };
            }
            return null;
        },

        // =========================================================================
        // INTERACCIONES DEL MUNDO (NPCs, ESTADIOS, BODEGÓN, TORNEO, FRONTERA)
        // =========================================================================
        triggerTarget(target) {
            Sfx.confirm();
            if (target.kind === 'npc') {
                const n = target.npc;
                if (n.kind === 'staff') {
                    if (n.actionType === 'workshop_anvil' && !this.flags.sq_blas_unlocked) {
                        this.flags.sq_blas_unlocked = 'true';
                        this.autosavePosition({ sq_blas_unlocked: 'true' });
                        Sfx.questUnlock();
                        this.toast('⭐ Misión Secundaria desbloqueada: El Secreto del Acero Gaditano');
                    }
                    if (n.actionType === 'shop_counter' || n.actionType === 'workshop_anvil') {
                        this.openBodegonModal(n.actionType === 'workshop_anvil' ? 'workshop' : 'shop');
                    } else if (n.actionType === 'repair_bench') {
                        this.repairTeamAction();
                    } else if (n.actionType === 'friend_guide') {
                        this.interactWithFriendDani();
                    }
                    return;
                }
                if (n.kind === 'featured') {
                    if (n.storyRoleKey === 'friend_partner') {
                        this.interactWithFriendDani();
                        return;
                    }

                    // Bloqueo del espía en la Frontera Norte hasta ganar el Torneo Real de Jerez
                    const isSpy = n.storyRoleKey === 'frontier_spy'
                        || n.avatarSeed === 'aberracion_vex'
                        || (this.currentMap?.id === 'jerez_frontera' && n.npcType === 'tournament_ace');
                    const hasWonTournament = (Number(this.profile?.seals || 0) >= 1)
                        || Boolean(this.flags?.jerez_tournament_champion);

                    if (isSpy && !hasWonTournament) {
                        Sfx.alert();
                        this.startDialogue({
                            speaker: n.name,
                            role: n.role || 'Infiltrado · Portón Norte',
                            avatarConfig: n.avatarConfig || this.seedToAvatar(n.avatarSeed, n.npcType),
                            lines: [
                                '¡Tsk! ¿Un aspirante sin el Sello Real viene a interrogarme frente al Portón Norte?',
                                'No pienso perder el tiempo contigo. Demuestra primero que puedes derrotar a todos en la Copa Real del Estadio Real de Jerez.',
                                'Solo cuando tengas el Sello Real en la mano aceptaré tu duelo aquí.',
                            ],
                        });
                        return;
                    }

                    // Diálogos reactivos para Juez de Sede y Árbitros/Mentores de Plaza
                    let lines = [...(n.dialogueIntro || [n.role])];
                    if (n.storyRoleKey === 'hq_judge') {
                        if (!this.flags.talked_hq_judge) {
                            this.flags.talked_hq_judge = 'true';
                            this.autosavePosition({ talked_hq_judge: 'true' });
                            Sfx.questUnlock();
                        }
                        if (this.flags.aberracion_vex_defeated) {
                            const spyName = this.getStoryName('frontier_spy', 'Espía Vex');
                            lines = [
                                `¿Así que esa silueta misteriosa se llevó a ${spyName} justo cuando iba a revelar quién paga en BCN?`,
                                'Esto confirma mis sospechas: no actúan solos. Gracias por defender Jerez; prepararemos la expedición hacia Sevilla.',
                            ];
                        } else if (hasWonTournament) {
                            lines = [
                                '¡Enhorabuena por conquistar el Sello Real de Jerez!',
                                'Nuestros vigilantes detectaron a un infiltrado atrapado en la Frontera Norte. Ve a enfrentarte a él y descúbrenos qué trama ese grupo de BCN.',
                            ];
                        }
                    } else if (n.storyRoleKey === 'plaza_judge' || n.storyRoleKey === 'plaza_mentor') {
                        if (!this.flags.sq_marcos_unlocked) {
                            this.flags.sq_marcos_unlocked = 'true';
                            this.autosavePosition({ sq_marcos_unlocked: 'true' });
                            Sfx.questUnlock();
                            this.toast('⭐ Misión Secundaria desbloqueada: Pistas del Escándalo de BCN');
                        }
                        if (hasWonTournament) {
                            lines = [
                                '¡El nuevo Campeón de Jerez en persona! Qué espectáculo diste en el Estadio Real.',
                                'Si aún quieres echarnos un duelo de práctica, aquí tienes mi lanzador listo.',
                            ];
                        }
                    }

                    this.startDialogue({
                        speaker: n.name,
                        role: n.role,
                        avatarConfig: n.avatarConfig || this.seedToAvatar(n.avatarSeed, n.npcType),
                        lines,
                        actionButton: {
                            label: '⚔️ RETAR A DUELO 3on3',
                            onClick: () => this.challengeNpc({ featured_id: n.featuredId }, this.currentMap.stadium, true),
                        },
                    });
                } else {
                    const fireLine = n.onFire ? ' 🔥 ¡Está ON FIRE por hacer podio reciente en la SBBL (+15% stats)!' : '';
                    this.startDialogue({
                        speaker: n.name,
                        role: `Blader Real SBBL · ${n.role}`,
                        avatarSeed: n.avatarSeed,
                        lines: [
                            `"${n.battleCry}"`,
                            `Te cruzas con ${n.name} (${n.role}).${fireLine}`,
                        ],
                        actionButton: {
                            label: '⚔️ RETAR Y RECLUTAR',
                            onClick: () => this.challengeNpc({ roamer_key: n.roamerKey }, this.currentMap.stadium, true),
                        },
                    });
                }
                return;
            }

            const inter = target.inter;
            if (inter.type === 'wanted_board') {
                if (this.globalSettings?.features?.wanted_posters !== false) {
                    this.openBountiesModal();
                } else {
                    this.startDialogue({
                        speaker: inter.label,
                        role: 'Crónicas de Jerez',
                        avatarSeed: 'sign_board',
                        lines: inter.lines || [inter.label],
                    });
                }
            } else if (inter.type === 'sign') {
                this.startDialogue({
                    speaker: inter.label,
                    role: 'Crónicas de Jerez',
                    avatarSeed: 'sign_board',
                    lines: inter.lines || [inter.label],
                });
            } else if (inter.type === 'street_stadium') {
                this.quickStreetEncounter(inter.stadium || 'street');
            } else if (inter.type === 'shop_counter' || inter.type === 'workshop_anvil') {
                this.openBodegonModal(inter.type === 'workshop_anvil' ? 'workshop' : 'shop');
            } else if (inter.type === 'repair_bench') {
                this.repairTeamAction();
            } else if (inter.type === 'tournament_desk') {
                this.promptStartTournament();
            } else if (inter.type === 'north_gate') {
                this.transitionToMap(inter.toMap || 'sevilla_alameda', 10, 11);
            }
        },

        // =========================================================================
        // SISTEMA DE DIÁLOGOS CON RETRATO PIXEL ART Y VELOCIDAD CONFIGURABLE
        // =========================================================================
        startDialogue({ speaker, role = '', avatarSeed = null, avatarConfig = null, lines = [], choices = null, actionButton = null, onFinish = null }) {
            this.dialogue = {
                active: true,
                speaker,
                role,
                avatarSeed,
                avatarConfig: avatarConfig || this.seedToAvatar(avatarSeed || speaker),
                lines: lines.length ? lines : ['...'],
                lineIdx: 0,
                charIdx: 0,
                timer: null,
                choices,
                actionButton,
                onFinish,
            };

            document.getElementById('dlg-box').classList.remove('hidden');
            document.getElementById('dlg-choices')?.classList.add('hidden');
            document.getElementById('dlg-speaker').textContent = speaker;
            document.getElementById('dlg-role').textContent = role;

            const pCanvas = document.getElementById('dlg-portrait-canvas');
            const pCtx = pCanvas.getContext('2d');
            pCtx.clearRect(0, 0, pCanvas.width, pCanvas.height);
            if (this.loader) {
                this.loader.drawPaperDoll(pCtx, this.dialogue.avatarConfig, 0, 0, 2);
            }

            this.typeCurrentDialogueLine();
        },

        typeCurrentDialogueLine() {
            clearInterval(this.dialogue.timer);
            const full = String(this.dialogue.lines[this.dialogue.lineIdx] || '');
            const textEl = document.getElementById('dlg-text');
            const actBtn = document.getElementById('dlg-action-btn');
            const choicesBox = document.getElementById('dlg-choices');
            actBtn.classList.add('hidden');
            if (choicesBox) choicesBox.classList.add('hidden');
            textEl.textContent = '';
            this.dialogue.charIdx = 0;

            const speedMap = { slow: 50, normal: 24, fast: 8 };
            const delay = speedMap[this.userSettings?.text_speed || 'normal'] || 24;

            this.dialogue.timer = setInterval(() => {
                this.dialogue.charIdx++;
                textEl.textContent = full.slice(0, this.dialogue.charIdx);
                if (this.dialogue.charIdx % 3 === 0) Sfx.talk();
                if (this.dialogue.charIdx >= full.length) {
                    clearInterval(this.dialogue.timer);
                    this.dialogue.timer = null;
                    this.showDialogueActionIfLast();
                }
            }, delay);
        },

        showDialogueActionIfLast() {
            const isLast = this.dialogue.lineIdx >= this.dialogue.lines.length - 1;
            const actBtn = document.getElementById('dlg-action-btn');
            const choicesBox = document.getElementById('dlg-choices');
            if (isLast && Array.isArray(this.dialogue.choices) && this.dialogue.choices.length && choicesBox) {
                choicesBox.innerHTML = '';
                this.dialogue.choices.forEach((ch) => {
                    const b = document.createElement('button');
                    b.type = 'button';
                    b.className = 'pixel-btn pixel-btn-cyan text-[8px] py-1.5 px-2.5';
                    b.textContent = ch.label;
                    b.onclick = (ev) => {
                        ev.stopPropagation();
                        Sfx.confirm();
                        this.closeDialogue();
                        if (ch.onClick) ch.onClick();
                    };
                    choicesBox.appendChild(b);
                });
                choicesBox.classList.remove('hidden');
            }
            if (isLast && this.dialogue.actionButton) {
                actBtn.textContent = this.dialogue.actionButton.label;
                actBtn.onclick = () => {
                    const cb = this.dialogue.actionButton.onClick;
                    this.closeDialogue();
                    if (cb) cb();
                };
                actBtn.classList.remove('hidden');
            }
        },

        advanceDialogue() {
            if (!this.dialogue.active) return;
            const full = String(this.dialogue.lines[this.dialogue.lineIdx] || '');
            if (this.dialogue.timer) {
                clearInterval(this.dialogue.timer);
                this.dialogue.timer = null;
                document.getElementById('dlg-text').textContent = full;
                this.showDialogueActionIfLast();
                return;
            }
            // Si hay decisiones pendientes en la última línea, esperar a que el jugador elija
            const isLast = this.dialogue.lineIdx >= this.dialogue.lines.length - 1;
            if (isLast && Array.isArray(this.dialogue.choices) && this.dialogue.choices.length) {
                return;
            }
            if (this.dialogue.lineIdx < this.dialogue.lines.length - 1) {
                this.dialogue.lineIdx++;
                this.typeCurrentDialogueLine();
            } else {
                const cb = this.dialogue.onFinish;
                this.closeDialogue();
                if (cb) cb();
            }
        },

        // =========================================================================
        // PRÓLOGO ANIMADO: EQUIPO ABERRACIÓN Y LAS MURALLAS DEL REINO
        // =========================================================================
        openPrologue() {
            const modal = document.getElementById('modal-prologue');
            modal.classList.remove('hidden');
            modal.classList.add('flex');

            const c = document.getElementById('prologue-canvas');
            const ctx = c.getContext('2d');
            c.width = 240;
            c.height = 110;
            ctx.imageSmoothingEnabled = false;

            let frame = 0;
            clearInterval(this._prologueTimer);
            this._prologueTimer = setInterval(() => {
                frame++;
                // Cielo tormentoso corrupto sobre las Murallas
                ctx.fillStyle = '#0f0722';
                ctx.fillRect(0, 0, 240, 110);
                ctx.fillStyle = '#3b0764';
                ctx.fillRect(0, 28, 240, 32);

                // Relámpago violeta del Equipo Aberración
                if (frame % 45 < 4) {
                    ctx.fillStyle = '#e879f9';
                    ctx.fillRect(110, 0, 4, 58);
                    ctx.fillRect(114, 30, 6, 30);
                }

                // Murallas cerrándose
                ctx.fillStyle = '#334155';
                ctx.fillRect(0, 56, 240, 54);
                for (let x = 0; x < 240; x += 16) {
                    ctx.fillRect(x, 48, 10, 8);
                }
                const gateDrop = Math.min(34, Math.floor(frame / 2));
                ctx.fillStyle = '#f59e0b';
                ctx.fillRect(102, 56, 36, gateDrop);
            }, 50);
        },

        async finishPrologue() {
            clearInterval(this._prologueTimer);
            const modal = document.getElementById('modal-prologue');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            this.flags.prologue_seen = 'true';
            Sfx.confirm();
            await this.autosavePosition({ prologue_seen: 'true' });

            // Tras el prólogo, entra Dani automáticamente para contar lo ocurrido con el Blader Descarriado y guiarte
            if (!this.flags.intro_friend_seen) {
                this.playCinematic('dani_intro');
            }
        },

        // =========================================================================
        // MOTOR DE CINEMÁTICAS PIXEL ART 16-BIT + AMIGO/RIVAL DANI
        // =========================================================================
        cinematic: {
            active: false,
            key: null,
            steps: [],
            idx: 0,
            timer: null,
            frame: 0,
        },
        pendingCinematicKey: null,

        interactWithFriendDani() {
            const friendName = this.getStoryName('friend_partner', 'Dani');
            const friendAv = this.getStoryAvatar('friend_partner', 'friend_dani', 'friend_dani');
            const hqJudge = this.getStoryName('hq_judge', 'Juez Curro');

            if (!this.flags.sq_dani_unlocked) {
                this.flags.sq_dani_unlocked = 'true';
                this.autosavePosition({ sq_dani_unlocked: 'true' });
            }

            // Primera conversación interactiva con decisión del jugador
            if (!this.flags.story_stance) {
                this.startDialogue({
                    speaker: friendName,
                    role: 'Compañero y Rival · Jerez',
                    avatarConfig: friendAv,
                    lines: [
                        'Todavía me hierve la sangre pensando en ese torneo en BCN... ¡echar a chavales y comprar al árbitro para ganar con su regla de Wizard Rod!',
                        'Dime una cosa: ¿cómo crees que debemos plantar cara a gente con tanto dinero?',
                    ],
                    choices: [
                        {
                            label: '🛡️ Siempre jugando limpio',
                            onClick: () => {
                                this.flags.story_stance = 'honor';
                                this.autosavePosition({ story_stance: 'honor' });
                                this.startDialogue({
                                    speaker: friendName,
                                    role: 'Compañero y Rival · Jerez',
                                    avatarConfig: friendAv,
                                    lines: [
                                        '¡Tienes razón! Si nos rebajamos a sus trampas, habrán ganado. Empieza hablando con ' + hqJudge + ' en el edificio Este.',
                                    ],
                                });
                            },
                        },
                        {
                            label: '🔥 Les venceremos en su terreno',
                            onClick: () => {
                                this.flags.story_stance = 'fierce';
                                this.autosavePosition({ story_stance: 'fierce' });
                                this.startDialogue({
                                    speaker: friendName,
                                    role: 'Compañero y Rival · Jerez',
                                    avatarConfig: friendAv,
                                    lines: [
                                        '¡Esa es la actitud! Les demostraremos que el dinero no compra el pulso. Pásate primero por la Sede de ' + hqJudge + ' (edificio Este).',
                                    ],
                                });
                            },
                        },
                    ],
                });
                return;
            }

            const quests = this.getAct1Quests();
            const nextQ = quests.find(q => !q.done);
            const reactLine = this.flags.aberracion_vex_defeated
                ? 'Esa silueta en la Frontera Norte me puso los pelos de punta... ¡Necesito entrenar mucho más para el Acto II!'
                : (nextQ
                    ? `🧭 Ahora mismo toca avanzar por aquí: ${nextQ.hint || nextQ.where}.`
                    : '🏆 ¡Menudo nivel tienes ya! ¿Echamos un combate amistoso?');

            this.startDialogue({
                speaker: friendName,
                role: 'Compañero y Rival · Jerez',
                avatarConfig: friendAv,
                lines: [
                    reactLine,
                    'Si quieres medir tu equipo contra el mío aquí mismo, ¡cuando quieras lanzamos!',
                ],
                actionButton: {
                    label: `⚔️ DUELO AMISTOSO CON ${friendName.toUpperCase()}`,
                    onClick: () => this.challengeNpc({ friendly_dani: true }, 'street', true),
                },
            });
        },

        getCinematicDefinition(key) {
            const pName = this.profile?.blader_name || 'Blader';
            const friendName = this.getStoryName('friend_partner', 'Dani');
            const hqJudge = this.getStoryName('hq_judge', 'Juez Curro');
            const parkJudge = this.getStoryName('park_judge', 'Comandante Vega');
            const spyName = this.getStoryName('frontier_spy', 'Espía Vex');

            if (key === 'dani_intro') {
                return {
                    title: 'ACTO I · REGRESO DE BARCELONA (BCN)',
                    flagKey: 'intro_friend_seen',
                    steps: [
                        {
                            scene: 'plaza_meet',
                            speaker: friendName,
                            role: 'Tu Compañero · Jerez',
                            avatarRole: 'friend_partner',
                            avatarType: 'friend_dani',
                            text: `¡${pName}! Acabo de bajarme del tren de BCN y estoy que echo humo... no te imaginas lo que han hecho en aquel torneo.`,
                        },
                        {
                            scene: 'descarriado_cheat',
                            speaker: friendName,
                            role: 'Flashback · Torneo en BCN',
                            avatarType: 'descarriado',
                            text: 'Un grupo elitista quería elegir quién jugaba en sus estadios para echar a los chavales. ¡Se inventaron la regla de que SOLO ellos podían usar Wizard Rod!',
                        },
                        {
                            scene: 'corrupt_judge',
                            speaker: friendName,
                            role: 'Flashback · Árbitro Sobornado',
                            avatarType: 'corrupt_judge',
                            text: '¡Y aun así LE GANÉ limpio en el estadio! Pero el árbitro le dio la victoria al otro por la cara... ¡porque habían comprado al árbitro con su dinero!',
                        },
                        {
                            scene: 'jerez_guide',
                            speaker: friendName,
                            role: 'Plaza del Arenal · Jerez',
                            avatarRole: 'friend_partner',
                            avatarType: 'friend_dani',
                            text: `El Consejo cerró las Murallas para investigar lo de BCN. Ve a hablar con ${hqJudge} en su Sede (edificio Este) para contarle todo y ver cómo podemos ayudar.`,
                        },
                    ],
                };
            }
            if (key === 'vega_victory') {
                return {
                    title: 'ACTO I · RECONOCIMIENTO EN EL ATILLO',
                    flagKey: 'cin_vega_seen',
                    steps: [
                        {
                            scene: 'atillo_sunset',
                            speaker: parkJudge,
                            role: 'Juez Fundador de El Atillo',
                            avatarRole: 'park_judge',
                            avatarType: 'park_boss',
                            text: `¡Qué clase de lanzamiento, ${pName}! Con bladers así da gusto haber empezado el beyblade en Jerez junto a ${hqJudge}.`,
                        },
                        {
                            scene: 'atillo_sunset',
                            speaker: parkJudge,
                            role: 'Juez Fundador de El Atillo',
                            avatarRole: 'park_judge',
                            avatarType: 'park_boss',
                            text: 'Tienes mi aval oficial. Ve al Estadio Real de Jerez (salida Este), inscríbete en la Copa Real y gana el Sello Real.',
                        },
                    ],
                };
            }
            if (key === 'tournament_coronation') {
                return {
                    title: '🏆 ¡CAMPEÓN DE LA COPA REAL DE JEREZ!',
                    flagKey: 'cin_coronation_seen',
                    steps: [
                        {
                            scene: 'podium_gold',
                            speaker: hqJudge,
                            role: 'Juez Fundador · Sede de Jerez',
                            avatarRole: 'hq_judge',
                            avatarType: 'judge',
                            text: `¡Silencio en el Estadio Real! Tras superar Cuartos, Semifinal y Gran Final jugando limpio, ${pName} es el nuevo Campeón de Jerez.`,
                        },
                        {
                            scene: 'podium_gold',
                            speaker: hqJudge,
                            role: 'Entrega del Sello Real',
                            avatarRole: 'hq_judge',
                            avatarType: 'judge',
                            text: 'Te entrego el SELLO REAL DE JEREZ (tope NV.25). Además, hemos localizado a un infiltrado atrapado en la Frontera Norte desde el cierre de murallas.',
                        },
                        {
                            scene: 'podium_gold',
                            speaker: friendName,
                            role: 'Tu Compañero · Jerez',
                            avatarRole: 'friend_partner',
                            avatarType: 'friend_dani',
                            text: `¡BRUTAL, ${pName}! Ve a la Frontera Norte y derrótale: si estaba espiando en Jerez, seguro que sabe quién está detrás de lo de BCN.`,
                        },
                    ],
                };
            }
            if (key === 'vex_gate_open') {
                return {
                    title: 'ACTO I · LA SOMBRA TRAS LAS MURALLAS',
                    flagKey: 'cin_vex_seen',
                    steps: [
                        {
                            scene: 'silhouette_confess',
                            speaker: spyName,
                            role: 'Infiltrado · Derrotado',
                            avatarRole: 'frontier_spy',
                            avatarType: 'descarriado',
                            text: '¡Agh! Vale, vale, me rindo... Solo me quedé encerrado aquí espiando cuando cerraron las murallas. El dinero de BCN viene de un grupo llamado...',
                        },
                        {
                            scene: 'silhouette_vanish',
                            speaker: '??? (Silueta Oscura)',
                            role: 'Presencia Desconocida',
                            avatarType: 'corrupt_judge',
                            text: '...Hablas demasiado, novato. Vámonos de aquí antes de que arruines nuestros planes.',
                        },
                        {
                            scene: 'gate_opening',
                            speaker: friendName,
                            role: 'Tu Compañero · Jerez',
                            avatarRole: 'friend_partner',
                            avatarType: 'friend_dani',
                            text: `¿Has visto esa silueta, ${pName}?! ¡Ha hecho desaparecer a ${spyName} en un segundo! Al menos el Portón Norte hacia Sevilla ya está despejado... ¡Esto acaba de empezar!`,
                        },
                    ],
                };
            }
            return null;
        },

        playCinematic(key) {
            const def = this.getCinematicDefinition(key);
            if (!def) return;
            this.cinematic = {
                active: true,
                key,
                flagKey: def.flagKey,
                steps: def.steps,
                idx: 0,
                frame: 0,
                timer: null,
            };
            document.getElementById('cin-title').textContent = def.title;
            this.openOverlay('modal-cinematic');
            Sfx.fanfare();
            this.renderCinematicStep();

            clearInterval(this.cinematic.timer);
            this.cinematic.timer = setInterval(() => {
                this.cinematic.frame++;
                this.drawCinematicFrame();
            }, 60);
        },

        renderCinematicStep() {
            const step = this.cinematic.steps[this.cinematic.idx];
            if (!step) return;
            clearInterval(this.cinematic.typeTimer);
            document.getElementById('cin-step-badge').textContent = `${this.cinematic.idx + 1}/${this.cinematic.steps.length}`;
            document.getElementById('cin-speaker').textContent = step.speaker;
            document.getElementById('cin-role').textContent = step.role;
            const textEl = document.getElementById('cin-text');
            const full = String(step.text || '');
            textEl.textContent = '';
            this.cinematic.typingFull = full;
            this.cinematic.typingIdx = 0;

            const speedMs = this.userSettings?.text_speed === 'fast'
                ? 10
                : (this.userSettings?.text_speed === 'slow' ? 40 : 20);
            this.cinematic.typeTimer = setInterval(() => {
                this.cinematic.typingIdx += 2;
                textEl.textContent = full.slice(0, this.cinematic.typingIdx);
                if (this.cinematic.typingIdx >= full.length) {
                    clearInterval(this.cinematic.typeTimer);
                    this.cinematic.typeTimer = null;
                }
            }, speedMs);

            const btn = document.getElementById('cin-next-btn');
            btn.textContent = (this.cinematic.idx >= this.cinematic.steps.length - 1) ? '¡CONTINUAR! ✔' : 'SIGUIENTE ▶';

            const pCanvas = document.getElementById('cin-portrait');
            const pCtx = pCanvas.getContext('2d');
            pCtx.clearRect(0, 0, pCanvas.width, pCanvas.height);
            if (step.scene === 'silhouette_vanish') {
                Sfx.mystery();
                // Retrato de silueta misteriosa con ojos brillantes
                pCtx.fillStyle = '#090d1c'; pCtx.fillRect(0, 0, 48, 64);
                pCtx.fillStyle = '#020617'; pCtx.fillRect(10, 12, 28, 48);
                pCtx.fillStyle = '#e879f9'; pCtx.fillRect(17, 24, 5, 3); pCtx.fillRect(27, 24, 5, 3);
            } else if (this.loader) {
                const cfg = step.avatarRole
                    ? this.getStoryAvatar(step.avatarRole, step.speaker, step.avatarType)
                    : this.seedToAvatar(step.speaker, step.avatarType);
                this.loader.drawPaperDoll(pCtx, cfg, 0, 0, 2);
            }
            this.drawCinematicFrame();
        },

        drawCinematicFrame() {
            const c = document.getElementById('cinematic-canvas');
            if (!c) return;
            const ctx = c.getContext('2d');
            const step = this.cinematic.steps[this.cinematic.idx];
            if (!step) return;
            const f = this.cinematic.frame;
            const w = c.width, h = c.height;
            ctx.imageSmoothingEnabled = false;

            if (step.scene === 'plaza_meet' || step.scene === 'jerez_guide') {
                // Cielo azul andaluz y fachadas blancas de Jerez
                ctx.fillStyle = '#0ea5e9'; ctx.fillRect(0, 0, w, 60);
                ctx.fillStyle = '#fef08a'; ctx.fillRect(272, 12, 22, 22);
                ctx.fillStyle = '#f8fafc'; ctx.fillRect(18, 36, 90, 44); ctx.fillRect(210, 36, 92, 44);
                ctx.fillStyle = '#b45309'; ctx.fillRect(14, 28, 98, 10); ctx.fillRect(206, 28, 100, 10);
                ctx.fillStyle = '#cbd5e1'; ctx.fillRect(0, 80, w, 56);
                ctx.fillStyle = '#d97706'; ctx.fillRect(130, 80, 60, 56);
                // Etiquetas orientativas
                if (step.scene === 'jerez_guide') {
                    ctx.fillStyle = '#1d4ed8'; ctx.fillRect(30, 56, 66, 12);
                    ctx.fillStyle = '#f59e0b'; ctx.fillRect(222, 56, 68, 12);
                }
                if (this.loader) {
                    const bob = Math.floor(Math.sin(f * 0.25) * 2);
                    this.loader.drawPaperDoll(ctx, this.profile.avatar_config, 96, 56, 2, { dir: 'right' });
                    this.loader.drawPaperDoll(ctx, this.seedToAvatar('friend_dani', 'friend_dani'), 174, 56 + bob, 2, { dir: 'left' });
                }
            } else if (step.scene === 'descarriado_cheat' || step.scene === 'corrupt_judge') {
                // Flashback oscuro con aura púrpura de Bladers Descarriados
                ctx.fillStyle = '#1e1b4b'; ctx.fillRect(0, 0, w, h);
                ctx.fillStyle = '#3b0764'; ctx.fillRect(0, 74, w, 62);
                // Estadio corrupto central
                ctx.fillStyle = '#0f172a'; ctx.beginPath(); ctx.ellipse(160, 96, 52, 24, 0, 0, Math.PI * 2); ctx.fill();
                ctx.strokeStyle = '#c084fc'; ctx.lineWidth = 3; ctx.stroke();
                // Wizard Rod dorado girando
                const wx = 160 + Math.cos(f * 0.35) * 18;
                const wy = 94 + Math.sin(f * 0.35) * 8;
                ctx.fillStyle = '#facc15'; ctx.fillRect(wx - 6, wy - 4, 12, 8);
                ctx.fillStyle = '#fef08a'; ctx.fillRect(wx - 3, wy - 2, 6, 4);
                if (this.loader) {
                    this.loader.drawPaperDoll(ctx, this.seedToAvatar('friend_dani', 'friend_dani'), 44, 48, 2, { dir: 'right' });
                    this.loader.drawPaperDoll(ctx, this.seedToAvatar('descarriado_1', 'descarriado'), 228, 48, 2, { dir: 'left' });
                    if (step.scene === 'corrupt_judge') {
                        this.loader.drawPaperDoll(ctx, this.seedToAvatar('corrupt_judge', 'corrupt_judge'), 136, 16, 2, { dir: 'down' });
                        // Brazo señalando al Descarriado
                        ctx.fillStyle = '#e879f9';
                        ctx.fillRect(184, 38, 28 + (f % 4), 5);
                    }
                }
            } else if (step.scene === 'atillo_sunset') {
                ctx.fillStyle = '#7c2d12'; ctx.fillRect(0, 0, w, 45);
                ctx.fillStyle = '#f97316'; ctx.fillRect(0, 45, w, 35);
                ctx.fillStyle = '#166534'; ctx.fillRect(0, 80, w, 56);
                ctx.fillStyle = '#fde047'; ctx.fillRect(144, 42, 32, 32);
                if (this.loader) {
                    this.loader.drawPaperDoll(ctx, this.profile.avatar_config, 86, 52, 2, { dir: 'right' });
                    this.loader.drawPaperDoll(ctx, this.seedToAvatar('jerez_boss_vega', 'park_boss'), 182, 52, 2, { dir: 'left' });
                }
            } else if (step.scene === 'podium_gold') {
                // Estadio Real iluminado + Podio + Confeti dorado
                ctx.fillStyle = '#0f172a'; ctx.fillRect(0, 0, w, h);
                ctx.fillStyle = '#1e3a8a'; ctx.fillRect(0, 0, w, 54);
                // Focos
                ctx.fillStyle = 'rgba(250,204,21,0.16)';
                ctx.beginPath(); ctx.moveTo(40, 0); ctx.lineTo(135, 136); ctx.lineTo(185, 136); ctx.closePath(); ctx.fill();
                // Podio dorado
                ctx.fillStyle = '#b45309'; ctx.fillRect(110, 98, 100, 38);
                ctx.fillStyle = '#facc15'; ctx.fillRect(116, 92, 88, 10);
                // Sello Real brillando
                const glow = 8 + Math.floor(Math.sin(f * 0.25) * 3);
                ctx.fillStyle = '#fde047'; ctx.fillRect(152, 22, 16, 16);
                ctx.strokeStyle = '#f59e0b'; ctx.lineWidth = 2; ctx.strokeRect(152 - glow / 2, 22 - glow / 2, 16 + glow, 16 + glow);
                if (this.loader) {
                    this.loader.drawPaperDoll(ctx, this.profile.avatar_config, 136, 36, 2, { dir: 'down' });
                    this.loader.drawPaperDoll(ctx, this.seedToAvatar('jerez_juez_curro', 'judge'), 52, 56, 2, { dir: 'right' });
                    this.loader.drawPaperDoll(ctx, this.seedToAvatar('friend_dani', 'friend_dani'), 220, 56, 2, { dir: 'left' });
                }
                // Confeti animado
                const cols = ['#facc15', '#38bdf8', '#f43f5e', '#4ade80'];
                for (let i = 0; i < 24; i++) {
                    const cx = (i * 29 + f * 2) % w;
                    const cy = (i * 19 + f * 3) % h;
                    ctx.fillStyle = cols[i % cols.length];
                    ctx.fillRect(cx, cy, 4, 4);
                }
            } else if (step.scene === 'silhouette_confess' || step.scene === 'silhouette_vanish') {
                // Escena misteriosa en la Frontera Norte con silueta oscura emergiendo con destello púrpura
                ctx.fillStyle = '#0b061a'; ctx.fillRect(0, 0, w, h);
                ctx.fillStyle = '#1e1b4b'; ctx.fillRect(0, 74, w, 62);
                // Relámpago / destello de teletransporte
                if (step.scene === 'silhouette_vanish' && (f % 18 < 4)) {
                    ctx.fillStyle = 'rgba(216, 180, 254, 0.35)';
                    ctx.fillRect(0, 0, w, h);
                }
                if (this.loader) {
                    this.loader.drawPaperDoll(ctx, this.profile.avatar_config, 56, 62, 2, { dir: 'right' });
                    if (step.scene === 'silhouette_confess' || f < 24) {
                        const shake = step.scene === 'silhouette_vanish' ? (f % 4 - 2) : 0;
                        this.loader.drawPaperDoll(ctx, this.getStoryAvatar('frontier_spy', 'aberracion_vex', 'descarriado'), 180 + shake, 62, 2, { dir: 'left' });
                    }
                }
                if (step.scene === 'silhouette_vanish') {
                    // Silueta oscura de alto contraste + aura púrpura + ojos brillantes
                    const sx = 224;
                    const sy = 26 + Math.floor(Math.sin(f * 0.2) * 2);
                    ctx.fillStyle = 'rgba(168, 85, 247, 0.35)';
                    ctx.fillRect(sx - 6, sy - 6, 48, 88);
                    ctx.fillStyle = '#020617';
                    ctx.fillRect(sx, sy, 36, 76);
                    ctx.fillRect(sx - 8, sy + 24, 52, 42); // Capa
                    ctx.fillStyle = '#f0abfc';
                    ctx.fillRect(sx + 9, sy + 14, 6, 3);
                    ctx.fillRect(sx + 21, sy + 14, 6, 3);
                }
            } else if (step.scene === 'gate_opening') {
                // Murallas abriéndose hacia Sevilla con amanecer dorado
                ctx.fillStyle = '#1e1b4b'; ctx.fillRect(0, 0, w, 65);
                ctx.fillStyle = '#334155'; ctx.fillRect(0, 50, w, 86);
                const lift = Math.min(48, Math.floor(f * 1.2));
                // Hueco luminoso hacia Sevilla
                ctx.fillStyle = '#fbbf24'; ctx.fillRect(116, 54, 88, 70);
                ctx.fillStyle = '#fef08a'; ctx.fillRect(128, 62, 64, 58);
                // Reja subiendo
                ctx.fillStyle = '#0f172a'; ctx.fillRect(116, 54 - lift, 88, Math.max(0, 66 - lift));
                if (this.loader) {
                    this.loader.drawPaperDoll(ctx, this.profile.avatar_config, 112, 68, 2, { dir: 'up' });
                    this.loader.drawPaperDoll(ctx, this.seedToAvatar('friend_dani', 'friend_dani'), 166, 68, 2, { dir: 'up' });
                }
            }
        },

        advanceCinematic() {
            // Si el texto aún se está escribiendo, completarlo al instante antes de pasar de escena
            if (this.cinematic.typeTimer) {
                clearInterval(this.cinematic.typeTimer);
                this.cinematic.typeTimer = null;
                const textEl = document.getElementById('cin-text');
                if (textEl) textEl.textContent = this.cinematic.typingFull || '';
                return;
            }
            Sfx.confirm();
            if (this.cinematic.idx < this.cinematic.steps.length - 1) {
                this.cinematic.idx++;
                this.renderCinematicStep();
            } else {
                this.skipCinematic();
            }
        },

        async skipCinematic() {
            clearInterval(this.cinematic.timer);
            clearInterval(this.cinematic.typeTimer);
            this.cinematic.typeTimer = null;
            this.cinematic.active = false;
            const flagKey = this.cinematic.flagKey;
            this.closeOverlay('modal-cinematic');
            if (flagKey && !this.flags[flagKey]) {
                this.flags[flagKey] = 'true';
                await this.autosavePosition({ [flagKey]: 'true' });
            }
        },

        playPendingCinematicIfAny() {
            if (!this.pendingCinematicKey) return;
            const key = this.pendingCinematicKey;
            this.pendingCinematicKey = null;
            this.playCinematic(key);
        },

        // =========================================================================
        // ENCUENTROS, PANTALLA VS Y COMBATE AUTORITATIVO 3on3
        // =========================================================================
        async quickStreetEncounter(stadium = 'street') {
            try {
                const res = await fetch(global.RPG_PLAY_BOOT.routes.encounter, {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({
                        map_id: this.currentMap.id,
                        act_number: this.profile.current_act || 1,
                    }),
                });
                const data = await res.json();
                if (!res.ok || !data.encounter) throw new Error('No se pudo generar el encuentro.');
                this.tournamentState = null;
                this.launchVsAndBattle(data.encounter, stadium, false);
            } catch (e) {
                this.toast(e.message, true);
            }
        },

        async challengeNpc(payload, stadium = 'street', showVs = true) {
            try {
                const res = await fetch(global.RPG_PLAY_BOOT.routes.challenge, {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                if (!res.ok || !data.encounter) throw new Error('No se pudo iniciar el duelo.');
                this.tournamentState = null;
                this.launchVsAndBattle(data.encounter, stadium, showVs);
            } catch (e) {
                this.toast(e.message, true);
            }
        },

        launchVsAndBattle(encounter, stadium = 'street', forceVs = false) {
            this.activeEncounter = encounter;
            this.battleStadium = stadium;

            const shouldShowVs = forceVs || encounter.is_featured || encounter.on_fire;
            if (!shouldShowVs) {
                this.openBattleModal();
                return;
            }

            // Pantalla VS 16-bit
            const vs = document.getElementById('vs-splash');
            document.getElementById('vs-player-name').textContent = this.profile.blader_name;
            document.getElementById('vs-enemy-name').textContent = encounter.display_name;
            document.getElementById('vs-enemy-role').textContent = encounter.title_role + (encounter.on_fire ? ' · 🔥 ON FIRE' : '');
            document.getElementById('vs-enemy-cry').textContent = `"${encounter.battle_cry || '¡3, 2, 1... Go Shoot!'}"`;

            const pC = document.getElementById('vs-player-canvas');
            const eC = document.getElementById('vs-enemy-canvas');
            pC.getContext('2d').clearRect(0, 0, pC.width, pC.height);
            eC.getContext('2d').clearRect(0, 0, eC.width, eC.height);
            if (this.loader) {
                this.loader.drawPaperDoll(pC.getContext('2d'), this.profile.avatar_config, 0, 0, 3);
                this.loader.drawPaperDoll(eC.getContext('2d'), this.seedToAvatar(encounter.avatar_seed, encounter.npc_type), 0, 0, 3);
            }

            vs.classList.remove('hidden');
            vs.classList.add('flex');
            Sfx.hit(true);

            setTimeout(() => {
                vs.classList.add('hidden');
                vs.classList.remove('flex');
                this.openBattleModal();
            }, 1900);
        },

        getActiveRecruitsSorted() {
            const recs = (this.profile.recruits || []).filter(r => r.is_active);
            recs.sort((a, b) => (a.slot_order || 99) - (b.slot_order || 99));
            return recs.length ? recs : (this.profile.recruits || []).slice(0, 3);
        },

        openBattleModal() {
            const enc = this.activeEncounter;
            if (!enc || !global.RpgBattleArena) return;
            const kind = this.tournamentState?.active
                ? 'tournament'
                : (enc.is_featured ? 'boss' : 'park');
            global.RpgBattleArena.openPreDuel(enc, this.battleStadium, kind);
        },

        toggleTacticControls() {
            this.battleMode = document.getElementById('btl-mode-select').value;
            document.getElementById('btl-tactic-box').classList.toggle('hidden', this.battleMode !== 'tactical');
        },

        setTactic(tactic) {
            this.selectedTactic = tactic;
            document.querySelectorAll('[data-tactic-btn]').forEach((b) => {
                const on = b.dataset.tacticBtn === tactic;
                b.classList.toggle('ring-2', on);
                b.classList.toggle('ring-amber-400', on);
            });
        },

        rotateBattleOrder(idx) {
            if (idx <= 0 || idx >= this.battleOrderIds.length) return;
            const tmp = this.battleOrderIds[0];
            this.battleOrderIds[0] = this.battleOrderIds[idx];
            this.battleOrderIds[idx] = tmp;
            this.renderBattleOrderSlots();
        },

        renderBattleOrderSlots() {
            const byId = new Map((this.profile.recruits || []).map(r => [r.id, r]));
            const box = document.getElementById('btl-player-order');
            box.innerHTML = this.battleOrderIds.map((id, idx) => {
                const r = byId.get(id);
                if (!r) return '';
                return `
                    <button type="button" onclick="RpgGame.rotateBattleOrder(${idx})"
                            class="pixel-inset p-2.5 text-left hover:border-amber-400 transition">
                        <div class="flex items-center justify-between">
                            <span class="font-pixel text-[9px] text-amber-300">SLOT #${idx + 1}</span>
                            <span class="text-sm text-cyan-300">NV.${r.level} · 🔧${r.integrity}%</span>
                        </div>
                        <div class="font-pixel text-[9px] text-white truncate mt-1">${this.esc(r.custom_name)}</div>
                        <div class="text-base text-slate-300 truncate">${this.esc(r.blade_id)} ${this.esc(r.ratchet_id)} ${this.esc(r.bit_id)}</div>
                    </button>
                `;
            }).join('');
        },

        async executeBattle() {
            const btn = document.getElementById('btn-launch-shoot');
            btn.disabled = true;
            btn.textContent = '3, 2, 1... GO SHOOT!';
            Sfx.hit(false);

            const tactics = Array(8).fill(this.selectedTactic || 'balanced');
            const isTournament = Boolean(this.tournamentState?.active);
            const tournamentRound = this.tournamentState?.round || 1;

            try {
                const res = await fetch(global.RPG_PLAY_BOOT.routes.battleResolve, {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({
                        recruit_order: this.battleOrderIds,
                        stadium: this.battleStadium,
                        mode: this.battleMode,
                        tactics,
                        is_tournament: isTournament,
                        tournament_round: isTournament ? tournamentRound : undefined,
                    }),
                });
                const data = await res.json();
                if (!res.ok || !data.battle) throw new Error(data.message || 'Error al resolver combate.');

                if (data.profile) this.profile = data.profile;
                if (data.flags) this.flags = data.flags;
                this.refreshHud();
                this.setSaveIndicator('☁ GUARDADO');

                this.renderBattleResolution(data.battle, data.milestone);
            } catch (e) {
                this.toast(e.message, true);
            } finally {
                btn.disabled = false;
                btn.textContent = '⚡ ¡3, 2, 1... GO SHOOT!';
            }
        },

        renderBattleResolution(battle, milestone) {
            document.getElementById('btl-setup-panel').classList.add('hidden');
            const resPanel = document.getElementById('btl-result-panel');
            resPanel.classList.remove('hidden');

            if (battle.victory) Sfx.fanfare();
            else Sfx.beep(150, 0.25, 'sawtooth');

            document.getElementById('btl-scoreline').innerHTML = `
                <span class="${battle.victory ? 'text-emerald-400' : 'text-rose-400'}">
                    ${battle.victory ? '¡VICTORIA!' : 'DERROTA'} (${battle.player_score} - ${battle.enemy_score})
                </span>
            `;

            document.getElementById('btl-rounds-log').innerHTML = (battle.rounds || []).map((r) => `
                <div class="pixel-inset px-3 py-1.5 flex items-center justify-between gap-2 text-base">
                    <div>
                        <span class="font-pixel text-[8px] text-slate-400">R${r.round}</span>
                        <span class="text-white ml-1">${this.esc(r.player_combo)}</span>
                        <span class="text-slate-500">vs</span>
                        <span class="text-rose-200">${this.esc(r.enemy_combo)}</span>
                    </div>
                    <div class="shrink-0 font-pixel text-[8px] ${r.winner === 'player' ? 'text-emerald-300' : 'text-rose-400'}">
                        ${r.finish_type.toUpperCase()} (+${r.points_awarded}) [${r.player_score}-${r.enemy_score}]
                    </div>
                </div>
            `).join('');

            const milestoneHtml = milestone
                ? `<div class="mt-2 p-2 bg-amber-500/20 border-2 border-amber-400 text-amber-200 text-base">${this.esc(milestone)}</div>`
                : '';

            document.getElementById('btl-rewards-box').innerHTML = `
                <div class="text-lg text-slate-200">"${this.esc(battle.dialogue)}"</div>
                <div class="mt-1 font-pixel text-[9px] text-amber-300">
                    +${battle.rewards.xp} XP · +${battle.rewards.coins} MONEDAS · +${battle.rewards.scrap} CHATARRA
                    ${battle.integrity_wear > 0 ? ` · DESGASTE -${battle.integrity_wear}%` : ''}
                </div>
                ${milestoneHtml}
            `;

            // Panel de Reclutamiento con Contratos (solo si ganó y no está en mitad de ronda previa de torneo)
            const recBox = document.getElementById('btl-recruit-box');
            const contracts = this.profile.contracts_json || {};
            const canRecruit = battle.victory && (!this.tournamentState?.active || this.tournamentState.round >= this.tournamentState.totalRounds);

            if (canRecruit) {
                const stdCount = (contracts.standard ?? contracts.basic ?? 0);
                recBox.classList.remove('hidden');
                recBox.innerHTML = `
                    <div class="font-pixel text-[9px] text-cyan-300 mb-2">CONTRATO DE RECLUTAMIENTO (${this.esc(this.activeEncounter.rarity || 'silver').toUpperCase()})</div>
                    <div class="grid grid-cols-3 gap-2">
                        <button type="button" onclick="RpgGame.tryRecruit('standard')" class="pixel-btn pixel-btn-slate text-[8px]" ${stdCount < 1 ? 'disabled' : ''}>
                            ESTÁNDAR (${stdCount})
                        </button>
                        <button type="button" onclick="RpgGame.tryRecruit('pro')" class="pixel-btn pixel-btn-cyan text-[8px]" ${(contracts.pro || 0) < 1 ? 'disabled' : ''}>
                            PRO (${contracts.pro || 0})
                        </button>
                        <button type="button" onclick="RpgGame.tryRecruit('master')" class="pixel-btn pixel-btn-gold text-[8px]" ${(contracts.master || 0) < 1 ? 'disabled' : ''}>
                            MAESTRO (${contracts.master || 0})
                        </button>
                    </div>
                    <div id="btl-recruit-feedback" class="mt-2 text-base text-emerald-300"></div>
                `;
            } else {
                recBox.classList.add('hidden');
            }

            // Botón de continuar (o siguiente ronda de torneo)
            const nextBtn = document.getElementById('btn-battle-continue');
            if (this.tournamentState?.active && battle.victory && this.tournamentState.round < this.tournamentState.totalRounds) {
                nextBtn.textContent = `SIGUIENTE RONDA (${this.tournamentState.round + 1}/${this.tournamentState.totalRounds}) >`;
                nextBtn.onclick = () => this.advanceTournamentRound();
            } else {
                this.tournamentState = null;
                nextBtn.textContent = 'VOLVER AL MAPA';
                nextBtn.onclick = () => this.closeOverlay('modal-battle');
            }
        },

        async tryRecruit(contractType) {
            const fb = document.getElementById('btl-recruit-feedback');
            if (fb) fb.textContent = 'Negociando contrato...';

            try {
                const res = await fetch(global.RPG_PLAY_BOOT.routes.recruitAttempt, {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({ contract_type: contractType }),
                });
                const data = await res.json();
                if (data.profile) {
                    this.profile = data.profile;
                    this.refreshHud();
                }

                if (fb) {
                    fb.className = 'mt-2 text-base ' + (data.recruited ? 'text-emerald-300' : 'text-amber-300');
                    fb.textContent = `${data.message} (Prob: ${data.chance_percent ?? 0}%)`;
                }

                if (data.recruited) {
                    Sfx.fanfare();
                    document.querySelectorAll('#btl-recruit-box button, #post-recruit-box button').forEach(b => b.disabled = true);
                } else {
                    Sfx.beep(220, 0.12, 'triangle');
                }
            } catch (e) {
                if (fb) fb.textContent = e.message;
            }
        },

        // =========================================================================
        // TORNEO REGIONAL: ESTADIO REAL DE JEREZ
        // =========================================================================
        promptStartTournament() {
            // Si ya hay un torneo activo en curso, reabrir directamente el cuadro en su ronda actual
            if (this.tournamentState?.active) {
                this.openTournamentBracketModal();
                return;
            }
            this.startDialogue({
                speaker: 'Comisario del Estadio Real',
                role: 'Copa Oficial de Jerez (3 Rondas)',
                avatarSeed: 'stadium_comm',
                lines: [
                    '¡Bienvenido al Estadio Real de Jerez! Aquí se disputa el Sello Real ante bladers reales de la liga y los Ases del Acto I.',
                    'Disputarás Cuartos, Semifinal y la Gran Final en Estadio Xtreme con desgaste real de integridad.',
                ],
                actionButton: {
                    label: '🏆 INSCRIBIRSE AL TORNEO',
                    onClick: () => this.startRegionalTournament(),
                },
            });
        },

        async startRegionalTournament() {
            try {
                const res = await fetch(global.RPG_PLAY_BOOT.routes.tournamentBracket, {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({
                        map_id: 'jerez_estadio',
                        act_number: 1,
                        rounds: 3,
                    }),
                });
                const data = await res.json();
                if (!res.ok || !data.bracket) throw new Error('No se pudo generar el cuadro del torneo.');

                this.tournamentState = {
                    active: true,
                    round: 1,
                    totalRounds: data.bracket.rounds,
                    opponents: data.bracket.opponents,
                    bracketTree: data.bracket.bracket_tree || null,
                };

                this.openTournamentBracketModal();
            } catch (e) {
                this.toast(e.message, true);
            }
        },

        openTournamentBracketModal() {
            const st = this.tournamentState;
            if (!st || !st.active) return;
            const grid = document.getElementById('bracket-grid');
            const tree = st.bracketTree;
            const curRound = st.round; // 1 = Cuartos, 2 = Semi, 3 = Final
            const pName = this.profile?.blader_name || 'Tú';
            const q1Opp = st.opponents[0];
            const sfOpp = st.opponents[1];
            const fnOpp = st.opponents[2] || st.opponents[st.opponents.length - 1];

            const qMatches = tree?.quarters || [
                { a: { name: pName, is_player: true }, b: { name: q1Opp?.display_name || 'Rival 1', region: q1Opp?.region || 'SBBL' } },
                { a: { name: sfOpp?.display_name || 'Rival 2', region: sfOpp?.region || 'SBBL' }, b: { name: 'Aspirante SBBL', region: 'Andalucía' } },
                { a: { name: fnOpp?.display_name || 'Finalista', region: fnOpp?.region || 'SBBL', is_boss: true }, b: { name: 'Retador Cádiz', region: 'Cádiz' } },
                { a: { name: 'Blader Sur', region: 'SBBL' }, b: { name: 'Halcón Jerez', region: 'Jerez' } },
            ];

            const renderSlot = (entry, highlight = false, eliminated = false) => `
                <div class="px-2 py-1.5 border ${highlight ? 'border-amber-400 bg-amber-950/50 text-amber-200' : (eliminated ? 'border-slate-800 bg-slate-950/60 text-slate-500 line-through' : 'border-slate-700 bg-slate-900/90 text-slate-200')} flex items-center justify-between gap-2 text-base">
                    <span class="truncate font-bold">${entry.is_player ? '⭐ ' : (entry.is_boss ? '👑 ' : '')}${this.esc(entry.name || 'Blader')}</span>
                    <span class="text-xs text-cyan-300 shrink-0">${entry.level ? 'NV.' + entry.level : (entry.region ? this.esc(entry.region).slice(0, 12) : '')}</span>
                </div>
            `;

            const qHtml = qMatches.map((m, idx) => `
                <div class="pixel-inset p-2 space-y-1 ${idx === 0 && curRound === 1 ? 'border-amber-400' : ''}">
                    <div class="font-pixel text-[7px] text-slate-400">CUARTO #${idx + 1}</div>
                    ${renderSlot(m.a, idx === 0 && curRound >= 2, false)}
                    ${renderSlot(m.b, false, curRound >= 2)}
                </div>
            `).join('');

            const sf1A = curRound >= 2 ? { name: pName, is_player: true } : { name: 'Ganador Cuarto #1' };
            const sf1B = curRound >= 2 ? { name: sfOpp?.display_name || 'Semifinalista', level: sfOpp?.level, region: sfOpp?.region } : { name: 'Ganador Cuarto #2' };
            const sf2A = curRound >= 2 ? { name: fnOpp?.display_name || 'As del Estadio', level: fnOpp?.level, is_boss: true } : { name: 'Ganador Cuarto #3' };
            const sf2B = curRound >= 2 ? (qMatches[3]?.a || { name: 'Ganador Cuarto #4' }) : { name: 'Ganador Cuarto #4' };

            const sfHtml = `
                <div class="pixel-inset p-2 space-y-1 ${curRound === 2 ? 'border-amber-400' : ''}">
                    <div class="font-pixel text-[7px] text-cyan-300">SEMIFINAL A</div>
                    ${renderSlot(sf1A, curRound >= 3, false)}
                    ${renderSlot(sf1B, false, curRound >= 3)}
                </div>
                <div class="pixel-inset p-2 space-y-1">
                    <div class="font-pixel text-[7px] text-cyan-300">SEMIFINAL B</div>
                    ${renderSlot(sf2A, curRound >= 3, false)}
                    ${renderSlot(sf2B, false, curRound >= 3)}
                </div>
            `;

            const fnA = curRound >= 3 ? { name: pName, is_player: true } : { name: 'Ganador Semi A' };
            const fnB = curRound >= 3 ? { name: fnOpp?.display_name || 'Campeón Jerez', level: fnOpp?.level, is_boss: true } : { name: 'Ganador Semi B' };

            const fnHtml = `
                <div class="pixel-inset p-3 space-y-2 border-amber-500/70 ${curRound === 3 ? 'ring-2 ring-amber-400' : ''}">
                    <div class="font-pixel text-[8px] text-amber-300 text-center">🏆 GRAN FINAL · SELLO REAL</div>
                    ${renderSlot(fnA, false, false)}
                    <div class="text-center font-pixel text-[8px] text-rose-400">VS</div>
                    ${renderSlot(fnB, false, false)}
                </div>
            `;

            grid.innerHTML = `
                <div class="space-y-2">
                    <div class="font-pixel text-[8px] text-slate-300 text-center">CUARTOS (8 BLADERS)</div>
                    ${qHtml}
                </div>
                <div class="space-y-3 flex flex-col justify-center">
                    <div class="font-pixel text-[8px] text-cyan-300 text-center">SEMIFINALES</div>
                    ${sfHtml}
                </div>
                <div class="space-y-3 flex flex-col justify-center">
                    <div class="font-pixel text-[8px] text-amber-300 text-center">GRAN FINAL</div>
                    ${fnHtml}
                </div>
            `;

            const nextOpp = st.opponents[curRound - 1];
            const roundNames = ['CUARTOS DE FINAL', 'SEMIFINAL', 'GRAN FINAL'];
            document.getElementById('bracket-next-round').textContent = `RONDA ${curRound}/${st.totalRounds} · ${roundNames[curRound - 1] || 'TORNEO'}`;
            document.getElementById('bracket-next-matchup').textContent =
                `${pName}  VS  ${nextOpp?.display_name || 'Rival'} (NV.${nextOpp?.level || 10} · ${nextOpp?.region || 'SBBL'})`;

            // Aviso visual si algún titular está con poca integridad antes de entrar a la siguiente ronda
            const warnEl = document.getElementById('bracket-integrity-warn');
            if (warnEl) {
                const damaged = this.getActiveRecruitsSorted().filter(r => Number(r.integrity ?? 100) <= 30);
                if (damaged.length > 0) {
                    const names = damaged.map(r => `${r.custom_name} (${r.integrity}%)`).join(', ');
                    warnEl.innerHTML = `⚠️ <strong>Integridad crítica:</strong> ${this.esc(names)}. Usa <strong>🔧 REPARAR EQUIPO</strong> antes de luchar para no perder rendimiento.`;
                    warnEl.classList.remove('hidden');
                } else {
                    warnEl.classList.add('hidden');
                }
            }

            this.openOverlay('modal-tournament-bracket');
        },

        launchCurrentTournamentRound() {
            const st = this.tournamentState;
            if (!st || !st.active) return;
            this.closeOverlay('modal-tournament-bracket');
            const opp = st.opponents[st.round - 1];
            this.launchVsAndBattle(opp, 'xtreme', true);
        },

        advanceTournamentRound() {
            this.closeOverlay('modal-battle');
            if (this.setBgmMode) this.setBgmMode('overworld');
            this.tournamentState.round++;
            this.openTournamentBracketModal();
        },

        // =========================================================================
        // EL BODEGÓN DEL GIRO (TIENDA ROTATIVA DIARIA + TALLER +0 A +N + REPARACIÓN)
        // =========================================================================
        shopCatalogCache: null,

        async openBodegonModal(tab = 'shop') {
            this.switchBodegonTab(tab);
            this.openOverlay('modal-bodegon');
            if (!this.shopCatalogCache) {
                try {
                    const res = await fetch(global.RPG_PLAY_BOOT.routes.shopCatalog, { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (res.ok) this.shopCatalogCache = data;
                } catch (_) {}
            }
            this.renderBodegonContents();
        },

        switchBodegonTab(tab) {
            document.getElementById('bodegon-tab-shop').classList.toggle('hidden', tab !== 'shop');
            document.getElementById('bodegon-tab-workshop').classList.toggle('hidden', tab !== 'workshop');
        },

        renderBodegonContents() {
            const prices = this.globalSettings?.economy?.prices || {};
            const maxUpg = this.globalSettings?.economy?.workshop_max_upgrade_level || 5;
            const contracts = this.profile.contracts_json || {};
            document.getElementById('bodegon-wallet').textContent =
                `🪙 ${this.profile.coins} · ⚙️ ${this.profile.scrap} CHATARRA · 🔧 ${this.profile.kits} KITS`;

            const consumables = this.shopCatalogCache?.consumables || [
                { code: 'repair_kit', name: 'Kit de Reparación', desc: 'Restaura al 100% la integridad de tu equipo.', cost: prices.repair_kit || 40 },
                { code: 'contract_standard', name: `Contrato Estándar (Tienes ${contracts.standard ?? 0})`, desc: 'Recluta rivales derrotados.', cost: prices.contract_standard || 150 },
                { code: 'contract_pro', name: `Contrato Pro (Tienes ${contracts.pro ?? 0})`, desc: 'Mayor éxito de reclutamiento.', cost: prices.contract_pro || 350 },
                { code: 'contract_master', name: `Contrato Maestro (Tienes ${contracts.master ?? 0})`, desc: 'Contrato élite de la liga.', cost: prices.contract_master || 800 },
                { code: 'scrap_pack', name: 'Lote de Chatarra Refinada', desc: 'Material para forjar mejoras en el yunque.', cost: prices.scrap_pack || 60 },
            ];
            const dailyParts = this.shopCatalogCache?.daily_parts || [];

            const renderRow = (it) => `
                <div class="pixel-inset p-3 flex items-center justify-between gap-2">
                    <div>
                        <div class="font-pixel text-[9px] text-amber-300">${this.esc(it.name)}</div>
                        <div class="text-base text-slate-300">${this.esc(it.desc)}</div>
                    </div>
                    <button type="button" onclick="RpgGame.buyItem('${this.esc(it.code)}')" class="pixel-btn pixel-btn-gold text-[9px] shrink-0">
                        ${it.cost} 🪙
                    </button>
                </div>
            `;

            document.getElementById('bodegon-shop-list').innerHTML =
                consumables.map(renderRow).join('') +
                (dailyParts.length
                    ? `<div class="pt-2 font-pixel text-[9px] text-cyan-300">✨ ESCAPARATE DIARIO DE PIEZAS SBBL (${this.esc(this.shopCatalogCache.date || '')})</div>` +
                      dailyParts.map(renderRow).join('')
                    : '');

            const baseScrap = prices.upgrade_scrap_base || 10;
            const baseCoins = prices.upgrade_coins_base || 75;
            const curScrap = Number(this.profile.scrap || 0);
            const curCoins = Number(this.profile.coins || 0);
            const inv = this.profile.inventories || [];

            document.getElementById('bodegon-workshop-list').innerHTML = inv.length
                ? inv.map(item => {
                    const next = item.upgrade_level + 1;
                    const maxed = item.upgrade_level >= maxUpg;
                    const sCost = baseScrap * next;
                    const cCost = baseCoins * next;
                    const canAfford = !maxed && curScrap >= sCost && curCoins >= cCost;
                    return `
                        <div class="pixel-inset p-3 flex items-center justify-between gap-2">
                            <div>
                                <div class="font-pixel text-[9px] text-cyan-300">
                                    [${item.part_category.toUpperCase()}] ${this.esc(item.part_code)}
                                    <span class="text-amber-300">+${item.upgrade_level}</span>
                                    <span class="text-slate-400">(x${item.quantity})</span>
                                </div>
                                <div class="text-base ${canAfford || maxed ? 'text-slate-400' : 'text-rose-300'}">
                                    ${maxed ? `Nivel máximo (+${maxUpg}) alcanzado` : `Mejorar a +${next}: ${sCost} ⚙️ + ${cCost} 🪙`}
                                </div>
                            </div>
                            <button type="button" ${(maxed || !canAfford) ? 'disabled' : ''} onclick="RpgGame.upgradePart(${item.id})"
                                    class="pixel-btn ${maxed ? 'pixel-btn-slate opacity-50' : (canAfford ? 'pixel-btn-cyan' : 'pixel-btn-slate opacity-60')} text-[9px] shrink-0">
                                ${maxed ? `MÁX +${maxUpg}` : (canAfford ? `FORJAR +${next}` : 'FALTA ⚙️/🪙')}
                            </button>
                        </div>
                    `;
                }).join('')
                : '<div class="text-center text-slate-400 py-4">No tienes piezas en el inventario.</div>';
        },

        async buyItem(code) {
            try {
                const res = await fetch(global.RPG_PLAY_BOOT.routes.shopBuy, {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({ item_code: code, quantity: 1 }),
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'No se pudo comprar.');
                this.profile = data.profile;
                this.flags = data.flags || this.flags;
                this.refreshHud();
                this.renderBodegonContents();
                this.setSaveIndicator('☁ GUARDADO');
                Sfx.purchase();
                this.toast(data.message);
            } catch (e) {
                this.toast(e.message, true);
            }
        },

        async upgradePart(inventoryId) {
            try {
                const res = await fetch(global.RPG_PLAY_BOOT.routes.workshopUpgrade, {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({ inventory_id: inventoryId }),
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'No se pudo mejorar.');
                this.profile = data.profile;
                this.flags = data.flags || this.flags;
                this.refreshHud();
                this.renderBodegonContents();
                this.setSaveIndicator('☁ GUARDADO');
                Sfx.forge();
                this.toast(data.message);
            } catch (e) {
                this.toast(e.message, true);
            }
        },

        async repairTeamAction() {
            try {
                const res = await fetch(global.RPG_PLAY_BOOT.routes.workshopRepair, {
                    method: 'POST',
                    headers: this.headers(),
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'No se pudo reparar.');
                this.profile = data.profile;
                this.refreshHud();
                this.setSaveIndicator('☁ GUARDADO');
                Sfx.fanfare();
                this.toast(data.message);
            } catch (e) {
                this.toast(e.message, true);
            }
        },

        // =========================================================================
        // GESTIÓN DE EQUIPO 3on3 (ORDEN 1º, 2º, 3º + NIVEL/XP/STATS) Y MISIONES CHECKLIST
        // =========================================================================
        teamOrderDraft: [],

        openTeamModal() {
            const active = this.getActiveRecruitsSorted();
            // 3 puestos fijos [slot1, slot2, slot3] para evitar desplazamientos raros al intercambiar bladers
            this.teamOrderDraft = [active[0]?.id ?? null, active[1]?.id ?? null, active[2]?.id ?? null];
            this.renderTeamModal();
            this.openOverlay('modal-team');
        },

        openQuestsModal() {
            this.renderQuestsChecklist();
            this.openOverlay('modal-quests');
        },

        assignDraftSlot(recruitId, slotNumber) {
            // slotNumber: 1, 2, 3 o 0 (pasar a reserva)
            if (!Array.isArray(this.teamOrderDraft) || this.teamOrderDraft.length !== 3) {
                this.teamOrderDraft = [null, null, null];
            }
            const rid = Number(recruitId);
            const prevIdx = this.teamOrderDraft.indexOf(rid);

            if (slotNumber === 0) {
                if (prevIdx >= 0) this.teamOrderDraft[prevIdx] = null;
                this.renderTeamModal();
                return;
            }

            const targetIdx = Math.max(0, Math.min(2, Number(slotNumber) - 1));
            const displacedId = this.teamOrderDraft[targetIdx];

            if (prevIdx >= 0) {
                // Intercambio limpio entre dos puestos titulares
                this.teamOrderDraft[prevIdx] = displacedId ?? null;
                this.teamOrderDraft[targetIdx] = rid;
            } else {
                // Entra desde reserva al puesto elegido (el que ocupaba ese puesto pasa a reserva)
                this.teamOrderDraft[targetIdx] = rid;
            }

            this.renderTeamModal();
        },

        detectTeamPartConflicts(selectedRecruits) {
            const conflicts = [];
            const seen = { blade: new Map(), ratchet: new Map(), bit: new Map() };
            const labels = { blade: 'Blade', ratchet: 'Ratchet', bit: 'Bit' };

            selectedRecruits.forEach((r) => {
                [['blade', r.blade_id], ['ratchet', r.ratchet_id], ['bit', r.bit_id]].forEach(([cat, rawVal]) => {
                    const key = String(rawVal || '').trim().toLowerCase();
                    if (!key) return;
                    if (seen[cat].has(key)) {
                        conflicts.push({
                            category: labels[cat],
                            part: rawVal,
                            first: seen[cat].get(key),
                            second: r.custom_name,
                            recruitIds: [r.id],
                        });
                    } else {
                        seen[cat].set(key, r.custom_name);
                    }
                });
            });

            return conflicts;
        },

        renderTeamModal() {
            const recs = this.profile.recruits || [];
            const inv = this.profile.inventories || [];
            const blades = [...new Set(inv.filter(i => i.part_category === 'blade').map(i => i.part_code))];
            const ratchets = [...new Set(inv.filter(i => i.part_category === 'ratchet').map(i => i.part_code))];
            const bits = [...new Set(inv.filter(i => i.part_category === 'bit').map(i => i.part_code))];

            // Mapa de nivel máximo de forja (+1..+5) por pieza para mostrarlo al equipar
            const maxForge = {};
            inv.forEach((it) => {
                const k = `${it.part_category}:${it.part_code}`;
                maxForge[k] = Math.max(maxForge[k] || 0, Number(it.upgrade_level || 0));
            });
            const labelWithForge = (cat, code) => {
                const lvl = maxForge[`${cat}:${code}`] || 0;
                return lvl > 0 ? `${code} (+${lvl})` : code;
            };

            if (!Array.isArray(this.teamOrderDraft) || this.teamOrderDraft.length !== 3) {
                const active = this.getActiveRecruitsSorted();
                this.teamOrderDraft = [active[0]?.id ?? null, active[1]?.id ?? null, active[2]?.id ?? null];
            }

            // Resumen visual del orden 1º -> 2º -> 3º arriba
            const byId = new Map(recs.map(r => [Number(r.id), r]));
            const selectedRecs = this.teamOrderDraft.map(id => (id != null ? byId.get(Number(id)) : null)).filter(Boolean);
            const conflicts = this.detectTeamPartConflicts(selectedRecs);

            const conflictEl = document.getElementById('team-conflict-banner');
            if (conflictEl) {
                if (conflicts.length > 0) {
                    const lines = conflicts.map(c =>
                        `• <strong>${this.esc(c.category)} "${this.esc(c.part)}"</strong> repetido entre <strong>${this.esc(c.first)}</strong> y <strong>${this.esc(c.second)}</strong>`
                    ).join('<br>');
                    conflictEl.innerHTML = `⚠️ <strong>Conflicto de Regla 3on3 (no se pueden repetir piezas entre titulares):</strong><br>${lines}<br><span class="text-amber-200 text-sm">Cambia esa pieza en uno de los dos bladers abajo y pulsa <strong>EQUIPAR PIEZAS</strong> para poder mezclarlos.</span>`;
                    conflictEl.classList.remove('hidden');
                } else {
                    conflictEl.classList.add('hidden');
                }
            }

            const trioSummaryEl = document.getElementById('team-trio-preview');
            if (trioSummaryEl) {
                trioSummaryEl.innerHTML = [0, 1, 2].map((idx) => {
                    const slotId = this.teamOrderDraft[idx];
                    const r = slotId != null ? byId.get(Number(slotId)) : null;
                    if (!r) {
                        return `<div class="pixel-inset p-2.5 border-dashed border-slate-600 text-center text-slate-400">PUESTO ${idx + 1}º VACÍO</div>`;
                    }
                    return `
                        <div class="pixel-inset p-2.5 border-amber-400 bg-amber-950/20">
                            <div class="flex items-center justify-between">
                                <span class="font-pixel text-[9px] px-1.5 py-0.5 bg-amber-400 text-slate-950">TITULAR ${idx + 1}º</span>
                                <span class="font-pixel text-[9px] text-cyan-300">NV.${r.level}</span>
                            </div>
                            <div class="mt-1 font-pixel text-[9px] text-white truncate">${this.esc(r.custom_name)}</div>
                            <div class="text-base text-amber-200 truncate">${this.esc(r.blade_id)} · ${this.esc(r.ratchet_id)} · ${this.esc(r.bit_id)}</div>
                        </div>
                    `;
                }).join('');
            }

            document.getElementById('team-recruits-list').innerHTML = recs.map((r) => {
                const slotIdx = this.teamOrderDraft.indexOf(Number(r.id)); // -1 o 0..2
                const slotNum = slotIdx >= 0 ? (slotIdx + 1) : 0;
                const xpTarget = Math.max(100, (r.level || 1) * 100);
                const xpPct = Math.min(100, Math.round(((r.xp || 0) / xpTarget) * 100));
                const stats = r.base_stats || { atk: 12, def: 12, sta: 12, spd: 12 };

                const bOpts = [...new Set([r.blade_id, ...blades])].map(v => `<option value="${this.esc(v)}" ${v === r.blade_id ? 'selected' : ''}>${this.esc(labelWithForge('blade', v))}</option>`).join('');
                const rOpts = [...new Set([r.ratchet_id, ...ratchets])].map(v => `<option value="${this.esc(v)}" ${v === r.ratchet_id ? 'selected' : ''}>${this.esc(labelWithForge('ratchet', v))}</option>`).join('');
                const biOpts = [...new Set([r.bit_id, ...bits])].map(v => `<option value="${this.esc(v)}" ${v === r.bit_id ? 'selected' : ''}>${this.esc(labelWithForge('bit', v))}</option>`).join('');

                return `
                    <div class="pixel-inset p-3 space-y-2.5 ${slotNum > 0 ? 'border-amber-400 bg-slate-900/90' : 'border-slate-700'}">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-pixel text-[10px] px-2 py-1 bg-cyan-500/20 border border-cyan-400 text-cyan-200">
                                    NV.${r.level}
                                </span>
                                <div>
                                    <div class="font-pixel text-[10px] text-white">
                                        ${this.esc(r.custom_name)}
                                        <span class="text-amber-300 ml-1" title="Bono de Afinidad en combate">★${r.affinity} (+${Math.min(10, Number(r.affinity || 0)) * 2}% pot.)</span>
                                    </div>
                                    <div class="text-sm text-slate-400">
                                        XP ${r.xp || 0}/${xpTarget} (${xpPct}%) · A${stats.atk ?? 12}/D${stats.def ?? 12}/S${stats.sta ?? 12} · 🔧 ${r.integrity}%
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-1">
                                ${[1, 2, 3].map(n => `
                                    <button type="button" onclick="RpgGame.assignDraftSlot(${r.id}, ${n})"
                                            class="px-2.5 py-1 font-pixel text-[8px] border ${slotNum === n ? 'bg-amber-400 text-slate-950 border-yellow-100' : 'bg-slate-950 text-slate-300 border-slate-600 hover:border-amber-400'}">
                                        ${n}º
                                    </button>
                                `).join('')}
                                ${slotNum > 0 ? `
                                    <button type="button" onclick="RpgGame.assignDraftSlot(${r.id}, 0)"
                                            class="px-2 py-1 font-pixel text-[8px] border border-slate-700 bg-slate-900 text-slate-400 hover:text-rose-300">
                                        RESERVA
                                    </button>
                                ` : ''}
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-2">
                            <select id="eq-blade-${r.id}" class="pixel-input text-base">${bOpts}</select>
                            <select id="eq-ratchet-${r.id}" class="pixel-input text-base">${rOpts}</select>
                            <select id="eq-bit-${r.id}" class="pixel-input text-base">${biOpts}</select>
                            <button type="button" onclick="RpgGame.saveRecruitEquip(${r.id})" class="pixel-btn pixel-btn-cyan text-[8px]">
                                EQUIPAR PIEZAS
                            </button>
                        </div>
                    </div>
                `;
            }).join('');
        },

        getAct1Quests() {
            const hqJudge = this.getStoryName('hq_judge', 'Juez Curro');
            const parkJudge = this.getStoryName('park_judge', 'Comandante Vega');
            const spyName = this.getStoryName('frontier_spy', 'Espía Vex');
            const friendName = this.getStoryName('friend_partner', 'Dani');

            return [
                {
                    id: 'q_prologue',
                    done: Boolean(this.flags.prologue_seen && this.flags.intro_friend_seen),
                    title: `1. Noticias desde BCN`,
                    desc: `Escucha lo que le ocurrió a ${friendName} en el torneo de Barcelona y el cierre preventivo de las murallas.`,
                    where: 'Plaza del Arenal',
                    hint: `Habla con ${friendName} en la Plaza del Arenal.`,
                },
                {
                    id: 'q_juez',
                    done: Boolean(this.flags.talked_hq_judge || this.flags.visited_jerez_juez),
                    title: `2. Audiencia con ${hqJudge}`,
                    desc: `Entra en la Sede de ${hqJudge} para informarle de lo ocurrido en BCN y conocer el plan de Jerez.`,
                    where: 'Edificio Este de Plaza del Arenal',
                    hint: `Visita el edificio Este de la Plaza del Arenal.`,
                },
                {
                    id: 'q_bodegon',
                    done: Boolean(this.flags.shop_purchased_once || this.flags.workshop_upgraded_once),
                    title: '3. Acero Gaditano en El Bodegón',
                    desc: 'Compra suministros o forja una pieza (+1 a +5) en el yunque de El Bodegón del Giro.',
                    where: 'Edificio Oeste de Plaza del Arenal',
                    hint: 'Pista: entra en el edificio Oeste de la Plaza para equiparte.',
                },
                {
                    id: 'q_atillo',
                    done: Boolean(this.flags.boss_jerez_parque_defeated),
                    title: `4. La Prueba de ${parkJudge}`,
                    desc: `Explora el Jardín Escénico El Atillo y supera en combate a ${parkJudge}, cofundador del beyblade en Jerez.`,
                    where: 'Jardín Escénico El Atillo (Salida Oeste)',
                    hint: 'Pista: toma la salida Oeste de la Plaza hacia el parque.',
                },
                {
                    id: 'q_copa',
                    done: Boolean(this.flags.jerez_tournament_champion || (this.profile.seals || 0) >= 1),
                    title: '5. Campeón del Estadio Real de Jerez',
                    desc: 'Supera las 3 rondas de la Copa Real para ganar el Sello Real de Jerez y subir el tope a NV.25.',
                    where: 'Estadio Real de Jerez (Salida Este)',
                    hint: 'Pista: cuando tengas el aval del parque, ve al Estadio Real (Este).',
                },
                {
                    id: 'q_frontera',
                    done: Boolean(this.flags.aberracion_vex_defeated),
                    title: `6. El Infiltrado del Portón Norte`,
                    desc: `Con el Sello Real en tu poder, derrota a ${spyName} en la Frontera Norte para descubrir quién está detrás de BCN.`,
                    where: 'Frontera Norte (Salida Norte)',
                    hint: 'Pista: con el Sello Real, investiga la salida Norte de la Plaza.',
                },
            ];
        },

        getSideQuests() {
            const friendName = this.getStoryName('friend_partner', 'Dani');
            const maxForgeLvl = (this.profile?.inventories || []).reduce((m, it) => Math.max(m, Number(it.upgrade_level || 0)), 0);
            const winsCount = Number(this.flags?.battles_won || 0);

            const all = [
                {
                    id: 'sq_dani_spar',
                    unlocked: Boolean(this.flags.sq_dani_unlocked || this.flags.intro_friend_seen),
                    done: Boolean(this.flags.sq_dani_done),
                    title: `Promesa con ${friendName}`,
                    desc: `Echa un duelo amistoso contra ${friendName} en la Plaza del Arenal para medir vuestro nivel.`,
                    where: 'Plaza del Arenal',
                },
                {
                    id: 'sq_blas_forge',
                    unlocked: Boolean(this.flags.sq_blas_unlocked),
                    done: maxForgeLvl >= 2,
                    title: 'El Secreto del Acero Gaditano',
                    desc: 'Maestro Blas te reta a templar cualquier pieza hasta nivel +2 o superior en el yunque.',
                    where: 'El Bodegón del Giro',
                },
                {
                    id: 'sq_marcos_bcn',
                    unlocked: Boolean(this.flags.sq_marcos_unlocked),
                    done: winsCount >= 3,
                    title: 'Pistas del Escándalo de BCN',
                    desc: `Reúne testimonios venciendo al menos 3 combates en Jerez (${Math.min(3, winsCount)}/3 victorias).`,
                    where: 'Plaza del Arenal / El Atillo',
                },
            ];
            return all.filter(q => q.unlocked);
        },

        switchQuestsTab(tab) {
            const isMain = tab !== 'side';
            document.getElementById('quests-pane-main')?.classList.toggle('hidden', !isMain);
            document.getElementById('quests-pane-side')?.classList.toggle('hidden', isMain);
            const bMain = document.getElementById('btn-tab-q-main');
            const bSide = document.getElementById('btn-tab-q-side');
            if (bMain) bMain.className = `pixel-btn ${isMain ? 'pixel-btn-gold' : 'pixel-btn-slate'} text-[8px] sm:text-[9px]`;
            if (bSide) bSide.className = `pixel-btn ${!isMain ? 'pixel-btn-cyan' : 'pixel-btn-slate'} text-[8px] sm:text-[9px]`;
        },

        renderQuestsChecklist() {
            const quests = this.getAct1Quests();
            const doneCount = quests.filter(q => q.done).length;
            const pct = Math.round((doneCount / quests.length) * 100);
            const nextQuestIdx = quests.findIndex(q => !q.done);
            const nextQuest = nextQuestIdx >= 0 ? quests[nextQuestIdx] : null;

            const progBar = document.getElementById('quests-progress-bar');
            const progTxt = document.getElementById('quests-progress-text');
            if (progBar) progBar.style.width = `${pct}%`;
            if (progTxt) progTxt.textContent = `${doneCount} / ${quests.length} COMPLETADAS (${pct}%)`;

            const nextBox = document.getElementById('quests-next-highlight');
            if (nextBox) {
                if (nextQuest) {
                    nextBox.innerHTML = `
                        <div class="font-pixel text-[9px] text-amber-300">🎯 OBJETIVO ACTUAL</div>
                        <div class="mt-1 font-pixel text-[10px] text-white">${this.esc(nextQuest.title)}</div>
                        <div class="mt-0.5 text-lg text-slate-200">${this.esc(nextQuest.desc)}</div>
                        <div class="mt-1 text-base text-cyan-300">📍 ${this.esc(nextQuest.where)}</div>
                    `;
                } else {
                    nextBox.innerHTML = `
                        <div class="font-pixel text-[10px] text-emerald-300">🏆 ¡ACTO I COMPLETADO AL 100%!</div>
                        <div class="mt-1 text-lg text-slate-200">Has completado la historia de Jerez. Sigue mejorando piezas y completando secundarias mientras llega el Acto II.</div>
                    `;
                }
            }

            const listEl = document.getElementById('quest-log-list');
            if (listEl) {
                listEl.innerHTML = quests.map((q, idx) => {
                    const isCurrent = nextQuest && nextQuest.id === q.id;
                    const isHiddenFuture = !q.done && nextQuestIdx >= 0 && idx > nextQuestIdx;

                    if (isHiddenFuture) {
                        return `
                            <div class="pixel-inset p-3 flex items-start gap-3 border-slate-800 bg-slate-950/70 opacity-80">
                                <div class="mt-0.5 w-6 h-6 shrink-0 border-2 border-slate-700 bg-slate-950 flex items-center justify-center font-pixel text-[10px] text-slate-500">🔒</div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-pixel text-[9px] text-slate-400">${idx + 1}. ??? (OCULTA)</span>
                                        <span class="font-pixel text-[7px] px-2 py-0.5 border border-slate-700 text-slate-500">BLOQUEADA</span>
                                    </div>
                                    <p class="mt-1 text-base text-slate-400 italic">${this.esc(q.hint || 'Sigue avanzando en la historia para descubrir este objetivo.')}</p>
                                </div>
                            </div>
                        `;
                    }

                    const borderCls = q.done
                        ? 'border-emerald-500/60 bg-emerald-950/20'
                        : (isCurrent ? 'border-amber-400 bg-amber-950/20' : 'border-slate-700');

                    return `
                        <div class="pixel-inset p-3 flex items-start gap-3 ${borderCls}">
                            <div class="mt-0.5 w-6 h-6 shrink-0 border-2 flex items-center justify-center font-pixel text-xs ${q.done ? 'border-emerald-400 bg-emerald-500 text-slate-950' : 'border-slate-500 bg-slate-950 text-slate-500'}">
                                ${q.done ? '✓' : ''}
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-pixel text-[9px] sm:text-[10px] ${q.done ? 'text-emerald-300 line-through opacity-90' : 'text-white'}">
                                        ${this.esc(q.title)}
                                    </span>
                                    <span class="font-pixel text-[8px] px-2 py-0.5 border ${q.done ? 'border-emerald-400 text-emerald-300 bg-emerald-950/60' : 'border-amber-400 text-amber-300 bg-amber-950/60'}">
                                        ${q.done ? 'COMPLETADA' : 'EN CURSO'}
                                    </span>
                                </div>
                                <p class="mt-1 text-base sm:text-lg text-slate-300 leading-snug">${this.esc(q.desc)}</p>
                                <div class="mt-1 text-sm text-cyan-300">📍 ${this.esc(q.where)}</div>
                            </div>
                        </div>
                    `;
                }).join('');
            }

            // Pestaña de Misiones Secundarias
            const sideQuests = this.getSideQuests();
            const sideCountEl = document.getElementById('side-quests-count');
            if (sideCountEl) sideCountEl.textContent = String(sideQuests.length);

            const sideListEl = document.getElementById('side-quest-log-list');
            if (sideListEl) {
                sideListEl.innerHTML = sideQuests.length
                    ? sideQuests.map((sq) => `
                        <div class="pixel-inset p-3 flex items-start gap-3 ${sq.done ? 'border-emerald-500/60 bg-emerald-950/20' : 'border-cyan-500/50 bg-cyan-950/15'}">
                            <div class="mt-0.5 w-6 h-6 shrink-0 border-2 flex items-center justify-center font-pixel text-xs ${sq.done ? 'border-emerald-400 bg-emerald-500 text-slate-950' : 'border-cyan-400 bg-slate-950 text-cyan-300'}">
                                ${sq.done ? '✓' : '★'}
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-pixel text-[9px] ${sq.done ? 'text-emerald-300 line-through' : 'text-cyan-200'}">${this.esc(sq.title)}</span>
                                    <span class="font-pixel text-[7px] px-2 py-0.5 border ${sq.done ? 'border-emerald-400 text-emerald-300' : 'border-cyan-400 text-cyan-300'}">
                                        ${sq.done ? 'COMPLETADA' : 'ACTIVA'}
                                    </span>
                                </div>
                                <p class="mt-1 text-base text-slate-300 leading-snug">${this.esc(sq.desc)}</p>
                                <div class="mt-1 text-sm text-amber-300">📍 ${this.esc(sq.where)}</div>
                            </div>
                        </div>
                    `).join('')
                    : '<div class="pixel-inset p-4 text-center text-slate-400 text-lg">Habla con los vecinos, herreros y árbitros de Jerez para descubrir misiones secundarias.</div>';
            }

            const galleryEl = document.getElementById('quests-cinematics-gallery');
            if (galleryEl) {
                const friendName = this.getStoryName('friend_partner', 'Dani');
                const parkJudge = this.getStoryName('park_judge', 'Comandante Vega');
                const scenes = [
                    { key: 'prologue',              label: '🎬 Prólogo: Murallas',      unlocked: true },
                    { key: 'dani_intro',            label: `🎬 Regreso de ${friendName}`, unlocked: Boolean(this.flags.intro_friend_seen) },
                    { key: 'vega_victory',          label: `🎬 El Atillo (${parkJudge})`, unlocked: Boolean(this.flags.boss_jerez_parque_defeated || this.flags.cin_vega_seen) },
                    { key: 'tournament_coronation', label: '🏆 Coronación Jerez',       unlocked: Boolean(this.flags.jerez_tournament_champion || (this.profile.seals || 0) >= 1) },
                    { key: 'vex_gate_open',         label: '👤 La Silueta Norte',       unlocked: Boolean(this.flags.aberracion_vex_defeated || this.flags.cin_vex_seen) },
                ];
                galleryEl.innerHTML = scenes.map((sc) => {
                    if (!sc.unlocked) {
                        return `<span class="px-2.5 py-1.5 font-pixel text-[8px] border border-slate-800 bg-slate-950 text-slate-600">🔒 ???</span>`;
                    }
                    const fn = sc.key === 'prologue'
                        ? `RpgGame.closeOverlay('modal-quests'); RpgGame.openPrologue();`
                        : `RpgGame.closeOverlay('modal-quests'); RpgGame.playCinematic('${sc.key}');`;
                    return `<button type="button" onclick="${fn}" class="pixel-btn pixel-btn-slate text-[8px]">${sc.label}</button>`;
                }).join('');
            }
        },

        async saveRecruitEquip(recruitId) {
            const blade_id = document.getElementById(`eq-blade-${recruitId}`).value;
            const ratchet_id = document.getElementById(`eq-ratchet-${recruitId}`).value;
            const bit_id = document.getElementById(`eq-bit-${recruitId}`).value;
            await this.postTeamUpdate({ equip_recruit_id: recruitId, blade_id, ratchet_id, bit_id });
        },

        async saveActiveTrio() {
            const compactIds = (this.teamOrderDraft || []).filter(id => id != null).map(Number);
            if (compactIds.length < 1 || compactIds.length > 3) {
                this.toast('Asigna entre 1 y 3 bladers titulares (1º, 2º, 3º).', true);
                return;
            }
            await this.postTeamUpdate({ active_ids: compactIds });
        },

        async postTeamUpdate(payload) {
            try {
                const res = await fetch(global.RPG_PLAY_BOOT.routes.teamUpdate, {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Error al actualizar equipo.');
                this.profile = data.profile;
                this.refreshHud();
                this.renderTeamModal();
                this.setSaveIndicator('☁ GUARDADO');
                Sfx.confirm();
                this.toast(data.message);
            } catch (e) {
                this.toast(e.message, true);
            }
        },

        // =========================================================================
        // MAPA DE VIAJE RÁPIDO, TABLÓN SE BUSCA (CAZAS DIARIAS) Y BEY-DEX
        // =========================================================================
        openFastTravelModal() {
            if (this.globalSettings?.features?.fast_travel === false) {
                this.toast('El Viaje Rápido está desactivado por el Staff.', true);
                return;
            }
            const zones = [
                { id: 'jerez_plaza',    label: 'Plaza del Arenal',           desc: 'Hub Central · Tablón Se Busca', always: true },
                { id: 'jerez_parque',   label: 'Jardín Escénico El Atillo',  desc: 'Comunidad SBBL · Comandante Vega' },
                { id: 'jerez_bodegon',  label: 'El Bodegón del Giro',        desc: 'Tienda Diaria y Taller (+0 a +5)' },
                { id: 'jerez_juez',     label: 'Sede del Juez Curro',        desc: 'Reglamento y Arbitraje Oficial' },
                { id: 'jerez_estadio',  label: 'Estadio Real de Jerez',      desc: 'Copa Oficial por el Sello Real' },
                { id: 'jerez_frontera', label: 'Frontera Norte a Sevilla',   desc: 'Murallas del Reino · Aberración' },
            ];

            document.getElementById('fast-travel-list').innerHTML = zones.map((z) => {
                const visited = z.always || Boolean(this.flags['visited_' + z.id]) || this.currentMap.id === z.id;
                const here = this.currentMap.id === z.id;
                const mapDef = MAPS[z.id];
                return `
                    <button type="button" ${(!visited || here) ? 'disabled' : ''}
                            onclick="RpgGame.closeOverlay('modal-fast-travel'); RpgGame.transitionToMap('${z.id}', ${mapDef.spawn.x}, ${mapDef.spawn.y});"
                            class="pixel-inset p-3 text-left transition ${here ? 'border-amber-400 bg-amber-950/20' : (visited ? 'hover:border-emerald-400 cursor-pointer' : 'opacity-45 cursor-not-allowed')}">
                        <div class="flex items-center justify-between gap-1">
                            <span class="font-pixel text-[9px] ${here ? 'text-amber-300' : (visited ? 'text-white' : 'text-slate-500')}">${this.esc(z.label)}</span>
                            <span class="font-pixel text-[7px] ${here ? 'text-amber-300' : (visited ? 'text-emerald-300' : 'text-slate-500')}">
                                ${here ? 'AQUÍ' : (visited ? 'VIAJAR' : 'SIN VISITAR')}
                            </span>
                        </div>
                        <div class="text-sm text-slate-400 mt-1">${this.esc(z.desc)}</div>
                    </button>
                `;
            }).join('');

            this.openOverlay('modal-fast-travel');
        },

        async openBountiesModal() {
            this.openOverlay('modal-bounties');
            const box = document.getElementById('bounties-list');
            box.innerHTML = '<div class="text-center text-slate-400 py-4">Consultando carteles Se Busca del día...</div>';

            try {
                const res = await fetch(global.RPG_PLAY_BOOT.routes.bounties, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'No disponible.');

                box.innerHTML = (data.bounties || []).map((b, idx) => `
                    <div class="pixel-inset p-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 ${b.claimed ? 'border-emerald-500/50 opacity-75' : 'border-amber-500/50'}">
                        <div>
                            <div class="font-pixel text-[10px] text-amber-300">
                                ${'★'.repeat(b.difficulty_stars || 1)} ${this.esc(b.display_name)} ${b.on_fire ? '🔥' : ''}
                            </div>
                            <div class="text-sm text-cyan-300">${this.esc(b.region)} · NV.${b.level} · Recompensa: 🪙 ${b.reward_coins} + Contrato</div>
                            <div class="text-base text-slate-300 italic">"${this.esc(b.battle_cry)}"</div>
                        </div>
                        <button type="button" onclick="RpgGame.challengeBounty(${idx})"
                                class="pixel-btn ${b.claimed ? 'pixel-btn-slate' : 'pixel-btn-rose'} text-[9px] shrink-0">
                            ${b.claimed ? '✔ REPETIR DUELO' : '🎯 CAZAR AHORA'}
                        </button>
                    </div>
                `).join('');
            } catch (e) {
                box.innerHTML = `<div class="text-center text-rose-400 py-4">${this.esc(e.message)}</div>`;
            }
        },

        async challengeBounty(index) {
            try {
                const res = await fetch(global.RPG_PLAY_BOOT.routes.bountiesChallenge, {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({ bounty_index: index }),
                });
                const data = await res.json();
                if (!res.ok || !data.encounter) throw new Error(data.message || 'No se pudo iniciar la caza.');
                this.closeOverlay('modal-bounties');
                this.tournamentState = null;
                this.launchVsAndBattle(data.encounter, 'xtreme', true);
            } catch (e) {
                this.toast(e.message, true);
            }
        },

        openBeyDexModal() {
            const recs = this.profile.recruits || [];
            const inv = this.profile.inventories || [];
            const wins = Number(this.flags.battles_won || 0);

            document.getElementById('beydex-stats').innerHTML = `
                <div class="pixel-inset p-2"><div class="font-pixel text-[8px] text-slate-400">RECLUTAS</div><div class="font-pixel text-sm text-amber-300 mt-1">${recs.length}</div></div>
                <div class="pixel-inset p-2"><div class="font-pixel text-[8px] text-slate-400">PIEZAS ÚNICAS</div><div class="font-pixel text-sm text-cyan-300 mt-1">${inv.length}</div></div>
                <div class="pixel-inset p-2"><div class="font-pixel text-[8px] text-slate-400">VICTORIAS</div><div class="font-pixel text-sm text-emerald-300 mt-1">${wins}</div></div>
            `;

            document.getElementById('beydex-list').innerHTML = recs.map((r) => `
                <div class="pixel-inset p-2.5">
                    <div class="flex items-center justify-between">
                        <span class="font-pixel text-[9px] text-white">${this.esc(r.custom_name)}</span>
                        <span class="font-pixel text-[8px] text-amber-300">NV.${r.level} · ★${r.affinity}</span>
                    </div>
                    <div class="text-sm text-cyan-300 mt-1">${this.esc(r.blade_id)} · ${this.esc(r.ratchet_id)} · ${this.esc(r.bit_id)}</div>
                    <div class="text-xs text-purple-300 mt-0.5">Rareza: ${this.esc((r.rarity || 'silver').toUpperCase())} · Pasiva: ${this.esc(r.passive_code || 'steady_launch')}</div>
                </div>
            `).join('');

            this.openOverlay('modal-beydex');
        },

        // =========================================================================
        // AJUSTES EN VIVO Y HUD
        // =========================================================================
        applySettingsUI() {
            const showDpad = this.userSettings?.show_dpad !== false;
            const dpad = document.getElementById('mobile-controls-bar');
            if (dpad) dpad.classList.toggle('dpad-hidden', !showDpad);
            Sfx.enabled = this.userSettings?.sfx_enabled !== false;
            Bgm.sync(this.userSettings?.bgm_enabled !== false);
        },

        async savePlaySettings(e) {
            e.preventDefault();
            const payload = {
                sfx_enabled: document.getElementById('play-set-sfx').checked,
                bgm_enabled: document.getElementById('play-set-bgm').checked,
                text_speed: document.getElementById('play-set-speed').value,
                show_dpad: document.getElementById('play-set-dpad').checked,
                default_battle_mode: document.getElementById('play-set-mode').value,
                battle_cry: document.getElementById('play-set-cry').value.trim(),
                allow_as_npc: document.getElementById('play-set-npc').checked,
            };

            try {
                const res = await fetch(global.RPG_PLAY_BOOT.routes.updateSettings, {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Error al guardar ajustes.');
                this.userSettings = data.settings;
                this.applySettingsUI();
                if (global.RpgBattleArena) {
                    global.RpgBattleArena.toggleAutoMode(this.userSettings.default_battle_mode === 'auto');
                }
                this.closeOverlay('modal-play-settings');
                this.toast('Ajustes actualizados.');
            } catch (err) {
                this.toast(err.message, true);
            }
        },

        getPlayerLevelCap() {
            const seals = Math.min(4, Math.max(0, Number(this.profile?.seals || 0)));
            const key = `level_cap_${seals}_seals`;
            const fromSettings = Number(this.globalSettings?.[key]);
            if (Number.isFinite(fromSettings) && fromSettings > 0) return fromSettings;
            return Math.min(50, 15 + seals * 10);
        },

        getPlayerLevel() {
            const xpPerLvl = Math.max(25, Number(this.globalSettings?.xp_per_level || 100));
            const raw = Math.max(1, Math.floor((this.profile?.xp_total || 0) / xpPerLvl) + 1);
            return Math.min(this.getPlayerLevelCap(), raw);
        },

        // =========================================================================
        // ENDGAME: MODO NACIONAL (LIBRE VS ESPAÑA + DRAFT ESTRATÉGICO POR PUNTOS)
        // =========================================================================
        nationalState: {
            status: null,
            activeTab: 'free',
            draftSlots: [],
        },

        async openNationalModal() {
            Sfx.confirm();
            this.openOverlay('modal-national');
            const lockedBox = document.getElementById('national-locked-box');
            const unlockedBox = document.getElementById('national-unlocked-box');
            if (lockedBox) lockedBox.classList.add('hidden');
            if (unlockedBox) unlockedBox.classList.add('hidden');

            try {
                const res = await fetch(global.RPG_PLAY_BOOT.routes.nationalStatus, {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();
                if (!res.ok || !data.status) {
                    throw new Error(data.message || 'No se pudo cargar el Modo Nacional.');
                }

                const st = data.status;
                this.nationalState.status = st;

                if (!st.enabled) {
                    if (lockedBox) {
                        lockedBox.classList.remove('hidden');
                        document.getElementById('national-locked-msg').textContent = 'El Modo Nacional está temporalmente desactivado por el Consejo SBBL.';
                    }
                    return;
                }

                if (!st.unlocked) {
                    if (lockedBox) {
                        lockedBox.classList.remove('hidden');
                        document.getElementById('national-locked-msg').textContent = st.reason || 'Completa el Acto I para desbloquear el Modo Nacional.';
                    }
                    return;
                }

                if (unlockedBox) unlockedBox.classList.remove('hidden');
                document.getElementById('nat-stat-free-wins').textContent = String(st.free_wins ?? 0);
                document.getElementById('nat-stat-draft-streak').textContent = String(st.draft_streak ?? 0);
                document.getElementById('nat-stat-draft-best').textContent = String(st.draft_best_streak ?? 0);
                document.getElementById('nat-free-mult').textContent = `x${Number(st.reward_mult || 1.35).toFixed(2)}`;

                const btnFreeTab = document.getElementById('btn-tab-nat-free');
                const btnDraftTab = document.getElementById('btn-tab-nat-draft');
                if (btnFreeTab) btnFreeTab.classList.toggle('hidden', !st.free_enabled);
                if (btnDraftTab) btnDraftTab.classList.toggle('hidden', !st.draft_enabled);

                if (!this.nationalState.draftSlots.length && st.catalog) {
                    this.autoFillNationalDraft(true);
                } else {
                    this.renderNationalDraftBuilder();
                }

                const defaultTab = st.free_enabled ? (this.nationalState.activeTab === 'draft' && st.draft_enabled ? 'draft' : 'free') : 'draft';
                this.switchNationalTab(defaultTab);
            } catch (err) {
                this.toast(err.message || 'Error cargando Modo Nacional.', true);
                this.closeOverlay('modal-national');
            }
        },

        switchNationalTab(tab) {
            const st = this.nationalState.status;
            if (!st) return;
            if (tab === 'free' && !st.free_enabled) tab = 'draft';
            if (tab === 'draft' && !st.draft_enabled) tab = 'free';
            this.nationalState.activeTab = tab;

            const isFree = tab === 'free';
            document.getElementById('nat-pane-free')?.classList.toggle('hidden', !isFree);
            document.getElementById('nat-pane-draft')?.classList.toggle('hidden', isFree);

            const bFree = document.getElementById('btn-tab-nat-free');
            const bDraft = document.getElementById('btn-tab-nat-draft');
            if (bFree) bFree.className = `pixel-btn ${isFree ? 'pixel-btn-gold' : 'pixel-btn-slate'} text-[8px] sm:text-[9px]`;
            if (bDraft) bDraft.className = `pixel-btn ${!isFree ? 'pixel-btn-gold' : 'pixel-btn-slate'} text-[8px] sm:text-[9px]`;

            if (!isFree) {
                this.renderNationalDraftBuilder();
            }
        },

        getNationalPart(categoryPlural, name) {
            const list = this.nationalState.status?.catalog?.[categoryPlural] || [];
            return list.find(p => p.name === name) || null;
        },

        computeNationalDraftSummary() {
            const st = this.nationalState.status || {};
            const budget = Number(st.current_budget || st.base_budget || 100);
            const upgCost = 4;
            const slots = this.nationalState.draftSlots || [];

            let total = 0;
            const seenBlades = new Set();
            const seenRatchets = new Set();
            const seenBits = new Set();
            let duplicateError = null;

            slots.forEach((s, idx) => {
                const b = this.getNationalPart('blades', s.blade);
                const r = this.getNationalPart('ratchets', s.ratchet);
                const bt = this.getNationalPart('bits', s.bit);
                const upg = Math.max(0, Math.min(3, Number(s.upgrade_level || 0)));

                total += (b ? Number(b.point_cost || 10) : 0)
                    + (r ? Number(r.point_cost || 8) : 0)
                    + (bt ? Number(bt.point_cost || 8) : 0)
                    + (upg * upgCost);

                if (s.blade && seenBlades.has(s.blade)) duplicateError = `Blade repetido en Bey #${idx + 1}: ${s.blade}`;
                if (s.ratchet && seenRatchets.has(s.ratchet)) duplicateError = `Ratchet repetido en Bey #${idx + 1}: ${s.ratchet}`;
                if (s.bit && seenBits.has(s.bit)) duplicateError = `Bit repetido en Bey #${idx + 1}: ${s.bit}`;
                if (s.blade) seenBlades.add(s.blade);
                if (s.ratchet) seenRatchets.add(s.ratchet);
                if (s.bit) seenBits.add(s.bit);
            });

            let error = duplicateError;
            if (!error && total > budget) {
                error = `Excedes el presupuesto (${total} / ${budget} pts). Ajusta piezas o mejoras.`;
            }
            if (!error && slots.length !== 3) {
                error = 'Debes configurar exactamente 3 Beys.';
            }

            return { total, budget, error, valid: !error };
        },

        autoFillNationalDraft(silent = false) {
            const st = this.nationalState.status;
            if (!st || !st.catalog) return;
            const budget = Number(st.current_budget || st.base_budget || 100);
            const upgCost = 4;

            const sortCheap = (arr) => [...(arr || [])].sort((a, b) => Number(a.point_cost || 10) - Number(b.point_cost || 10));
            const blades = sortCheap(st.catalog.blades);
            const ratchets = sortCheap(st.catalog.ratchets);
            const bits = sortCheap(st.catalog.bits);
            if (blades.length < 3 || ratchets.length < 3 || bits.length < 3) return;

            // Intentar varias combinaciones aleatorias que quepan en presupuesto y aprovechen al menos el 80%
            let bestSlots = null;
            let bestTotal = -1;

            for (let attempt = 0; attempt < 35; attempt++) {
                const pick3 = (pool) => {
                    const copy = [...pool];
                    for (let i = copy.length - 1; i > 0; i--) {
                        const j = Math.floor(Math.random() * (i + 1));
                        [copy[i], copy[j]] = [copy[j], copy[i]];
                    }
                    return copy.slice(0, 3);
                };
                const pb = attempt === 34 ? blades.slice(0, 3) : pick3(blades);
                const pr = attempt === 34 ? ratchets.slice(0, 3) : pick3(ratchets);
                const pbt = attempt === 34 ? bits.slice(0, 3) : pick3(bits);

                const candidate = [0, 1, 2].map(i => ({
                    blade: pb[i].name,
                    ratchet: pr[i].name,
                    bit: pbt[i].name,
                    upgrade_level: 0,
                }));
                let sum = [0, 1, 2].reduce((acc, i) => acc + Number(pb[i].point_cost || 10) + Number(pr[i].point_cost || 8) + Number(pbt[i].point_cost || 8), 0);
                if (sum <= budget) {
                    // Invertir sobrante en mejoras +1..+3
                    let guard = 0;
                    while (sum + upgCost <= budget && guard < 9) {
                        const idx = guard % 3;
                        if (candidate[idx].upgrade_level < 3) {
                            candidate[idx].upgrade_level++;
                            sum += upgCost;
                        }
                        guard++;
                    }
                    if (sum > bestTotal) {
                        bestTotal = sum;
                        bestSlots = candidate;
                    }
                }
            }

            if (!bestSlots) {
                bestSlots = [0, 1, 2].map(i => ({
                    blade: blades[i].name,
                    ratchet: ratchets[i].name,
                    bit: bits[i].name,
                    upgrade_level: 0,
                }));
            }

            this.nationalState.draftSlots = bestSlots;
            this.renderNationalDraftBuilder();
            if (!silent) {
                Sfx.confirm();
                this.toast('🎲 Deck 3on3 auto-armado dentro del presupuesto.');
            }
        },

        onNationalDraftChange(slotIdx, field, value) {
            if (!this.nationalState.draftSlots[slotIdx]) return;
            this.nationalState.draftSlots[slotIdx][field] = field === 'upgrade_level' ? Number(value || 0) : String(value);
            this.renderNationalDraftBuilder();
        },

        renderNationalDraftBuilder() {
            const st = this.nationalState.status;
            const container = document.getElementById('nat-draft-slots');
            if (!st || !st.catalog || !container) return;

            const upgCost = 4;
            const blades = st.catalog.blades || [];
            const ratchets = st.catalog.ratchets || [];
            const bits = st.catalog.bits || [];

            container.innerHTML = this.nationalState.draftSlots.map((slot, idx) => {
                const b = this.getNationalPart('blades', slot.blade);
                const r = this.getNationalPart('ratchets', slot.ratchet);
                const bt = this.getNationalPart('bits', slot.bit);
                const upg = Number(slot.upgrade_level || 0);
                const slotCost = (b ? Number(b.point_cost || 10) : 0)
                    + (r ? Number(r.point_cost || 8) : 0)
                    + (bt ? Number(bt.point_cost || 8) : 0)
                    + (upg * upgCost);

                const renderOpts = (list, current) => list.map(p =>
                    `<option value="${this.esc(p.name)}" ${p.name === current ? 'selected' : ''}>${this.esc(p.name)} (${p.point_cost}p)</option>`
                ).join('');

                return `
                    <div class="pixel-inset p-2.5 space-y-1.5 bg-slate-950/80">
                        <div class="flex items-center justify-between border-b border-slate-800 pb-1">
                            <span class="font-pixel text-[8px] text-amber-300">BEY #${idx + 1}</span>
                            <span class="font-pixel text-[8px] text-purple-300">${slotCost} PTS</span>
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-400">Blade</label>
                            <select onchange="RpgGame.onNationalDraftChange(${idx}, 'blade', this.value)" class="pixel-input w-full text-sm py-1">
                                ${renderOpts(blades, slot.blade)}
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-400">Ratchet</label>
                            <select onchange="RpgGame.onNationalDraftChange(${idx}, 'ratchet', this.value)" class="pixel-input w-full text-sm py-1">
                                ${renderOpts(ratchets, slot.ratchet)}
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-400">Bit</label>
                            <select onchange="RpgGame.onNationalDraftChange(${idx}, 'bit', this.value)" class="pixel-input w-full text-sm py-1">
                                ${renderOpts(bits, slot.bit)}
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-400">Mejora (+${upgCost}p/niv)</label>
                            <select onchange="RpgGame.onNationalDraftChange(${idx}, 'upgrade_level', this.value)" class="pixel-input w-full text-sm py-1">
                                ${[0, 1, 2, 3].map(u => `<option value="${u}" ${upg === u ? 'selected' : ''}>+${u} (${u * upgCost} pts)</option>`).join('')}
                            </select>
                        </div>
                    </div>
                `;
            }).join('');

            const summary = this.computeNationalDraftSummary();
            const pct = Math.min(100, Math.round((summary.total / Math.max(1, summary.budget)) * 100));
            const txtEl = document.getElementById('nat-draft-budget-text');
            const barEl = document.getElementById('nat-draft-budget-bar');
            const errEl = document.getElementById('nat-draft-error');

            if (txtEl) {
                txtEl.textContent = `${summary.total} / ${summary.budget} PTS`;
                txtEl.className = 'font-pixel text-[10px] ' + (summary.total > summary.budget ? 'text-rose-400' : 'text-emerald-300');
            }
            if (barEl) {
                barEl.style.width = `${pct}%`;
                barEl.className = 'h-full transition-all ' + (summary.total > summary.budget ? 'bg-rose-500' : 'bg-gradient-to-r from-purple-500 to-cyan-400');
            }
            if (errEl) {
                errEl.classList.toggle('hidden', !summary.error);
                errEl.textContent = summary.error || '';
            }

            const btnTact = document.getElementById('btn-nat-draft-tactical');
            const btnAuto = document.getElementById('btn-nat-draft-auto');
            if (btnTact) btnTact.disabled = !summary.valid;
            if (btnAuto) btnAuto.disabled = !summary.valid;
        },

        async startNationalFreeBattle() {
            const btn = document.getElementById('btn-nat-free-fight');
            if (btn) btn.disabled = true;
            try {
                const res = await fetch(global.RPG_PLAY_BOOT.routes.nationalFree, {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({}),
                });
                const data = await res.json();
                if (!res.ok || !data.encounter) {
                    throw new Error(data.message || 'No se pudo generar un rival nacional.');
                }

                this.closeOverlay('modal-national');
                this.activeEncounter = data.encounter;
                this.battleStadium = data.encounter.stadium || 'xtreme';
                Sfx.confirm();
                if (global.RpgBattleArena) {
                    global.RpgBattleArena.openPreDuel(data.encounter, this.battleStadium, 'pvp');
                }
            } catch (err) {
                this.toast(err.message || 'Error iniciando duelo Nacional.', true);
            } finally {
                if (btn) btn.disabled = false;
            }
        },

        async launchNationalDraft(autoResolve = false) {
            const summary = this.computeNationalDraftSummary();
            if (!summary.valid) {
                this.toast(summary.error || 'Revisa tu deck Draft.', true);
                return;
            }

            const btnTact = document.getElementById('btn-nat-draft-tactical');
            const btnAuto = document.getElementById('btn-nat-draft-auto');
            if (btnTact) btnTact.disabled = true;
            if (btnAuto) btnAuto.disabled = true;

            try {
                const url = autoResolve
                    ? global.RPG_PLAY_BOOT.routes.nationalDraftAuto
                    : global.RPG_PLAY_BOOT.routes.nationalDraftStart;

                const res = await fetch(url, {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({
                        draft: this.nationalState.draftSlots,
                        launch_quality: 'good',
                    }),
                });
                const data = await res.json();
                if (!res.ok || !data.battle) {
                    throw new Error(data.message || 'No se pudo iniciar el Draft.');
                }

                if (data.profile) this.profile = data.profile;
                if (data.flags) this.flags = data.flags;
                this.refreshHud();
                this.closeOverlay('modal-national');

                if (global.RpgBattleArena) {
                    if (autoResolve) {
                        this.openOverlay('modal-battle');
                        global.RpgBattleArena.battle = data.battle;
                        global.RpgBattleArena.stadium = data.battle.stadium_type || 'xtreme';
                        global.RpgBattleArena.battleKind = 'national_draft';
                        global.RpgBattleArena.openPostDuel();
                    } else {
                        global.RpgBattleArena.resumeBattle(data.battle);
                    }
                }
            } catch (err) {
                this.toast(err.message || 'Error en Draft por Puntos.', true);
            } finally {
                if (btnTact) btnTact.disabled = false;
                if (btnAuto) btnAuto.disabled = false;
            }
        },

        refreshHud() {
            const lvl = this.getPlayerLevel();
            const cap = this.getPlayerLevelCap();
            document.getElementById('hud-blader-name').textContent = `${this.profile.blader_name} · NV.${lvl}/${cap}`;
            document.getElementById('hud-coins').textContent = this.profile.coins ?? 0;
            document.getElementById('hud-scrap').textContent = this.profile.scrap ?? 0;
            document.getElementById('hud-seals').textContent = this.profile.seals ?? 0;
            document.getElementById('hud-kits').textContent = this.profile.kits ?? 0;

            const bracketBtn = document.getElementById('hud-btn-bracket');
            if (bracketBtn) {
                bracketBtn.classList.toggle('hidden', !Boolean(this.tournamentState?.active));
            }

            const natEnabled = Boolean(this.globalSettings?.national?.enabled ?? true);
            document.getElementById('hud-btn-national')?.classList.toggle('hidden', !natEnabled);
            document.getElementById('mob-btn-national')?.classList.toggle('hidden', !natEnabled);

            const quests = this.getAct1Quests();
            const doneCount = quests.filter(q => q.done).length;
            const qBadge = document.getElementById('hud-quests-count');
            if (qBadge) qBadge.textContent = `${doneCount}/${quests.length}`;

            const nextQ = quests.find(q => !q.done);
            const ticker = document.getElementById('hud-objective-ticker');
            if (ticker) {
                ticker.textContent = nextQ
                    ? `🎯 ${nextQ.title} — 📍 ${nextQ.where}`
                    : '🏆 Acto I: Jerez completado al 100%';
            }
        },

        openOverlay(id) {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.remove('hidden');
            el.classList.add('flex');
        },

        closeOverlay(id) {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.add('hidden');
            el.classList.remove('flex');
        },

        isOverlayBlocking() {
            return ['modal-mobile-menu', 'modal-prologue', 'modal-cinematic', 'modal-tournament-bracket', 'modal-battle', 'modal-bodegon', 'modal-team', 'modal-quests', 'modal-fast-travel', 'modal-bounties', 'modal-beydex', 'modal-national', 'modal-play-settings', 'vs-splash']
                .some(id => !document.getElementById(id)?.classList.contains('hidden'));
        },

        toast(msg, isError = false) {
            const t = document.getElementById('play-toast');
            if (!t) return;
            t.textContent = msg;
            t.className = 'fixed top-14 right-3 z-50 pixel-box px-3 py-2 text-lg ' +
                (isError ? 'border-rose-500 text-rose-200' : 'border-emerald-400 text-emerald-200');
            t.classList.remove('hidden');
            clearTimeout(this._tTimer);
            this._tTimer = setTimeout(() => t.classList.add('hidden'), 3200);
        },

        headers() {
            return {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            };
        },

        esc(s) {
            return String(s ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;' }[m]));
        },
    };

    global.RpgGame = RpgGame;
    document.addEventListener('DOMContentLoaded', () => RpgGame.init());
})(window);
