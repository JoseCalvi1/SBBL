/**
 * SBBL RPG — Acto II: Sevilla (Alameda de Hércules, Espacio Qanat, Mercado del Guadalquivir y Sede de El Pibe Calavera)
 * Registra los 4 mapas del Acto II sobre window.RPG_ACT1_MAPS.MAPS para reutilizar el motor Overworld 2D.
 */
(function (global) {
    'use strict';

    if (!global.RPG_ACT1_MAPS || !global.RPG_ACT1_MAPS.MAPS) {
        return;
    }

    const MAPS = global.RPG_ACT1_MAPS.MAPS;

    MAPS.sevilla_alameda = {
        id: 'sevilla_alameda',
        name: 'Alameda de Hércules (Sevilla)',
        subtitle: 'Acto II · Paseo Central y Terminal Norte',
        theme: 'plaza',
        stadium: 'xtreme',
        spawn: { x: 10, y: 11 },
        grid: [
            '########GGGG########',
            '########GGGG########',
            '#T.BBB...,,...BBBB.#',
            '#..BDB...,,...BDDB.#',
            '#..,,,...,,...,,,,.#',
            '#T.SS..W.,,..W.M..T#',
            '#..SS..W.,,..W,,,,PP',
            '#,,,,,,,,..,,,,,,,PP',
            '#T.......,,.......T#',
            '#...WW...,,...WW...#',
            '#T.......,,.......T#',
            '#........,,........#',
            '#..T.....PP.....T..#',
            '#########PP#########',
        ],
        stadiumArenas: [
            { x: 3, y: 5, kind: 'xtreme', badge: 'XTREME', label: 'Estadio Alameda de Hércules' },
        ],
        stationLabels: [
            { x: 10, y: 1.35, text: '✈️ AEROPUERTO → MADRID 🔒', cls: 'portal' },
            { x: 4,  y: 2.1,  text: '🛒 MERCADO GUADALQUIVIR', cls: 'portal' },
            { x: 15.5, y: 2.1, text: '💀 SEDE EL PIBE CALAVERA', cls: 'portal' },
            { x: 15, y: 4.9,  text: '📜 ALAMEDA', cls: 'station-sign' },
        ],
        portals: [
            { x: 9,  y: 12, toMap: 'jerez_frontera',  toX: 9,  toY: 2, label: 'Sur: Frontera de Jerez' },
            { x: 10, y: 12, toMap: 'jerez_frontera',  toX: 10, toY: 2, label: 'Sur: Frontera de Jerez' },
            { x: 9,  y: 13, toMap: 'jerez_frontera',  toX: 9,  toY: 2, label: 'Sur: Frontera de Jerez' },
            { x: 10, y: 13, toMap: 'jerez_frontera',  toX: 10, toY: 2, label: 'Sur: Frontera de Jerez' },
            { x: 4,  y: 3,  toMap: 'sevilla_bodegon', toX: 10, toY: 11, label: 'Mercado del Guadalquivir' },
            { x: 18, y: 6,  toMap: 'sevilla_qanat',   toX: 2,  toY: 6, label: 'Este: Estadio Olímpico · Qanat' },
            { x: 19, y: 6,  toMap: 'sevilla_qanat',   toX: 2,  toY: 6, label: 'Este: Estadio Olímpico · Qanat' },
            { x: 18, y: 7,  toMap: 'sevilla_qanat',   toX: 2,  toY: 7, label: 'Este: Estadio Olímpico · Qanat' },
            { x: 19, y: 7,  toMap: 'sevilla_qanat',   toX: 2,  toY: 7, label: 'Este: Estadio Olímpico · Qanat' },
            { x: 15, y: 3,  toMap: 'sevilla_sede',    toX: 10, toY: 11, label: 'Sede de El Pibe Calavera' },
            { x: 16, y: 3,  toMap: 'sevilla_sede',    toX: 10, toY: 11, label: 'Sede de El Pibe Calavera' },
        ],
        interactables: [
            { x: 8,  y: 1, type: 'airport_madrid', label: 'Terminal Aérea hacia Madrid (Final del Mapa)' },
            { x: 9,  y: 1, type: 'airport_madrid', label: 'Terminal Aérea hacia Madrid (Final del Mapa)' },
            { x: 10, y: 1, type: 'airport_madrid', label: 'Terminal Aérea hacia Madrid (Final del Mapa)' },
            { x: 11, y: 1, type: 'airport_madrid', label: 'Terminal Aérea hacia Madrid (Final del Mapa)' },
            { x: 3,  y: 5, type: 'street_stadium', stadium: 'xtreme', label: 'Estadio Alameda de Hércules' },
            { x: 4,  y: 5, type: 'street_stadium', stadium: 'xtreme', label: 'Estadio Alameda de Hércules' },
            { x: 3,  y: 6, type: 'street_stadium', stadium: 'xtreme', label: 'Estadio Alameda de Hércules' },
            { x: 4,  y: 6, type: 'street_stadium', stadium: 'xtreme', label: 'Estadio Alameda de Hércules' },
            {
                x: 15, y: 5, type: 'sign',
                label: 'Placa de la Alameda de Hércules',
                lines: [
                    '🏛️ ALAMEDA DE HÉRCULES — Nexo estratégico de la SBBL en Sevilla.',
                    'Norte: Terminal Aérea a Madrid (Bloqueada) · Este: Espacio Qanat · Oeste: Mercado del Guadalquivir · Noreste: Sede de El Pibe Calavera.',
                ],
            },
        ],
        roamerWaypoints: [
            { x: 6, y: 8 }, { x: 13, y: 8 }, { x: 13, y: 11 },
        ],
    };

    MAPS.sevilla_qanat = {
        id: 'sevilla_qanat',
        name: 'Estadio Olímpico · Espacio Qanat',
        subtitle: 'Acto II · Escenario del Incidente y Regional de Sevilla',
        theme: 'stadium',
        stadium: 'xtreme',
        spawn: { x: 2, y: 6 },
        grid: [
            '####################',
            '#T..WW........WW..T#',
            '#..SS....,,....SS..#',
            '#..SS..M.,,....SS..#',
            '#........,,........#',
            '#....M...,,...M....#',
            'PP,,,,,,,,,,,,,,,,.#',
            'PP,,,,,,,,,,,,,,,,.#',
            '#..T...cccccc...T..#',
            '#......cccccc......#',
            '#.......CCCC.......#',
            '#..T............T..#',
            '#...WW........WW...#',
            '####################',
        ],
        stadiumArenas: [
            { x: 3,  y: 2, kind: 'corrupt', badge: '🟣 ZONA CORRUPTA', label: 'Estadio Corrupto de la Emboscada' },
            { x: 15, y: 2, kind: 'xtreme',  badge: '🏆 REGIONAL',      label: 'Arena Oficial Espacio Qanat' },
        ],
        stationLabels: [
            { x: 7,  y: 3.1,  text: '🔍 BEY ABANDONADO', cls: 'station-sign' },
            { x: 5,  y: 5.1,  text: '🔍 LANZADOR ROTO', cls: 'station-sign' },
            { x: 14, y: 5.1,  text: '🔍 HUELLA CORRUPTA', cls: 'station-sign' },
            { x: 10, y: 10.1, text: '🏆 INSCRIPCIÓN REGIONAL', cls: 'station-sign' },
        ],
        staffNpcs: [
            { id: 'qanat_desk', staffRole: 'judge_clerk', actionType: 'tournament_desk', name: 'Mesa Regional Qanat', role: 'Inscripción · Regional de Sevilla', x: 10, y: 9 },
        ],
        portals: [
            { x: 0, y: 6, toMap: 'sevilla_alameda', toX: 17, toY: 6, label: 'Alameda de Hércules' },
            { x: 1, y: 6, toMap: 'sevilla_alameda', toX: 17, toY: 6, label: 'Alameda de Hércules' },
            { x: 0, y: 7, toMap: 'sevilla_alameda', toX: 17, toY: 7, label: 'Alameda de Hércules' },
            { x: 1, y: 7, toMap: 'sevilla_alameda', toX: 17, toY: 7, label: 'Alameda de Hércules' },
        ],
        interactables: [
            { x: 3,  y: 2, type: 'street_stadium', stadium: 'corrupt', label: 'Estadio Corrupto de la Emboscada' },
            { x: 4,  y: 2, type: 'street_stadium', stadium: 'corrupt', label: 'Estadio Corrupto de la Emboscada' },
            { x: 3,  y: 3, type: 'street_stadium', stadium: 'corrupt', label: 'Estadio Corrupto de la Emboscada' },
            { x: 4,  y: 3, type: 'street_stadium', stadium: 'corrupt', label: 'Estadio Corrupto de la Emboscada' },
            { x: 15, y: 2, type: 'tournament_desk', label: 'Torneo Regional de Sevilla (Espacio Qanat)' },
            { x: 16, y: 2, type: 'tournament_desk', label: 'Torneo Regional de Sevilla (Espacio Qanat)' },
            { x: 15, y: 3, type: 'tournament_desk', label: 'Torneo Regional de Sevilla (Espacio Qanat)' },
            { x: 16, y: 3, type: 'tournament_desk', label: 'Torneo Regional de Sevilla (Espacio Qanat)' },
            { x: 8,  y: 10, type: 'tournament_desk', label: 'Inscripción Regional de Sevilla' },
            { x: 9,  y: 10, type: 'tournament_desk', label: 'Inscripción Regional de Sevilla' },
            { x: 10, y: 10, type: 'tournament_desk', label: 'Inscripción Regional de Sevilla' },
            { x: 11, y: 10, type: 'tournament_desk', label: 'Inscripción Regional de Sevilla' },
            {
                x: 7, y: 3, type: 'qanat_clue', clueKey: 'clue_qanat_bey',
                label: 'Bey Abandonado en el Suelo',
                lines: [
                    '🔍 PISTA ENCONTRADA: Un Beyblade abandonado con el metal agrietado y un extraño brillo violeta.',
                    'Su dueño tuvo que soltarlo a toda prisa cuando la silueta oscura apareció en mitad del torneo.',
                ],
            },
            {
                x: 5, y: 5, type: 'qanat_clue', clueKey: 'clue_qanat_launcher',
                label: 'Lanzador Partido',
                lines: [
                    '🔍 PISTA ENCONTRADA: Un lanzador roto junto a las gradas de Espacio Qanat.',
                    'Alguien intentó detener la emboscada antes de desaparecer junto a la mitad de los bladers de Sevilla.',
                ],
            },
            {
                x: 14, y: 5, type: 'qanat_clue', clueKey: 'clue_qanat_mark',
                label: 'Huella del Estadio Corrupto',
                lines: [
                    '🔍 PISTA ENCONTRADA: Restos de chispas moradas idénticas a las de la Frontera Norte de Jerez.',
                    'Sea quien sea esa silueta oscura, se mueve hacia el Este de Andalucía...',
                ],
            },
        ],
        roamerWaypoints: [
            { x: 4, y: 8 }, { x: 15, y: 8 }, { x: 11, y: 4 }, { x: 15, y: 11 },
        ],
    };

    MAPS.sevilla_bodegon = {
        id: 'sevilla_bodegon',
        name: 'Mercado del Guadalquivir',
        subtitle: 'Acto II · Tienda, Forja Avanzada y Tablón Se Busca',
        theme: 'workshop',
        stadium: 'street',
        spawn: { x: 10, y: 11 },
        grid: [
            '####################',
            '#..................#',
            '#..CCC...CCC...CCC.#',
            '#..................#',
            '#.....cccccccc.....#',
            '#.....cccccccc.....#',
            '#.,,,,,,,,,,,,,,,,.#',
            '#.,,,,,,,,,,,,,,,,.#',
            '#..T..cccccccc..T..#',
            '#...M.cccccccc.M...#',
            '#........,,........#',
            '#........,,........#',
            '#........PP........#',
            '#########PP#########',
        ],
        stationLabels: [
            { x: 4,  y: 1.9, text: '🛒 TIENDA SEVILLA', cls: 'station-sign' },
            { x: 10, y: 1.9, text: '🔨 FORJA +0 A +5', cls: 'station-sign' },
            { x: 16, y: 1.9, text: '🔧 REPARACIÓN', cls: 'station-sign' },
            { x: 4,  y: 8.8, text: '🎯 SE BUSCA', cls: 'station-sign' },
            { x: 15, y: 8.8, text: '📜 GUÍA TRIANA', cls: 'station-sign' },
        ],
        staffNpcs: [
            { id: 'sev_shop',   staffRole: 'shop_clerk',   actionType: 'shop_counter',   name: 'Mercader Triana',  role: 'Tienda de Piezas · Sevilla', x: 4,  y: 1 },
            { id: 'sev_forge',  staffRole: 'forge_smith',  actionType: 'workshop_anvil', name: 'Maestro Forjador', role: 'Yunque del Guadalquivir',    x: 10, y: 1 },
            { id: 'sev_repair', staffRole: 'repair_tech',  actionType: 'repair_bench',   name: 'Técnica Qanat',    role: 'Reparación de Integridad',   x: 16, y: 1 },
        ],
        portals: [
            { x: 9,  y: 12, toMap: 'sevilla_alameda', toX: 4,  toY: 4, label: 'Salir a Alameda de Hércules' },
            { x: 10, y: 12, toMap: 'sevilla_alameda', toX: 4,  toY: 4, label: 'Salir a Alameda de Hércules' },
            { x: 9,  y: 13, toMap: 'sevilla_alameda', toX: 4,  toY: 4, label: 'Salir a Alameda de Hércules' },
            { x: 10, y: 13, toMap: 'sevilla_alameda', toX: 4,  toY: 4, label: 'Salir a Alameda de Hércules' },
        ],
        interactables: [
            { x: 3,  y: 2, type: 'shop_counter',   label: 'Tienda del Guadalquivir' },
            { x: 4,  y: 2, type: 'shop_counter',   label: 'Tienda del Guadalquivir' },
            { x: 5,  y: 2, type: 'shop_counter',   label: 'Tienda del Guadalquivir' },
            { x: 9,  y: 2, type: 'workshop_anvil', label: 'Yunque de Forja (+0 a +5)' },
            { x: 10, y: 2, type: 'workshop_anvil', label: 'Yunque de Forja (+0 a +5)' },
            { x: 11, y: 2, type: 'workshop_anvil', label: 'Yunque de Forja (+0 a +5)' },
            { x: 15, y: 2, type: 'repair_bench',   label: 'Estación de Reparación' },
            { x: 16, y: 2, type: 'repair_bench',   label: 'Estación de Reparación' },
            { x: 17, y: 2, type: 'repair_bench',   label: 'Estación de Reparación' },
            { x: 4,  y: 9, type: 'bounty_board',   label: 'Tablón Se Busca (Cazas Diarias)' },
            {
                x: 15, y: 9, type: 'sign',
                label: 'Tablón del Mercado del Guadalquivir',
                lines: [
                    '🔥 MERCADO DEL GUADALQUIVIR: Forja tus mejores piezas (+3/+4) antes de retar a El Pibe Calavera.',
                    'Los bladers de Sevilla recomiendan revisar siempre la integridad tras el Torneo Regional de Qanat.',
                ],
            },
        ],
        roamerWaypoints: [
            { x: 7, y: 5 }, { x: 12, y: 5 },
        ],
    };

    MAPS.sevilla_sede = {
        id: 'sevilla_sede',
        name: 'Sede de El Pibe Calavera',
        subtitle: 'Acto II · Juez de Sevilla y Salida Este de Andalucía',
        theme: 'hall',
        stadium: 'xtreme',
        spawn: { x: 10, y: 11 },
        grid: [
            '####################',
            '#T.WW..........WW.T#',
            '#......cccccc......#',
            '#......cccccc......#',
            '#......cccccc......#',
            '#..SS..cccccc..M...#',
            '#..SS..cccccc,,,,GG#',
            '#......cccccc,,,,GG#',
            '#..T...cccccc...T..#',
            '#......cccccc......#',
            '#..T.....,,.....T..#',
            '#........,,........#',
            '#........PP........#',
            '#########PP#########',
        ],
        stadiumArenas: [
            { x: 3, y: 5, kind: 'xtreme', badge: '💀 SEDE QANAT', label: 'Estadio Oficial de El Pibe Calavera' },
        ],
        stationLabels: [
            { x: 17.5, y: 6.5, text: '➡️ ESTE ANDALUCÍA 🔒', cls: 'portal' },
            { x: 15,   y: 4.9, text: '🗺️ MAPA SUR', cls: 'station-sign' },
        ],
        portals: [
            { x: 9,  y: 12, toMap: 'sevilla_alameda', toX: 15, toY: 4, label: 'Alameda de Hércules' },
            { x: 10, y: 12, toMap: 'sevilla_alameda', toX: 15, toY: 4, label: 'Alameda de Hércules' },
            { x: 9,  y: 13, toMap: 'sevilla_alameda', toX: 15, toY: 4, label: 'Alameda de Hércules' },
            { x: 10, y: 13, toMap: 'sevilla_alameda', toX: 15, toY: 4, label: 'Alameda de Hércules' },
        ],
        interactables: [
            { x: 17, y: 6, type: 'east_andalucia_gate', label: 'Ruta Este: Córdoba, Granada y Málaga (Acto III)' },
            { x: 18, y: 6, type: 'east_andalucia_gate', label: 'Ruta Este: Córdoba, Granada y Málaga (Acto III)' },
            { x: 17, y: 7, type: 'east_andalucia_gate', label: 'Ruta Este: Córdoba, Granada y Málaga (Acto III)' },
            { x: 18, y: 7, type: 'east_andalucia_gate', label: 'Ruta Este: Córdoba, Granada y Málaga (Acto III)' },
            { x: 3, y: 5, type: 'street_stadium', stadium: 'xtreme', label: 'Estadio de Entrenamiento de la Sede' },
            { x: 4, y: 5, type: 'street_stadium', stadium: 'xtreme', label: 'Estadio de Entrenamiento de la Sede' },
            { x: 3, y: 6, type: 'street_stadium', stadium: 'xtreme', label: 'Estadio de Entrenamiento de la Sede' },
            { x: 4, y: 6, type: 'street_stadium', stadium: 'xtreme', label: 'Estadio de Entrenamiento de la Sede' },
            {
                x: 15, y: 5, type: 'sign',
                label: 'Mapa Estratégico de Andalucía',
                lines: [
                    '🗺️ RUTA ANDALUCÍA ORIENTAL: Córdoba → Granada → Málaga.',
                    'Para cruzar el Portón Este necesitas ganar el Regional de Qanat y superar en combate a El Pibe Calavera.',
                ],
            },
        ],
        roamerWaypoints: [
            { x: 6, y: 10 }, { x: 14, y: 10 },
        ],
    };
})(window);
