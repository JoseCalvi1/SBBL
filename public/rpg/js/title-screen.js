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
        // CANVAS HD-2D + POKÉMON DS ANIMADO: "SBBL: LAS MURALLAS DEL REINO"
        // =========================================================================
        startTitleCanvas() {
            const canvas = document.getElementById('rpg-title-canvas');
            if (!canvas) return;
            const ctx = canvas.getContext('2d');

            const W = 480;
            const H = 270;
            canvas.width = W;
            canvas.height = H;
            ctx.imageSmoothingEnabled = false;

            const stars = Array.from({ length: 65 }, (_, i) => ({
                x: (i * 73 + 19) % W,
                y: (i * 37 + 11) % 105,
                phase: i * 0.65,
                big: i % 7 === 0,
            }));

            const clouds = [
                { x: 30, y: 38, w: 68 },
                { x: 210, y: 26, w: 84 },
                { x: 370, y: 48, w: 58 },
            ];

            const sparks = [];
            const shockwaves = [];
            const trail1 = [];
            const trail2 = [];
            let tick = 0;

            const pAvatar = (global.RPG_BOOT?.profileSummary?.avatar) || this.avatarConfig;
            const rivalAvatar = {
                gender: 'boy',
                skin: 'tone_3',
                eyeColor: '#dc2626',
                hairStyle: 'spiky',
                hairColor: '#7c3aed',
                outfitStyle: 'aberration',
                outfitColor: '#4c1d95',
                accessory: 'none',
            };

            const render = () => {
                tick++;
                ctx.imageSmoothingEnabled = false;

                // 1. Cielo HD-2D crepuscular degradado
                const sky = ctx.createLinearGradient(0, 0, 0, 175);
                sky.addColorStop(0, '#050814');
                sky.addColorStop(0.45, '#0d1936');
                sky.addColorStop(0.78, '#1e2752');
                sky.addColorStop(1, '#4c2649');
                ctx.fillStyle = sky;
                ctx.fillRect(0, 0, W, 175);

                // Estrellas con centelleo
                stars.forEach((s) => {
                    const alpha = 0.35 + 0.65 * Math.abs(Math.sin(tick * 0.03 + s.phase));
                    ctx.fillStyle = `rgba(254, 240, 138, ${alpha.toFixed(2)})`;
                    ctx.fillRect(s.x, s.y, s.big ? 2 : 1, s.big ? 2 : 1);
                });

                // Luna con halo atmosférico
                const moonGlow = ctx.createRadialGradient(392, 40, 4, 392, 40, 52);
                moonGlow.addColorStop(0, 'rgba(253, 230, 138, 0.42)');
                moonGlow.addColorStop(1, 'rgba(253, 230, 138, 0)');
                ctx.fillStyle = moonGlow;
                ctx.fillRect(336, 0, 112, 96);
                ctx.fillStyle = '#fef3c7';
                ctx.beginPath();
                ctx.arc(392, 40, 11, 0, Math.PI * 2);
                ctx.fill();

                // Nubes suaves
                ctx.fillStyle = 'rgba(226, 232, 240, 0.12)';
                clouds.forEach((c) => {
                    c.x += 0.1;
                    if (c.x > W + 15) c.x = -c.w - 15;
                    const cx = Math.floor(c.x);
                    ctx.fillRect(cx, c.y, c.w, 7);
                    ctx.fillRect(cx + 10, c.y - 5, c.w - 20, 5);
                });

                // 2. Horizonte Andaluz (Alcázar, Torres y Cúpula del Estadio)
                ctx.fillStyle = '#131630';
                ctx.fillRect(0, 138, W, 38);
                ctx.fillRect(42, 108, 36, 36);
                ctx.fillRect(52, 96, 16, 12);
                ctx.fillRect(352, 102, 40, 42);
                ctx.fillRect(364, 88, 16, 14);
                // Ventanas cálidas iluminadas
                ctx.fillStyle = 'rgba(251, 191, 36, 0.72)';
                [56, 62, 368, 376].forEach((wx) => ctx.fillRect(wx, 116, 3, 5));

                // Rayos diagonales de iluminación HD-2D (God rays)
                ctx.save();
                ctx.globalCompositeOperation = 'lighter';
                const rayGrad = ctx.createLinearGradient(320, 0, 180, 260);
                rayGrad.addColorStop(0, 'rgba(251, 191, 36, 0.08)');
                rayGrad.addColorStop(1, 'rgba(34, 211, 238, 0)');
                ctx.fillStyle = rayGrad;
                ctx.beginPath();
                ctx.moveTo(290, 0);
                ctx.lineTo(420, 0);
                ctx.lineTo(250, H);
                ctx.lineTo(130, H);
                ctx.closePath();
                ctx.fill();
                ctx.restore();

                // 3. Muralla & Plaza de Albero 2.5D en primer plano
                ctx.fillStyle = '#1e293b';
                ctx.fillRect(0, 166, W, 24);
                for (let mx = 0; mx < W; mx += 20) {
                    ctx.fillStyle = '#334155';
                    ctx.fillRect(mx, 156, 12, 10);
                    ctx.fillStyle = '#475569';
                    ctx.fillRect(mx, 156, 12, 2);
                }

                // Suelo cálido de plaza
                const floorGrad = ctx.createLinearGradient(0, 188, 0, H);
                floorGrad.addColorStop(0, '#1e2436');
                floorGrad.addColorStop(1, '#090e1a');
                ctx.fillStyle = floorGrad;
                ctx.fillRect(0, 188, W, H - 188);

                // Antorchas en muralla con brillo radial
                [76, 156, 324, 404].forEach((tx, idx) => {
                    ctx.fillStyle = '#78350f';
                    ctx.fillRect(tx, 162, 3, 10);
                    const flicker = (Math.floor(tick / 6 + idx) % 2 === 0);
                    ctx.fillStyle = flicker ? '#fde047' : '#fb923c';
                    ctx.fillRect(tx - 1, 157, 5, 5);
                    const tg = ctx.createRadialGradient(tx + 1, 159, 1, tx + 1, 159, 22);
                    tg.addColorStop(0, 'rgba(251, 146, 60, 0.30)');
                    tg.addColorStop(1, 'rgba(251, 146, 60, 0)');
                    ctx.fillStyle = tg;
                    ctx.fillRect(tx - 22, 137, 46, 46);
                });

                // 4. Estadio Xtreme HD-2D Central con Riel Iluminado
                const stX = 240;
                const stY = 224;
                ctx.fillStyle = 'rgba(0, 0, 0, 0.55)';
                ctx.beginPath();
                ctx.ellipse(stX, stY + 5, 86, 30, 0, 0, Math.PI * 2);
                ctx.fill();

                const bowlGrad = ctx.createRadialGradient(stX, stY, 8, stX, stY, 78);
                bowlGrad.addColorStop(0, '#0f2942');
                bowlGrad.addColorStop(0.72, '#091529');
                bowlGrad.addColorStop(1, '#1e293b');
                ctx.fillStyle = bowlGrad;
                ctx.beginPath();
                ctx.ellipse(stX, stY, 80, 26, 0, 0, Math.PI * 2);
                ctx.fill();

                ctx.strokeStyle = '#22d3ee';
                ctx.lineWidth = 2;
                ctx.beginPath();
                ctx.ellipse(stX, stY, 78, 24, 0, 0, Math.PI * 2);
                ctx.stroke();

                ctx.strokeStyle = 'rgba(251, 191, 36, 0.55)';
                ctx.lineWidth = 1;
                ctx.beginPath();
                ctx.ellipse(stX, stY, 54, 16, 0, 0, Math.PI * 2);
                ctx.stroke();

                // 5. Dos Beyblades con Motion Trails neón + Choque periódico
                const ang = tick * 0.13;
                const rx = 38 + Math.sin(tick * 0.04) * 14;
                const ry = 11 + Math.sin(tick * 0.04) * 4;
                const b1x = Math.round(stX + Math.cos(ang) * rx);
                const b1y = Math.round(stY + Math.sin(ang) * ry);
                const b2x = Math.round(stX - Math.cos(ang) * rx);
                const b2y = Math.round(stY - Math.sin(ang) * ry);

                trail1.push({ x: b1x, y: b1y });
                trail2.push({ x: b2x, y: b2y });
                if (trail1.length > 10) trail1.shift();
                if (trail2.length > 10) trail2.shift();

                for (let i = 1; i < trail1.length; i++) {
                    const a = (i / trail1.length) * 0.7;
                    ctx.strokeStyle = `rgba(34, 211, 238, ${a.toFixed(2)})`;
                    ctx.lineWidth = 2;
                    ctx.beginPath();
                    ctx.moveTo(trail1[i - 1].x, trail1[i - 1].y);
                    ctx.lineTo(trail1[i].x, trail1[i].y);
                    ctx.stroke();

                    ctx.strokeStyle = `rgba(244, 63, 94, ${a.toFixed(2)})`;
                    ctx.beginPath();
                    ctx.moveTo(trail2[i - 1].x, trail2[i - 1].y);
                    ctx.lineTo(trail2[i].x, trail2[i].y);
                    ctx.stroke();
                }

                // Beys
                ctx.fillStyle = '#38bdf8';
                ctx.fillRect(b1x - 4, b1y - 3, 8, 6);
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(b1x - 1, b1y - 1, 2, 2);

                ctx.fillStyle = '#f43f5e';
                ctx.fillRect(b2x - 4, b2y - 3, 8, 6);
                ctx.fillStyle = '#fde047';
                ctx.fillRect(b2x - 1, b2y - 1, 2, 2);

                // Impacto periódico + shockwave + chispas
                if (Math.abs(b1x - b2x) < 10 && tick % 18 === 0) {
                    shockwaves.push({ x: stX, y: stY, r: 4, alpha: 0.9 });
                    for (let k = 0; k < 10; k++) {
                        const sa = (Math.PI * 2 * k) / 10 + Math.random() * 0.4;
                        sparks.push({
                            x: stX,
                            y: stY,
                            vx: Math.cos(sa) * (1.2 + Math.random() * 2.2),
                            vy: Math.sin(sa) * 1.1 - 0.8,
                            life: 20,
                        });
                    }
                }

                for (let i = shockwaves.length - 1; i >= 0; i--) {
                    const sw = shockwaves[i];
                    sw.r += 2.2;
                    sw.alpha -= 0.05;
                    if (sw.alpha <= 0) { shockwaves.splice(i, 1); continue; }
                    ctx.strokeStyle = `rgba(253, 224, 71, ${sw.alpha.toFixed(2)})`;
                    ctx.lineWidth = 1.5;
                    ctx.beginPath();
                    ctx.ellipse(sw.x, sw.y, sw.r, sw.r * 0.38, 0, 0, Math.PI * 2);
                    ctx.stroke();
                }

                for (let i = sparks.length - 1; i >= 0; i--) {
                    const sp = sparks[i];
                    sp.x += sp.vx;
                    sp.y += sp.vy;
                    sp.vy += 0.12;
                    sp.life--;
                    if (sp.life <= 0) { sparks.splice(i, 1); continue; }
                    ctx.fillStyle = sp.life > 10 ? '#fde047' : '#fb923c';
                    ctx.fillRect(Math.round(sp.x), Math.round(sp.y), 2, 2);
                }

                // 6. Dos entrenadores Pokémon HGSS flanqueando el estadio
                if (this.loader && typeof this.loader.drawChibi === 'function') {
                    const bob1 = Math.floor(tick / 28) % 2;
                    const bob2 = Math.floor((tick + 14) / 28) % 2;
                    this.loader.drawChibi(ctx, pAvatar, 128, 240 - bob1, 2, { dir: 'right', walkFrame: 0 });
                    this.loader.drawChibi(ctx, rivalAvatar, 352, 240 - bob2, 2, { dir: 'left', walkFrame: 0 });
                }

                requestAnimationFrame(render);
            };

            requestAnimationFrame(render);
        },

        drawProfileMiniAvatar() {
            const c = document.getElementById('continue-avatar-canvas');
            if (!c || !this.loader) return;
            const ctx = c.getContext('2d');
            ctx.imageSmoothingEnabled = false;
            ctx.clearRect(0, 0, c.width, c.height);
            if (typeof this.loader.drawTrainerSprite64 === 'function') {
                this.loader.drawTrainerSprite64(ctx, this.avatarConfig, {
                    alignment: 'ally',
                    facingLeft: false,
                    expression: 'happy',
                });
            } else if (typeof this.loader.drawChibi === 'function') {
                this.loader.drawChibi(ctx, this.avatarConfig, c.width / 2, c.height - 6, 2, { dir: 'down', walkFrame: 0 });
            } else {
                this.loader.drawPaperDoll(ctx, this.avatarConfig, 0, 0, 2);
            }
        },

        drawCreatorPreview() {
            const c = document.getElementById('paperdoll-preview-canvas');
            if (!c || !this.loader) return;
            const ctx = c.getContext('2d');
            ctx.imageSmoothingEnabled = false;
            ctx.clearRect(0, 0, c.width, c.height);
            const wf = this.previewWalking ? (this.previewWalkTick || 0) : 0;
            if (typeof this.loader.drawChibi === 'function') {
                this.loader.drawChibi(ctx, this.avatarConfig, c.width / 2, c.height - 14, 5, {
                    dir: this.previewDir || 'down',
                    walkFrame: wf,
                });
            } else {
                this.loader.drawPaperDoll(ctx, this.avatarConfig, 0, 0, 6, {
                    dir: this.previewDir || 'down',
                    walkFrame: wf,
                });
            }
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

            // Sincronizar selects y género
            this.avatarConfig = Object.assign({
                gender: 'male',
                skin: 'tone_2',
                eye_color: '#2563eb',
                hairStyle: 'spiky',
                hairColor: '#1f2937',
                outfitStyle: 'jacket',
                outfitColor: '#ef4444',
                accessory: 'none',
                launcher_skin: 'standard',
                trail_skin: 'classic',
            }, this.avatarConfig || {});
            this.previewDir = this.previewDir || 'down';
            this.previewWalking = true;
            this.previewWalkTick = 0;
            this.previewLockedSkin = false;

            document.getElementById('avatar-hairStyle').value = this.avatarConfig.hairStyle;
            document.getElementById('avatar-outfitStyle').value = this.avatarConfig.outfitStyle;
            document.getElementById('avatar-accessory').value = this.avatarConfig.accessory;
            document.getElementById('creator-locked-banner')?.classList.add('hidden');
            this.syncGenderButtons();
            this.switchCreatorTab('traits');

            this.openModal('modal-creator');
            this.drawCreatorPreview();
            clearInterval(this.previewTimer);
            this.previewTimer = setInterval(() => {
                const m = document.getElementById('modal-creator');
                if (!m || m.classList.contains('hidden')) {
                    clearInterval(this.previewTimer);
                    return;
                }
                if (this.previewWalking) {
                    this.previewWalkTick = (this.previewWalkTick + 1) % 4;
                    this.drawCreatorPreview();
                }
            }, 220);
        },

        syncGenderButtons() {
            const isF = this.avatarConfig.gender === 'female';
            const bm = document.getElementById('btn-gender-male');
            const bf = document.getElementById('btn-gender-female');
            if (bm) bm.className = `pixel-btn ${!isF ? 'pixel-btn-cyan' : 'pixel-btn-slate'} text-xs py-1.5 w-full`;
            if (bf) bf.className = `pixel-btn ${isF ? 'pixel-btn-rose' : 'pixel-btn-slate'} text-xs py-1.5 w-full`;
        },

        setGender(g) {
            this.avatarConfig.gender = g === 'female' ? 'female' : 'male';
            if (g === 'female' && this.avatarConfig.hairStyle === 'spiky') {
                this.avatarConfig.hairStyle = 'long_wave';
                const sel = document.getElementById('avatar-hairStyle');
                if (sel) sel.value = 'long_wave';
            } else if (g === 'male' && this.avatarConfig.hairStyle === 'long_wave') {
                this.avatarConfig.hairStyle = 'spiky';
                const sel = document.getElementById('avatar-hairStyle');
                if (sel) sel.value = 'spiky';
            }
            this.syncGenderButtons();
            this.drawCreatorPreview();
        },

        setPreviewDir(dir) {
            this.previewDir = dir;
            this.drawCreatorPreview();
        },

        togglePreviewWalk() {
            this.previewWalking = !this.previewWalking;
            if (!this.previewWalking) this.previewWalkTick = 0;
            const b = document.getElementById('btn-preview-walk');
            if (b) b.textContent = this.previewWalking ? '🏃 Caminar' : '🧍 Quieto';
            this.drawCreatorPreview();
        },

        switchCreatorTab(tab) {
            ['traits', 'outfits', 'gear'].forEach((t) => {
                document.getElementById(`ctab-pane-${t}`)?.classList.toggle('hidden', t !== tab);
                const btn = document.getElementById(`ctab-btn-${t}`);
                if (btn) btn.className = `pixel-btn ${t === tab ? 'pixel-btn-gold' : 'pixel-btn-slate'} text-[11px] py-1.5`;
            });
        },

        tryCosmeticSkin(code, previewData, isOwned) {
            if (previewData && typeof previewData === 'object') {
                if (previewData.outfitStyle) this.avatarConfig.outfitStyle = previewData.outfitStyle;
                if (previewData.outfitColor) this.avatarConfig.outfitColor = previewData.outfitColor;
                if (previewData.hairStyle) this.avatarConfig.hairStyle = previewData.hairStyle;
            }
            this.previewLockedSkin = !isOwned;
            document.getElementById('creator-locked-banner')?.classList.toggle('hidden', isOwned);
            this.drawCreatorPreview();
            if (!isOwned) {
                this.toast('🔒 Vista previa de Skin Premium (Próximamente). Elige un atuendo desbloqueado para guardar.', true);
            }
        },

        setVisualGear(prop, val, isOwned) {
            if (!isOwned) {
                this.toast('🔒 Este cosmético estará disponible próximamente.', true);
                return;
            }
            this.avatarConfig[prop] = val;
            this.toast('✔ Equipo visual seleccionado.');
            this.drawCreatorPreview();
        },

        openAvatarEditorFromSettings() {
            this.closeModal('modal-settings');
            this.openCreator('edit_only');
        },

        setAvatarProp(prop, val) {
            this.avatarConfig[prop] = val;
            if (prop === 'outfitStyle' && val !== 'aberration') {
                this.previewLockedSkin = false;
                document.getElementById('creator-locked-banner')?.classList.add('hidden');
            }
            this.drawCreatorPreview();
        },

        async saveAvatarOnly() {
            if (this.previewLockedSkin) {
                this.toast('Estás probando una Skin Premium bloqueada. Elige un atuendo desbloqueado para guardar.', true);
                return;
            }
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
            await this.rerollDraftCandidates();
        },

        async rerollDraftCandidates() {
            document.getElementById('draft-candidates-grid').innerHTML =
                '<div class="col-span-full text-center text-slate-400 py-6">Cargando bladers reales de la SBBL...</div>';

            try {
                const res = await fetch(`${global.RPG_BOOT.routes.draftCandidates}?t=${Date.now()}`, {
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
        // RANKING DE EXPLORADORES Y ENDGAME
        // =========================================================================
        rankingData: null,
        rankingTab: 'explorers',

        async openRanking() {
            this.openModal('modal-ranking');
            const box = document.getElementById('ranking-list');
            box.innerHTML = '<div class="text-center text-slate-400 py-6">Cargando exploradores...</div>';

            try {
                const res = await fetch(global.RPG_BOOT.routes.ranking, {
                    headers: { 'Accept': 'application/json' },
                });
                this.rankingData = await res.json();
                this.switchRankingTab(this.rankingTab || 'explorers');
            } catch (err) {
                box.innerHTML = '<div class="text-center text-rose-400 py-6">No se pudo cargar el ranking.</div>';
            }
        },

        switchRankingTab(tab) {
            this.rankingTab = tab || 'explorers';
            ['explorers', 'draft', 'national'].forEach((t) => {
                const btn = document.getElementById('btn-rk-tab-' + t);
                if (!btn) return;
                btn.className = `pixel-btn ${t === this.rankingTab ? 'pixel-btn-gold' : 'pixel-btn-slate'} text-[8px] sm:text-[9px] py-2`;
            });

            const sub = document.getElementById('ranking-subtitle');
            const box = document.getElementById('ranking-list');
            const data = this.rankingData || {};

            if (this.rankingTab === 'draft') {
                if (sub) sub.innerHTML = 'Top 50 mejores rachas en <strong>Draft Estratégico (100 pts)</strong>.';
                const list = data.draft_ranking || [];
                box.innerHTML = list.length ? list.map((e, i) => `
                    <div class="pixel-inset px-3 py-2 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="font-pixel text-xs ${i < 3 ? 'text-amber-300' : 'text-slate-400'}">#${i + 1}</span>
                            <div class="min-w-0">
                                <div class="font-pixel text-[10px] text-white truncate">${this.esc(e.blader_name)}</div>
                                <div class="text-sm text-slate-400 truncate">NV.${e.level} · Racha actual: ${e.current_streak}</div>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="font-pixel text-[9px] text-purple-300">🔥 RÉCORD x${e.best_streak}</div>
                            <div class="text-sm text-amber-300">${e.seals} SELLOS</div>
                        </div>
                    </div>
                `).join('') : '<div class="text-center text-slate-400 py-6">Aún no hay rachas registradas en Draft Nacional.</div>';
                return;
            }

            if (this.rankingTab === 'national') {
                if (sub) sub.innerHTML = 'Top 50 victorias en <strong>Modo Nacional Libre (vs España)</strong>.';
                const list = data.national_ranking || [];
                box.innerHTML = list.length ? list.map((e, i) => `
                    <div class="pixel-inset px-3 py-2 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="font-pixel text-xs ${i < 3 ? 'text-amber-300' : 'text-slate-400'}">#${i + 1}</span>
                            <div class="min-w-0">
                                <div class="font-pixel text-[10px] text-white truncate">${this.esc(e.blader_name)}</div>
                                <div class="text-sm text-slate-400 truncate">NV.${e.level} · ${e.seals} Sellos</div>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="font-pixel text-[9px] text-cyan-300">🇪🇸 ${e.free_wins} VICTORIAS</div>
                        </div>
                    </div>
                `).join('') : '<div class="text-center text-slate-400 py-6">Aún no hay victorias registradas en Nacional Libre.</div>';
                return;
            }

            if (sub) sub.innerHTML = 'Top 50 jugadores de <strong>rpg.sbbl.es</strong> ordenados por <strong>Sellos conseguidos</strong> y <strong>Experiencia (XP)</strong> acumulada.';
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
