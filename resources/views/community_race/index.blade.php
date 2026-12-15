@extends('layouts.app')

@section('title', 'SBBL - Community Race (Ruta de Alianzas)')

@section('content')
@php
    $launch = $raceData['launch'] ?? ['is_active' => false];
    $isActive = (bool) ($launch['is_active'] ?? false);
    $cycle = $raceData['cycle'] ?? null;
    $mySquad = $raceData['my_squad'] ?? null;
    $myMembership = $raceData['my_membership'] ?? null;
    $squads = $raceData['squads'] ?? [];
    $standings = $raceData['standings'] ?? [];
    $availableCycles = $raceData['available_cycles'] ?? [];
    $myHistory = $raceData['my_history'] ?? [];
@endphp

<div class="container py-4">
    {{-- CABECERA --}}
    <div class="p-4 mb-4" style="background: linear-gradient(135deg, #0b132b 0%, #111827 60%, #1c2541 100%); border: 3px solid #000; box-shadow: 6px 6px 0 var(--sbbl-gold);">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <span class="badge bg-warning text-dark border border-dark font-Oswald mb-2" style="font-size: 0.9rem;">
                    <i class="fas fa-flag-checkered me-1"></i> MODO PARALELO · ENERO A MAYO
                </span>
                <h1 class="text-white font-Oswald mb-1" style="font-size: 2.6rem; text-shadow: 3px 3px 0 #000;">
                    COMMUNITY RACE <span style="color: var(--sbbl-gold);">· RUTA DE ALIANZAS</span>
                </h1>
                <p class="text-white-50 mb-0">
                    @if ($isActive)
                        Competición social mensual con escuadrones equilibrados por nivel y provincias. Cero impacto en el Ranking Nacional.
                    @else
                        Nuevo evento paralelo de temporada (enero a mayo) sin impacto en el Ranking Nacional.
                    @endif
                </p>
            </div>

            @if ($isActive && !empty($availableCycles))
                <form method="GET" action="{{ route('community_race.index') }}">
                    <select name="cycle" onchange="this.form.submit()" class="form-select bg-dark text-warning border-warning font-Oswald">
                        @foreach ($availableCycles as $c)
                            <option value="{{ $c['code'] }}" {{ ($cycle && $cycle['code'] === $c['code']) ? 'selected' : '' }}>
                                {{ strtoupper($c['month_name']) }} ({{ $c['status'] === 'closed' ? 'CERRADO' : 'EN CURSO' }})
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>
    </div>

    @if (!$isActive)
        {{-- CONTADOR REGRESIVO PRE-ENERO --}}
        <div class="p-4 p-md-5 text-center mb-4" style="background: #0f172a; border: 3px solid #000; box-shadow: 6px 6px 0 #06b6d4;">
            <p class="font-Oswald text-info mb-2" style="font-size: 1.2rem; letter-spacing: 2px;">
                ARRANQUE AUTOMÁTICO EL {{ strtoupper($launch['next_start_label'] ?? '1 DE ENERO') }}
            </p>
            <div class="d-flex justify-content-center gap-2 gap-md-3 my-4" data-web-cr-countdown="{{ $launch['next_start_timestamp'] ?? '' }}">
                <div class="px-3 py-3" style="background: #000; border: 2px solid var(--sbbl-gold); min-width: 80px;">
                    <div class="font-Oswald fw-bold text-white" style="font-size: 2.4rem; line-height: 1;" data-wcr-d>--</div>
                    <div class="text-warning small fw-bold">DÍAS</div>
                </div>
                <div class="px-3 py-3" style="background: #000; border: 2px solid #06b6d4; min-width: 80px;">
                    <div class="font-Oswald fw-bold text-info" style="font-size: 2.4rem; line-height: 1;" data-wcr-h>--</div>
                    <div class="text-white-50 small fw-bold">HORAS</div>
                </div>
                <div class="px-3 py-3" style="background: #000; border: 2px solid #06b6d4; min-width: 80px;">
                    <div class="font-Oswald fw-bold text-info" style="font-size: 2.4rem; line-height: 1;" data-wcr-m>--</div>
                    <div class="text-white-50 small fw-bold">MIN</div>
                </div>
                <div class="px-3 py-3" style="background: #000; border: 2px solid var(--shonen-red); min-width: 80px;">
                    <div class="font-Oswald fw-bold text-warning" style="font-size: 2.4rem; line-height: 1;" data-wcr-s>--</div>
                    <div class="text-white-50 small fw-bold">SEG</div>
                </div>
            </div>

            <div class="row g-3 text-start mt-2">
                <div class="col-md-4">
                    <div class="p-3 h-100" style="background: rgba(0,0,0,0.55); border: 2px solid #1f2937;">
                        <h5 class="font-Oswald text-info"><i class="fas fa-bolt me-2"></i>CARRERA PARALELA</h5>
                        <p class="text-white-50 small mb-0">
                            Se disputará de enero a mayo en paralelo a la liga oficial, sin modificar puntos ni clasificaciones del Ranking Nacional.
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 h-100" style="background: rgba(0,0,0,0.55); border: 2px solid #1f2937;">
                        <h5 class="font-Oswald text-warning"><i class="fas fa-compass me-2"></i>CONEXIÓN NACIONAL</h5>
                        <p class="text-white-50 small mb-0">
                            Cada mes traerá nuevos retos compartidos pensados para unir a bladers de distintos puntos de España.
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 h-100" style="background: rgba(0,0,0,0.55); border: 2px solid #1f2937;">
                        <h5 class="font-Oswald text-success"><i class="fas fa-lock me-2"></i>REVELACIÓN AUTOMÁTICA</h5>
                        <p class="text-white-50 small mb-0">
                            Las reglas completas y la activación automática se desbloquearán en cuanto el contador llegue a cero.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <script>
        (function () {
            const box = document.querySelector('[data-web-cr-countdown]');
            if (!box) return;
            const target = Number(box.getAttribute('data-web-cr-countdown'));
            if (!target) return;
            function tick() {
                const diff = target - Date.now();
                if (diff <= 0) { window.location.reload(); return; }
                const d = Math.floor(diff / 86400000);
                const h = Math.floor((diff % 86400000) / 3600000);
                const m = Math.floor((diff % 3600000) / 60000);
                const s = Math.floor((diff % 60000) / 1000);
                const pad = n => String(n).padStart(2, '0');
                box.querySelector('[data-wcr-d]').textContent = pad(d);
                box.querySelector('[data-wcr-h]').textContent = pad(h);
                box.querySelector('[data-wcr-m]').textContent = pad(m);
                box.querySelector('[data-wcr-s]').textContent = pad(s);
            }
            tick();
            setInterval(tick, 1000);
        })();
        </script>
    @else
        {{-- PANEL ACTIVO ENERO–MAYO --}}
        <div class="row g-4">
            {{-- COLUMNA IZQUIERDA: TU ALIANZA + CHAT --}}
            <div class="col-lg-5">
                @if ($mySquad)
                    <div class="p-4 mb-4" style="background: #0f172a; border: 3px solid #06b6d4; box-shadow: 5px 5px 0 #000;">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <span class="badge bg-info text-dark font-Oswald mb-1">TU ALIANZA · #{{ $mySquad['rank'] }}</span>
                                <h3 class="font-Oswald text-white mb-0">
                                    <i class="{{ $mySquad['icon'] }} text-info me-2"></i>{{ $mySquad['name'] }}
                                </h3>
                            </div>
                            <div class="text-end px-3 py-2" style="background: #000; border: 2px solid var(--sbbl-gold);">
                                <div class="small text-white-50 fw-bold">BOLSA</div>
                                <div class="font-Oswald text-warning fw-bold" style="font-size: 1.6rem; line-height: 1;">{{ $mySquad['effective_points'] }}</div>
                            </div>
                        </div>

                        @if (!empty($myMembership['is_eligible']))
                            <div class="alert alert-success py-2 small fw-bold mb-3">
                                <i class="fas fa-check-circle me-1"></i> Participación validada ({{ $myMembership['tournaments_played'] }} torneo/s): cobrarás el 100% de la bolsa.
                            </div>
                        @else
                            <div class="alert alert-warning py-2 small fw-bold mb-3">
                                <i class="fas fa-lock me-1"></i> Candado anti-carreo: disputa al menos {{ $myMembership['min_tournaments'] ?? 1 }} torneo este mes para cobrar la bolsa.
                            </div>
                        @endif

                        <div class="d-flex flex-column gap-2 mb-4">
                            @foreach ($mySquad['members'] ?? [] as $m)
                                <div class="d-flex justify-content-between align-items-center p-2" style="background: rgba(0,0,0,0.55); border: 1px solid #1f2937;">
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="{{ $m['avatar_url'] }}" alt="" style="width: 34px; height: 34px; border-radius: 50%; object-fit: cover; border: 1px solid #4b5563;">
                                        <div>
                                            <div class="text-white fw-bold small">{{ $m['name'] }}</div>
                                            <div class="text-info" style="font-size: 0.75rem;"><i class="fas fa-map-marker-alt me-1"></i>{{ $m['location_label'] }}</div>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <div class="font-Oswald text-warning">+{{ $m['contributed_points'] }} PTS</div>
                                        <div class="text-white-50" style="font-size: 0.7rem;">{{ $m['tournaments_played'] }} torn.</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        {{-- CHAT PRIVADO DE ALIANZA --}}
                        <div id="squad-chat" class="pt-3" style="border-top: 2px solid #1f2937;">
                            <h5 class="font-Oswald text-info mb-2"><i class="fas fa-comments me-2"></i>CHAT PRIVADO DE ALIANZA</h5>
                            <div id="web-cr-chat-messages" class="p-2 mb-2 d-flex flex-column gap-2" style="background: #000; border: 1px solid #374151; max-height: 280px; overflow-y: auto;">
                                <p class="text-center text-white-50 small my-3">Cargando mensajes...</p>
                            </div>
                            @if (!$cycle || $cycle['status'] !== 'closed')
                                <form id="web-cr-chat-form" class="d-flex gap-2">
                                    <input type="text" id="web-cr-chat-input" maxlength="500" class="form-control form-control-sm bg-dark text-white border-secondary" placeholder="Escribe a tu escuadrón...">
                                    <button type="submit" class="btn btn-sm btn-info fw-bold text-dark px-3"><i class="fas fa-paper-plane"></i></button>
                                </form>
                            @else
                                <p class="text-center text-white-50 small mb-0">Ciclo cerrado · Chat en solo lectura.</p>
                            @endif
                        </div>
                    </div>

                    <script>
                    (function () {
                        const squadId = {{ (int) $mySquad['id'] }};
                        const list = document.getElementById('web-cr-chat-messages');
                        const form = document.getElementById('web-cr-chat-form');
                        const input = document.getElementById('web-cr-chat-input');

                        function esc(s) {
                            return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
                        }

                        async function loadChat(scrollBottom = false) {
                            try {
                                const res = await fetch(`/api/community-race/squads/${squadId}/chat`);
                                if (!res.ok) return;
                                const data = await res.json();
                                const msgs = data.messages || [];
                                if (!msgs.length) {
                                    list.innerHTML = '<p class="text-center text-white-50 small my-3">¡Saluda a tus compañeros de otras provincias!</p>';
                                    return;
                                }
                                list.innerHTML = msgs.map(m => {
                                    if (m.is_system) {
                                        return `<div class="p-2 small" style="background: rgba(6,182,212,0.15); border-left: 3px solid #06b6d4; color: #cffafe;"><strong>${esc(m.message)}</strong><div style="font-size:0.7rem; opacity:0.7;">${esc(m.time)}</div></div>`;
                                    }
                                    return `
                                        <div class="p-2 small" style="background: ${m.is_mine ? 'rgba(6,182,212,0.2)' : '#111827'}; border: 1px solid #374151;">
                                            <div class="d-flex justify-content-between">
                                                <strong class="text-white">${esc(m.user_name)} ${m.location ? `<span class="badge bg-dark text-info">${esc(m.location)}</span>` : ''}</strong>
                                                <span class="text-white-50" style="font-size:0.7rem;">${esc(m.time)}</span>
                                            </div>
                                            <div class="text-light mt-1">${esc(m.message)}</div>
                                        </div>
                                    `;
                                }).join('');
                                if (scrollBottom) list.scrollTop = list.scrollHeight;
                            } catch (e) {}
                        }

                        loadChat(true);
                        setInterval(() => loadChat(false), 12000);

                        if (form) {
                            form.addEventListener('submit', async function (e) {
                                e.preventDefault();
                                const message = input.value.trim();
                                if (!message) return;
                                input.disabled = true;
                                try {
                                    const res = await fetch(`/api/community-race/squads/${squadId}/chat`, {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'Accept': 'application/json',
                                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                        },
                                        body: JSON.stringify({ message })
                                    });
                                    if (res.ok) {
                                        input.value = '';
                                        await loadChat(true);
                                    }
                                } finally {
                                    input.disabled = false;
                                    input.focus();
                                }
                            });
                        }
                    })();
                    </script>
                @else
                    <div class="p-4 mb-4 text-center" style="background: #0f172a; border: 3px solid #374151;">
                        <i class="fas fa-users fa-3x text-info mb-3"></i>
                        <h4 class="font-Oswald text-white">AÚN NO TIENES ALIANZA ESTE MES</h4>
                        <p class="text-white-50 small mb-0">
                            @auth
                                Inscríbete a tu primer torneo oficial de ranking de este mes para entrar automáticamente en un escuadrón equilibrado.
                            @else
                                Inicia sesión y apúntate a tu primer torneo oficial del mes para participar automáticamente.
                            @endauth
                        </p>
                    </div>
                @endif

                @if (!empty($myHistory))
                    <div class="p-3" style="background: #0f172a; border: 2px solid #1f2937;">
                        <h5 class="font-Oswald text-warning mb-3"><i class="fas fa-history me-2"></i>TU HISTORIAL DE ALIANZAS</h5>
                        <div class="d-flex flex-column gap-2">
                            @foreach ($myHistory as $h)
                                <div class="d-flex justify-content-between align-items-center p-2" style="background: rgba(0,0,0,0.5); border: 1px solid #374151;">
                                    <div>
                                        <div class="text-white-50 small">{{ $h['month_name'] }} {{ $h['season_year'] }}</div>
                                        <div class="text-white fw-bold"><i class="{{ $h['squad_icon'] }} text-info me-1"></i>{{ $h['squad_name'] }}</div>
                                    </div>
                                    <div class="text-end">
                                        <div class="font-Oswald {{ $h['is_eligible'] ? 'text-success' : 'text-secondary' }}">
                                            +{{ $h['cycle_status'] === 'closed' ? $h['awarded_points'] : $h['squad_points'] }} PTS
                                        </div>
                                        <div class="small text-white-50">{{ $h['tournaments_played'] }} torn.</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            {{-- COLUMNA DERECHA: ESCUADRONES DEL MES + RANKING GENERAL --}}
            <div class="col-lg-7">
                <div class="p-4 mb-4" style="background: #0f172a; border: 3px solid #000; box-shadow: 5px 5px 0 var(--sbbl-gold);">
                    <h3 class="font-Oswald text-white mb-3">
                        <i class="fas fa-shield-alt text-info me-2"></i>ESCUADRONES DE {{ strtoupper($cycle['month_name'] ?? $launch['current_month_name']) }}
                    </h3>
                    @if (empty($squads))
                        <p class="text-white-50 text-center py-4 mb-0">Aún no se han formado escuadrones en este ciclo.</p>
                    @else
                        @php $maxPts = max(1, (int) ($squads[0]['effective_points'] ?? 1)); @endphp
                        <div class="d-flex flex-column gap-2">
                            @foreach ($squads as $sq)
                                @php $pct = min(100, (int) round((($sq['effective_points'] ?? 0) / $maxPts) * 100)); @endphp
                                <div class="p-3" style="background: rgba(0,0,0,0.55); border: 1px solid #374151;">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="font-Oswald text-warning fs-5">#{{ $sq['rank'] }}</span>
                                            <i class="{{ $sq['icon'] }} text-info"></i>
                                            <strong class="text-white">{{ $sq['name'] }}</strong>
                                        </div>
                                        <span class="font-Oswald text-warning fs-5">{{ $sq['effective_points'] }} PTS</span>
                                    </div>
                                    <div class="progress mb-2" style="height: 6px; background: #000;">
                                        <div class="progress-bar bg-info" style="width: {{ $pct }}%;"></div>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-1">
                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach ($sq['provinces'] ?? [] as $prov)
                                                <span class="badge bg-dark border border-secondary text-light">{{ $prov }}</span>
                                            @endforeach
                                        </div>
                                        <span class="text-white-50 small">{{ $sq['members_count'] }} bladers</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="p-4" style="background: #0f172a; border: 3px solid #000; box-shadow: 5px 5px 0 #06b6d4;">
                    <h3 class="font-Oswald text-warning mb-3">
                        <i class="fas fa-trophy me-2"></i>RANKING GENERAL ACUMULATIVO ({{ $launch['season_year'] }})
                    </h3>
                    @if (empty($standings))
                        <p class="text-white-50 text-center py-4 mb-0">Se actualizará automáticamente al cierre de cada mes (Enero–Mayo).</p>
                    @else
                        <div class="d-flex flex-column gap-2">
                            @foreach ($standings as $row)
                                <div class="d-flex justify-content-between align-items-center p-2 px-3" style="background: rgba(0,0,0,0.55); border: 1px solid #374151;">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="font-Oswald text-warning" style="width: 30px;">#{{ $row['rank'] }}</span>
                                        <img src="{{ $row['avatar_url'] }}" alt="" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover;">
                                        <div>
                                            <div class="text-white fw-bold small">{{ $row['name'] }}</div>
                                            <div class="text-white-50" style="font-size: 0.75rem;">{{ $row['province'] ?? $row['region'] ?? 'España' }} · {{ $row['cycles_played'] }} mes(es)</div>
                                        </div>
                                    </div>
                                    <span class="font-Oswald text-warning fs-5">{{ $row['total_points'] }} PTS</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
