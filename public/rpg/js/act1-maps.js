/**
 * SBBL RPG — Acto I: Jerez de la Frontera (Cádiz)
 * 6 Mapas Interconectados (Grid 20x14 tiles)
 * Leyenda de caracteres de mapa:
 *  '.' = Adoquín / Suelo transitable
 *  ',' = Albero / Camino de tierra
 *  'g' = Césped transitable
 *  'w' = Suelo de madera interior
 *  'c' = Alfombra real roja
 *  '#' = Muralla / Pared sólida (colisión)
 *  'T' = Árbol / Palmera (colisión)
 *  'W' = Agua / Fuente (colisión)
 *  'B' = Edificio / Fachada (colisión)
 *  'K' = Mostrador / Yunque / Grada sólida (colisión)
 *  'S' = Huella 2x2 de Estadio Beyblade animado (colisión interactuable)
 *  'M' = Tablón / Cartel de Madera (colisión interactuable)
 *  'R' = Banco Técnico de Reparación (colisión interactuable)
 *  'G' = Reja / Portón de las Murallas (colisión interactuable)
 *  'P' = Portal / Puerta transitable
 */
(function (global) {
    'use strict';

    const SOLID_TILES = new Set(['#', 'T', 'W', 'B', 'K', 'A', 'S', 'M', 'R', 'G']);

    const MAPS = {
        jerez_plaza: {
            id: 'jerez_plaza',
            name: 'Plaza del Arenal',
            subtitle: 'Acto I · Corazón de Jerez de la Frontera',
            theme: 'plaza',
            stadium: 'street',
            spawn: { x: 10, y: 9 },
            grid: [
                '#########PP#########',
                '#..T.....,,.....T..#',
                '#..BBBB..,,..BBBB..#',
                '#..BPPB..,,..BPPB..#',
                '#........,,........#',
                '#..T...WWWWWW...T..#',
                'P,,,,,,WWWWWW,,,,,,P',
                'P,,,,,,WWWWWW,,,,,,P',
                '#........,,........#',
                '#..SS....,,....M...#',
                '#..SS....,,........#',
                '#..T............T..#',
                '#..................#',
                '####################',
            ],
            stadiumArenas: [
                { x: 3, y: 9, kind: 'street', badge: 'ESTADIO', label: 'Estadio Callejero del Arenal' },
            ],
            stationLabels: [
                { x: 15, y: 9, text: '📜 SE BUSCA', cls: 'station-sign' },
            ],
            staffNpcs: [],
            portals: [
                { x: 9,  y: 0, toMap: 'jerez_frontera', toX: 9,  toY: 12, label: 'Frontera Norte' },
                { x: 10, y: 0, toMap: 'jerez_frontera', toX: 10, toY: 12, label: 'Frontera Norte' },
                { x: 0,  y: 6, toMap: 'jerez_parque',   toX: 18, toY: 6,  label: 'Jardín Escénico El Atillo' },
                { x: 0,  y: 7, toMap: 'jerez_parque',   toX: 18, toY: 7,  label: 'Jardín Escénico El Atillo' },
                { x: 19, y: 6, toMap: 'jerez_estadio',  toX: 1,  toY: 6,  label: 'Estadio Real' },
                { x: 19, y: 7, toMap: 'jerez_estadio',  toX: 1,  toY: 7,  label: 'Estadio Real' },
                { x: 4,  y: 3, toMap: 'jerez_bodegon',  toX: 9,  toY: 11, label: 'El Bodegón del Giro' },
                { x: 5,  y: 3, toMap: 'jerez_bodegon',  toX: 10, toY: 11, label: 'El Bodegón del Giro' },
                { x: 14, y: 3, toMap: 'jerez_juez',     toX: 9,  toY: 11, label: 'Sede Juez Curro' },
                { x: 15, y: 3, toMap: 'jerez_juez',     toX: 10, toY: 11, label: 'Sede Juez Curro' },
            ],
            interactables: [
                { x: 3, y: 9,  type: 'street_stadium', stadium: 'street', label: 'Estadio Callejero del Arenal' },
                { x: 4, y: 9,  type: 'street_stadium', stadium: 'street', label: 'Estadio Callejero del Arenal' },
                { x: 3, y: 10, type: 'street_stadium', stadium: 'street', label: 'Estadio Callejero del Arenal' },
                { x: 4, y: 10, type: 'street_stadium', stadium: 'street', label: 'Estadio Callejero del Arenal' },
                {
                    x: 15, y: 9, type: 'wanted_board',
                    label: 'Tablón Oficial SBBL · Jerez',
                    lines: [
                        '📜 EDICTO REAL DE JEREZ: "Las Murallas del Reino permanecen cerradas ante los sabotajes de los Bladers Descarriados del Equipo Aberración."',
                        '🎯 1) Visita al Juez Curro en su Sede (edificio Este) y equípate en El Bodegón del Giro (edificio Oeste).',
                        '🎯 2) Derrota al Comandante Vega en el Jardín Escénico El Atillo (salida Oeste).',
                        '🎯 3) Conquista el Torneo del Estadio Real de Jerez (salida Este) para obtener el Sello Real.',
                    ],
                },
            ],
            roamerWaypoints: [
                { x: 2, y: 5 }, { x: 16, y: 5 }, { x: 10, y: 11 }, { x: 8, y: 11 },
            ],
        },

        jerez_parque: {
            id: 'jerez_parque',
            name: 'Jardín Escénico El Atillo',
            subtitle: 'Acto I · Punto de Encuentro de Bladers en Jerez',
            theme: 'park',
            stadium: 'street',
            spawn: { x: 18, y: 7 },
            grid: [
                'TTTTTTTTTTTTTTTTTTTT',
                'Tgggggggg,,ggggggggT',
                'TgTTSSggg,,ggggSS..T',
                'TgggSSggg,,ggggSS..T',
                'Tgggggggg,,ggg.....T',
                'T,,,,,,,,,,,,,,,...T',
                'T,,,,,,,,,,,,,,,...P',
                'T,,,,,,,,,,,,,,,...P',
                'Tgggg,,ggggggggg...T',
                'TgTTg,,ggWWWWgggTTgT',
                'TgggSS,ggWWWWggggggT',
                'TgggSS,,,ggggggMgggT',
                'TggggggggggggggggggT',
                'TTTTTTTTTTTTTTTTTTTT',
            ],
            stadiumArenas: [
                { x: 4,  y: 2,  kind: 'street', badge: 'CALLEJERO', label: 'Estadio Norte de El Atillo' },
                { x: 15, y: 2,  kind: 'xtreme', badge: 'XTREME',    label: 'Estadio Xtreme de El Atillo' },
                { x: 4,  y: 10, kind: 'street', badge: 'CALLEJERO', label: 'Estadio Sur Bajo los Árboles' },
            ],
            portals: [
                { x: 19, y: 6, toMap: 'jerez_plaza', toX: 1, toY: 6, label: 'Plaza del Arenal' },
                { x: 19, y: 7, toMap: 'jerez_plaza', toX: 1, toY: 7, label: 'Plaza del Arenal' },
            ],
            interactables: [
                { x: 4,  y: 2,  type: 'street_stadium', stadium: 'street', label: 'Estadio Norte de El Atillo' },
                { x: 5,  y: 2,  type: 'street_stadium', stadium: 'street', label: 'Estadio Norte de El Atillo' },
                { x: 4,  y: 3,  type: 'street_stadium', stadium: 'street', label: 'Estadio Norte de El Atillo' },
                { x: 5,  y: 3,  type: 'street_stadium', stadium: 'street', label: 'Estadio Norte de El Atillo' },

                { x: 15, y: 2,  type: 'street_stadium', stadium: 'xtreme', label: 'Estadio Xtreme de El Atillo' },
                { x: 16, y: 2,  type: 'street_stadium', stadium: 'xtreme', label: 'Estadio Xtreme de El Atillo' },
                { x: 15, y: 3,  type: 'street_stadium', stadium: 'xtreme', label: 'Estadio Xtreme de El Atillo' },
                { x: 16, y: 3,  type: 'street_stadium', stadium: 'xtreme', label: 'Estadio Xtreme de El Atillo' },

                { x: 4,  y: 10, type: 'street_stadium', stadium: 'street', label: 'Estadio Sur Bajo los Árboles' },
                { x: 5,  y: 10, type: 'street_stadium', stadium: 'street', label: 'Estadio Sur Bajo los Árboles' },
                { x: 4,  y: 11, type: 'street_stadium', stadium: 'street', label: 'Estadio Sur Bajo los Árboles' },
                { x: 5,  y: 11, type: 'street_stadium', stadium: 'street', label: 'Estadio Sur Bajo los Árboles' },

                {
                    x: 15, y: 11, type: 'sign',
                    label: 'Cartel · Jardín Escénico El Atillo',
                    lines: [
                        '🌿 JARDÍN ESCÉNICO EL ATILLO — Zona emblemática de entrenamiento libre de Jerez.',
                        'Acércate a los estadios con Beys girando o a los bladers de la comunidad para retarlos y reclutarlos.',
                        'En la explanada este aguarda el Comandante Vega, referente de El Atillo.',
                    ],
                },
            ],
            roamerWaypoints: [
                { x: 3, y: 6 }, { x: 8, y: 5 }, { x: 12, y: 8 }, { x: 8, y: 11 }, { x: 14, y: 9 },
            ],
        },

        jerez_bodegon: {
            id: 'jerez_bodegon',
            name: 'El Bodegón del Giro',
            subtitle: 'Acto I · Tienda de Contratos y Taller (+0 a +5)',
            theme: 'bodegon',
            stadium: 'street',
            spawn: { x: 10, y: 11 },
            grid: [
                '####################',
                '#wwKKwwwwwwwwwwKKww#',
                '#wwwwwwwwwwwwwwwwww#',
                '#wwKKKKKKwwKKAAKKww#',
                '#wwwwwwwwwwwwwwwwww#',
                '#wwwwwwwwccccccwwww#',
                '#wwKwwwwwccccccwwKw#',
                '#wwKwwwwwccccccwwKw#',
                '#wwwwwwwwwwwwwwwwww#',
                '#wwwwRwwwwwwwwMwwww#',
                '#wwwwwwwwwwwwwwwwww#',
                '#wwwwwwwwwwwwwwwwww#',
                '#wwwwwwwwPPwwwwwwww#',
                '#########PP#########',
            ],
            stadiumArenas: [],
            stationLabels: [
                { x: 5.5, y: 1.8, text: '🛒 TIENDA SBBL', cls: 'station-shop' },
                { x: 14.5, y: 1.8, text: '⚒️ FORJA +0 A +5', cls: 'station-forge' },
                { x: 5, y: 8.8, text: '🔧 REPARAR', cls: 'station-repair' },
            ],
            staffNpcs: [
                {
                    id: 'bodegon_clerk',
                    name: 'Dependiente Mateo',
                    role: 'Tienda de Contratos y Piezas',
                    staffRole: 'shop_clerk',
                    actionType: 'shop_counter',
                    x: 5,
                    y: 2,
                    battleCry: '¡Contratos, Kits y Piezas del Día!',
                },
                {
                    id: 'bodegon_smith',
                    name: 'Maestro Blas',
                    role: 'Forja de Piezas (+0 a +5)',
                    staffRole: 'forge_smith',
                    actionType: 'workshop_anvil',
                    x: 14,
                    y: 2,
                    battleCry: '¡Trae chatarra y templamos tu acero!',
                },
                {
                    id: 'bodegon_tech',
                    name: 'Técnico Rafa',
                    role: 'Reparación de Integridad',
                    staffRole: 'repair_tech',
                    actionType: 'repair_bench',
                    x: 4,
                    y: 9,
                    battleCry: '¡Dejo tus Beys al 100% en un segundo!',
                },
            ],
            portals: [
                { x: 9,  y: 12, toMap: 'jerez_plaza', toX: 4, toY: 4, label: 'Salir a Plaza del Arenal' },
                { x: 10, y: 12, toMap: 'jerez_plaza', toX: 5, toY: 4, label: 'Salir a Plaza del Arenal' },
                { x: 9,  y: 13, toMap: 'jerez_plaza', toX: 4, toY: 4, label: 'Salir a Plaza del Arenal' },
                { x: 10, y: 13, toMap: 'jerez_plaza', toX: 5, toY: 4, label: 'Salir a Plaza del Arenal' },
            ],
            interactables: [
                { x: 4,  y: 3, type: 'shop_counter', label: 'Mostrador de Tienda (Contratos y Kits)' },
                { x: 5,  y: 3, type: 'shop_counter', label: 'Mostrador de Tienda (Contratos y Kits)' },
                { x: 6,  y: 3, type: 'shop_counter', label: 'Mostrador de Tienda (Contratos y Kits)' },
                { x: 13, y: 3, type: 'workshop_anvil', label: 'Yunque del Maestro Herrero (+0 a +5)' },
                { x: 14, y: 3, type: 'workshop_anvil', label: 'Yunque del Maestro Herrero (+0 a +5)' },
                { x: 15, y: 3, type: 'workshop_anvil', label: 'Yunque del Maestro Herrero (+0 a +5)' },
                { x: 5,  y: 9, type: 'repair_bench', label: 'Banco Técnico de Reparación Rápida' },
                {
                    x: 14, y: 9, type: 'sign',
                    label: 'Recetario del Bodegón',
                    lines: [
                        '🍷 EL BODEGÓN DEL GIRO: "Buen acero gaditano y los mejores contratos de la liga."',
                        'En el mostrador izquierdo compras Contratos (Estándar, Pro, Maestro), Kits y Piezas.',
                        'En el yunque derecho fundimos Chatarra para subir tus piezas de +0 hasta +5.',
                    ],
                },
            ],
            roamerWaypoints: [
                { x: 7, y: 7 }, { x: 12, y: 7 },
            ],
        },

        jerez_juez: {
            id: 'jerez_juez',
            name: 'Sede del Juez Curro',
            subtitle: 'Acto I · Arbitraje Oficial SBBL',
            theme: 'hall',
            stadium: 'xtreme',
            spawn: { x: 10, y: 11 },
            grid: [
                '####################',
                '#..#............#..#',
                '#..#...cccccc...#..#',
                '#......cccccc......#',
                '#..M...cccccc...M..#',
                '#......cccccc......#',
                '#......cccccc......#',
                '#..SS..cccccc......#',
                '#..SS..cccccc......#',
                '#......cccccc......#',
                '#........cc........#',
                '#........cc........#',
                '#........PP........#',
                '#########PP#########',
            ],
            stadiumArenas: [
                { x: 3, y: 7, kind: 'xtreme', badge: 'ARBITRAJE', label: 'Estadio de Examen Oficial' },
            ],
            portals: [
                { x: 9,  y: 12, toMap: 'jerez_plaza', toX: 14, toY: 4, label: 'Salir a Plaza del Arenal' },
                { x: 10, y: 12, toMap: 'jerez_plaza', toX: 15, toY: 4, label: 'Salir a Plaza del Arenal' },
                { x: 9,  y: 13, toMap: 'jerez_plaza', toX: 14, toY: 4, label: 'Salir a Plaza del Arenal' },
                { x: 10, y: 13, toMap: 'jerez_plaza', toX: 15, toY: 4, label: 'Salir a Plaza del Arenal' },
            ],
            interactables: [
                { x: 3, y: 7, type: 'street_stadium', stadium: 'xtreme', label: 'Estadio de Examen Oficial' },
                { x: 4, y: 7, type: 'street_stadium', stadium: 'xtreme', label: 'Estadio de Examen Oficial' },
                { x: 3, y: 8, type: 'street_stadium', stadium: 'xtreme', label: 'Estadio de Examen Oficial' },
                { x: 4, y: 8, type: 'street_stadium', stadium: 'xtreme', label: 'Estadio de Examen Oficial' },
                {
                    x: 3, y: 4, type: 'sign',
                    label: 'Código Oficial SBBL',
                    lines: [
                        '⚖️ REGLAMENTO OFICIAL SBBL (3on3 a 4 Puntos):',
                        '• Spin Finish: 1 Punto | Over Finish: 2 Puntos | Burst Finish: 2 Puntos | Xtreme Finish: 3 Puntos.',
                        '• Prohibido repetir piezas (Blade, Ratchet o Bit) entre los 3 Beys activos de tu equipo.',
                    ],
                },
                {
                    x: 16, y: 4, type: 'sign',
                    label: 'Informe sobre el Equipo Aberración',
                    lines: [
                        '⚠️ INFORME CONFIDENCIAL: Los Bladers Descarriados del Equipo Aberración han desplegado Estadios Corruptos y reglas amañadas en las rutas entre provincias.',
                        'Por orden del Consejo SBBL, solo los portadores de los Sellos Reales pueden cruzar las fronteras.',
                    ],
                },
            ],
            roamerWaypoints: [
                { x: 14, y: 8 },
            ],
        },

        jerez_estadio: {
            id: 'jerez_estadio',
            name: 'Estadio Real de Jerez',
            subtitle: 'Acto I · Torneo Oficial por el Sello Real',
            theme: 'stadium',
            stadium: 'xtreme',
            spawn: { x: 1, y: 7 },
            grid: [
                '####################',
                '#..KKKK......KKKK..#',
                '#........cc........#',
                '#...cccccccccc.....#',
                '#...c........c.....#',
                '#...c...SS...c.....#',
                'P,,,c...SS...c.....#',
                'P,,,c........c.....#',
                '#...cccccccccc.....#',
                '#........cc........#',
                '#..R............M..#',
                '#..................#',
                '#..................#',
                '####################',
            ],
            stadiumArenas: [
                { x: 8, y: 5, kind: 'tournament', badge: '🏆 COPA REAL', label: 'Arena Central — Torneo Real de Jerez' },
            ],
            stationLabels: [
                { x: 3, y: 9.8, text: '🔧 BOX TÉCNICO', cls: 'station-repair' },
            ],
            staffNpcs: [
                {
                    id: 'estadio_tech',
                    name: 'Técnica Lucía',
                    role: 'Box de Reparación del Estadio',
                    staffRole: 'repair_tech',
                    actionType: 'repair_bench',
                    x: 2,
                    y: 10,
                    battleCry: '¡Repara tus Beys entre rondas de torneo!',
                },
            ],
            portals: [
                { x: 0, y: 6, toMap: 'jerez_plaza', toX: 18, toY: 6, label: 'Plaza del Arenal' },
                { x: 0, y: 7, toMap: 'jerez_plaza', toX: 18, toY: 7, label: 'Plaza del Arenal' },
            ],
            interactables: [
                { x: 8, y: 5, type: 'tournament_desk', label: 'Arena Central — Torneo Real de Jerez' },
                { x: 9, y: 5, type: 'tournament_desk', label: 'Arena Central — Torneo Real de Jerez' },
                { x: 8, y: 6, type: 'tournament_desk', label: 'Arena Central — Torneo Real de Jerez' },
                { x: 9, y: 6, type: 'tournament_desk', label: 'Arena Central — Torneo Real de Jerez' },
                { x: 3, y: 10, type: 'repair_bench', label: 'Box Técnico (Reparar Integridad)' },
                {
                    x: 16, y: 10, type: 'sign',
                    label: 'Copa Real de Jerez',
                    lines: [
                        '🏆 COPA REAL DE JEREZ — Formato Eliminatorio a 3 Rondas (Cuartos, Semifinal y Gran Final).',
                        '⚠️ En torneos oficiales, tus Beys sufren desgaste de integridad tras cada ronda. ¡Lleva Kits de Reparación!',
                        'El campeón recibe el Sello Real de Jerez y desbloquea el tope de Nivel 25.',
                    ],
                },
            ],
            roamerWaypoints: [
                { x: 5, y: 11 }, { x: 13, y: 11 }, { x: 15, y: 5 },
            ],
        },

        jerez_frontera: {
            id: 'jerez_frontera',
            name: 'Frontera Norte hacia Sevilla',
            subtitle: 'Acto I · Las Murallas del Reino',
            theme: 'frontier',
            stadium: 'corrupt',
            spawn: { x: 10, y: 12 },
            grid: [
                '########GGGG########',
                '########GGGG########',
                '#..#.....,,.....#..#',
                '#..#.....,,.....#..#',
                '#........,,........#',
                '#..SS....,,....M...#',
                '#..SS....,,........#',
                '#..T.....,,.....T..#',
                '#........,,........#',
                '#..T.....,,.....T..#',
                '#........,,........#',
                '#........,,........#',
                '#........PP........#',
                '#########PP#########',
            ],
            stadiumArenas: [
                { x: 3, y: 5, kind: 'corrupt', badge: '🟣 CORRUPTO', label: 'Estadio Corrupto de la Muralla' },
            ],
            portals: [
                { x: 9,  y: 12, toMap: 'jerez_plaza', toX: 9,  toY: 1, label: 'Volver a Plaza del Arenal' },
                { x: 10, y: 12, toMap: 'jerez_plaza', toX: 10, toY: 1, label: 'Volver a Plaza del Arenal' },
                { x: 9,  y: 13, toMap: 'jerez_plaza', toX: 9,  toY: 1, label: 'Volver a Plaza del Arenal' },
                { x: 10, y: 13, toMap: 'jerez_plaza', toX: 10, toY: 1, label: 'Volver a Plaza del Arenal' },
            ],
            interactables: [
                { x: 8,  y: 1, type: 'north_gate', toMap: 'sevilla_alameda', label: 'Portón Real hacia Sevilla (Acto II)' },
                { x: 9,  y: 1, type: 'north_gate', toMap: 'sevilla_alameda', label: 'Portón Real hacia Sevilla (Acto II)' },
                { x: 10, y: 1, type: 'north_gate', toMap: 'sevilla_alameda', label: 'Portón Real hacia Sevilla (Acto II)' },
                { x: 11, y: 1, type: 'north_gate', toMap: 'sevilla_alameda', label: 'Portón Real hacia Sevilla (Acto II)' },
                { x: 3,  y: 5, type: 'street_stadium', stadium: 'corrupt', label: 'Estadio Corrupto de la Muralla' },
                { x: 4,  y: 5, type: 'street_stadium', stadium: 'corrupt', label: 'Estadio Corrupto de la Muralla' },
                { x: 3,  y: 6, type: 'street_stadium', stadium: 'corrupt', label: 'Estadio Corrupto de la Muralla' },
                { x: 4,  y: 6, type: 'street_stadium', stadium: 'corrupt', label: 'Estadio Corrupto de la Muralla' },
                {
                    x: 15, y: 5, type: 'sign',
                    label: 'Inscripción de la Muralla Norte',
                    lines: [
                        '🛡️ MURALLA NORTE DE JEREZ — Ruta Real A-4 hacia Sevilla.',
                        'Las grietas violetas del suelo provienen de los Estadios Corruptos del Equipo Aberración (Multiplicador x1.40).',
                        'Presenta el Sello Real de Jerez ante el Portón cuando el Consejo abra el Acto II.',
                    ],
                },
            ],
            roamerWaypoints: [
                { x: 6, y: 9 }, { x: 14, y: 9 },
            ],
        },

        sevilla_alameda: {
            id: 'sevilla_alameda',
            name: 'Alameda de Hércules (Sevilla)',
            subtitle: 'Acto II · Bastión del Guadalquivir',
            theme: 'plaza',
            stadium: 'xtreme',
            spawn: { x: 10, y: 11 },
            grid: [
                '####################',
                '#..T............T..#',
                '#....WWWW..WWWW....#',
                '#..................#',
                '#..SS..........SS..#',
                '#..SS....,,....SS..#',
                '#........,,........#',
                '#..T.....,,.....T..#',
                '#........,,........#',
                '#........,,........#',
                '#........,,........#',
                '#........,,........#',
                '#........PP........#',
                '#########PP#########',
            ],
            stadiumArenas: [
                { x: 3,  y: 4, kind: 'xtreme', badge: 'XTREME', label: 'Estadio Xtreme Alameda' },
                { x: 15, y: 4, kind: 'xtreme', badge: 'XTREME', label: 'Estadio Xtreme Guadalquivir' },
            ],
            portals: [
                { x: 9,  y: 12, toMap: 'jerez_frontera', toX: 9,  toY: 2, label: 'Frontera de Jerez' },
                { x: 10, y: 12, toMap: 'jerez_frontera', toX: 10, toY: 2, label: 'Frontera de Jerez' },
                { x: 9,  y: 13, toMap: 'jerez_frontera', toX: 9,  toY: 2, label: 'Frontera de Jerez' },
                { x: 10, y: 13, toMap: 'jerez_frontera', toX: 10, toY: 2, label: 'Frontera de Jerez' },
            ],
            interactables: [
                { x: 3,  y: 4, type: 'street_stadium', stadium: 'xtreme', label: 'Estadio Xtreme Alameda' },
                { x: 4,  y: 4, type: 'street_stadium', stadium: 'xtreme', label: 'Estadio Xtreme Alameda' },
                { x: 3,  y: 5, type: 'street_stadium', stadium: 'xtreme', label: 'Estadio Xtreme Alameda' },
                { x: 4,  y: 5, type: 'street_stadium', stadium: 'xtreme', label: 'Estadio Xtreme Alameda' },
                { x: 15, y: 4, type: 'street_stadium', stadium: 'xtreme', label: 'Estadio Xtreme Guadalquivir' },
                { x: 16, y: 4, type: 'street_stadium', stadium: 'xtreme', label: 'Estadio Xtreme Guadalquivir' },
                { x: 15, y: 5, type: 'street_stadium', stadium: 'xtreme', label: 'Estadio Xtreme Guadalquivir' },
                { x: 16, y: 5, type: 'street_stadium', stadium: 'xtreme', label: 'Estadio Xtreme Guadalquivir' },
            ],
            roamerWaypoints: [
                { x: 6, y: 8 }, { x: 13, y: 8 },
            ],
        },
    };

    global.RPG_ACT1_MAPS = {
        MAPS,
        SOLID_TILES,
        COLS: 20,
        ROWS: 14,
        TILE_SIZE: 24,
    };
})(window);
