/**
 * SBBL RPG — Acto IV: Madrid (Gran Estadio Nacional SBBL) y Barcelona (Pabellón Cero y Arena Oficial Xtreme)
 */
(function (global) {
    'use strict';

    if (!global.RPG_ACT1_MAPS || !global.RPG_ACT1_MAPS.MAPS) return;
    const MAPS = global.RPG_ACT1_MAPS.MAPS;

    MAPS.madrid_nacional = {
        id: 'madrid_nacional',
        name: 'Madrid · Gran Estadio Nacional SBBL',
        subtitle: 'Acto IV · Campeonato Nacional y Palco del Consejo',
        theme: 'hall',
        stadium: 'xtreme',
        spawn: { x: 10, y: 11 },
        grid: [
            '########GGGG########',
            '########GGGG########',
            '#T.WW....cc....WW.T#',
            '#........cc........#',
            '#..SS....cc....SS..#',
            '#..SS....cc....SS..#',
            '#........cc........#',
            '#..CCC...cc...M....#',
            '#........cc........#',
            '#..T.....cc.....T..#',
            '#........cc........#',
            '#........cc........#',
            '#........PP........#',
            '#########PP#########',
        ],
        stadiumArenas: [
            { x: 3,  y: 4, kind: 'tournament', badge: '🏟️ NACIONAL',      label: 'Arena Central · Gran Nacional SBBL' },
            { x: 15, y: 4, kind: 'corrupt',    badge: '👁️ VAR MAESTRO',   label: 'Estadio Corrupto Maestro del Auditor' },
        ],
        stationLabels: [
            { x: 10, y: 1.35, text: '✈️ VUELO → BARCELONA', cls: 'portal' },
            { x: 4,  y: 6.9,  text: '🏆 FASE FINAL NACIONAL', cls: 'station-sign' },
            { x: 14, y: 6.9,  text: '📜 PALCO CENTRAL',       cls: 'station-sign' },
        ],
        staffNpcs: [
            { id: 'mad_desk', staffRole: 'judge_clerk', actionType: 'tournament_desk', name: 'Mesa Nacional Madrid', role: 'Fase Final Nacional (3 Rondas)', x: 4, y: 8 },
        ],
        portals: [
            { x: 9,  y: 12, toMap: 'sevilla_alameda', toX: 10, toY: 3, label: 'Vuelo Sur: Sevilla' },
            { x: 10, y: 12, toMap: 'sevilla_alameda', toX: 10, toY: 3, label: 'Vuelo Sur: Sevilla' },
            { x: 9,  y: 13, toMap: 'sevilla_alameda', toX: 10, toY: 3, label: 'Vuelo Sur: Sevilla' },
            { x: 10, y: 13, toMap: 'sevilla_alameda', toX: 10, toY: 3, label: 'Vuelo Sur: Sevilla' },
        ],
        interactables: [
            { x: 8,  y: 1, type: 'bcn_flight', label: 'Vuelo Urgente a Barcelona (Pabellón Cero)' },
            { x: 9,  y: 1, type: 'bcn_flight', label: 'Vuelo Urgente a Barcelona (Pabellón Cero)' },
            { x: 10, y: 1, type: 'bcn_flight', label: 'Vuelo Urgente a Barcelona (Pabellón Cero)' },
            { x: 11, y: 1, type: 'bcn_flight', label: 'Vuelo Urgente a Barcelona (Pabellón Cero)' },
            { x: 3,  y: 4, type: 'tournament_desk', label: 'Fase Final del Campeonato Nacional' },
            { x: 4,  y: 4, type: 'tournament_desk', label: 'Fase Final del Campeonato Nacional' },
            { x: 3,  y: 7, type: 'tournament_desk', label: 'Inscripción Campeonato Nacional' },
            { x: 4,  y: 7, type: 'tournament_desk', label: 'Inscripción Campeonato Nacional' },
            { x: 5,  y: 7, type: 'tournament_desk', label: 'Inscripción Campeonato Nacional' },
            { x: 15, y: 4, type: 'street_stadium', stadium: 'corrupt', label: 'Estadio Corrupto Maestro' },
            { x: 16, y: 4, type: 'street_stadium', stadium: 'corrupt', label: 'Estadio Corrupto Maestro' },
            {
                x: 14, y: 7, type: 'sign',
                label: 'Placa del Gran Estadio Nacional',
                lines: [
                    '🏟️ GRAN ESTADIO NACIONAL SBBL (MADRID) — Sede del Consejo Central.',
                    'Supera la Fase Final de 3 rondas para enfrentarte a la verdad detrás de las Murallas.',
                ],
            },
        ],
        roamerWaypoints: [
            { x: 7, y: 10 }, { x: 13, y: 10 }, { x: 7, y: 4 }, { x: 13, y: 9 },
        ],
    };

    MAPS.barcelona_pabellon = {
        id: 'barcelona_pabellon',
        name: 'Barcelona · Pabellón Cero y Arena Xtreme',
        subtitle: 'Acto IV · El Origen y La Final que Debió Ser',
        theme: 'frontier',
        stadium: 'xtreme',
        spawn: { x: 10, y: 11 },
        grid: [
            '####################',
            '#..M.....cc.....M..#',
            '#........cc........#',
            '#..SS....cc....SS..#',
            '#..SS....cc....SS..#',
            '#........cc........#',
            '#..T.....cc.....T..#',
            '#........cc........#',
            '#........cc........#',
            '#..WW....cc....WW..#',
            '#........cc........#',
            '#........cc........#',
            '#........PP........#',
            '#########PP#########',
        ],
        stadiumArenas: [
            { x: 3,  y: 3, kind: 'corrupt',    badge: '🛡️ SERVIDORES',  label: 'Sala de Servidores (Pabellón Cero)' },
            { x: 15, y: 3, kind: 'tournament', badge: '👑 ARENA XTREME', label: 'Arena Oficial Xtreme · Epílogo' },
        ],
        stationLabels: [
            { x: 3,  y: 1.1, text: '📺 VAR CENTRAL', cls: 'station-sign' },
            { x: 16, y: 1.1, text: '👑 FINAL LIMPIA', cls: 'station-sign' },
        ],
        portals: [
            { x: 9,  y: 12, toMap: 'madrid_nacional', toX: 10, toY: 3, label: 'Volver a Madrid' },
            { x: 10, y: 12, toMap: 'madrid_nacional', toX: 10, toY: 3, label: 'Volver a Madrid' },
            { x: 9,  y: 13, toMap: 'madrid_nacional', toX: 10, toY: 3, label: 'Volver a Madrid' },
            { x: 10, y: 13, toMap: 'madrid_nacional', toX: 10, toY: 3, label: 'Volver a Madrid' },
        ],
        interactables: [
            { x: 3,  y: 3, type: 'street_stadium', stadium: 'corrupt', label: 'Arena de los Servidores' },
            { x: 4,  y: 3, type: 'street_stadium', stadium: 'corrupt', label: 'Arena de los Servidores' },
            { x: 15, y: 3, type: 'street_stadium', stadium: 'xtreme',  label: 'Arena Oficial Xtreme' },
            { x: 16, y: 3, type: 'street_stadium', stadium: 'xtreme',  label: 'Arena Oficial Xtreme' },
            {
                x: 3, y: 1, type: 'sign',
                label: 'Consola Central del VAR (Pabellón Cero)',
                lines: [
                    '📺 SERVIDOR CENTRAL DEL VAR SBBL — Aquí se guarda la grabación íntegra del torneo de Barcelona.',
                ],
            },
            {
                x: 16, y: 1, type: 'sign',
                label: 'Placa de la Arena Oficial Xtreme',
                lines: [
                    '👑 ARENA OFICIAL XTREME — Sin trampas, sin núcleos corruptos: solo Beyblade puro a 4 puntos.',
                ],
            },
        ],
        roamerWaypoints: [
            { x: 6, y: 10 }, { x: 14, y: 10 }, { x: 8, y: 7 },
        ],
    };
})(window);
