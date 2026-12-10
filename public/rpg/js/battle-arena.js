/**
 * SBBL RPG — Arena Interactiva de Combate 16-bit (v2 UX Mejorada)
 * - Selección completa de orden 1º, 2º y 3º con tarjetas claras (Nivel, Tipo, Stats, Integridad y Reparación rápida)
 * - Modo Automático (🤖 AUTO-COMBATE) conmutable en Pre-Duelo y en mitad del combate
 * - Coreografía pausada y clara de finales (Spin, Over, Burst 3 piezas etiquetadas, Xtreme) con Cartel de Finalización
 *   y confirmación/pausa clara antes de cambiar de Bey o cerrar el duelo + Resumen de finales en Post-Duelo.
 */
(function (global) {
    'use strict';

    const MOVE_META = {
        xtreme_dash: {
            code: 'xtreme_dash',
            name: 'XTREME DASH',
            icon: '⚡',
            hint: 'Rompe Guardia · Sufre Contra',
            btnClass: 'pixel-btn-gold',
        },
        center_guard: {
            code: 'center_guard',
            name: 'GUARDIA CENTRAL',
            icon: '🛡️',
            hint: 'Frena Contra · Sufre Xtreme',
            btnClass: 'pixel-btn-cyan',
        },
        counter_rebound: {
            code: 'counter_rebound',
            name: 'CONTRAATAQUE',
            icon: '↩️',
            hint: 'Caza Xtreme · Cede Guardia',
            btnClass: 'pixel-btn-emerald',
        },
        signature_move: {
            code: 'signature_move',
            name: 'TÉCNICA FIRMA',
            icon: '🔥',
            hint: '100% HYPE · Crítico Total',
            btnClass: 'pixel-btn-rose',
        },
    };

    const FINISH_BANNER_META = {
        spin: {
            title: '🌀 ¡SPIN FINISH!',
            sub: '+1 PUNTO · VICTORIA POR RESISTENCIA DE GIRO',
            boxCls: 'border-sky-400 bg-sky-950/95 text-sky-200',
            titleCls: 'text-sky-300',
        },
        over: {
            title: '💥 ¡OVER FINISH!',
            sub: '+2 PUNTOS · EXPULSADO AL BOLSILLO EXTERIOR',
            boxCls: 'border-amber-400 bg-amber-950/95 text-amber-100',
            titleCls: 'text-amber-300',
        },
        burst: {
            title: '💥 ¡BURST FINISH!',
            sub: '+2 PUNTOS · ¡BEY RIVAL DESMONTADO EN 3 PIEZAS!',
            boxCls: 'border-orange-500 bg-orange-950/95 text-orange-100',
            titleCls: 'text-orange-300',
        },
        xtreme: {
            title: '⚡ ¡XTREME FINISH!',
            sub: '+3 PUNTOS · ¡IMPACTO CRÍTICO DESDE EL RIEL XTREME!',
            boxCls: 'border-yellow-300 bg-rose-950/95 text-yellow-100',
            titleCls: 'text-yellow-300',
        },
    };

    const TYPE_BADGES = {
        attack:  { label: '⚔️ ATAQUE',      cls: 'bg-rose-500/20 text-rose-300 border-rose-500/50' },
        defense: { label: '🛡️ DEFENSA',     cls: 'bg-cyan-500/20 text-cyan-300 border-cyan-500/50' },
        stamina: { label: '🌀 RESISTENCIA', cls: 'bg-amber-500/20 text-amber-300 border-amber-500/50' },
        balance: { label: '⚖️ EQUILIBRIO',  cls: 'bg-purple-500/20 text-purple-300 border-purple-500/50' },
    };

    const PASSIVE_LABELS = {
        xtreme_surge:     '⚡ Pasiva: Riel Xtreme (+Dash)',
        iron_guard:       '🛡️ Pasiva: Guardia Férrea (+Def)',
        endurance_core:   '🌀 Pasiva: Núcleo Eterno (-RPM)',
        precision_launch: '🎯 Pasiva: Pulso Preciso (+Hype)',
        boss_aura:        '👑 Pasiva: Aura de Jefe (+Stats)',
        clutch_finish:    '🔥 Pasiva: Remate Crítico (+Stats)',
        steady_launch:    '⚖️ Pasiva: Giro Estable',
    };

    const RpgBattleArena = {
        game: null,
        canvas: null,
        ctx: null,
        rafId: null,
        tick: 0,

        encounter: null,
        stadium: 'street',
        battleKind: 'park',
        orderIds: [],
        battle: null,
        phase: 'idle', // 'pre_duel' | 'launch' | 'arena' | 'post_duel'
        animatingClash: false,
        awaitingFinishAck: false,
        pendingNextAction: null,
        pendingLaunchQuality: null,

        // Preferencia del usuario ('auto' destaca el botón de resultado directo)
        prefersInstantAuto: false,

        launch: {
            active: false,
            startTime: 0,
            cursor: 0.5,
            locked: false,
            forRotation: false,
            perfectHalfWidth: 0.08,
            goodHalfWidth: 0.26,
            periodMs: 1550,
            masteryHype: 0,
        },

        arenaFx: {
            shake: 0,
            flashColor: null,
            flashAlpha: 0,
            hitStopUntil: 0,
            goldenRailAlpha: 0,
            sparks: [],
            burstParts: [],
            pBey: { x: 112, y: 88, vx: 0, vy: 0, angle: 0, wobble: 0, trail: [], visible: true, color: '#22d3ee', core: '#facc15' },
            eBey: { x: 208, y: 88, vx: 0, vy: 0, angle: 0, wobble: 0, trail: [], visible: true, color: '#f43f5e', core: '#e2e8f0' },
            mode: 'orbit',
            finishLoser: null,
        },

        init(gameInstance) {
            this.game = gameInstance;
            this.prefersInstantAuto = (this.game.userSettings?.default_battle_mode === 'auto');

            this.canvas = document.getElementById('arena-stadium-canvas');
            if (this.canvas) {
                this.ctx = this.canvas.getContext('2d');
                this.canvas.width = 320;
                this.canvas.height = 176;
                this.ctx.imageSmoothingEnabled = false;
            }

            window.addEventListener('keydown', (e) => {
                if (this.phase === 'launch' && this.launch.active && !this.launch.locked) {
                    if (e.key === ' ' || e.key === 'Enter' || e.key.toLowerCase() === 'e') {
                        e.preventDefault();
                        this.lockLaunch();
                    }
                } else if (this.phase === 'arena' && this.awaitingFinishAck) {
                    if (e.key === ' ' || e.key === 'Enter' || e.key.toLowerCase() === 'e') {
                        e.preventDefault();
                        this.confirmFinishContinue();
                    }
                }
            });

            if (global.RPG_PLAY_BOOT && global.RPG_PLAY_BOOT.active_battle) {
                this.resumeBattle(global.RPG_PLAY_BOOT.active_battle);
            } else {
                this.checkServerActiveBattle();
            }
        },

        async checkServerActiveBattle() {
            try {
                const res = await fetch(global.RPG_PLAY_BOOT.routes.battleActive, {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();
                if (res.ok && data.active_battle && data.active_battle.status === 'active') {
                    this.resumeBattle(data.active_battle);
                }
            } catch (_) {}
        },

        resumeBattle(activeBattle) {
            this.battle = activeBattle;
            this.stadium = activeBattle.stadium_type || 'street';
            this.battleKind = activeBattle.battle_kind || 'park';
            this.pendingLaunchQuality = null;
            this.animatingClash = false;
            this.awaitingFinishAck = false;
            this.hideFinishBanner();

            this.game.openOverlay('modal-battle');
            this.syncAutoToggleUI();
            this.startLoop();

            if (activeBattle.needs_launch) {
                this.openLaunchPhase(true);
            } else {
                this.showPhase('arena');
                this.resetBeyPositions();
                this.renderArenaTelemetry();
            }
            this.game.toast('⚡ Duelo en curso recuperado.');
        },

        // =========================================================================
        // RESOLUCIÓN AUTOMÁTICA INSTANTÁNEA ("DEL TIRÓN")
        // =========================================================================
        toggleAutoMode(prefersAuto = false) {
            this.prefersInstantAuto = Boolean(prefersAuto);
            this.syncAutoPreferenceUI();
        },

        syncAutoPreferenceUI() {
            const autoBtn = document.getElementById('btn-pre-instant-auto');
            if (autoBtn) {
                autoBtn.classList.toggle('ring-2', this.prefersInstantAuto);
                autoBtn.classList.toggle('ring-emerald-300', this.prefersInstantAuto);
            }
        },

        async instantAutoResolve() {
            const btn = document.getElementById('btn-pre-instant-auto');
            if (!btn || btn.disabled) return;
            btn.disabled = true;
            const origText = btn.textContent;
            btn.textContent = '⚡ RESOLVIENDO...';

            const isTourney = Boolean(this.game.tournamentState?.active);
            const tRound = this.game.tournamentState?.round || 1;

            try {
                const res = await fetch(global.RPG_PLAY_BOOT.routes.battleAuto, {
                    method: 'POST',
                    headers: this.game.headers(),
                    body: JSON.stringify({
                        recruit_order: this.orderIds,
                        battle_kind: isTourney ? 'tournament' : this.battleKind,
                        stadium: this.stadium,
                        is_tournament: isTourney,
                        tournament_round: isTourney ? tRound : 1,
                    }),
                });
                const data = await res.json();
                if (!res.ok || !data.battle) {
                    throw new Error(data.message || 'No se pudo resolver el combate automático.');
                }

                this.battle = data.battle;
                if (data.profile) this.game.profile = data.profile;
                if (data.flags) this.game.flags = data.flags;
                this.game.refreshHud();
                this.game.setSaveIndicator('☁ GUARDADO');

                this.openPostDuel();
            } catch (err) {
                this.game.toast(err.message, true);
            } finally {
                btn.disabled = false;
                btn.textContent = origText;
            }
        },

        async instantAutoFinishActive() {
            if (!this.battle || this.battle.status !== 'active') return;
            const btn = document.getElementById('btn-header-instant-auto');
            if (btn) {
                btn.disabled = true;
                btn.textContent = '⚡ RESOLVIENDO...';
            }

            const url = global.RPG_PLAY_BOOT.routes.battleAutoFinishTpl.replace('__ID__', this.battle.id);
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: this.game.headers(),
                });
                const data = await res.json();
                if (!res.ok || !data.battle) {
                    throw new Error(data.message || 'No se pudo resolver el combate.');
                }

                this.battle = data.battle;
                this.animatingClash = false;
                this.awaitingFinishAck = false;
                this.hideFinishBanner();

                if (data.profile) this.game.profile = data.profile;
                if (data.flags) this.game.flags = data.flags;
                this.game.refreshHud();
                this.game.setSaveIndicator('☁ GUARDADO');

                this.openPostDuel();
            } catch (err) {
                this.game.toast(err.message, true);
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = '⚡ RESOLVER DEL TIRÓN';
                }
            }
        },

        // =========================================================================
        // FASE 1: PANTALLA PRE-DUELO CON ORDEN COMPLETO 1º, 2º Y 3º
        // =========================================================================
        openPreDuel(encounter, stadium = 'street', battleKind = 'park') {
            this.encounter = encounter;
            this.stadium = stadium === 'corrupted' ? 'corrupt' : stadium;
            this.battleKind = battleKind;
            this.battle = null;
            this.pendingLaunchQuality = null;
            this.animatingClash = false;
            this.awaitingFinishAck = false;
            this.hideFinishBanner();

            // Cambiar música de fondo a tema tenso de combate (o tema épico de Jefe/Final)
            const isBossMusic = battleKind === 'boss' || Boolean(encounter?.is_tournament_final)
                || ['park_boss', 'tournament_ace', 'judge'].includes(encounter?.npc_type);
            if (this.game.setBgmMode) this.game.setBgmMode(isBossMusic ? 'boss' : 'battle');

            const activeRecs = this.game.getActiveRecruitsSorted();
            this.orderIds = activeRecs.map(r => r.id);

            const intel = encounter.pre_duel_intel || {};
            const mod = intel.modifier || { icon: '⚖️', name: 'Reglamento Oficial SBBL', desc: 'Condiciones estándar de torneo.' };
            const stakes = intel.stakes || { reward_coins: encounter.reward_coins || 80, reward_xp: 60, reward_scrap: 8, integrity_wear: 0 };

            document.getElementById('btl-header-title').textContent =
                `${encounter.display_name}${encounter.on_fire ? ' 🔥 ON FIRE' : ''}`;
            document.getElementById('btl-header-sub').textContent =
                `${encounter.title_role || 'Blader SBBL'} · NV.${encounter.level || 1} · Estadio ${this.stadium.toUpperCase()}`;

            const myPlayerLvl = this.game.getPlayerLevel ? this.game.getPlayerLevel() : Math.max(1, Math.floor((this.game.profile.xp_total || 0) / 100) + 1);

            document.getElementById('pre-player-lvl').textContent = `${this.game.profile.blader_name} · NV.${myPlayerLvl}`;
            document.getElementById('pre-enemy-lvl').textContent = `${encounter.display_name} · NV.${encounter.level || 1}`;
            document.getElementById('pre-enemy-region').textContent = `${encounter.region || 'SBBL'} · ${(encounter.rarity || 'silver').toUpperCase()}`;

            // Dibujar avatares en cabecera Pre-Duelo
            this.drawBattleAvatar('pre-player-avatar', this.game.profile.avatar_config, 'right', 2);
            this.drawBattleAvatar('pre-enemy-avatar', encounter.avatar_config || this.game.seedToAvatar(encounter.avatar_seed, encounter.npc_type), 'left', 2);

            document.getElementById('pre-battle-cry').textContent =
                `"${encounter.battle_cry || '¡3, 2, 1... Go Shoot!'}"`;

            document.getElementById('pre-modifier-title').textContent = `${mod.icon || '⚡'} ${mod.name}`;
            document.getElementById('pre-modifier-desc').textContent = mod.desc || '';

            const wearTxt = stakes.integrity_wear > 0 ? ` · ⚠️ Desgaste -${stakes.integrity_wear}%` : '';
            document.getElementById('pre-stakes-text').textContent =
                `🪙 +${stakes.reward_coins} Monedas · ✨ +${stakes.reward_xp} XP · ⚙️ +${stakes.reward_scrap} Chatarra${wearTxt}`;

            document.getElementById('pre-beylab-hint').textContent =
                intel.beylab_hint || '📊 BEY-LAB: Analiza el Bit rival para elegir entre Xtreme Dash, Guardia Central o Contraataque.';

            // Tarjetas del deck rival con NIVEL DE CADA BEY Y NIVEL DE SUS PARTES (+0..+5)
            document.getElementById('pre-enemy-deck').innerHTML = (encounter.deck || []).map((d, i) => {
                const pl = d.part_levels || { blade: 0, ratchet: 0, bit: 0 };
                const ps = d.part_stats || null;
                const tBadge = TYPE_BADGES[d.type] || TYPE_BADGES.balance;
                return `
                    <div class="pixel-inset p-2 border-rose-500/40 bg-rose-950/15">
                        <div class="flex items-center justify-between gap-1">
                            <span class="font-pixel text-[8px] text-rose-300">RIVAL #${i + 1}</span>
                            <span class="font-pixel text-[8px] px-1.5 py-0.5 bg-rose-500/20 border border-rose-400 text-rose-200">BEY NV.${d.bey_level || encounter.level || 1}</span>
                        </div>
                        <div class="mt-1 text-sm text-white leading-tight">
                            <div><span class="text-amber-300">${this.esc(d.blade)}</span> <strong class="text-cyan-300">+${pl.blade ?? 0}</strong></div>
                            <div>${this.esc(d.ratchet)} <strong class="text-cyan-300">+${pl.ratchet ?? 0}</strong> · ${this.esc(d.bit)} <strong class="text-cyan-300">+${pl.bit ?? 0}</strong></div>
                        </div>
                        <div class="mt-1 flex items-center justify-between text-[11px] text-slate-400">
                            <span class="px-1 border ${tBadge.cls}">${tBadge.label}</span>
                            ${ps ? `<span>A${ps.atk}/D${ps.def}/S${ps.sta}</span>` : ''}
                        </div>
                    </div>
                `;
            }).join('');

            this.renderPreOrderCards();
            this.syncAutoPreferenceUI();
            this.showPhase('pre_duel');
            this.game.openOverlay('modal-battle');
            this.startLoop();
        },

        setExactSlot(currentIdx, targetPos) {
            if (currentIdx === targetPos || targetPos < 0 || targetPos >= this.orderIds.length) return;
            const [moved] = this.orderIds.splice(currentIdx, 1);
            this.orderIds.splice(targetPos, 0, moved);
            this.renderPreOrderCards();
        },

        inferRecruitType(blade = '', bit = '') {
            const s = (blade + ' ' + bit).toLowerCase();
            if (/(flat|rush|point|dran|shark|phoenix|buster|cyclone|accel)/.test(s)) return 'attack';
            if (/(ball|orb|glide|wizard|rod|arrow|silver|free)/.test(s)) return 'stamina';
            if (/(needle|spike|hexa|knight|helm|golem|shield|crest)/.test(s)) return 'defense';
            return 'balance';
        },

        getInventoryForgeMap() {
            const map = {};
            (this.game.profile.inventories || []).forEach((it) => {
                const k = `${it.part_category}:${String(it.part_code || '').trim().toLowerCase()}`;
                map[k] = Math.max(map[k] || 0, Number(it.upgrade_level || 0));
            });
            return map;
        },

        drawBattleAvatar(canvasId, avatarCfg, dir = 'down', scale = 2) {
            const c = document.getElementById(canvasId);
            if (!c || !this.game.loader) return;
            const ctx = c.getContext('2d');
            ctx.clearRect(0, 0, c.width, c.height);
            const ox = Math.floor((c.width - 24 * scale) / 2);
            const oy = Math.floor((c.height - 32 * scale) / 2);
            this.game.loader.drawPaperDoll(ctx, avatarCfg, ox, oy, scale, { dir, walkFrame: 0 });
        },

        renderPreOrderCards() {
            const byId = new Map((this.game.profile.recruits || []).map(r => [r.id, r]));
            const forgeMap = this.getInventoryForgeMap();
            const container = document.getElementById('pre-order-slots');
            let anyDamaged = false;

            container.innerHTML = this.orderIds.map((id, idx) => {
                const r = byId.get(id);
                if (!r) return '';
                if ((r.integrity ?? 100) < 100) anyDamaged = true;

                const bLvl = forgeMap[`blade:${String(r.blade_id || '').trim().toLowerCase()}`] || 0;
                const rLvl = forgeMap[`ratchet:${String(r.ratchet_id || '').trim().toLowerCase()}`] || 0;
                const biLvl = forgeMap[`bit:${String(r.bit_id || '').trim().toLowerCase()}`] || 0;

                const tKey = this.inferRecruitType(r.blade_id, r.bit_id);
                const tBadge = TYPE_BADGES[tKey] || TYPE_BADGES.balance;
                const stats = r.base_stats || { atk: 12, def: 12, sta: 12 };
                const intColor = r.integrity >= 70 ? 'bg-emerald-400' : (r.integrity >= 40 ? 'bg-amber-400' : 'bg-rose-500');
                const lowIntBadge = Number(r.integrity ?? 100) <= 40
                    ? `<span class="font-pixel text-[7px] px-1 py-0.5 bg-rose-950 border border-rose-500 text-rose-300">⚠️ DAÑADO</span>`
                    : '';

                const posButtons = this.orderIds.map((_, pIdx) => `
                    <button type="button"
                            onclick="RpgBattleArena.setExactSlot(${idx}, ${pIdx})"
                            class="px-2 py-0.5 font-pixel text-[8px] border ${idx === pIdx ? 'bg-amber-400 text-slate-950 border-yellow-100' : 'bg-slate-900 text-slate-300 border-slate-600 hover:border-amber-400'}">
                        ${pIdx + 1}º
                    </button>
                `).join('');

                return `
                    <div class="pixel-inset p-2.5 flex flex-col justify-between gap-2 ${Number(r.integrity ?? 100) <= 40 ? 'border-rose-500 bg-rose-950/20' : (idx === 0 ? 'border-amber-400 bg-amber-950/15' : 'border-slate-700')}">
                        <div>
                            <div class="flex items-center justify-between gap-1">
                                <span class="font-pixel text-[9px] px-1.5 py-0.5 bg-amber-500 text-slate-950">
                                    SALIDA ${idx + 1}º
                                </span>
                                <div class="flex items-center gap-1">
                                    ${lowIntBadge}
                                    <span class="font-pixel text-[9px] px-1.5 py-0.5 bg-cyan-500/20 border border-cyan-400 text-cyan-200">
                                        BEY NV.${r.level}
                                    </span>
                                </div>
                            </div>

                            <div class="mt-1.5 flex items-center justify-between gap-1">
                                <div class="font-pixel text-[9px] text-white truncate">${this.esc(r.custom_name)}</div>
                                <span class="text-sm text-amber-300 shrink-0">★${r.affinity || 1}</span>
                            </div>

                            <div class="mt-1 flex flex-wrap gap-1">
                                <span class="inline-block text-xs px-1.5 py-0.5 border ${tBadge.cls}">${tBadge.label}</span>
                            </div>
                            <div class="mt-1 text-xs text-purple-300 truncate">${this.esc(PASSIVE_LABELS[r.passive_code] || PASSIVE_LABELS.steady_launch)}</div>

                            <div class="mt-1.5 bg-slate-950 border border-slate-700 px-2 py-1 text-sm text-amber-200 leading-tight">
                                <div>${this.esc(r.blade_id)} <strong class="text-cyan-300">+${bLvl}</strong></div>
                                <div>${this.esc(r.ratchet_id)} <strong class="text-cyan-300">+${rLvl}</strong> · ${this.esc(r.bit_id)} <strong class="text-cyan-300">+${biLvl}</strong></div>
                            </div>

                            <div class="mt-1 text-xs text-slate-400 flex justify-between">
                                <span>ATK ${stats.atk ?? 12}</span>
                                <span>DEF ${stats.def ?? 12}</span>
                                <span>STA ${stats.sta ?? 12}</span>
                            </div>

                            <div class="mt-1.5 flex items-center gap-1.5 text-xs">
                                <span class="text-slate-300">🔧 ${r.integrity}%</span>
                                <div class="flex-1 h-2 bg-slate-950 border border-slate-700">
                                    <div class="h-full ${intColor}" style="width:${r.integrity}%"></div>
                                </div>
                            </div>
                        </div>

                        <div class="pt-1.5 border-t border-slate-800 flex items-center justify-between gap-1">
                            <span class="text-xs text-slate-400">Puesto:</span>
                            <div class="flex items-center gap-1">${posButtons}</div>
                        </div>
                    </div>
                `;
            }).join('');

            // Botón QoL de reparación rápida en Pre-Duelo si hay desgaste y tiene Kits
            const repBtn = document.getElementById('btn-pre-quick-repair');
            if (repBtn) {
                const kits = this.game.profile.kits || 0;
                repBtn.classList.toggle('hidden', !(anyDamaged && kits > 0));
                repBtn.textContent = `🔧 REPARAR EQUIPO AL 100% (${kits} KITS)`;
            }
        },

        async quickRepairInPreDuel() {
            await this.game.repairTeamAction();
            this.renderPreOrderCards();
        },

        // =========================================================================
        // FASE 2: MINI-JUEGO DE LANZAMIENTO ("3, 2, 1, ¡GO SHOOT!")
        // =========================================================================
        openLaunchPhase(forRotation = false) {
            this.hideFinishBanner();
            this.awaitingFinishAck = false;
            this.showPhase('launch');
            this.launch.active = true;
            this.launch.locked = false;
            this.launch.forRotation = forRotation;
            this.launch.startTime = performance.now();
            this.launch.cursor = 0.08;

            let beyLabel = 'TU BEYBLADE';
            let upgradeTotal = 0;
            let beyLevel = 1;

            if (forRotation && this.battle && this.battle.active_player) {
                const p = this.battle.active_player;
                upgradeTotal = Number(p.upgrade_total || 0);
                beyLevel = Number(p.level || 1);
                beyLabel = `${p.name} (BEY NV.${beyLevel} · ${p.combo.label})`;
            } else {
                const firstRec = (this.game.profile.recruits || []).find(r => r.id === this.orderIds[0]);
                if (firstRec) {
                    const fm = this.getInventoryForgeMap();
                    upgradeTotal =
                        (fm[`blade:${String(firstRec.blade_id || '').trim().toLowerCase()}`] || 0) +
                        (fm[`ratchet:${String(firstRec.ratchet_id || '').trim().toLowerCase()}`] || 0) +
                        (fm[`bit:${String(firstRec.bit_id || '').trim().toLowerCase()}`] || 0);
                    beyLevel = Number(firstRec.level || 1);
                    beyLabel = `${firstRec.custom_name} (BEY NV.${beyLevel} · ${firstRec.blade_id} ${firstRec.ratchet_id} ${firstRec.bit_id})`;
                }
            }

            // Escalar dificultad de lanzamiento y Hype inicial según nivel de forja de piezas y nivel del Bey
            const perfectWidthPct = Math.min(34, 14 + (upgradeTotal * 1.4) + Math.min(6, (beyLevel - 1) * 0.6));
            const goodWidthPct = Math.min(72, 50 + (upgradeTotal * 1.2));
            const masteryHype = Math.min(45, (upgradeTotal * 3) + Math.min(15, (beyLevel - 1) * 2));

            this.launch.perfectHalfWidth = (perfectWidthPct / 100) / 2;
            this.launch.goodHalfWidth = (goodWidthPct / 100) / 2;
            this.launch.periodMs = 1550 + (upgradeTotal * 40) + Math.min(250, (beyLevel - 1) * 18);
            this.launch.masteryHype = masteryHype;

            const zp = document.getElementById('launch-zone-perfect');
            const zg = document.getElementById('launch-zone-good');
            if (zp) {
                zp.style.left = `${(50 - perfectWidthPct / 2).toFixed(1)}%`;
                zp.style.width = `${perfectWidthPct.toFixed(1)}%`;
            }
            if (zg) {
                zg.style.left = `${(50 - goodWidthPct / 2).toFixed(1)}%`;
                zg.style.width = `${goodWidthPct.toFixed(1)}%`;
            }

            document.getElementById('launch-bey-label').textContent = `LANZANDO: ${beyLabel}`;
            const mb = document.getElementById('launch-mastery-badge');
            if (mb) {
                mb.textContent = `✨ Maestría (+${upgradeTotal} Forja · NV.${beyLevel}): Zona Dorada ${Math.round(perfectWidthPct)}% · Hype Inicial +${masteryHype}%`;
            }
            document.getElementById('launch-result-badge').textContent = '¡CLAVA LA ZONA DORADA CENTRAL!';
            document.getElementById('launch-result-badge').className = 'font-pixel text-[10px] text-amber-300';
            document.getElementById('btn-lock-launch').disabled = false;
        },

        updateLaunchBar(now) {
            if (!this.launch.active || this.launch.locked) return;
            const period = this.launch.periodMs || 1650;
            const t = ((now - this.launch.startTime) % period) / period;
            this.launch.cursor = t < 0.5 ? (t * 2) : (2 - t * 2);

            const cursorEl = document.getElementById('launch-cursor');
            if (cursorEl) {
                cursorEl.style.left = `${Math.round(this.launch.cursor * 100)}%`;
            }
        },

        async lockLaunch() {
            if (!this.launch.active || this.launch.locked) return;
            this.launch.locked = true;
            document.getElementById('btn-lock-launch').disabled = true;

            const distFromCenter = Math.abs(this.launch.cursor - 0.5);
            let quality = 'miss';
            let label = '⚠️ LANZAMIENTO INCLINADO (MISS)';
            let cls = 'font-pixel text-[10px] text-rose-400';

            if (distFromCenter <= this.launch.perfectHalfWidth) {
                quality = 'perfect';
                label = `🌟 ¡PERFECT LAUNCH! (+RPM & +${28 + this.launch.masteryHype}% HYPE)`;
                cls = 'font-pixel text-[10px] text-amber-300';
                if (navigator.vibrate) navigator.vibrate([35, 25, 65]);
            } else if (distFromCenter <= this.launch.goodHalfWidth) {
                quality = 'good';
                label = `⚡ ¡BUEN LANZAMIENTO! (+${12 + Math.round(this.launch.masteryHype * 0.7)}% HYPE)`;
                cls = 'font-pixel text-[10px] text-cyan-300';
                if (navigator.vibrate) navigator.vibrate(25);
            } else {
                if (navigator.vibrate) navigator.vibrate([70, 40, 70]);
            }

            const badge = document.getElementById('launch-result-badge');
            badge.textContent = label;
            badge.className = cls;

            if (!this.launch.forRotation) {
                await this.startBattleOnServer(quality);
            } else {
                this.pendingLaunchQuality = quality;
                setTimeout(() => {
                    this.launch.active = false;
                    if (this.battle && this.battle.active_player) {
                        const mBonus = this.launch.masteryHype || 0;
                        if (quality === 'perfect') {
                            this.battle.active_player.hype = Math.min(100, (this.battle.active_player.hype || 0) + 28 + mBonus);
                        } else if (quality === 'good') {
                            this.battle.active_player.hype = Math.min(100, (this.battle.active_player.hype || 0) + 12 + Math.round(mBonus * 0.7));
                        }
                        if (this.battle.active_player.hype >= 100 && this.battle.blocked_moves) {
                            delete this.battle.blocked_moves.signature_move;
                        }
                    }
                    this.showPhase('arena');
                    this.resetBeyPositions();
                    this.renderArenaTelemetry();
                }, 550);
            }
        },

        async startBattleOnServer(launchQuality) {
            const isTourney = Boolean(this.game.tournamentState?.active);
            const tRound = this.game.tournamentState?.round || 1;

            try {
                const res = await fetch(global.RPG_PLAY_BOOT.routes.battleStart, {
                    method: 'POST',
                    headers: this.game.headers(),
                    body: JSON.stringify({
                        recruit_order: this.orderIds,
                        battle_kind: isTourney ? 'tournament' : this.battleKind,
                        stadium: this.stadium,
                        launch_quality: launchQuality,
                        is_tournament: isTourney,
                        tournament_round: isTourney ? tRound : 1,
                    }),
                });
                const data = await res.json();
                if (!res.ok || !data.battle) throw new Error(data.message || 'No se pudo iniciar el combate.');

                this.battle = data.battle;
                this.pendingLaunchQuality = null;

                setTimeout(() => {
                    this.launch.active = false;
                    this.showPhase('arena');
                    this.resetBeyPositions();
                    this.renderArenaTelemetry();
                    this.setCombatFeed(this.battle.log?.[this.battle.log.length - 1]?.narrative || '¡Beys en el estadio! Elige tu maniobra.');
                }, 550);
            } catch (err) {
                this.game.toast(err.message, true);
                this.showPhase('pre_duel');
            }
        },

        // =========================================================================
        // FASE 3: ARENA INTERACTIVA, CARTEL DE FINALIZACIÓN Y MANIOBRAS
        // =========================================================================
        renderArenaTelemetry() {
            const b = this.battle;
            if (!b) return;

            document.getElementById('btl-header-title').textContent =
                `${b.enemy_meta.display_name}${b.enemy_meta.on_fire ? ' 🔥' : ''}`;
            document.getElementById('btl-header-sub').textContent =
                `${b.modifier.icon} ${b.modifier.name} · Turno #${b.round_number}`;

            const modPill = document.getElementById('arena-modifier-pill');
            if (modPill) {
                if (b.modifier && b.modifier.code && b.modifier.code !== 'none') {
                    modPill.innerHTML = `<span class="font-pixel text-[8px] text-amber-300 shrink-0">${this.esc(b.modifier.icon)} ${this.esc(b.modifier.name)}</span><span class="truncate text-right">${this.esc(b.modifier.desc || '')}</span>`;
                    modPill.classList.remove('hidden');
                } else {
                    modPill.classList.add('hidden');
                }
            }

            document.getElementById('arena-player-score').textContent = `${b.player_score} / ${b.pts_to_win}`;
            document.getElementById('arena-enemy-score').textContent = `${b.enemy_score} / ${b.pts_to_win}`;
            const bigScoreEl = document.getElementById('arena-big-score');
            if (bigScoreEl) {
                bigScoreEl.textContent = `${b.player_score} - ${b.enemy_score}`;
            }

            const p = b.active_player;
            const e = b.active_enemy;
            const myPlayerLvl = this.game.getPlayerLevel ? this.game.getPlayerLevel() : Math.max(1, Math.floor((this.game.profile.xp_total || 0) / 100) + 1);

            document.getElementById('tel-p-name').textContent = `${this.game.profile.blader_name} (NV.${myPlayerLvl}) · ${p.name} (BEY NV.${p.level})`;
            document.getElementById('tel-e-name').textContent = `${b.enemy_meta.display_name} (NV.${b.enemy_meta.level || 1}) · BEY NV.${e.level || b.enemy_meta.level || 1}`;

            const ppl = p.part_levels || { blade: 0, ratchet: 0, bit: 0 };
            const epl = e.part_levels || { blade: 0, ratchet: 0, bit: 0 };
            const pPartsEl = document.getElementById('tel-p-parts');
            const ePartsEl = document.getElementById('tel-e-parts');
            if (pPartsEl) pPartsEl.textContent = `${p.combo.blade} +${ppl.blade ?? 0} · ${p.combo.ratchet} +${ppl.ratchet ?? 0} · ${p.combo.bit} +${ppl.bit ?? 0}`;
            if (ePartsEl) ePartsEl.textContent = `${e.combo.blade} +${epl.blade ?? 0} · ${e.combo.ratchet} +${epl.ratchet ?? 0} · ${e.combo.bit} +${epl.bit ?? 0}`;

            // Dibujar Avatares estilo Pokémon (Tú abajo-izquierda de espaldas 'up', Rival arriba-derecha de frente 'down')
            this.drawBattleAvatar('arena-player-avatar', this.game.profile.avatar_config, 'up', 2);
            this.drawBattleAvatar('arena-enemy-avatar', b.enemy_meta.avatar_config || this.game.seedToAvatar(b.enemy_meta.avatar_seed, b.enemy_meta.npc_type), 'down', 2);

            this.setBar('tel-p-rpm', p.rpm, '%');
            this.setBar('tel-p-stab', p.stability, '%');
            this.setBar('tel-p-hype', p.hype, '%');

            this.setBar('tel-e-rpm', e.rpm, '%');
            this.setBar('tel-e-stab', e.stability, '%');
            this.setBar('tel-e-hype', e.hype, '%');

            this.renderManeuverButtons();
        },

        setBar(prefix, val, suffix = '') {
            const pct = Math.max(0, Math.min(100, Math.round(val || 0)));
            const fill = document.getElementById(prefix + '-bar');
            const txt = document.getElementById(prefix + '-val');
            if (fill) fill.style.width = `${pct}%`;
            if (txt) txt.textContent = `${pct}${suffix}`;
        },

        renderManeuverButtons() {
            const b = this.battle;
            const container = document.getElementById('arena-moves-grid');
            const finishBtnWrap = document.getElementById('arena-finish-continue-wrap');
            if (!b || !container) return;

            if (this.awaitingFinishAck) {
                container.classList.add('hidden');
                finishBtnWrap?.classList.remove('hidden');
                return;
            } else {
                container.classList.remove('hidden');
                finishBtnWrap?.classList.add('hidden');
            }

            const blocked = b.blocked_moves || {};

            container.innerHTML = Object.values(MOVE_META).map((m) => {
                const blockReason = blocked[m.code] || null;
                const isDisabled = this.animatingClash || Boolean(blockReason);
                const subText = blockReason ? `🔒 ${blockReason}` : m.hint;
                const glow = (m.code === 'signature_move' && !blockReason) ? 'ring-2 ring-amber-300 animate-pulse' : '';

                return `
                    <button type="button"
                            ${isDisabled ? 'disabled' : ''}
                            onclick="RpgBattleArena.selectManeuver('${m.code}')"
                            class="pixel-btn ${m.btnClass} ${glow} flex-col items-start text-left py-2 px-2.5 w-full">
                        <div class="flex items-center justify-between w-full">
                            <span class="font-pixel text-[9px]">${m.icon} ${m.name}</span>
                        </div>
                        <span class="font-sans text-xs opacity-95 mt-0.5 leading-tight">${this.esc(subText)}</span>
                    </button>
                `;
            }).join('');
        },

        async selectManeuver(moveCode) {
            if (this.animatingClash || this.awaitingFinishAck || !this.battle || this.battle.status !== 'active') return;
            this.animatingClash = true;
            this.renderManeuverButtons();

            const url = global.RPG_PLAY_BOOT.routes.battleRoundTpl.replace('__ID__', this.battle.id);
            const launchToSend = this.pendingLaunchQuality;

            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: this.game.headers(),
                    body: JSON.stringify({
                        move: moveCode,
                        launch_quality: launchToSend,
                    }),
                });
                const data = await res.json();
                if (!res.ok || !data.battle) {
                    throw new Error(data.message || 'Maniobra rechazada por el árbitro.');
                }

                this.pendingLaunchQuality = null;
                const prevBattle = this.battle;
                const nextBattle = data.battle;

                if (data.profile) this.game.profile = data.profile;
                if (data.flags) this.game.flags = data.flags;
                this.game.refreshHud();
                this.game.setSaveIndicator('☁ GUARDADO');

                await this.playClashChoreography(nextBattle.last_round, prevBattle, nextBattle);

                this.battle = nextBattle;
                this.animatingClash = false;

                // Si hubo UN FINAL (Spin, Over, Burst o Xtreme), mostrar el Cartel de Finalización con pausa clara
                // para que el jugador vea exactamente qué final ocurrió antes de cambiar de Bey o cerrar el duelo!
                const lr = nextBattle.last_round;
                if (lr && lr.point_scored) {
                    this.presentFinishPause(lr, nextBattle);
                } else {
                    this.resetBeyPositions();
                    this.renderArenaTelemetry();
                }
            } catch (err) {
                this.animatingClash = false;
                this.renderManeuverButtons();
                this.game.toast(err.message, true);
            }
        },

        presentFinishPause(lr, nextBattle) {
            this.awaitingFinishAck = true;
            const isMatchEnd = (nextBattle.status === 'won' || nextBattle.status === 'lost');
            const btn = document.getElementById('btn-finish-continue');

            if (btn) {
                if (isMatchEnd) {
                    btn.textContent = nextBattle.status === 'won'
                        ? '🏆 ¡COMBATE TERMINADO! VER RECOMPENSAS >'
                        : '📋 VER RESUMEN DEL DUELO >';
                    btn.className = 'pixel-btn w-full py-3 text-xs ' + (nextBattle.status === 'won' ? 'pixel-btn-gold' : 'pixel-btn-rose');
                } else {
                    const incoming = nextBattle.active_player;
                    btn.textContent = `▶ SIGUIENTE ASALTO: LANZAR A ${incoming.name.toUpperCase()} >`;
                    btn.className = 'pixel-btn pixel-btn-emerald w-full py-3 text-xs';
                }
            }

            this.pendingNextAction = () => {
                this.awaitingFinishAck = false;
                this.hideFinishBanner();
                if (isMatchEnd) {
                    this.openPostDuel();
                } else if (nextBattle.needs_launch) {
                    this.openLaunchPhase(true);
                } else {
                    this.resetBeyPositions();
                    this.renderArenaTelemetry();
                }
            };

            this.renderManeuverButtons();
        },

        confirmFinishContinue() {
            if (!this.awaitingFinishAck || !this.pendingNextAction) return;
            const fn = this.pendingNextAction;
            this.pendingNextAction = null;
            fn();
        },

        showFinishBanner(ev, nextBattle) {
            const box = document.getElementById('arena-finish-banner');
            if (!box || !ev || !ev.finish_type) return;

            const meta = FINISH_BANNER_META[ev.finish_type] || FINISH_BANNER_META.spin;
            const wonPoint = ev.round_winner === 'player';
            const scorer = wonPoint ? `PUNTO PARA TI (${ev.player_bey})` : `PUNTO DEL RIVAL (${ev.enemy_bey})`;
            const matchEnded = (nextBattle.status === 'won' || nextBattle.status === 'lost');

            box.className = `absolute inset-x-3 top-1/2 -translate-y-1/2 z-20 border-4 px-3 py-3 text-center shadow-[0_0_24px_rgba(0,0,0,0.95)] ${meta.boxCls}`;
            box.innerHTML = `
                <div class="font-pixel text-sm sm:text-base ${meta.titleCls} drop-shadow-[2px_2px_0_#000]">
                    ${meta.title}
                </div>
                <div class="mt-1 inline-block px-2.5 py-0.5 font-pixel text-[9px] sm:text-[10px] ${wonPoint ? 'bg-emerald-500 text-slate-950' : 'bg-rose-600 text-white'}">
                    ${wonPoint ? '¡PUNTO PARA TI!' : 'PUNTO RIVAL'} · ${nextBattle.player_score} - ${nextBattle.enemy_score}
                </div>
                <div class="text-sm font-bold leading-tight mt-1 text-slate-100">${this.esc(ev.player_bey)} vs ${this.esc(ev.enemy_bey)}</div>
            `;
            box.classList.remove('hidden');
        },

        hideFinishBanner() {
            document.getElementById('arena-finish-banner')?.classList.add('hidden');
        },

        setCombatFeed(text) {
            const el = document.getElementById('arena-combat-feed');
            if (el) el.textContent = text;
        },

        showRivalBubble(text) {
            const el = document.getElementById('arena-rival-bubble');
            if (!el) return;
            if (!text) {
                el.classList.add('hidden');
                return;
            }
            el.textContent = `💬 ${this.battle?.enemy_meta?.display_name || 'Rival'}: "${text}"`;
            el.classList.remove('hidden');
            clearTimeout(this._bubbleTimer);
            this._bubbleTimer = setTimeout(() => el.classList.add('hidden'), 3200);
        },

        // =========================================================================
        // COREOGRAFÍA PIXEL ART EN CANVAS (CON PAUSA CLARA EN CADA FINAL)
        // =========================================================================
        resetBeyPositions() {
            const fx = this.arenaFx;
            fx.mode = 'orbit';
            fx.finishLoser = null;
            fx.burstParts = [];
            fx.goldenRailAlpha = 0;
            fx.pBey = Object.assign(fx.pBey, { x: 112, y: 88, vx: 0, vy: 0, wobble: 0, trail: [], visible: true });
            fx.eBey = Object.assign(fx.eBey, { x: 208, y: 88, vx: 0, vy: 0, wobble: 0, trail: [], visible: true });
        },

        playClashChoreography(ev, prevBattle, nextBattle) {
            return new Promise((resolve) => {
                if (!ev) { resolve(); return; }
                this.hideFinishBanner();

                const fx = this.arenaFx;
                fx.mode = 'rush';
                fx.goldenRailAlpha = (ev.player_move === 'xtreme_dash' || ev.enemy_move === 'xtreme_dash' || ev.finish_type === 'xtreme') ? 1.0 : 0.0;

                this.setCombatFeed(`⚔️ ${MOVE_META[ev.player_move]?.name || ev.player_move} vs ${MOVE_META[ev.enemy_move]?.name || ev.enemy_move}...`);

                // 420ms de aproximación para ver la trayectoria antes del golpe
                setTimeout(() => {
                    fx.pBey.x = 152; fx.pBey.y = 88;
                    fx.eBey.x = 168; fx.eBey.y = 88;
                    fx.hitStopUntil = performance.now() + 140; // Hit-stop claro de 140ms
                    fx.shake = ev.critical_hit || ev.point_scored ? 10 : 5;
                    fx.flashColor = ev.finish_type === 'xtreme' ? '#fde047' : (ev.critical_hit ? '#f43f5e' : '#38bdf8');
                    fx.flashAlpha = 0.55;
                    this.spawnSparks(160, 88, ev.critical_hit ? 24 : 14, fx.flashColor);
                    if (!this.autoMode && navigator.vibrate && (ev.critical_hit || ev.point_scored)) navigator.vibrate(40);

                    if (ev.telemetry_after) {
                        this.setBar('tel-p-rpm', ev.telemetry_after.player.rpm, '%');
                        this.setBar('tel-p-stab', ev.telemetry_after.player.stability, '%');
                        this.setBar('tel-p-hype', ev.telemetry_after.player.hype, '%');
                        this.setBar('tel-e-rpm', ev.telemetry_after.enemy.rpm, '%');
                        this.setBar('tel-e-stab', ev.telemetry_after.enemy.stability, '%');
                        this.setBar('tel-e-hype', ev.telemetry_after.enemy.hype, '%');
                    }

                    if (ev.rival_reaction) {
                        this.showRivalBubble(ev.rival_reaction);
                    }
                    this.setCombatFeed(ev.narrative);

                    setTimeout(() => {
                        if (!ev.point_scored) {
                            fx.mode = 'orbit';
                            setTimeout(resolve, 550);
                            return;
                        }

                        document.getElementById('arena-player-score').textContent = `${nextBattle.player_score} / ${nextBattle.pts_to_win}`;
                        document.getElementById('arena-enemy-score').textContent = `${nextBattle.enemy_score} / ${nextBattle.pts_to_win}`;
                        const bigScoreEl = document.getElementById('arena-big-score');
                        if (bigScoreEl) {
                            bigScoreEl.textContent = `${nextBattle.player_score} - ${nextBattle.enemy_score}`;
                        }

                        const loserKey = ev.round_winner === 'player' ? 'enemy' : 'player';
                        const loserBey = loserKey === 'player' ? fx.pBey : fx.eBey;
                        fx.finishLoser = loserKey;

                        if (ev.finish_type === 'spin') {
                            fx.mode = 'finish_spin';
                            loserBey.wobble = 1.2;
                        } else if (ev.finish_type === 'over') {
                            fx.mode = 'finish_over';
                            loserBey.vx = loserKey === 'player' ? -2.4 : 2.4;
                            loserBey.vy = -1.5;
                        } else if (ev.finish_type === 'burst') {
                            fx.mode = 'finish_burst';
                            loserBey.visible = false;
                            this.spawnBurstPieces(loserBey.x, loserBey.y, loserBey.color);
                        } else if (ev.finish_type === 'xtreme') {
                            fx.mode = 'finish_xtreme';
                            fx.goldenRailAlpha = 1.0;
                            fx.shake = 14;
                            loserBey.vx = loserKey === 'player' ? -3.4 : 3.4;
                            loserBey.vy = 2.0;
                            this.spawnSparks(160, 88, 34, '#fde047');
                        }

                        // Mostrar el Cartel Gigante del Final a los 260ms del impacto y dejar correr la animación 1.5s
                        setTimeout(() => this.showFinishBanner(ev, nextBattle), 260);
                        setTimeout(resolve, 1550);
                    }, 150);
                }, 420);
            });
        },

        spawnSparks(x, y, count, color) {
            for (let i = 0; i < count; i++) {
                const ang = (Math.PI * 2 * i) / count + Math.random() * 0.4;
                const spd = 1.3 + Math.random() * 3.2;
                this.arenaFx.sparks.push({
                    x, y,
                    vx: Math.cos(ang) * spd,
                    vy: Math.sin(ang) * spd,
                    life: 24 + Math.floor(Math.random() * 14),
                    color,
                });
            }
        },

        spawnBurstPieces(x, y, mainColor) {
            // Velocidad más pausada con amortiguación para que se vean claramente las 3 piezas desmontadas
            this.arenaFx.burstParts = [
                { part: 'BLADE',   x, y, vx: -1.9, vy: -1.6, rot: 0, vrot: 0.14, size: 11, color: mainColor },
                { part: 'RATCHET', x, y, vx: 1.9,  vy: -1.3, rot: 0, vrot: -0.18, size: 8, color: '#94a3b8' },
                { part: 'BIT',     x, y, vx: 0.2,  vy: 1.9,  rot: 0, vrot: 0.22, size: 5,  color: '#fde047' },
            ];
        },

        startLoop() {
            if (this.rafId) return;
            const step = (now) => {
                this.tick++;
                if (this.phase === 'launch') {
                    this.updateLaunchBar(now);
                } else if (this.phase === 'arena') {
                    this.renderStadiumCanvas(now);
                }
                if (!document.getElementById('modal-battle')?.classList.contains('hidden')) {
                    this.rafId = requestAnimationFrame(step);
                } else {
                    this.rafId = null;
                }
            };
            this.rafId = requestAnimationFrame(step);
        },

        renderStadiumCanvas(now) {
            const ctx = this.ctx;
            if (!ctx) return;
            const W = 320;
            const H = 176;
            const fx = this.arenaFx;
            const isHitStopped = now < fx.hitStopUntil;

            ctx.save();
            ctx.fillStyle = this.stadium === 'corrupt' ? '#140824' : '#060b16';
            ctx.fillRect(0, 0, W, H);

            if (fx.shake > 0 && !isHitStopped) {
                const sx = Math.round((Math.random() - 0.5) * fx.shake);
                const sy = Math.round((Math.random() - 0.5) * fx.shake);
                ctx.translate(sx, sy);
                fx.shake = Math.max(0, fx.shake - 0.5);
            }

            // Over Pockets laterales y Xtreme Zone
            ctx.fillStyle = '#020617';
            ctx.fillRect(8, 14, 30, 40);
            ctx.fillRect(W - 38, 14, 30, 40);
            ctx.strokeStyle = '#334155';
            ctx.strokeRect(8, 14, 30, 40);
            ctx.strokeRect(W - 38, 14, 30, 40);

            const cx = 160;
            const cy = 84;
            const outerR = 74;

            ctx.beginPath();
            ctx.arc(cx, cy, outerR, 0, Math.PI * 2);
            ctx.fillStyle = this.stadium === 'corrupt' ? '#1e1035' : '#0f172a';
            ctx.fill();
            ctx.lineWidth = 3;
            ctx.strokeStyle = this.stadium === 'corrupt' ? '#a855f7' : (this.stadium === 'xtreme' ? '#22d3ee' : '#64748b');
            ctx.stroke();

            const railColor = fx.goldenRailAlpha > 0.05
                ? `rgba(250, 204, 21, ${Math.min(1, 0.45 + fx.goldenRailAlpha)})`
                : (this.stadium === 'corrupt' ? '#c084fc' : '#06b6d4');
            if (!isHitStopped && fx.goldenRailAlpha > 0 && fx.mode === 'orbit') {
                fx.goldenRailAlpha = Math.max(0, fx.goldenRailAlpha - 0.02);
            }

            for (let i = 0; i < 36; i++) {
                const a = (Math.PI * 2 * i) / 36;
                const tx = Math.round(cx + Math.cos(a) * (outerR - 6));
                const ty = Math.round(cy + Math.sin(a) * (outerR - 6));
                ctx.fillStyle = railColor;
                ctx.fillRect(tx - 1, ty - 1, 3, 3);
            }

            ctx.beginPath();
            ctx.arc(cx, cy, 24, 0, Math.PI * 2);
            ctx.strokeStyle = 'rgba(148, 163, 184, 0.25)';
            ctx.lineWidth = 1;
            ctx.stroke();

            if (!isHitStopped) {
                this.stepBeyMotion(fx.pBey, this.battle?.active_player?.orbit_style || 'hybrid_sweep', 0, cx, cy);
                this.stepBeyMotion(fx.eBey, this.battle?.active_enemy?.orbit_style || 'hybrid_sweep', Math.PI, cx, cy);
            }

            const pSpinning = !(fx.mode === 'finish_spin' && fx.finishLoser === 'player' && fx.pBey.wobble >= 3.8);
            const eSpinning = !(fx.mode === 'finish_spin' && fx.finishLoser === 'enemy' && fx.eBey.wobble >= 3.8);

            this.drawBeyWithTrail(ctx, fx.pBey, pSpinning ? 80 : 0);
            this.drawBeyWithTrail(ctx, fx.eBey, eSpinning ? 80 : 0);

            // Piezas desmontadas en Burst Finish con etiqueta clara (BLADE / RATCHET / BIT)
            fx.burstParts.forEach((pt) => {
                if (!isHitStopped) {
                    pt.x = Math.max(18, Math.min(W - 18, pt.x + pt.vx));
                    pt.y = Math.max(18, Math.min(H - 46, pt.y + pt.vy));
                    pt.vx *= 0.96;
                    pt.vy *= 0.96;
                    pt.rot += pt.vrot;
                    pt.vrot *= 0.97;
                }
                ctx.save();
                ctx.translate(Math.round(pt.x), Math.round(pt.y));
                ctx.rotate(pt.rot);
                ctx.fillStyle = pt.color;
                ctx.fillRect(-pt.size, -pt.size, pt.size * 2, pt.size * 2);
                ctx.strokeStyle = '#ffffff';
                ctx.strokeRect(-pt.size, -pt.size, pt.size * 2, pt.size * 2);
                ctx.restore();

                ctx.font = '10px VT323, monospace';
                ctx.fillStyle = '#fef08a';
                ctx.fillText(pt.part, Math.round(pt.x) - 12, Math.round(pt.y) - pt.size - 3);
            });

            fx.sparks = fx.sparks.filter((sp) => {
                if (!isHitStopped) {
                    sp.x += sp.vx;
                    sp.y += sp.vy;
                    sp.life--;
                }
                ctx.fillStyle = sp.color;
                ctx.fillRect(Math.round(sp.x), Math.round(sp.y), 3, 3);
                return sp.life > 0;
            });

            if (fx.flashAlpha > 0) {
                ctx.fillStyle = fx.flashColor || '#ffffff';
                ctx.globalAlpha = fx.flashAlpha;
                ctx.fillRect(0, 0, W, H);
                ctx.globalAlpha = 1;
                if (!isHitStopped) fx.flashAlpha = Math.max(0, fx.flashAlpha - 0.06);
            }

            ctx.restore();
        },

        stepBeyMotion(bey, orbitStyle, phaseOffset, cx, cy) {
            if (!bey.visible) return;
            const mode = this.arenaFx.mode;
            const isLoser = (this.arenaFx.finishLoser === 'player' && bey === this.arenaFx.pBey)
                || (this.arenaFx.finishLoser === 'enemy' && bey === this.arenaFx.eBey);

            if (mode === 'rush') {
                bey.x += (cx - bey.x) * 0.20;
                bey.y += (cy - bey.y) * 0.20;
            } else if ((mode === 'finish_over' || mode === 'finish_xtreme') && isLoser) {
                // Queda encajado visiblemente en el bolsillo exterior / zona Xtreme
                bey.x = Math.max(20, Math.min(300, bey.x + bey.vx));
                bey.y = Math.max(26, Math.min(148, bey.y + bey.vy));
                bey.vx *= 0.94;
                bey.vy *= 0.94;
            } else if (mode === 'finish_spin' && isLoser) {
                bey.wobble = Math.min(4.2, bey.wobble + 0.08);
                if (bey.wobble < 3.8) {
                    bey.x += Math.sin(this.tick * 0.45) * 1.1;
                    bey.y += Math.cos(this.tick * 0.35) * 1.1;
                }
            } else {
                let radiusX = 32;
                let radiusY = 24;
                let speed = 0.085;

                if (orbitStyle === 'rail_blitz') {
                    radiusX = 60; radiusY = 52; speed = 0.15;
                } else if (orbitStyle === 'center_lock') {
                    radiusX = 10; radiusY = 8; speed = 0.055;
                } else if (orbitStyle === 'inner_guard') {
                    radiusX = 21; radiusY = 17; speed = 0.075;
                }

                const a = this.tick * speed + phaseOffset;
                const tx = cx + Math.cos(a) * radiusX;
                const ty = cy + Math.sin(a) * radiusY;
                bey.x += (tx - bey.x) * 0.24;
                bey.y += (ty - bey.y) * 0.24;
            }

            bey.angle += 0.42;
            bey.trail.push({ x: bey.x, y: bey.y });
            if (bey.trail.length > 9) bey.trail.shift();
        },

        drawBeyWithTrail(ctx, bey, rpm) {
            if (!bey.visible) return;
            if (rpm > 5) {
                bey.trail.forEach((pt, idx) => {
                    ctx.fillStyle = this.arenaFx.goldenRailAlpha > 0.2 ? '#fde047' : bey.color;
                    ctx.globalAlpha = (idx + 1) / (bey.trail.length * 2.2);
                    ctx.fillRect(Math.round(pt.x) - 3, Math.round(pt.y) - 3, 6, 6);
                });
                ctx.globalAlpha = 1;
            }

            const wobbleOffset = (rpm > 5 && bey.wobble) ? Math.sin(this.tick * 0.7) * bey.wobble : 0;
            const bx = Math.round(bey.x + wobbleOffset);
            const by = Math.round(bey.y);

            ctx.save();
            ctx.translate(bx, by);
            if (rpm > 5) ctx.rotate(bey.angle);
            else ctx.rotate(0.35); // Inclinado y detenido tras Spin Finish

            ctx.fillStyle = bey.color;
            ctx.fillRect(-9, -9, 18, 18);
            ctx.fillStyle = '#0f172a';
            ctx.fillRect(-6, -6, 12, 12);
            ctx.fillStyle = '#e2e8f0';
            ctx.fillRect(-10, -2, 20, 4);
            ctx.fillRect(-2, -10, 4, 20);
            ctx.fillStyle = bey.core;
            ctx.fillRect(-3, -3, 6, 6);
            ctx.restore();
        },

        // =========================================================================
        // FASE 4: POST-DUELO CON HISTORIAL DE FINALES Y RECLUTAMIENTO
        // =========================================================================
        openPostDuel() {
            this.hideFinishBanner();
            this.showPhase('post_duel');
            const b = this.battle;
            const victory = b.status === 'won';
            const rw = b.rewards || { xp: 0, coins: 0, scrap: 0, integrity_wear: 0, dialogue: '' };

            document.getElementById('post-scoreline').innerHTML = `
                <div class="pixel-inset p-3 border-2 ${victory ? 'border-emerald-400 bg-emerald-950/40' : 'border-rose-500 bg-rose-950/40'}">
                    <div class="font-pixel text-lg sm:text-2xl ${victory ? 'text-emerald-300' : 'text-rose-400'} drop-shadow-[2px_2px_0_#000]">
                        ${victory ? '🏆 ¡VICTORIA!' : '💀 DERROTA'}
                    </div>
                    <div class="mt-1 font-pixel text-xl sm:text-2xl text-white">
                        ${b.player_score} <span class="text-amber-400">-</span> ${b.enemy_score}
                    </div>
                </div>
            `;

            // Historial claro de cada final que ocurrió en el duelo
            const scoredRounds = (b.log || []).filter(entry => entry && entry.point_scored);
            const historyEl = document.getElementById('post-finishes-summary');
            if (historyEl) {
                historyEl.innerHTML = scoredRounds.length
                    ? scoredRounds.map((s, i) => {
                        const meta = FINISH_BANNER_META[s.finish_type] || FINISH_BANNER_META.spin;
                        const isPlayer = s.round_winner === 'player';
                        return `
                            <div class="pixel-inset px-3 py-1.5 flex flex-wrap items-center justify-between gap-2 text-base">
                                <span>
                                    <strong class="font-pixel text-[8px] text-slate-400">PUNTO ${i + 1}:</strong>
                                    <span class="text-white ml-1">${this.esc(isPlayer ? s.player_bey : s.enemy_bey)}</span>
                                </span>
                                <span class="font-pixel text-[8px] ${isPlayer ? 'text-emerald-300' : 'text-rose-400'}">
                                    ${meta.title} (+${s.points_awarded}) [${s.player_score}-${s.enemy_score}]
                                </span>
                            </div>
                        `;
                    }).join('')
                    : '';
            }

            const milestoneHtml = b.milestone
                ? `<div class="mt-2 p-2.5 bg-amber-500/20 border-2 border-amber-400 text-amber-200 text-lg">${this.esc(b.milestone)}</div>`
                : '';

            document.getElementById('post-rewards-box').innerHTML = `
                <div class="text-xl text-white italic">"${this.esc(rw.dialogue || '')}"</div>
                <div class="mt-1.5 font-pixel text-[9px] text-amber-300">
                    +${rw.xp} XP · +${rw.coins} 🪙 · +${rw.scrap} ⚙️
                    ${rw.integrity_wear > 0 ? ` · DESGASTE -${rw.integrity_wear}%` : ''}
                </div>
                ${milestoneHtml}
            `;

            const recBox = document.getElementById('post-recruit-box');
            const contracts = this.game.profile.contracts_json || {};
            const isMidTourney = Boolean(this.game.tournamentState?.active && this.game.tournamentState.round < this.game.tournamentState.totalRounds);

            if (victory && !isMidTourney) {
                const stdCount = (contracts.standard ?? contracts.basic ?? 0);
                const econ = this.game.globalSettings?.economy || {};
                const rarityKey = (b.enemy_meta.rarity || 'silver').toLowerCase();
                const baseRate = Number(econ.recruit_rates?.[rarityKey] ?? 35);
                const mults = econ.contract_multipliers || { standard: 1.0, pro: 1.5, master: 2.25 };
                const maxCap = Number(econ.recruit_max_chance_cap ?? 95);
                const pct = (m) => Math.max(1, Math.min(maxCap, Math.round(baseRate * Number(m || 1))));

                recBox.classList.remove('hidden');
                recBox.innerHTML = `
                    <div class="font-pixel text-[9px] text-cyan-300 mb-2">
                        OFRECER CONTRATO A ${this.esc(b.enemy_meta.display_name).toUpperCase()} (${rarityKey.toUpperCase()})
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <button type="button" onclick="RpgGame.tryRecruit('standard')" class="pixel-btn pixel-btn-slate flex-col py-2 text-[8px]" ${stdCount < 1 ? 'disabled' : ''}>
                            <span>ESTÁNDAR (${stdCount})</span>
                            <span class="text-amber-300 text-[11px] font-sans">${pct(mults.standard)}% éxito</span>
                        </button>
                        <button type="button" onclick="RpgGame.tryRecruit('pro')" class="pixel-btn pixel-btn-cyan flex-col py-2 text-[8px]" ${(contracts.pro || 0) < 1 ? 'disabled' : ''}>
                            <span>PRO (${contracts.pro || 0})</span>
                            <span class="text-slate-950 font-bold text-[11px] font-sans">${pct(mults.pro)}% éxito</span>
                        </button>
                        <button type="button" onclick="RpgGame.tryRecruit('master')" class="pixel-btn pixel-btn-gold flex-col py-2 text-[8px]" ${(contracts.master || 0) < 1 ? 'disabled' : ''}>
                            <span>MAESTRO (${contracts.master || 0})</span>
                            <span class="text-slate-950 font-bold text-[11px] font-sans">${pct(mults.master)}% éxito</span>
                        </button>
                    </div>
                    <div id="btl-recruit-feedback" class="mt-2 text-base text-emerald-300"></div>
                `;
            } else {
                recBox.classList.add('hidden');
            }

            const contBtn = document.getElementById('btn-post-continue');
            const isTournamentFinalWin = Boolean(
                this.game.tournamentState?.active && victory && this.game.tournamentState.round >= this.game.tournamentState.totalRounds
            );
            const isVegaWin = Boolean(victory && b.enemy_meta?.npc_type === 'park_boss' && !this.game.flags?.cin_vega_seen);
            const isVexWin = Boolean(victory && b.enemy_meta?.avatar_seed === 'aberracion_vex' && !this.game.flags?.cin_vex_seen);

            if (isTournamentFinalWin) {
                this.game.pendingCinematicKey = 'tournament_coronation';
            } else if (isVexWin) {
                this.game.pendingCinematicKey = 'vex_gate_open';
            } else if (isVegaWin) {
                this.game.pendingCinematicKey = 'vega_victory';
            }

            if (this.game.tournamentState?.active && victory && this.game.tournamentState.round < this.game.tournamentState.totalRounds) {
                contBtn.textContent = `VER CUADRO · RONDA ${this.game.tournamentState.round + 1}/${this.game.tournamentState.totalRounds} >`;
                contBtn.onclick = () => this.game.advanceTournamentRound();
            } else {
                this.game.tournamentState = null;
                contBtn.textContent = this.game.pendingCinematicKey ? '🎬 VER ESCENA DE HISTORIA' : 'VOLVER AL MAPA';
                contBtn.onclick = () => this.closeBattleModal();
            }
        },

        closeBattleModal() {
            this.phase = 'idle';
            this.launch.active = false;
            this.awaitingFinishAck = false;
            this.hideFinishBanner();
            if (this.game.setBgmMode) this.game.setBgmMode('overworld');
            this.game.closeOverlay('modal-battle');
            if (this.game.playPendingCinematicIfAny) {
                this.game.playPendingCinematicIfAny();
            }
        },

        showPhase(phaseName) {
            this.phase = phaseName;
            ['pre_duel', 'launch', 'arena', 'post_duel'].forEach((p) => {
                document.getElementById('btl-phase-' + p)?.classList.toggle('hidden', p !== phaseName);
            });
            // Mostrar botón "⚡ RESOLVER DEL TIRÓN" en cabecera solo durante el combate manual en curso
            document.getElementById('btn-header-instant-auto')?.classList.toggle('hidden', !(phaseName === 'arena' || phaseName === 'launch'));
        },

        esc(s) {
            return String(s ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;' }[m]));
        },
    };

    global.RpgBattleArena = RpgBattleArena;
})(window);
