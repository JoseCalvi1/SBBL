@extends('layouts.app')

@section('title', 'Aura SBBL — Apoya a la Liga')

@section('styles')
<style>
    .page-title {
        font-family: 'Oswald', cursive;
        font-size: clamp(2.4rem, 5vw, 3.8rem);
        color: var(--sbbl-gold);
        text-shadow: 2px 2px 0 #000, 4px 4px 0 var(--shonen-red);
        letter-spacing: 2px;
        text-transform: uppercase;
    }

    /* Selector Mensual / Anual */
    .billing-toggle {
        display: inline-flex;
        background: #000;
        border: 3px solid var(--sbbl-gold);
        padding: 4px;
        gap: 4px;
        transform: skewX(-6deg);
        box-shadow: 5px 5px 0 #000;
    }
    .billing-btn {
        border: none;
        background: transparent;
        color: #cbd5e1;
        font-family: 'Oswald', sans-serif;
        font-size: 1.15rem;
        letter-spacing: 1px;
        padding: 8px 24px;
        cursor: pointer;
        transition: 0.2s;
    }
    .billing-btn > span { display: inline-block; transform: skewX(6deg); }
    .billing-btn.active {
        background: var(--sbbl-gold);
        color: #000;
        font-weight: 700;
    }

    /* Tarjetas de Planes */
    .plan-card {
        background: var(--sbbl-blue-2);
        border: 4px solid #000;
        border-radius: 0 20px 0 20px;
        box-shadow: 8px 8px 0 #000;
        transition: 0.2s;
        height: 100%;
        display: flex;
        flex-direction: column;
        position: relative;
        overflow: hidden;
    }
    .plan-card-bronce { border-color: #cd7f32; }
    .plan-card-plata  { border-color: #7dd3fc; box-shadow: 10px 10px 0 rgba(56, 189, 248, 0.45); }
    .plan-card-oro    { border-color: #ffd700; box-shadow: 10px 10px 0 rgba(255, 215, 0, 0.45); }

    .popular-ribbon {
        position: absolute;
        top: 12px;
        right: -34px;
        background: var(--shonen-cyan);
        color: #000;
        font-family: 'Oswald', sans-serif;
        font-size: 0.8rem;
        font-weight: 900;
        letter-spacing: 1px;
        padding: 4px 40px;
        transform: rotate(35deg);
        border-top: 2px solid #000;
        border-bottom: 2px solid #000;
        z-index: 5;
    }

    .plan-header {
        background: #000;
        padding: 22px 20px 16px;
        border-bottom: 4px solid #222;
        text-align: center;
    }
    .plan-price-big {
        font-family: 'Oswald', sans-serif;
        font-size: 2.8rem;
        line-height: 1;
        color: #fff;
    }
    .plan-features {
        padding: 20px;
        flex-grow: 1;
        background-image: radial-gradient(rgba(255, 255, 255, 0.05) 2px, transparent 2px);
        background-size: 16px 16px;
    }
    .plan-features ul { list-style: none; padding: 0; margin: 0; }
    .plan-features li {
        color: #f1f5f9;
        font-size: 0.9rem;
        font-weight: 600;
        margin-bottom: 11px;
        padding-left: 22px;
        position: relative;
        line-height: 1.35;
    }
    .plan-features li::before {
        content: '\f00c';
        font-family: 'Font Awesome 6 Free';
        font-weight: 900;
        position: absolute;
        left: 0;
        top: 1px;
        color: var(--shonen-cyan);
        font-size: 0.85rem;
    }

    /* Previsualizador en vivo */
    .preview-stage {
        background: #060913;
        border: 3px solid #000;
        box-shadow: 8px 8px 0 #000;
        padding: 24px;
    }
    .preview-blader-card {
        width: 280px;
        margin: 0 auto;
        background: #10192b;
        border: 3px solid #333;
        overflow: hidden;
        transition: all 0.25s ease;
    }
    .preview-hero {
        height: 85px;
        background: linear-gradient(135deg, #1b2845, #0d1526);
        border-bottom: 3px solid #000;
    }
    .preview-avatar-wrap {
        width: 86px;
        height: 86px;
        margin: -43px auto 22px;
        border-radius: 50%;
    }
    .preview-avatar-wrap img {
        width: 86px;
        height: 86px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid #fff;
        background: #000;
    }

    /* Muro de Mecenas */
    .supporter-chip {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #000;
        border: 2px solid #333;
        padding: 6px 12px;
        text-decoration: none;
        transition: 0.2s;
    }
    .supporter-chip:hover { transform: translateY(-2px); border-color: var(--sbbl-gold); }
    .supporter-chip img { width: 28px; height: 28px; border-radius: 50%; object-fit: cover; }
</style>
@endsection

@section('content')
<div class="container py-5">

    @if(session('error'))
        <div class="alert alert-shonen alert-shonen-danger mb-4">
            <div><i class="fas fa-lock me-2"></i> {{ session('error') }}</div>
        </div>
    @endif
    @if(session('success'))
        <div class="alert alert-shonen alert-shonen-success mb-4">
            <div><i class="fas fa-check-circle me-2"></i> {{ session('success') }}</div>
        </div>
    @endif

    {{-- CABECERA --}}
    <div class="text-center mb-4">
        <h1 class="page-title mb-2">
            <i class="fas fa-bolt me-2 text-white" style="text-shadow: none;"></i> AURA SBBL — APOYA LA LIGA
        </h1>
        <p class="text-white fw-bold mx-auto mb-4" style="max-width: 760px; font-size: 1.05rem;">
            La SBBL es una asociación sin ánimo de lucro creada por y para la comunidad.
            Tu <span class="text-warning">aportación voluntaria como Mecenas</span> ayuda a sostener los servidores, el Hub de torneos en directo y el mantenimiento técnico de la plataforma.
            Como <strong>detalle de agradecimiento</strong>, desbloqueas personalización estética en tu perfil, herramientas de análisis y agradecimientos en merch —
            <strong>0% Pay-to-Win y sin vinculación societaria</strong>.
        </p>

        @if($currentTier && $currentSub)
            <div class="d-inline-block bg-black border border-warning px-4 py-2 mb-4">
                <span class="text-white fw-bold small me-2">TU APOYO ACTUAL:</span>
                <span class="aura-pill aura-pill-{{ $currentTier }}">
                    <span>MECENAS {{ strtoupper($currentTier) }}</span>
                </span>
                @if($currentSub->ended_at)
                    <span class="text-info small fw-bold ms-2">Vigente hasta {{ $currentSub->ended_at->format('d/m/Y') }}</span>
                @endif
            </div>
        @endif

        {{-- TOGGLE MENSUAL / ANUAL --}}
        <div class="d-block">
            <div class="billing-toggle" role="group" aria-label="Periodicidad de la aportación">
                <button type="button" class="billing-btn active" id="btnBillingMonthly" onclick="switchBillingPeriod('monthly')">
                    <span>APOYO MENSUAL</span>
                </button>
                <button type="button" class="billing-btn" id="btnBillingAnnual" onclick="switchBillingPeriod('annual')">
                    <span>APOYO ANUAL</span>
                </button>
            </div>
        </div>
    </div>

    {{-- DESCARGO LEGAL OBLIGATORIO (LO 1/2002) --}}
    <div class="command-panel p-3 p-md-4 mb-4" style="border-color: var(--sbbl-gold); background: rgba(6, 11, 22, 0.94);">
        <div class="d-flex flex-column gap-2">
            <div class="font-Oswald text-warning fs-5">
                <i class="fas fa-info-circle me-2"></i> INFORMACIÓN IMPORTANTE ANTES DE COLABORAR (LEY ORGÁNICA 1/2002)
            </div>
            <p class="small text-white-50 mb-2" style="line-height: 1.55;">
                Esta contribución es una <strong class="text-white">aportación económica voluntaria y periódica</strong> destinada al mantenimiento técnico, servidores e infraestructura de la plataforma web SBBL.
                Los elementos estéticos y herramientas se conceden como <strong class="text-white">detalle de agradecimiento</strong> mientras el apoyo permanezca activo.
                <strong class="text-warning">Este pago NO otorga la condición jurídica de socio de la Asociación SBBL</strong>, no conlleva inscripción en el Libro de Socios ni confiere derecho a voz o voto en asambleas.
                Puedes cancelar la renovación en cualquier momento desde tu cuenta de PayPal.
                <a href="{{ route('inicio.legal') }}" class="text-info fw-bold text-decoration-underline ms-1" target="_blank">Leer Aviso Legal y Condiciones de Aportación</a>.
            </p>
            @auth
                <div class="form-check bg-black border border-secondary p-2 ps-5 mb-0">
                    <input class="form-check-input" type="checkbox" id="acceptContributionTerms" style="cursor: pointer;">
                    <label class="form-check-label small text-white fw-bold" for="acceptContributionTerms" style="cursor: pointer;">
                        He leído y acepto las <a href="{{ route('inicio.legal') }}" target="_blank" class="text-info">Condiciones de Aportación</a> y entiendo que esta colaboración voluntaria <strong>no me convierte en socio</strong> de la Asociación SBBL.
                    </label>
                </div>
            @endauth
        </div>
    </div>

    <div id="subscription-message" class="mb-4"></div>

    {{-- TARJETAS DE LOS 3 NIVELES --}}
    <div class="row justify-content-center g-4 mb-5">
        @foreach($plans as $plan)
            @php
                $slug = strtolower($plan->slug);
                $meta = app(\App\Services\Subscription\SubscriptionService::class)->getAuraMeta($slug);
                $isCurrent = $currentTier === $slug;
                $isPopular = $slug === 'plata';
            @endphp
            <div class="col-md-6 col-lg-4">
                <div class="plan-card plan-card-{{ $slug }} {{ $slug === 'oro' ? 'js-holo-card' : '' }}">
                    @if($isPopular)
                        <div class="popular-ribbon">MÁS ELEGIDO</div>
                    @endif

                    <div class="plan-header {{ $meta['hero_class'] }}">
                        <div class="mb-2">
                            <span class="aura-pill aura-pill-{{ $slug }}">
                                <span>{!! $meta['badge_svg'] !!} MECENAS NIVEL {{ $meta['rank'] }}</span>
                            </span>
                        </div>
                        <h2 class="font-Oswald text-uppercase mb-2" style="font-size: 2.2rem; color: {{ $meta['color'] }}; text-shadow: 2px 2px 0 #000;">
                            {{ $plan->name }}
                        </h2>

                        <div class="price-monthly-block">
                            <span class="plan-price-big">{{ number_format($plan->monthly_price, 2, ',', '.') }}€</span>
                            <span class="text-white-50 fw-bold">/mes</span>
                        </div>
                        <div class="price-annual-block d-none">
                            <span class="plan-price-big">{{ number_format($plan->annual_price, 2, ',', '.') }}€</span>
                            <span class="text-white-50 fw-bold">/año</span>
                            @php
                                $monthlyEq = round($plan->annual_price / 12, 2);
                            @endphp
                            <div class="small text-warning fw-bold mt-1">Equivalente a {{ number_format($monthlyEq, 2, ',', '.') }}€/mes en una sola aportación anual</div>
                        </div>
                    </div>

                    <div class="plan-features">
                        <ul>
                            @foreach($plan->features as $feature)
                                @php
                                    $parts = explode(':', $feature, 2);
                                @endphp
                                <li>
                                    @if(count($parts) === 2)
                                        <strong style="color: {{ $meta['color'] }};">{{ $parts[0] }}:</strong>{{ $parts[1] }}
                                    @else
                                        <strong class="text-white">{{ $feature }}</strong>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="p-3 bg-black border-top border-secondary">
                        @auth
                            @if($isCurrent)
                                <div class="alert alert-success bg-dark border-success text-center mb-0 py-2 font-Oswald fs-5">
                                    <i class="fas fa-check-circle me-1"></i> TU NIVEL DE APOYO ACTIVO
                                </div>
                            @else
                                <div class="paypal-gate-wrap" style="opacity: 0.45; pointer-events: none; transition: opacity 0.2s;">
                                    <div class="paypal-slot-monthly">
                                        <div class="paypal-button-container"
                                             data-plan-id="{{ $plan->paypal_plan_monthly_id }}"
                                             data-plan-slug="{{ $slug }}"
                                             data-period="monthly"></div>
                                    </div>
                                    <div class="paypal-slot-annual d-none">
                                        <div class="paypal-button-container"
                                             data-plan-id="{{ $plan->paypal_plan_annual_id }}"
                                             data-plan-slug="{{ $slug }}"
                                             data-period="annual"></div>
                                    </div>
                                </div>
                                <div class="small text-warning text-center fw-bold mt-2 js-paypal-lock-hint">
                                    <i class="fas fa-lock me-1"></i> Marca la casilla superior de condiciones para activar PayPal.
                                </div>
                            @endif
                        @else
                            <a href="{{ route('login') }}" class="btn-shonen btn-shonen-info w-100 text-center">
                                <span>INICIA SESIÓN PARA COLABORAR</span>
                            </a>
                        @endauth
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- PREVISUALIZADOR INTERACTIVO DE TU PROPIA TARJETA --}}
    <div class="preview-stage mb-5">
        <div class="row align-items-center g-4">
            <div class="col-lg-6">
                <span class="badge bg-info text-dark fw-bold mb-2">100% PROCEDIMENTAL POR CÓDIGO</span>
                <h3 class="font-Oswald text-white fs-2 mb-2">PREVISUALIZA TU PROPIA AURA EN VIVO</h3>
                <p class="text-white-50 fw-bold mb-4">
                    Prueba cómo lucirá tu perfil, tu anillo de avatar, tu nombre con insignia SVG y los efectos Foil / Holográfico 3D en toda la web antes de realizar tu aportación.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-outline-light font-Oswald px-3" onclick="setAuraPreview('none')">BASE</button>
                    <button type="button" class="btn font-Oswald px-3 text-white" style="background:#8c4a19; border:2px solid #cd7f32;" onclick="setAuraPreview('bronce')">🥉 BRONCE</button>
                    <button type="button" class="btn font-Oswald px-3 text-dark fw-bold" style="background:#7dd3fc; border:2px solid #e0f2fe;" onclick="setAuraPreview('plata')">🥈 PLATA FOIL</button>
                    <button type="button" class="btn font-Oswald px-3 text-dark fw-bold" style="background:#ffd700; border:2px solid #fff;" onclick="setAuraPreview('oro')">🥇 ORO HOLO 3D</button>
                </div>
                <div class="mt-3 small text-info fw-bold" id="previewHint">
                    Pasa el ratón sobre la tarjeta en modo Plata u Oro para probar el reflejo Foil y el brillo Holográfico 3D.
                </div>
            </div>
            <div class="col-lg-6 text-center">
                <div id="livePreviewCard" class="preview-blader-card aura-card-oro js-holo-card">
                    <div id="livePreviewHero" class="preview-hero aura-hero-oro"></div>
                    <div class="p-3 text-center">
                        <div id="livePreviewAvatar" class="preview-avatar-wrap aura-avatar-oro">
                            <img src="{{ $previewProfile['avatar'] }}" alt="{{ $previewProfile['name'] }}">
                        </div>
                        <div id="livePreviewName" class="font-Oswald fs-3 mb-1">
                            @include('partials.aura-name', ['name' => $previewProfile['name'], 'tier' => 'oro'])
                        </div>
                        <div class="small text-white-50 fst-italic mb-2">"{{ $previewProfile['subtitulo'] }}"</div>
                        <div class="d-flex justify-content-center gap-2">
                            <span class="badge bg-black border border-secondary">{{ $previewProfile['region'] }}</span>
                            <span class="badge bg-black border border-warning text-warning">{{ $previewProfile['points'] }} PTS S3</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- TRANSPARENCIA SBBL --}}
    <div class="command-panel p-4 mb-5">
        <div class="row g-4 text-center">
            <div class="col-md-4">
                <i class="fas fa-server fa-2x text-info mb-2"></i>
                <h5 class="font-Oswald text-white fs-4">INFRAESTRUCTURA & HUB</h5>
                <p class="small text-white-50 mb-0">Servidores, dominio, copias de seguridad y desarrollo continuo de SBBL Hub y Bey-Lab.</p>
            </div>
            <div class="col-md-4">
                <i class="fas fa-trophy fa-2x text-warning mb-2"></i>
                <h5 class="font-Oswald text-white fs-4">EVENTOS Y NACIONAL</h5>
                <p class="small text-white-50 mb-0">Estadios oficiales, material arbitral, cartelería y producción del Campeonato Nacional.</p>
            </div>
            <div class="col-md-4">
                <i class="fas fa-balance-scale fa-2x text-success mb-2"></i>
                <h5 class="font-Oswald text-white fs-4">0% PAY-TO-WIN · SIN VÍNCULO SOCIETARIO</h5>
                <p class="small text-white-50 mb-0">Ninguna aportación otorga puntos de ranking, ventajas competitivas ni la condición jurídica de socio (LO 1/2002). Cancela cuando quieras en PayPal.</p>
            </div>
        </div>
    </div>

    {{-- MURO DE MECENAS (HALL OF SUPPORTERS) --}}
    <div class="command-panel p-4">
        <div class="text-center mb-4">
            <h3 class="font-Oswald text-warning fs-2 mb-1">
                <i class="fas fa-heart text-danger me-2"></i> MURO DE MECENAS SBBL
            </h3>
            <p class="small text-white-50 fw-bold mb-0">
                Gracias a los {{ $supportersHall['total'] ?? 0 }} Bladers que mantienen viva y en crecimiento la liga.
            </p>
        </div>

        @if(($supportersHall['total'] ?? 0) > 0)
            @foreach(['oro' => 'AURA ORO', 'plata' => 'AURA PLATA', 'bronce' => 'AURA BRONCE'] as $tierKey => $tierTitle)
                @if(!empty($supportersHall[$tierKey]))
                    <div class="mb-4">
                        <div class="text-center mb-2">
                            <span class="aura-pill aura-pill-{{ $tierKey }}"><span>{{ $tierTitle }} ({{ count($supportersHall[$tierKey]) }})</span></span>
                        </div>
                        <div class="d-flex flex-wrap justify-content-center gap-2">
                            @foreach($supportersHall[$tierKey] as $sup)
                                <a href="{{ $sup['public_url'] }}" class="supporter-chip">
                                    <img src="{{ $sup['avatar_url'] }}" alt="{{ $sup['name'] }}">
                                    <span class="text-start">
                                        <span class="fw-bold small d-block">
                                            @include('partials.aura-name', ['name' => $sup['name'], 'tier' => $tierKey])
                                            @if(!empty($sup['tenure']))
                                                <span class="tenure-badge ms-1">{{ $sup['tenure'] }}</span>
                                            @endif
                                        </span>
                                        @if($tierKey === 'oro' && !empty($sup['subtitulo']))
                                            <small class="d-block text-white-50 fst-italic" style="font-size:0.7rem;">"{{ $sup['subtitulo'] }}"</small>
                                        @endif
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        @else
            <div class="text-center py-4 bg-black border border-secondary">
                <p class="font-Oswald fs-4 text-white mb-1">¡SÉ EL PRIMER MECENAS DE LA NUEVA ETAPA!</p>
                <p class="small text-white-50 mb-0">Tu nombre y tu Aura aparecerán aquí en cuanto actives tu suscripción.</p>
            </div>
        @endif
    </div>

