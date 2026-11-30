@extends('layouts.app')

@section('title', 'SBBL Wrapped Season 3 - ' . $profile->user->name)

@section('styles')
<style>
    .wrapped-card {
        width: 100%;
        max-width: 680px;
        margin: 0 auto;
        border: 4px solid #ffd700;
        background: radial-gradient(circle at 20% 15%, rgba(255, 215, 0, 0.2), transparent 55%),
                    radial-gradient(circle at 85% 85%, rgba(0, 255, 204, 0.14), transparent 55%),
                    linear-gradient(155deg, #090d1a 0%, #151126 55%, #1c1404 100%);
        color: #fff;
        position: relative;
        overflow: hidden;
        box-shadow: 10px 10px 0 #000;
    }
    .wrapped-stat-box {
        background: rgba(0, 0, 0, 0.65);
        border: 2px solid rgba(255, 215, 0, 0.35);
        padding: 16px;
        text-align: center;
    }
    .wrapped-finish-pill {
        background: #000;
        border: 2px solid #333;
        padding: 8px 12px;
        text-align: center;
    }
</style>
@endsection

@section('content')
@php
    $fin = $telemetry['finishes'] ?? [];
    $riv = $telemetry['rivalries'] ?? [];
    $slugName = preg_replace('/[^a-z0-9\-]/', '', strtolower(str_replace(' ', '-', $profile->user->name)));
@endphp
<div class="container py-5">
    <div class="mb-4 text-center">
        <a href="{{ route('profiles.show', $profile) }}" class="btn-shonen btn-shonen-info me-2">
            <span><i class="fas fa-arrow-left me-1"></i> VOLVER AL PERFIL</span>
        </a>
        <button type="button" class="btn-shonen btn-shonen-warning"
                onclick="downloadSbblCardPng('wrappedSeasonCard', 'SBBL-Wrapped-S3-{{ $slugName }}', this)">
            <span><i class="fas fa-download me-1"></i> DESCARGAR WRAPPED PNG</span>
        </button>
    </div>

    <div id="wrappedSeasonCard" class="wrapped-card p-4 p-md-5">
        <div class="d-flex justify-content-between align-items-center border-bottom border-warning pb-3 mb-4">
            <div>
                <div class="font-Oswald text-warning fs-4" style="letter-spacing: 2px;">SBBL WRAPPED · SEASON 3</div>
                <div class="small text-white-50 fw-bold text-uppercase">Resumen Oficial bajo demanda · Aura Oro</div>
            </div>
            <span class="aura-pill aura-pill-oro"><span>👑 ORO</span></span>
        </div>

        <div class="text-center mb-4">
            <div class="d-inline-block mb-3 aura-avatar-oro" style="width: 110px; height: 110px; border-radius: 50%;">
                <img src="{{ $profile->avatar_url }}" alt="{{ $profile->user->name }}" crossorigin="anonymous"
                     style="width: 110px; height: 110px; border-radius: 50%; object-fit: cover; border: 3px solid #ffd700; background: #000;">
            </div>
            <h1 class="font-Oswald text-warning mb-1" style="font-size: 2.6rem; text-shadow: 2px 2px 0 #000;">
                {{ strtoupper($profile->user->name) }}
            </h1>
            <div class="text-info fw-bold small text-uppercase">
                {{ $profile->region->name ?? 'SBBL España' }}
                @if($datosTorneo) · Debut S3: {{ $datosTorneo->name }} @endif
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="wrapped-stat-box">
                    <div class="font-Oswald fs-2 text-warning">{{ $puntosTemporada ?? $profile->points_x3 ?? 0 }}</div>
                    <div class="small text-white-50 fw-bold">PTS S3</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="wrapped-stat-box">
                    <div class="font-Oswald fs-2 text-white">{{ $numeroTorneos }}</div>
                    <div class="small text-white-50 fw-bold">TORNEOS</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="wrapped-stat-box">
                    <div class="font-Oswald fs-2 text-info">{{ $torneosGanados }}</div>
                    <div class="small text-white-50 fw-bold">TÍTULOS 1º</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="wrapped-stat-box">
                    <div class="font-Oswald fs-2 text-success">{{ $fin['winrate'] ?? 0 }}%</div>
                    <div class="small text-white-50 fw-bold">WR ARENA</div>
                </div>
            </div>
        </div>

        {{-- Desglose de Finishes --}}
        <div class="row g-2 mb-4">
            <div class="col-3"><div class="wrapped-finish-pill"><div class="font-Oswald fs-4 text-warning">{{ $fin['xtreme'] ?? 0 }}</div><div style="font-size:0.65rem;" class="text-white-50 fw-bold">XTREME</div></div></div>
            <div class="col-3"><div class="wrapped-finish-pill"><div class="font-Oswald fs-4 text-danger">{{ $fin['burst'] ?? 0 }}</div><div style="font-size:0.65rem;" class="text-white-50 fw-bold">BURST</div></div></div>
            <div class="col-3"><div class="wrapped-finish-pill"><div class="font-Oswald fs-4 text-info">{{ $fin['over'] ?? 0 }}</div><div style="font-size:0.65rem;" class="text-white-50 fw-bold">OVER</div></div></div>
            <div class="col-3"><div class="wrapped-finish-pill"><div class="font-Oswald fs-4 text-success">{{ $fin['spin'] ?? 0 }}</div><div style="font-size:0.65rem;" class="text-white-50 fw-bold">SPIN</div></div></div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="p-3 bg-black border border-warning h-100">
                    <div class="small text-warning fw-bold text-uppercase mb-1">💥 COMBO ESTRELLA</div>
                    @if($mejorCombo)
                        <div class="font-Oswald fs-4 text-white">{{ $mejorCombo->blade }} {{ $mejorCombo->ratchet }} {{ $mejorCombo->bit }}</div>
                        <div class="small text-white-50 fw-bold">{{ $mejorCombo->total_victorias }} victorias · {{ $mejorCombo->total_puntos_ganados }} pts de combate</div>
                    @else
                        <div class="font-Oswald fs-5 text-secondary">Sin combates registrados</div>
                    @endif
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 bg-black border border-secondary h-100">
                    <div class="small text-info fw-bold text-uppercase mb-1">🔥 RIVALIDAD & RACHA</div>
                    <div class="font-Oswald fs-5 text-white">Mejor racha: <span class="text-warning">{{ $riv['best_streak'] ?? 0 }}</span> victorias</div>
                    @if(!empty($riv['nemesis']))
                        <div class="small text-danger fw-bold">Némesis: {{ $riv['nemesis']['name'] }} ({{ $riv['nemesis']['wins'] }}-{{ $riv['nemesis']['losses'] }})</div>
                    @endif
                    @if(!empty($riv['favorite_victim']))
                        <div class="small text-success fw-bold">Víctima favorita: {{ $riv['favorite_victim']['name'] }} ({{ $riv['favorite_victim']['wins'] }}-{{ $riv['favorite_victim']['losses'] }})</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="text-center pt-3 border-top border-secondary small text-white-50 fw-bold">
            SPANISH BEYBATTLE LEAGUE · SBBL.ES · TEMPORADA 3
        </div>
    </div>
</div>
@endsection
