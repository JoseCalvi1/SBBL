/**
 * SBBL RPG — Motor Modular de Sprites Pokémon HGSS (Proporción 24x26 -> 48x52 px a 2x)
 * - Proporciones exactas estilo Pokémon HeartGold/SoulSilver (cabeza grande ~52%, ojos grandes sin barba,
 *   torso compacto con brazos laterales, piernas cortas firmes y contorno exterior 1px #090d16).
 * - 100% Modular por capas: 2 géneros, 6 tonos de piel, 6 colores de ojos, 8 peinados distintos,
 *   8 colores de pelo, 5 atuendos distintos, 6 colores de ropa y 4 accesorios.
 * - Retratos 64x64 / 96x96 dinámicos en pose de batalla con Lanzador Beyblade X.
 */
(function (global) {
    'use strict';

    const SKIN_PALETTES = {
        tone_1: { light: '#fff6eb', base: '#fde2c4', shade: '#e8be96', blush: '#f9a8d4' },
        tone_2: { light: '#ffe4c9', base: '#f2c29b', shade: '#d69d72', blush: '#f472b6' },
        tone_3: { light: '#f0b88c', base: '#d99a6c', shade: '#b57449', blush: '#e879a0' },
        tone_4: { light: '#d6986d', base: '#b87b52', shade: '#915c38', blush: '#d97777' },
        tone_5: { light: '#a86b3a', base: '#8d5524', shade: '#6b3e17', blush: '#c06565' },
        tone_6: { light: '#7a492b', base: '#5c341d', shade: '#402211', blush: '#9e4c4c' },
    };

    function hexToRgb(hex) {
        const clean = String(hex || '#64748b').replace('#', '').trim();
        const full = clean.length === 3
            ? clean.split('').map(c => c + c).join('')
            : clean.padEnd(6, '0').slice(0, 6);
        const n = parseInt(full, 16);
        if (Number.isNaN(n)) return { r: 100, g: 116, b: 139 };
        return { r: (n >> 16) & 255, g: (n >> 8) & 255, b: n & 255 };
    }

    function shadeHex(hex, factor = 0) {
        const { r, g, b } = hexToRgb(hex);
        const adj = (v) => factor >= 0
            ? Math.min(255, Math.round(v + (255 - v) * factor))
            : Math.max(0, Math.round(v * (1 + factor)));
        return `rgb(${adj(r)}, ${adj(g)}, ${adj(b)})`;
    }

    function triad(hex) {
        return {
            light: shadeHex(hex, 0.36),
            base: hex || '#64748b',
            shade: shadeHex(hex, -0.30),
            deep: shadeHex(hex, -0.50),
        };
    }

    /**
     * Contorno Exterior Selectivo 1px (#090d16) ÚNICAMENTE en píxeles transparentes del perímetro.
     */
    function applyOuterOutline(canvas, rOut = 9, gOut = 13, bOut = 22) {
        const w = canvas.width;
        const h = canvas.height;
        const ctx = canvas.getContext('2d');
        const img = ctx.getImageData(0, 0, w, h);
        const src = new Uint8ClampedArray(img.data);
        const dst = img.data;

        for (let y = 0; y < h; y++) {
            for (let x = 0; x < w; x++) {
                const idx = (y * w + x) * 4;
                if (src[idx + 3] > 20) continue;

                const up    = y > 0     ? src[((y - 1) * w + x) * 4 + 3] : 0;
                const down  = y < h - 1 ? src[((y + 1) * w + x) * 4 + 3] : 0;
                const left  = x > 0     ? src[(y * w + (x - 1)) * 4 + 3] : 0;
                const right = x < w - 1 ? src[(y * w + (x + 1)) * 4 + 3] : 0;

                if (up > 140 || down > 140 || left > 140 || right > 140) {
                    dst[idx]     = rOut;
                    dst[idx + 1] = gOut;
                    dst[idx + 2] = bOut;
                    dst[idx + 3] = 255;
                }
            }
        }
        ctx.putImageData(img, 0, 0);
        return canvas;
    }

    class RpgAssetLoader {
        constructor(manifestUrl = '/rpg/assets/manifest.json') {
            this.manifestUrl = manifestUrl;
            this.manifest = null;
            this.images = new Map();
            this.spriteSheets = new Map();
            this.spriteCache = new Map();
            this.ready = false;
        }

        async init() {
            try {
                const res = await fetch(this.manifestUrl, { cache: 'no-cache' });
                if (!res.ok) throw new Error('Manifest unavailable');
                this.manifest = await res.json();
                await this.preloadDeclaredSprites();
            } catch (e) {
                this.manifest = { basePath: '/rpg/assets', fallbackMode: 'procedural' };
            }
            // Opcional: si existen trainer_male.png / trainer_female.png con fondo #FF00FF
            await Promise.allSettled([
                this.loadChromaKeySpriteSheet('male', '/rpg/assets/sprites/trainer_male.png'),
                this.loadChromaKeySpriteSheet('female', '/rpg/assets/sprites/trainer_female.png'),
            ]);
            this.ready = true;
            return this;
        }

        async preloadDeclaredSprites() {
            const categories = ['tilesets', 'paperdoll', 'npcs', 'portraits', 'stadiums'];
            const base = (this.manifest.basePath || '/rpg/assets').replace(/\/$/, '');
            const tasks = [];
            for (const cat of categories) {
                const entries = this.manifest[cat];
                if (!entries || typeof entries !== 'object') continue;
                for (const [key, relPath] of Object.entries(entries)) {
                    if (!relPath || typeof relPath !== 'string') continue;
                    const src = relPath.startsWith('http') || relPath.startsWith('/')
                        ? relPath : `${base}/${cat}/${relPath}`;
                    tasks.push(this.loadImage(`${cat}:${key}`, src));
                }
            }
            await Promise.allSettled(tasks);
        }

        loadImage(cacheKey, src) {
            return new Promise((resolve) => {
                const img = new Image();
                img.onload = () => { this.images.set(cacheKey, img); resolve(true); };
                img.onerror = () => resolve(false);
                img.src = src;
            });
        }

        loadChromaKeySpriteSheet(key, src) {
            return new Promise((resolve) => {
                const img = new Image();
                img.crossOrigin = 'anonymous';
                img.onload = () => {
                    try {
                        const off = document.createElement('canvas');
                        off.width = img.naturalWidth || img.width;
                        off.height = img.naturalHeight || img.height;
                        const c = off.getContext('2d');
                        c.imageSmoothingEnabled = false;
                        c.drawImage(img, 0, 0);
                        const dataObj = c.getImageData(0, 0, off.width, off.height);
                        const d = dataObj.data;
                        for (let i = 0; i < d.length; i += 4) {
                            if (d[i] >= 220 && d[i + 1] <= 55 && d[i + 2] >= 220) d[i + 3] = 0;
                        }
                        c.putImageData(dataObj, 0, 0);
                        this.spriteSheets.set(key, off);
                        resolve(true);
                    } catch (e) { resolve(false); }
                };
                img.onerror = () => resolve(false);
                img.src = src;
            });
        }

        getSprite(category, key) {
            return this.images.get(`${category}:${key}`) || null;
        }

        /**
         * Motor Modular Pokémon HGSS (24x26 px lógicos en lienzo 26x28 con margen 1px para contorno #090d16).
         * Mismas proporciones exactas que el modelo HGSS, 100% personalizable por capas.
         */
        getModularHgssCanvas(cfg, dir = 'down', walkFrame = 0) {
            const wf = ((Number(walkFrame) || 0) % 4 + 4) % 4;
            const gender = cfg.gender === 'female' ? 'female' : 'male';
            const skinKey = cfg.skin || 'tone_2';
            const eyeHex = String(cfg.eye_color || '#2563eb').toLowerCase();
            const hairStyle = cfg.hairStyle || 'spiky';
            const hairHex = String(cfg.hairColor || '#1f2937').toLowerCase();
            const outfitStyle = cfg.outfitStyle || 'jacket';
            const outfitHex = String(cfg.outfitColor || '#2563eb').toLowerCase();
            const accessory = cfg.accessory || 'none';

            const key = `modhgss|${gender}|${skinKey}|${eyeHex}|${hairStyle}|${hairHex}|${outfitStyle}|${outfitHex}|${accessory}|${dir}|${wf}`;
            if (this.spriteCache.has(key)) return this.spriteCache.get(key);

            // Lienzo 26x28 (contenido 24x26 en offset +1,+1)
            const off = document.createElement('canvas');
            off.width = 26;
            off.height = 28;
            const c = off.getContext('2d');
            c.imageSmoothingEnabled = false;

            const flipX = (dir === 'left');
            const isSide = (dir === 'left' || dir === 'right');
            const isBack = (dir === 'up');

            const skin = SKIN_PALETTES[skinKey] || SKIN_PALETTES.tone_2;
            const hair = triad(hairHex);
            const outfit = triad(outfitHex);
            const pants = triad('#2c3e5e');
            const isAberration = outfitStyle === 'aberration'
                || ['#581c87', '#4c1d95', '#3b0764', '#6b21a8', '#7e22ce'].includes(outfitHex);

            // Helper pixel-perfect con espejado automático para 'left'
            const px = (gx, gy, gw, gh, fill) => {
                c.fillStyle = fill;
                const x = flipX ? (24 - gx - gw) : gx;
                c.fillRect(Math.round(x + 1), Math.round(gy + 1), Math.round(gw), Math.round(gh));
            };

            const leftStep = (wf === 1) ? -1 : 0;
            const rightStep = (wf === 3) ? -1 : 0;

            // =================================================================
            // 1. CAPA TRASERA (Cabello largo o Capa detrás del cuerpo)
            // =================================================================
            if (outfitStyle === 'pro') {
                const wave = (wf === 1 || wf === 3) ? 1 : 0;
                if (isBack) {
                    px(6, 14, 12, 10, outfit.base);
                    px(6, 23, 12, 1, '#fbbf24');
                } else if (isSide) {
                    px(6 - wave, 14, 4, 10, outfit.shade);
                    px(6 - wave, 23, 4, 1, '#fbbf24');
                } else {
                    px(5, 14, 2, 10, outfit.shade);
                    px(17, 14, 2, 10, outfit.shade);
                }
            }
            if (hairStyle === 'long_wave' && !isBack) {
                if (isSide) {
                    px(5, 8, 5, 11, hair.shade);
                    px(6, 9, 3, 9, hair.base);
                } else {
                    px(4, 9, 3, 10, hair.shade);
                    px(17, 9, 3, 10, hair.shade);
                }
            }

            // =================================================================
            // 2. PIERNAS CORTAS FIRMES Y ZAPATILLAS HGSS (y = 20..25)
            // =================================================================
            if (isSide) {
                if (wf === 1 || wf === 3) {
                    const frontL = (wf === 1);
                    const fx = frontL ? 12 : 8;
                    const bx = frontL ? 8 : 12;
                    px(bx, 20, 4, 4, pants.shade);
                    px(bx - 1, 23, 5, 2, '#1e293b');
                    px(fx, 20, 4, 4, pants.base);
                    px(fx, 23, 5, 2, '#0f172a');
                    px(fx + 1, 24, 3, 1, '#e2e8f0');
                } else {
                    px(9, 20, 6, 4, pants.base);
                    px(9, 23, 6, 2, '#1e293b');
                    px(10, 24, 5, 1, '#e2e8f0');
                }
            } else {
                // Pierna izquierda (x=7..10) y derecha (x=13..16)
                px(7, 20 + leftStep, 4, 4, pants.base);
                px(10, 20 + leftStep, 1, 4, pants.shade);
                px(7, 24 + leftStep, 4, 2, '#1e293b');
                px(7, 25 + leftStep, 4, 1, '#e2e8f0');

                px(13, 20 + rightStep, 4, 4, pants.base);
                px(13, 20 + rightStep, 1, 4, pants.shade);
                px(13, 24 + rightStep, 4, 2, '#1e293b');
                px(13, 25 + rightStep, 4, 1, '#e2e8f0');
            }

            // =================================================================
            // 3. TORSO COMPACTO Y ATUENDOS MODULARES (y = 14..20)
            // =================================================================
            if (isSide) {
                // Torso de perfil compacto (8px de ancho, x=8..15)
                px(8, 14, 8, 7, outfit.base);
                px(8, 14, 8, 2, outfit.light);
                px(8, 19, 8, 2, outfit.shade);
                if (outfitStyle === 'jacket') {
                    px(13, 14, 3, 6, '#f8fafc');
                    px(14, 15, 1, 5, '#22d3ee');
                    // Mochila atrás en perfil
                    px(6, 14, 3, 6, outfit.shade);
                } else if (outfitStyle === 'pro') {
                    px(8, 16, 8, 2, '#fbbf24');
                } else if (isAberration) {
                    px(13, 15, 2, 4, '#4ade80');
                }
                // Brazo lateral balanceándose
                const armShift = wf === 1 ? 2 : (wf === 3 ? -2 : 0);
                px(10 + armShift, 15, 3, 4, outfit.light);
                px(10 + armShift, 19, 3, 2, skin.base);
            } else {
                // Brazos laterales HGSS con guantes/manos (x=4..6 y x=17..19)
                px(4, 15 + rightStep, 3, 4, outfit.base);
                px(4, 15 + rightStep, 3, 1, outfit.light);
                px(4, 19 + rightStep, 3, 2, outfitStyle === 'jacket' ? '#334155' : skin.base);

                px(17, 15 + leftStep, 3, 4, outfit.base);
                px(17, 15 + leftStep, 3, 1, outfit.light);
                px(17, 19 + leftStep, 3, 2, outfitStyle === 'jacket' ? '#334155' : skin.base);

                // Torso central (x=7..16, 10px de ancho)
                px(7, 14, 10, 7, outfit.base);
                px(7, 14, 10, 2, outfit.light);
                px(7, 19, 10, 2, outfit.shade);

                if (isBack) {
                    if (outfitStyle === 'jacket') {
                        // Mochila clásica Pokémon en la espalda
                        px(9, 15, 6, 5, outfit.light);
                        px(9, 19, 6, 1, outfit.shade);
                    } else if (outfitStyle === 'hoodie') {
                        px(8, 14, 8, 3, outfit.light);
                    } else if (isAberration) {
                        px(11, 16, 2, 3, '#4ade80');
                    }
                } else {
                    if (outfitStyle === 'jacket') {
                        // Chaqueta abierta con camiseta blanca en V + cremallera cian
                        px(10, 14, 4, 6, '#f8fafc');
                        px(11, 15, 2, 5, '#22d3ee');
                        px(8, 14, 2, 2, '#f8fafc');
                        px(14, 14, 2, 2, '#f8fafc');
                    } else if (outfitStyle === 'hoodie') {
                        px(10, 14, 1, 3, '#f8fafc');
                        px(13, 14, 1, 3, '#f8fafc');
                        px(9, 18, 6, 2, outfit.shade);
                    } else if (outfitStyle === 'pro') {
                        px(7, 16, 10, 2, '#fbbf24');
                        px(11, 15, 2, 4, '#ffffff');
                    } else if (isAberration) {
                        px(10, 14, 4, 6, '#1e1b4b');
                        px(11, 15, 2, 3, '#4ade80');
                    } else {
                        // street
                        px(8, 16, 8, 2, '#f8fafc');
                    }
                }
            }

            // =================================================================
            // 4. CABEZA HGSS GRANDE Y REDONDEADA (y = 2..13, CERO BARBA)
            // =================================================================
            if (isBack) {
                px(5, 3, 14, 10, hair.base);
                px(7, 2, 10, 2, hair.light);
                px(6, 11, 12, 2, hair.shade);
            } else if (isSide) {
                // Cabeza de perfil redondeada
                px(6, 3, 12, 10, skin.base);
                px(7, 3, 10, 3, skin.light);
                px(8, 12, 9, 2, skin.base); // barbilla limpia sin negro
                // Ojo lateral expresivo (y=9..11)
                px(14, 9, 2, 3, '#0f172a');
                px(14, 9, 2, 1, eyeHex);
                px(14, 9, 1, 1, '#ffffff');
                if (gender === 'female') px(13, 11, 2, 1, skin.blush);
            } else {
                // Cabeza frontal HGSS (14px en mejillas, barbilla redondeada limpia)
                px(6, 3, 12, 10, skin.base);
                px(5, 6, 14, 6, skin.base);
                px(7, 3, 10, 3, skin.light);
                px(7, 12, 10, 2, skin.base); // barbilla 100% piel limpia
                px(9, 13, 6, 1, skin.shade); // sombra suave de cuello, jamás negro

                // Ojos grandes HGSS (x=7..8 y x=15..16, y=9..11)
                px(7, 9, 2, 3, '#0f172a');
                px(15, 9, 2, 3, '#0f172a');
                px(7, 10, 2, 1, eyeHex);
                px(15, 10, 2, 1, eyeHex);
                px(7, 9, 1, 1, '#ffffff');
                px(15, 9, 1, 1, '#ffffff');

                if (gender === 'female') {
                    // Pestañas exteriores + rubor suave en mejillas
                    px(6, 9, 1, 1, '#0f172a');
                    px(17, 9, 1, 1, '#0f172a');
                    px(6, 11, 2, 1, skin.blush);
                    px(16, 11, 2, 1, skin.blush);
                }
            }

            // =================================================================
            // 5. 8 PEINADOS MODULARES COMPLETAMENTE DISTINTOS (y = 0..13)
            // =================================================================
            if (hairStyle === 'cap') {
                // Gorra Pokémon HGSS con copa redondeada, símbolo blanco y visera
                const capTri = isAberration ? triad('#7e22ce') : (outfitStyle === 'pro' ? triad('#eab308') : triad(outfitHex === '#2563eb' || outfitHex === '#0284c7' ? '#ef4444' : outfitHex));
                px(5, 2, 14, 6, capTri.base);
                px(7, 1, 10, 2, capTri.light);
                px(5, 6, 14, 2, capTri.shade);
                if (!isBack) {
                    if (isSide) {
                        // Visera saliendo hacia delante + símbolo blanco lateral
                        px(14, 6, 7, 2, '#f8fafc');
                        px(14, 7, 7, 1, '#cbd5e1');
                        px(13, 3, 4, 3, '#f8fafc');
                        // Mechones de pelo saliendo por detrás de la gorra
                        px(4, 8, 6, 4, hair.base);
                        px(3, 10, 4, 2, hair.shade);
                    } else {
                        // Visera frontal blanca + emblema blanco
                        px(7, 6, 10, 2, '#f8fafc');
                        px(9, 3, 6, 3, '#f8fafc');
                        px(10, 4, 4, 2, capTri.base);
                        // Puntas de pelo laterales bajo la gorra
                        px(3, 7, 3, 4, hair.base);
                        px(18, 7, 3, 4, hair.base);
                    }
                } else {
                    px(9, 7, 6, 2, '#334155');
                    px(3, 8, 3, 3, hair.base);
                    px(18, 8, 3, 3, hair.base);
                }
            } else {
                // Base de cabello superior común (sin gorra)
                px(5, 2, 14, 5, hair.base);
                px(7, 1, 10, 2, hair.light);
                px(6, 6, 12, 2, hair.shade);

                if (!isBack) {
                    if (isSide) {
                        px(5, 5, 7, 7, hair.base);
                        px(12, 5, 5, 3, hair.base);
                    } else {
                        // Flequillo limpio sin tapar ojos
                        px(5, 6, 3, 4, hair.base);
                        px(16, 6, 3, 4, hair.base);
                        px(9, 6, 2, 2, hair.base);
                        px(13, 6, 2, 2, hair.base);
                    }
                }

                // Silueta característica de cada uno de los 7 peinados sin gorra
                if (hairStyle === 'spiky') {
                    px(4, 1, 3, 2, hair.base);
                    px(10, 0, 4, 2, hair.light);
                    px(17, 1, 3, 2, hair.base);
                    px(2, 6, 3, 3, hair.base);
                    px(19, 6, 3, 3, hair.base);
                } else if (hairStyle === 'undercut') {
                    px(7, 0, 10, 3, hair.light);
                    if (!isBack && !isSide) {
                        px(5, 7, 2, 3, skin.base);
                        px(17, 7, 2, 3, skin.base);
                    }
                } else if (hairStyle === 'bob') {
                    if (!isSide) {
                        px(3, 6, 3, 9, hair.base);
                        px(18, 6, 3, 9, hair.base);
                    } else {
                        px(4, 6, 5, 9, hair.base);
                    }
                } else if (hairStyle === 'long_wave') {
                    if (isBack) {
                        px(5, 11, 14, 9, hair.base);
                        px(7, 13, 10, 5, hair.light);
                    } else if (!isSide) {
                        px(3, 6, 3, 13, hair.base);
                        px(18, 6, 3, 13, hair.base);
                    } else {
                        px(4, 6, 6, 13, hair.base);
                    }
                } else if (hairStyle === 'ponytail') {
                    if (isBack) {
                        px(10, 5, 4, 11, hair.light);
                        px(10, 5, 4, 2, '#fbbf24');
                    } else if (isSide) {
                        px(2, 4, 4, 9, hair.base);
                        px(4, 4, 2, 2, '#fbbf24');
                    } else {
                        px(18, 3, 4, 8, hair.base);
                        px(18, 3, 2, 2, '#fbbf24');
                    }
                } else if (hairStyle === 'twintails') {
                    px(1, 5, 4, 11, hair.base);
                    px(19, 5, 4, 11, hair.base);
                    px(3, 5, 2, 2, '#f43f5e');
                    px(19, 5, 2, 2, '#f43f5e');
                }
            }

            // =================================================================
            // 6. ACCESORIOS MODULARES
            // =================================================================
            if (accessory === 'visor' && !isBack) {
                if (isSide) {
                    px(12, 8, 7, 3, '#06b6d4');
                    px(13, 9, 5, 1, '#ecfeff');
                } else {
                    px(6, 8, 12, 3, '#06b6d4');
                    px(7, 9, 10, 1, '#ecfeff');
                }
            } else if (accessory === 'scarf') {
                px(6, 13, 12, 2, '#f59e0b');
                px(7, 13, 10, 1, '#fde68a');
                if (!isBack) px(15, 15, 3, 4, '#d97706');
            } else if (accessory === 'headband') {
                px(5, 5, 14, 2, '#ef4444');
                px(7, 5, 10, 1, '#fca5a5');
                if (isBack) px(16, 6, 3, 4, '#dc2626');
            }

            // Contorno exterior inteligente de 1px (#090d16)
            applyOuterOutline(off, 9, 13, 22);

            if (this.spriteCache.size > 400) {
                const firstKey = this.spriteCache.keys().next().value;
                this.spriteCache.delete(firstKey);
            }
            this.spriteCache.set(key, off);
            return off;
        }

        /**
         * Dibuja el Entrenador Modular Pokémon HGSS (26x28 -> 52x56 px a escala 2x sobre baldosa de 48x48 px)
         * con sombra ovalada oscura bajo las zapatillas y rebote sutil en frames de paso (1 y 3).
         */
        drawChibi(ctx, config = {}, centerX = 0, footY = 0, scale = 2, opts = {}) {
            const cfg = Object.assign({
                gender: 'male',
                skin: 'tone_2',
                eye_color: '#2563eb',
                hairStyle: 'spiky',
                hairColor: '#1f2937',
                outfitStyle: 'jacket',
                outfitColor: '#2563eb',
                accessory: 'none',
            }, config || {});

            const dir = opts.dir || 'down';
            const wf = ((Number(opts.walkFrame) || 0) % 4 + 4) % 4;
            const intScale = Math.max(1, Math.round(scale));
            const stepLift = (wf === 1 || wf === 3) ? -Math.max(1, Math.floor(intScale / 2)) : 0;

            ctx.save();
            ctx.imageSmoothingEnabled = false;

            // Sombra ovalada oscura bajo los pies
            ctx.fillStyle = 'rgba(2, 6, 23, 0.50)';
            ctx.beginPath();
            ctx.ellipse(
                Math.round(centerX),
                Math.round(footY - 2),
                Math.round(13 * (intScale / 2)),
                Math.round(4.5 * (intScale / 2)),
                0, 0, Math.PI * 2
            );
            ctx.fill();

            // Si el usuario subió un sprite sheet PNG personalizado (trainer_male/female.png con Chroma-Key)
            const genderKey = cfg.gender === 'female' ? 'female' : 'male';
            const customSheet = opts.useSpriteSheet !== false ? this.spriteSheets?.get(genderKey) : null;
            if (customSheet && customSheet.width >= 64 && customSheet.height >= 64) {
                const fw = Math.floor(customSheet.width / 4);
                const fh = Math.floor(customSheet.height / 4);
                const rowByDir = { down: 0, left: 1, right: 2, up: 3 };
                const row = rowByDir[dir] ?? 0;
                const dstW = 24 * intScale;
                const dstH = 26 * intScale;
                ctx.drawImage(customSheet, (wf % 4) * fw, row * fh, fw, fh, Math.round(centerX - dstW / 2), Math.round(footY - dstH + stepLift), dstW, dstH);
            } else {
                const sprite = this.getModularHgssCanvas(cfg, dir, wf);
                const w = sprite.width * intScale;
                const h = sprite.height * intScale;
                ctx.drawImage(sprite, Math.round(centerX - w / 2), Math.round(footY - h + (2 * intScale) + stepLift), w, h);
            }
            ctx.restore();
        }

        drawPaperDoll(ctx, config = {}, x = 0, y = 0, scale = 4, opts = {}) {
            const boxW = 24 * scale;
            const boxH = 32 * scale;
            const centerX = Math.round(x + boxW / 2);
            const footY = Math.round(y + boxH - Math.max(2, scale));
            this.drawChibi(ctx, config, centerX, footY, Math.max(1, Math.round(scale)), opts);
        }

        /**
         * Retrato Pixel-Art Nativo 32x32 (escalado entero 2x/3x sin blur, contorno 1px #090d16)
         * 100% acorde con la estética Pokémon HGSS/DS del Overworld.
         * Usado en Diálogos (96x96), Pre-Duelo (64x64) y Pantallas VS.
         */
        drawTrainerSprite64(ctx, config = {}, opts = {}) {
            const w = ctx.canvas?.width || 64;
            const h = ctx.canvas?.height || 64;
            const cfg = Object.assign({
                gender: 'male',
                skin: 'tone_2',
                eye_color: '#2563eb',
                hairStyle: 'spiky',
                hairColor: '#1f2937',
                outfitStyle: 'jacket',
                outfitColor: '#2563eb',
                accessory: 'none',
                launcher_skin: 'standard',
            }, config || {});

            const alignment = opts.alignment || 'ally';
            const expression = opts.expression || 'neutral';
            const blink = Boolean(opts.blink);
            const mouthOpen = Boolean(opts.mouthOpen);
            const dramatic = Boolean(opts.dramatic);
            const facingLeft = Boolean(opts.facingLeft);

            const skin = SKIN_PALETTES[cfg.skin] || SKIN_PALETTES.tone_2;
            const hair = triad(cfg.hairColor || '#1f2937');
            const outfit = triad(cfg.outfitColor || '#2563eb');
            const isAberration = cfg.outfitStyle === 'aberration'
                || ['#581c87', '#4c1d95', '#3b0764', '#6b21a8', '#7e22ce'].includes(String(cfg.outfitColor || '').toLowerCase());
            const irisColor = expression === 'corrupt' ? '#a855f7' : (cfg.eye_color || '#2563eb');

            const palettes = {
                ally:       { bg1: '#1e293b', bg2: '#0f172a', stripe: '#334155', rim: '#fbbf24' },
                aberration: { bg1: '#3b0764', bg2: '#140624', stripe: '#581c87', rim: '#c084fc' },
                rival:      { bg1: '#0c4a6e', bg2: '#082032', stripe: '#0369a1', rim: '#38bdf8' },
                mystery:    { bg1: '#1e1b4b', bg2: '#070617', stripe: '#312e81', rim: '#a855f7' },
            };
            const pal = palettes[alignment] || palettes.ally;

            // 1. Lienzo offscreen 32x32 pixel-art nativo
            const off = document.createElement('canvas');
            off.width = 32;
            off.height = 32;
            const c = off.getContext('2d');
            c.imageSmoothingEnabled = false;

            const px = (gx, gy, gw, gh, fill) => {
                c.fillStyle = fill;
                const x = facingLeft ? (32 - gx - gw) : gx;
                c.fillRect(Math.round(x), Math.round(gy), Math.round(gw), Math.round(gh));
            };

            if (alignment === 'mystery') {
                px(9, 6, 14, 14, '#090714');
                px(5, 20, 22, 12, '#090714');
                px(11, 13, 3, 2, '#e879f9');
                px(18, 13, 3, 2, '#e879f9');
                px(12, 13, 1, 1, '#ffffff');
                px(19, 13, 1, 1, '#ffffff');
            } else {
                // Capa trasera de cabello largo
                if (['bob', 'long_wave', 'twintails'].includes(cfg.hairStyle)) {
                    const hLen = cfg.hairStyle === 'long_wave' ? 18 : 12;
                    px(6, 10, 20, hLen, hair.shade);
                }

                // 2. Hombros y torso pixel-art (y = 22..31)
                px(5, 23, 22, 9, outfit.base);
                px(7, 22, 18, 2, outfit.light);
                px(5, 29, 22, 3, outfit.shade);

                if (cfg.outfitStyle === 'jacket') {
                    px(12, 22, 8, 10, '#f8fafc');
                    px(15, 24, 2, 8, '#22d3ee');
                    px(10, 22, 2, 3, '#f8fafc');
                    px(20, 22, 2, 3, '#f8fafc');
                } else if (cfg.outfitStyle === 'hoodie') {
                    px(13, 22, 1, 5, '#f8fafc');
                    px(18, 22, 1, 5, '#f8fafc');
                } else if (cfg.outfitStyle === 'pro') {
                    px(5, 23, 4, 2, '#fbbf24');
                    px(23, 23, 4, 2, '#fbbf24');
                    px(9, 26, 14, 2, '#fbbf24');
                    px(15, 25, 2, 4, '#ffffff');
                } else if (isAberration) {
                    px(12, 22, 8, 10, '#1e1b4b');
                    px(15, 24, 2, 6, '#4ade80');
                } else {
                    px(10, 26, 12, 2, '#f8fafc');
                }

                // 3. Cuello y rostro limpio Pokémon DS (y = 8..22, cero línea negra en barbilla)
                px(13, 20, 6, 3, skin.shade);
                px(9, 9, 14, 11, skin.base);
                px(10, 8, 12, 3, skin.light);
                px(10, 19, 12, 2, skin.base); // barbilla limpia
                px(12, 20, 8, 1, skin.shade); // sombra suave bajo barbilla

                // Rubor suave en chica
                if (cfg.gender === 'female') {
                    px(9, 17, 2, 1, skin.blush);
                    px(21, 17, 2, 1, skin.blush);
                }

                // 4. Ojos pixel-art Pokémon DS (3x4 px en x=11..13 y x=18..20, y=13..16)
                if (blink) {
                    px(11, 15, 3, 1, '#090d16');
                    px(18, 15, 3, 1, '#090d16');
                } else {
                    // Esclerótica + iris elegido + pupila + brillo blanco
                    px(11, 13, 3, 4, '#ffffff');
                    px(18, 13, 3, 4, '#ffffff');
                    px(12, 14, 2, 3, irisColor);
                    px(18, 14, 2, 3, irisColor);
                    px(12, 15, 2, 1, '#090d16');
                    px(18, 15, 2, 1, '#090d16');
                    px(11, 13, 3, 1, '#090d16'); // pestaña superior
                    px(18, 13, 3, 1, '#090d16');
                    px(11, 14, 1, 1, '#ffffff'); // brillo ocular
                    px(18, 14, 1, 1, '#ffffff');
                    if (cfg.gender === 'female') {
                        px(10, 13, 1, 1, '#090d16');
                        px(21, 13, 1, 1, '#090d16');
                    }
                }

                // Cejas expresivas
                if (expression === 'angry' || expression === 'corrupt') {
                    px(11, 11, 2, 1, hair.deep); px(13, 12, 1, 1, hair.deep);
                    px(19, 11, 2, 1, hair.deep); px(18, 12, 1, 1, hair.deep);
                } else if (expression === 'shock') {
                    px(11, 10, 3, 1, hair.deep);
                    px(18, 10, 3, 1, hair.deep);
                } else {
                    px(11, 11, 3, 1, hair.deep);
                    px(18, 11, 3, 1, hair.deep);
                }

                // Boca pixel-art limpia (sincronizada con texto máquina de escribir)
                if (mouthOpen) {
                    px(15, 18, 2, 2, '#9f1239');
                    px(15, 19, 2, 1, '#fda4af');
                } else if (expression === 'happy') {
                    px(14, 18, 4, 1, skin.shade);
                    px(13, 17, 1, 1, skin.shade);
                    px(18, 17, 1, 1, skin.shade);
                } else {
                    px(14, 18, 4, 1, skin.shade);
                }

                // 5. Peinado / Gorra HGSS (8 estilos exactos)
                if (cfg.hairStyle === 'cap') {
                    const capTri = isAberration ? triad('#7e22ce') : (cfg.outfitStyle === 'pro' ? triad('#eab308') : triad(cfg.outfitColor === '#2563eb' || cfg.outfitColor === '#0284c7' ? '#ef4444' : cfg.outfitColor));
                    px(8, 3, 16, 6, capTri.base);
                    px(10, 2, 12, 2, capTri.light);
                    px(13, 4, 6, 3, '#f8fafc');
                    px(14, 5, 4, 2, capTri.base);
                    px(7, 8, 18, 2, '#f8fafc');
                    px(7, 9, 18, 1, '#cbd5e1');
                    // Mechones laterales bajo la gorra
                    px(7, 10, 2, 5, hair.base);
                    px(23, 10, 2, 5, hair.base);
                } else {
                    px(8, 4, 16, 5, hair.base);
                    px(10, 3, 12, 2, hair.light);
                    // Flequillo pixel-art limpio
                    px(8, 9, 3, 5, hair.base);
                    px(21, 9, 3, 5, hair.base);
                    px(12, 8, 2, 2, hair.base);
                    px(18, 8, 2, 2, hair.base);
                    px(15, 8, 2, 3, hair.base);

                    if (cfg.hairStyle === 'spiky') {
                        px(7, 2, 3, 2, hair.base);
                        px(14, 1, 4, 3, hair.light);
                        px(22, 2, 3, 2, hair.base);
                        px(6, 8, 2, 4, hair.base);
                        px(24, 8, 2, 4, hair.base);
                    } else if (cfg.hairStyle === 'undercut') {
                        px(10, 2, 12, 3, hair.light);
                    } else if (cfg.hairStyle === 'bob') {
                        px(6, 9, 3, 11, hair.base);
                        px(23, 9, 3, 11, hair.base);
                    } else if (cfg.hairStyle === 'long_wave') {
                        px(6, 9, 3, 17, hair.base);
                        px(23, 9, 3, 17, hair.base);
                    } else if (cfg.hairStyle === 'ponytail') {
                        px(24, 6, 4, 11, hair.base);
                        px(24, 6, 2, 2, '#fbbf24');
                    } else if (cfg.hairStyle === 'twintails') {
                        px(4, 7, 4, 14, hair.base);
                        px(24, 7, 4, 14, hair.base);
                        px(6, 7, 2, 2, '#f43f5e');
                        px(24, 7, 2, 2, '#f43f5e');
                    }
                }

                // 6. Accesorios pixel-art
                if (cfg.accessory === 'visor') {
                    px(9, 13, 14, 4, '#06b6d4');
                    px(10, 14, 12, 1, '#ecfeff');
                } else if (cfg.accessory === 'scarf') {
                    px(9, 21, 14, 3, '#f59e0b');
                    px(10, 21, 12, 1, '#fde68a');
                    px(20, 24, 3, 5, '#d97706');
                } else if (cfg.accessory === 'headband') {
                    px(8, 7, 16, 2, '#ef4444');
                    px(10, 7, 12, 1, '#fca5a5');
                }

                // Rim-light pixel-art sutil en el borde derecho
                px(23, 10, 1, 8, pal.rim);
            }

            // Contorno exterior nítido 1px (#090d16)
            applyOuterOutline(off, 9, 13, 22);

            // 7. Composición final en el canvas destino (sin blur)
            ctx.save();
            ctx.imageSmoothingEnabled = false;
            ctx.clearRect(0, 0, w, h);

            // Fondo Pokémon DS por bandas discretas
            ctx.fillStyle = pal.bg2;
            ctx.fillRect(0, 0, w, h);
            ctx.fillStyle = pal.bg1;
            ctx.fillRect(0, 0, w, Math.round(h * 0.62));
            ctx.fillStyle = pal.stripe;
            ctx.globalAlpha = 0.28;
            ctx.fillRect(0, Math.round(h * 0.54), w, Math.max(2, Math.round(h * 0.08)));
            ctx.fillRect(0, Math.round(h * 0.68), w, Math.max(2, Math.round(h * 0.05)));
            ctx.globalAlpha = 1;

            // Dibujar busto 32x32 escalado limpio (con ligero rebote de 1px al hablar)
            const talkBob = mouthOpen ? -2 : 0;
            ctx.drawImage(off, 0, talkBob, w, h);

            // Marco pixel-art nítido por facción
            ctx.strokeStyle = pal.rim;
            ctx.lineWidth = 2;
            ctx.strokeRect(1, 1, w - 2, h - 2);
            ctx.restore();
        }

        drawPortrait96(ctx, config = {}, opts = {}) {
            return this.drawTrainerSprite64(ctx, config, opts);
        }
    }

    global.RpgAssetLoader = RpgAssetLoader;
})(window);
