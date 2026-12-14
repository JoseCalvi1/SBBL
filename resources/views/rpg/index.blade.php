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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Orbitron:wght@700;800;900&family=Rajdhani:wght@600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --hd-bg: #060a14;
            --hd-panel: rgba(11, 18, 34, 0.86);
            --hd-gold: #fbbf24;
            --hd-cyan: #22d3ee;
        }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            min-height: 100dvh;
            background: radial-gradient(circle at 50% 0%, #101b33 0%, var(--hd-bg) 68%);
            color: #f1f5f9;
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }
        .font-epic {
            font-family: 'Orbitron', system-ui, sans-serif;
            letter-spacing: 0.04em;
        }
        .font-pixel {
            font-family: 'Rajdhani', system-ui, sans-serif;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }
        .pixelated, canvas.pixelated {
            image-rendering: -moz-crisp-edges;
            image-rendering: -webkit-crisp-edges;
            image-rendering: pixelated;
            image-rendering: crisp-edges;
        }
        .pixel-box {
            background: linear-gradient(160deg, rgba(14, 23, 42, 0.90), rgba(6, 11, 24, 0.94));
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(251, 191, 36, 0.42);
            border-radius: 6px;
            box-shadow:
                0 14px 36px rgba(0, 0, 0, 0.72),
                inset 0 1px 0 rgba(255, 255, 255, 0.09);
        }
        .pixel-inset {
            background: rgba(6, 11, 23, 0.74);
            border: 1px solid rgba(148, 163, 184, 0.24);
            border-radius: 5px;
            box-shadow: inset 0 2px 6px rgba(0, 0, 0, 0.45);
        }
        .pixel-btn {
            font-family: 'Rajdhani', system-ui, sans-serif;
            font-weight: 700;
            font-size: 13px;
            letter-spacing: 0.07em;
            text-transform: uppercase;
            line-height: 1.25;
            padding: 11px 16px;
            border-radius: 4px;
            border: 1px solid rgba(255, 255, 255, 0.18);
            box-shadow:
                0 4px 14px rgba(0, 0, 0, 0.48),
                inset 0 1px 0 rgba(255, 255, 255, 0.28);
            transition: transform 0.14s ease, filter 0.16s ease, box-shadow 0.16s ease;
            cursor: pointer;
            text-align: center;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .pixel-btn:hover { filter: brightness(1.09); box-shadow: 0 6px 18px rgba(0,0,0,0.58), inset 0 1px 0 rgba(255,255,255,0.35); }
        .pixel-btn:active { transform: translateY(1px) scale(0.985); }
        .pixel-btn-gold { background: linear-gradient(180deg, #fcd34d 0%, #d97706 100%); color: #090d1c; border-color: #fde68a; }
        .pixel-btn-cyan { background: linear-gradient(180deg, #38bdf8 0%, #0284c7 100%); color: #04131e; border-color: #7dd3fc; }
        .pixel-btn-emerald { background: linear-gradient(180deg, #34d399 0%, #059669 100%); color: #022015; border-color: #6ee7b7; }
        .pixel-btn-slate { background: linear-gradient(180deg, rgba(51,65,85,0.92), rgba(30,41,59,0.96)); color: #f1f5f9; border-color: rgba(148,163,184,0.38); }
        .pixel-btn-admin { background: linear-gradient(180deg, #ef4444 0%, #991b1b 100%); color: #fef08a; border-color: rgba(251,191,36,0.75); }
        .pixel-btn-icon {
            font-family: 'Rajdhani', system-ui, sans-serif;
            font-size: 16px;
            width: 36px;
            height: 36px;
            border-radius: 5px;
            background: rgba(15, 23, 42, 0.86);
            backdrop-filter: blur(8px);
            color: #f8fafc;
            border: 1px solid rgba(251, 191, 36, 0.45);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .pixel-btn-icon:hover { background: rgba(30, 41, 59, 0.95); border-color: #fbbf24; color: #fde047; }
        .pixel-input {
            background: rgba(4, 9, 20, 0.92);
            border: 1px solid rgba(148, 163, 184, 0.35);
            border-radius: 4px;
            color: #f8fafc;
            padding: 7px 11px;
            font-family: 'Inter', system-ui, sans-serif;
            font-size: 14px;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .pixel-input:focus { border-color: #fbbf24; box-shadow: 0 0 0 2px rgba(251, 191, 36, 0.22); }
        .pixel-check { width: 18px; height: 18px; accent-color: #fbbf24; cursor: pointer; }
        .swatch-btn { width: 30px; height: 30px; border-radius: 5px; border: 2px solid rgba(255,255,255,0.85); box-shadow: 0 3px 8px rgba(0,0,0,0.5); cursor: pointer; }
        .swatch-btn-sm { width: 24px; height: 24px; border-radius: 4px; border: 1.5px solid #cbd5e1; box-shadow: 0 2px 6px rgba(0,0,0,0.45); cursor: pointer; }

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

        /* Layout adaptable móvil vertical, escritorio 2 columnas y horizontal (landscape) */
        .rpg-stage {
            position: relative;
            min-height: 100dvh;
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 56px 16px 24px;
        }
        .rpg-canvas-bg {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: 0;
            opacity: 0.94;
        }
        .rpg-tilt-vignette {
            position: fixed;
            inset: 0;
            z-index: 1;
            pointer-events: none;
            background:
                radial-gradient(ellipse at 50% 45%, rgba(6, 10, 20, 0.10) 0%, rgba(4, 7, 16, 0.72) 100%),
                linear-gradient(180deg, rgba(4, 7, 16, 0.65) 0%, transparent 16%, transparent 82%, rgba(4, 7, 16, 0.78) 100%);
        }
        .rpg-shell {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 1040px;
            display: grid;
            grid-template-columns: 1fr;
            gap: 16px;
            align-items: center;
        }
        @media (min-width: 900px) {
            .rpg-shell {
                grid-template-columns: 1.15fr 0.85fr;
                gap: 24px;
            }
        }
        @media (orientation: landscape) and (max-height: 520px) {
            .rpg-stage { justify-content: flex-start; padding: 44px 16px 14px; }
            .rpg-shell {
                max-width: 960px;
                grid-template-columns: 1.05fr 0.95fr;
                align-items: start;
                gap: 14px;
            }
            .rpg-title-h1 { font-size: 20px !important; }
            .pixel-btn { padding: 9px 12px; font-size: 11px; }
            .rpg-hide-landscape-sm { display: none; }
        }
    </style>
</head>
<body>
    {{-- Canvas HD-2D + Pokémon DS Animado de Fondo --}}
    <canvas id="rpg-title-canvas" class="rpg-canvas-bg pixelated"></canvas>
    <div class="rpg-tilt-vignette"></div>

    {{-- Barra superior flotante --}}
    <div class="fixed top-3 left-3 right-3 z-20 flex items-center justify-between gap-2 pointer-events-none">
        <a href="{{ url('/') }}" class="pointer-events-auto pixel-box px-3 py-1.5 font-pixel text-[10px] text-slate-300 hover:text-amber-300 transition">
            ← SBBL.ES
        </a>
        <div class="pointer-events-auto flex items-center gap-2">
            <span class="pixel-box px-2.5 py-1.5 font-pixel text-[10px] text-amber-300 border-amber-400/50">
                {{ $activeActLabel }}
            </span>
            @if ($isLoggedIn)
                <button type="button" onclick="RpgUI.openModal('modal-settings')" class="pixel-btn-icon" title="Configuración" aria-label="Configuración">
                    ⚙
                </button>
            @endif
        </div>
    </div>

    <main class="rpg-stage">
        <div class="rpg-shell">
            {{-- Columna Izquierda: Hero Showcase --}}
            <section class="pixel-box p-5 sm:p-7 space-y-4 border-amber-400/50">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 bg-amber-500/15 border border-amber-400/70 rounded px-2.5 py-1 font-pixel text-[10px] text-amber-300">
                        ✨ SPANISH BEYBATTLE LEAGUE · RPG
                    </span>
                    <span class="inline-flex items-center gap-1.5 bg-cyan-500/15 border border-cyan-400/50 rounded px-2.5 py-1 font-pixel text-[10px] text-cyan-300">
                        ⚡ AVENTURA Y TORNEOS 3on3
                    </span>
                </div>

                <div>
                    <h1 class="rpg-title-h1 font-epic text-2xl sm:text-4xl font-black leading-tight text-white drop-shadow-[0_4px_18px_rgba(0,0,0,0.9)]">
                        BEYBATTLE IBERIA:<br>
                        <span class="bg-gradient-to-b from-amber-200 via-amber-400 to-amber-600 bg-clip-text text-transparent">LAS MURALLAS DEL REINO</span>
                    </h1>
                    <p class="mt-2.5 text-sm sm:text-base text-slate-300 leading-relaxed">
                        Explora plazas llenas de vida, personaliza a tu blader, forja piezas únicas y domina el estadio con lanzamientos <strong class="text-emerald-300">3, 2, 1... ¡GO SHOOT!</strong>
                    </p>
                </div>

                {{-- Novedades del juego --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 rpg-hide-landscape-sm">
                    <div class="pixel-inset p-2.5 border-cyan-500/35 space-y-1">
                        <div class="font-pixel text-[10px] text-cyan-300">🎨 MUNDO VIVO 2.5D</div>
                        <div class="text-xs text-slate-300 leading-snug">Escenarios con iluminación dinámica, interiores detallados y personajes personalizables.</div>
                    </div>
                    <div class="pixel-inset p-2.5 border-emerald-500/35 space-y-1">
                        <div class="font-pixel text-[10px] text-emerald-300">⏱️ DUELOS TÁCTICOS</div>
                        <div class="text-xs text-slate-300 leading-snug">Lanzamiento por precisión, Stamina HP en vivo, críticos y Combos Secretos.</div>
                    </div>
                    <div class="pixel-inset p-2.5 border-amber-500/35 space-y-1">
                        <div class="font-pixel text-[10px] text-amber-300">🔥 PROGRESIÓN REAL</div>
                        <div class="text-xs text-slate-300 leading-snug">Sube de nivel como blader, mejora tus piezas en el taller y conquista la liga.</div>
                    </div>
                </div>

                @if (!$clientConfig['enabled'])
                    <div class="pixel-inset border-rose-500 bg-rose-950/70 p-2.5 text-sm sm:text-base text-rose-200">
                        MANTENIMIENTO ACTIVO: {{ $clientConfig['maintenance_message'] ?? 'El acceso al mundo está pausado temporalmente por el Staff.' }}
                    </div>
                @endif
            </section>

            {{-- Columna Derecha: Ficha de Blader y Acciones --}}
            <section class="pixel-box p-4 sm:p-6 space-y-3 border-cyan-400/40">
                @if (!$isLoggedIn)
                    <div class="pixel-inset p-4 text-center space-y-2">
                        <div class="font-pixel text-xs text-amber-300">ACCESO OFICIAL DE BLADERS</div>
                        <p class="text-sm sm:text-base text-slate-200">
                            Inicia sesión con tu cuenta de <strong class="text-amber-300">sbbl.es</strong> para crear tu blader, guardar tu progreso en la nube y retar a rivales reales.
                        </p>
                    </div>
                    <a href="{{ $loginUrl }}" class="pixel-btn pixel-btn-gold w-full py-3">
                        INICIAR SESIÓN EN SBBL.ES
                    </a>
                    <button type="button" onclick="RpgUI.openRanking()" class="pixel-btn pixel-btn-slate w-full">
                        🏆 RANKING DE EXPLORADORES
                    </button>
                @else
                    @if ($profileSummary)
                        {{-- Ficha de Blader --}}
                        <div class="pixel-inset p-3 flex items-center gap-3.5 border-cyan-500/40 bg-slate-950/80">
                            <canvas id="continue-avatar-canvas" width="64" height="64" class="pixelated w-16 h-16 rounded bg-slate-900 border-2 border-amber-400/80 shadow-lg shrink-0"></canvas>
                            <div class="min-w-0 flex-1 space-y-0.5">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="font-pixel text-xs text-amber-300 truncate">{{ $profileSummary['blader_name'] }}</div>
                                    <span class="font-pixel text-[10px] px-1.5 py-0.5 rounded bg-cyan-500/20 border border-cyan-400/60 text-cyan-200 shrink-0">
                                        NV.{{ $profileSummary['level'] }}
                                    </span>
                                </div>
                                <div class="text-sm text-emerald-300 font-semibold leading-tight">
                                    🏅 {{ $profileSummary['seals'] }} Sellos · 🪙 {{ $profileSummary['coins'] }}
                                </div>
                                <div class="text-xs text-slate-400 truncate">📍 {{ $profileSummary['map_label'] }}</div>
                            </div>
                        </div>

                        <a href="{{ route('rpg.play') }}" class="pixel-btn pixel-btn-emerald w-full py-3 {{ !$clientConfig['enabled'] ? 'pointer-events-none opacity-50' : '' }}">
                            ▶ CONTINUAR AVENTURA
                        </a>
                        @if (!empty($clientConfig['national']['enabled']))
                            <a href="{{ route('rpg.play') }}?open=national"
                               class="pixel-btn w-full {{ !$clientConfig['enabled'] ? 'pointer-events-none opacity-50' : '' }}"
                               style="background:linear-gradient(180deg,#9333ea 0%,#6b21a8 100%);border-color:#d8b4fe;color:#fff;">
                                🇪🇸 MODO NACIONAL (ENDGAME)
                            </a>
                        @endif
                        <button type="button" onclick="RpgUI.openCreator('new_game')" class="pixel-btn pixel-btn-gold w-full">
                            ★ NUEVA PARTIDA / CREAR BLADER
                        </button>
                    @else
                        <div class="pixel-inset p-4 text-center space-y-1.5 border-amber-400/40">
                            <div class="font-pixel text-xs text-amber-300">¡BIENVENIDO A LA LIGA!</div>
                            <p class="text-sm text-slate-300">Personaliza tu blader, elige tu estilo y comienza tu aventura competitiva en la SBBL.</p>
                        </div>
                        <button type="button" onclick="RpgUI.openCreator('new_game')" class="pixel-btn pixel-btn-gold w-full py-3">
                            ★ CREAR BLADER Y EMPEZAR
                        </button>
                    @endif

                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button" onclick="RpgUI.openRanking()" class="pixel-btn pixel-btn-cyan w-full">
                            🏆 RANKING
                        </button>
                        <button type="button" onclick="RpgUI.openModal('modal-settings')" class="pixel-btn pixel-btn-slate w-full">
                            ⚙ AJUSTES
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
    @php
        $indexFallbackVer = @filemtime(__FILE__) ?: '20261210c';
        $rpgIndexJsVer = function (string $rel) use ($indexFallbackVer) {
            $p = public_path($rel);
            return file_exists($p) ? filemtime($p) : $indexFallbackVer;
        };
    @endphp
    <script src="{{ asset('rpg/js/asset-loader.js') }}?v={{ $rpgIndexJsVer('rpg/js/asset-loader.js') }}"></script>
    <script src="{{ asset('rpg/js/title-screen.js') }}?v={{ $rpgIndexJsVer('rpg/js/title-screen.js') }}"></script>
</body>
</html>
