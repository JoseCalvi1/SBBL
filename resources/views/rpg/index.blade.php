<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#090d1c">
    <title>SBBL: Las Murallas del Reino · RPG</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&family=VT323&display=swap" rel="stylesheet">

    <style>
        :root {
            --px-bg: #090d1c;
            --px-panel: #12182b;
            --px-border: #e2e8f0;
            --px-gold: #f59e0b;
            --px-cyan: #06b6d4;
        }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            min-height: 100dvh;
            background: var(--px-bg);
            color: #f8fafc;
            font-family: 'VT323', monospace;
            overflow-x: hidden;
        }
        .font-pixel { font-family: 'Press Start 2P', monospace; }
        .pixelated {
            image-rendering: -moz-crisp-edges;
            image-rendering: -webkit-crisp-edges;
            image-rendering: pixelated;
            image-rendering: crisp-edges;
        }
        .pixel-box {
            background: rgba(15, 23, 42, 0.94);
            border: 3px solid #cbd5e1;
            box-shadow:
                0 0 0 3px #020617,
                6px 6px 0 0 #020617;
        }
        .pixel-inset {
            background: rgba(9, 13, 28, 0.85);
            border: 2px solid #334155;
            box-shadow: inset 2px 2px 0 rgba(0, 0, 0, 0.6);
        }
        .pixel-btn {
            font-family: 'Press Start 2P', monospace;
            font-size: 11px;
            line-height: 1.4;
            padding: 12px 16px;
            border: 3px solid #020617;
            box-shadow:
                inset -3px -3px 0 rgba(0, 0, 0, 0.35),
                inset 3px 3px 0 rgba(255, 255, 255, 0.25),
                4px 4px 0 #020617;
            transition: transform 0.08s ease;
            cursor: pointer;
            text-align: center;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .pixel-btn:active { transform: translate(2px, 2px); box-shadow: 2px 2px 0 #020617; }
        .pixel-btn-gold { background: #f59e0b; color: #090d1c; }
        .pixel-btn-gold:hover { background: #fbbf24; }
        .pixel-btn-cyan { background: #06b6d4; color: #090d1c; }
        .pixel-btn-cyan:hover { background: #22d3ee; }
        .pixel-btn-emerald { background: #10b981; color: #052e16; }
        .pixel-btn-emerald:hover { background: #34d399; }
        .pixel-btn-slate { background: #334155; color: #f8fafc; }
        .pixel-btn-slate:hover { background: #475569; }
        .pixel-btn-admin { background: #dc2626; color: #fef08a; border-color: #f59e0b; }
        .pixel-btn-admin:hover { background: #ef4444; }
        .pixel-btn-icon {
            font-family: 'Press Start 2P', monospace;
            font-size: 11px;
            width: 34px;
            height: 34px;
            background: #1e293b;
            color: #f8fafc;
            border: 2px solid #94a3b8;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        .pixel-btn-icon:hover { background: #334155; border-color: #f59e0b; color: #fde047; }
        .pixel-input {
            background: #020617;
            border: 2px solid #475569;
            color: #f8fafc;
            padding: 6px 10px;
            font-family: 'VT323', monospace;
            font-size: 20px;
            outline: none;
        }
        .pixel-input:focus { border-color: #f59e0b; }
        .pixel-check { width: 20px; height: 20px; accent-color: #f59e0b; cursor: pointer; }
        .swatch-btn { width: 30px; height: 30px; border: 2px solid #fff; box-shadow: 2px 2px 0 #000; cursor: pointer; }
        .swatch-btn-sm { width: 24px; height: 24px; border: 2px solid #cbd5e1; box-shadow: 2px 2px 0 #000; cursor: pointer; }

        /* Modales responsive (vertical y horizontal sin solapamientos) */
        .rpg-modal {
            position: fixed;
            inset: 0;
            z-index: 40;
            background: rgba(2, 6, 23, 0.85);
            padding: 12px;
            align-items: center;
            justify-content: center;
            overflow-y: auto;
        }
        .rpg-modal-card {
            width: 100%;
            max-height: calc(100dvh - 24px);
            display: flex;
            flex-direction: column;
        }
        .rpg-modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 16px;
            background: #020617;
            border-bottom: 3px solid #334155;
            flex-shrink: 0;
        }
        .rpg-modal-body {
            padding: 16px;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }

        /* Layout adaptable móvil horizontal (landscape) sin solapamientos */
        .rpg-stage {
            position: relative;
            min-height: 100dvh;
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 14px;
        }
        .rpg-canvas-bg {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: 0;
            opacity: 0.92;
        }
        .rpg-shell {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 680px;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        @media (orientation: landscape) and (max-height: 520px) {
            .rpg-stage { justify-content: flex-start; padding: 10px 16px; }
            .rpg-shell {
                max-width: 920px;
                display: grid;
                grid-template-columns: 1fr 1fr;
                align-items: center;
                gap: 14px;
            }
            .rpg-title-h1 { font-size: 16px !important; }
            .pixel-btn { padding: 9px 12px; font-size: 10px; }
        }
    </style>
</head>
<body>
    {{-- Canvas Pixel Art Animado de Fondo --}}
    <canvas id="rpg-title-canvas" class="rpg-canvas-bg pixelated"></canvas>

    {{-- Botón flotante superior de Configuración (⚙️) cuando está logueado --}}
    <div class="fixed top-3 right-3 z-20 flex items-center gap-2">
        <span class="pixel-box px-2.5 py-1.5 font-pixel text-[9px] text-amber-300">
            {{ $activeActLabel }}
        </span>
        @if ($isLoggedIn)
            <button type="button" onclick="RpgUI.openModal('modal-settings')" class="pixel-btn-icon" title="Configuración" aria-label="Configuración">
                ⚙
            </button>
        @endif
    </div>

    <main class="rpg-stage">
        <div class="rpg-shell">
            {{-- Bloque Título --}}
            <section class="pixel-box p-5 sm:p-6 text-center space-y-3">
                <div class="inline-block bg-amber-500/20 border-2 border-amber-400 px-3 py-1 font-pixel text-[9px] text-amber-300">
                    SPANISH BEYBATTLE LEAGUE · 16-BIT RPG
                </div>
                <h1 class="rpg-title-h1 font-pixel text-base sm:text-2xl leading-relaxed text-white drop-shadow-[3px_3px_0_#000]">
                    SBBL:<br>
                    <span class="text-amber-400">LAS MURALLAS DEL REINO</span>
                </h1>
                <p class="text-xl sm:text-2xl text-slate-200 leading-tight">
                    Explora plazas reales, recluta bladers de la liga y conquista los sellos del reino.
                </p>

                @if (!$clientConfig['enabled'])
                    <div class="pixel-inset border-rose-500 bg-rose-950/70 p-2.5 text-lg text-rose-200">
                        MANTENIMIENTO ACTIVO: {{ $clientConfig['maintenance_message'] ?? 'El acceso al mundo está pausado temporalmente por el Staff.' }}
                    </div>
                @endif
            </section>

            {{-- Bloque Acciones --}}
            <section class="pixel-box p-4 sm:p-5 space-y-3">
                @if (!$isLoggedIn)
                    <div class="pixel-inset p-3 text-center text-xl text-slate-200">
                        Inicia sesión con tu cuenta oficial de <strong class="text-amber-300">sbbl.es</strong> para guardar tu progreso y enfrentarte a bladers reales.
                    </div>
                    <a href="{{ $loginUrl }}" class="pixel-btn pixel-btn-gold w-full">
                        INICIAR SESIÓN EN SBBL.ES
                    </a>
                    <button type="button" onclick="RpgUI.openRanking()" class="pixel-btn pixel-btn-slate w-full">
                        RANKING DE EXPLORADORES
                    </button>
                @else
                    @if ($profileSummary)
                        {{-- Tarjeta de partida guardada + CONTINUAR AVENTURA --}}
                        <div class="pixel-inset p-3 flex items-center gap-3">
                            <canvas id="continue-avatar-canvas" width="48" height="64" class="pixelated bg-slate-900 border-2 border-slate-700 shrink-0"></canvas>
                            <div class="min-w-0 flex-1">
                                <div class="font-pixel text-[11px] text-amber-300 truncate">{{ $profileSummary['blader_name'] }}</div>
                                <div class="text-lg text-cyan-300 leading-tight">
                                    NV.{{ $profileSummary['level'] }} · {{ $profileSummary['seals'] }} SELLOS · {{ $profileSummary['coins'] }} 🪙
                                </div>
                                <div class="text-base text-slate-400 truncate">{{ $profileSummary['map_label'] }}</div>
                            </div>
                        </div>

                        <a href="{{ route('rpg.play') }}" class="pixel-btn pixel-btn-emerald w-full {{ !$clientConfig['enabled'] ? 'pointer-events-none opacity-50' : '' }}">
                            ▶ CONTINUAR AVENTURA
                        </a>
                        <button type="button" onclick="RpgUI.openCreator('new_game')" class="pixel-btn pixel-btn-gold w-full">
                            ★ NUEVA PARTIDA / CREAR BLADER
                        </button>
                    @else
                        <button type="button" onclick="RpgUI.openCreator('new_game')" class="pixel-btn pixel-btn-gold w-full">
                            ★ NUEVA PARTIDA / CREAR BLADER
                        </button>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <button type="button" onclick="RpgUI.openRanking()" class="pixel-btn pixel-btn-cyan w-full">
                            🏆 RANKING
                        </button>
                        <button type="button" onclick="RpgUI.openModal('modal-settings')" class="pixel-btn pixel-btn-slate w-full">
                            ⚙ CONFIGURACIÓN
                        </button>
                    </div>

                    @if (!empty($isAdmin))
                        <a href="{{ $adminUrl }}" class="pixel-btn pixel-btn-admin w-full">
                            🛠️ PANEL DE ADMINISTRACIÓN RPG
                        </a>
                    @endif
                @endif
            </section>
        </div>
    </main>

    {{-- Modales --}}
    @if ($isLoggedIn)
        @include('rpg.partials.modal-creator')
        @include('rpg.partials.modal-settings')
    @endif
    @include('rpg.partials.modal-ranking')

    {{-- Toast Pixel Art --}}
    <div id="rpg-pixel-toast" class="hidden"></div>

    <script>
        window.RPG_BOOT = {
            isLoggedIn: @json($isLoggedIn),
            profileSummary: @json($profileSummary),
            routes: {
                play: @json(route('rpg.play')),
                ranking: @json(route('rpg.api.ranking')),
                updateSettings: @json(route('rpg.api.settings.update')),
                updateAvatar: @json(route('rpg.api.avatar.update')),
                draftCandidates: @json(route('rpg.api.draft-candidates')),
                newGame: @json(route('rpg.api.new-game')),
            }
        };
    </script>
    <script src="{{ asset('rpg/js/asset-loader.js') }}"></script>
    <script src="{{ asset('rpg/js/title-screen.js') }}"></script>
</body>
</html>
