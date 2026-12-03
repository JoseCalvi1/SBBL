@extends('layouts.app')

@section('title', 'Centro de Mando Blader - SBBL')

@section('styles')
<style>
    /* --- AVATAR Y MARCO (100% Circulares y Limpios) --- */
    .profile-avatar-container {
        position: relative;
        width: 148px;
        height: 148px;
        margin: -74px auto 24px auto;
        z-index: 10;
        border-radius: 50%;
    }
    .profile-img-base {
        position: absolute;
        top: 0; left: 0;
        width: 100%; height: 100%;
        object-fit: cover;
        border-radius: 50% !important;
        border: 4px solid var(--sbbl-gold);
        background: var(--sbbl-blue-1);
        box-shadow: 0 6px 18px rgba(0,0,0,0.85);
    }
    .profile-img-frame {
        position: absolute;
        top: 0; left: 0;
        width: 100%; height: 100%;
        object-fit: cover;
        border-radius: 50% !important;
        z-index: 2;
    }

    /* --- NOMBRE DEL PILOTO --- */
    .pilot-name {
        font-family: 'Oswald', cursive;
        font-size: clamp(2.1rem, 4vw, 3rem);
        color: var(--sbbl-gold);
        text-shadow: 3px 3px 0px #000, 5px 5px 0px var(--sbbl-blue-3);
        letter-spacing: 1.5px;
        word-wrap: break-word;
        line-height: 1.05;
        text-align: center;
        width: 100%;
        display: block;
    }

    /* --- ETIQUETAS Y ACCIONES COMPACTAS --- */
    .sub-badge {
        font-family: 'Oswald', cursive;
        font-size: 1.05rem;
        padding: 4px 14px;
        border-radius: 0;
        border: 2px solid #000;
        background: #000;
        letter-spacing: 1px;
        box-shadow: 3px 3px 0 var(--sbbl-blue-3);
        transform: skewX(-6deg);
        display: inline-block;
    }
    .sub-badge > span { display: block; transform: skewX(6deg); }

    .tool-tile {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 4px;
        padding: 10px 8px;
        background: #000;
        border: 2px solid #2b3a55;
        color: #f8fafc;
        text-decoration: none;
        font-family: 'Oswald', sans-serif;
        font-size: 0.85rem;
        letter-spacing: 0.8px;
        text-transform: uppercase;
        transition: 0.18s ease;
        width: 100%;
        cursor: pointer;
    }
    .tool-tile i { font-size: 1.15rem; }
    .tool-tile:hover {
        border-color: var(--sbbl-gold);
        color: var(--sbbl-gold);
        transform: translate(-2px, -2px);
        box-shadow: 3px 3px 0 var(--shonen-red);
    }
    .tool-tile-gold { border-color: rgba(255, 215, 0, 0.5); color: #ffd700; }
    .tool-tile-cyan { border-color: rgba(0, 229, 255, 0.45); color: #38bdf8; }

    /* --- KPI STRIP SHONEN --- */
    .kpi-shonen {
        background: #060b16;
        border: 2px solid #1e293b;
        border-left: 4px solid var(--sbbl-gold);
        padding: 14px 12px;
        text-align: center;
        height: 100%;
        transition: 0.2s;
    }
    .kpi-shonen:hover {
        border-color: var(--sbbl-gold);
        transform: translateY(-2px);
        box-shadow: 4px 4px 0 #000;
    }
    .kpi-shonen-val {
        font-family: 'Oswald', sans-serif;
        font-size: 2rem;
        line-height: 1;
        display: block;
    }
    .kpi-shonen-lbl {
        font-size: 0.7rem;
        font-weight: 800;
        letter-spacing: 1px;
        text-transform: uppercase;
        color: #94a3b8;
        margin-top: 6px;
        display: block;
    }

    /* --- PESTAÑAS DE MANDO SHONEN --- */
    .shonen-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        border-bottom: 4px solid #000;
        padding-bottom: 12px;
        margin-bottom: 24px;
    }
    .shonen-tab-btn {
        background: #000;
        color: #cbd5e1;
        border: 2px solid #334155;
        padding: 10px 22px;
        font-family: 'Oswald', sans-serif;
        font-size: 1.15rem;
        letter-spacing: 1px;
        text-transform: uppercase;
        transform: skewX(-6deg);
        cursor: pointer;
        transition: 0.18s ease;
        box-shadow: 4px 4px 0 #000;
    }
    .shonen-tab-btn > span {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transform: skewX(6deg);
    }
    .shonen-tab-btn:hover {
        border-color: var(--sbbl-gold);
        color: #fff;
    }
    .shonen-tab-btn.active {
        background: var(--sbbl-gold);
        color: #000;
        border-color: #000;
        font-weight: 700;
        box-shadow: 4px 4px 0 var(--shonen-red);
    }

    /* --- NAV TEMPORAL (Meses) --- */
    .time-nav {
        background: #000;
        border: 3px solid var(--sbbl-gold);
        border-radius: 0;
        padding: 5px 15px;
        display: inline-flex;
        align-items: center;
        gap: 15px;
        box-shadow: 4px 4px 0 #000;
        transform: skewX(-5deg);
    }
    .time-nav > * { transform: skewX(5deg); }
    .time-nav a { transition: 0.2s; color: #fff; }
    .time-nav a:hover { color: var(--shonen-cyan) !important; transform: scale(1.2) skewX(5deg); }

    /* --- TARJETAS DE EVENTOS (Historial) --- */
    .event-card-shonen {
        background: var(--sbbl-blue-2);
        border: 3px solid #000;
        border-radius: 0;
        transition: 0.2s;
        box-shadow: 5px 5px 0 #000;
    }
    .event-card-shonen:hover {
        border-color: var(--sbbl-gold);
        box-shadow: 6px 6px 0 var(--shonen-red);
        transform: translate(-3px, -3px);
    }
    .event-card-shonen img { border-bottom: 3px solid #000; }

    /* --- BARRA DISCORD INTEGRADA --- */
    .discord-strip {
        background: linear-gradient(90deg, rgba(88, 101, 242, 0.16), rgba(0, 0, 0, 0.85));
        border: 2px solid #5865F2;
        padding: 12px 16px;
    }
</style>
@endsection

@section('content')
@if (Auth::check() && (Auth::user()->profile->id == $profile->id || Auth::user()->hasRole('admin')))
@php
    $ownerRank = $auraMeta['rank'] ?? 0;
    $isAdmin = Auth::user()->hasRole('admin');
    $coinCount = 0;
    $trophy = DB::table('trophies')->where('name', 'SBBL Coin')->first();
    if ($trophy) {
        $coinCount = DB::table('profilestrophies')
            ->where('trophies_id', $trophy->id)
            ->where('profiles_id', $profile->user->id)
            ->value('count') ?? 0;
    }
    $podiumsS3 = (int) (($seasonEventsSummary->primeros ?? 0) + ($seasonEventsSummary->segundos ?? 0) + ($seasonEventsSummary->terceros ?? 0));
    $winrateS3 = $telemetry['finishes']['winrate'] ?? 0;
    $hasTelemetry = !empty($telemetry) && ($ownerRank >= 1 || $isAdmin);
    $defaultTab = (request()->has('month') || request()->has('year') || !$hasTelemetry) ? 'battles' : 'analytics';
@endphp

<div class="container py-4">

    {{-- ALERTAS DEL SISTEMA --}}
    @if(session('success') || session('error'))
        <div class="mb-4">
            @if(session('success'))
                <div class="alert alert-shonen alert-shonen-success d-flex align-items-center">
                    <div><i class="fa fa-check-circle me-2"></i> {{ session('success') }}</div>
                </div>
            @elseif(session('error'))
                <div class="alert alert-shonen alert-shonen-danger d-flex align-items-center">
                    <div><i class="fa fa-exclamation-triangle me-2"></i> {{ session('error') }}</div>
                </div>
            @endif
        </div>
    @endif

    {{-- COCKPIT SUPERIOR (2 COLUMNAS) --}}
    <div class="row g-4 align-items-stretch">

        {{-- COLUMNA IZQUIERDA: FICHA DE PILOTO --}}
        <div class="col-lg-4">
            <div class="command-panel h-100 d-flex flex-column {{ $auraMeta['card_class'] ?? '' }}">
                <div class="{{ $auraMeta['hero_class'] ?? '' }}"
                     style="background-image: url('{{ $profile->fondo_url }}');
                            height: 128px;
                            background-size: cover;
                            background-position: center;
                            border-bottom: 4px solid #000;
                            filter: contrast(1.1) brightness(0.85);">
                </div>

                <div class="p-4 pt-0 text-center d-flex flex-column flex-grow-1">
                    {{-- Avatar Circular con anillo CSS --}}
                    <div class="profile-avatar-container {{ $auraMeta['avatar_class'] ?? '' }}">
                        @php
                            $imgPadding = strpos($profile->avatar_url, '.gif') !== false ? 'padding: 15px;' : '';
                        @endphp
                        <img src="{{ $profile->avatar_url }}" class="profile-img-base" style="{{ $imgPadding }}" loading="lazy">
                        @if($profile->marco_url)
                            <img src="{{ $profile->marco_url }}" class="profile-img-frame" loading="lazy">
                        @endif
                    </div>

                    {{-- Nombre + ID --}}
                    <h2 class="pilot-name mb-1" title="{{ $profile->user->name }}">
                        @include('partials.aura-name', ['name' => $profile->user->name, 'tier' => $ownerTier ?? null])
                    </h2>
                    <div class="small fw-bold text-white-50 mb-2" style="letter-spacing: 1px;">
                        PILOT ID #{{ str_pad($profile->user->id, 4, '0', STR_PAD_LEFT) }}
                    </div>

                    {{-- Badges Aura + Antigüedad --}}
                    @if(!empty($ownerTier))
                        <div class="d-flex justify-content-center align-items-center gap-2 flex-wrap mb-2">
                            <span class="aura-pill aura-pill-{{ $ownerTier }}">
                                <span>{!! $auraMeta['badge_svg'] !!} {{ $auraMeta['label'] }}</span>
                            </span>
                            @if(!empty($tenureBadge))
                                <span class="tenure-badge" title="{{ $tenureBadge['label'] }}">{{ $tenureBadge['code'] }}</span>
                            @endif
                        </div>
                    @endif

                    @if($profile->subtitulo && !empty($ownerTier))
                        <div class="mb-3">
                            <span class="d-inline-block px-3 py-1 bg-black border-start border-warning border-3 text-white fw-bold small fst-italic">
                                "{{ $profile->subtitulo }}"
                            </span>
                        </div>
                    @endif

                    {{-- Ubicación --}}
                    <div class="mb-4">
                        <span class="badge bg-black border border-secondary text-uppercase py-2 px-3 text-white" style="font-family: 'Oswald', cursive; font-size: 0.95rem; letter-spacing: 1px; transform: skewX(-5deg); display: inline-block;">
                            <span style="transform: skewX(5deg); display: block;">
                                <i class="fas fa-map-marker-alt text-warning me-1"></i>
                                {{ $profile->province ? $profile->province->name . ', ' : '' }}{{ $profile->region->name ?? 'ZONA DESCONOCIDA' }}
                            </span>
                        </span>
                    </div>

                    {{-- Acciones Principales --}}
                    <div class="d-grid gap-2 mt-auto">
                        <a href="{{ route('profiles.edit', ['profile' => $profile->id]) }}" class="btn-shonen btn-shonen-info text-center w-100">
                            <span><i class="fas fa-sliders-h me-1"></i> CALIBRAR ARMADURA</span>
                        </a>
                        <a href="{{ $profile->user->publicProfileUrl() }}" class="btn btn-outline-light rounded-0 fw-bold font-Oswald py-2" target="_blank">
                            <i class="fas fa-external-link-alt me-1"></i> VER PERFIL PÚBLICO
                        </a>

                        {{-- Herramientas PRO en cuadrícula compacta 2x2 --}}
                        @if($ownerRank >= 2 || $isAdmin)
                            <div class="row g-2 mt-1">
                                <div class="col-6">
                                    <button type="button" class="tool-tile tool-tile-gold" data-bs-toggle="modal" data-bs-target="#bladerCardModal">
                                        <i class="fas fa-id-badge"></i>
                                        <span>Blader Card</span>
                                    </button>
                                </div>
                                <div class="col-6">
                                    <a href="{{ route('collection.index') }}" class="tool-tile tool-tile-cyan">
                                        <i class="fas fa-box-open"></i>
                                        <span>Mi Arsenal</span>
                                    </a>
                                </div>
                                @if($ownerRank >= 3 || $isAdmin)
                                    <div class="col-6">
                                        <a href="{{ route('profiles.wrapped', $profile) }}" class="tool-tile tool-tile-gold">
                                            <i class="fas fa-sparkles"></i>
                                            <span>Wrapped S3</span>
                                        </a>
                                    </div>
                                    <div class="col-6">
                                        <a href="{{ route('profiles.export', $profile) }}" class="tool-tile">
                                            <i class="fas fa-file-csv"></i>
                                            <span>Exportar CSV</span>
                                        </a>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- COLUMNA DERECHA: NIVEL DE PODER + LICENCIA + DISCORD --}}
        <div class="col-lg-8 d-flex flex-column gap-4">

            {{-- PANEL A: NIVEL DE PODER S3 (4 KPIs) --}}
            <div class="command-panel p-0">
                <div class="panel-header">
                    <span><i class="fas fa-bolt me-2" style="color: var(--sbbl-gold);"></i> Nivel de Poder — Temporada 3</span>
                    @if(!empty($seasonRank))
                        <span class="badge bg-warning text-dark border border-dark" style="font-family: 'Oswald', cursive; font-size: 1rem; transform: skewX(-5deg);">
                            <span style="display:block; transform:skewX(5deg);">RANK #{{ $seasonRank }} NACIONAL</span>
                        </span>
                    @else
                        <span class="badge bg-white text-dark border border-dark" style="font-family: 'Oswald', cursive; font-size: 1rem; transform: skewX(-5deg);">
                            <span style="display:block; transform:skewX(5deg);">ONLINE</span>
                        </span>
                    @endif
                </div>

                <div class="p-4" style="background: var(--sbbl-blue-1);">
                    <div class="row g-3">
                        <div class="col-6 col-md-3">
                            <div class="kpi-shonen" style="border-left-color: var(--shonen-cyan);">
                                <span class="kpi-shonen-val" style="color: var(--shonen-cyan);">{{ $profile->points_x3 ?? 0 }}</span>
                                <span class="kpi-shonen-lbl">Puntos S3</span>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="kpi-shonen" style="border-left-color: #22c55e;">
                                <span class="kpi-shonen-val text-success">{{ $winrateS3 }}%</span>
                                <span class="kpi-shonen-lbl">Winrate Arena</span>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="kpi-shonen" style="border-left-color: var(--sbbl-gold);">
                                <span class="kpi-shonen-val text-warning">{{ $podiumsS3 }}</span>
                                <span class="kpi-shonen-lbl">Podios S3</span>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="kpi-shonen" style="border-left-color: #a855f7;">
                                <span class="kpi-shonen-val text-white">{{ number_format($coinCount) }}</span>
                                <span class="kpi-shonen-lbl">Lagartos 🦎</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- PANEL B: APOYO MECENAS, FACCIONES Y DISCORD --}}
            <div class="command-panel p-0 flex-grow-1 d-flex flex-column">
                <div class="panel-header" style="border-bottom-color: var(--shonen-red);">
                    <span><i class="fas fa-id-card me-2" style="color: var(--shonen-red);"></i> Apoyo Mecenas & Conexiones</span>
                </div>

                <div class="p-4 flex-grow-1 d-flex flex-column justify-content-between gap-3" style="background: var(--sbbl-blue-1);">
                    {{-- Aportación Mecenas --}}
                    @if($subscription)
                        @php
                            $planName = strtolower($subscription->plan->slug);
                            $claseNivel = $planName === 'oro' ? 'suscripcion-nivel-3' : ($planName === 'plata' ? 'suscripcion-nivel-2' : 'suscripcion-nivel-1');
                            $periodo = $subscription->period === 'monthly' ? 'Mensual' : 'Anual';
                        @endphp
                        <div class="d-flex flex-wrap align-items-center justify-content-between p-3 bg-black border border-secondary gap-2" style="transform: skewX(-2deg);">
                            <div style="transform: skewX(2deg);">
                                <h5 class="mb-1 text-uppercase font-Oswald fs-3 {{ $claseNivel }}">
                                    Mecenas Aura {{ ucfirst($planName) }}
                                    @if(!empty($tenureBadge))
                                        <span class="tenure-badge ms-1" title="{{ $tenureBadge['label'] }}">{{ $tenureBadge['code'] }}</span>
                                    @endif
                                </h5>
                                <small class="text-white fw-bold d-block">
                                    Vigente hasta: <span style="color: var(--shonen-cyan);">{{ $subscription->ended_at ? $subscription->ended_at->format('d/m/Y') : 'Activo' }}</span>
                                    @if(($auraMeta['discount_percent'] ?? 0) > 0)
                                        · <span class="text-warning">{{ $auraMeta['discount_percent'] }}% dto. de agradecimiento en Merch</span>
                                    @endif
                                </small>
                            </div>
                            <div class="d-flex align-items-center gap-2" style="transform: skewX(2deg);">
                                <span class="sub-badge {{ $claseNivel }}"><span>{{ $periodo }}</span></span>
                                @if($planName !== 'oro')
                                    <a href="{{ route('planes.index') }}" class="btn btn-sm btn-outline-warning font-Oswald rounded-0">MEJORAR</a>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="bg-black border border-secondary d-flex flex-wrap align-items-center justify-content-between gap-3 p-3">
                            <div>
                                <span class="text-white fw-bold font-Oswald fs-4 d-block">APOYA EL MANTENIMIENTO DE LA SBBL</span>
                                <small class="text-white-50">Colabora con el mantenimiento web y recibe Skins CSS, Blader Card PNG, Story Post-Torneo, Bey-Lab PRO y Scout Personal como agradecimiento.</small>
                            </div>
                            <a href="{{ route('planes.index') }}" class="btn-shonen btn-shonen-warning">
                                <span><i class="fas fa-bolt me-1"></i> SER MECENAS</span>
                            </a>
                        </div>
                    @endif

                    {{-- Invitaciones Pendientes --}}
                    @if(!$invitacionesPendientes->isEmpty())
                        <div class="p-3" style="background: rgba(255, 42, 42, 0.12); border: 2px solid var(--shonen-red);">
                            <h6 class="text-danger text-uppercase fs-5 mb-2 font-Oswald">
                                <i class="fas fa-exclamation-triangle me-2"></i> ¡SOLICITUDES DE FACCIÓN PENDIENTES!
                            </h6>
                            @foreach ($invitacionesPendientes as $invitacion)
                                <div class="d-flex flex-wrap justify-content-between align-items-center bg-black p-2 border border-danger mb-2 gap-2">
                                    <span class="text-white fw-bold small ms-1">
                                        Equipo: <strong style="color: var(--sbbl-gold); font-family: 'Oswald', cursive; font-size: 1.2rem;">{{ $invitacion->team->name }}</strong>
                                    </span>
                                    <div class="d-flex gap-2">
                                        <form action="{{ route('invitations.accept', $invitacion) }}" method="POST" class="d-inline">
                                            @csrf <button class="btn btn-success btn-sm rounded-0 fw-bold px-3">ACEPTAR</button>
                                        </form>
                                        <form action="{{ route('invitations.reject', $invitacion) }}" method="POST" class="d-inline">
                                            @csrf <button class="btn btn-danger btn-sm rounded-0 fw-bold px-3">RECHAZAR</button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    {{-- Conexión Discord integrada en estética Shonen --}}
                    <div class="discord-strip d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <i class="fab fa-discord fa-2x" style="color: #7289da;"></i>
                            <div>
                                <div class="font-Oswald text-white fs-5 lh-1 mb-1">CONEXIÓN CON DISCORD</div>
                                @if(Auth::user()->discord_id)
                                    <div class="small text-success fw-bold"><i class="fas fa-check-circle me-1"></i> Cuenta sincronizada con el servidor oficial SBBL</div>
                                @else
                                    <div class="small text-white-50">Vincula tu cuenta para acceder a los canales de torneos y comunidad.</div>
                                    <div class="small text-warning fw-bold mt-1">
                                        <i class="fas fa-exclamation-triangle me-1"></i> Importante: entra primero al servidor de Discord y haz la vinculación después. Si la haces antes de entrar, no funcionará.
                                    </div>
                                @endif
                            </div>
                        </div>
                        @if(!Auth::user()->discord_id)
                            <a href="{{ route('discord.login') }}" class="btn btn-sm fw-bold rounded-0 px-3 py-2 font-Oswald" style="background:#5865F2; color:#fff; border:2px solid #000; box-shadow:3px 3px 0 #000;">
                                <i class="fab fa-discord me-1"></i> VINCULAR DISCORD
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- SECCIÓN INFERIOR CON PESTAÑAS SHONEN --}}
    <div class="mt-5">
        <div class="shonen-tabs" role="tablist">
            @if($hasTelemetry)
                <button type="button" class="shonen-tab-btn {{ $defaultTab === 'analytics' ? 'active' : '' }}" data-tab="analytics" onclick="switchShowTab('analytics', this)">
                    <span><i class="fas fa-crosshairs"></i> Telemetría & Scout S3</span>
                </button>
            @endif
            <button type="button" class="shonen-tab-btn {{ $defaultTab === 'battles' ? 'active' : '' }}" data-tab="battles" onclick="switchShowTab('battles', this)">
                <span><i class="fas fa-calendar-alt"></i> Registro de Batallas <span class="badge bg-dark text-warning ms-1">{{ $eventos->count() }}</span></span>
            </button>
        </div>

        {{-- TAB 1: TELEMETRÍA & SCOUT PERSONAL --}}
        @if($hasTelemetry)
            @php
                $fin = $telemetry['finishes'];
                $riv = $telemetry['rivalries'];
                $tRank = $ownerRank;
            @endphp
            <div id="showTab-analytics" class="show-tab-pane {{ $defaultTab === 'analytics' ? '' : 'd-none' }}">
                <div class="command-panel p-0">
                    <div class="panel-header">
                        <span><i class="fas fa-crosshairs me-2 text-warning"></i> Telemetría de Combate S3</span>
                        <span class="aura-pill aura-pill-{{ $ownerTier ?: 'oro' }}"><span>{{ $auraMeta['short_label'] ?: 'ADMIN' }}</span></span>
                    </div>
                    <div class="p-4" style="background: var(--sbbl-blue-1);">
                        <div class="row g-4">
                            <div class="col-lg-6">
                                <h5 class="font-Oswald text-white mb-3">DESGLOSE DE VICTORIAS ({{ $fin['wins'] }}W - {{ $fin['losses'] }}L · {{ $fin['winrate'] }}% WR)</h5>
                                @foreach([
                                    ['label' => 'XTREME FINISH (3 PTS)', 'count' => $fin['xtreme'], 'pct' => $fin['xtreme_pct'], 'bar' => 'bg-warning'],
                                    ['label' => 'BURST FINISH (2 PTS)',  'count' => $fin['burst'],  'pct' => $fin['burst_pct'],  'bar' => 'bg-danger'],
                                    ['label' => 'OVER FINISH (2 PTS)',   'count' => $fin['over'],   'pct' => $fin['over_pct'],   'bar' => 'bg-info'],
                                    ['label' => 'SPIN FINISH (1 PT)',    'count' => $fin['spin'],   'pct' => $fin['spin_pct'],   'bar' => 'bg-success'],
                                ] as $fRow)
                                    <div class="mb-2">
                                        <div class="d-flex justify-content-between small fw-bold text-white mb-1">
                                            <span>{{ $fRow['label'] }}</span>
                                            <span>{{ $fRow['count'] }} ({{ $fRow['pct'] }}%)</span>
                                        </div>
                                        <div class="progress bg-black border border-secondary" style="height: 10px; border-radius: 0;">
                                            <div class="progress-bar {{ $fRow['bar'] }}" style="width: {{ $fRow['pct'] }}%;"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="col-lg-6">
                                <h5 class="font-Oswald text-white mb-3">RIVALIDADES Y RACHAS S3</h5>
                                @if($tRank >= 2 || $isAdmin)
                                    <div class="row g-2">
                                        <div class="col-12">
                                            <div class="p-3 bg-black border border-warning d-flex justify-content-between align-items-center">
                                                <span class="small fw-bold text-white-50">🔥 MEJOR RACHA DE PARTIDAS</span>
                                                <span class="font-Oswald fs-3 text-warning">{{ $riv['best_streak'] }} VICTORIAS</span>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="p-3 bg-black border border-danger h-100">
                                                <div class="small fw-bold text-danger">💀 TU NÉMESIS</div>
                                                @if(!empty($riv['nemesis']))
                                                    <div class="font-Oswald fs-4 text-white text-truncate">{{ $riv['nemesis']['name'] }}</div>
                                                    <div class="small text-white-50">Balance: {{ $riv['nemesis']['wins'] }}W - {{ $riv['nemesis']['losses'] }}L</div>
                                                @else
                                                    <div class="small text-secondary mt-1">Sin rival con 2+ cruces</div>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="p-3 bg-black border border-success h-100">
                                                <div class="small fw-bold text-success">🎯 VÍCTIMA FAVORITA</div>
                                                @if(!empty($riv['favorite_victim']))
                                                    <div class="font-Oswald fs-4 text-white text-truncate">{{ $riv['favorite_victim']['name'] }}</div>
                                                    <div class="small text-white-50">Balance: {{ $riv['favorite_victim']['wins'] }}W - {{ $riv['favorite_victim']['losses'] }}L</div>
                                                @else
                                                    <div class="small text-secondary mt-1">Sin rival con 2+ cruces</div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div class="p-4 bg-black border border-secondary text-center">
                                        <i class="fas fa-lock text-info fs-3 mb-2"></i>
                                        <div class="font-Oswald text-white fs-5">PANEL DE RIVALIDADES — AURA PLATA+</div>
                                        <p class="small text-white-50 mb-3">Descubre quién es tu Némesis, tu víctima favorita y tu mejor racha competitiva.</p>
                                        <a href="{{ route('planes.index') }}" class="btn btn-sm btn-info fw-bold font-Oswald">SUBIR A AURA PLATA</a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- SCOUT PERSONAL AUTOMÁTICO (ORO) --}}
                <div class="command-panel p-0 mt-4">
                    <div class="panel-header" style="border-bottom-color: #ffd700;">
                        <span><i class="fas fa-brain me-2 text-warning"></i> Scout Personal Automático</span>
                        <span class="aura-pill aura-pill-oro"><span>👑 ORO</span></span>
                    </div>
                    <div class="p-4" style="background: var(--sbbl-blue-1);">
                        @if($ownerRank >= 3 || $isAdmin)
                            @if(!empty($scoutReport))
                                <div class="row g-3">
                                    @foreach($scoutReport as $ins)
                                        <div class="col-md-6">
                                            <div class="p-3 bg-black border border-{{ $ins['type'] }} h-100">
                                                <div class="fw-bold small text-{{ $ins['type'] }} text-uppercase mb-1">
                                                    <i class="fas {{ $ins['icon'] }} me-1"></i> {{ $ins['title'] }}
                                                </div>
                                                <div class="text-white small fw-bold">{{ $ins['text'] }}</div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="text-center py-3 text-white-50 fw-bold small">
                                    Juega al menos 4 combates registrados en Temporada 3 para generar tus insights tácticos automáticos.
                                </div>
                            @endif
                        @else
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 p-3 bg-black border border-secondary">
                                <div>
                                    <div class="font-Oswald text-warning fs-5"><i class="fas fa-lock me-2"></i>DESCUBRE TUS DEBILIDADES Y MATCHUPS CLAVE</div>
                                    <div class="small text-white-50">El Scout Personal analiza automáticamente tus combates de Arena y te indica por qué pierdes, tu arma letal y qué Blade rival debes entrenar.</div>
                                </div>
                                <a href="{{ route('planes.index') }}" class="btn btn-sm btn-warning text-dark fw-bold font-Oswald">SUBIR A ORO</a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        {{-- TAB 2: REGISTRO DE BATALLAS (HISTORIAL POR MES) --}}
        <div id="showTab-battles" class="show-tab-pane {{ $defaultTab === 'battles' ? '' : 'd-none' }}">
            <div class="command-panel p-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-center mb-4 pb-3 border-bottom border-dark" style="border-width: 4px !important;">
                    <h3 class="font-Oswald text-white text-uppercase mb-3 mb-md-0" style="font-size: 2.1rem; text-shadow: 2px 2px 0 #000;">
                        <i class="fas fa-calendar-alt me-2" style="color: var(--sbbl-gold);"></i> Registro de Batallas
                    </h3>

                    @php
                        $prevMonthUrl = route('profiles.show', ['profile' => $profile->id, 'month' => $currentMonth == 1 ? 12 : $currentMonth - 1, 'year' => $currentMonth == 1 ? $currentYear - 1 : $currentYear]);
                        $nextMonthUrl = route('profiles.show', ['profile' => $profile->id, 'month' => $currentMonth == 12 ? 1 : $currentMonth + 1, 'year' => $currentMonth == 12 ? $currentYear + 1 : $currentYear]);
                        $monthName = \Carbon\Carbon::create($currentYear, $currentMonth)->translatedFormat('F Y');
                    @endphp
                    <div class="time-nav">
                        <a href="{{ $prevMonthUrl }}" class="text-white text-decoration-none fs-5"><span><i class="fas fa-chevron-left"></i></span></a>
                        <span class="fw-bold text-uppercase font-Oswald fs-4 text-white" style="min-width: 130px; text-align: center;"><span>{{ $monthName }}</span></span>
                        <a href="{{ $nextMonthUrl }}" class="text-white text-decoration-none fs-5"><span><i class="fas fa-chevron-right"></i></span></a>
                    </div>
                </div>

                <div class="row g-3">
                    @forelse ($eventos as $evento)
                        <div class="col-sm-6 col-md-4 col-lg-3">
                            <div class="card h-100 event-card-shonen">
                                @php
                                    $eventImageUrl = $evento->image_mod ? 'data:image/png;base64,' . $evento->image_mod : "/storage/{$evento->imagen}";
                                @endphp
                                <div style="height: 140px; background: url('{{ $eventImageUrl }}') center center no-repeat; background-size: cover; border-bottom: 3px solid #000;"></div>

                                <div class="card-body d-flex flex-column p-3 bg-transparent">
                                    <h5 class="font-Oswald text-white text-truncate mb-1 fs-4" style="letter-spacing: 1px;">{{ $evento->name }}</h5>
                                    <p class="small text-white mb-2 fw-bold text-uppercase opacity-75">{{ $evento->region->name ?? 'SBBL' }}</p>
                                    <div class="mt-auto">
                                        <p class="small mb-3 font-Oswald text-warning fs-5" style="text-shadow: 1px 1px 0 #000;"><event-date fecha="{{ $evento->date }}"></event-date></p>
                                        <a href="{{ route('events.show', ['event' => $evento->id]) }}" class="btn-shonen btn-shonen-info w-100 text-center" style="padding: 5px;">
                                            <span>REVISAR LOG</span>
                                        </a>
                                        @if($ownerRank >= 2 || $isAdmin)
                                            <button type="button"
                                                    onclick="openTournamentStoryModal('{{ route('profiles.tournament_card', ['profile' => $profile->id, 'event' => $evento->id]) }}')"
                                                    class="btn btn-sm btn-outline-warning w-100 mt-2 fw-bold font-Oswald rounded-0">
                                                <i class="fas fa-camera-retro me-1"></i> STORY PNG
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12 py-5 text-center bg-black" style="border: 3px solid #333;">
                            <div class="font-Oswald text-white opacity-50" style="font-size: 1.8rem;">
                                <i class="fas fa-search d-block mb-3" style="font-size: 2.6rem;"></i>
                                NO SE DETECTA ACTIVIDAD EN ESTE PERIODO
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@section('scripts')
    <script>
        function switchShowTab(tabKey, btn) {
            document.querySelectorAll('.show-tab-pane').forEach(el => el.classList.add('d-none'));
            document.querySelectorAll('.shonen-tab-btn').forEach(b => b.classList.remove('active'));
            const pane = document.getElementById('showTab-' + tabKey);
            if (pane) pane.classList.remove('d-none');
            if (btn) btn.classList.add('active');
        }
    </script>
    @if(Auth::check() && (Auth::user()->profile->id == $profile->id || Auth::user()->hasRole('admin')) && (($auraMeta['rank'] ?? 0) >= 2 || Auth::user()->hasRole('admin')))
        @include('partials.blader-card', [
            'tier'       => ($auraMeta['rank'] ?? 0) >= 2 ? $ownerTier : 'oro',
            'userId'     => $profile->user->id,
            'userName'   => $profile->user->name,
            'avatarUrl'  => $profile->avatar_url,
            'subtitulo'  => $profile->subtitulo,
            'regionName' => $profile->region->name ?? 'España',
            'teamName'   => optional($profile->user->active_team)->name,
            'seasonRank' => $seasonRank ?? null,
            'pointsS3'   => $profile->points_x3 ?? 0,
            'winrateS3'  => $telemetry['finishes']['winrate'] ?? 0,
            'podiumsS3'  => (int) (($seasonEventsSummary->primeros ?? 0) + ($seasonEventsSummary->segundos ?? 0) + ($seasonEventsSummary->terceros ?? 0)),
            'topCombo'   => $telemetry['top_combo_s3'] ?? null,
        ])
        @include('partials.tournament-story-modal')
    @endif
@endsection
