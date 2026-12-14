/**
 * SBBL RPG — Motor HD-2D de Alta Densidad
 * 1. Offscreen Tile Atlas Cache (32x32 pixel-art pre-renderizado)
 * 2. Arquitectura, Props y Landmarks por Localización (con Y-Sorting)
 * 3. CineDirector: CineCamera (zoom 1.0x–1.35x), Coreografía, Emotes y 5 Dioramas Pixel Art (320x180, 3 planos)
 */
(function (global) {
    'use strict';

    // =========================================================================
    // 1. OFFSCREEN TILE CACHE (32x32 PIXEL ART PRE-RENDERIZADO)
    // =========================================================================
    const TileCache = {
        tiles: new Map(),
        ready: false,

        makeCanvas(size = 32) {
            const c = document.createElement('canvas');
            c.width = size;
            c.height = size;
            const ctx = c.getContext('2d');
            ctx.imageSmoothingEnabled = false;
            return { c, ctx };
        },

        init() {
            if (this.ready) return;
            this.buildAlbero();
            this.buildPlazaCobble();
            this.buildParkGrass();
            this.buildWoodFloor();
            this.buildHallTile();
            this.buildCarpetRed();
            this.buildCorruptGround(0);
            this.buildCorruptGround(1);
            this.buildWater(0);
            this.buildWater(1);
            this.buildWater(2);
            this.ready = true;
        },

        buildAlbero() {
            // Albero cálido mediterráneo (bajo contraste, luminoso y natural, cero rejilla)
            for (let v = 0; v < 2; v++) {
                const { c, ctx } = this.makeCanvas(32);
                ctx.fillStyle = v === 0 ? '#dfb671' : '#dab06a';
                ctx.fillRect(0, 0, 32, 32);
                const dots = [
                    [5, 7, '#edd096'], [15, 11, '#cca058'], [24, 6, '#f0d6a0'], [26, 19, '#c99b52'],
                    [9, 23, '#e8c78a'], [20, 26, '#c79950'], [4, 27, '#edd096'], [17, 15, '#e8c78a'],
                ];
                dots.forEach(([x, y, col], i) => {
                    ctx.fillStyle = col;
                    ctx.fillRect((x + v * 6) % 28 + 2, (y + v * 4) % 26 + 3, (i % 4 === 0) ? 2 : 1, 1);
                });
                this.tiles.set(`albero_${v}`, c);
            }
        },

        buildPlazaCobble() {
            // Piedra clara andaluza de bajo contraste (limpia y acogedora, estilo Pokémon HGSS)
            for (let v = 0; v < 2; v++) {
                const { c, ctx } = this.makeCanvas(32);
                ctx.fillStyle = v === 0 ? '#78879a' : '#748396';
                ctx.fillRect(0, 0, 32, 32);
                // Sutil relieve de losas grandes sin líneas negras duras
                ctx.fillStyle = 'rgba(255, 255, 255, 0.08)';
                ctx.fillRect(1, 1, 14, 1);
                ctx.fillRect(17, 17, 14, 1);
                ctx.fillStyle = 'rgba(15, 23, 42, 0.07)';
                ctx.fillRect(0, 15, 32, 1);
                ctx.fillRect(15, 0, 1, 32);
                if (v === 1) {
                    ctx.fillStyle = 'rgba(254, 243, 199, 0.14)';
                    ctx.fillRect(14, 14, 4, 4);
                }
                this.tiles.set(`plaza_${v}`, c);
            }
        },

        buildParkGrass() {
            // Césped de parque fresco y luminoso sin saturar (estilo HGSS)
            for (let v = 0; v < 2; v++) {
                const { c, ctx } = this.makeCanvas(32);
                ctx.fillStyle = v === 0 ? '#3e8c57' : '#3a8652';
                ctx.fillRect(0, 0, 32, 32);
                const blades = [
                    [4, 6, '#327446'], [11, 13, '#4fa368'], [21, 5, '#5bb575'], [26, 17, '#327446'],
                    [7, 24, '#4fa368'], [18, 25, '#327446'], [14, 19, '#5bb575'], [25, 27, '#4fa368'],
                ];
                blades.forEach(([x, y, col]) => {
                    ctx.fillStyle = col;
                    ctx.fillRect((x + v * 5) % 28 + 1, (y + v * 3) % 27 + 1, 1, 2);
                });
                if (v === 1) {
                    ctx.fillStyle = '#fef08a';
                    ctx.fillRect(8, 9, 2, 2);
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(22, 21, 2, 2);
                }
                this.tiles.set(`park_${v}`, c);
            }
        },

        buildWoodFloor() {
            const { c, ctx } = this.makeCanvas(32);
            ctx.fillStyle = '#452616';
            ctx.fillRect(0, 0, 32, 32);
            for (let row = 0; row < 4; row++) {
                const y = row * 8;
                ctx.fillStyle = row % 2 === 0 ? '#54301d' : '#4a2918';
                ctx.fillRect(0, y + 1, 32, 6);
                ctx.fillStyle = '#2b160c';
                ctx.fillRect(0, y, 32, 1);
                // Clavos y junta vertical
                const jx = (row * 11 + 6) % 28;
                ctx.fillRect(jx, y, 1, 8);
                ctx.fillStyle = '#94a3b8';
                ctx.fillRect(jx + 2, y + 3, 1, 1);
            }
            this.tiles.set('wood_0', c);
        },

        buildHallTile() {
            const { c, ctx } = this.makeCanvas(32);
            ctx.fillStyle = '#172033';
            ctx.fillRect(0, 0, 32, 32);
            ctx.fillStyle = '#1f2b42';
            ctx.fillRect(1, 1, 30, 30);
            ctx.fillStyle = 'rgba(251, 191, 36, 0.14)';
            ctx.fillRect(2, 2, 28, 1);
            ctx.fillRect(2, 2, 1, 28);
            this.tiles.set('hall_0', c);
        },

        buildCarpetRed() {
            const { c, ctx } = this.makeCanvas(32);
            ctx.fillStyle = '#7f1d1d';
            ctx.fillRect(0, 0, 32, 32);
            ctx.fillStyle = '#b91c1c';
            ctx.fillRect(4, 0, 24, 32);
            ctx.fillStyle = '#dc2626';
            ctx.fillRect(8, 0, 16, 32);
            ctx.fillStyle = '#fbbf24';
            ctx.fillRect(2, 0, 2, 32);
            ctx.fillRect(28, 0, 2, 32);
            ctx.fillStyle = '#fde68a';
            ctx.fillRect(15, 6, 2, 4);
            ctx.fillRect(15, 22, 2, 4);
            this.tiles.set('carpet_0', c);
        },

        buildCorruptGround(frame) {
            const { c, ctx } = this.makeCanvas(32);
            ctx.fillStyle = '#181126';
            ctx.fillRect(0, 0, 32, 32);
            ctx.fillStyle = '#221736';
            ctx.fillRect(1, 1, 30, 30);
            // Grietas púrpuras brillantes
            ctx.fillStyle = frame === 0 ? '#a855f7' : '#e879f9';
            ctx.fillRect(4, 8, 6, 1);
            ctx.fillRect(9, 9, 4, 1);
            ctx.fillRect(12, 10, 2, 6);
            ctx.fillRect(14, 15, 8, 1);
            ctx.fillRect(21, 16, 5, 1);
            if (frame === 1) {
                ctx.fillStyle = '#34d399';
                ctx.fillRect(12, 12, 2, 2);
                ctx.fillRect(20, 15, 2, 1);
            }
            this.tiles.set(`corrupt_${frame}`, c);
        },

        buildWater(frame) {
            // Agua cristalina continua (el brocal exterior lo dibuja el autotiler)
            const { c, ctx } = this.makeCanvas(32);
            ctx.fillStyle = '#2596c9';
            ctx.fillRect(0, 0, 32, 32);
            const shift = frame * 5;
            ctx.fillStyle = '#53b8e8';
            ctx.fillRect((4 + shift) % 24, 9, 8, 2);
            ctx.fillRect((16 - shift + 24) % 24, 21, 9, 2);
            ctx.fillStyle = 'rgba(224, 242, 254, 0.72)';
            ctx.fillRect((6 + shift) % 24, 9, 3, 1);
            ctx.fillRect((18 - shift + 24) % 24, 21, 4, 1);
            this.tiles.set(`water_${frame}`, c);
        },

        getGroundTile(theme, ch, gx, gy, tick) {
            if (!this.ready) this.init();
            const v = (gx + gy) % 2;
            if (ch === ',') return this.tiles.get(`albero_${v}`);
            if (ch === 'c') return this.tiles.get('carpet_0');
            if (ch === 'W') {
                const wf = Math.floor((tick / 14) + gx + gy) % 3;
                return this.tiles.get(`water_${wf}`);
            }
            if (theme === 'park') return this.tiles.get(`park_${v}`);
            if (theme === 'bodegon' || theme === 'workshop') return this.tiles.get('wood_0');
            if (theme === 'hall' || theme === 'stadium') return this.tiles.get('hall_0');
            if (theme === 'frontier') {
                const cf = ((Math.floor(tick / 24) + gx + gy) % 2);
                return this.tiles.get(`corrupt_${cf}`);
            }
            return this.tiles.get(`plaza_${v}`);
        },
    };

    // =========================================================================
    // 2. LANDMARKS Y PROPS ARQUITECTÓNICOS POR LOCALIZACIÓN (CON Y-SORTING)
    // =========================================================================
    const LocationLandmarks = {
        /**
         * Dibuja elementos de fondo (cielo lejano, pavimento mojado, guirnaldas superiores)
         * y devuelve props con { footY, draw(ctx) } para insertarlos en la cola Y-Sorted.
         */
        drawBackdrop(ctx, map, TILE_SIZE, COLS, ROWS, tick) {
            const mapId = String(map.id || '');
            const worldW = COLS * TILE_SIZE;
            ctx.save();
            ctx.imageSmoothingEnabled = false;

            // Granada: Silueta de Sierra Nevada nevada en el horizonte superior
            if (mapId === 'granada_mirador') {
                ctx.fillStyle = '#1e293b';
                ctx.fillRect(0, 0, worldW, 24);
                const peaks = [[40, 22, 60], [130, 18, 80], [230, 20, 70], [310, 16, 65]];
                peaks.forEach(([px, py, pw]) => {
                    ctx.fillStyle = '#475569';
                    ctx.beginPath();
                    ctx.moveTo(px - pw / 2, 24);
                    ctx.lineTo(px, py - 14);
                    ctx.lineTo(px + pw / 2, 24);
                    ctx.fill();
                    // Cumbre nevada
                    ctx.fillStyle = '#e2e8f0';
                    ctx.beginPath();
                    ctx.moveTo(px - pw * 0.18, py - 2);
                    ctx.lineTo(px, py - 14);
                    ctx.lineTo(px + pw * 0.18, py - 2);
                    ctx.fill();
                });
            }

            // Barcelona: Reflejos neón sutiles en pavimento mojado
            if (mapId === 'barcelona_pabellon') {
                const shimmer = Math.sin(tick * 0.08) * 0.05;
                ctx.fillStyle = `rgba(56, 189, 248, ${(0.08 + shimmer).toFixed(2)})`;
                ctx.fillRect(48, 96, 80, 18);
                ctx.fillStyle = `rgba(192, 132, 252, ${(0.08 - shimmer).toFixed(2)})`;
                ctx.fillRect(210, 118, 90, 20);
            }

            ctx.restore();
        },

        collectYProps(map, TILE_SIZE, COLS, ROWS, tick) {
            const props = [];
            const mapId = String(map.id || '');

            const addLamp = (tx, ty) => {
                const px = Math.round(tx * TILE_SIZE);
                const py = Math.round(ty * TILE_SIZE);
                props.push({
                    footY: py + TILE_SIZE,
                    draw: (ctx) => {
                        ctx.save();
                        ctx.imageSmoothingEnabled = false;
                        // Sombra proyectada en ángulo
                        ctx.fillStyle = 'rgba(2,6,23,0.44)';
                        ctx.beginPath();
                        ctx.ellipse(px + 28, py + 42, 14, 5, 0, 0, Math.PI * 2);
                        ctx.fill();
                        // Poste hierro forjado alto (2 tiles de altura para oclusión Y-Sorting)
                        ctx.fillStyle = '#090d16';
                        ctx.fillRect(px + 20, py - 24, 8, 66);
                        ctx.fillStyle = '#334155';
                        ctx.fillRect(px + 22, py - 22, 4, 62);
                        ctx.fillStyle = '#475569';
                        ctx.fillRect(px + 16, py + 36, 16, 6);
                        // Farol cálido
                        ctx.fillStyle = '#090d16';
                        ctx.fillRect(px + 14, py - 38, 20, 16);
                        ctx.fillStyle = '#fbbf24';
                        ctx.fillRect(px + 16, py - 36, 16, 12);
                        ctx.fillStyle = '#fef9c3';
                        ctx.fillRect(px + 19, py - 33, 10, 6);
                        ctx.restore();
                    },
                });
            };

            // JEREZ: Plaza del Arenal — Edificios compuestos 2.5D reales, fuente alineada en el centro, farolas en esquinas limpias
            if (mapId === 'jerez_plaza') {
                // 1. EDIFICIO COMPUESTO OESTE: El Bodegón del Giro (tiles x=3..6, y=2..3)
                props.push({
                    footY: 4 * TILE_SIZE - 4,
                    draw: (ctx) => {
                        const bx = 3 * TILE_SIZE;
                        const by = 2 * TILE_SIZE;
                        const bw = 4 * TILE_SIZE; // 192px
                        const bh = 2 * TILE_SIZE; // 96px
                        ctx.save();
                        ctx.imageSmoothingEnabled = false;
                        // Sombra proyectada unificada del edificio
                        ctx.fillStyle = 'rgba(15, 23, 42, 0.32)';
                        ctx.fillRect(bx + 8, by + bh - 4, bw, 12);
                        // Tejado inclinado continuo terracota (sobresale 18px arriba para volumen 2.5D)
                        ctx.fillStyle = '#5c210e';
                        ctx.fillRect(bx - 4, by - 18, bw + 8, 44);
                        ctx.fillStyle = '#b44318';
                        ctx.fillRect(bx - 2, by - 16, bw + 4, 38);
                        ctx.fillStyle = '#d9632c';
                        ctx.fillRect(bx, by - 14, bw, 10);
                        for (let tx = bx + 6; tx < bx + bw - 8; tx += 16) {
                            ctx.fillStyle = '#8c3012';
                            ctx.fillRect(tx, by - 2, 10, 18);
                        }
                        // Chimenea con humo suave animado subiendo
                        ctx.fillStyle = '#475569';
                        ctx.fillRect(bx + 20, by - 30, 14, 18);
                        ctx.fillStyle = '#94a3b8';
                        ctx.fillRect(bx + 18, by - 32, 18, 4);
                        for (let s = 0; s < 3; s++) {
                            const sy = by - 38 - ((Math.floor(tick * 0.45) + s * 14) % 34);
                            const sx = bx + 26 + Math.round(Math.sin(tick * 0.06 + s * 2) * 5);
                            const sa = Math.max(0.05, 0.36 - (by - 34 - sy) * 0.009);
                            ctx.fillStyle = `rgba(241, 245, 249, ${sa.toFixed(2)})`;
                            ctx.beginPath();
                            ctx.arc(sx, sy, 5 + s * 1.5, 0, Math.PI * 2);
                            ctx.fill();
                        }
                        // Fachada blanca andaluza unificada + sombra bajo alero + zócalo piedra
                        ctx.fillStyle = '#f8fafc';
                        ctx.fillRect(bx, by + 26, bw, bh - 26);
                        ctx.fillStyle = 'rgba(15, 23, 42, 0.22)';
                        ctx.fillRect(bx, by + 26, bw, 6);
                        ctx.fillStyle = '#cbd5e1';
                        ctx.fillRect(bx, by + bh - 12, bw, 12);
                        // Ventanas cálidas con macetero
                        [bx + 16, bx + bw - 46].forEach((wx) => {
                            ctx.fillStyle = '#451a03';
                            ctx.fillRect(wx, by + 38, 30, 26);
                            ctx.fillStyle = '#fef3c7';
                            ctx.fillRect(wx + 3, by + 41, 24, 20);
                            ctx.fillStyle = '#fbbf24';
                            ctx.fillRect(wx + 5, by + 43, 10, 8);
                            ctx.fillStyle = '#451a03';
                            ctx.fillRect(wx + 14, by + 38, 2, 26);
                            ctx.fillStyle = '#9a3412';
                            ctx.fillRect(wx - 2, by + 64, 34, 6);
                            ctx.fillStyle = '#22c55e';
                            ctx.fillRect(wx + 2, by + 60, 26, 4);
                            ctx.fillStyle = '#f43f5e';
                            ctx.fillRect(wx + 6, by + 59, 4, 3);
                            ctx.fillRect(wx + 18, by + 59, 4, 3);
                        });
                        // Puerta doble de madera centrada sobre tiles (4..5, 3) + escalón + cartel llave inglesa
                        const dx = bx + TILE_SIZE + 14;
                        ctx.fillStyle = '#451a03';
                        ctx.fillRect(dx, by + 44, 68, 52);
                        ctx.fillStyle = '#92400e';
                        ctx.fillRect(dx + 4, by + 48, 28, 46);
                        ctx.fillRect(dx + 36, by + 48, 28, 46);
                        ctx.fillStyle = '#fbbf24';
                        ctx.fillRect(dx + 28, by + 70, 3, 5);
                        ctx.fillRect(dx + 37, by + 70, 3, 5);
                        // Letrero de madera con icono de llave inglesa/forja (identidad limpia sin texto negro)
                        ctx.fillStyle = '#451a03';
                        ctx.fillRect(dx + 10, by + 18, 48, 20);
                        ctx.fillStyle = '#fef3c7';
                        ctx.fillRect(dx + 12, by + 20, 44, 16);
                        ctx.fillStyle = '#d97706';
                        ctx.fillRect(dx + 20, by + 26, 28, 4);
                        ctx.fillRect(dx + 18, by + 23, 6, 10);
                        ctx.fillRect(dx + 44, by + 23, 6, 10);
                        // Barricas de jerez junto al lateral oeste del Bodegón
                        ctx.fillStyle = '#090d16';
                        ctx.fillRect(bx - 26, by + bh - 26, 22, 24);
                        ctx.fillStyle = '#92400e';
                        ctx.fillRect(bx - 24, by + bh - 24, 18, 20);
                        ctx.fillStyle = '#334155';
                        ctx.fillRect(bx - 24, by + bh - 18, 18, 3);
                        ctx.fillRect(bx - 24, by + bh - 10, 18, 3);
                        ctx.restore();
                    },
                });

                // 2. EDIFICIO COMPUESTO ESTE: Sede Oficial SBBL · Juez Curro (tiles x=13..16, y=2..3)
                props.push({
                    footY: 4 * TILE_SIZE - 4,
                    draw: (ctx) => {
                        const bx = 13 * TILE_SIZE;
                        const by = 2 * TILE_SIZE;
                        const bw = 4 * TILE_SIZE;
                        const bh = 2 * TILE_SIZE;
                        ctx.save();
                        ctx.imageSmoothingEnabled = false;
                        ctx.fillStyle = 'rgba(15, 23, 42, 0.32)';
                        ctx.fillRect(bx + 8, by + bh - 4, bw, 12);
                        // Tejado oficial azul cobalto con ribete dorado (estilo Centro Pokémon / Liga)
                        ctx.fillStyle = '#0f294a';
                        ctx.fillRect(bx - 4, by - 18, bw + 8, 44);
                        ctx.fillStyle = '#1d4ed8';
                        ctx.fillRect(bx - 2, by - 16, bw + 4, 36);
                        ctx.fillStyle = '#3b82f6';
                        ctx.fillRect(bx, by - 14, bw, 10);
                        ctx.fillStyle = '#fbbf24';
                        ctx.fillRect(bx - 4, by + 20, bw + 8, 6);
                        // Emblema dorado SBBL en el tejado (geométrico limpio, sin texto)
                        ctx.fillStyle = '#0f172a';
                        ctx.fillRect(bx + bw / 2 - 18, by - 10, 36, 26);
                        ctx.fillStyle = '#fbbf24';
                        ctx.fillRect(bx + bw / 2 - 15, by - 7, 30, 20);
                        ctx.fillStyle = '#38bdf8';
                        ctx.fillRect(bx + bw / 2 - 9, by - 2, 18, 10);
                        ctx.fillStyle = '#ffffff';
                        ctx.fillRect(bx + bw / 2 - 4, by + 1, 8, 4);
                        // Fachada clara con columnas
                        ctx.fillStyle = '#f1f5f9';
                        ctx.fillRect(bx, by + 26, bw, bh - 26);
                        ctx.fillStyle = 'rgba(15, 23, 42, 0.18)';
                        ctx.fillRect(bx, by + 26, bw, 5);
                        ctx.fillStyle = '#94a3b8';
                        ctx.fillRect(bx, by + bh - 12, bw, 12);
                        // Ventanas azules luminosas
                        [bx + 16, bx + bw - 46].forEach((wx) => {
                            ctx.fillStyle = '#1e293b';
                            ctx.fillRect(wx, by + 38, 30, 26);
                            ctx.fillStyle = '#bae6fd';
                            ctx.fillRect(wx + 3, by + 41, 24, 20);
                            ctx.fillStyle = '#ffffff';
                            ctx.fillRect(wx + 6, by + 43, 8, 10);
                        });
                        // Puerta doble con alfombra carmesí de entrada sobre (14..15, 3)
                        const dx = bx + TILE_SIZE + 14;
                        ctx.fillStyle = '#0f172a';
                        ctx.fillRect(dx, by + 44, 68, 52);
                        ctx.fillStyle = '#1e3a8a';
                        ctx.fillRect(dx + 4, by + 48, 28, 46);
                        ctx.fillRect(dx + 36, by + 48, 28, 46);
                        ctx.fillStyle = '#fbbf24';
                        ctx.fillRect(dx + 28, by + 68, 3, 6);
                        ctx.fillRect(dx + 37, by + 68, 3, 6);
                        ctx.fillStyle = '#b91c1c';
                        ctx.fillRect(dx + 10, by + bh - 4, 48, 10);
                        ctx.fillStyle = '#fbbf24';
                        ctx.fillRect(dx + 10, by + bh - 4, 48, 2);
                        ctx.restore();
                    },
                });

                // 3. FUENTE MONUMENTAL DEL ARENAL centrada EXACTAMENTE sobre WWWWWW (x=7..12, y=5..7)
                const fx = Math.round(10 * TILE_SIZE);
                const fy = Math.round(6.5 * TILE_SIZE);
                props.push({
                    footY: fy + 16,
                    draw: (ctx) => {
                        const jet = Math.round(Math.sin(tick * 0.22) * 3);
                        const ring = (tick * 0.65) % 28;
                        ctx.save();
                        ctx.imageSmoothingEnabled = false;
                        // Ondas concéntricas suaves en el agua
                        ctx.strokeStyle = `rgba(224, 242, 254, ${Math.max(0, 0.55 - ring / 52).toFixed(2)})`;
                        ctx.lineWidth = 2;
                        ctx.beginPath();
                        ctx.ellipse(fx, fy + 4, 18 + ring, 8 + ring * 0.4, 0, 0, Math.PI * 2);
                        ctx.stroke();
                        // Base octogonal de piedra en el centro del estanque
                        ctx.fillStyle = '#64748b';
                        ctx.fillRect(fx - 26, fy - 4, 52, 20);
                        ctx.fillStyle = '#e2e8f0';
                        ctx.fillRect(fx - 22, fy - 8, 44, 18);
                        ctx.fillStyle = '#38bdf8';
                        ctx.fillRect(fx - 18, fy - 5, 36, 10);
                        // Columna central + taza superior + chorros animados
                        ctx.fillStyle = '#cbd5e1';
                        ctx.fillRect(fx - 7, fy - 24, 14, 22);
                        ctx.fillStyle = '#f8fafc';
                        ctx.fillRect(fx - 14, fy - 28, 28, 6);
                        ctx.fillStyle = '#e0f2fe';
                        ctx.fillRect(fx - 2, fy - 40 + jet, 4, 14);
                        ctx.fillRect(fx - 14, fy - 26 + jet, 8, 3);
                        ctx.fillRect(fx + 6, fy - 26 + jet, 8, 3);
                        ctx.restore();
                    },
                });

                // 4. FAROLAS DE HIERRO FORJADO en esquinas 100% libres alrededor de la fuente
                addLamp(6, 4);
                addLamp(13, 4);
                addLamp(6, 8);
                addLamp(13, 8);

                // 5. BANCOS DE AZULEJO mirando a la fuente en tiles libres
                [[7, 4], [12, 4]].forEach(([bx, by]) => {
                    const px = bx * TILE_SIZE;
                    const py = by * TILE_SIZE;
                    props.push({
                        footY: py + 38,
                        draw: (ctx) => {
                            ctx.fillStyle = 'rgba(15, 23, 42, 0.28)';
                            ctx.fillRect(px + 6, py + 34, 38, 6);
                            ctx.fillStyle = '#090d16';
                            ctx.fillRect(px + 6, py + 16, 36, 18);
                            ctx.fillStyle = '#1d4ed8';
                            ctx.fillRect(px + 8, py + 18, 32, 12);
                            ctx.fillStyle = '#f8fafc';
                            ctx.fillRect(px + 10, py + 20, 28, 6);
                            ctx.fillStyle = '#fbbf24';
                            ctx.fillRect(px + 10, py + 26, 28, 2);
                        },
                    });
                });
            }

            // JEREZ: El Bodegón del Giro — Estanterías de Beyblades, Horno de Forja con fuego vivo y barricas
            if (mapId === 'jerez_bodegon') {
                // Estanterías de la tienda en la pared norte-izquierda (x=5..8, y=2)
                props.push({
                    footY: 3 * TILE_SIZE - 2,
                    draw: (ctx) => {
                        const sx = 5 * TILE_SIZE + 4;
                        const sy = 2 * TILE_SIZE + 8;
                        ctx.save();
                        ctx.imageSmoothingEnabled = false;
                        ctx.fillStyle = '#451a03';
                        ctx.fillRect(sx, sy, 4 * TILE_SIZE - 8, 36);
                        ctx.fillStyle = '#78350f';
                        ctx.fillRect(sx + 4, sy + 4, 4 * TILE_SIZE - 16, 12);
                        ctx.fillRect(sx + 4, sy + 20, 4 * TILE_SIZE - 16, 12);
                        // Cajas de Beyblades de colores en las estanterías
                        const boxCols = ['#38bdf8', '#f43f5e', '#fbbf24', '#4ade80', '#c084fc', '#fb923c', '#38bdf8', '#facc15'];
                        for (let i = 0; i < 8; i++) {
                            ctx.fillStyle = boxCols[i];
                            ctx.fillRect(sx + 8 + i * 21, sy + 6, 14, 9);
                            ctx.fillStyle = '#ffffff';
                            ctx.fillRect(sx + 10 + i * 21, sy + 8, 6, 3);
                            ctx.fillStyle = boxCols[(i + 3) % boxCols.length];
                            ctx.fillRect(sx + 8 + i * 21, sy + 22, 14, 9);
                        }
                        ctx.restore();
                    },
                });
                // Horno de Forja con fuego vivo animado en la pared norte-derecha (x=11..14, y=2)
                props.push({
                    footY: 3 * TILE_SIZE - 2,
                    draw: (ctx) => {
                        const fx = 12 * TILE_SIZE;
                        const fy = 2 * TILE_SIZE + 4;
                        const flicker = Math.floor(tick / 6) % 2 === 0;
                        ctx.save();
                        ctx.imageSmoothingEnabled = false;
                        ctx.fillStyle = '#1e293b';
                        ctx.fillRect(fx, fy, 2 * TILE_SIZE, 40);
                        ctx.fillStyle = '#334155';
                        ctx.fillRect(fx + 6, fy + 4, 2 * TILE_SIZE - 12, 32);
                        // Boca del horno con brasas pulsantes
                        ctx.fillStyle = '#090d16';
                        ctx.fillRect(fx + 18, fy + 14, 60, 22);
                        ctx.fillStyle = flicker ? '#ea580c' : '#dc2626';
                        ctx.fillRect(fx + 22, fy + 18, 52, 16);
                        ctx.fillStyle = flicker ? '#fde047' : '#fb923c';
                        ctx.fillRect(fx + 30, fy + 22, 36, 10);
                        ctx.restore();
                    },
                });
                // Barricas acogedoras junto a las paredes laterales
                [[5, 6], [14, 6]].forEach(([bx, by]) => {
                    const px = bx * TILE_SIZE + (bx === 5 ? 4 : 18);
                    const py = by * TILE_SIZE + 12;
                    props.push({
                        footY: py + 26,
                        draw: (ctx) => {
                            ctx.fillStyle = '#090d16';
                            ctx.fillRect(px, py, 24, 26);
                            ctx.fillStyle = '#92400e';
                            ctx.fillRect(px + 2, py + 2, 20, 22);
                            ctx.fillStyle = '#334155';
                            ctx.fillRect(px + 2, py + 7, 20, 3);
                            ctx.fillRect(px + 2, py + 16, 20, 3);
                        },
                    });
                });
            }

            // JEREZ: Sede del Juez Curro — Gran Escudo SBBL, estandartes dorados, librerías y plantas
            if (mapId === 'jerez_juez') {
                props.push({
                    footY: 3 * TILE_SIZE - 2,
                    draw: (ctx) => {
                        const wallY = 2 * TILE_SIZE + 6;
                        ctx.save();
                        ctx.imageSmoothingEnabled = false;
                        // Librerías nobles a izquierda y derecha
                        [5 * TILE_SIZE + 4, 13 * TILE_SIZE + 4].forEach((lx) => {
                            ctx.fillStyle = '#451a03';
                            ctx.fillRect(lx, wallY, 2 * TILE_SIZE - 8, 38);
                            ctx.fillStyle = '#78350f';
                            ctx.fillRect(lx + 4, wallY + 4, 2 * TILE_SIZE - 16, 12);
                            ctx.fillRect(lx + 4, wallY + 20, 2 * TILE_SIZE - 16, 12);
                            const bookCols = ['#dc2626', '#2563eb', '#f59e0b', '#10b981', '#e2e8f0'];
                            for (let b = 0; b < 10; b++) {
                                ctx.fillStyle = bookCols[b % bookCols.length];
                                ctx.fillRect(lx + 6 + b * 7, wallY + 6, 5, 9);
                                ctx.fillStyle = bookCols[(b + 2) % bookCols.length];
                                ctx.fillRect(lx + 6 + b * 7, wallY + 22, 5, 9);
                            }
                        });
                        // Gran Escudo SBBL + 2 estandartes carmesí/oro en el centro norte
                        const cx = 10 * TILE_SIZE;
                        ctx.fillStyle = '#991b1b';
                        ctx.fillRect(cx - 56, wallY, 18, 38);
                        ctx.fillRect(cx + 38, wallY, 18, 38);
                        ctx.fillStyle = '#fbbf24';
                        ctx.fillRect(cx - 56, wallY + 34, 18, 4);
                        ctx.fillRect(cx + 38, wallY + 34, 18, 4);
                        ctx.fillStyle = '#0f172a';
                        ctx.fillRect(cx - 24, wallY + 2, 48, 34);
                        ctx.fillStyle = '#fbbf24';
                        ctx.fillRect(cx - 20, wallY + 6, 40, 26);
                        ctx.fillStyle = '#1d4ed8';
                        ctx.fillRect(cx - 14, wallY + 11, 28, 16);
                        ctx.fillStyle = '#ffffff';
                        ctx.fillRect(cx - 6, wallY + 15, 12, 8);
                        ctx.restore();
                    },
                });
                // Macetas ornamentales flanqueando la entrada
                [[8, 9], [11, 9]].forEach(([mx, my]) => {
                    const px = mx * TILE_SIZE + 12;
                    const py = my * TILE_SIZE + 16;
                    props.push({
                        footY: py + 24,
                        draw: (ctx) => {
                            ctx.fillStyle = '#9a3412';
                            ctx.fillRect(px + 4, py + 12, 16, 12);
                            ctx.fillStyle = '#16a34a';
                            ctx.fillRect(px, py, 24, 14);
                            ctx.fillStyle = '#4ade80';
                            ctx.fillRect(px + 4, py + 2, 14, 6);
                        },
                    });
                });
            }

            // JEREZ: Estadio Real & MADRID: Nacional — Gradas con público animado + Marcador LED gigante
            if (mapId === 'jerez_estadio' || mapId === 'madrid_nacional') {
                const isJerez = mapId === 'jerez_estadio';
                const sx = Math.round((isJerez ? 10 : 7.5) * TILE_SIZE);
                const sy = Math.round((isJerez ? 2.2 : 1.5) * TILE_SIZE);
                props.push({
                    footY: sy + 36,
                    draw: (ctx) => {
                        const blink = Math.floor(tick / 16) % 2 === 0;
                        ctx.save();
                        ctx.imageSmoothingEnabled = false;
                        // Gradas con público pixel-art animando en Estadio Real de Jerez
                        if (isJerez) {
                            const crowdCols = ['#ef4444', '#38bdf8', '#fbbf24', '#4ade80', '#f472b6', '#e2e8f0'];
                            for (let gx = 4; gx <= 15; gx++) {
                                if (gx === 9 || gx === 10) continue; // hueco central para el marcador LED
                                const cx = gx * TILE_SIZE + 8;
                                const cy = 2 * TILE_SIZE + 16;
                                const cheer = ((Math.floor(tick / 12) + gx) % 3 === 0) ? -3 : 0;
                                ctx.fillStyle = '#1e293b';
                                ctx.fillRect(cx - 6, cy + 12, 44, 14);
                                // 2 espectadores pixel-art por grada
                                ctx.fillStyle = crowdCols[gx % crowdCols.length];
                                ctx.fillRect(cx, cy + 6 + cheer, 12, 10);
                                ctx.fillStyle = '#f2c29b';
                                ctx.fillRect(cx + 2, cy + cheer, 8, 7);
                                ctx.fillStyle = crowdCols[(gx + 2) % crowdCols.length];
                                ctx.fillRect(cx + 20, cy + 6 - cheer, 12, 10);
                                ctx.fillStyle = '#fde2c4';
                                ctx.fillRect(cx + 22, cy - cheer, 8, 7);
                            }
                        }
                        // Gran Marcador LED central
                        ctx.fillStyle = '#090d16';
                        ctx.fillRect(sx - 56, sy - 4, 112, 30);
                        ctx.fillStyle = mapId === 'madrid_nacional' ? '#7c3aed' : '#0284c7';
                        ctx.fillRect(sx - 52, sy, 104, 22);
                        ctx.fillStyle = blink ? '#fde047' : '#e0f2fe';
                        ctx.font = 'bold 11px Rajdhani, sans-serif';
                        ctx.fillText(mapId === 'madrid_nacional' ? 'NACIONAL SBBL' : 'COPA REAL JEREZ', sx - 42, sy + 15);
                        ctx.restore();
                    },
                });
            }

            // SEVILLA: Alameda de Hércules — Columnas clásicas con leones + farolas
            if (mapId === 'sevilla_alameda') {
                addLamp(4, 4);
                addLamp(11, 4);
                [[3, 3], [11, 3]].forEach(([cx, cy]) => {
                    const px = cx * TILE_SIZE;
                    const py = cy * TILE_SIZE;
                    props.push({
                        footY: py + 24,
                        draw: (ctx) => {
                            ctx.fillStyle = '#090d16';
                            ctx.fillRect(px + 6, py - 10, 12, 32);
                            ctx.fillStyle = '#cbd5e1';
                            ctx.fillRect(px + 8, py - 8, 8, 28);
                            ctx.fillStyle = '#f8fafc';
                            ctx.fillRect(px + 9, py - 8, 3, 28);
                            // León dorado encima
                            ctx.fillStyle = '#fbbf24';
                            ctx.fillRect(px + 7, py - 14, 10, 6);
                        },
                    });
                });
            }

            // SEVILLA: Mercado Guadalquivir — Toldos rayados
            if (mapId === 'sevilla_bodegon') {
                [[3, 3], [10, 3]].forEach(([mx, my]) => {
                    const px = mx * TILE_SIZE;
                    const py = my * TILE_SIZE;
                    props.push({
                        footY: py + 20,
                        draw: (ctx) => {
                            for (let s = 0; s < 6; s++) {
                                ctx.fillStyle = s % 2 === 0 ? '#dc2626' : '#f8fafc';
                                ctx.fillRect(px + s * 6, py - 4, 6, 10);
                            }
                        },
                    });
                });
            }

            // SEVILLA: Espacio Qanat — Cúpula de cristal con cicatriz violeta
            if (mapId === 'sevilla_qanat') {
                const qx = Math.round(7.5 * TILE_SIZE);
                const qy = Math.round(2 * TILE_SIZE);
                props.push({
                    footY: qy + 18,
                    draw: (ctx) => {
                        ctx.fillStyle = 'rgba(56, 189, 248, 0.25)';
                        ctx.beginPath();
                        ctx.arc(qx, qy + 10, 26, Math.PI, 0);
                        ctx.fill();
                        ctx.strokeStyle = '#38bdf8';
                        ctx.lineWidth = 2;
                        ctx.stroke();
                        // Cicatriz violeta del ataque
                        ctx.strokeStyle = '#c084fc';
                        ctx.beginPath();
                        ctx.moveTo(qx - 8, qy - 10);
                        ctx.lineTo(qx + 2, qy - 2);
                        ctx.lineTo(qx - 4, qy + 8);
                        ctx.stroke();
                    },
                });
            }

            // MÁLAGA: Muelle Uno — Contenedores portuarios y casco del carguero de Aberración
            if (mapId === 'malaga_muelle') {
                props.push({
                    footY: 3 * TILE_SIZE + 20,
                    draw: (ctx) => {
                        // Contenedor rojo y azul en la dársena
                        ctx.fillStyle = '#991b1b';
                        ctx.fillRect(1 * TILE_SIZE, 2 * TILE_SIZE, 36, 16);
                        ctx.fillStyle = '#1e3a8a';
                        ctx.fillRect(1 * TILE_SIZE + 40, 2 * TILE_SIZE, 36, 16);
                        ctx.strokeStyle = '#090d16';
                        ctx.strokeRect(1 * TILE_SIZE, 2 * TILE_SIZE, 36, 16);
                        ctx.strokeRect(1 * TILE_SIZE + 40, 2 * TILE_SIZE, 36, 16);
                    },
                });
            }

            // BARCELONA: Pabellón Cero — Racks de servidores con LEDs parpadeando
            if (mapId === 'barcelona_pabellon') {
                [[2, 2], [4, 2], [10, 2], [12, 2]].forEach(([rx, ry], idx) => {
                    const px = rx * TILE_SIZE;
                    const py = ry * TILE_SIZE;
                    props.push({
                        footY: py + 24,
                        draw: (ctx) => {
                            ctx.fillStyle = '#0f172a';
                            ctx.fillRect(px + 4, py - 4, 16, 26);
                            ctx.strokeStyle = '#334155';
                            ctx.strokeRect(px + 4, py - 4, 16, 26);
                            const ledOn = (Math.floor(tick / 10) + idx) % 2 === 0;
                            ctx.fillStyle = ledOn ? '#22d3ee' : '#a855f7';
                            ctx.fillRect(px + 7, py, 3, 2);
                            ctx.fillStyle = ledOn ? '#4ade80' : '#f43f5e';
                            ctx.fillRect(px + 13, py + 6, 3, 2);
                            ctx.fillStyle = '#38bdf8';
                            ctx.fillRect(px + 7, py + 12, 9, 2);
                        },
                    });
                });
            }

            return props;
        },

        /**
         * Guirnaldas aéreas + Vida ambiental viva (sombras suaves de nubes, pájaros volando con sombra y mariposas).
         */
        drawOverheadGarlands(ctx, map, TILE_SIZE, COLS, tick) {
            const mapId = String(map.id || '');
            const worldW = COLS * TILE_SIZE;
            const worldH = 14 * TILE_SIZE;
            const isOutdoor = !['bodegon', 'workshop', 'hall'].includes(map.theme);

            ctx.save();
            ctx.imageSmoothingEnabled = false;

            // 1. Sombras suaves de nubes deslizándose despacio sobre exteriores (sensación de mundo abierto)
            if (isOutdoor && mapId !== 'barcelona_pabellon') {
                ctx.fillStyle = 'rgba(15, 23, 42, 0.055)';
                for (let i = 0; i < 3; i++) {
                    const cx = ((i * 380 + tick * 0.35) % (worldW + 260)) - 130;
                    const cy = 110 + i * 190 + Math.sin(tick * 0.005 + i) * 20;
                    ctx.beginPath();
                    ctx.ellipse(cx, cy, 120, 48, -0.15, 0, Math.PI * 2);
                    ctx.fill();
                }
            }

            // 2. Pájaros pixel-art cruzando el cielo con aleteo y sombra en el suelo
            if (isOutdoor && mapId !== 'barcelona_pabellon' && map.theme !== 'frontier') {
                for (let b = 0; b < 2; b++) {
                    const bx = Math.round(((b * 510 + tick * (0.9 + b * 0.25)) % (worldW + 160)) - 80);
                    const by = Math.round(70 + b * 240 + Math.sin(tick * 0.04 + b * 3) * 18);
                    const wingUp = Math.floor((tick + b * 8) / 10) % 2 === 0;
                    // Sombra en el suelo (46px más abajo)
                    ctx.fillStyle = 'rgba(15, 23, 42, 0.16)';
                    ctx.fillRect(bx - 3, by + 46, 8, 3);
                    // Pájaro pixel-art blanco/gris
                    ctx.fillStyle = '#f8fafc';
                    ctx.fillRect(bx, by, 4, 3);
                    ctx.fillStyle = '#cbd5e1';
                    if (wingUp) {
                        ctx.fillRect(bx - 4, by - 3, 4, 2);
                        ctx.fillRect(bx + 4, by - 3, 4, 2);
                    } else {
                        ctx.fillRect(bx - 4, by + 2, 4, 2);
                        ctx.fillRect(bx + 4, by + 2, 4, 2);
                    }
                }
            }

            // 3. Mariposas suaves revoloteando en parques (El Atillo / Alameda)
            if (map.theme === 'park' || mapId === 'sevilla_alameda') {
                const bCols = ['#fde047', '#f472b6', '#7dd3fc'];
                for (let m = 0; m < 4; m++) {
                    const mx = Math.round(140 + m * 195 + Math.sin(tick * 0.03 + m * 2.1) * 48);
                    const my = Math.round(150 + (m % 2) * 230 + Math.cos(tick * 0.045 + m) * 32);
                    const flap = (Math.floor(tick / 6) + m) % 2 === 0;
                    ctx.fillStyle = bCols[m % bCols.length];
                    ctx.fillRect(mx - (flap ? 3 : 1), my, flap ? 3 : 1, 3);
                    ctx.fillRect(mx + 1, my, flap ? 3 : 1, 3);
                }
            }

            // 4. Guirnalda sutil de farolillos en la entrada norte de Jerez (calle central x=8..11, y=1.5)
            if (mapId === 'jerez_plaza') {
                const sway = Math.sin(tick * 0.05) * 3;
                ctx.strokeStyle = 'rgba(15, 23, 42, 0.45)';
                ctx.lineWidth = 1.5;
                ctx.beginPath();
                ctx.moveTo(7 * TILE_SIZE, 1.8 * TILE_SIZE);
                ctx.quadraticCurveTo(10 * TILE_SIZE, 2.3 * TILE_SIZE + sway, 13 * TILE_SIZE, 1.8 * TILE_SIZE);
                ctx.stroke();

                const colors = ['#ef4444', '#f8fafc', '#fbbf24', '#22c55e'];
                for (let i = 0; i < 7; i++) {
                    const t = (i + 1) / 8;
                    const gx = Math.round((7 + 6 * t) * TILE_SIZE);
                    const gy = Math.round((1.8 + Math.sin(t * Math.PI) * 0.5) * TILE_SIZE + sway * Math.sin(t * Math.PI));
                    ctx.fillStyle = '#090d16';
                    ctx.fillRect(gx - 4, gy - 1, 8, 8);
                    ctx.fillStyle = colors[i % colors.length];
                    ctx.fillRect(gx - 3, gy, 6, 6);
                    ctx.fillStyle = '#fef9c3';
                    ctx.fillRect(gx - 1, gy + 1, 2, 2);
                }
            }
            ctx.restore();
        },
    };

    // =========================================================================
    // 3. CINE DIRECTOR (CAMARA CON ZOOM + COREOGRAFÍA + EMOTES + 5 DIORAMAS 320x180)
    // =========================================================================
    const CineDirector = {
        camera: { x: 160, y: 90, zoom: 1.0, targetX: 160, targetY: 90, targetZoom: 1.0 },

        resetCamera() {
            this.camera = { x: 160, y: 90, zoom: 1.0, targetX: 160, targetY: 90, targetZoom: 1.0 };
        },

        setCameraTarget(tx, ty, tz = 1.0) {
            this.camera.targetX = tx;
            this.camera.targetY = ty;
            this.camera.targetZoom = Math.max(1.0, Math.min(1.35, tz));
        },

        stepCamera() {
            this.camera.x += (this.camera.targetX - this.camera.x) * 0.08;
            this.camera.y += (this.camera.targetY - this.camera.y) * 0.08;
            this.camera.zoom += (this.camera.targetZoom - this.camera.zoom) * 0.08;
        },

        /**
         * Dibuja globo emote pixel-art animado sobre un actor (❗, 💢, ⚡, 💧, 👑).
         */
        drawEmoteBubble(ctx, x, y, emoteChar, frame) {
            const bob = Math.round(Math.sin(frame * 0.2) * 2);
            const bx = Math.round(x);
            const by = Math.round(y + bob);
            ctx.save();
            ctx.imageSmoothingEnabled = false;
            ctx.fillStyle = '#090d16';
            ctx.fillRect(bx - 10, by - 16, 20, 15);
            ctx.fillStyle = '#f8fafc';
            ctx.fillRect(bx - 9, by - 15, 18, 13);
            ctx.fillStyle = '#090d16';
            ctx.fillRect(bx - 2, by - 1, 4, 3);
            ctx.font = 'bold 11px sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText(emoteChar, bx, by - 5);
            ctx.restore();
        },

        /**
         * Chispas de Beyblades chocando directamente en el escenario durante escenas de conflicto.
         */
        drawStageClashSparks(ctx, cx, cy, frame, color = '#fde047') {
            ctx.save();
            ctx.imageSmoothingEnabled = false;
            const r = 6 + (frame % 14);
            ctx.strokeStyle = color;
            ctx.lineWidth = 1.5;
            ctx.beginPath();
            ctx.arc(Math.round(cx), Math.round(cy), r, 0, Math.PI * 2);
            ctx.stroke();
            for (let i = 0; i < 8; i++) {
                const a = (Math.PI * 2 * i) / 8 + frame * 0.15;
                const sx = Math.round(cx + Math.cos(a) * (r + 4));
                const sy = Math.round(cy + Math.sin(a) * (r + 4));
                ctx.fillStyle = i % 2 === 0 ? '#ffffff' : color;
                ctx.fillRect(sx, sy, 2, 2);
            }
            ctx.restore();
        },

        /**
         * Mapea escenas clave a los 5 Dioramas Ilustrados Pixel Art (320x180) de 3 planos.
         */
        getDioramaKeyForScene(sceneKey, step) {
            if (sceneKey === 'bcn_flashback' || step?.scene === 'bcn_flashback') return 'diorama_bcn_var';
            if (sceneKey === 'sevilla_ambush') return 'diorama_sevilla_qanat';
            if (sceneKey === 'dani_redemption' || (sceneKey === 'granada_eclipse' && step?.fx === 'violet_corruption')) return 'diorama_granada_core';
            if (sceneKey === 'auditor_reveal' || step?.fx === 'uncloak_reveal') return 'diorama_madrid_auditor';
            if (sceneKey === 'bcn_justice' || sceneKey === 'ending_credits') return 'diorama_bcn_coronation';
            return null;
        },

        /**
         * Renderiza un Diorama Pixel Art (320x180) en 3 planos (Fondo, Plano Medio, Primer Plano Animado)
         * aplicando CineCamera (zoom suave hasta 1.35x).
         */
        renderClimacticDiorama(ctx, dioramaKey, frame, w, h, game, step) {
            // Configurar zoom dramático de CineCamera según clímax
            if (dioramaKey === 'diorama_granada_core' || dioramaKey === 'diorama_madrid_auditor') {
                this.setCameraTarget(w * 0.5, h * 0.48, 1.24);
            } else if (dioramaKey === 'diorama_sevilla_qanat') {
                this.setCameraTarget(w * 0.5, h * 0.5, 1.18);
            } else {
                this.setCameraTarget(w * 0.5, h * 0.5, 1.10);
            }
            this.stepCamera();

            ctx.save();
            ctx.imageSmoothingEnabled = false;
            ctx.translate(w / 2, h / 2);
            ctx.scale(this.camera.zoom, this.camera.zoom);
            ctx.translate(-Math.round(this.camera.x), -Math.round(this.camera.y));

            if (dioramaKey === 'diorama_bcn_var') {
                // PLANO 1 (Fondo): Pabellón oscuro con pantalla VAR gigante
                ctx.fillStyle = '#090f1f';
                ctx.fillRect(0, 0, w, h);
                ctx.fillStyle = '#0f172a';
                ctx.fillRect(54, 14, 212, 76);
                ctx.strokeStyle = '#38bdf8';
                ctx.strokeRect(54, 14, 212, 76);
                ctx.fillStyle = '#ef4444';
                ctx.fillRect(62, 20, 8, 8);
                ctx.fillStyle = '#e0f2fe';
                ctx.font = 'bold 9px Rajdhani, sans-serif';
                ctx.fillText('VAR · PABELLÓN BARCELONA [ERROR]', 76, 27);
                // PLANO 2 (Medio): Estadio y árbitro corrupto
                ctx.fillStyle = '#1e293b';
                ctx.fillRect(0, 108, w, 72);
                ctx.fillStyle = '#0284c7';
                ctx.fillRect(92, 118, 136, 32);
                // PLANO 3 (Primer plano): Dani y rival chocando con chispas
                if (game?.loader) {
                    game.loader.drawPaperDoll(ctx, game.getStoryAvatar('friend_partner', 'friend_dani', 'friend_dani'), 44, 72, 2, { dir: 'right', walkFrame: (Math.floor(frame / 8) % 2) + 1 });
                    game.loader.drawPaperDoll(ctx, game.seedToAvatar('descarriado_1', 'descarriado'), 230, 72, 2, { dir: 'left' });
                }
                this.drawStageClashSparks(ctx, 160, 132, frame, '#fde047');
                this.drawEmoteBubble(ctx, 68, 66, '❗', frame);
            } else if (dioramaKey === 'diorama_sevilla_qanat') {
                // PLANO 1: Cielo nocturno sobre la cúpula de Qanat
                ctx.fillStyle = '#0b081a';
                ctx.fillRect(0, 0, w, h);
                ctx.strokeStyle = '#38bdf8';
                ctx.beginPath(); ctx.arc(160, 96, 86, Math.PI, 0); ctx.stroke();
                // PLANO 2: Grieta púrpura de Aberración y bladers acorralados
                ctx.fillStyle = '#1e1b2e';
                ctx.fillRect(0, 96, w, 84);
                ctx.fillStyle = 'rgba(168, 85, 247, 0.28)';
                ctx.fillRect(110, 102, 100, 48);
                // PLANO 3: Dani cayendo ante la Silueta + chispas corruptas
                if (game?.loader) {
                    game.loader.drawPaperDoll(ctx, game.getStoryAvatar('friend_partner', 'friend_dani', 'friend_dani'), 62, 82, 2, { dir: 'right' });
                    game.loader.drawPaperDoll(ctx, game.getStoryAvatar('frontier_spy', 'aberracion_vex', 'descarriado'), 206, 82, 2, { dir: 'left' });
                }
                this.drawStageClashSparks(ctx, 160, 126, frame, '#c084fc');
                this.drawEmoteBubble(ctx, 86, 74, '💢', frame);
            } else if (dioramaKey === 'diorama_granada_core') {
                // PLANO 1: Sierra Nevada al anochecer
                ctx.fillStyle = '#0f172a';
                ctx.fillRect(0, 0, w, h);
                ctx.fillStyle = '#334155';
                ctx.beginPath(); ctx.moveTo(0, 104); ctx.lineTo(90, 34); ctx.lineTo(180, 104); ctx.fill();
                ctx.beginPath(); ctx.moveTo(130, 104); ctx.lineTo(235, 28); ctx.lineTo(320, 104); ctx.fill();
                ctx.fillStyle = '#e2e8f0';
                ctx.beginPath(); ctx.moveTo(72, 48); ctx.lineTo(90, 34); ctx.lineTo(108, 48); ctx.fill();
                ctx.beginPath(); ctx.moveTo(214, 44); ctx.lineTo(235, 28); ctx.lineTo(256, 44); ctx.fill();
                // PLANO 2: Mirador de piedra nazarí
                ctx.fillStyle = '#475569';
                ctx.fillRect(0, 104, w, 76);
                // PLANO 3: Protagonista vs Dani Corrupto + núcleo rompiéndose
                if (game?.loader) {
                    game.loader.drawPaperDoll(ctx, game.profile.avatar_config, 64, 74, 2, { dir: 'right' });
                    game.loader.drawPaperDoll(ctx, game.getStoryAvatar('granada_dani', 'granada_dani_corrupt', 'park_boss'), 204, 74, 2, { dir: 'left' });
                }
                this.drawStageClashSparks(ctx, 160, 114, frame, step?.fx === 'core_shatter' ? '#ffffff' : '#c084fc');
                this.drawEmoteBubble(ctx, 228, 66, '⚡', frame);
            } else if (dioramaKey === 'diorama_madrid_auditor') {
                // PLANO 1: Gran Estadio Nacional con focos cruzados
                ctx.fillStyle = '#070b18';
                ctx.fillRect(0, 0, w, h);
                ctx.fillStyle = 'rgba(251, 191, 36, 0.12)';
                ctx.beginPath(); ctx.moveTo(40, 0); ctx.lineTo(140, h); ctx.lineTo(190, h); ctx.lineTo(90, 0); ctx.fill();
                // PLANO 2: Alfombra roja central
                ctx.fillStyle = '#7f1d1d';
                ctx.fillRect(104, 96, 112, 84);
                ctx.fillStyle = '#fbbf24';
                ctx.fillRect(102, 96, 4, 84);
                ctx.fillRect(214, 96, 4, 84);
                // PLANO 3: Alto Auditor desenmascarándose frente a ti y Dani
                if (game?.loader) {
                    game.loader.drawPaperDoll(ctx, game.profile.avatar_config, 54, 78, 2, { dir: 'right' });
                    game.loader.drawPaperDoll(ctx, game.getStoryAvatar('high_auditor', 'madrid_high_auditor', 'corrupt_judge'), 208, 66, 2, { dir: 'left' });
                }
                this.drawEmoteBubble(ctx, 78, 70, '❗', frame);
            } else if (dioramaKey === 'diorama_bcn_coronation') {
                // PLANO 1: Arena Oficial Xtreme iluminada + pantalla VAR restituida
                ctx.fillStyle = '#0a162b';
                ctx.fillRect(0, 0, w, h);
                ctx.fillStyle = '#052e16';
                ctx.fillRect(68, 14, 184, 52);
                ctx.strokeStyle = '#4ade80';
                ctx.strokeRect(68, 14, 184, 52);
                ctx.fillStyle = '#86efac';
                ctx.font = 'bold 9px Rajdhani, sans-serif';
                ctx.fillText('VAR OFICIAL · JUSTICIA RESTAURADA', 82, 42);
                // PLANO 2: Podio dorado
                ctx.fillStyle = '#1e293b';
                ctx.fillRect(0, 108, w, 72);
                ctx.fillStyle = '#fbbf24';
                ctx.fillRect(118, 116, 84, 16);
                // PLANO 3: Campeón y Dani celebrando con emote 👑
                if (game?.loader) {
                    game.loader.drawPaperDoll(ctx, game.profile.avatar_config, 136, 56, 2, { dir: 'down' });
                    game.loader.drawPaperDoll(ctx, game.getStoryAvatar('friend_partner', 'friend_dani', 'friend_dani'), 66, 76, 2, { dir: 'right' });
                }
                this.drawEmoteBubble(ctx, 160, 48, '👑', frame);
            }

            ctx.restore();
            return true;
        },
    };

    // =========================================================================
    // 4. CARGADOR DE MAPAS PNG PRE-RENDERIZADOS (public/rpg/assets/maps/<id>.png)
    // =========================================================================
    const MapImageCache = {
        entries: new Map(),

        getOrLoad(mapId) {
            if (!mapId) return null;
            if (this.entries.has(mapId)) {
                const item = this.entries.get(mapId);
                return item.status === 'ready' ? item.img : null;
            }
            const img = new Image();
            const rec = { status: 'loading', img };
            this.entries.set(mapId, rec);
            img.onload = () => { rec.status = 'ready'; };
            img.onerror = () => { rec.status = 'missing'; };
            img.src = `/rpg/assets/maps/${mapId}.png`;
            return null;
        },
    };

    global.RpgHd2d = {
        TileCache,
        LocationLandmarks,
        CineDirector,
        MapImageCache,
    };
})(window);
