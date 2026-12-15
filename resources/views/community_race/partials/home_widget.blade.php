@php
    $launch = $raceData['launch'] ?? ['is_active' => false];
    $isActive = (bool) ($launch['is_active'] ?? false);
    $topSquads = $raceData['top_squads'] ?? [];
    $mySquad = $raceData['my_squad'] ?? null;
    $myMembership = $raceData['my_membership'] ?? null;
    $cycle = $raceData['cycle'] ?? null;
    $inCarousel = (bool) ($inCarousel ?? false);
@endphp

@if (!$inCarousel)<div class="container my-3">@endif
    <div style="background: linear-gradient(135deg, #0b132b 0%, #111827 55%, #1c2541 100%); border: 3px solid #000; box-shadow: 6px 6px 0 var(--sbbl-gold); position: relative; overflow: hidden;" class="p-3 p-md-4">

        @if (!$isActive)
            {{-- MODO PRE-LANZAMIENTO: CONTADOR REGRESIVO AUTOMÁTICO --}}
            <div class="row align-items-center g-3">
                <div class="col-lg-7">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <span class="badge bg-warning text-dark border border-dark font-Oswald" style="font-size: 0.9rem; letter-spacing: 1px;">
                            <i class="fas fa-flag-checkered me-1"></i> PRÓXIMAMENTE · ENE–MAY
                        </span>
                        <span class="badge bg-dark text-info border border-info font-Oswald" style="font-size: 0.85rem;">
                            MODO PARALELO SBBL
                        </span>
                    </div>
                    <h2 class="text-white font-Oswald mb-1" style="font-size: 2.3rem; line-height: 1.05; text-shadow: 3px 3px 0 #000;">
                        COMMUNITY RACE <span style="color: var(--sbbl-gold);">· RUTA DE ALIANZAS</span>
                    </h2>
                    <p class="text-white-50 mb-0" style="font-size: 0.95rem;">
                        Un nuevo evento paralelo está a punto de comenzar. El <strong class="text-warning">{{ $launch['next_start_label'] ?? '1 de Enero' }}</strong> se revelará todo y arrancará este nuevo desafío.
                    </p>
                </div>

                <div class="col-lg-5">
                    <div class="d-flex flex-column align-items-lg-end gap-2">
                        <div class="d-flex gap-2 justify-content-center justify-content-lg-end w-100" data-web-cr-countdown="{{ $launch['next_start_timestamp'] ?? '' }}">
                            <div class="text-center px-2 py-2 flex-fill" style="background: #000; border: 2px solid var(--sbbl-gold); max-width: 82px;">
                                <div class="font-Oswald fw-bold text-white" style="font-size: 1.7rem; line-height: 1;" data-wcr-d>--</div>
                                <div class="text-warning fw-bold" style="font-size: 0.7rem; letter-spacing: 1px;">DÍAS</div>
                            </div>
                            <div class="text-center px-2 py-2 flex-fill" style="background: #000; border: 2px solid #06b6d4; max-width: 82px;">
                                <div class="font-Oswald fw-bold text-info" style="font-size: 1.7rem; line-height: 1;" data-wcr-h>--</div>
                                <div class="text-white-50 fw-bold" style="font-size: 0.7rem; letter-spacing: 1px;">HORAS</div>
                            </div>
                            <div class="text-center px-2 py-2 flex-fill" style="background: #000; border: 2px solid #06b6d4; max-width: 82px;">
                                <div class="font-Oswald fw-bold text-info" style="font-size: 1.7rem; line-height: 1;" data-wcr-m>--</div>
                                <div class="text-white-50 fw-bold" style="font-size: 0.7rem; letter-spacing: 1px;">MIN</div>
                            </div>
                            <div class="text-center px-2 py-2 flex-fill" style="background: #000; border: 2px solid var(--shonen-red); max-width: 82px;">
                                <div class="font-Oswald fw-bold text-warning" style="font-size: 1.7rem; line-height: 1;" data-wcr-s>--</div>
                                <div class="text-white-50 fw-bold" style="font-size: 0.7rem; letter-spacing: 1px;">SEG</div>
                            </div>
                        </div>

                        <a href="{{ route('community_race.index') }}" class="evento-banner-btn text-decoration-none text-center w-100" style="max-width: 352px;">
                            <i class="fas fa-info-circle me-1"></i> VER REGLAS Y DETALLES <i class="fas fa-chevron-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        @else
            {{-- MODO ACTIVO (ENERO–MAYO): PODIO TOP 3 + TU ALIANZA --}}
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-3 pb-2" style="border-bottom: 2px solid rgba(255,255,255,0.12);">
                <div>
                    <span class="badge bg-info text-dark border border-dark font-Oswald me-2" style="font-size: 0.85rem;">
                        <i class="fas fa-flag-checkered me-1"></i> EN DIRECTO · {{ strtoupper($cycle['month_name'] ?? $launch['current_month_name']) }} {{ $launch['season_year'] }}
                    </span>
                    <h2 class="text-white font-Oswald mb-0 mt-1" style="font-size: 2rem; text-shadow: 2px 2px 0 #000;">
                        COMMUNITY RACE <span style="color: var(--sbbl-gold);">· RUTA DE ALIANZAS</span>
                    </h2>
                </div>
                <a href="{{ route('community_race.index') }}" class="evento-banner-btn text-decoration-none text-center">
                    ENTRAR A LA CARRERA <i class="fas fa-chevron-right ms-1"></i>
                </a>
            </div>

            <div class="row g-3">
                <div class="col-lg-7">
                    @if (!empty($topSquads))
                        @php $leaderPts = max(1, (int) ($topSquads[0]['effective_points'] ?? 1)); @endphp
                        <div class="d-flex flex-column gap-2">
                            @foreach ($topSquads as $sq)
                                @php $pct = min(100, (int) round((($sq['effective_points'] ?? 0) / $leaderPts) * 100)); @endphp
                                <div class="p-2 px-3" style="background: rgba(0,0,0,0.55); border: 2px solid {{ $sq['rank'] === 1 ? 'var(--sbbl-gold)' : '#1f2937' }};">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="font-Oswald fw-bold" style="color: var(--sbbl-gold); font-size: 1.2rem;">#{{ $sq['rank'] }}</span>
                                            <i class="{{ $sq['icon'] }} text-info"></i>
                                            <span class="font-Oswald text-white" style="font-size: 1.15rem; letter-spacing: 0.5px;">{{ $sq['name'] }}</span>
                                        </div>
                                        <span class="font-Oswald fw-bold text-warning" style="font-size: 1.2rem;">{{ $sq['effective_points'] }} PTS</span>
                                    </div>
                                    <div class="progress mb-1" style="height: 6px; background: #000;">
                                        <div class="progress-bar bg-info" style="width: {{ $pct }}%;"></div>
                                    </div>
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach (array_slice($sq['provinces'] ?? [], 0, 5) as $prov)
                                            <span class="badge bg-dark border border-secondary text-light" style="font-size: 0.7rem;">{{ $prov }}</span>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="p-3 text-center text-white-50" style="background: rgba(0,0,0,0.45); border: 2px dashed #374151;">
                            <i class="fas fa-users fa-2x text-info mb-2"></i>
                            <p class="mb-0">Los primeros escuadrones del mes se formarán automáticamente con las primeras inscripciones a torneos de ranking.</p>
                        </div>
                    @endif
                </div>

                <div class="col-lg-5">
                    @if ($mySquad)
                        <div class="p-3 h-100 d-flex flex-column justify-content-between" style="background: rgba(6,182,212,0.1); border: 2px solid #06b6d4;">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge bg-info text-dark font-Oswald">TU ALIANZA · #{{ $mySquad['rank'] }}</span>
                                    @if (!empty($myMembership['is_eligible']))
                                        <span class="badge bg-success font-Oswald"><i class="fas fa-check me-1"></i>VALIDADO</span>
                                    @else
                                        <span class="badge bg-warning text-dark font-Oswald"><i class="fas fa-lock me-1"></i>JUEGA 1 TORNEO</span>
                                    @endif
                                </div>
                                <h4 class="font-Oswald text-white mb-2">
                                    <i class="{{ $mySquad['icon'] }} text-info me-1"></i> {{ $mySquad['name'] }}
                                    <span class="text-warning ms-1">({{ $mySquad['effective_points'] }} pts)</span>
                                </h4>
                                <div class="d-flex flex-wrap gap-2 mb-2">
                                    @foreach ($mySquad['members'] ?? [] as $m)
                                        <div class="d-flex align-items-center gap-1 px-2 py-1" style="background: rgba(0,0,0,0.65); border: 1px solid #374151;">
                                            <img src="{{ $m['avatar_url'] }}" alt="" style="width: 22px; height: 22px; border-radius: 50%; object-fit: cover;">
                                            <span class="text-white" style="font-size: 0.78rem;">{{ $m['name'] }}</span>
                                            <span class="text-info" style="font-size: 0.68rem;">({{ $m['location_label'] }})</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            <a href="{{ route('community_race.index') }}#squad-chat" class="btn btn-sm btn-info fw-bold font-Oswald w-100 text-dark">
                                <i class="fas fa-comments me-1"></i> ABRIR CHAT DE ALIANZA
                            </a>
                        </div>
                    @else
                        <div class="p-3 h-100 d-flex flex-column justify-content-center text-center" style="background: rgba(0,0,0,0.5); border: 2px solid #374151;">
                            <i class="fas fa-handshake fa-2x text-warning mb-2"></i>
                            <h5 class="font-Oswald text-white">ACTIVACIÓN AUTOMÁTICA</h5>
                            <p class="text-white-50 small mb-2">
                                Inscríbete a tu primer torneo oficial de ranking este mes para entrar automáticamente en un escuadrón mixto con bladers de toda España.
                            </p>
                            <a href="{{ route('community_race.index') }}" class="btn btn-sm btn-warning fw-bold font-Oswald text-dark">
                                VER CLASIFICACIÓN Y DETALLES
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </div>
@if (!$inCarousel)</div>@endif

@if (!$isActive && !empty($launch['next_start_timestamp']))
<script>
(function () {
    const containers = document.querySelectorAll('[data-web-cr-countdown]');
    if (!containers.length) return;

    function tick() {
        containers.forEach(box => {
            const target = Number(box.getAttribute('data-web-cr-countdown'));
            if (!target) return;
            const diff = target - Date.now();
            if (diff <= 0) {
                window.location.reload();
                return;
            }
            const d = Math.floor(diff / 86400000);
            const h = Math.floor((diff % 86400000) / 3600000);
            const m = Math.floor((diff % 3600000) / 60000);
            const s = Math.floor((diff % 60000) / 1000);
            const pad = n => String(n).padStart(2, '0');
            const elD = box.querySelector('[data-wcr-d]');
            const elH = box.querySelector('[data-wcr-h]');
            const elM = box.querySelector('[data-wcr-m]');
            const elS = box.querySelector('[data-wcr-s]');
            if (elD) elD.textContent = pad(d);
            if (elH) elH.textContent = pad(h);
            if (elM) elM.textContent = pad(m);
            if (elS) elS.textContent = pad(s);
        });
    }
    tick();
    setInterval(tick, 1000);
})();
</script>
@endif