</div>
@endsection

@section('scripts')
@if(!empty($paypalClientId))
<script src="https://www.paypal.com/sdk/js?client-id={{ $paypalClientId }}&vault=true&intent=subscription"></script>
@endif

<script>
const previewUserName = @json($previewProfile['name']);

function setAuraPreview(tier) {
    const card = document.getElementById('livePreviewCard');
    const hero = document.getElementById('livePreviewHero');
    const avatar = document.getElementById('livePreviewAvatar');
    const nameEl = document.getElementById('livePreviewName');

    card.className = 'preview-blader-card';
    card.style.transform = '';
    hero.className = 'preview-hero';
    avatar.className = 'preview-avatar-wrap';

    if (tier === 'bronce' || tier === 'plata' || tier === 'oro') {
        card.classList.add('aura-card-' + tier);
        hero.classList.add('aura-hero-' + tier);
        avatar.classList.add('aura-avatar-' + tier);
        if (tier === 'oro') {
            card.classList.add('js-holo-card');
            if (typeof window.sbblInitHoloCards === 'function') window.sbblInitHoloCards();
        }
        nameEl.innerHTML = typeof window.sbblAuraNameHtml === 'function'
            ? window.sbblAuraNameHtml(previewUserName, tier)
            : previewUserName;
    } else {
        nameEl.textContent = previewUserName;
    }
}

