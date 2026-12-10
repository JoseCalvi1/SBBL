/**
 * SBBL RPG — Sistema de Assets Híbrido (PNG vía manifest.json + Respaldo Procedural 16-bit)
 */
(function (global) {
    'use strict';

    const SKIN_PALETTES = {
        tone_1: { base: '#fde2c4', shade: '#e0b892' },
        tone_2: { base: '#f2c29b', shade: '#d1986e' },
        tone_3: { base: '#d99a6c', shade: '#b57449' },
        tone_4: { base: '#a5673f', shade: '#7d4929' },
        tone_5: { base: '#6e3f24', shade: '#4d2a16' },
    };

    class RpgAssetLoader {
        constructor(manifestUrl = '/rpg/assets/manifest.json') {
            this.manifestUrl = manifestUrl;
            this.manifest = null;
            this.images = new Map();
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
                    const cacheKey = `${cat}:${key}`;
                    const src = relPath.startsWith('http') || relPath.startsWith('/')
                        ? relPath
                        : `${base}/${cat}/${relPath}`;

                    tasks.push(this.loadImage(cacheKey, src));
                }
            }

            await Promise.allSettled(tasks);
        }

        loadImage(cacheKey, src) {
            return new Promise((resolve) => {
                const img = new Image();
                img.onload = () => {
                    this.images.set(cacheKey, img);
                    resolve(true);
                };
                img.onerror = () => {
                    // Respaldo automático a procedural sin romper la ejecución
                    resolve(false);
                };
                img.src = src;
            });
        }

        getSprite(category, key) {
            return this.images.get(`${category}:${key}`) || null;
        }

        /**
         * Dibuja un Blader Paper Doll modular en Canvas 16-bit (grid lógico 24x32).
         * Soporta orientación (dir: down|up|left|right) y animación de pasos (walkFrame: 0|1|2).
         */
        drawPaperDoll(ctx, config = {}, x = 0, y = 0, scale = 4, opts = {}) {
            const cfg = Object.assign({
                skin: 'tone_2',
                hairStyle: 'spiky',
                hairColor: '#1f2937',
                outfitStyle: 'street',
                outfitColor: '#ef4444',
                accessory: 'none',
            }, config || {});

            const dir = opts.dir || 'down';
            const walkFrame = opts.walkFrame || 0; // 0 = quieto, 1 = paso izq, 2 = paso der
            const bobY = walkFrame > 0 ? -1 : 0;
            const leftLegDy = walkFrame === 1 ? -1 : (walkFrame === 2 ? 1 : 0);
            const rightLegDy = walkFrame === 2 ? -1 : (walkFrame === 1 ? 1 : 0);
            const eyeShiftX = dir === 'left' ? -1 : (dir === 'right' ? 1 : 0);

            ctx.save();
            ctx.imageSmoothingEnabled = false;
            ctx.translate(Math.floor(x), Math.floor(y));

            const px = (gx, gy, gw, gh, color) => {
                ctx.fillStyle = color;
                ctx.fillRect(gx * scale, (gy + bobY) * scale, gw * scale, gh * scale);
            };

            const skin = SKIN_PALETTES[cfg.skin] || SKIN_PALETTES.tone_2;
            const hair = cfg.hairColor || '#1f2937';
            const outfit = cfg.outfitColor || '#ef4444';

            // Sombra suelo (fija sin bob)
            ctx.fillStyle = 'rgba(0,0,0,0.45)';
            ctx.fillRect(5 * scale, 29 * scale, 14 * scale, 2 * scale);

            // 1. Cuerpo base (PNG o Procedural)
            const bodySprite = this.getSprite('paperdoll', 'base_body');
            if (bodySprite) {
                ctx.drawImage(bodySprite, 0, bobY * scale, 24 * scale, 32 * scale);
            } else {
                // Piernas y botas con animación de paso
                px(8, 22 + leftLegDy, 3, 6, '#1e293b');
                px(13, 22 + rightLegDy, 3, 6, '#1e293b');
                px(7, 27 + leftLegDy, 4, 3, '#0f172a');
                px(13, 27 + rightLegDy, 4, 3, '#0f172a');
                px(7, 29 + leftLegDy, 4, 1, '#94a3b8');
                px(13, 29 + rightLegDy, 4, 1, '#94a3b8');

                // Cuello y brazos con braceo ligero
                px(10, 14, 4, 2, skin.shade);
                px(5, 16 + rightLegDy, 2, 6, skin.base);
                px(17, 16 + leftLegDy, 2, 6, skin.base);

                // Cabeza
                px(7, 5, 10, 9, skin.base);
                px(7, 13, 10, 1, skin.shade);
                if (dir !== 'up') {
                    px(9 + eyeShiftX, 9, 2, 2, '#0f172a');
                    px(13 + eyeShiftX, 9, 2, 2, '#0f172a');
                    px(9 + eyeShiftX, 9, 1, 1, '#ffffff');
                    px(13 + eyeShiftX, 9, 1, 1, '#ffffff');
                } else {
                    // Espalda de la cabeza cubierta de pelo
                    px(7, 6, 10, 7, hair);
                }
            }

            // 2. Outfit
            const outfitSprite = this.getSprite('paperdoll', `outfit_${cfg.outfitStyle}`);
            if (outfitSprite) {
                ctx.drawImage(outfitSprite, 0, 0, 24 * scale, 32 * scale);
            } else {
                // Torso principal
                px(7, 15, 10, 8, outfit);
                if (cfg.outfitStyle === 'jacket') {
                    px(10, 15, 4, 8, '#0f172a');
                    px(11, 16, 2, 6, '#f8fafc');
                    px(6, 15, 2, 6, outfit);
                    px(16, 15, 2, 6, outfit);
                } else if (cfg.outfitStyle === 'hoodie') {
                    px(6, 15, 12, 7, outfit);
                    px(9, 18, 6, 3, 'rgba(0,0,0,0.25)');
                    px(10, 15, 1, 3, '#f8fafc');
                    px(13, 15, 1, 3, '#f8fafc');
                } else if (cfg.outfitStyle === 'pro') {
                    px(7, 15, 10, 8, outfit);
                    px(7, 17, 10, 2, '#f59e0b');
                    px(11, 16, 2, 4, '#ffffff');
                } else {
                    // street
                    px(8, 17, 8, 2, '#f8fafc');
                }
                // Cinturón + lanzador Bey en cadera
                px(7, 22, 10, 1, '#0f172a');
                px(16, 21, 3, 3, '#06b6d4');
                px(17, 22, 1, 1, '#f8fafc');
            }

            // 3. Cabello
            const hairSprite = this.getSprite('paperdoll', `hair_${cfg.hairStyle}`);
            if (hairSprite) {
                ctx.drawImage(hairSprite, 0, 0, 24 * scale, 32 * scale);
            } else {
                if (cfg.hairStyle === 'spiky') {
                    px(6, 3, 12, 4, hair);
                    px(7, 2, 3, 2, hair);
                    px(11, 1, 3, 3, hair);
                    px(15, 2, 2, 2, hair);
                    px(6, 6, 2, 4, hair);
                    px(16, 6, 2, 4, hair);
                } else if (cfg.hairStyle === 'bob') {
                    px(6, 3, 12, 4, hair);
                    px(5, 5, 2, 8, hair);
                    px(17, 5, 2, 8, hair);
                } else if (cfg.hairStyle === 'ponytail') {
                    px(6, 3, 12, 4, hair);
                    px(6, 6, 2, 3, hair);
                    px(16, 6, 2, 3, hair);
                    px(17, 4, 3, 2, hair);
                    px(18, 6, 2, 6, hair);
                } else if (cfg.hairStyle === 'cap') {
                    px(6, 3, 12, 4, outfit);
                    px(5, 6, 15, 2, '#0f172a');
                    px(10, 4, 4, 2, '#f59e0b');
                } else {
                    px(7, 3, 10, 3, hair);
                }
            }

            // 4. Accesorio
            if (cfg.accessory && cfg.accessory !== 'none') {
                const accSprite = this.getSprite('paperdoll', `acc_${cfg.accessory}`);
                if (accSprite) {
                    ctx.drawImage(accSprite, 0, 0, 24 * scale, 32 * scale);
                } else if (cfg.accessory === 'visor') {
                    px(8, 8, 8, 3, '#06b6d4');
                    px(9, 9, 6, 1, '#cffafe');
                } else if (cfg.accessory === 'scarf') {
                    px(7, 14, 10, 2, '#f59e0b');
                    px(14, 16, 3, 4, '#d97706');
                } else if (cfg.accessory === 'headband') {
                    px(7, 6, 10, 2, '#ef4444');
                    px(17, 6, 2, 3, '#ef4444');
                }
            }

            ctx.restore();
        }
    }

    global.RpgAssetLoader = RpgAssetLoader;
})(window);
