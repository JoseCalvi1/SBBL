/**
 * SBBL RPG — Pantalla de Título 16-bit Animada, Creador Paper Doll, Draft y Configuración
 */
(function (global) {
    'use strict';

    const DEFAULT_AVATAR = {
        skin: 'tone_2',
        hairStyle: 'spiky',
        hairColor: '#1f2937',
        outfitStyle: 'street',
        outfitColor: '#ef4444',
        accessory: 'none',
    };

    const RpgUI = {
        loader: null,
        avatarConfig: Object.assign({}, DEFAULT_AVATAR),
        creatorMode: 'new_game', // 'new_game' | 'edit_only'
        draftCandidates: [],
        selectedDraftIndices: [],

        async init() {
            this.loader = await new global.RpgAssetLoader('/rpg/assets/manifest.json').init();

            if (global.RPG_BOOT && global.RPG_BOOT.profileSummary && global.RPG_BOOT.profileSummary.avatar) {
                this.avatarConfig = Object.assign({}, DEFAULT_AVATAR, global.RPG_BOOT.profileSummary.avatar);
            }

            this.startTitleCanvas();
            this.drawProfileMiniAvatar();
            this.updateBattleCryCounter();
        },

        // =========================================================================
        // CANVAS PIXEL ART ANIMADO: "SBBL: LAS MURALLAS DEL REINO"
        // =========================================================================
        startTitleCanvas() {
            const canvas = document.getElementById('rpg-title-canvas');
            if (!canvas) return;
            const ctx = canvas.getContext('2d');

            // Resolución interna 16-bit (320x180) escalada con image-rendering: pixelated
            const W = 320;
            const H = 180;
            canvas.width = W;
            canvas.height = H;
            ctx.imageSmoothingEnabled = false;

            const stars = Array.from({ length: 42 }, (_, i) => ({
                x: (i * 53 + 17) % W,
                y: (i * 29 + 7) % 72,
                phase: i * 0.7,
            }));

            const clouds = [
                { x: 20, y: 28, w: 42 },
                { x: 145, y: 20, w: 56 },
                { x: 250, y: 36, w: 38 },
            ];

            let tick = 0;

            const render = () => {
                tick++;

                // Cielo atardecer / noche 16-bit en bandas
                const skyBands = ['#090d1c', '#101935', '#1b264f', '#2f295c', '#582f5c', '#9c3d4d'];
                skyBands.forEach((col, i) => {
                    ctx.fillStyle = col;
                    ctx.fillRect(0, i * 18, W, 18);
                });

                // Estrellas parpadeantes
                stars.forEach((s) => {
                    const bright = Math.sin(tick * 0.05 + s.phase) > 0.2;
                    ctx.fillStyle = bright ? '#fef08a' : '#64748b';
                    ctx.fillRect(s.x, s.y, 1, 1);
                });

                // Luna pixel art
                ctx.fillStyle = '#fde68a';
                ctx.fillRect(262, 16, 16, 16);
                ctx.fillStyle = '#fef9c3';
                ctx.fillRect(264, 18, 10, 10);
                ctx.fillStyle = '#101935';
                ctx.fillRect(262, 16, 2, 2);
                ctx.fillRect(276, 16, 2, 2);
                ctx.fillRect(262, 30, 2, 2);
                ctx.fillRect(276, 30, 2, 2);

                // Nubes lentas
                ctx.fillStyle = 'rgba(226, 232, 240, 0.16)';
                clouds.forEach((c) => {
                    c.x += 0.08;
                    if (c.x > W + 10) c.x = -c.w - 10;
                    const cx = Math.floor(c.x);
                    ctx.fillRect(cx, c.y, c.w, 6);
                    ctx.fillRect(cx + 6, c.y - 4, c.w - 14, 4);
                });

                // Silueta lejana (Alcázar / torres de Jerez)
                ctx.fillStyle = '#1e1b38';
                ctx.fillRect(0, 96, W, 24);
                ctx.fillRect(36, 76, 24, 24);
                ctx.fillRect(42, 68, 12, 8);
                ctx.fillRect(228, 72, 28, 28);
                ctx.fillRect(236, 62, 12, 10);

                // Murallas del Reino (primer plano)
                ctx.fillStyle = '#334155';
                ctx.fillRect(0, 114, W, 38);
                ctx.fillStyle = '#1e293b';
                ctx.fillRect(0, 142, W, 38);

                // Almenas de la muralla
                for (let mx = 0; mx < W; mx += 16) {
                    ctx.fillStyle = '#475569';
                    ctx.fillRect(mx, 106, 10, 8);
                    ctx.fillStyle = '#64748b';
                    ctx.fillRect(mx, 106, 10, 2);
                }

                // Ladrillos pixelados
                ctx.fillStyle = '#1e293b';
                for (let by = 118; by < 142; by += 6) {
                    const offset = (by % 12 === 0) ? 0 : 8;
                    for (let bx = offset; bx < W; bx += 16) {
                        ctx.fillRect(bx, by, 14, 1);
                        ctx.fillRect(bx, by, 1, 6);
                    }
                }

                // Antorchas animadas en las murallas
                [48, 112, 208, 272].forEach((tx, idx) => {
                    ctx.fillStyle = '#78350f';
                    ctx.fillRect(tx, 112, 3, 9);
                    const flicker = (Math.floor(tick / 6 + idx) % 2 === 0);
                    ctx.fillStyle = '#f97316';
                    ctx.fillRect(tx - 1, 107, 5, 5);
                    ctx.fillStyle = flicker ? '#fde047' : '#fb923c';
                    ctx.fillRect(tx, 105, 3, 4);
                });

                // Estadio Beyblade X central girando en el patio de armas
                const stX = 160;
                const stY = 156;
                ctx.fillStyle = '#0f172a';
                ctx.fillRect(stX - 36, stY - 12, 72, 24);
                ctx.fillStyle = '#06b6d4';
                ctx.fillRect(stX - 32, stY - 9, 64, 18);
                ctx.fillStyle = '#164e63';
                ctx.fillRect(stX - 28, stY - 6, 56, 12);

                // Dos Beys chocando en órbita 16-bit
                const angle = tick * 0.12;
                const b1x = Math.floor(stX + Math.cos(angle) * 16);
                const b1y = Math.floor(stY + Math.sin(angle) * 4);
                const b2x = Math.floor(stX - Math.cos(angle) * 16);
                const b2y = Math.floor(stY - Math.sin(angle) * 4);

                ctx.fillStyle = '#ef4444';
                ctx.fillRect(b1x - 3, b1y - 2, 6, 4);
                ctx.fillStyle = '#fef08a';
                ctx.fillRect(b1x - 1, b1y - 1, 2, 2);

                ctx.fillStyle = '#38bdf8';
                ctx.fillRect(b2x - 3, b2y - 2, 6, 4);
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(b2x - 1, b2y - 1, 2, 2);

                // Chispa Xtreme periódica
                if (Math.abs(Math.sin(angle)) < 0.15) {
                    ctx.fillStyle = '#fde047';
                    ctx.fillRect(stX - 2, stY - 4, 4, 8);
                    ctx.fillRect(stX - 5, stY - 1, 10, 2);
                }

                requestAnimationFrame(render);
            };

            requestAnimationFrame(render);
        },

        drawProfileMiniAvatar() {
            const c = document.getElementById('continue-avatar-canvas');
            if (!c || !this.loader) return;
            const ctx = c.getContext('2d');
            ctx.clearRect(0, 0, c.width, c.height);
            this.loader.drawPaperDoll(ctx, this.avatarConfig, 0, 0, 2);
        },

        drawCreatorPreview() {
            const c = document.getElementById('paperdoll-preview-canvas');
            if (!c || !this.loader) return;
            const ctx = c.getContext('2d');
            ctx.clearRect(0, 0, c.width, c.height);
            this.loader.drawPaperDoll(ctx, this.avatarConfig, 0, 0, 6);
        },

        // =========================================================================
        // MODALES Y UTILIDADES
        // =========================================================================
        openModal(id) {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.remove('hidden');
            el.classList.add('flex');
        },

        closeModal(id) {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.add('hidden');
            el.classList.remove('flex');
        },

        toast(msg, isError = false) {
            const t = document.getElementById('rpg-pixel-toast');
            if (!t) return;
            t.textContent = msg;
            t.className = 'fixed bottom-4 right-4 z-50 pixel-box px-4 py-2.5 text-lg ' +
                (isError ? 'bg-rose-950 text-rose-200 border-rose-500' : 'bg-emerald-950 text-emerald-200 border-emerald-400');
            t.classList.remove('hidden');
            clearTimeout(this._toastTimer);
            this._toastTimer = setTimeout(() => t.classList.add('hidden'), 3500);
        },

        // =========================================================================
        // CREADOR PAPER DOLL + DRAFT INICIAL
        // =========================================================================
        openCreator(mode = 'new_game') {
            if (mode === 'new_game' && global.RPG_BOOT && global.RPG_BOOT.profileSummary) {
                const ok = confirm(
                    `⚠️ Ya tienes una aventura activa (${global.RPG_BOOT.profileSummary.blader_name} · NV.${global.RPG_BOOT.profileSummary.level} · ${global.RPG_BOOT.profileSummary.seals} Sellos).\n\nSi completas una Nueva Partida, se sobrescribirá tu equipo, inventario y progreso actual. ¿Continuar?`
                );
                if (!ok) return;
            }

            this.creatorMode = mode;
            document.getElementById('creator-step-1').classList.remove('hidden');
            document.getElementById('creator-step-2').classList.add('hidden');

            const title = document.getElementById('creator-modal-title');
            const btnSaveOnly = document.getElementById('btn-creator-save-only');
            const btnNextDraft = document.getElementById('btn-creator-next-draft');

            if (mode === 'edit_only') {
                title.textContent = 'EDITAR APARIENCIA PIXEL ART';
                btnSaveOnly.classList.remove('hidden');
                btnNextDraft.classList.add('hidden');
            } else {
                title.textContent = 'NUEVA PARTIDA · CREAR BLADER';
                btnSaveOnly.classList.add('hidden');
                btnNextDraft.classList.remove('hidden');
            }

            // Sincronizar selects
            document.getElementById('avatar-hairStyle').value = this.avatarConfig.hairStyle;
            document.getElementById('avatar-outfitStyle').value = this.avatarConfig.outfitStyle;
            document.getElementById('avatar-accessory').value = this.avatarConfig.accessory;

            this.openModal('modal-creator');
            this.drawCreatorPreview();
        },

        openAvatarEditorFromSettings() {
            this.closeModal('modal-settings');
            this.openCreator('edit_only');
        },

        setAvatarProp(prop, val) {
            this.avatarConfig[prop] = val;
            this.drawCreatorPreview();
        },

        async saveAvatarOnly() {
            const bladerName = document.getElementById('creator-blader-name').value.trim();
            if (bladerName.length < 2) {
                this.toast('Introduce un nombre de al menos 2 caracteres.', true);
                return;
            }
            try {
                const res = await fetch(global.RPG_BOOT.routes.updateAvatar, {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({
                        blader_name: bladerName,
                        avatar_config: this.avatarConfig,
                    }),
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'No se pudo actualizar.');
                this.drawProfileMiniAvatar();
                this.closeModal('modal-creator');
                this.toast(data.message || 'Apariencia guardada.');
            } catch (err) {
                this.toast(err.message, true);
            }
        },

        async goToDraftStep() {
            const bladerName = document.getElementById('creator-blader-name').value.trim();
            if (bladerName.length < 2) {
                this.toast('Escribe tu nombre de Blader antes de pasar al Draft.', true);
                return;
            }

            document.getElementById('creator-step-1').classList.add('hidden');
            document.getElementById('creator-step-2').classList.remove('hidden');
            document.getElementById('draft-candidates-grid').innerHTML =
                '<div class="col-span-full text-center text-slate-400 py-6">Cargando bladers reales de la SBBL...</div>';

            try {
                const res = await fetch(global.RPG_BOOT.routes.draftCandidates, {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();
                this.draftCandidates = data.candidates || [];
                this.selectedDraftIndices = [];
                this.renderDraftGrid();
            } catch (err) {
                this.toast('Error al cargar el Draft inicial.', true);
            }
        },

        backToAvatarStep() {
            document.getElementById('creator-step-2').classList.add('hidden');
            document.getElementById('creator-step-1').classList.remove('hidden');
        },

        hasPartConflict(candidateIdx) {
            const cand = this.draftCandidates[candidateIdx];
            if (!cand) return false;
            const b = cand.blade_id.toLowerCase();
            const r = cand.ratchet_id.toLowerCase();
            const bi = cand.bit_id.toLowerCase();

            return this.selectedDraftIndices.some((idx) => {
                if (idx === candidateIdx) return false;
                const other = this.draftCandidates[idx];
                return other.blade_id.toLowerCase() === b
                    || other.ratchet_id.toLowerCase() === r
                    || other.bit_id.toLowerCase() === bi;
            });
        },

        toggleDraftPick(idx) {
            const pos = this.selectedDraftIndices.indexOf(idx);
            if (pos !== -1) {
                this.selectedDraftIndices.splice(pos, 1);
            } else {
                if (this.selectedDraftIndices.length >= 3) {
                    this.toast('Ya has seleccionado 3 bladers. Desmarca uno primero.', true);
                    return;
                }
                if (this.hasPartConflict(idx)) {
                    this.toast('Pieza repetida: la regla 3on3 prohíbe repetir Blade, Ratchet o Bit.', true);
                    return;
                }
                this.selectedDraftIndices.push(idx);
            }
            this.renderDraftGrid();
        },

        renderDraftGrid() {
            const grid = document.getElementById('draft-candidates-grid');
            const badge = document.getElementById('draft-counter-badge');
            const startBtn = document.getElementById('btn-start-adventure');

            badge.textContent = `${this.selectedDraftIndices.length} / 3 ELEGIDOS`;
            const ready = this.selectedDraftIndices.length === 3;
            startBtn.disabled = !ready;
            startBtn.classList.toggle('opacity-50', !ready);
            startBtn.classList.toggle('cursor-not-allowed', !ready);

            const rarityColors = {
                silver: 'text-slate-300 border-slate-500',
                gold: 'text-amber-300 border-amber-400',
                epic: 'text-purple-300 border-purple-400',
            };

            grid.innerHTML = this.draftCandidates.map((c, idx) => {
                const selected = this.selectedDraftIndices.includes(idx);
                const conflict = !selected && this.hasPartConflict(idx);
                const rc = rarityColors[c.rarity] || rarityColors.silver;

                return `
                    <button type="button" onclick="RpgUI.toggleDraftPick(${idx})"
                            class="text-left p-3 pixel-inset transition ${selected ? 'ring-2 ring-amber-400 bg-amber-950/30' : ''} ${conflict ? 'opacity-40' : 'hover:bg-slate-800/80'}">
                        <div class="flex items-center justify-between gap-1 mb-1">
                            <span class="font-pixel text-[9px] text-white truncate">${this.esc(c.custom_name)}</span>
                            <span class="font-pixel text-[8px] px-1.5 py-0.5 border ${rc}">${c.rarity.toUpperCase()}</span>
                        </div>
                        <div class="text-sm text-cyan-300">${this.esc(c.region)} · ${c.points_x3} pts</div>
                        <div class="mt-2 bg-slate-950/90 border border-slate-700 px-2 py-1 text-base text-amber-200">
                            ${this.esc(c.blade_id)} · ${this.esc(c.ratchet_id)} · ${this.esc(c.bit_id)}
                        </div>
                        <div class="mt-1.5 flex items-center justify-between text-xs text-slate-400">
                            <span>ATK ${c.base_stats.atk} / DEF ${c.base_stats.def} / STA ${c.base_stats.sta}</span>
                            <span class="font-pixel text-[8px] ${selected ? 'text-emerald-300' : (conflict ? 'text-rose-400' : 'text-slate-400')}">
                                ${selected ? 'OK' : (conflict ? 'REPETIDA' : 'ELEGIR')}
                            </span>
                        </div>
                    </button>
                `;
            }).join('');
        },

        async submitNewGame() {
            if (this.selectedDraftIndices.length !== 3) return;
            const bladerName = document.getElementById('creator-blader-name').value.trim();
            const draft = this.selectedDraftIndices.map((idx) => this.draftCandidates[idx]);

            try {
                const res = await fetch(global.RPG_BOOT.routes.newGame, {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({
                        blader_name: bladerName,
                        avatar_config: this.avatarConfig,
                        draft,
                    }),
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'No se pudo iniciar la partida.');
                this.toast(data.message || '¡Partida creada!');
                setTimeout(() => {
                    window.location.href = data.redirect_url || global.RPG_BOOT.routes.play;
                }, 600);
            } catch (err) {
                this.toast(err.message, true);
            }
        },

        // =========================================================================
        // MENÚ DE CONFIGURACIÓN (⚙️)
        // =========================================================================
        updateBattleCryCounter() {
            const input = document.getElementById('set-battle-cry');
            const counter = document.getElementById('battle-cry-count');
            if (input && counter) {
                counter.textContent = `${input.value.length}/120`;
            }
        },

        async saveUserSettings(event) {
            event.preventDefault();
            const payload = {
                sfx_enabled: document.getElementById('set-sfx').checked,
                bgm_enabled: document.getElementById('set-bgm').checked,
                text_speed: document.getElementById('set-text-speed').value,
                show_dpad: document.getElementById('set-dpad').checked,
                default_battle_mode: document.getElementById('set-battle-mode').value,
                battle_cry: document.getElementById('set-battle-cry').value.trim(),
                allow_as_npc: document.getElementById('set-allow-npc').checked,
            };

            try {
                const res = await fetch(global.RPG_BOOT.routes.updateSettings, {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Error al guardar configuración.');
                this.toast(data.message || 'Configuración guardada.');
                this.closeModal('modal-settings');
            } catch (err) {
                this.toast(err.message, true);
            }
        },

        // =========================================================================
        // RANKING DE EXPLORADORES
        // =========================================================================
        async openRanking() {
            this.openModal('modal-ranking');
            const box = document.getElementById('ranking-list');
            box.innerHTML = '<div class="text-center text-slate-400 py-6">Cargando exploradores...</div>';

            try {
                const res = await fetch(global.RPG_BOOT.routes.ranking, {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();
                const list = data.explorers || [];
                if (!list.length) {
                    box.innerHTML = '<div class="text-center text-slate-400 py-6">Todavía no hay exploradores registrados. ¡Sé el primero!</div>';
                    return;
                }
                box.innerHTML = list.map((e) => `
                    <div class="pixel-inset px-3 py-2 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="font-pixel text-xs ${e.rank <= 3 ? 'text-amber-300' : 'text-slate-400'}">#${e.rank}</span>
                            <div class="min-w-0">
                                <div class="font-pixel text-[10px] text-white truncate">${this.esc(e.blader_name)}</div>
                                <div class="text-sm text-slate-400 truncate">${this.esc(e.map_label)}</div>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="font-pixel text-[9px] text-amber-300">${e.seals} SELLOS</div>
                            <div class="text-sm text-cyan-300">NV.${e.level} · ${e.xp_total} XP</div>
                        </div>
                    </div>
                `).join('');
            } catch (err) {
                box.innerHTML = '<div class="text-center text-rose-400 py-6">No se pudo cargar el ranking.</div>';
            }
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

    global.RpgUI = RpgUI;
    document.addEventListener('DOMContentLoaded', () => RpgUI.init());
})(window);