function switchBillingPeriod(period) {
    const isAnnual = period === 'annual';
    document.getElementById('btnBillingMonthly').classList.toggle('active', !isAnnual);
    document.getElementById('btnBillingAnnual').classList.toggle('active', isAnnual);

    document.querySelectorAll('.price-monthly-block, .paypal-slot-monthly').forEach(el => el.classList.toggle('d-none', isAnnual));
    document.querySelectorAll('.price-annual-block, .paypal-slot-annual').forEach(el => el.classList.toggle('d-none', !isAnnual));
}

document.addEventListener('DOMContentLoaded', function () {
    @auth
    const termsChk = document.getElementById('acceptContributionTerms');
    const syncTermsGate = () => {
        const ok = termsChk ? termsChk.checked : true;
        document.querySelectorAll('.paypal-gate-wrap').forEach(w => {
            w.style.opacity = ok ? '1' : '0.45';
            w.style.pointerEvents = ok ? 'auto' : 'none';
        });
        document.querySelectorAll('.js-paypal-lock-hint').forEach(h => {
            h.classList.toggle('d-none', ok);
        });
    };
    if (termsChk) {
        termsChk.addEventListener('change', syncTermsGate);
        syncTermsGate();
    }

    const messageDiv = document.getElementById('subscription-message');
    if (typeof window.paypal === 'undefined') {
        document.querySelectorAll('.paypal-button-container').forEach(c => {
            c.innerHTML = '<div class="alert alert-warning p-2 text-center small fw-bold mb-0">Pasarela PayPal no configurada en este entorno.</div>';
        });
        return;
    }

    document.querySelectorAll('.paypal-button-container').forEach(container => {
        const planId = container.dataset.planId;
        const slug = container.dataset.planSlug;
        const period = container.dataset.period;

        if (!planId) {
            container.innerHTML = '<div class="alert alert-secondary p-2 text-center small fw-bold mb-0">Plan pendiente de ID en PayPal</div>';
            return;
        }

        paypal.Buttons({
            style: { shape: 'rect', color: 'gold', layout: 'vertical', label: 'subscribe', height: 42 },
            createSubscription: (data, actions) => actions.subscription.create({
                plan_id: planId,
                custom_id: String({{ Auth::id() }})
            }),
            onApprove: (data) => {
                messageDiv.innerHTML = '<div class="alert alert-info border border-info bg-black text-white font-Oswald fs-4 text-center"><i class="fas fa-spinner fa-spin me-2"></i> VERIFICANDO Y ACTIVANDO TU AURA...</div>';
                window.scrollTo({ top: 0, behavior: 'smooth' });

                fetch("{{ route('paypal.confirm') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        subscription_id: data.subscriptionID,
                        plan_slug: slug,
                        period: period
                    })
                })
                .then(r => r.json())
                .then(resp => {
                    if (resp.success) {
                        messageDiv.innerHTML = '<div class="alert alert-success border border-success bg-black text-success font-Oswald fs-4 text-center"><i class="fas fa-check-circle me-2"></i> ¡AURA ACTIVADA CORRECTAMENTE! REDIRIGIENDO A TU PERFIL...</div>';
                        setTimeout(() => window.location.href = resp.redirect || '/', 1600);
                    } else {
                        messageDiv.innerHTML = '<div class="alert alert-danger border border-danger bg-black text-danger font-Oswald fs-4 text-center"><i class="fas fa-exclamation-triangle me-2"></i> ' + (resp.message || 'Error al activar suscripción.') + '</div>';
                    }
                })
                .catch(() => {
                    messageDiv.innerHTML = '<div class="alert alert-danger border border-danger bg-black text-danger font-Oswald fs-4 text-center"><i class="fas fa-exclamation-triangle me-2"></i> ERROR DE CONEXIÓN AL CONFIRMAR LA SUSCRIPCIÓN.</div>';
                });
            },
            onError: () => {
                messageDiv.innerHTML = '<div class="alert alert-danger border border-danger bg-black text-danger font-Oswald fs-4 text-center"><i class="fas fa-exclamation-triangle me-2"></i> LA CONEXIÓN CON PAYPAL SE HA INTERRUMPIDO.</div>';
            }
        }).render(container);
    });
    @endauth
});
</script>
@endsection
