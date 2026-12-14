@extends('layouts.app')

@section('meta')
    <link rel="canonical" href="{{ url('/blader/' . $canonicalSlug) }}">
    <meta property="og:title" content="{{ $user->name }} — Perfil SBBL">
    <meta property="og:description" content="{{ $totalTorneos }} torneos · {{ $totalVictorias }} victorias · {{ $winRate }}% win rate">
    <meta property="og:url" content="{{ url('/blader/' . $canonicalSlug) }}">
    <meta name="robots" content="index, follow">
@endsection

@section('styles')
<style>
    /* --- ESTILO GENERAL: ANIME / SHONEN --- */
    @import url('https://fonts.googleapis.com/css2?family=Oswald&family=Montserrat:ital,wght@0,700;0,900;1,900&display=swap');

    :root {
        --shonen-red: #ff2a2a;
        --shonen-yellow: #ffd700;
        --shonen-blue: #2a75ff;
        --dark-bg: #111;
        --panel-bg: #1a1a1a;
        --text-main: #fff;
    }

    body {
        font-family: 'Montserrat', sans-serif;
        background-color: var(--dark-bg);
        color: var(--text-main);
        background-image: radial-gradient(rgba(255, 255, 255, 0.15) 2px, transparent 2px);
        background-size: 20px 20px;
    }

    h1, h2, h3, h4, h5, .font-Oswald {
        font-family: 'Oswald', cursive;
        letter-spacing: 1px;
    }

    /* ── ESTRUCTURA BASE ── */
    .command-panel {
        background: var(--panel-bg);
        border: 3px solid #000;
        border-radius: 0 15px 0 15px;
        box-shadow: 6px 6px 0px var(--shonen-blue);
        overflow: hidden;
        position: relative;
        transition: all 0.2s;
    }
    .command-panel:hover {
        transform: translate(-2px, -2px);
        box-shadow: 8px 8px 0px var(--shonen-red);
    }

    .panel-header {
        background: #000;
        padding: 10px 20px;
        border-bottom: 3px solid var(--shonen-yellow);
        color: #fff;
        font-family: 'Oswald', cursive;
        font-size: 1.25rem;
        letter-spacing: 1px;
        text-transform: uppercase;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
    }

    /* ── HERO ── */
    .profile-hero-bg {
        height: 150px;
        background-size: cover;
        background-position: center;
        position: relative;
        border-bottom: 3px solid #000;
        filter: contrast(1.1) brightness(0.85);
    }
    .profile-hero-bg::after {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(to bottom, transparent 40%, var(--panel-bg) 100%);
    }
    .profile-avatar-wrap {
        position: relative;
        width: 124px;
        height: 124px;
        margin: -62px auto 24px auto;
        z-index: 10;
        border-radius: 50%;
    }
    .profile-avatar-wrap img {
        position: absolute;
        top: 0; left: 0;
        width: 100%; height: 100%;
        object-fit: cover;
        border-radius: 50%;
        border: 3px solid #000;
        box-shadow: 0 4px 16px rgba(0,0,0,0.85);
        background: #000;
    }
    .pilot-name {
        font-family: 'Oswald', cursive;
        font-size: clamp(2rem, 4.5vw, 2.9rem);
        color: var(--shonen-yellow);
        text-shadow: 2px 2px 0px #000, 4px 4px 0px var(--shonen-red);
        word-break: break-word;
        text-align: center;
        letter-spacing: 2px;
        line-height: 1.05;
    }
    .division-pill {
        font-family: 'Oswald', cursive;
        font-size: 0.95rem;
        padding: 4px 12px;
        border-radius: 0;
        border: 2px solid #000;
        text-transform: uppercase;
        transform: skewX(-10deg);
        display: inline-block;
    }
    .division-pill > * { transform: skewX(10deg); display: block; }
    .division-oro    { color: #000; background: var(--shonen-yellow); box-shadow: 3px 3px 0 #000; }
    .division-plata  { color: #000; background: #e2e8f0; box-shadow: 3px 3px 0 #000; }
    .division-bronce { color: #fff; background: #b45309; box-shadow: 3px 3px 0 #000; }

    /* ── PESTAÑAS PRINCIPALES SHONEN ── */
    .pub-main-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        border-bottom: 4px solid #000;
        padding-bottom: 12px;
        margin-bottom: 24px;
    }
    .pub-tab-btn {
        background: #000;
        color: #cbd5e1;
        border: 2px solid #334155;
        padding: 9px 20px;
        font-family: 'Oswald', cursive;
        font-size: 1.15rem;
        letter-spacing: 1px;
        text-transform: uppercase;
        transform: skewX(-6deg);
        cursor: pointer;
        transition: 0.18s;
        box-shadow: 4px 4px 0 #000;
    }
    .pub-tab-btn > span {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transform: skewX(6deg);
    }
    .pub-tab-btn:hover { border-color: var(--shonen-yellow); color: #fff; }
    .pub-tab-btn.active {
        background: var(--shonen-yellow);
        color: #000;
        border-color: #000;
        font-weight: 700;
        box-shadow: 4px 4px 0 var(--shonen-red);
    }

    /* ── SEASON TABS ── */
    .season-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 18px; }
    .season-tab {
        font-family: 'Oswald', cursive;
        font-size: 1.05rem;
        padding: 4px 14px;
        border: 2px solid #fff;
        color: #fff;
        background: #000;
        cursor: pointer;
        transition: all 0.2s;
        transform: skewX(-5deg);
    }
    .season-tab.active, .season-tab:hover {
        background: var(--shonen-yellow);
        color: #000;
        border-color: #000;
        box-shadow: 3px 3px 0 var(--shonen-red);
    }

    /* ── PODIO ── */
    .podium-box {
        background: #000;
        border: 2px solid #333;
        padding: 10px 6px;
        text-align: center;
        flex: 1;
        transform: skewX(-5deg);
        box-shadow: 4px 4px 0 var(--shonen-blue);
        transition: 0.2s;
    }
    .podium-box > * { transform: skewX(5deg); }
    .podium-box:hover { background: #111; box-shadow: 4px 4px 0 var(--shonen-red); }
    .podium-num { font-family: 'Oswald', cursive; font-size: 2.1rem; line-height: 1; }
    .podium-lbl { font-size: 0.7rem; font-weight: 900; text-transform: uppercase; margin-top: 4px; }

    /* ── BARRAS WIN RATE ── */
    .wr-bar-bg {
        background: #000;
        border: 2px solid #333;
        height: 12px;
        overflow: hidden;
        margin-top: 4px;
        transform: skewX(-15deg);
    }
    .wr-bar-fill { height: 100%; background: var(--shonen-blue); transition: width 0.6s ease; }
    .wr-bar-fill.amber { background: var(--shonen-yellow); }

    /* ── COMBOS ── */
    .combo-row {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 11px 10px;
        margin-bottom: 8px;
        background: rgba(0,0,0,0.55);
        border: 2px solid #333;
        transform: skewX(-4deg);
        transition: 0.2s;
    }
    .combo-row > * { transform: skewX(4deg); }
    .combo-row:hover { background: #000; border-color: var(--shonen-yellow); }
    .combo-rank { font-family: 'Oswald', cursive; font-size: 1.4rem; color: var(--shonen-red); min-width: 28px; text-align: center; }
    .combo-wr   { font-family: 'Oswald', cursive; font-size: 1.15rem; color: var(--shonen-yellow); text-shadow: 1px 1px 0 #000; white-space: nowrap; }

    /* ── BADGES / LOGROS ── */
    .badge-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(135px, 1fr));
        gap: 12px;
    }
    .badge-item {
        background: #000;
        border: 2px solid #333;
        padding: 15px 8px;
        text-align: center;
        box-shadow: 4px 4px 0 var(--shonen-blue);
        transition: 0.2s;
    }
    .badge-item:hover { border-color: var(--shonen-yellow); box-shadow: 4px 4px 0 var(--shonen-red); transform: translateY(-2px); }
    .badge-item.locked { opacity: 0.4; filter: grayscale(1); box-shadow: none; }
    .badge-icon {
        width: 45px; height: 45px;
        border-radius: 50%;
        margin: 0 auto 10px;
        display: flex; align-items: center; justify-content: center;
        font-size: 22px;
        border: 2px solid var(--shonen-yellow);
        background: #111 !important;
    }
    .badge-name { font-size: 0.75rem; font-weight: 900; text-transform: uppercase; line-height: 1.2; }

    /* ── HISTORIAL EVENTOS ── */
    .event-row {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 11px 12px;
        margin-bottom: 8px;
        background: rgba(0,0,0,0.55);
        border: 2px solid #333;
        transition: 0.18s;
    }
    .event-row:hover { background: #000; border-color: var(--shonen-blue); }
    .event-date { font-family: 'Oswald', cursive; font-size: 1.05rem; color: var(--shonen-yellow); min-width: 58px; line-height: 1; text-align: center;}
    .event-name { font-size: 0.92rem; font-weight: 900; text-transform: uppercase; }
    .event-meta { font-size: 0.74rem; font-weight: 700; color: #94a3b8; }

    .result-pill {
        font-family: 'Oswald', cursive;
        font-size: 0.95rem;
        padding: 3px 10px;
        border: 2px solid #000;
        transform: skewX(-10deg);
        display: inline-block;
        white-space: nowrap;
    }
    .result-pill > * { transform: skewX(10deg); display: block; }
    .result-1st  { background: var(--shonen-yellow); color: #000; box-shadow: 2px 2px 0 #000; }
    .result-2nd  { background: #e2e8f0; color: #000; box-shadow: 2px 2px 0 #000; }
    .result-3rd  { background: #b45309; color: #fff; box-shadow: 2px 2px 0 #000; }
    .result-top  { background: var(--shonen-blue); color: #fff; box-shadow: 2px 2px 0 #000; }
    .result-part { background: #333; color: #fff; box-shadow: 2px 2px 0 #000; }

    /* ── GRÁFICA DE PUNTOS ── */
    .pts-chart-wrap { height: 100px; display: flex; align-items: flex-end; gap: 4px; padding-bottom: 5px; border-bottom: 2px solid #333; }
    .pts-bar {
        flex: 1;
        min-height: 4px;
        background: var(--shonen-blue);
        border: 1px solid #000;
        transition: 0.2s;
    }
    .pts-bar:hover { background: var(--shonen-red); transform: scaleY(1.06); transform-origin: bottom; }
    .pts-bar.highlight { background: var(--shonen-yellow); }
    .pts-labels { display: flex; gap: 4px; margin-top: 8px; }
    .pts-labels span { flex: 1; font-family: 'Oswald', cursive; font-size: 0.85rem; color: #fff; text-align: center; }

    /* ── BOTONES HERO Y QR ── */
    .btn-share {
        background: #000;
        border: 2px solid #fff;
        color: #fff;
        font-family: 'Oswald', cursive;
        font-size: 0.98rem;
        padding: 7px 14px;
        cursor: pointer;
        transition: 0.18s;
        transform: skewX(-5deg);
        display: inline-block;
        box-shadow: 3px 3px 0 var(--shonen-blue);
        text-decoration: none;
    }
    .btn-share > * { transform: skewX(5deg); display: block; }
    .btn-share:hover {
        background: var(--shonen-yellow);
        color: #000 !important;
        border-color: #000;
        box-shadow: 3px 3px 0 var(--shonen-red);
    }

    .qr-wrapper {
        background: #000;
        padding: 10px;
        display: inline-block;
        border: 3px solid var(--shonen-yellow);
        box-shadow: 5px 5px 0 var(--shonen-blue);
    }

    /* ── META MINI-ROW ── */
    .mini-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 8px 0;
        border-bottom: 2px dashed #333;
        font-weight: 700;
    }
    .mini-row:last-child { border-bottom: none; }
    .mini-lbl { color: #aaa; text-transform: uppercase; font-size: 0.82rem; }
    .mini-val { color: #fff; font-family: 'Oswald', cursive; font-size: 1.15rem; letter-spacing: 1px; }
    .mini-val.text-warning { color: var(--shonen-yellow) !important; text-shadow: 1px 1px 0 #000; }
</style>
@endsection

@section('content')
<div class="sbbl-themed-profile py-4 px-2 px-md-4 my-2" data-profile-theme="{{ $profileTheme ?? 'shonen' }}">
<div class="container">

    {{-- CABECERA PRINCIPAL (2 COLUMNAS) --}}
    <div class="row g-4 mb-4 align-items-stretch">
        {{-- COLUMNA IZQUIERDA: IDENTIDAD DEL BLADER --}}
        <div class="col-lg-4">
            <div class="command-panel h-100 d-flex flex-column {{ $auraMeta['card_class'] ?? '' }}">
                <div class="profile-hero-bg {{ $auraMeta['hero_class'] ?? '' }}" style="background-image: url('{{ $user->profile->fondo_url }}')">
                    @if(($ownerTier ?? null) === 'oro')
                        <canvas id="goldHeroParticles" style="position:absolute; inset:0; width:100%; height:100%; pointer-events:none; z-index:2;"></canvas>
                    @endif
                </div>

                <div class="px-4 pb-4 text-center flex-grow-1 d-flex flex-column">
                    <div class="profile-avatar-wrap {{ $auraMeta['avatar_class'] ?? '' }}">
                        <img src="{{ $user->profile->avatar_url }}" alt="{{ $user->name }}" loading="lazy">
                        @if($user->profile->marco)
                            <img src="{{ $user->profile->marco_url }}" alt="" loading="lazy" style="border: none; box-shadow: none; background: transparent;">
                        @endif
                    </div>

                    <h1 class="pilot-name mb-1">
                        @include('partials.aura-name', ['name' => $user->name, 'tier' => $ownerTier ?? null])
                    </h1>
                    <div class="small fw-bold text-white-50 mb-2" style="letter-spacing: 1px;">
                        BLADER #{{ str_pad($user->id, 4, '0', STR_PAD_LEFT) }}
                    </div>

                    @if(!empty($ownerTier))
                        <div class="mb-2 d-flex justify-content-center align-items-center gap-2 flex-wrap">
                            <span class="aura-pill aura-pill-{{ $ownerTier }}">
                                <span>{!! $auraMeta['badge_svg'] !!} {{ $auraMeta['label'] }}</span>
                            </span>
                            @if(!empty($tenureBadge))
                                <span class="tenure-badge" title="{{ $tenureBadge['label'] }}">{{ $tenureBadge['code'] }}</span>
                            @endif
                        </div>
                    @endif

                    @if($user->profile->subtitulo && !empty($ownerTier))
                        <p class="mb-3 fw-bold fst-italic" style="font-size:0.88rem; color: #e2e8f0; background: #000; display: inline-block; padding: 5px 12px; border-left: 4px solid var(--shonen-yellow); margin-left:auto; margin-right:auto;">
                            "{{ $user->profile->subtitulo }}"
                        </p>
                    @endif

                    <div class="d-flex flex-wrap justify-content-center gap-2 mb-4">
                        @php
                            $division = mb_strtolower($user->profile->division ?? '');
                            $divClass = 'text-white border-white bg-dark';
                            if ($division === 'oro') $divClass = 'division-oro';
                            elseif ($division === 'plata') $divClass = 'division-plata';
                            elseif ($division === 'bronce') $divClass = 'division-bronce';
                        @endphp
                        @if($division)
                            <span class="division-pill {{ $divClass }}"><span>{{ ucfirst($division) }}</span></span>
                        @endif

                        <span class="division-pill text-white border-white" style="background: var(--shonen-blue); box-shadow: 3px 3px 0 #000;">
                            <span>{{ $user->profile->region->name ?? 'Sin región' }}</span>
                        </span>

                        @if($user->teams->isNotEmpty())
                            @php $equipo = $user->teams->first(); @endphp
                            <a href="{{ route('equipos.show', $equipo) }}" class="division-pill text-decoration-none" style="background: #000; color: var(--shonen-yellow); border-color: var(--shonen-yellow); box-shadow: 3px 3px 0 var(--shonen-red);">
                                <span>⚡ {{ $equipo->name }}</span>
                            </a>
                        @endif
                    </div>

                    {{-- Acciones compactas --}}
                    <div class="d-flex flex-wrap justify-content-center gap-2 mt-auto">
                        <button type="button" class="btn-share" onclick="copyProfile(this)">
                            <span><i class="fas fa-share-alt me-1"></i> Compartir</span>
                        </button>
                        <button type="button" class="btn-share" onclick="toggleQrBox()" style="border-color: var(--shonen-yellow); color: var(--shonen-yellow);">
                            <span><i class="fas fa-qrcode me-1"></i> QR</span>
                        </button>
                        @if(($auraMeta['rank'] ?? 0) >= 2)
                            <button type="button" class="btn-share" data-bs-toggle="modal" data-bs-target="#bladerCardModal" style="border-color: {{ $auraMeta['color'] }}; color: {{ $auraMeta['color'] }};">
                                <span><i class="fas fa-id-badge me-1"></i> Card PNG</span>
                            </button>
                        @endif
                        @if(Auth::id() === $user->id)
                            <a href="{{ route('profiles.edit', $user->profile) }}" class="btn-share" style="border-color: #38bdf8; color: #38bdf8;">
                                <span><i class="fas fa-sliders-h me-1"></i> Editar</span>
                            </a>
                        @endif
                    </div>

                    {{-- Código QR desplegable (compacto para no alargar el hero) --}}
                    <div id="qrBoxCollapse" class="d-none mt-3">
                        @php
                            $urlPerfil = url('/blader/' . $canonicalSlug);
                            $qrApi = "https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=" . urlencode($urlPerfil) . "&color=ffd700&bgcolor=000000";
                        @endphp
                        <div class="qr-wrapper">
                            <img src="{{ $qrApi }}" alt="QR Perfil" style="width: 105px; height: 105px; image-rendering: pixelated;">
                        </div>
                        <p class="font-Oswald mt-2 mb-0" style="font-size: 0.95rem; color: var(--shonen-yellow); letter-spacing: 1px;">SCANNER ID</p>
                    </div>
                </div>

                {{-- Stats rápidas --}}
                <div class="row g-0 border-top border-dark" style="border-width: 3px !important; background: #000;">
                    <div class="col-3 text-center py-3 border-end border-dark" style="border-width: 3px !important;">
                        <div class="font-Oswald text-white" style="font-size:1.75rem; line-height: 1;">{{ $totalTorneos }}</div>
                        <div style="font-size:0.65rem; color:var(--shonen-yellow); font-weight: 900; text-transform:uppercase;">Torneos</div>
                    </div>
                    <div class="col-3 text-center py-3 border-end border-dark" style="border-width: 3px !important;">
                        <div class="font-Oswald text-white" style="font-size:1.75rem; line-height: 1;">{{ $totalVictorias }}</div>
                        <div style="font-size:0.65rem; color:var(--shonen-yellow); font-weight: 900; text-transform:uppercase;">1.º Puesto</div>
                    </div>
                    <div class="col-3 text-center py-3 border-end border-dark" style="border-width: 3px !important;">
                        <div class="font-Oswald text-white" style="font-size:1.75rem; line-height: 1;">{{ $winRate }}%</div>
                        <div style="font-size:0.65rem; color:var(--shonen-yellow); font-weight: 900; text-transform:uppercase;">Win Rate</div>
                    </div>
                    <div class="col-3 text-center py-3">
                        <div class="font-Oswald text-white" style="font-size:1.75rem; line-height: 1;">{{ $temporadasActivas }}</div>
                        <div style="font-size:0.65rem; color:var(--shonen-yellow); font-weight: 900; text-transform:uppercase;">Temporadas</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- COLUMNA DERECHA: TEMPORADAS + EVOLUCIÓN --}}
        <div class="col-lg-8 d-flex flex-column gap-4">
            <div class="command-panel p-0">
                <div class="panel-header">
                    <span><i class="fas fa-trophy me-2" style="color: var(--shonen-yellow);"></i> Registro de Temporada</span>
                    @if(!empty($seasonRank))
                        <span class="badge bg-warning text-dark font-Oswald fs-6">TOP #{{ $seasonRank }} S3</span>
                    @endif
                </div>
                <div class="p-4">
                    @if($statsPorTemporada->isNotEmpty())
                        <div class="season-tabs">
                            @foreach($statsPorTemporada as $temporada => $stats)
                                <button type="button" class="season-tab {{ $loop->first ? 'active' : '' }}" onclick="switchSeason('{{ $temporada }}', this)">{{ $temporada }}</button>
                            @endforeach
                        </div>
                        @foreach($statsPorTemporada as $temporada => $stats)
                            <div class="season-data" id="season-{{ str_replace(' ', '-', mb_strtolower($temporada)) }}" style="{{ $loop->first ? '' : 'display:none' }}">
                                <div class="d-flex gap-3 mb-3">
                                    <div class="podium-box"><div class="podium-num" style="color: var(--shonen-yellow);">{{ $stats['primeros'] }}</div><div class="podium-lbl text-white">🥇 Primeros</div></div>
                                    <div class="podium-box"><div class="podium-num" style="color:#e2e8f0">{{ $stats['segundos'] }}</div><div class="podium-lbl text-white">🥈 Segundos</div></div>
                                    <div class="podium-box"><div class="podium-num" style="color:#b45309">{{ $stats['terceros'] }}</div><div class="podium-lbl text-white">🥉 Terceros</div></div>
                                </div>
                                <div class="mini-row"><span class="mini-lbl">Torneos jugados</span><span class="mini-val">{{ $stats['torneos'] }}</span></div>
                                <div class="mini-row"><span class="mini-lbl">Puntos acumulados</span><span class="mini-val text-warning">{{ $stats['puntos'] }} pts</span></div>
                            </div>
                        @endforeach
                    @else
                        <p class="text-secondary text-center py-3 font-Oswald mb-0" style="font-size: 1.4rem;">-- SIN DATOS DE TEMPORADA --</p>
                    @endif
                </div>
            </div>

            <div class="command-panel p-0 flex-grow-1">
                <div class="panel-header">
                    <span><i class="fas fa-chart-line me-2" style="color: var(--shonen-yellow);"></i> Evolución de Poder</span>
                    <span class="badge bg-white text-dark border border-dark" style="font-family: 'Oswald'; font-size: 0.95rem;">{{ $puntosTemporadaActual }} PTS ACTUALES</span>
                </div>
                <div class="p-4">
                    <div class="pts-chart-wrap" id="pts-chart"></div>
                    <div class="pts-labels" id="pts-labels"></div>
                    <div class="mini-row mt-3"><span class="mini-lbl">Última Batalla</span><span class="mini-val" style="color: var(--shonen-yellow);">{{ $ultimoEvento ?? '—' }}</span></div>
                </div>
            </div>
        </div>
    </div>

    {{-- NAVEGACIÓN POR PESTAÑAS DEL PERFIL PÚBLICO --}}
    <div class="pub-main-tabs" role="tablist">
        <button type="button" class="pub-tab-btn active" onclick="switchPubTab('combat', this)">
            <span><i class="fas fa-crosshairs"></i> Combate & Meta</span>
        </button>
        <button type="button" class="pub-tab-btn" onclick="switchPubTab('history', this)">
            <span><i class="fas fa-calendar-alt"></i> Historial <span class="badge bg-dark text-warning">{{ $historialEventos->count() }}</span></span>
        </button>
        @if($trofeos->isNotEmpty())
            <button type="button" class="pub-tab-btn" onclick="switchPubTab('trophies', this)">
                <span><i class="fas fa-medal"></i> Trofeos <span class="badge bg-dark text-warning">{{ $trofeos->count() }}</span></span>
            </button>
        @endif
    </div>

    {{-- TAB 1: COMBATE & META --}}
    <div id="pubTab-combat" class="pub-tab-pane">
        {{-- Vitrina Deck Firma S3 (Bronce+) --}}
        @if(!empty($signatureDeck) && ($auraMeta['rank'] ?? 0) >= 1)
            <div class="command-panel p-0 mb-4">
                <div class="panel-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span><i class="fas fa-layer-group me-2" style="color: var(--shonen-yellow);"></i> Vitrina: Último Deck S3</span>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-sm btn-warning text-dark fw-bold font-Oswald" onclick='copiarDeckAlBeyLab(@json($signatureDeck), @json($user->name))' title="Copiar este deck 3on3 y abrir en Bey-Lab PRO">
                            <i class="fas fa-copy me-1"></i> COPIAR DECK A BEY-LAB
                        </button>
                        <span class="aura-pill aura-pill-{{ $ownerTier }}"><span>{{ $auraMeta['short_label'] }}</span></span>
                    </div>
                </div>
                <div class="p-4">
                    <div class="row g-3">
                        @foreach($signatureDeck as $sIdx => $sd)
                            @php
                                $sdFin = $sd['finishes'] ?? [];
                                $sdNap = $sd['nap_neto'] ?? null;
                            @endphp
                            <div class="col-md-4">
                                <div class="p-3 bg-black border border-secondary h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div class="small fw-bold text-info">BEY 0{{ $sIdx + 1 }}</div>
                                            <button type="button" class="btn btn-sm btn-outline-light py-0 px-2" style="font-size:0.7rem;" onclick='copiarComboAlBeyLab(@json($sd))' title="Copiar combo para Bey-Lab PRO">
                                                <i class="fas fa-copy"></i> Copiar
                                            </button>
                                        </div>
                                        <div class="font-Oswald fs-4 text-white mt-1">{{ $sd['combo'] }}</div>
                                        <div class="d-flex flex-wrap gap-2 mt-2">
                                            @if($sd['winrate'] !== null)
                                                <span class="badge bg-success bg-opacity-25 text-success border border-success">{{ $sd['winrate'] }}% WR</span>
                                                <span class="badge {{ $sdNap >= 0 ? 'bg-info bg-opacity-25 text-info border-info' : 'bg-danger bg-opacity-25 text-danger border-danger' }} border">
                                                    {{ $sdNap >= 0 ? '+' : '' }}{{ number_format((float)$sdNap, 2) }} NAP
                                                </span>
                                                <span class="badge bg-dark text-white-50 border border-secondary">{{ $sd['wins'] }}W-{{ $sd['losses'] ?? 0 }}L</span>
                                            @else
                                                <span class="small text-warning fw-bold">Deck reciente registrado</span>
                                            @endif
                                        </div>
                                    </div>
                                    @if(($sd['total'] ?? 0) > 0)
                                        <div class="mt-3 pt-2 border-top border-secondary" style="font-size: 0.72rem;">
                                            <div class="d-flex justify-content-between text-white-50 mb-1">
                                                <span>Of. <strong class="text-success">+{{ number_format((float)($sd['nap_ofensivo'] ?? 0), 2) }}</strong></span>
                                                <span>Def. <strong class="text-danger">-{{ number_format((float)($sd['nap_defensivo'] ?? 0), 2) }}</strong></span>
                                            </div>
                                            <div class="d-flex justify-content-between text-center gap-1 mt-1">
                                                @foreach([
                                                    ['SP', $sdFin['spin_w'] ?? 0,   $sdFin['spin_l'] ?? 0,   'text-success'],
                                                    ['OV', $sdFin['over_w'] ?? 0,   $sdFin['over_l'] ?? 0,   'text-info'],
                                                    ['BU', $sdFin['burst_w'] ?? 0,  $sdFin['burst_l'] ?? 0,  'text-warning'],
                                                    ['XT', $sdFin['xtreme_w'] ?? 0, $sdFin['xtreme_l'] ?? 0, 'text-danger'],
                                                ] as [$fLbl, $fW, $fL, $fCol])
                                                    @php
                                                        $fTot = $fW + $fL;
                                                        $fPct = $fTot > 0 ? round(($fW / $fTot) * 100) : null;
                                                    @endphp
                                                    <div class="flex-fill bg-dark px-1 py-1 rounded">
                                                        <span class="{{ $fCol }} fw-bold">{{ $fLbl }}</span><br>
                                                        <span class="{{ $fPct === null ? 'text-secondary' : ($fPct >= 50 ? 'text-success' : 'text-danger') }} fw-bold">{{ $fPct !== null ? $fPct . '%' : '--' }}</span><br>
                                                        <span class="text-white-50" style="font-size:0.62rem;">{{ $fW }}W/{{ $fL }}L</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        {{-- Telemetría Aura S3 (Finishes W/L + NAP Bronce+ & Rivalidades Plata+) --}}
        @if(!empty($telemetry) && ($auraMeta['rank'] ?? 0) >= 1)
            @php
                $pubFin = $telemetry['finishes'];
                $pubRiv = $telemetry['rivalries'];
                $finishRows = [
                    ['label' => 'SPIN',   'w' => $pubFin['spin'] ?? 0,   'l' => $pubFin['spin_losses'] ?? 0,   'wp' => $pubFin['spin_w_pct'] ?? 0,   'lp' => $pubFin['spin_l_pct'] ?? 0],
                    ['label' => 'BURST',  'w' => $pubFin['burst'] ?? 0,  'l' => $pubFin['burst_losses'] ?? 0,  'wp' => $pubFin['burst_w_pct'] ?? 0,  'lp' => $pubFin['burst_l_pct'] ?? 0],
                    ['label' => 'OVER',   'w' => $pubFin['over'] ?? 0,   'l' => $pubFin['over_losses'] ?? 0,   'wp' => $pubFin['over_w_pct'] ?? 0,   'lp' => $pubFin['over_l_pct'] ?? 0],
                    ['label' => 'XTREME', 'w' => $pubFin['xtreme'] ?? 0, 'l' => $pubFin['xtreme_losses'] ?? 0, 'wp' => $pubFin['xtreme_w_pct'] ?? 0, 'lp' => $pubFin['xtreme_l_pct'] ?? 0],
                ];
            @endphp
            <div class="row g-4 mb-4">
                <div class="col-lg-{{ ($auraMeta['rank'] ?? 0) >= 2 ? '6' : '12' }}">
                    <div class="command-panel p-0 h-100">
                        <div class="panel-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <span><i class="fas fa-bolt me-2" style="color: var(--shonen-yellow);"></i> Finish Types S3 (W vs L)</span>
                            <div class="d-flex gap-1 align-items-center">
                                <span class="badge bg-black text-warning border border-warning">{{ $pubFin['winrate'] }}% WR</span>
                                <span class="badge bg-black {{ ($pubFin['nap_neto'] ?? 0) >= 0 ? 'text-info border-info' : 'text-danger border-danger' }} border">
                                    NAP {{ ($pubFin['nap_neto'] ?? 0) >= 0 ? '+' : '' }}{{ number_format((float)($pubFin['nap_neto'] ?? 0), 2) }}
                                </span>
                            </div>
                        </div>
                        <div class="p-4">
                            <div class="d-flex justify-content-between small text-white-50 mb-3 pb-2 border-bottom border-secondary">
                                <span>NAP Ofensivo: <strong class="text-success">+{{ number_format((float)($pubFin['nap_ofensivo'] ?? 0), 2) }}</strong> pts/bat</span>
                                <span>NAP Defensivo: <strong class="text-danger">-{{ number_format((float)($pubFin['nap_defensivo'] ?? 0), 2) }}</strong> pts/bat</span>
                            </div>
                            @foreach($finishRows as $fr)
                                @php
                                    $rowTot = $fr['w'] + $fr['l'];
                                    $wShare = $rowTot > 0 ? round(($fr['w'] / $rowTot) * 100, 1) : null;
                                    $lShare = $rowTot > 0 ? round(100 - $wShare, 1) : 0;
                                @endphp
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 0.78rem;">
                                        <span class="font-Oswald text-white" style="min-width: 68px; letter-spacing: 1px;">{{ $fr['label'] }}</span>
                                        <span class="{{ $wShare === null ? 'text-secondary' : ($wShare >= 50 ? 'text-success' : 'text-danger') }} fw-bold">
                                            {{ $wShare !== null ? $wShare . '% WR' : '--' }}
                                        </span>
                                        <span class="text-white-50 fw-bold">
                                            <span class="text-success">{{ $fr['w'] }}W</span> / <span class="text-danger">{{ $fr['l'] }}L</span>
                                        </span>
                                    </div>
                                    <div class="progress" style="height: 8px; background: #1e293b;">
                                        @if($rowTot > 0)
                                            <div class="progress-bar bg-success" role="progressbar" style="width: {{ $wShare }}%"></div>
                                            <div class="progress-bar bg-danger" role="progressbar" style="width: {{ $lShare }}%"></div>
                                        @else
                                            <div class="progress-bar bg-secondary" role="progressbar" style="width: 100%; opacity: 0.3;"></div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                @if(($auraMeta['rank'] ?? 0) >= 2)
                    <div class="col-lg-6">
                        <div class="command-panel p-0 h-100">
                            <div class="panel-header">
                                <span><i class="fas fa-fire me-2" style="color: var(--shonen-red);"></i> Rivalidades y Racha S3</span>
                            </div>
                            <div class="p-4">
                                <div class="mini-row"><span class="mini-lbl">Mejor racha consecutiva</span><span class="mini-val text-warning">{{ $pubRiv['best_streak'] }} victorias</span></div>
                                <div class="mini-row"><span class="mini-lbl">Némesis</span><span class="mini-val text-danger">{{ !empty($pubRiv['nemesis']) ? $pubRiv['nemesis']['name'] . ' (' . $pubRiv['nemesis']['wins'] . '-' . $pubRiv['nemesis']['losses'] . ')' : '—' }}</span></div>
                                <div class="mini-row"><span class="mini-lbl">Víctima favorita</span><span class="mini-val text-success">{{ !empty($pubRiv['favorite_victim']) ? $pubRiv['favorite_victim']['name'] . ' (' . $pubRiv['favorite_victim']['wins'] . '-' . $pubRiv['favorite_victim']['losses'] . ')' : '—' }}</span></div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- Combos Season Actual y Rendimiento Táctico --}}
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="command-panel p-0 h-100">
                    <div class="panel-header d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-hammer me-2" style="color: var(--shonen-blue);"></i> Top Combos (Season Actual)</span>
                        @if(count($topCombos) > 3)
                            <button type="button" class="btn btn-sm btn-outline-warning py-0 px-2 font-Oswald" id="btnToggleAllCombos" onclick="toggleAllProfileCombos()">VER TODOS ({{ count($topCombos) }})</button>
                        @endif
                    </div>
                    <div class="p-4">
                        @forelse($topCombos as $i => $combo)
                            @php
                                $comboPayload = [
                                    'blade'        => $combo->blade ?? '',
                                    'over_blade'   => $combo->over_blade ?? '',
                                    'assist_blade' => $combo->assist_blade ?? '',
                                    'ratchet'      => $combo->ratchet ?? '',
                                    'bit'          => $combo->bit ?? '',
                                    'combo'        => $combo->combo_name,
                                ];
                            @endphp
                            <div class="combo-row {{ $i >= 3 ? 'd-none extra-profile-combo' : '' }}">
                                <span class="combo-rank">#{{ $i + 1 }}</span>
                                <div style="flex:1; min-width:0">
                                    <div class="text-white text-truncate font-Oswald" style="font-size:1.2rem; letter-spacing: 1px;">{{ $combo->combo_name }}</div>
                                    <div class="d-flex flex-wrap gap-2 align-items-center mt-1" style="font-size:0.72rem;">
                                        <span class="text-white-50 fw-bold">{{ $combo->partidas }} bat. ({{ $combo->wins ?? 0 }}W-{{ $combo->losses ?? 0 }}L)</span>
                                        <span class="badge {{ ($combo->nap_neto ?? 0) >= 0 ? 'bg-info bg-opacity-25 text-info border-info' : 'bg-danger bg-opacity-25 text-danger border-danger' }} border">
                                            {{ ($combo->nap_neto ?? 0) >= 0 ? '+' : '' }}{{ number_format((float)($combo->nap_neto ?? 0), 2) }} NAP
                                        </span>
                                        <span class="text-white-50" title="Ofensivo / Defensivo">Of +{{ number_format((float)($combo->nap_ofensivo ?? 0), 2) }} / Def -{{ number_format((float)($combo->nap_defensivo ?? 0), 2) }}</span>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2 mt-1" style="font-size:0.68rem;">
                                        @foreach([
                                            ['SP', $combo->spin_w ?? 0,   $combo->spin_l ?? 0],
                                            ['OV', $combo->over_w ?? 0,   $combo->over_l ?? 0],
                                            ['BU', $combo->burst_w ?? 0,  $combo->burst_l ?? 0],
                                            ['XT', $combo->xtreme_w ?? 0, $combo->xtreme_l ?? 0],
                                        ] as [$fLbl, $fW, $fL])
                                            @php
                                                $fTot = $fW + $fL;
                                                $fPct = $fTot > 0 ? round(($fW / $fTot) * 100) : null;
                                            @endphp
                                            <span class="text-white-50">
                                                {{ $fLbl }}:
                                                <strong class="{{ $fPct === null ? 'text-secondary' : ($fPct >= 50 ? 'text-success' : 'text-danger') }}">{{ $fPct !== null ? $fPct . '%' : '--' }}</strong>
                                                ({{ $fW }}W/{{ $fL }}L)
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="d-flex flex-column align-items-end gap-1">
                                    <span class="combo-wr">{{ $combo->win_rate }}% WR</span>
                                    <button type="button" class="btn btn-sm btn-outline-info py-0 px-2" style="font-size:0.68rem;" onclick='copiarComboAlBeyLab(@json($comboPayload))' title="Copiar combo para pegar en Bey-Lab PRO">
                                        <i class="fas fa-copy"></i> BeyLab
                                    </button>
                                </div>
                            </div>
                        @empty
                            <p class="text-secondary text-center py-3 font-Oswald mb-0" style="font-size: 1.4rem;">-- SIN COMBATES EN LA SEASON ACTUAL --</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="command-panel p-0 h-100">
                    <div class="panel-header">
                        <span><i class="fas fa-crosshairs me-2" style="color: var(--shonen-red);"></i> Rendimiento Táctico</span>
                    </div>
                    <div class="p-4">
                        @forelse($winRatePorTipo as $tipo => $data)
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-end mb-1">
                                    <span class="font-Oswald" style="color:#fff; font-size: 1.15rem;">{{ $tipo }}</span>
                                    <span style="color:var(--shonen-yellow); font-weight: 900; font-size: 0.78rem;">
                                        {{ $data['torneos'] }} {{ $data['torneos'] == 1 ? 'Batalla' : 'Batallas' }}
                                        <span class="mx-1 text-white">|</span>
                                        {{ $data['tasa'] }}% WR
                                    </span>
                                </div>
                                <div class="wr-bar-bg" title="Win Rate en {{ $tipo }}: {{ $data['tasa'] }}%">
                                    <div class="wr-bar-fill {{ $data['tasa'] >= 70 ? 'amber' : '' }}" style="width:{{ $data['tasa'] }}%"></div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-4">
                                <i class="fas fa-ghost d-block mb-2" style="font-size: 2.5rem; color: #333;"></i>
                                <p class="text-secondary font-Oswald mb-0" style="font-size:1.4rem;">-- SIN ASISTENCIAS REGISTRADAS --</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- TAB 2: HISTORIAL DE COMBATE CON FILTRO RÁPIDO --}}
    <div id="pubTab-history" class="pub-tab-pane d-none">
        <div class="command-panel p-0">
            <div class="panel-header flex-wrap">
                <span><i class="fas fa-calendar-alt me-2 text-warning"></i> Historial de Combate</span>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-warning text-dark font-Oswald rounded-0 fw-bold js-hist-filter" data-filter="all" onclick="filterHistory('all', this)">TODOS</button>
                    <button type="button" class="btn btn-sm btn-outline-light font-Oswald rounded-0 fw-bold js-hist-filter" data-filter="podium" onclick="filterHistory('podium', this)">🥇 PODIOS</button>
                    <input type="text" id="histSearch" placeholder="Buscar torneo..." class="form-control form-control-sm bg-dark text-white border-secondary rounded-0" style="width: 170px;" oninput="filterHistory(currentHistFilter)">
                </div>
            </div>
            <div class="p-4" id="historyListWrap">
                @forelse($historialEventos as $evento)
                    @php
                        $p = mb_strtolower($evento->pivot->puesto ?? '');
                        $pillClass = 'result-part'; $pillText = 'Participó'; $isPodium = false;
                        if ($p == '1' || $p == 'primero') { $pillClass = 'result-1st'; $pillText = '1.º'; $isPodium = true; }
                        elseif ($p == '2' || $p == 'segundo') { $pillClass = 'result-2nd'; $pillText = '2.º'; $isPodium = true; }
                        elseif ($p == '3' || $p == 'tercero') { $pillClass = 'result-3rd'; $pillText = '3.º'; $isPodium = true; }
                        elseif ($p == '4' || $p == 'cuarto') { $pillClass = 'result-top'; $pillText = '4.º'; }
                    @endphp
                    <div class="event-row js-hist-row" data-podium="{{ $isPodium ? '1' : '0' }}" data-search="{{ mb_strtolower($evento->name . ' ' . ($evento->region->name ?? '')) }}">
                        <div class="event-date">{{ \Carbon\Carbon::parse($evento->date)->format('d M y') }}</div>
                        <div style="flex:1; min-width:0">
                            <div class="event-name text-truncate text-white">{{ $evento->name }}</div>
                            <div class="event-meta">{{ $evento->region->name ?? '—' }}</div>
                        </div>
                        <span class="result-pill {{ $pillClass }}"><span>{{ $pillText }}</span></span>
                        <a href="{{ route('events.show', $evento->id) }}" class="btn btn-light rounded-0 border-dark fw-bold px-3 py-1 text-uppercase" style="font-size:0.72rem; border-width: 2px;">Ver</a>
                    </div>
                @empty
                    <p class="text-secondary text-center py-4 font-Oswald mb-0" style="font-size: 1.5rem;">-- SIN HISTORIAL REGISTRADO --</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- TAB 3: GALERÍA DE TROFEOS --}}
    @if($trofeos->isNotEmpty())
        <div id="pubTab-trophies" class="pub-tab-pane d-none">
            <div class="command-panel p-0">
                <div class="panel-header">
                    <span><i class="fas fa-medal me-2" style="color: var(--shonen-yellow);"></i> Galería de Trofeos</span>
                    <span class="badge bg-white text-dark border border-dark" style="font-family: 'Oswald'; font-size: 0.95rem;">{{ $trofeos->count() }} OBTENIDOS</span>
                </div>
                <div class="p-4">
                    <div class="badge-grid">
                        @foreach($trofeos as $trofeo)
                            <div class="badge-item {{ ($trofeo->pivot->count ?? 0) == 0 ? 'locked' : '' }}">
                                <div class="badge-icon">
                                    @if($trofeo->image) <img src="{{ asset('storage/' . $trofeo->image) }}" style="width:30px;height:30px;object-fit:contain">
                                    @else 🏆 @endif
                                </div>
                                <div class="badge-name">{{ $trofeo->name }}</div>
                                @if(($trofeo->pivot->count ?? 0) > 1)
                                    <div class="font-Oswald mt-1" style="font-size:1.15rem; color:var(--shonen-yellow);">x{{ $trofeo->pivot->count }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
</div>
@endsection

@section('scripts')
@if(($auraMeta['rank'] ?? 0) >= 2)
    @php
        $s3Data = $statsPorTemporada->get('Temporada 3') ?? [];
        $podiumsPub = (int) (($s3Data['primeros'] ?? 0) + ($s3Data['segundos'] ?? 0) + ($s3Data['terceros'] ?? 0));
    @endphp
    @include('partials.blader-card', [
        'tier'       => $ownerTier,
        'userId'     => $user->id,
        'userName'   => $user->name,
        'avatarUrl'  => $user->profile->avatar_url,
        'subtitulo'  => $user->profile->subtitulo,
        'regionName' => $user->profile->region->name ?? 'España',
        'teamName'   => optional($user->teams->first())->name,
        'seasonRank' => $seasonRank ?? null,
        'pointsS3'   => $user->profile->points_x3 ?? 0,
        'winrateS3'  => $telemetry['finishes']['winrate'] ?? 0,
        'podiumsS3'  => $podiumsPub,
        'topCombo'   => $telemetry['top_combo_s3'] ?? null,
    ])
@endif
<script>
    function switchPubTab(tabKey, btn) {
        document.querySelectorAll('.pub-tab-pane').forEach(el => el.classList.add('d-none'));
        document.querySelectorAll('.pub-tab-btn').forEach(b => b.classList.remove('active'));
        const pane = document.getElementById('pubTab-' + tabKey);
        if (pane) pane.classList.remove('d-none');
        if (btn) btn.classList.add('active');
    }

    function toggleQrBox() {
        const box = document.getElementById('qrBoxCollapse');
        if (box) box.classList.toggle('d-none');
    }

    let currentHistFilter = 'all';
    function filterHistory(mode, btn) {
        currentHistFilter = mode;
        if (btn) {
            document.querySelectorAll('.js-hist-filter').forEach(b => {
                b.classList.remove('btn-warning', 'text-dark');
                b.classList.add('btn-outline-light');
            });
            btn.classList.remove('btn-outline-light');
            btn.classList.add('btn-warning', 'text-dark');
        }
        const q = (document.getElementById('histSearch')?.value || '').trim().toLowerCase();
        document.querySelectorAll('.js-hist-row').forEach(row => {
            const matchesPodium = mode !== 'podium' || row.dataset.podium === '1';
            const matchesText = !q || (row.dataset.search || '').includes(q);
            row.style.display = (matchesPodium && matchesText) ? '' : 'none';
        });
    }

    // Gráfica
    const ptsData = @json($graficaPuntos);
    const ptsLabels = @json($graficaLabels);
    const chart = document.getElementById('pts-chart');
    const labels = document.getElementById('pts-labels');

    if (chart && ptsData.length) {
        const max = Math.max(...ptsData, 1);
        ptsData.forEach((v, i) => {
            const bar = document.createElement('div');
            bar.className = 'pts-bar' + (i === ptsData.length - 1 ? ' highlight' : '');
            bar.style.height = Math.max(4, Math.round((v / max) * 96)) + 'px';
            bar.title = (ptsLabels[i] ?? '') + ': ' + v + ' pts';
            chart.appendChild(bar);
            const lbl = document.createElement('span');
            lbl.textContent = ptsLabels[i] ?? '';
            labels.appendChild(lbl);
        });
    }

    @if(($ownerTier ?? null) === 'oro')
    (function () {
        const c = document.getElementById('goldHeroParticles');
        if (!c) return;
        const ctx = c.getContext('2d');
        const resize = () => { c.width = c.offsetWidth; c.height = c.offsetHeight; };
        resize();
        window.addEventListener('resize', resize);
        const pts = Array.from({ length: 22 }, () => ({
            x: Math.random() * c.width,
            y: Math.random() * c.height,
            r: Math.random() * 2 + 0.8,
            vy: -(Math.random() * 0.45 + 0.15),
            a: Math.random() * 0.7 + 0.25
        }));
        function tick() {
            ctx.clearRect(0, 0, c.width, c.height);
            pts.forEach(p => {
                p.y += p.vy;
                if (p.y < -4) { p.y = c.height + 4; p.x = Math.random() * c.width; }
                ctx.beginPath();
                ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                ctx.fillStyle = `rgba(255, 215, 0, ${p.a})`;
                ctx.fill();
            });
            requestAnimationFrame(tick);
        }
        tick();
    })();
    @endif

    function switchSeason(temporada, btn) {
        document.querySelectorAll('.season-data').forEach(el => el.style.display = 'none');
        document.querySelectorAll('.season-tab').forEach(el => el.classList.remove('active'));
        const slug = temporada.toString().toLowerCase().replace(/\s+/g, '-').replace(/[^\w\-]+/g, '');
        const target = document.getElementById('season-' + slug);
        if (target) target.style.display = '';
        btn.classList.add('active');
    }

    function toggleAllProfileCombos() {
        const extras = document.querySelectorAll('.extra-profile-combo');
        const btn = document.getElementById('btnToggleAllCombos');
        const hidden = extras.length > 0 && extras[0].classList.contains('d-none');
        extras.forEach(el => el.classList.toggle('d-none', !hidden));
        if (btn) {
            btn.textContent = hidden ? 'VER MENOS' : 'VER TODOS (' + (extras.length + 3) + ')';
        }
    }

    function copiarComboAlBeyLab(comboObj) {
        const clean = {
            blade: comboObj.blade || '',
            over_blade: comboObj.over_blade || '',
            assist_blade: comboObj.assist_blade || '',
            ratchet: comboObj.ratchet || '',
            bit: comboObj.bit || ''
        };
        try {
            localStorage.setItem('sbbl_beylab_clipboard_combo', JSON.stringify(clean));
        } catch (e) {}
        const text = [clean.blade, clean.over_blade, clean.assist_blade, clean.ratchet, clean.bit].filter(Boolean).join(' ');
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).catch(() => {});
        }
        if (confirm('Combo "' + text + '" copiado para Bey-Lab PRO.\n¿Quieres abrir Bey-Lab PRO ahora para pegarlo?')) {
            window.location.href = '{{ route("stats.index") }}?tab=lab&paste_combo=1';
        }
    }

    function copiarDeckAlBeyLab(deckArr, ownerName) {
        const cleanDeck = (deckArr || []).slice(0, 3).map(c => ({
            blade: c.blade || '',
            over_blade: c.over_blade || '',
            assist_blade: c.assist_blade || '',
            ratchet: c.ratchet || '',
            bit: c.bit || ''
        }));
        try {
            localStorage.setItem('sbbl_beylab_clipboard_deck', JSON.stringify({
                owner: ownerName || '',
                deck: cleanDeck
            }));
        } catch (e) {}
        const text = cleanDeck.map((c, i) => (i + 1) + '. ' + [c.blade, c.over_blade, c.assist_blade, c.ratchet, c.bit].filter(Boolean).join(' ')).join('\n');
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).catch(() => {});
        }
        if (confirm('Deck 3on3 de ' + (ownerName || 'Blader') + ' copiado.\n¿Quieres abrir Bey-Lab PRO y cargarlo como rival automáticamente?')) {
            window.location.href = '{{ route("stats.index") }}?tab=lab&paste_deck=1';
        }
    }

    function copyProfile(btn) {
        const url = '{{ url('/blader/' . $canonicalSlug) }}';
        navigator.clipboard.writeText(url).then(() => {
            const span = btn.querySelector('span');
            const orig = span.innerHTML;
            span.innerHTML = '<i class="fas fa-check me-1"></i> ¡Copiado!';
            btn.style.background = 'var(--shonen-yellow)';
            btn.style.color = '#000';
            setTimeout(() => {
                span.innerHTML = orig;
                btn.style.background = '';
                btn.style.color = '';
            }, 2000);
        });
    }
</script>
@endsection
