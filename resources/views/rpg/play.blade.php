<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#070b16">
    <title>Jugando · SBBL: Las Murallas del Reino</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&family=VT323&display=swap" rel="stylesheet">

    <style>
        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100dvh;
            overflow: hidden;
            background: #070b16;
            color: #f8fafc;
            font-family: 'VT323', monospace;
            user-select: none;
        }
        .font-pixel { font-family: 'Press Start 2P', monospace; }
        .pixelated {
            image-rendering: -moz-crisp-edges;
            image-rendering: -webkit-crisp-edges;
            image-rendering: pixelated;
            image-rendering: crisp-edges;
        }
        .pixel-box {
            background: rgba(15, 23, 42, 0.96);
            border: 3px solid #cbd5e1;
            box-shadow: 0 0 0 3px #020617, 5px 5px 0 0 #020617;
        }
        .pixel-inset {
            background: rgba(7, 11, 22, 0.9);
            border: 2px solid #334155;
        }
        .pixel-btn {
            font-family: 'Press Start 2P', monospace;
            font-size: 10px;
            line-height: 1.35;
            padding: 9px 12px;
            border: 2px solid #020617;
            box-shadow: inset -2px -2px 0 rgba(0,0,0,0.35), inset 2px 2px 0 rgba(255,255,255,0.22), 3px 3px 0 #020617;
            cursor: pointer;
            touch-action: manipulation;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        .pixel-btn:active { transform: translate(1px, 1px); }
        .pixel-btn:disabled { opacity: 0.45; cursor: not-allowed; }
        .pixel-btn-gold { background: #f59e0b; color: #090d1c; }
        .pixel-btn-cyan { background: #06b6d4; color: #090d1c; }
        .pixel-btn-emerald { background: #10b981; color: #052e16; }
        .pixel-btn-rose { background: #e11d48; color: #fff; }
        .pixel-btn-slate { background: #334155; color: #f8fafc; }
        .pixel-input {
            background: #020617;
            border: 2px solid #475569;
            color: #f8fafc;
            padding: 5px 8px;
            font-family: 'VT323', monospace;
            font-size: 19px;
            outline: none;
        }
        .pixel-check { width: 18px; height: 18px; accent-color: #f59e0b; }

        /* Shell principal 100dvh sin solapamientos en vertical ni horizontal */
        .play-layout {
            display: flex;
            flex-direction: column;
            width: 100%;
            height: 100dvh;
        }
        .play-hud {
            position: relative;
            flex-shrink: 0;
            background: #0b1120;
            border-bottom: 3px solid #334155;
            padding: 6px 10px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            z-index: 35;
        }
        .play-body {
            flex: 1;
            min-height: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            position: relative;
            padding: 6px;
            gap: 8px;
        }
        .canvas-stage {
            position: relative;
            flex: 1;
            min-height: 0;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .canvas-frame {
            position: relative;
            width: min(98vw, calc((100dvh - 76px) * 11 / 10));
            max-width: 100%;
            max-height: 100%;
            aspect-ratio: 11 / 10;
            border: 3px solid #94a3b8;
            box-shadow: 0 0 0 3px #020617, 0 10px 30px rgba(0,0,0,0.8);
            background: #0f172a;
            overflow: hidden;
        }
        #overworld-canvas {
            display: block;
            width: 100%;
            height: 100%;
            touch-action: none;
        }
        /* Capa DOM nítida para carteles, estadios y puestos (sin distorsión pixelada al escalar en PC) */
        .overworld-labels-layer {
            position: absolute;
            inset: 0;
            pointer-events: none;
            z-index: 6;
            overflow: hidden;
        }
        .map-label-pill {
            position: absolute;
            transform: translate(-50%, -100%);
            white-space: nowrap;
            padding: 2px 7px;
            border-radius: 3px;
            background: rgba(2, 6, 23, 0.90);
            border: 1.5px solid #f59e0b;
            color: #fef08a;
            font-family: 'VT323', ui-monospace, monospace;
            font-size: clamp(13px, 1.35vw, 17px);
            line-height: 1.1;
            letter-spacing: 0.02em;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.95);
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.65);
        }
        .map-label-pill.below {
            transform: translate(-50%, 4px);
        }
        .map-label-pill.stadium {
            border-color: #38bdf8;
            color: #e0f2fe;
            background: rgba(8, 20, 42, 0.92);
        }
        .map-label-pill.stadium-corrupt {
            border-color: #c084fc;
            color: #f3e8ff;
            background: rgba(30, 8, 52, 0.92);
        }
        .map-label-pill.station-shop {
            border-color: #60a5fa;
            color: #dbeafe;
            background: rgba(15, 33, 66, 0.93);
        }
        .map-label-pill.station-forge {
            border-color: #fb923c;
            color: #ffedd5;
            background: rgba(58, 22, 10, 0.93);
        }
        .map-label-pill.station-repair {
            border-color: #34d399;
            color: #d1fae5;
            background: rgba(6, 46, 36, 0.93);
        }
        .map-label-pill.station-sign {
            border-color: #eab308;
            color: #fef9c3;
            background: rgba(45, 32, 8, 0.92);
        }
        .npc-name-pill {
            position: absolute;
            transform: translate(-50%, -100%);
            white-space: nowrap;
            padding: 1px 5px;
            border-radius: 3px;
            background: rgba(2, 6, 23, 0.86);
            border: 1px solid #94a3b8;
            color: #f8fafc;
            font-family: 'VT323', ui-monospace, monospace;
            font-size: clamp(12px, 1.15vw, 15px);
            line-height: 1.05;
            text-shadow: 0 1px 1px #000;
        }
        .npc-name-pill.on-fire {
            border-color: #f97316;
            color: #fed7aa;
        }
        .npc-name-pill.boss {
            border-color: #ef4444;
            color: #fecaca;
        }
        .npc-name-pill.friend {
            border-color: #22d3ee;
            color: #cffafe;
        }
        /* En PC y pantallas anchas, viewport panorámico 15:10 con zoom nítido siguiendo al jugador */
        @media (min-width: 768px) {
            .canvas-frame {
                width: min(96vw, calc((100dvh - 112px) * 15 / 10), 1180px);
                aspect-ratio: 15 / 10;
                height: auto;
            }
        }

        /* Controles táctiles flotantes semitransparentes estilo GBA/Switch (sin robar espacio al mapa) */
        .controls-dock {
            position: absolute;
            left: 10px;
            right: 10px;
            bottom: 10px;
            z-index: 15;
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            pointer-events: none;
        }
        .controls-dock.dpad-hidden { display: none !important; }
        .dpad-grid {
            display: grid;
            grid-template-columns: repeat(3, 44px);
            grid-template-rows: repeat(3, 42px);
            gap: 3px;
            pointer-events: auto;
            opacity: 0.78;
        }
        .dpad-btn {
            background: rgba(15, 23, 42, 0.88);
            border: 2px solid #94a3b8;
            box-shadow: 2px 2px 0 #020617;
            color: #f8fafc;
            font-family: 'Press Start 2P', monospace;
            font-size: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            touch-action: none;
        }
        .dpad-btn:active { background: #f59e0b; color: #090d1c; opacity: 1; }
        .action-pad-wrap {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 6px;
            pointer-events: auto;
        }
        .btn-action-a {
            width: 62px;
            height: 62px;
            border-radius: 9999px;
            background: rgba(225, 29, 72, 0.88);
            border: 3px solid #fecdd3;
            box-shadow: 0 4px 0 #881337;
            font-family: 'Press Start 2P', monospace;
            font-size: 16px;
            color: #fff;
            opacity: 0.86;
        }
        .btn-action-a:active { transform: translateY(2px); opacity: 1; }

        @media (hover: hover) and (pointer: fine) and (min-width: 1024px) {
            /* En PC con ratón/teclado ocultamos la cruceta táctil para maximizar el tamaño del mapa */
            .controls-dock { display: none; }
        }
        @media (orientation: landscape) and (max-height: 540px) {
            .canvas-frame {
                width: min(96vw, calc((100dvh - 56px) * 15 / 10));
                aspect-ratio: 15 / 10;
            }
            .controls-dock {
                left: 14px;
                right: 14px;
                bottom: 12px;
            }
            .dpad-grid {
                grid-template-columns: repeat(3, 38px);
                grid-template-rows: repeat(3, 36px);
            }
            .btn-action-a { width: 54px; height: 54px; font-size: 13px; }
        }

        /* Modales */
        .rpg-overlay {
            position: fixed;
            inset: 0;
            z-index: 40;
            background: rgba(2, 6, 23, 0.88);
            padding: 10px;
            align-items: center;
            justify-content: center;
            overflow-y: auto;
        }
        .rpg-overlay-card {
            width: 100%;
            max-height: calc(100dvh - 20px);
            display: flex;
            flex-direction: column;
        }
        .rpg-overlay-body {
            padding: 14px;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }
    </style>
</head>
<body>
    <div class="play-layout">
        {{-- HUD Superior Compacto (1 fila en móvil + menú estilo Game Boy; completo en PC) --}}
        <header class="play-hud flex-nowrap md:flex-wrap py-1.5 px-2 sm:px-3">
            <div class="flex items-center gap-1.5 sm:gap-2.5 min-w-0">
                <a href="{{ route('rpg.index') }}" class="pixel-btn pixel-btn-slate text-[8px] px-2 py-1" title="Volver a Portada">&lt;</a>
                <div class="min-w-0">
                    <div id="hud-map-name" class="font-pixel text-[9px] sm:text-xs text-amber-300 truncate">Plaza del Arenal</div>
                    <div id="hud-map-sub" class="hidden md:block text-sm text-slate-400 leading-none truncate">Acto I · Jerez de la Frontera</div>
                </div>
            </div>

            <div class="flex items-center gap-1 sm:gap-2 text-sm sm:text-base shrink-0">
                <span id="hud-blader-name" class="hidden lg:inline-block font-pixel text-[8px] px-2 py-1 bg-cyan-950/60 border border-cyan-500/40 text-cyan-200"></span>
                <span class="px-1.5 py-0.5 bg-slate-900 border border-slate-700" title="Monedas">🪙<strong id="hud-coins" class="ml-0.5">0</strong></span>
                <span class="px-1.5 py-0.5 bg-slate-900 border border-slate-700" title="Chatarra">⚙️<strong id="hud-scrap" class="ml-0.5">0</strong></span>
                <span class="hidden sm:inline-block px-1.5 py-0.5 bg-slate-900 border border-slate-700" title="Kits">🔧<strong id="hud-kits" class="ml-0.5">0</strong></span>
                <span class="hidden md:inline-block px-1.5 py-0.5 bg-slate-900 border border-amber-500/40 text-amber-300" title="Sellos">🏅<strong id="hud-seals" class="ml-0.5">0</strong></span>
                <span id="hud-save-badge" class="hidden xl:inline-block font-pixel text-[8px] px-2 py-1 bg-slate-900 border border-emerald-500/50 text-emerald-300">☁ NUBE OK</span>

                {{-- Botones completos en PC/Tablet --}}
                <div class="hidden md:flex items-center gap-1.5">
                    <button type="button" onclick="RpgGame.openFastTravelModal()" class="pixel-btn pixel-btn-emerald text-[8px] px-2 py-1.5">🗺️ MAPA</button>
                    <button type="button" onclick="RpgGame.openTeamModal()" class="pixel-btn pixel-btn-cyan text-[8px] px-2 py-1.5">🛡️ EQUIPO</button>
                    <button type="button" onclick="RpgGame.openQuestsModal()" class="pixel-btn pixel-btn-gold text-[8px] px-2 py-1.5">📋 (<span id="hud-quests-count">0/6</span>)</button>
                    <button type="button" id="hud-btn-bracket" onclick="RpgGame.openTournamentBracketModal()" class="hidden pixel-btn pixel-btn-gold text-[8px] px-2 py-1.5">🏆 CUADRO</button>
                    <button type="button" id="hud-btn-national" onclick="RpgGame.openNationalModal()" class="hidden pixel-btn text-[8px] px-2 py-1.5" style="background:#7e22ce;border-color:#d8b4fe;color:#fff;">🇪🇸 NACIONAL</button>
                    <button type="button" onclick="RpgGame.openBeyDexModal()" class="pixel-btn pixel-btn-slate text-[8px] px-2 py-1.5">📖 DEX</button>
                    <button type="button" onclick="RpgGame.openOverlay('modal-play-settings')" class="pixel-btn pixel-btn-slate text-[8px] px-2 py-1.5" title="Ajustes">⚙</button>
                </div>

                {{-- Botón Pantalla Completa (PC + Móvil) --}}
                <button type="button" id="hud-btn-fullscreen" onclick="RpgGame.toggleFullscreen()" class="pixel-btn pixel-btn-slate text-[8px] px-2 py-1.5" title="Pantalla Completa">
                    ⛶
                </button>

                {{-- Botón Menú Compacto solo en Móvil --}}
                <button type="button" onclick="RpgGame.openMobileMenu()" class="md:hidden pixel-btn pixel-btn-gold text-[8px] px-2.5 py-1.5">
                    ☰ MENÚ
                </button>
            </div>
        </header>

        {{-- Sub-barra QoL ultra-compacta: Objetivo activo clicable --}}
        <div onclick="RpgGame.openQuestsModal()"
             class="shrink-0 bg-slate-950/95 border-b border-slate-800 px-2.5 py-0.5 flex items-center justify-between text-xs sm:text-sm text-amber-200 cursor-pointer hover:bg-slate-900 transition">
            <span id="hud-objective-ticker" class="truncate">🎯 Cargando objetivo actual...</span>
            <span class="font-pixel text-[7px] sm:text-[8px] text-cyan-300 shrink-0 ml-2">MISIONES &gt;</span>
        </div>

        {{-- Área Central Overworld + Controles Táctiles Flotantes --}}
        <main class="play-body p-0 sm:p-1">
            <div class="canvas-stage">
                <div class="canvas-frame">
                    <canvas id="overworld-canvas" class="pixelated"></canvas>
                    <div id="overworld-labels-layer" class="overworld-labels-layer" aria-hidden="true"></div>
                </div>

                {{-- Prompt contextual flotante de interacción --}}
                <button type="button" id="hud-interact-hint" onclick="RpgGame.handleActionButton()"
                        class="hidden absolute top-2 left-1/2 -translate-x-1/2 pixel-box px-3 py-1.5 font-pixel text-[9px] text-amber-300 border-amber-400 z-20 shadow-lg">
                </button>

                {{-- Cruceta D-Pad Táctil + Botón A (flotantes semitransparentes en móvil) --}}
                <div id="mobile-controls-bar" class="controls-dock">
                    <div class="dpad-grid">
                        <div></div>
                        <button type="button" data-dpad="up" class="dpad-btn">▲</button>
                        <div></div>
                        <button type="button" data-dpad="left" class="dpad-btn">◀</button>
                        <div class="bg-slate-900/70 border border-slate-700"></div>
                        <button type="button" data-dpad="right" class="dpad-btn">▶</button>
                        <div></div>
                        <button type="button" data-dpad="down" class="dpad-btn">▼</button>
                        <div></div>
                    </div>

                    <div class="action-pad-wrap">
                        <button type="button" onclick="RpgGame.handleActionButton()" class="btn-action-a">A</button>
                    </div>
                </div>

                {{-- Caja de Diálogo 16-bit con Retrato Pixel Art --}}
                <div id="dlg-box" onclick="RpgGame.advanceDialogue()"
                     class="hidden absolute bottom-2 left-2 right-2 mx-auto max-w-2xl pixel-box p-3 z-30 cursor-pointer">
                    <div class="flex items-start gap-2.5 sm:gap-3">
                        <canvas id="dlg-portrait-canvas" width="48" height="64" class="pixelated bg-slate-950 border-2 border-slate-600 shrink-0"></canvas>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span id="dlg-speaker" class="font-pixel text-[9px] sm:text-[10px] text-amber-300 truncate"></span>
                                <span id="dlg-role" class="text-xs sm:text-sm text-cyan-300 truncate"></span>
                            </div>
                            <p id="dlg-text" class="mt-1 text-lg sm:text-2xl text-white leading-snug min-h-[2.4rem]"></p>
                            <div id="dlg-choices" class="hidden mt-2 flex flex-wrap gap-1.5" onclick="event.stopPropagation()"></div>
                            <div class="mt-1.5 flex items-center justify-between gap-2">
                                <span class="font-pixel text-[7px] sm:text-[8px] text-slate-400 animate-pulse">[TOCA / E] ▼</span>
                                <div class="flex items-center gap-1.5">
                                    <button type="button" onclick="event.stopPropagation(); RpgGame.closeDialogue()" class="pixel-btn pixel-btn-slate text-[7px] py-1 px-2">CERRAR</button>
                                    <button type="button" id="dlg-action-btn" onclick="event.stopPropagation()"
                                            class="hidden pixel-btn pixel-btn-gold text-[8px] sm:text-[9px]"></button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    {{-- 0. MENÚ COMPACTO MÓVIL ESTILO GAME BOY --}}
    <div id="modal-mobile-menu" class="rpg-overlay hidden">
        <div class="pixel-box rpg-overlay-card max-w-xs border-amber-400">
            <div class="bg-slate-950 border-b-2 border-slate-700 px-3 py-2.5 flex items-center justify-between">
                <span id="mob-menu-blader" class="font-pixel text-[9px] text-cyan-300 truncate">MENÚ BLADER</span>
                <button type="button" onclick="RpgGame.closeOverlay('modal-mobile-menu')" class="pixel-btn pixel-btn-slate text-[8px]">X</button>
            </div>
            <div class="rpg-overlay-body space-y-2">
                <div class="grid grid-cols-2 gap-1.5 text-center text-sm pixel-inset p-2">
                    <div>🔧 Kits: <strong id="mob-menu-kits" class="text-emerald-300">0</strong></div>
                    <div>🏅 Sellos: <strong id="mob-menu-seals" class="text-amber-300">0</strong></div>
                </div>
                <button type="button" id="mob-btn-bracket" onclick="RpgGame.closeOverlay('modal-mobile-menu'); RpgGame.openTournamentBracketModal();" class="hidden pixel-btn pixel-btn-gold w-full text-[9px] py-2.5">
                    🏆 VER CUADRO DEL TORNEO
                </button>
                <button type="button" id="mob-btn-national" onclick="RpgGame.closeOverlay('modal-mobile-menu'); RpgGame.openNationalModal();" class="hidden pixel-btn w-full text-[9px] py-2.5" style="background:#7e22ce;border-color:#d8b4fe;color:#fff;">
                    🇪🇸 MODO NACIONAL (ENDGAME)
                </button>
                <button type="button" onclick="RpgGame.closeOverlay('modal-mobile-menu'); RpgGame.openTeamModal();" class="pixel-btn pixel-btn-cyan w-full text-[9px] py-2.5">
                    🛡️ EQUIPO 3on3
                </button>
                <button type="button" onclick="RpgGame.closeOverlay('modal-mobile-menu'); RpgGame.openFastTravelModal();" class="pixel-btn pixel-btn-emerald w-full text-[9px] py-2.5">
                    🗺️ MAPA / VIAJE RÁPIDO
                </button>
                <button type="button" onclick="RpgGame.closeOverlay('modal-mobile-menu'); RpgGame.openQuestsModal();" class="pixel-btn pixel-btn-gold w-full text-[9px] py-2.5">
                    📋 MISIONES (<span id="mob-quests-count">0/6</span>)
                </button>
                <button type="button" onclick="RpgGame.closeOverlay('modal-mobile-menu'); RpgGame.openBeyDexModal();" class="pixel-btn pixel-btn-slate w-full text-[9px] py-2.5">
                    📖 BEY-DEX
                </button>
                <button type="button" onclick="RpgGame.closeOverlay('modal-mobile-menu'); RpgGame.openOverlay('modal-play-settings');" class="pixel-btn pixel-btn-slate w-full text-[9px] py-2.5">
                    ⚙ AJUSTES (D-PAD / SONIDO)
                </button>
            </div>
        </div>
    </div>

    {{-- 1. PRÓLOGO ANIMADO: EQUIPO ABERRACIÓN Y LAS MURALLAS DEL REINO --}}
    <div id="modal-prologue" class="rpg-overlay hidden">
        <div class="pixel-box rpg-overlay-card max-w-xl">
            <div class="bg-slate-950 border-b-2 border-slate-700 px-4 py-3 flex items-center justify-between">
                <span class="font-pixel text-xs text-amber-400">PRÓLOGO · LAS MURALLAS DEL REINO</span>
                <button type="button" onclick="RpgGame.finishPrologue()" class="font-pixel text-[9px] text-slate-400 hover:text-white">SALTAR &gt;&gt;</button>
            </div>
            <div class="rpg-overlay-body space-y-3 text-center">
                <canvas id="prologue-canvas" class="pixelated w-full border-2 border-purple-500/60 bg-slate-950 mx-auto"></canvas>
                <p class="text-xl text-slate-200 leading-snug">
                    Tras graves incidentes en un torneo de <strong class="text-purple-300">Barcelona (BCN)</strong> —donde un grupo elitista intentó expulsar a los chavales del estadio y comprar árbitros con dinero— el Consejo Central de la SBBL cerró preventivamente <strong class="text-amber-300">Las Murallas del Reino</strong> para investigar.
                </p>
                <p class="text-xl text-slate-300 leading-snug">
                    Tu viaje comienza en <strong class="text-cyan-300">Jerez de la Frontera</strong>. Un viejo amigo acaba de volver de BCN con noticias inquietantes...
                </p>
                <button type="button" onclick="RpgGame.finishPrologue()" class="pixel-btn pixel-btn-gold w-full">
                    ¡COMENZAR ACTO I: JEREZ!
                </button>
            </div>
        </div>
    </div>

    {{-- 1.b MOTOR DE CINEMÁTICAS PIXEL ART 16-BIT (EVENTOS DE HISTORIA ACTO I) --}}
    <div id="modal-cinematic" class="rpg-overlay hidden bg-black/95">
        <div class="pixel-box rpg-overlay-card max-w-2xl border-amber-400">
            <div class="bg-slate-950 border-b-2 border-slate-700 px-4 py-2.5 flex items-center justify-between gap-2">
                <span id="cin-title" class="font-pixel text-[10px] sm:text-xs text-amber-400 truncate">ESCENA DE HISTORIA</span>
                <div class="flex items-center gap-3 shrink-0">
                    <span id="cin-step-badge" class="font-pixel text-[8px] text-slate-400">1/1</span>
                    <button type="button" onclick="RpgGame.skipCinematic()" class="font-pixel text-[8px] text-slate-400 hover:text-white">SALTAR &gt;&gt;</button>
                </div>
            </div>
            <div class="rpg-overlay-body space-y-3">
                <canvas id="cinematic-canvas" width="320" height="136" class="pixelated w-full border-2 border-slate-700 bg-slate-950 mx-auto"></canvas>
                <div class="pixel-inset p-3 flex items-start gap-3">
                    <canvas id="cin-portrait" width="48" height="64" class="pixelated bg-slate-900 border-2 border-cyan-400/70 shrink-0"></canvas>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <span id="cin-speaker" class="font-pixel text-[10px] text-amber-300"></span>
                            <span id="cin-role" class="text-sm text-cyan-300"></span>
                        </div>
                        <p id="cin-text" class="text-xl text-white leading-snug mt-1 min-h-[54px]"></p>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2">
                    <button type="button" id="cin-next-btn" onclick="RpgGame.advanceCinematic()" class="pixel-btn pixel-btn-gold w-full sm:w-auto">
                        SIGUIENTE ▶
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- 1.c CUADRO VISUAL DEL TORNEO REAL (LLAVE DE 8 BLADERS REALES SBBL) --}}
    <div id="modal-tournament-bracket" class="rpg-overlay hidden bg-black/95">
        <div class="pixel-box rpg-overlay-card max-w-4xl border-amber-400">
            <div class="bg-slate-950 border-b-2 border-slate-700 px-4 py-3 flex items-center justify-between gap-2">
                <div>
                    <div class="font-pixel text-[10px] sm:text-xs text-amber-400">🏆 CUADRO OFICIAL · COPA REAL DE JEREZ</div>
                    <div id="bracket-subtitle" class="text-base text-slate-300 mt-0.5">Eliminatoria directa de 8 Bladers reales de la SBBL · Estadio Xtreme</div>
                </div>
                <button type="button" onclick="RpgGame.closeOverlay('modal-tournament-bracket')" class="pixel-btn pixel-btn-slate text-[8px]">CERRAR</button>
            </div>
            <div class="rpg-overlay-body space-y-3">
                <div id="bracket-integrity-warn" class="hidden pixel-inset p-2.5 border-rose-500 bg-rose-950/50 text-base text-rose-200"></div>
                <div id="bracket-grid" class="grid grid-cols-1 md:grid-cols-3 gap-3"></div>
                <div id="bracket-next-card" class="pixel-inset p-3 border-amber-500/60 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <div>
                        <div id="bracket-next-round" class="font-pixel text-[9px] text-amber-300">RONDA 1/3 · CUARTOS DE FINAL</div>
                        <div id="bracket-next-matchup" class="text-xl text-white"></div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto justify-end">
                        <button type="button" id="bracket-repair-btn" onclick="RpgGame.repairTeamAction()" class="pixel-btn pixel-btn-cyan text-[9px]">
                            🔧 REPARAR EQUIPO
                        </button>
                        <button type="button" id="bracket-fight-btn" onclick="RpgGame.launchCurrentTournamentRound()" class="pixel-btn pixel-btn-gold text-[10px]">
                            ⚔️ ¡AL ESTADIO!
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 2. PANTALLA SPLASH "VS" ANTES DE JEFES / BLADERS DESTACADOS / COMUNIDAD --}}
    <div id="vs-splash" class="rpg-overlay hidden bg-black/95">
        <div class="pixel-box max-w-xl w-full p-5 text-center space-y-4 border-amber-400">
            <div class="grid grid-cols-3 items-center gap-2">
                <div class="flex flex-col items-center">
                    <canvas id="vs-player-canvas" width="72" height="96" class="pixelated bg-slate-900 border-2 border-cyan-400"></canvas>
                    <div id="vs-player-name" class="mt-2 font-pixel text-[10px] text-cyan-300 truncate max-w-full"></div>
                </div>
                <div class="font-pixel text-3xl sm:text-4xl text-amber-400 drop-shadow-[3px_3px_0_#e11d48] animate-bounce">
                    VS
                </div>
                <div class="flex flex-col items-center">
                    <canvas id="vs-enemy-canvas" width="72" height="96" class="pixelated bg-slate-900 border-2 border-rose-500"></canvas>
                    <div id="vs-enemy-name" class="mt-2 font-pixel text-[10px] text-rose-400 truncate max-w-full"></div>
                </div>
            </div>
            <div id="vs-enemy-role" class="font-pixel text-[9px] text-amber-300"></div>
            <div id="vs-enemy-cry" class="pixel-inset p-2.5 text-xl text-white italic"></div>
        </div>
    </div>

    {{-- 3. ARENA INTERACTIVA DE COMBATE TÁCTICO POR TURNOS (PRE-DUELO / GO SHOOT / ARENA VIVA / POST-DUELO) --}}
    <div id="modal-battle" class="rpg-overlay hidden">
        <div class="pixel-box rpg-overlay-card max-w-3xl">
            <div class="bg-slate-950 border-b-2 border-slate-700 px-3 sm:px-4 py-2.5 flex items-center justify-between gap-2 shrink-0">
                <div class="min-w-0">
                    <div id="btl-header-title" class="font-pixel text-[10px] sm:text-xs text-rose-400 truncate">DUELO SBBL</div>
                    <div id="btl-header-sub" class="text-sm sm:text-base text-slate-400 leading-tight truncate"></div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" id="btn-header-instant-auto" onclick="RpgBattleArena.instantAutoFinishActive()"
                            class="hidden pixel-btn pixel-btn-emerald text-[8px] px-2.5 py-1.5" title="Terminar el combate al instante">
                        ⚡ RESOLVER DEL TIRÓN
                    </button>
                    <span class="hidden sm:inline-block font-pixel text-[8px] px-2 py-1 bg-amber-500/20 border border-amber-400 text-amber-300">
                        3on3 · A 4 PTS
                    </span>
                </div>
            </div>

            <div class="rpg-overlay-body space-y-3">
                {{-- FASE 1: PRE-DUELO COMPACTO (CERO SCROLL EN MÓVIL + DETALLES DESPLEGABLES) --}}
                <div id="btl-phase-pre_duel" class="space-y-2.5">
                    <div class="grid grid-cols-2 gap-2 items-center pixel-inset p-2 border-rose-500/40">
                        <div class="flex items-center gap-2 min-w-0">
                            <canvas id="pre-player-avatar" width="40" height="54" class="pixelated bg-slate-900 border-2 border-cyan-400 shrink-0"></canvas>
                            <div class="min-w-0">
                                <div id="pre-player-lvl" class="font-pixel text-[8px] sm:text-[9px] text-cyan-300 truncate">TÚ · NV.1</div>
                                <div class="text-xs text-slate-400">Tu 3on3</div>
                            </div>
                        </div>
                        <div class="flex items-center justify-end gap-2 text-right min-w-0">
                            <div class="min-w-0">
                                <div id="pre-enemy-lvl" class="font-pixel text-[8px] sm:text-[9px] text-rose-300 truncate">RIVAL · NV.1</div>
                                <div id="pre-enemy-region" class="text-xs text-amber-300 truncate">SBBL</div>
                            </div>
                            <canvas id="pre-enemy-avatar" width="40" height="54" class="pixelated bg-slate-900 border-2 border-rose-500 shrink-0"></canvas>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                        <div class="pixel-inset px-2.5 py-1.5 border-amber-500/40">
                            <div id="pre-modifier-title" class="font-pixel text-[8px] text-amber-300"></div>
                            <div id="pre-modifier-desc" class="text-xs sm:text-sm text-slate-300 leading-tight mt-0.5"></div>
                        </div>
                        <div class="pixel-inset px-2.5 py-1.5 border-emerald-500/40">
                            <div class="font-pixel text-[8px] text-emerald-300">🏆 RECOMPENSA</div>
                            <div id="pre-stakes-text" class="text-xs sm:text-sm text-slate-200 leading-tight mt-0.5"></div>
                        </div>
                    </div>

                    {{-- Botón desplegable en móvil para ver Deck Rival + Bey-Lab + Grito sin saturar la pantalla --}}
                    <button type="button" onclick="document.getElementById('pre-details-collapse').classList.toggle('hidden')"
                            class="md:hidden pixel-btn pixel-btn-slate w-full text-[8px] py-1.5">
                        🔍 VER DECK RIVAL Y PISTA BEY-LAB ▾
                    </button>

                    <div id="pre-details-collapse" class="hidden md:block space-y-2">
                        <div class="pixel-inset px-2.5 py-1.5 border-cyan-500/40 bg-cyan-950/20 flex flex-col gap-1">
                            <div id="pre-battle-cry" class="text-sm text-white italic leading-tight"></div>
                            <div id="pre-beylab-hint" class="text-sm text-cyan-200 leading-snug"></div>
                        </div>
                        <div>
                            <div class="font-pixel text-[8px] text-rose-300 mb-1">RIVAL 3on3</div>
                            <div id="pre-enemy-deck" class="grid grid-cols-1 sm:grid-cols-3 gap-2"></div>
                        </div>
                    </div>

                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                            <span class="font-pixel text-[8px] text-amber-300">TU 3on3 (1º · 2º · 3º)</span>
                            <button type="button" id="btn-pre-quick-repair" onclick="RpgBattleArena.quickRepairInPreDuel()"
                                    class="hidden pixel-btn pixel-btn-emerald text-[8px] py-1 px-2">
                                🔧 REPARAR
                            </button>
                        </div>
                        <div id="pre-order-slots" class="grid grid-cols-1 sm:grid-cols-3 gap-2"></div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-700">
                        <button type="button" onclick="RpgBattleArena.closeBattleModal()" class="pixel-btn pixel-btn-slate text-[9px]">
                            RETIRARSE
                        </button>
                        <div class="flex flex-wrap flex-1 justify-end gap-2">
                            <button type="button" id="btn-pre-instant-auto" onclick="RpgBattleArena.instantAutoResolve()"
                                    class="pixel-btn pixel-btn-emerald text-[9px] sm:text-[10px]">
                                ⚡ AUTO (RESULTADO DIRECTO)
                            </button>
                            <button type="button" id="btn-pre-start" onclick="RpgBattleArena.openLaunchPhase(false)"
                                    class="pixel-btn pixel-btn-gold text-[9px] sm:text-[10px]">
                                🎮 DUELO TÁCTICO &gt;
                            </button>
                        </div>
                    </div>
                </div>

                {{-- FASE 2: MINI-JUEGO DE LANZAMIENTO (TOCA EN CUALQUIER ZONA PARA LANZAR) --}}
                <div id="btl-phase-launch" onclick="RpgBattleArena.lockLaunch()" class="hidden space-y-3.5 py-4 text-center cursor-pointer select-none">
                    <div id="launch-bey-label" class="font-pixel text-[10px] text-cyan-300"></div>
                    <div id="launch-mastery-badge" class="inline-block pixel-inset px-3 py-1 text-sm sm:text-base text-emerald-300 border-emerald-500/50"></div>
                    <div class="font-pixel text-base sm:text-xl text-white drop-shadow-[2px_2px_0_#000]">
                        3... 2... 1... <span class="text-amber-400">¡GO SHOOT!</span>
                    </div>

                    {{-- Barra Pixel Art dinámica: la Zona Dorada se ensancha con el nivel de tus piezas --}}
                    <div onclick="RpgBattleArena.lockLaunch()"
                         class="relative mx-auto h-10 w-full max-w-md border-4 border-slate-300 bg-slate-950 cursor-pointer select-none overflow-hidden">
                        <div class="absolute inset-0 bg-rose-950/80"></div>
                        <div id="launch-zone-good" class="absolute top-0 bottom-0 left-[25%] w-[50%] bg-cyan-600/65 border-x-2 border-cyan-300 transition-all"></div>
                        <div id="launch-zone-perfect" class="absolute top-0 bottom-0 left-[43%] w-[14%] bg-amber-400 border-x-2 border-yellow-100 transition-all"></div>
                        <div id="launch-cursor" class="absolute top-0 bottom-0 w-2 -ml-1 bg-white shadow-[0_0_8px_#fff]"></div>
                    </div>

                    <div id="launch-result-badge" class="font-pixel text-[10px] text-amber-300">
                        ¡CLAVA LA ZONA DORADA CENTRAL!
                    </div>

                    <button type="button" id="btn-lock-launch" onclick="RpgBattleArena.lockLaunch()"
                            class="pixel-btn pixel-btn-emerald w-full max-w-md mx-auto py-3 text-xs">
                        🎯 ¡LANZAR AHORA! (TOCA / ESPACIO)
                    </button>
                </div>

                {{-- FASE 3: ESCENA TIPO POKÉMON (MARCADOR CENTRAL VISIBLE + AVATARES + ESTADIO + MANIOBRAS) --}}
                <div id="btl-phase-arena" class="hidden space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2 pixel-inset px-3 py-1.5 border-slate-700 bg-slate-950/90">
                        <div class="flex items-center gap-2">
                            <span class="font-pixel text-[8px] text-cyan-300">TÚ</span>
                            <span id="arena-big-score" class="font-pixel text-sm sm:text-base px-2.5 py-0.5 bg-slate-900 border-2 border-amber-400 text-amber-300">0 - 0</span>
                            <span class="font-pixel text-[8px] text-rose-400">RIVAL</span>
                        </div>
                        <div id="arena-modifier-pill" class="hidden text-xs sm:text-sm text-amber-200 truncate"></div>
                    </div>
                    {{-- Fila Superior (Estilo Pokémon: Telemetría Rival a la izq + Avatar Rival mirando de frente a la der) --}}
                    <div class="grid grid-cols-12 gap-2 items-center">
                        <div class="col-span-9 sm:col-span-10 pixel-inset p-2 space-y-1 border-rose-500/50 bg-rose-950/15">
                            <div class="flex items-center justify-between gap-1">
                                <span id="tel-e-name" class="font-pixel text-[8px] sm:text-[9px] text-rose-300 truncate">RIVAL</span>
                                <span id="arena-enemy-score" class="font-pixel text-[9px] text-rose-300 shrink-0">0 / 4</span>
                            </div>
                            <div id="tel-e-parts" class="text-xs text-amber-200 truncate"></div>
                            <div class="grid grid-cols-3 gap-1.5 text-xs">
                                <div class="flex items-center gap-1">
                                    <span class="text-amber-200">⚡</span>
                                    <div class="flex-1 h-2.5 bg-slate-950 border border-slate-700"><div id="tel-e-rpm-bar" class="h-full bg-amber-400 transition-all" style="width:100%"></div></div>
                                    <span id="tel-e-rpm-val" class="text-[11px]">100%</span>
                                </div>
                                <div class="flex items-center gap-1">
                                    <span class="text-cyan-200">🛡️</span>
                                    <div class="flex-1 h-2.5 bg-slate-950 border border-slate-700"><div id="tel-e-stab-bar" class="h-full bg-cyan-400 transition-all" style="width:100%"></div></div>
                                    <span id="tel-e-stab-val" class="text-[11px]">100%</span>
                                </div>
                                <div class="flex items-center gap-1">
                                    <span class="text-rose-300">🔥</span>
                                    <div class="flex-1 h-2.5 bg-slate-950 border border-slate-700"><div id="tel-e-hype-bar" class="h-full bg-rose-500 transition-all" style="width:0%"></div></div>
                                    <span id="tel-e-hype-val" class="text-[11px]">0%</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-span-3 sm:col-span-2 flex flex-col items-center">
                            <canvas id="arena-enemy-avatar" width="56" height="72" class="pixelated bg-slate-900 border-2 border-rose-500 shadow-lg"></canvas>
                        </div>
                    </div>

                    {{-- Centro: Estadio Pixel Art + Panel de 4 Maniobras --}}
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-center">
                        <div class="md:col-span-7 relative flex flex-col items-center">
                            <canvas id="arena-stadium-canvas" class="pixelated w-full max-w-[380px] border-2 border-slate-600 bg-slate-950"></canvas>
                            <div id="arena-rival-bubble"
                                 class="hidden absolute top-1.5 left-2 right-2 pixel-box px-2.5 py-1 text-sm text-amber-200 border-amber-400 text-center z-10">
                            </div>
                            <div id="arena-finish-banner" class="hidden"></div>
                        </div>

                        <div class="md:col-span-5 space-y-2">
                            <div class="font-pixel text-[8px] text-amber-300">MANIOBRA TÁCTICA</div>
                            <div id="arena-moves-grid" class="grid grid-cols-2 md:grid-cols-1 gap-1.5"></div>
                            <div id="arena-finish-continue-wrap" class="hidden space-y-1.5">
                                <button type="button" id="btn-finish-continue" onclick="RpgBattleArena.confirmFinishContinue()"
                                        class="pixel-btn pixel-btn-emerald w-full py-3 text-xs">
                                    ▶ CONTINUAR &gt;
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Fila Inferior (Estilo Pokémon: Tu Avatar de espaldas a la izq + Tu Telemetría a la der) --}}
                    <div class="grid grid-cols-12 gap-2 items-center">
                        <div class="col-span-3 sm:col-span-2 flex flex-col items-center">
                            <canvas id="arena-player-avatar" width="56" height="72" class="pixelated bg-slate-900 border-2 border-cyan-400 shadow-lg"></canvas>
                        </div>
                        <div class="col-span-9 sm:col-span-10 pixel-inset p-2 space-y-1 border-cyan-500/50 bg-cyan-950/15">
                            <div class="flex items-center justify-between gap-1">
                                <span id="tel-p-name" class="font-pixel text-[8px] sm:text-[9px] text-cyan-300 truncate">TU BEY</span>
                                <span id="arena-player-score" class="font-pixel text-[9px] text-amber-300 shrink-0">0 / 4</span>
                            </div>
                            <div id="tel-p-parts" class="text-xs text-amber-200 truncate"></div>
                            <div class="grid grid-cols-3 gap-1.5 text-xs">
                                <div class="flex items-center gap-1">
                                    <span class="text-amber-200">⚡</span>
                                    <div class="flex-1 h-2.5 bg-slate-950 border border-slate-700"><div id="tel-p-rpm-bar" class="h-full bg-amber-400 transition-all" style="width:100%"></div></div>
                                    <span id="tel-p-rpm-val" class="text-[11px]">100%</span>
                                </div>
                                <div class="flex items-center gap-1">
                                    <span class="text-cyan-200">🛡️</span>
                                    <div class="flex-1 h-2.5 bg-slate-950 border border-slate-700"><div id="tel-p-stab-bar" class="h-full bg-cyan-400 transition-all" style="width:100%"></div></div>
                                    <span id="tel-p-stab-val" class="text-[11px]">100%</span>
                                </div>
                                <div class="flex items-center gap-1">
                                    <span class="text-rose-300">🔥</span>
                                    <div class="flex-1 h-2.5 bg-slate-950 border border-slate-700"><div id="tel-p-hype-bar" class="h-full bg-gradient-to-r from-orange-500 to-rose-500 transition-all" style="width:0%"></div></div>
                                    <span id="tel-p-hype-val" class="text-[11px]">0%</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="arena-combat-feed" class="pixel-inset px-3 py-1.5 text-base sm:text-lg text-slate-200 text-center">
                        Elige tu maniobra para iniciar el choque en el estadio.
                    </div>
                </div>

                {{-- FASE 4: POST-DUELO CON RESULTADO DESTACADO --}}
                <div id="btl-phase-post_duel" class="hidden space-y-3">
                    <div id="post-scoreline" class="text-center"></div>
                    <div id="post-finishes-summary" class="grid grid-cols-1 sm:grid-cols-2 gap-1.5"></div>
                    <div id="post-rewards-box" class="pixel-inset p-3 text-center"></div>
                    <div id="post-recruit-box" class="hidden pixel-inset p-3"></div>
                    <button type="button" id="btn-post-continue" class="pixel-btn pixel-btn-gold w-full">CONTINUAR</button>
                </div>
            </div>
        </div>
    </div>

    {{-- 4. EL BODEGÓN DEL GIRO (TIENDA Y TALLER +0 A +5) --}}
    <div id="modal-bodegon" class="rpg-overlay hidden">
        <div class="pixel-box rpg-overlay-card max-w-2xl">
            <div class="bg-slate-950 border-b-2 border-slate-700 px-4 py-3 flex items-center justify-between">
                <span class="font-pixel text-xs text-amber-300">🍷 EL BODEGÓN DEL GIRO</span>
                <button type="button" onclick="RpgGame.closeOverlay('modal-bodegon')" class="pixel-btn pixel-btn-slate text-[9px]">X</button>
            </div>
            <div class="rpg-overlay-body space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex gap-2">
                        <button type="button" onclick="RpgGame.switchBodegonTab('shop')" class="pixel-btn pixel-btn-gold text-[9px]">TIENDA</button>
                        <button type="button" onclick="RpgGame.switchBodegonTab('workshop')" class="pixel-btn pixel-btn-cyan text-[9px]">TALLER (+0 A +5)</button>
                        <button type="button" onclick="RpgGame.repairTeamAction()" class="pixel-btn pixel-btn-emerald text-[9px]">REPARAR EQUIPO</button>
                    </div>
                    <span id="bodegon-wallet" class="font-pixel text-[9px] text-amber-200"></span>
                </div>

                <div id="bodegon-tab-shop" class="space-y-2">
                    <div id="bodegon-shop-list" class="space-y-2"></div>
                </div>

                <div id="bodegon-tab-workshop" class="hidden space-y-2">
                    <div id="bodegon-workshop-list" class="space-y-2"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- 5. EQUIPO 3on3 (ORDEN 1º, 2º, 3º + NIVELES Y PIEZAS) --}}
    <div id="modal-team" class="rpg-overlay hidden">
        <div class="pixel-box rpg-overlay-card max-w-3xl">
            <div class="bg-slate-950 border-b-2 border-slate-700 px-4 py-3 flex items-center justify-between">
                <span class="font-pixel text-xs text-cyan-300">🛡️ EQUIPO 3on3</span>
                <button type="button" onclick="RpgGame.closeOverlay('modal-team')" class="pixel-btn pixel-btn-slate text-[9px]">X</button>
            </div>
            <div class="rpg-overlay-body space-y-3">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-pixel text-[8px] text-amber-300">ORDEN (1º → 2º → 3º)</span>
                        <div class="flex gap-2">
                            <button type="button" onclick="RpgGame.repairTeamAction()" class="pixel-btn pixel-btn-emerald text-[8px]">🔧 REPARAR</button>
                            <button type="button" onclick="RpgGame.saveActiveTrio()" class="pixel-btn pixel-btn-gold text-[8px]">💾 GUARDAR 3on3</button>
                        </div>
                    </div>
                    <div id="team-trio-preview" class="grid grid-cols-1 sm:grid-cols-3 gap-2"></div>
                    <div id="team-conflict-banner" class="hidden pixel-inset p-2.5 border-rose-500 bg-rose-950/50 text-base text-rose-200"></div>
                </div>

                <div class="pt-2 border-t border-slate-800">
                    <div id="team-recruits-list" class="space-y-2"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- 5.b VENTANA DEDICADA DE MISIONES (FORMATO CHECKLIST CLARO) --}}
    <div id="modal-quests" class="rpg-overlay hidden">
        <div class="pixel-box rpg-overlay-card max-w-2xl">
            <div class="bg-slate-950 border-b-2 border-slate-700 px-4 py-3 flex items-center justify-between">
                <span class="font-pixel text-xs text-amber-300">📋 LISTA DE MISIONES · ACTO I: JEREZ</span>
                <button type="button" onclick="RpgGame.closeOverlay('modal-quests')" class="pixel-btn pixel-btn-slate text-[9px]">X</button>
            </div>
            <div class="rpg-overlay-body space-y-3">
                {{-- Barra de progreso global del Acto I --}}
                <div class="pixel-inset p-3 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="font-pixel text-[9px] text-cyan-300">PROGRESO DEL ACTO I</span>
                        <span id="quests-progress-text" class="font-pixel text-[9px] text-emerald-300">0 / 6 (0%)</span>
                    </div>
                    <div class="w-full h-3 bg-slate-950 border-2 border-slate-700">
                        <div id="quests-progress-bar" class="h-full bg-gradient-to-r from-amber-400 to-emerald-400 transition-all" style="width:0%"></div>
                    </div>
                </div>

                {{-- Pestañas Principales / Secundarias --}}
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" id="btn-tab-q-main" onclick="RpgGame.switchQuestsTab('main')" class="pixel-btn pixel-btn-gold text-[8px] sm:text-[9px]">
                        📜 PRINCIPALES
                    </button>
                    <button type="button" id="btn-tab-q-side" onclick="RpgGame.switchQuestsTab('side')" class="pixel-btn pixel-btn-slate text-[8px] sm:text-[9px]">
                        ⭐ SECUNDARIAS (<span id="side-quests-count">0</span>)
                    </button>
                </div>

                <div id="quests-pane-main" class="space-y-2.5">
                    {{-- Siguiente paso recomendado --}}
                    <div id="quests-next-highlight" class="pixel-inset p-3 border-amber-400 bg-amber-950/20"></div>
                    {{-- Checklist principales (futuras ocultas con ???) --}}
                    <div id="quest-log-list" class="space-y-2"></div>
                </div>

                <div id="quests-pane-side" class="hidden space-y-2">
                    <div id="side-quest-log-list" class="space-y-2"></div>
                </div>

                {{-- Galería de Cinemáticas Desbloqueadas --}}
                <div class="pt-2 border-t border-slate-700 space-y-2">
                    <div class="font-pixel text-[8px] text-cyan-300">🎬 GALERÍA DE ESCENAS DESBLOQUEADAS</div>
                    <div id="quests-cinematics-gallery" class="flex flex-wrap gap-2"></div>
                </div>

                <div class="pt-2 border-t border-slate-700 flex items-center justify-end">
                    <button type="button" onclick="RpgGame.closeOverlay('modal-quests')" class="pixel-btn pixel-btn-gold text-[9px]">
                        CONTINUAR AVENTURA
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- 5.c MAPA DE JEREZ · VIAJE RÁPIDO --}}
    <div id="modal-fast-travel" class="rpg-overlay hidden">
        <div class="pixel-box rpg-overlay-card max-w-xl">
            <div class="bg-slate-950 border-b-2 border-slate-700 px-4 py-3 flex items-center justify-between">
                <span class="font-pixel text-xs text-emerald-300">🗺️ MAPA DE JEREZ · VIAJE RÁPIDO</span>
                <button type="button" onclick="RpgGame.closeOverlay('modal-fast-travel')" class="pixel-btn pixel-btn-slate text-[9px]">X</button>
            </div>
            <div class="rpg-overlay-body space-y-2.5">
                <p class="text-base text-slate-300">Viaja al instante a cualquier distrito que ya hayas descubierto en el Acto I.</p>
                <div id="fast-travel-list" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5"></div>
            </div>
        </div>
    </div>

    {{-- 5.d TABLÓN SE BUSCA · 3 CAZAS DIARIAS --}}
    <div id="modal-bounties" class="rpg-overlay hidden">
        <div class="pixel-box rpg-overlay-card max-w-2xl">
            <div class="bg-slate-950 border-b-2 border-slate-700 px-4 py-3 flex items-center justify-between">
                <span class="font-pixel text-xs text-amber-300">🎯 TABLÓN SE BUSCA · CAZAS DIARIAS</span>
                <button type="button" onclick="RpgGame.closeOverlay('modal-bounties')" class="pixel-btn pixel-btn-slate text-[9px]">X</button>
            </div>
            <div class="rpg-overlay-body space-y-3">
                <div class="pixel-inset px-2.5 py-1.5 border-amber-500/50 bg-amber-950/20 text-sm text-amber-200">
                    📜 <strong>Edicto de Jerez:</strong> Juez Curro → Bodegón → El Atillo → Copa Real → Frontera Norte. (+1 Contrato Estándar por caza).
                </div>
                <div id="bounties-list" class="space-y-2.5"></div>
            </div>
        </div>
    </div>

    {{-- 5.e BEY-DEX / ÁLBUM DE COMUNIDAD SBBL --}}
    <div id="modal-beydex" class="rpg-overlay hidden">
        <div class="pixel-box rpg-overlay-card max-w-2xl">
            <div class="bg-slate-950 border-b-2 border-slate-700 px-4 py-3 flex items-center justify-between">
                <span class="font-pixel text-xs text-cyan-300">📖 BEY-DEX · COLECCIÓN DE BLADERS Y PIEZAS</span>
                <button type="button" onclick="RpgGame.closeOverlay('modal-beydex')" class="pixel-btn pixel-btn-slate text-[9px]">X</button>
            </div>
            <div class="rpg-overlay-body space-y-3">
                <div id="beydex-stats" class="grid grid-cols-3 gap-2 text-center"></div>
                <div id="beydex-list" class="grid grid-cols-1 sm:grid-cols-2 gap-2"></div>
            </div>
        </div>
    </div>

    {{-- 5.f ENDGAME: MODO NACIONAL (LIBRE VS ESPAÑA + DRAFT ESTRATÉGICO POR PUNTOS) --}}
    <div id="modal-national" class="rpg-overlay hidden">
        <div class="pixel-box rpg-overlay-card max-w-3xl border-purple-400">
            <div class="bg-slate-950 border-b-2 border-purple-500/60 px-4 py-3 flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <span class="font-pixel text-[10px] sm:text-xs text-purple-300">🇪🇸 CIRCUITO NACIONAL · ENDGAME</span>
                    <div id="national-subtitle" class="text-xs sm:text-sm text-slate-400">Compite contra toda España o diseña tu 3on3 por presupuesto</div>
                </div>
                <button type="button" onclick="RpgGame.closeOverlay('modal-national')" class="pixel-btn pixel-btn-slate text-[9px] shrink-0">X</button>
            </div>

            <div class="rpg-overlay-body space-y-3">
                {{-- Estado Bloqueado --}}
                <div id="national-locked-box" class="hidden pixel-inset p-4 border-amber-500/60 bg-amber-950/20 text-center space-y-2">
                    <div class="font-pixel text-xs text-amber-300">🔒 MODO NACIONAL BLOQUEADO</div>
                    <p id="national-locked-msg" class="text-base text-slate-200"></p>
                    <div class="text-sm text-slate-400">Completa la historia del último Acto abierto para cruzar las murallas y competir a nivel nacional.</div>
                </div>

                {{-- Contenido Desbloqueado --}}
                <div id="national-unlocked-box" class="hidden space-y-3">
                    {{-- Resumen de marcas --}}
                    <div class="grid grid-cols-3 gap-2 text-center">
                        <div class="pixel-inset p-2">
                            <div class="text-xs text-slate-400">Victorias Libre</div>
                            <div id="nat-stat-free-wins" class="font-pixel text-xs text-cyan-300 mt-0.5">0</div>
                        </div>
                        <div class="pixel-inset p-2">
                            <div class="text-xs text-slate-400">Racha Draft</div>
                            <div id="nat-stat-draft-streak" class="font-pixel text-xs text-purple-300 mt-0.5">0</div>
                        </div>
                        <div class="pixel-inset p-2">
                            <div class="text-xs text-slate-400">Mejor Racha</div>
                            <div id="nat-stat-draft-best" class="font-pixel text-xs text-amber-300 mt-0.5">0</div>
                        </div>
                    </div>

                    {{-- Selector de submodo --}}
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" id="btn-tab-nat-free" onclick="RpgGame.switchNationalTab('free')" class="pixel-btn pixel-btn-gold text-[8px] sm:text-[9px]">
                            🇪🇸 NACIONAL LIBRE
                        </button>
                        <button type="button" id="btn-tab-nat-draft" onclick="RpgGame.switchNationalTab('draft')" class="pixel-btn pixel-btn-slate text-[8px] sm:text-[9px]">
                            ⚖️ DRAFT POR PUNTOS
                        </button>
                    </div>

                    {{-- SUBMODO 1: NACIONAL LIBRE (TU DECK VS TODA ESPAÑA) --}}
                    <div id="nat-pane-free" class="space-y-3">
                        <div class="pixel-inset p-3 border-cyan-500/50 bg-cyan-950/20 space-y-2">
                            <div class="font-pixel text-[9px] text-cyan-300">TU DECK 3on3 VS BLADERS DE TODA ESPAÑA</div>
                            <p class="text-base text-slate-200 leading-snug">
                                Enfréntate con tu equipo actual de la aventura a rivales reales de cualquier provincia de la SBBL (Madrid, Barcelona, Valencia, Sevilla, Cádiz...).
                            </p>
                            <div class="flex flex-wrap items-center gap-2 text-sm text-amber-300">
                                <span>🏆 Recompensas: <strong id="nat-free-mult">x1.35</strong></span>
                                <span>·</span>
                                <span>🏟️ Estadio: <strong>Xtreme / Callejero</strong></span>
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button type="button" id="btn-nat-free-fight" onclick="RpgGame.startNationalFreeBattle()" class="pixel-btn pixel-btn-gold w-full sm:w-auto text-[9px] py-2.5">
                                ⚔️ BUSCAR RIVAL NACIONAL
                            </button>
                        </div>
                    </div>

                    {{-- SUBMODO 2: DRAFT ESTRATÉGICO POR PUNTOS --}}
                    <div id="nat-pane-draft" class="hidden space-y-3">
                        <div class="pixel-inset p-3 border-purple-500/60 bg-purple-950/20 space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-pixel text-[9px] text-purple-300">⚖️ PRESUPUESTO DRAFT</span>
                                <span id="nat-draft-budget-text" class="font-pixel text-[10px] text-emerald-300">0 / 100 PTS</span>
                            </div>
                            <div class="w-full h-3 bg-slate-950 border-2 border-slate-700 overflow-hidden">
                                <div id="nat-draft-budget-bar" class="h-full bg-gradient-to-r from-purple-500 to-cyan-400 transition-all" style="width:0%"></div>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs sm:text-sm text-slate-300">
                                <span>Sin piezas repetidas en el 3on3. Mejora +1/+2/+3 cuesta <strong>4 pts/nivel</strong>. La IA compite con tu mismo presupuesto.</span>
                                <button type="button" onclick="RpgGame.autoFillNationalDraft()" class="pixel-btn pixel-btn-cyan text-[8px] py-1 px-2 shrink-0">
                                    🎲 AUTO-ARMAR
                                </button>
                            </div>
                        </div>

                        {{-- 3 tarjetas de Beys del Draft --}}
                        <div id="nat-draft-slots" class="grid grid-cols-1 sm:grid-cols-3 gap-2.5"></div>

                        <div id="nat-draft-error" class="hidden pixel-inset p-2 border-rose-500 bg-rose-950/30 text-sm text-rose-200"></div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <button type="button" id="btn-nat-draft-tactical" onclick="RpgGame.launchNationalDraft(false)" class="pixel-btn pixel-btn-gold text-[9px] py-2.5">
                                🎮 DUELO TÁCTICO
                            </button>
                            <button type="button" id="btn-nat-draft-auto" onclick="RpgGame.launchNationalDraft(true)" class="pixel-btn pixel-btn-emerald text-[9px] py-2.5">
                                ⚡ AUTO (DEL TIRÓN)
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 6. AJUSTES EN PARTIDA --}}
    <div id="modal-play-settings" class="rpg-overlay hidden">
        <div class="pixel-box rpg-overlay-card max-w-md">
            <div class="bg-slate-950 border-b-2 border-slate-700 px-4 py-3 flex items-center justify-between">
                <span class="font-pixel text-xs text-cyan-300">⚙ AJUSTES EN VIVO</span>
                <button type="button" onclick="RpgGame.closeOverlay('modal-play-settings')" class="pixel-btn pixel-btn-slate text-[9px]">X</button>
            </div>
            <form class="rpg-overlay-body space-y-3" onsubmit="RpgGame.savePlaySettings(event)">
                <label class="pixel-inset p-2.5 flex items-center justify-between">
                    <span class="font-pixel text-[9px]">SONIDO SFX</span>
                    <input type="checkbox" id="play-set-sfx" class="pixel-check" {{ ($userSettings->sfx_enabled ?? true) ? 'checked' : '' }}>
                </label>
                <label class="pixel-inset p-2.5 flex items-center justify-between">
                    <span class="font-pixel text-[9px]">MÚSICA BGM</span>
                    <input type="checkbox" id="play-set-bgm" class="pixel-check" {{ ($userSettings->bgm_enabled ?? true) ? 'checked' : '' }}>
                </label>
                <label class="pixel-inset p-2.5 flex items-center justify-between">
                    <span class="font-pixel text-[9px]">CRUCETA D-PAD TÁCTIL</span>
                    <input type="checkbox" id="play-set-dpad" class="pixel-check" {{ ($userSettings->show_dpad ?? true) ? 'checked' : '' }}>
                </label>
                <div class="pixel-inset p-2.5">
                    <label class="block font-pixel text-[8px] mb-1">VELOCIDAD DE DIÁLOGO</label>
                    <select id="play-set-speed" class="pixel-input w-full">
                        @php $ts = $userSettings->text_speed ?? 'normal'; @endphp
                        <option value="slow" {{ $ts === 'slow' ? 'selected' : '' }}>Lenta</option>
                        <option value="normal" {{ $ts === 'normal' ? 'selected' : '' }}>Normal</option>
                        <option value="fast" {{ $ts === 'fast' ? 'selected' : '' }}>Rápida</option>
                    </select>
                </div>
                <div class="pixel-inset p-2.5">
                    <label class="block font-pixel text-[8px] mb-1">MODO DE COMBATE</label>
                    <select id="play-set-mode" class="pixel-input w-full">
                        @php $bm = $userSettings->default_battle_mode ?? 'tactical'; @endphp
                        <option value="tactical" {{ $bm === 'tactical' ? 'selected' : '' }}>Táctico</option>
                        <option value="auto" {{ $bm === 'auto' ? 'selected' : '' }}>Auto-Rol</option>
                    </select>
                </div>
                <div class="pixel-inset p-2.5">
                    <label class="block font-pixel text-[8px] text-amber-300 mb-1">MI GRITO DE GUERRA (120 MÁX.)</label>
                    <input type="text" id="play-set-cry" maxlength="120" value="{{ $userSettings->battle_cry ?? '' }}" class="pixel-input w-full">
                </div>
                <label class="pixel-inset p-2.5 flex items-center justify-between gap-2">
                    <span class="text-base">Aparecer como cameo en parques/torneos</span>
                    <input type="checkbox" id="play-set-npc" class="pixel-check" {{ ($userSettings->allow_as_npc ?? true) ? 'checked' : '' }}>
                </label>
                <button type="submit" class="pixel-btn pixel-btn-gold w-full">GUARDAR AJUSTES</button>
            </form>
        </div>
    </div>

    <div id="play-toast" class="hidden"></div>

    <script>
        window.RPG_PLAY_BOOT = @json($bootState);
        window.RPG_PLAY_BOOT.routes = {
            save: @json(route('rpg.api.save')),
            roamers: @json(route('rpg.api.roamers')),
            bounties: @json(route('rpg.api.bounties')),
            bountiesChallenge: @json(route('rpg.api.bounties.challenge')),
            shopCatalog: @json(route('rpg.api.shop.catalog')),
            mapTransition: @json(route('rpg.api.map.transition')),
            encounter: @json(route('rpg.api.encounter')),
            challenge: @json(route('rpg.api.encounter.challenge')),
            tournamentBracket: @json(route('rpg.api.tournament-bracket')),
            battleActive: @json(route('rpg.api.battle.active')),
            battleStart: @json(route('rpg.api.battle.start')),
            battleAuto: @json(route('rpg.api.battle.auto')),
            battleRoundTpl: @json(route('rpg.api.battle.round', ['id' => '__ID__'])),
            battleAutoFinishTpl: @json(route('rpg.api.battle.auto-finish', ['id' => '__ID__'])),
            recruitAttempt: @json(route('rpg.api.recruit.attempt')),
            shopBuy: @json(route('rpg.api.shop.buy')),
            workshopUpgrade: @json(route('rpg.api.workshop.upgrade')),
            workshopRepair: @json(route('rpg.api.workshop.repair')),
            teamUpdate: @json(route('rpg.api.team.update')),
            updateSettings: @json(route('rpg.api.settings.update')),
            nationalStatus: @json(route('rpg.api.national.status')),
            nationalFree: @json(route('rpg.api.national.free')),
            nationalDraftStart: @json(route('rpg.api.national.draft.start')),
            nationalDraftAuto: @json(route('rpg.api.national.draft.auto')),
        };
    </script>
    @php
        $viewFallbackVer = @filemtime(__FILE__) ?: '20261210c';
        $rpgJsVer = function (string $rel) use ($viewFallbackVer) {
            $p = public_path($rel);
            return file_exists($p) ? filemtime($p) : $viewFallbackVer;
        };
    @endphp
    <script src="{{ asset('rpg/js/asset-loader.js') }}?v={{ $rpgJsVer('rpg/js/asset-loader.js') }}"></script>
    <script src="{{ asset('rpg/js/act1-maps.js') }}?v={{ $rpgJsVer('rpg/js/act1-maps.js') }}"></script>
    <script src="{{ asset('rpg/js/battle-arena.js') }}?v={{ $rpgJsVer('rpg/js/battle-arena.js') }}"></script>
    <script src="{{ asset('rpg/js/overworld-engine.js') }}?v={{ $rpgJsVer('rpg/js/overworld-engine.js') }}"></script>
</body>
</html>
