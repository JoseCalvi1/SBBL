/**
 * SBBL RPG — Acto III: Andalucía Oriental (Córdoba · Puente Romano, Granada · Mirador de San Nicolás, Málaga · Muelle Uno)
 */
(function (global) {
    'use strict';

    if (!global.RPG_ACT1_MAPS || !global.RPG_ACT1_MAPS.MAPS) return;
    const MAPS = global.RPG_ACT1_MAPS.MAPS;

    MAPS.cordoba_puente = {
        id: 'cordoba_puente',
        name: 'Córdoba · Puente Romano',
        subtitle: 'Acto III · El Muro del Califa (Andalucía Oriental)',
        theme: 'plaza',
        stadium: 'xtreme',
        spawn: { x: 2, y: 6 },
        grid: [
            '####################',
            '#WWWWWWWWWWWWWWWWWW#',
            '#WWWWWWWWWWWWWWWWWW#',
            '#T..M..........M..T#',
            '#..SS..........SS..#',
            '#..SS..........SS..#',
            'PP,,,,,,,,,,,,,,,,GG',
            'PP,,,,,,,,,,,,,,,,GG',
            '#........cc........#',
            '#..T.....cc.....T..#',
            '#WWWWWWWWWWWWWWWWWW#',
            '#WWWWWWWWWWWWWWWWWW#',
            '#WWWWWWWWWWWWWWWWWW#',
            '####################',
        ],
        stadiumArenas: [
            { x: 3,  y: 4, kind: 'xtreme', badge: '🏰 MURO CALIFA', label: 'Estadio del Puente Romano' },
            { x: 15, y: 4, kind: 'street', badge: 'CALLEJERO',      label: 'Arena del Guadalquivir' },
        ],
        stationLabels: [
            { x: 17.5, y: 6.5, text: '➡️ GRANADA 🔒', cls: 'portal' },
            { x: 4,    y: 2.9, text: '📜 PUENTE ROMANO', cls: 'station-sign' },
        ],
        portals: [
            { x: 0, y: 6, toMap: 'sevilla_sede', toX: 16, toY: 6, label: 'Oeste: Sede de Sevilla' },
            { x: 1, y: 6, toMap: 'sevilla_sede', toX: 16, toY: 6, label: 'Oeste: Sede de Sevilla' },
            { x: 0, y: 7, toMap: 'sevilla_sede', toX: 16, toY: 7, label: 'Oeste: Sede de Sevilla' },
            { x: 1, y: 7, toMap: 'sevilla_sede', toX: 16, toY: 7, label: 'Oeste: Sede de Sevilla' },
        ],
        interactables: [
            { x: 18, y: 6, type: 'granada_gate', label: 'Paso de Montaña hacia Granada' },
            { x: 19, y: 6, type: 'granada_gate', label: 'Paso de Montaña hacia Granada' },
            { x: 18, y: 7, type: 'granada_gate', label: 'Paso de Montaña hacia Granada' },
            { x: 19, y: 7, type: 'granada_gate', label: 'Paso de Montaña hacia Granada' },
            { x: 3,  y: 4, type: 'street_stadium', stadium: 'xtreme', label: 'Estadio del Puente Romano' },
            { x: 4,  y: 4, type: 'street_stadium', stadium: 'xtreme', label: 'Estadio del Puente Romano' },
            { x: 3,  y: 5, type: 'street_stadium', stadium: 'xtreme', label: 'Estadio del Puente Romano' },
            { x: 4,  y: 5, type: 'street_stadium', stadium: 'xtreme', label: 'Estadio del Puente Romano' },
            { x: 15, y: 4, type: 'street_stadium', stadium: 'street', label: 'Arena del Guadalquivir' },
            { x: 16, y: 4, type: 'street_stadium', stadium: 'street', label: 'Arena del Guadalquivir' },
            {
                x: 4, y: 3, type: 'sign',
                label: 'Placa del Puente Romano',
                lines: [
                    '🏰 PUENTE ROMANO DE CÓRDOBA — Cláusula local: EL MURO DEL CALIFA.',
                    'Los Spin Finish valen 2 puntos y el primer choque reduce el daño de ataque un 20%.',
                ],
            },
            {
                x: 15, y: 3, type: 'sign',
                label: 'Señal hacia Sierra Nevada',
                lines: [
                    '⛰️ RUTA ESTE: Mirador de San Nicolás (Granada). Vence a Maestro Califa para abrir el paso.',
                ],
            },
        ],
        roamerWaypoints: [
            { x: 7, y: 8 }, { x: 13, y: 8 },
        ],
    };

    MAPS.granada_mirador = {
        id: 'granada_mirador',
        name: 'Granada · Mirador de San Nicolás',
        subtitle: 'Acto III · Sierra Nevada y el Duelo del Eclipse',
        theme: 'frontier',
        stadium: 'corrupt',
        spawn: { x: 2, y: 6 },
        grid: [
            '####################',
            '#T..WW........WW..T#',
            '#..................#',
            '#.....cccccccc.....#',
            '#..T..cc.SS.cc..T..#',
            '#.....cc.SS.cc.....#',
            'PP,,,,,,,..,,,,,,,GG',
            'PP,,,,,,,..,,,,,,,GG',
            '#..M............M..#',
            '#..T............T..#',
            '#......WW..WW......#',
            '#..................#',
            '#..................#',
            '####################',
        ],
        stadiumArenas: [
            { x: 9, y: 4, kind: 'corrupt', badge: '💥 ECLIPSE', label: 'Estadio Corrupto del Mirador' },
        ],
        stationLabels: [
            { x: 17.5, y: 6.5, text: '➡️ MÁLAGA 🔒', cls: 'portal' },
            { x: 3,    y: 7.9, text: '⛰️ MIRADOR', cls: 'station-sign' },
        ],
        portals: [
            { x: 0, y: 6, toMap: 'cordoba_puente', toX: 16, toY: 6, label: 'Oeste: Córdoba' },
            { x: 1, y: 6, toMap: 'cordoba_puente', toX: 16, toY: 6, label: 'Oeste: Córdoba' },
            { x: 0, y: 7, toMap: 'cordoba_puente', toX: 16, toY: 7, label: 'Oeste: Córdoba' },
            { x: 1, y: 7, toMap: 'cordoba_puente', toX: 16, toY: 7, label: 'Oeste: Córdoba' },
        ],
        interactables: [
            { x: 18, y: 6, type: 'malaga_gate', label: 'Descenso hacia Málaga · Muelle Uno' },
            { x: 19, y: 6, type: 'malaga_gate', label: 'Descenso hacia Málaga · Muelle Uno' },
            { x: 18, y: 7, type: 'malaga_gate', label: 'Descenso hacia Málaga · Muelle Uno' },
            { x: 19, y: 7, type: 'malaga_gate', label: 'Descenso hacia Málaga · Muelle Uno' },
            { x: 9,  y: 4, type: 'street_stadium', stadium: 'corrupt', label: 'Estadio Corrupto del Mirador' },
            { x: 10, y: 4, type: 'street_stadium', stadium: 'corrupt', label: 'Estadio Corrupto del Mirador' },
            { x: 9,  y: 5, type: 'street_stadium', stadium: 'corrupt', label: 'Estadio Corrupto del Mirador' },
            { x: 10, y: 5, type: 'street_stadium', stadium: 'corrupt', label: 'Estadio Corrupto del Mirador' },
            {
                x: 3, y: 8, type: 'sign',
                label: 'Mirador de San Nicolás',
                lines: [
                    '⛰️ GRANADA — Frente a la Alhambra y Sierra Nevada.',
                    'El aire vibra con la energía del Núcleo Corrupto (+35% Burst Finish). ¡Salva a Dani!',
                ],
            },
            {
                x: 16, y: 8, type: 'sign',
                label: 'Ruta a la Costa del Sol',
                lines: [
                    '🌊 DESCENSO A MÁLAGA (Muelle Uno). Rescata primero a Dani del Núcleo Corrupto.',
                ],
            },
        ],
        roamerWaypoints: [
            { x: 5, y: 11 }, { x: 14, y: 11 },
        ],
    };

    MAPS.malaga_muelle = {
        id: 'malaga_muelle',
        name: 'Málaga · Muelle Uno y Dársena Oeste',
        subtitle: 'Acto III · Arena Costa del Sol y Carguero de Aberración',
        theme: 'stadium',
        stadium: 'xtreme',
        spawn: { x: 2, y: 6 },
        grid: [
            '####################',
            '#..CCC..CCC..CCC...#',
            '#..................#',
            '#..T......,,....SS.#',
            '#.........,,....SS.#',
            '#.........,,.......#',
            'PP,,,,,,,,,,,,,,,,.#',
            'PP,,,,,,,,,,,,,,,,.#',
            '#..M...M...M.......#',
            '#..SS......,,..CCC.#',
            '#..SS......,,......#',
            '#WWWWWWWWWWWWWWWWWW#',
            '#WWWWWWWWWWWWWWWWWW#',
            '####################',
        ],
        stadiumArenas: [
            { x: 16, y: 3, kind: 'xtreme',  badge: '🌊 COSTA SOL',  label: 'Arena Costa del Sol (Regional Málaga)' },
            { x: 3,  y: 9, kind: 'corrupt', badge: '⚓ DÁRSENA',    label: 'Estadio del Carguero (Dársena Oeste)' },
        ],
        stationLabels: [
            { x: 4,  y: 1.0,  text: '🛒 MERCADER MUELLE', cls: 'station-sign' },
            { x: 9,  y: 1.0,  text: '🔨 HERRERO ESPETO',  cls: 'station-sign' },
            { x: 14, y: 1.0,  text: '🔧 TÉCNICA SOL',     cls: 'station-sign' },
            { x: 16, y: 9.0,  text: '🏆 REGIONAL MÁLAGA', cls: 'station-sign' },
            { x: 3,  y: 7.9,  text: '💻 TERM 1',          cls: 'station-sign' },
            { x: 7,  y: 7.9,  text: '💻 TERM 2',          cls: 'station-sign' },
            { x: 11, y: 7.9,  text: '💻 TERM 3',          cls: 'station-sign' },
        ],
        staffNpcs: [
            { id: 'mal_shop',   staffRole: 'shop_clerk',  actionType: 'shop_counter',    name: 'Mercader Muelle', role: 'Tienda Portuaria · Málaga',    x: 4,  y: 2 },
            { id: 'mal_forge',  staffRole: 'forge_smith', actionType: 'workshop_anvil',  name: 'Herrero Espeto',  role: 'Forja de Sierra Nevada (+5)',  x: 9,  y: 2 },
            { id: 'mal_repair', staffRole: 'repair_tech', actionType: 'repair_bench',    name: 'Técnica Sol',     role: 'Reparación Costa del Sol',     x: 14, y: 2 },
            { id: 'mal_desk',   staffRole: 'judge_clerk', actionType: 'tournament_desk', name: 'Mesa Costa Sol',  role: 'Inscripción · Regional Málaga', x: 16, y: 8 },
        ],
        portals: [
            { x: 0, y: 6, toMap: 'granada_mirador', toX: 16, toY: 6, label: 'Oeste: Granada' },
            { x: 1, y: 6, toMap: 'granada_mirador', toX: 16, toY: 6, label: 'Oeste: Granada' },
            { x: 0, y: 7, toMap: 'granada_mirador', toX: 16, toY: 7, label: 'Oeste: Granada' },
            { x: 1, y: 7, toMap: 'granada_mirador', toX: 16, toY: 7, label: 'Oeste: Granada' },
        ],
        interactables: [
            { x: 3,  y: 1, type: 'shop_counter',    label: 'Mercader Muelle (Tienda)' },
            { x: 4,  y: 1, type: 'shop_counter',    label: 'Mercader Muelle (Tienda)' },
            { x: 5,  y: 1, type: 'shop_counter',    label: 'Mercader Muelle (Tienda)' },
            { x: 8,  y: 1, type: 'workshop_anvil',  label: 'Herrero Espeto (Forja +0 a +5)' },
            { x: 9,  y: 1, type: 'workshop_anvil',  label: 'Herrero Espeto (Forja +0 a +5)' },
            { x: 10, y: 1, type: 'workshop_anvil',  label: 'Herrero Espeto (Forja +0 a +5)' },
            { x: 13, y: 1, type: 'repair_bench',    label: 'Técnica Sol (Reparación)' },
            { x: 14, y: 1, type: 'repair_bench',    label: 'Técnica Sol (Reparación)' },
            { x: 15, y: 1, type: 'repair_bench',    label: 'Técnica Sol (Reparación)' },
            { x: 16, y: 3, type: 'tournament_desk', label: 'Torneo de la Costa del Sol (3 Rondas)' },
            { x: 17, y: 3, type: 'tournament_desk', label: 'Torneo de la Costa del Sol (3 Rondas)' },
            { x: 15, y: 9, type: 'tournament_desk', label: 'Inscripción Regional Málaga' },
            { x: 16, y: 9, type: 'tournament_desk', label: 'Inscripción Regional Málaga' },
            { x: 17, y: 9, type: 'tournament_desk', label: 'Inscripción Regional Málaga' },
            { x: 3,  y: 9, type: 'street_stadium', stadium: 'corrupt', label: 'Estadio del Carguero' },
            { x: 4,  y: 9, type: 'street_stadium', stadium: 'corrupt', label: 'Estadio del Carguero' },
            {
                x: 3, y: 8, type: 'cargo_terminal', termKey: 'cargo_term_1',
                label: 'Terminal de Telemetría #1 (Carguero)',
                lines: [
                    '💻 ARCHIVO #1: Registro de frecuencias del Núcleo Corrupto. Patrón de resonancia fabricado con financiación del Consejo Central.',
                ],
            },
            {
                x: 7, y: 8, type: 'cargo_terminal', termKey: 'cargo_term_2',
                label: 'Terminal de Telemetría #2 (Carguero)',
                lines: [
                    '💻 ARCHIVO #2: Lista de bladers retenidos en Espacio Qanat de Sevilla. Todos están a salvo en la bodega B.',
                ],
            },
            {
                x: 11, y: 8, type: 'cargo_terminal', termKey: 'cargo_term_3',
                label: 'Terminal de Telemetría #3 (Carguero)',
                lines: [
                    '💻 ARCHIVO #3: Planos confidenciales de piezas raras y orden de vuelo directo firmada desde Madrid.',
                ],
            },
        ],
        roamerWaypoints: [
            { x: 6, y: 5 }, { x: 13, y: 5 }, { x: 8, y: 10 }, { x: 13, y: 10 },
        ],
    };
})(window);
