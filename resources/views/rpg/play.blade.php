<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#070b16">
    <title>Jugando · SBBL: Las Murallas del Reino</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=Inter:wght@400;500;600;700&family=Rajdhani:wght@600;700&display=swap" rel="stylesheet">

    <style>
        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100dvh;
            overflow: hidden;
            background: radial-gradient(circle at 50% 0%, #0f172a 0%, #050811 75%);
            color: #f1f5f9;
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            user-select: none;
            -webkit-font-smoothing: antialiased;
        }
        .font-epic {
            font-family: 'Cinzel', Georgia, serif;
            letter-spacing: 0.05em;
        }
        .font-pixel {
            font-family: 'Rajdhani', system-ui, sans-serif;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }
        .pixelated,
        #overworld-canvas,
        #dlg-portrait-canvas,
        #cin-canvas,
        #prologue-canvas,
        #pre-player-avatar,
        #pre-enemy-avatar {
            image-rendering: -moz-crisp-edges;
            image-rendering: -webkit-crisp-edges;
            image-rendering: pixelated;
            image-rendering: crisp-edges;
        }
        .pixel-box {
            background: linear-gradient(160deg, rgba(13, 22, 42, 0.90), rgba(6, 11, 24, 0.95));
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(251, 191, 36, 0.42);
            border-radius: 6px;
            box-shadow: 0 12px 34px rgba(0, 0, 0, 0.72), inset 0 1px 0 rgba(255, 255, 255, 0.08);
        }
        .pixel-inset {
            background: rgba(6, 11, 22, 0.76);
            border: 1px solid rgba(148, 163, 184, 0.24);
            border-radius: 5px;
            box-shadow: inset 0 2px 6px rgba(0, 0, 0, 0.45);
        }
        .pixel-btn {
            font-family: 'Rajdhani', system-ui, sans-serif;
            font-weight: 700;
            font-size: 12px;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            line-height: 1.25;
            padding: 8px 12px;
            border-radius: 4px;
            border: 1px solid rgba(255, 255, 255, 0.18);
            box-shadow: 0 3px 10px rgba(0,0,0,0.45), inset 0 1px 0 rgba(255,255,255,0.24);
            cursor: pointer;
            touch-action: manipulation;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: transform 0.12s ease, filter 0.15s ease, box-shadow 0.15s ease;
        }
        .pixel-btn:hover { filter: brightness(1.09); }
        .pixel-btn:active { transform: translateY(1px) scale(0.985); }
        .pixel-btn:disabled { opacity: 0.42; cursor: not-allowed; filter: none; }
        .pixel-btn-gold { background: linear-gradient(180deg, #fcd34d 0%, #d97706 100%); color: #090d1c; border-color: #fde68a; }
        .pixel-btn-cyan { background: linear-gradient(180deg, #38bdf8 0%, #0284c7 100%); color: #04131e; border-color: #7dd3fc; }
        .pixel-btn-emerald { background: linear-gradient(180deg, #34d399 0%, #059669 100%); color: #022015; border-color: #6ee7b7; }
        .pixel-btn-rose { background: linear-gradient(180deg, #fb7185 0%, #be123c 100%); color: #fff; border-color: #fda4af; }
        .pixel-btn-slate { background: linear-gradient(180deg, rgba(51,65,85,0.92), rgba(30,41,59,0.96)); color: #f1f5f9; border-color: rgba(148,163,184,0.36); }
        .pixel-input {
            background: rgba(4, 9, 20, 0.92);
            border: 1px solid rgba(148, 163, 184, 0.35);
            border-radius: 4px;
            color: #f8fafc;
            padding: 6px 9px;
            font-family: 'Inter', system-ui, sans-serif;
            font-size: 14px;
            outline: none;
        }
        .pixel-input:focus { border-color: #fbbf24; }
        .pixel-check { width: 17px; height: 17px; accent-color: #fbbf24; }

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
            background: linear-gradient(180deg, rgba(12, 19, 36, 0.96), rgba(7, 12, 24, 0.94));
            backdrop-filter: blur(8px);
            border-bottom: 1px solid rgba(251, 191, 36, 0.32);
            padding: max(6px, env(safe-area-inset-top)) max(10px, env(safe-area-inset-right)) 6px max(10px, env(safe-area-inset-left));
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            z-index: 35;
        }
        #hud-map-name {
            font-family: 'Cinzel', Georgia, serif;
            letter-spacing: 0.05em;
        }
        .play-body {
            flex: 1;
            min-height: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            position: relative;
            padding: 2px max(2px, env(safe-area-inset-right)) max(2px, env(safe-area-inset-bottom)) max(2px, env(safe-area-inset-left));
            gap: 4px;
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
            width: 100%;
            height: 100%;
            max-width: 100%;
            max-height: 100%;
            border: 1.5px solid rgba(251, 191, 36, 0.38);
            border-radius: 6px;
            box-shadow: 0 14px 40px rgba(0, 0, 0, 0.82), inset 0 0 0 1px rgba(255, 255, 255, 0.06);
            background: #0a101f;
            overflow: hidden;
        }
        /* Efecto Maqueta Tilt-Shift Octopath: 10% superior/inferior con blur, 80% central 100% nítido */
        .tilt-shift-overlay {
            position: absolute;
            inset: 0;
            pointer-events: none;
            z-index: 5;
            background:
                radial-gradient(ellipse at 50% 50%, rgba(0,0,0,0) 62%, rgba(4, 7, 16, 0.40) 100%),
                linear-gradient(180deg, rgba(6, 10, 20, 0.22) 0%, rgba(6, 10, 20, 0) 10%, rgba(6, 10, 20, 0) 90%, rgba(6, 10, 20, 0.26) 100%);
        }
        .tilt-shift-blur {
            position: absolute;
            inset: 0;
            pointer-events: none;
            z-index: 4;
            backdrop-filter: blur(2px);
            -webkit-backdrop-filter: blur(2px);
            mask-image: linear-gradient(180deg, rgba(0,0,0,0.92) 0%, rgba(0,0,0,0) 10%, rgba(0,0,0,0) 90%, rgba(0,0,0,0.92) 100%);
            -webkit-mask-image: linear-gradient(180deg, rgba(0,0,0,0.92) 0%, rgba(0,0,0,0) 10%, rgba(0,0,0,0) 90%, rgba(0,0,0,0.92) 100%);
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
            padding: 2px 8px;
            border-radius: 4px;
            background: rgba(7, 13, 26, 0.84);
            backdrop-filter: blur(6px);
            border: 1px solid rgba(251, 191, 36, 0.65);
            color: #fef3c7;
            font-family: 'Rajdhani', system-ui, sans-serif;
            font-weight: 700;
            font-size: clamp(11px, 1.15vw, 14px);
            line-height: 1.15;
            letter-spacing: 0.04em;
            text-shadow: 0 1px 3px rgba(0, 0, 0, 0.95);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.55);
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
            padding: 1px 6px;
            border-radius: 4px;
            background: rgba(7, 13, 26, 0.82);
            backdrop-filter: blur(4px);
            border: 1px solid rgba(148, 163, 184, 0.55);
            color: #f8fafc;
            font-family: 'Rajdhani', system-ui, sans-serif;
            font-weight: 700;
            font-size: clamp(10px, 1.05vw, 13px);
            line-height: 1.1;
            letter-spacing: 0.03em;
            text-shadow: 0 1px 2px #000;
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.45);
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

        /* Controles táctiles flotantes semitransparentes estilo GBA/Switch (con safe-area para notch/gestos) */
        .controls-dock {
            position: absolute;
            left: max(10px, env(safe-area-inset-left));
            right: max(10px, env(safe-area-inset-right));
            bottom: max(14px, calc(env(safe-area-inset-bottom) + 8px));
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
            background: rgba(11, 19, 36, 0.82);
            backdrop-filter: blur(6px);
            border: 1px solid rgba(148, 163, 184, 0.45);
            border-radius: 5px;
            box-shadow: 0 4px 10px rgba(2, 6, 23, 0.65);
            color: #f8fafc;
            font-family: 'Rajdhani', system-ui, sans-serif;
            font-weight: 700;
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            touch-action: none;
        }
        .dpad-btn:active { background: #fbbf24; color: #090d1c; opacity: 1; }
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
            background: linear-gradient(180deg, rgba(244, 63, 94, 0.92), rgba(159, 18, 57, 0.95));
            border: 2px solid rgba(254, 205, 211, 0.85);
            box-shadow: 0 6px 18px rgba(136, 19, 55, 0.65), inset 0 1px 0 rgba(255,255,255,0.35);
            font-family: 'Cinzel', Georgia, serif;
            font-weight: 800;
            font-size: 20px;
            color: #fff;
            opacity: 0.9;
        }
        .btn-action-a:active { transform: translateY(2px); opacity: 1; }

        @media (hover: hover) and (pointer: fine) and (min-width: 1024px) {
            /* En PC con ratón/teclado ocultamos la cruceta táctil para maximizar el tamaño del mapa */
            .controls-dock { display: none; }
        }
        @media (orientation: landscape) and (max-height: 540px) {
            .canvas-frame {
                width: min(96vw, calc((100dvh - 56px) * 15 / 10));
                height: auto;
                aspect-ratio: 15 / 10;
            }
            .controls-dock {
                left: max(14px, env(safe-area-inset-left));
                right: max(14px, env(safe-area-inset-right));
                bottom: max(12px, calc(env(safe-area-inset-bottom) + 6px));
            }
            .dpad-grid {
                grid-template-columns: repeat(3, 38px);
                grid-template-rows: repeat(3, 36px);
            }
            .btn-action-a { width: 54px; height: 54px; font-size: 13px; }
        }

        /* Modales (respetando notch y barra inferior en móvil/fullscreen) */
        .rpg-overlay {
            position: fixed;
            inset: 0;
            z-index: 40;
            background: rgba(2, 6, 23, 0.88);
            padding: max(10px, env(safe-area-inset-top)) max(10px, env(safe-area-inset-right)) max(12px, env(safe-area-inset-bottom)) max(10px, env(safe-area-inset-left));
            align-items: center;
            justify-content: center;
            overflow-y: auto;
        }
        .rpg-overlay-card {
            width: 100%;
            max-height: calc(100dvh - 22px - env(safe-area-inset-top) - env(safe-area-inset-bottom));
            display: flex;
            flex-direction: column;
        }
        .rpg-overlay-body {
            padding: 14px;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }
        /* Transiciones Clásicas JRPG (persiana horizontal negra 280ms + destello doble de combate 280ms) */
        .map-fade-curtain {
            position: absolute;
            inset: 0;
            background: repeating-linear-gradient(
                180deg,
                #020617 0px,
                #020617 24px,
                #090d16 24px,
                #090d16 48px
            );
            transform: scaleX(0);
            transform-origin: left center;
            opacity: 0;
            pointer-events: none;
            transition: transform 280ms cubic-bezier(0.22, 1, 0.36, 1), opacity 120ms ease;
            z-index: 25;
        }
        .map-fade-curtain.is-fading {
            transform: scaleX(1);
            opacity: 1;
        }
        @keyframes jrpgDoubleFlash {
            0%   { opacity: 0; }
            20%  { opacity: 0.92; }
            42%  { opacity: 0.1; }
            68%  { opacity: 0.95; }
            100% { opacity: 0; }
        }
        .map-fade-curtain.is-battle-flash {
            background: #f8fafc;
            transform: scaleX(1);
            animation: jrpgDoubleFlash 280ms ease-out forwards;
        }
        /* Pulso dorado para Técnica Firma cuando HYPE = 100% */
        @keyframes hypePulseGlow {
            0%, 100% { box-shadow: 0 0 0 2px #fde047, 0 0 12px rgba(250, 204, 21, 0.75); }
            50%      { box-shadow: 0 0 0 3px #f97316, 0 0 20px rgba(249, 115, 22, 0.95); }
        }
        .hype-ready-glow {
            animation: hypePulseGlow 1.05s infinite ease-in-out;
        }
        @keyframes pkmnSlideInLeft {
            0%   { opacity: 0; transform: translateX(-28px); }
            100% { opacity: 1; transform: translateX(0); }
        }
        @keyframes pkmnSlideInRight {
            0%   { opacity: 0; transform: translateX(28px); }
            100% { opacity: 1; transform: translateX(0); }
        }
        .pkmn-slide-left { animation: pkmnSlideInLeft 320ms cubic-bezier(0.22, 1, 0.36, 1) forwards; }
        .pkmn-slide-right { animation: pkmnSlideInRight 320ms cubic-bezier(0.22, 1, 0.36, 1) forwards; }
        /* Fondo de líneas de velocidad arcade para Pantalla VS */
        #vs-splash {
            background-image: repeating-linear-gradient(
                -22deg,
                rgba(2, 6, 23, 0.96) 0px,
                rgba(2, 6, 23, 0.96) 14px,
                rgba(30, 41, 59, 0.92) 14px,
                rgba(30, 41, 59, 0.92) 22px
            );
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

                {{-- Botón Mute Rápido (PC + Móvil) --}}
                <button type="button" id="hud-btn-mute" onclick="RpgGame.toggleQuickMute()" class="pixel-btn pixel-btn-slate text-[8px] px-2 py-1.5" title="Silenciar / Activar Audio">
                    🔊
                </button>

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
                    <div class="tilt-shift-blur" aria-hidden="true"></div>
                    <div class="tilt-shift-overlay" aria-hidden="true"></div>
                    <div id="overworld-labels-layer" class="overworld-labels-layer" aria-hidden="true"></div>
                    <div id="map-fade-curtain" class="map-fade-curtain" aria-hidden="true"></div>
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

                {{-- Caja de Diálogo HD-2D con Retrato 96x96 y Rim-Light --}}
                <div id="dlg-box" onclick="RpgGame.advanceDialogue()"
                     class="hidden absolute left-2 right-2 mx-auto max-w-2xl pixel-box p-3 sm:p-3.5 z-30 cursor-pointer border-amber-400/60"
                     style="bottom: max(10px, calc(env(safe-area-inset-bottom) + 6px));">
                    <div class="flex items-start gap-3">
                        <canvas id="dlg-portrait-canvas" width="96" height="96" class="w-16 h-16 sm:w-24 sm:h-24 rounded-md bg-slate-950 border border-amber-400/60 shadow-lg shrink-0"></canvas>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2 border-b border-slate-700/70 pb-1">
                                <span id="dlg-speaker" class="font-epic text-sm sm:text-base font-bold text-amber-300 truncate"></span>
                                <span id="dlg-role" class="font-pixel text-[10px] sm:text-xs text-cyan-300 truncate"></span>
                            </div>
                            <p id="dlg-text" class="mt-1.5 text-sm sm:text-base text-slate-100 leading-relaxed min-h-[2.6rem]"></p>
                            <div id="dlg-choices" class="hidden mt-2 flex flex-wrap gap-1.5" onclick="event.stopPropagation()"></div>
                            <div class="mt-1.5 flex items-center justify-between gap-2">
                                <span class="font-pixel text-[10px] text-slate-400 animate-pulse">[TOCA / E] ▼</span>
                                <div class="flex items-center gap-1.5">
                                    <button type="button" onclick="event.stopPropagation(); RpgGame.closeDialogue()" class="pixel-btn pixel-btn-slate text-[10px] py-1 px-2.5">CERRAR</button>
                                    <button type="button" id="dlg-action-btn" onclick="event.stopPropagation()"
                                            class="hidden pixel-btn pixel-btn-gold text-[10px] sm:text-xs py-1 px-3"></button>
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
                    Tras ocurrir <strong class="text-purple-300">incidentes muy extraños en un torneo de Barcelona (BCN)</strong> —con reglas de última hora y decisiones arbitrales inexplicables—, el Consejo Central de la SBBL cerró preventivamente <strong class="text-amber-300">Las Murallas del Reino</strong> para investigar qué está pasando.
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
                {{-- FASE 1: PRE-DUELO COMPACTO (CERO SCROLL EN MÓVIL + DETALLES EN POPOVER) --}}
                <div id="btl-phase-pre_duel" class="space-y-2 relative">
                    {{-- Bloque VS + Recompensa en una sola franja --}}
                    <div class="pixel-inset p-2 border-rose-500/40 space-y-1.5">
                        <div class="grid grid-cols-[1fr_auto_1fr] gap-2 items-center">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <canvas id="pre-player-avatar" width="64" height="64" class="w-12 h-12 rounded bg-slate-900 border-2 border-cyan-400 shrink-0 pkmn-slide-left"></canvas>
                                <div class="min-w-0">
                                    <div id="pre-player-lvl" class="font-pixel text-[8px] sm:text-[9px] text-cyan-300 truncate">TÚ · NV.1</div>
                                    <div class="text-xs text-slate-400 leading-none">Tu 3on3</div>
                                </div>
                            </div>

                            <div class="font-pixel text-[9px] text-amber-400 px-1">VS</div>

                            <div class="flex items-center justify-end gap-1.5 text-right min-w-0">
                                <div class="min-w-0">
                                    <div id="pre-enemy-lvl" class="font-pixel text-[8px] sm:text-[9px] text-rose-300 truncate">RIVAL · NV.1</div>
                                    <div id="pre-enemy-region" class="text-xs text-amber-300 truncate leading-none">SBBL</div>
                                </div>
                                <canvas id="pre-enemy-avatar" width="64" height="64" class="w-12 h-12 rounded bg-slate-900 border-2 border-rose-500 shrink-0 pkmn-slide-right"></canvas>
                            </div>
                        </div>

                        <div class="pt-1 border-t border-slate-800 flex flex-wrap items-center justify-between gap-1.5 text-xs">
                            <span id="pre-stakes-text" class="text-emerald-300 font-semibold leading-tight"></span>
                            <button type="button" onclick="RpgBattleArena.openRivalInfo()"
                                    class="pixel-btn pixel-btn-slate text-[8px] py-1 px-2 shrink-0">
                                🔍 RIVAL / BEY-LAB
                            </button>
                        </div>
                    </div>

                    {{-- Cláusula de combate (discreta si es estándar; destacada si hay modificador) --}}
                    <div id="pre-modifier-box" class="pixel-inset px-2.5 py-1.5 border-amber-500/40">
                        <div class="flex items-center justify-between gap-2">
                            <div id="pre-modifier-title" class="font-pixel text-[8px] text-amber-300"></div>
                            <span id="pre-modifier-badge" class="hidden font-pixel text-[7px] px-1.5 py-0.5 border border-amber-400 text-amber-200 bg-amber-950/50">CLÁUSULA</span>
                        </div>
                        <div id="pre-modifier-desc" class="text-xs text-slate-300 leading-tight mt-0.5"></div>
                    </div>

                    {{-- Tu 3on3 en 3 filas compactas (1º · 2º · 3º) --}}
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-1.5 mb-1">
                            <span class="font-pixel text-[8px] text-amber-300">TU 3on3 (ORDEN DE SALIDA)</span>
                            <button type="button" id="btn-pre-quick-repair" onclick="RpgBattleArena.quickRepairInPreDuel()"
                                    class="hidden pixel-btn pixel-btn-emerald text-[8px] py-1 px-2">
                                🔧 REPARAR
                            </button>
                        </div>
                        <div id="pre-order-slots" class="grid grid-cols-1 md:grid-cols-3 gap-1.5"></div>
                    </div>

                    {{-- Botonera fija abajo --}}
                    <div class="flex items-center justify-between gap-1.5 pt-2 border-t border-slate-700">
                        <button type="button" onclick="RpgBattleArena.closeBattleModal()" class="pixel-btn pixel-btn-slate text-[8px] sm:text-[9px] px-2.5 py-2 shrink-0">
                            SALIR
                        </button>
                        <div class="flex flex-1 justify-end gap-1.5">
                            <button type="button" id="btn-pre-instant-auto" onclick="RpgBattleArena.instantAutoResolve()"
                                    class="pixel-btn pixel-btn-emerald text-[8px] sm:text-[9px] px-2.5 py-2">
                                ⚡ AUTO
                            </button>
                            <button type="button" id="btn-pre-start" onclick="RpgBattleArena.openLaunchPhase(false)"
                                    class="pixel-btn pixel-btn-gold text-[8px] sm:text-[9px] px-3 py-2">
                                🎮 COMBATIR &gt;
                            </button>
                        </div>
                    </div>

                    {{-- Popover flotante: Deck Rival + Grito + Pista Bey-Lab --}}
                    <div id="modal-pre-rival-info" class="hidden absolute inset-0 z-30 bg-slate-950/95 border-2 border-cyan-500 p-3 flex flex-col justify-between gap-2 overflow-y-auto">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between border-b border-slate-700 pb-1.5">
                                <span class="font-pixel text-[9px] text-cyan-300">🔍 ANÁLISIS RIVAL Y BEY-LAB</span>
                                <button type="button" onclick="RpgBattleArena.closeRivalInfo()" class="pixel-btn pixel-btn-rose text-[8px] px-2 py-1">✕</button>
                            </div>
                            <div class="pixel-inset px-2.5 py-1.5 border-cyan-500/40 bg-cyan-950/20 space-y-1">
                                <div id="pre-battle-cry" class="text-sm text-white italic leading-tight"></div>
                                <div id="pre-beylab-hint" class="text-sm text-cyan-200 leading-snug"></div>
                            </div>
                            <div>
                                <div class="font-pixel text-[8px] text-rose-300 mb-1">DECK RIVAL 3on3</div>
                                <div id="pre-enemy-deck" class="grid grid-cols-1 sm:grid-cols-3 gap-1.5"></div>
                            </div>
                        </div>
                        <button type="button" onclick="RpgBattleArena.closeRivalInfo()" class="pixel-btn pixel-btn-slate w-full text-[8px] py-1.5">VOLVER AL DUELO</button>
                    </div>

                    {{-- Popover flotante: Detalle técnico de un Bey propio (Stats + Pasiva) --}}
                    <div id="modal-pre-bey-detail" class="hidden absolute inset-x-2 top-1/2 -translate-y-1/2 z-30 bg-slate-950/95 border-2 border-amber-400 p-3 space-y-2 shadow-2xl">
                        <div class="flex items-center justify-between border-b border-slate-700 pb-1">
                            <span id="pre-bey-detail-title" class="font-pixel text-[9px] text-amber-300 truncate">BEY</span>
                            <button type="button" onclick="RpgBattleArena.closePreBeyDetail()" class="pixel-btn pixel-btn-rose text-[8px] px-2 py-0.5">✕</button>
                        </div>
                        <div id="pre-bey-detail-body" class="text-sm text-slate-200 space-y-1.5"></div>
                    </div>
                </div>

                {{-- FASE 2: MINI-JUEGO DE LANZAMIENTO CON CUENTA ATRÁS "3, 2, 1, ¡GO SHOOT!" --}}
                <div id="btl-phase-launch" onclick="RpgBattleArena.lockLaunch()" class="hidden space-y-3 py-4 text-center cursor-pointer select-none">
                    <div id="launch-bey-label" class="font-pixel text-[10px] text-cyan-300"></div>
                    <div id="launch-mastery-badge" class="inline-block pixel-inset px-3 py-1 text-xs sm:text-sm text-emerald-300 border-emerald-500/50"></div>
                    <div id="launch-countdown-display" class="font-pixel text-xl sm:text-2xl text-amber-300 drop-shadow-[2px_2px_0_#000] transition-transform duration-150">
                        3...
                    </div>

                    {{-- Barra de Lanzamiento: Zona Verde Central = 100% Stamina (+ Overdrive Blader) --}}
                    <div onclick="RpgBattleArena.lockLaunch()"
                         class="relative mx-auto h-10 w-full max-w-md border-4 border-slate-300 bg-slate-950 cursor-pointer select-none overflow-hidden">
                        <div class="absolute inset-0 bg-rose-950/80"></div>
                        <div id="launch-zone-good" class="absolute top-0 bottom-0 left-[25%] w-[50%] bg-amber-500/55 border-x-2 border-amber-300 transition-all"></div>
                        <div id="launch-zone-perfect" class="absolute top-0 bottom-0 left-[43%] w-[14%] bg-emerald-400 border-x-2 border-emerald-100 shadow-[0_0_12px_rgba(52,211,153,0.75)] transition-all"></div>
                        <div id="launch-cursor" class="absolute top-0 bottom-0 w-2 -ml-1 bg-white shadow-[0_0_8px_#fff]"></div>
                    </div>

                    <div id="launch-result-badge" class="font-pixel text-[10px] text-amber-300">
                        ESPERA AL ¡GO SHOOT! Y CLAVA LA ZONA VERDE (100% STAMINA)
                    </div>

                    <button type="button" id="btn-lock-launch" onclick="RpgBattleArena.lockLaunch()"
                            class="pixel-btn pixel-btn-emerald w-full max-w-md mx-auto py-3 text-xs">
                        ⏳ PREPÁRATE... 3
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
                            <div class="flex items-center justify-between gap-1">
                                <div id="tel-e-parts" class="text-xs text-amber-200 truncate"></div>
                                <span id="tel-e-secret" class="hidden text-[10px] px-1.5 py-0.5 rounded bg-purple-950/90 border border-purple-400 text-purple-200 font-semibold shrink-0"></span>
                            </div>
                            <div class="grid grid-cols-3 gap-1.5 text-xs">
                                <div class="flex items-center gap-1" title="Stamina (HP del Bey)">
                                    <span class="text-emerald-300">⚡</span>
                                    <div class="flex-1 h-2.5 bg-slate-950 border border-slate-700"><div id="tel-e-rpm-bar" class="h-full bg-emerald-400 transition-all" style="width:100%"></div></div>
                                    <span id="tel-e-rpm-val" class="text-[11px] font-semibold text-emerald-200 shrink-0">100 HP</span>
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
                            <div class="flex items-center justify-between gap-1">
                                <div id="tel-p-parts" class="text-xs text-amber-200 truncate"></div>
                                <span id="tel-p-secret" class="hidden text-[10px] px-1.5 py-0.5 rounded bg-amber-950/90 border border-amber-400 text-amber-200 font-semibold shrink-0"></span>
                            </div>
                            <div class="grid grid-cols-3 gap-1.5 text-xs">
                                <div class="flex items-center gap-1" title="Stamina (HP del Bey)">
                                    <span class="text-emerald-300">⚡</span>
                                    <div class="flex-1 h-2.5 bg-slate-950 border border-slate-700"><div id="tel-p-rpm-bar" class="h-full bg-emerald-400 transition-all" style="width:100%"></div></div>
                                    <span id="tel-p-rpm-val" class="text-[11px] font-semibold text-emerald-200 shrink-0">100 HP</span>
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

                    <div id="arena-combat-feed" class="pixel-inset px-3 py-1.5 text-sm sm:text-base text-slate-200 text-center">
                        Elige tu maniobra para iniciar el choque en el estadio.
                    </div>
                    <div id="arena-breakdown-panel" class="hidden pixel-inset px-2.5 py-1.5 border-cyan-500/40 bg-slate-950/90 text-xs text-slate-200 space-y-1"></div>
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
                        <button type="button" id="btn-bodegon-tab-workshop" onclick="RpgGame.switchBodegonTab('workshop')" class="pixel-btn pixel-btn-cyan text-[9px]">TALLER (+0 A +3)</button>
                        <button type="button" onclick="RpgGame.repairTeamAction()" class="pixel-btn pixel-btn-emerald text-[9px]">REPARAR EQUIPO</button>
                    </div>
                    <span id="bodegon-wallet" class="font-pixel text-[9px] text-amber-200"></span>
                </div>

                <div id="bodegon-tab-shop" class="space-y-2">
                    <div id="bodegon-shop-list" class="space-y-2"></div>
                </div>

                <div id="bodegon-tab-workshop" class="hidden space-y-2">
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" data-ws-filter="all" onclick="RpgGame.setWorkshopFilter('all')" class="pixel-btn pixel-btn-gold text-[8px] px-2 py-1">TODAS</button>
                        <button type="button" data-ws-filter="blade" onclick="RpgGame.setWorkshopFilter('blade')" class="pixel-btn pixel-btn-slate text-[8px] px-2 py-1">BLADES</button>
                        <button type="button" data-ws-filter="ratchet" onclick="RpgGame.setWorkshopFilter('ratchet')" class="pixel-btn pixel-btn-slate text-[8px] px-2 py-1">RATCHETS</button>
                        <button type="button" data-ws-filter="bit" onclick="RpgGame.setWorkshopFilter('bit')" class="pixel-btn pixel-btn-slate text-[8px] px-2 py-1">BITS</button>
                    </div>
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

                        <div class="pixel-inset p-2.5 flex flex-wrap items-center justify-between gap-2">
                            <label for="nat-draft-stadium" class="font-pixel text-[8px] text-cyan-300">🏟️ ESTADIO DEL DUELO</label>
                            <select id="nat-draft-stadium" class="pixel-input text-sm py-1 px-2">
                                <option value="xtreme">Estadio Xtreme (Oficial)</option>
                                <option value="street">Estadio Callejero (Rápido)</option>
                                <option value="corrupt">Estadio Corrupto (Alto Riesgo)</option>
                            </select>
                        </div>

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
    <script src="{{ asset('rpg/js/act2-maps.js') }}?v={{ $rpgJsVer('rpg/js/act2-maps.js') }}"></script>
    <script src="{{ asset('rpg/js/act3-maps.js') }}?v={{ $rpgJsVer('rpg/js/act3-maps.js') }}"></script>
    <script src="{{ asset('rpg/js/act4-maps.js') }}?v={{ $rpgJsVer('rpg/js/act4-maps.js') }}"></script>
    <script src="{{ asset('rpg/js/battle-arena.js') }}?v={{ $rpgJsVer('rpg/js/battle-arena.js') }}"></script>
    <script src="{{ asset('rpg/js/hd2d-renderer.js') }}?v={{ $rpgJsVer('rpg/js/hd2d-renderer.js') }}"></script>
    <script src="{{ asset('rpg/js/overworld-engine.js') }}?v={{ $rpgJsVer('rpg/js/overworld-engine.js') }}"></script>
</body>
</html>
