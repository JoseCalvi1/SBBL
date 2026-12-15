@extends('layouts.app')

@section('title', 'Calibrar Armadura — Editar Perfil SBBL')

@section('styles')
<style>
    .edit-page-title {
        font-family: 'Oswald', cursive;
        font-size: clamp(2rem, 4.5vw, 3rem);
        color: var(--sbbl-gold);
        text-shadow: 2px 2px 0 #000, 4px 4px 0 var(--shonen-red);
        letter-spacing: 2px;
        text-transform: uppercase;
        margin: 0;
    }

    /* Pestañas Shonen */
    .edit-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 24px;
        border-bottom: 4px solid #000;
        padding-bottom: 12px;
    }
    .edit-tab-btn {
        background: #000;
        color: #cbd5e1;
        border: 2px solid #334155;
        padding: 9px 20px;
        font-family: 'Oswald', sans-serif;
        font-size: 1.05rem;
        letter-spacing: 1px;
        text-transform: uppercase;
        transform: skewX(-6deg);
        cursor: pointer;
        transition: 0.18s;
        box-shadow: 4px 4px 0 #000;
    }
    .edit-tab-btn > span {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transform: skewX(6deg);
    }
    .edit-tab-btn:hover { border-color: var(--sbbl-gold); color: #fff; }
    .edit-tab-btn.active {
        background: var(--sbbl-gold);
        color: #000;
        border-color: #000;
        font-weight: 700;
        box-shadow: 4px 4px 0 var(--shonen-red);
    }

    /* Inputs Shonen */
    .shonen-label {
        font-family: 'Oswald', sans-serif;
        font-size: 1rem;
        letter-spacing: 1px;
        text-transform: uppercase;
        color: #f8fafc;
        margin-bottom: 6px;
        display: block;
    }
    .shonen-input, .shonen-select {
        background-color: #060b16 !important;
        color: #fff !important;
        border: 2px solid #334155 !important;
        border-radius: 0 !important;
        padding: 10px 12px;
        font-weight: 600;
    }
    .shonen-input:focus, .shonen-select:focus {
        border-color: var(--sbbl-gold) !important;
        box-shadow: 0 0 0 2px rgba(255, 215, 0, 0.2) !important;
    }

    /* Acordeón de Galerías Visuales */
    .gallery-toggle {
        background: #000;
        border: 2px solid #334155;
        padding: 12px 16px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        cursor: pointer;
        transition: 0.18s;
    }
    .gallery-toggle:hover { border-color: var(--sbbl-gold); }
    .gallery-toggle .chevron { transition: transform 0.2s; }
    .gallery-toggle.open .chevron { transform: rotate(180deg); color: var(--sbbl-gold); }

    .optionsContainer {
        display: none;
        padding: 16px;
        background: #060b16;
        border: 2px solid #334155;
        border-top: none;
    }
    .optionsContainer.show { display: block; }

    /* Selector visual tipo Tile (oculta el radio nativo) */
    .visual-tile {
        position: relative;
        display: block;
        cursor: pointer;
        border: 3px solid #1e293b;
        background: #000;
        padding: 4px;
        transition: 0.15s;
        margin: 0;
    }
    .visual-tile:hover { border-color: #38bdf8; transform: translateY(-2px); }
    .visual-tile input[type="radio"] {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }
    .visual-tile:has(input:checked) {
        border-color: var(--sbbl-gold);
        box-shadow: 0 0 12px rgba(255, 215, 0, 0.55);
    }
    .visual-tile:has(input:checked)::after {
        content: '\f00c';
        font-family: 'Font Awesome 6 Free';
        font-weight: 900;
        position: absolute;
        top: 4px;
        right: 4px;
        width: 22px;
        height: 22px;
        background: var(--sbbl-gold);
        color: #000;
        font-size: 0.7rem;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px solid #000;
    }

    /* Secciones exclusivas por Tier */
    .exclusive-section-bronze {
        margin-top: 18px;
        border: 2px solid #CD7F32;
        background: rgba(205, 127, 50, 0.06);
        padding: 14px;
    }
    .exclusive-section-silver {
        margin-top: 18px;
        border: 2px solid #7dd3fc;
        background: rgba(125, 211, 252, 0.06);
        padding: 14px;
    }
    .exclusive-section-gold {
        margin-top: 18px;
        border: 2px solid #ffd700;
        background: rgba(255, 215, 0, 0.06);
        padding: 14px;
    }
    .exclusive-title {
        font-family: 'Oswald', sans-serif;
        font-size: 1.1rem;
        letter-spacing: 1px;
        text-transform: uppercase;
        margin-bottom: 12px;
        text-align: center;
    }

    /* Tarjeta Preview Sticky */
    .live-preview-sticky {
        position: sticky;
        top: 90px;
    }
    .live-preview-avatar-wrap {
        position: relative;
        width: 112px;
        height: 112px;
        margin: -56px auto 18px auto;
        border-radius: 50%;
        z-index: 5;
    }
    .live-preview-avatar-wrap img {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 50%;
    }
    .live-preview-avatar-wrap .pv-base {
        border: 3px solid var(--sbbl-gold);
        background: #000;
    }
    .live-preview-avatar-wrap .pv-frame { z-index: 2; }

    /* Barra Sticky de Guardado */
    .sticky-save-bar {
        position: sticky;
        bottom: 12px;
        z-index: 30;
        background: rgba(6, 11, 22, 0.96);
        border: 3px solid var(--sbbl-gold);
        box-shadow: 6px 6px 0 #000;
        padding: 12px 18px;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-top: 24px;
    }
</style>
@endsection

@section('content')
@if (Auth::user()->profile->id == $profile->id || Auth::user()->hasRole('admin'))
@php
    $isAdmin = Auth::user()->hasRole('admin');
    $openSecurityTab = $errors->emailUpdate->any() || $errors->passwordUpdate->any() || session('account_status') || session('account_warning');
    $openVisualTab = !$openSecurityTab && $errors->hasAny(['profile_theme', 'imagen', 'default_img', 'marco', 'fondo']) && !$errors->hasAny(['nombre', 'subtitulo', 'region_id', 'province_id', 'free_agent']);
    $activeEditTab = $openSecurityTab ? 'security' : ($openVisualTab ? 'visual' : 'identity');
    $ownerTierSlug = $tierRank === 3 ? 'oro' : ($tierRank === 2 ? 'plata' : ($tierRank === 1 ? 'bronce' : null));
    $auraMetaPreview = app(\App\Services\Subscription\SubscriptionService::class)->getAuraMeta($ownerTierSlug);
@endphp

<div class="container py-4">

    {{-- CABECERA --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <a href="{{ route('profiles.show', $profile) }}" class="btn btn-sm btn-outline-light rounded-0 font-Oswald mb-2">
                <i class="fas fa-arrow-left me-1"></i> VOLVER AL CENTRO DE MANDO
            </a>
            <h1 class="edit-page-title"><i class="fas fa-sliders-h me-2 text-white" style="text-shadow:none;"></i> Calibrar Armadura</h1>
        </div>
        @if($ownerTierSlug)
            <span class="aura-pill aura-pill-{{ $ownerTierSlug }}">
                <span>{!! $auraMetaPreview['badge_svg'] !!} {{ $auraMetaPreview['label'] }} ACTIVA</span>
            </span>
        @else
            <a href="{{ route('planes.index') }}" class="btn-shonen btn-shonen-warning">
                <span><i class="fas fa-bolt me-1"></i> DESBLOQUEAR MÁS OPCIONES</span>
            </a>
        @endif
    </div>

    {{-- PESTAÑAS PRINCIPALES --}}
    <div class="edit-tabs" role="tablist">
        <button type="button" class="edit-tab-btn {{ $activeEditTab === 'identity' ? 'active' : '' }}" onclick="switchEditTab('identity', this)">
            <span><i class="fas fa-user-ninja"></i> Identidad & Región</span>
        </button>
        <button type="button" class="edit-tab-btn {{ $activeEditTab === 'visual' ? 'active' : '' }}" onclick="switchEditTab('visual', this)">
            <span><i class="fas fa-palette"></i> Skins, Avatar & Marcos</span>
        </button>
        @if(Auth::id() === $profile->user_id)
            <button type="button" class="edit-tab-btn {{ $activeEditTab === 'security' ? 'active' : '' }}" onclick="switchEditTab('security', this)">
                <span><i class="fas fa-shield-alt"></i> Seguridad de Cuenta</span>
            </button>
        @endif
    </div>

    <div class="row g-4">
        {{-- COLUMNA PRINCIPAL DE FORMULARIOS --}}
        <div class="col-lg-8">

            {{-- RESUMEN GLOBAL DE ERRORES DE VALIDACIÓN --}}
            @if ($errors->any())
                <div class="alert alert-danger rounded-0 border-2 mb-4" style="border-color: #ef4444; background: rgba(127, 29, 29, 0.9); color: #fff;">
                    <div class="fw-bold mb-1"><i class="fas fa-exclamation-triangle me-2 text-warning"></i>No se pudo guardar el perfil. Revisa los siguientes errores:</div>
                    <ul class="mb-0 ps-3 small">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- FORMULARIO PRINCIPAL DE PERFIL (cubre tabs Identidad + Visual) --}}
            <form id="profileEditForm" action="{{ route('profiles.update', ['profile' => $profile->id]) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                {{-- TAB 1: IDENTIDAD & REGIÓN --}}
                <div id="editTab-identity" class="edit-tab-pane {{ $activeEditTab === 'identity' ? '' : 'd-none' }}">
                    <div class="command-panel p-0 mb-4">
                        <div class="panel-header">
                            <span><i class="fas fa-id-card me-2 text-warning"></i> Datos de Piloto</span>
                        </div>
                        <div class="p-4" style="background: var(--sbbl-blue-1);">
                            <div class="mb-3">
                                <label for="nombre" class="shonen-label">Nombre de Blader</label>
                                <input type="text"
                                       name="nombre"
                                       id="nombre"
                                       class="form-control shonen-input @error('nombre') is-invalid @enderror"
                                       placeholder="Tu nombre competitivo"
                                       value="{{ old('nombre', $profile->user->name) }}" />
                                @error('nombre')
                                    <span class="invalid-feedback d-block"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            {{-- Subtítulo --}}
                            @if ($tierRank >= 3 || $isAdmin)
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <label for="subtitulo" class="shonen-label" style="color: #ffd700;">
                                            <i class="fas fa-crown me-1"></i> Lema Personal Libre (Aura Oro)
                                        </label>
                                        <small class="text-white-50 fw-bold"><span id="subtituloCount">{{ mb_strlen(old('subtitulo', $profile->subtitulo ?? '')) }}</span>/40</small>
                                    </div>
                                    <input type="text"
                                           name="subtitulo"
                                           maxlength="40"
                                           id="subtitulo"
                                           class="form-control shonen-input @error('subtitulo') is-invalid @enderror"
                                           placeholder="Escribe tu lema personalizado (máx. 40 caracteres)"
                                           value="{{ old('subtitulo', $profile->subtitulo) }}" />
                                    <small class="text-white-50">Visible en tu perfil público, tarjeta del directorio, Muro de Mecenas y Stadium TV.</small>
                                    @error('subtitulo')
                                        <span class="invalid-feedback d-block"><strong>{{ $message }}</strong></span>
                                    @enderror
                                </div>
                            @elseif ($tierRank >= 1)
                                <div class="mb-3">
                                    <label for="subtitulo" class="shonen-label" style="color: {{ $tierRank === 2 ? '#7dd3fc' : '#cd7f32' }};">
                                        <i class="fas fa-tag me-1"></i> Subtítulo de Blader ({{ $tierRank === 2 ? '32 opciones — Aura Plata' : '15 opciones — Aura Bronce' }})
                                    </label>
                                    <select name="subtitulo" id="subtitulo" class="form-select shonen-select @error('subtitulo') is-invalid @enderror">
                                        <option value="">- Sin subtítulo -</option>
                                        @foreach ($availableSubtitles as $subtitulo)
                                            <option value="{{ $subtitulo }}" {{ old('subtitulo', $profile->subtitulo) == $subtitulo ? 'selected' : '' }}>
                                                {{ $subtitulo }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="text-white-50 d-block mt-1">
                                        ¿Quieres escribir tu propio lema libre? <a href="{{ route('planes.index') }}" class="text-warning fw-bold">Sube a Aura Oro</a>.
                                    </small>
                                    @error('subtitulo')
                                        <span class="invalid-feedback d-block"><strong>{{ $message }}</strong></span>
                                    @enderror
                                </div>
                            @else
                                <div class="p-3 bg-black border border-secondary mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div>
                                        <strong class="text-white"><i class="fas fa-lock text-warning me-2"></i>Subtítulo personal de Blader</strong>
                                        <div class="small text-white-50">Desbloquea 15+ títulos con Bronce/Plata o lema 100% libre con Aura Oro.</div>
                                    </div>
                                    <a href="{{ route('planes.index') }}" class="btn btn-sm btn-warning text-dark fw-bold font-Oswald rounded-0">VER AURAS</a>
                                </div>
                            @endif

                            {{-- Región y Provincia --}}
                            <div class="row g-3 mt-1">
                                <div class="col-md-6">
                                    <label for="region_id" class="shonen-label">Comunidad Autónoma</label>
                                    <select name="region_id" id="region_id" class="form-select shonen-select @error('region_id') is-invalid @enderror">
                                        <option value="" disabled selected>- Selecciona -</option>
                                        @foreach ($regions as $region)
                                            <option value="{{ $region->id }}" {{ old('region_id', $profile->region_id) == $region->id ? 'selected' : '' }}>
                                                {{ $region->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('region_id')
                                        <span class="invalid-feedback d-block"><strong>{{ $message }}</strong></span>
                                    @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="province_id" class="shonen-label">Provincia</label>
                                    <select name="province_id" id="province_id" class="form-select shonen-select @error('province_id') is-invalid @enderror">
                                        <option value="" disabled selected>- Selecciona una Comunidad primero -</option>
                                    </select>
                                    @error('province_id')
                                        <span class="invalid-feedback d-block"><strong>{{ $message }}</strong></span>
                                    @enderror
                                </div>
                            </div>

                            {{-- Free Agent --}}
                            <div class="mt-4 p-3 bg-black border border-secondary">
                                <div class="form-check form-switch m-0 d-flex align-items-center gap-3">
                                    <input type="checkbox"
                                           class="form-check-input m-0"
                                           style="width: 2.6em; height: 1.3em; cursor: pointer;"
                                           id="free_agent"
                                           name="free_agent"
                                           value="1"
                                           {{ old('free_agent', $profile->free_agent) ? 'checked' : '' }}>
                                    <label class="form-check-label text-white fw-bold" for="free_agent" style="cursor: pointer;">
                                        Estoy buscando equipo (Agente Libre)
                                        <span class="d-block small text-white-50 fw-normal">Muestra a los capitanes de equipos que estás disponible para fichar.</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- TAB 2: PERSONALIZACIÓN VISUAL --}}
                <div id="editTab-visual" class="edit-tab-pane {{ $activeEditTab === 'visual' ? '' : 'd-none' }}">

                    {{-- SKIN CSS --}}
                    <div class="command-panel p-0 mb-4">
                        <div class="panel-header">
                            <span><i class="fas fa-palette me-2 text-info"></i> Skin CSS del Perfil Público</span>
                            <span class="badge bg-black border border-info text-info font-Oswald">100% CÓDIGO</span>
                        </div>
                        <div class="p-4" style="background: var(--sbbl-blue-1);">
                            <div class="row g-2">
                                @foreach($profileThemes as $tSlug => $tInfo)
                                    @php
                                        $tLocked = !$isAdmin && ($tierRank < $tInfo['min_rank']);
                                        $tReqLabel = $tInfo['min_rank'] === 3 ? 'Oro' : ($tInfo['min_rank'] === 2 ? 'Plata+' : 'Gratis');
                                    @endphp
                                    <div class="col-6 col-md-4">
                                        <label class="visual-tile p-2 {{ $tLocked ? 'opacity-50' : '' }}"
                                               style="background: {{ $tInfo['bg'] }}; cursor: {{ $tLocked ? 'not-allowed' : 'pointer' }};">
                                            <input type="radio"
                                                   name="profile_theme"
                                                   value="{{ $tSlug }}"
                                                   data-accent="{{ $tInfo['accent'] }}"
                                                   data-label="{{ $tInfo['label'] }}"
                                                   {{ ($currentTheme ?? 'shonen') === $tSlug ? 'checked' : '' }}
                                                   {{ $tLocked ? 'disabled' : '' }}>
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="badge bg-black border" style="color: {{ $tInfo['accent'] }}; border-color: {{ $tInfo['accent'] }} !important; font-size:0.65rem;">
                                                    @if($tLocked)<i class="fas fa-lock me-1"></i>@endif{{ $tReqLabel }}
                                                </span>
                                            </div>
                                            <div class="font-Oswald text-white" style="font-size: 1rem;">{{ $tInfo['label'] }}</div>
                                            <div style="height: 5px; background: {{ $tInfo['accent'] }}; margin-top: 6px;"></div>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- SUBIDA DE AVATAR PROPIO (ORO) --}}
                    <div class="command-panel p-0 mb-4">
                        <div class="panel-header" style="border-bottom-color: #ffd700;">
                            <span><i class="fas fa-upload me-2 text-warning"></i> Avatar Propio Personalizado</span>
                            <span class="aura-pill aura-pill-oro"><span>👑 ORO</span></span>
                        </div>
                        <div class="p-4" style="background: var(--sbbl-blue-1);">
                            @if ($canUploadAvatar)
                                <input type="file"
                                       name="imagen"
                                       id="imagen"
                                       accept="image/jpeg,image/png,image/webp"
                                       class="form-control shonen-input @error('imagen') is-invalid @enderror">
                                <small class="text-white-50 d-block mt-2">JPG, PNG o WEBP (máx. 2 MB). Reemplazará el avatar del catálogo al guardar.</small>
                                @error('imagen')
                                    <span class="invalid-feedback d-block"><strong>{{ $message }}</strong></span>
                                @enderror
                            @else
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div class="small text-white-50">Sube tu propia foto o ilustración como avatar competitivo con <strong class="text-warning">Aura Oro</strong>.</div>
                                    <a href="{{ route('planes.index') }}" class="btn btn-sm btn-outline-warning font-Oswald rounded-0">SUBIR A ORO</a>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- GALERÍA DE AVATARES --}}
                    <div class="mb-3">
                        <div class="gallery-toggle open" onclick="toggleOptions('avatarOptions', this)">
                            <span class="font-Oswald text-white fs-5"><i class="fas fa-user-circle text-warning me-2"></i> CATÁLOGO DE AVATARES</span>
                            <i class="fas fa-chevron-down chevron text-white"></i>
                        </div>
                        <div id="avatarOptions" class="optionsContainer show">
                            <div class="row g-2">
                                @foreach ($avatarOptions as $key => $avatar)
                                    <div class="col-4 col-sm-3 col-md-2">
                                        <label class="visual-tile">
                                            <input type="radio" name="default_img" value="{{ $key }}" data-preview-src="{{ asset($avatar) }}" @if ($profile->imagen == $key) checked @endif/>
                                            <img src="{{ asset($avatar) }}" class="img-fluid w-100" loading="lazy" />
                                        </label>
                                    </div>
                                @endforeach
                            </div>

                            @if ($tierRank >= 1 || $isAdmin)
                                <div class="exclusive-section-bronze">
                                    <div class="exclusive-title" style="color:#cd7f32;"><i class="fas fa-medal me-1"></i> Avatares Aura Bronce</div>
                                    <div class="row g-2">
                                        @foreach ($bronzeAvatars as $key => $avatar)
                                            <div class="col-4 col-sm-3 col-md-2">
                                                <label class="visual-tile">
                                                    <input type="radio" name="default_img" value="{{ $key }}" data-preview-src="{{ asset($avatar) }}" @if ($profile->imagen == $key || $profile->imagen == 'upload-profiles/'.$key) checked @endif/>
                                                    <img src="{{ asset($avatar) }}" class="img-fluid w-100" loading="lazy" />
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if ($tierRank >= 2 || $isAdmin)
                                <div class="exclusive-section-silver">
                                    <div class="exclusive-title" style="color:#7dd3fc;"><i class="fas fa-medal me-1"></i> Avatares Aura Plata</div>
                                    <div class="row g-2">
                                        @foreach ($silverAvatars as $key => $avatar)
                                            <div class="col-4 col-sm-3 col-md-2">
                                                <label class="visual-tile">
                                                    <input type="radio" name="default_img" value="{{ $key }}" data-preview-src="{{ asset($avatar) }}" @if ($profile->imagen == $key || $profile->imagen == 'upload-profiles/'.$key) checked @endif/>
                                                    <img src="{{ asset($avatar) }}" class="img-fluid w-100" loading="lazy" />
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if ($tierRank >= 3 || $isAdmin)
                                <div class="exclusive-section-gold">
                                    <div class="exclusive-title" style="color:#ffd700;"><i class="fas fa-crown me-1"></i> Avatares Aura Oro</div>
                                    <div class="row g-2">
                                        @foreach ($goldAvatars as $key => $avatar)
                                            <div class="col-4 col-sm-3 col-md-2">
                                                <label class="visual-tile">
                                                    <input type="radio" name="default_img" value="{{ $key }}" data-preview-src="{{ asset($avatar) }}" @if ($profile->imagen == $key || $profile->imagen == 'upload-profiles/'.$key) checked @endif/>
                                                    <img src="{{ asset($avatar) }}" class="img-fluid w-100" loading="lazy" />
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if (!empty($avatars) || $isAdmin)
                                <div class="exclusive-section-gold" style="border-color: #e83e8c; background: rgba(232,62,140,0.08);">
                                    <div class="exclusive-title" style="color:#e83e8c;"><i class="fas fa-trophy me-1"></i> Copas Exclusivas</div>
                                    <div class="row g-2">
                                        @foreach ($avatars as $key => $avatar)
                                            <div class="col-4 col-sm-3 col-md-2">
                                                <label class="visual-tile">
                                                    <input type="radio" name="default_img" value="{{ $key }}" data-preview-src="{{ asset($avatar) }}" @if ($profile->imagen == $key) checked @endif/>
                                                    <img src="{{ asset($avatar) }}" class="img-fluid w-100" loading="lazy" />
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                        @error('default_img')
                            <span class="invalid-feedback d-block"><strong>{{ $message }}</strong></span>
                        @enderror
                    </div>

                    {{-- GALERÍA DE MARCOS --}}
                    <div class="mb-3">
                        <div class="gallery-toggle" onclick="toggleOptions('marcoOptions', this)">
                            <span class="font-Oswald text-white fs-5"><i class="fas fa-circle-notch text-info me-2"></i> MARCO DE AVATAR</span>
                            <i class="fas fa-chevron-down chevron text-white"></i>
                        </div>
                        <div id="marcoOptions" class="optionsContainer">
                            <div class="row g-2">
                                @foreach ($marcoOptions as $key => $marco)
                                    @php($selectedMarco = old('marco', $profile->marco))
                                    <div class="col-4 col-sm-3 col-md-2">
                                        <label class="visual-tile">
                                            <input type="radio" name="marco" value="{{ $key }}" data-frame-src="{{ asset($marco) }}" @if ($selectedMarco == $key || $selectedMarco == 'upload-profiles/'.$key) checked @endif/>
                                            <img src="{{ asset($marco) }}" class="img-fluid w-100" loading="lazy" />
                                        </label>
                                    </div>
                                @endforeach
                            </div>

                            @if ($tierRank >= 1 || $isAdmin)
                                <div class="exclusive-section-bronze">
                                    <div class="exclusive-title" style="color:#cd7f32;">Marcos Aura Bronce</div>
                                    <div class="row g-2">
                                        @foreach ($marcoBronce as $key => $marco)
                                            <div class="col-4 col-sm-3 col-md-2">
                                                <label class="visual-tile">
                                                    <input type="radio" name="marco" value="{{ $key }}" data-frame-src="{{ asset($marco) }}" @if (old('marco', $profile->marco) == $key || old('marco', $profile->marco) == 'upload-profiles/'.$key) checked @endif/>
                                                    <img src="{{ asset($marco) }}" class="img-fluid w-100" loading="lazy" />
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if ($tierRank >= 2 || $isAdmin)
                                <div class="exclusive-section-silver">
                                    <div class="exclusive-title" style="color:#7dd3fc;">Marcos Aura Plata</div>
                                    <div class="row g-2">
                                        @foreach ($marcoPlata as $key => $marco)
                                            <div class="col-4 col-sm-3 col-md-2">
                                                <label class="visual-tile">
                                                    <input type="radio" name="marco" value="{{ $key }}" data-frame-src="{{ asset($marco) }}" @if (old('marco', $profile->marco) == $key || old('marco', $profile->marco) == 'upload-profiles/'.$key) checked @endif/>
                                                    <img src="{{ asset($marco) }}" class="img-fluid w-100" loading="lazy" />
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if ($tierRank >= 3 || $isAdmin)
                                <div class="exclusive-section-gold">
                                    <div class="exclusive-title" style="color:#ffd700;">Marcos Aura Oro</div>
                                    <div class="row g-2">
                                        @foreach ($marcoOro as $key => $marco)
                                            <div class="col-4 col-sm-3 col-md-2">
                                                <label class="visual-tile">
                                                    <input type="radio" name="marco" value="{{ $key }}" data-frame-src="{{ asset($marco) }}" @if (old('marco', $profile->marco) == $key || old('marco', $profile->marco) == 'upload-profiles/'.$key) checked @endif/>
                                                    <img src="{{ asset($marco) }}" class="img-fluid w-100" loading="lazy" />
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                        @error('marco')
                            <span class="invalid-feedback d-block"><strong>{{ $message }}</strong></span>
                        @enderror
                    </div>

                    {{-- GALERÍA DE FONDOS CLÁSICOS --}}
                    <div class="mb-3">
                        <div class="gallery-toggle" onclick="toggleOptions('fondoOptions', this)">
                            <span class="font-Oswald text-white fs-5"><i class="fas fa-image text-warning me-2"></i> FONDO DE CABECERA (IMAGEN BASE)</span>
                            <i class="fas fa-chevron-down chevron text-white"></i>
                        </div>
                        <div id="fondoOptions" class="optionsContainer">
                            <div class="row g-2">
                                @foreach ($fondoOptions as $key => $fondo)
                                    <div class="col-6 col-md-4">
                                        <label class="visual-tile">
                                            <input type="radio" name="fondo" value="{{ $key }}" data-bg-src="{{ asset($fondo) }}" @if ($profile->fondo == $key) checked @endif/>
                                            <img src="{{ asset($fondo) }}" class="img-fluid w-100" alt="{{ $key }}" loading="lazy" />
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        @error('fondo')
                            <span class="invalid-feedback d-block"><strong>{{ $message }}</strong></span>
                        @enderror
                    </div>
                </div>

                {{-- BARRA STICKY DE GUARDADO (solo visible en tabs Identidad y Visual) --}}
                <div id="profileSaveBar" class="sticky-save-bar {{ $activeEditTab === 'security' ? 'd-none' : '' }}">
                    <div class="small text-white-50 fw-bold">
                        <i class="fas fa-save text-warning me-1"></i> Los cambios se aplican al instante en toda la web.
                    </div>
                    <button type="submit" class="btn-shonen btn-shonen-warning">
                        <span><i class="fas fa-check me-1"></i> GUARDAR ARMADURA</span>
                    </button>
                </div>
            </form>

            {{-- TAB 3: SEGURIDAD DE LA CUENTA --}}
            @if(Auth::id() === $profile->user_id)
                <div id="editTab-security" class="edit-tab-pane {{ $activeEditTab === 'security' ? '' : 'd-none' }}">
                    @if (session('account_status'))
                        <div class="alert alert-shonen alert-shonen-success mb-3">{{ session('account_status') }}</div>
                    @endif
                    @if (session('account_warning'))
                        <div class="alert alert-shonen alert-shonen-danger mb-3">{{ session('account_warning') }}</div>
                    @endif

                    <div class="row g-4">
                        {{-- Correo --}}
                        <div class="col-md-6">
                            <div class="command-panel p-0 h-100">
                                <div class="panel-header">
                                    <span><i class="fas fa-envelope me-2 text-info"></i> Correo</span>
                                    @if(Auth::user()->email_verified_at)
                                        <span class="badge bg-success font-Oswald">VERIFICADO</span>
                                    @else
                                        <span class="badge bg-warning text-dark font-Oswald">SIN VERIFICAR</span>
                                    @endif
                                </div>
                                <div class="p-4" style="background: var(--sbbl-blue-1);">
                                    <p class="small text-white-50 mb-3">
                                        Actual: <strong class="text-white">{{ Auth::user()->email }}</strong>
                                    </p>
                                    <form method="POST" action="{{ route('account.email.update') }}">
                                        @csrf
                                        @method('PUT')
                                        <div class="mb-3">
                                            <label for="account_email" class="shonen-label">Nuevo correo</label>
                                            <input type="email" id="account_email" name="email"
                                                   class="form-control shonen-input @if($errors->emailUpdate->has('email')) is-invalid @endif"
                                                   value="{{ old('email', Auth::user()->email) }}" required autocomplete="email">
                                            @if($errors->emailUpdate->has('email'))
                                                <span class="invalid-feedback d-block"><strong>{{ $errors->emailUpdate->first('email') }}</strong></span>
                                            @endif
                                        </div>
                                        <div class="mb-3">
                                            <label for="email_current_password" class="shonen-label">Contraseña actual</label>
                                            <input type="password" id="email_current_password" name="current_password"
                                                   class="form-control shonen-input @if($errors->emailUpdate->has('current_password')) is-invalid @endif"
                                                   required autocomplete="current-password">
                                            @if($errors->emailUpdate->has('current_password'))
                                                <span class="invalid-feedback d-block"><strong>{{ $errors->emailUpdate->first('current_password') }}</strong></span>
                                            @endif
                                        </div>
                                        <button type="submit" class="btn-shonen btn-shonen-info w-100"><span>ACTUALIZAR CORREO</span></button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        {{-- Contraseña --}}
                        <div class="col-md-6">
                            <div class="command-panel p-0 h-100">
                                <div class="panel-header" style="border-bottom-color: var(--shonen-red);">
                                    <span><i class="fas fa-key me-2 text-warning"></i> Contraseña</span>
                                </div>
                                <div class="p-4" style="background: var(--sbbl-blue-1);">
                                    <form method="POST" action="{{ route('account.password.update') }}">
                                        @csrf
                                        @method('PUT')
                                        <div class="mb-3">
                                            <label for="password_current" class="shonen-label">Contraseña actual</label>
                                            <input type="password" id="password_current" name="current_password"
                                                   class="form-control shonen-input @if($errors->passwordUpdate->has('current_password')) is-invalid @endif"
                                                   required autocomplete="current-password">
                                            @if($errors->passwordUpdate->has('current_password'))
                                                <span class="invalid-feedback d-block"><strong>{{ $errors->passwordUpdate->first('current_password') }}</strong></span>
                                            @endif
                                        </div>
                                        <div class="mb-3">
                                            <label for="new_password" class="shonen-label">Nueva contraseña (mín. 8)</label>
                                            <input type="password" id="new_password" name="password"
                                                   class="form-control shonen-input @if($errors->passwordUpdate->has('password')) is-invalid @endif"
                                                   required minlength="8" autocomplete="new-password">
                                            @if($errors->passwordUpdate->has('password'))
                                                <span class="invalid-feedback d-block"><strong>{{ $errors->passwordUpdate->first('password') }}</strong></span>
                                            @endif
                                        </div>
                                        <div class="mb-3">
                                            <label for="new_password_confirmation" class="shonen-label">Confirmar nueva contraseña</label>
                                            <input type="password" id="new_password_confirmation" name="password_confirmation"
                                                   class="form-control shonen-input" required minlength="8" autocomplete="new-password">
                                        </div>
                                        <button type="submit" class="btn-shonen btn-shonen-warning w-100"><span>ACTUALIZAR CONTRASEÑA</span></button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        {{-- COLUMNA DERECHA: PREVISUALIZACIÓN EN VIVO STICKY --}}
        <div class="col-lg-4">
            <div class="live-preview-sticky sbbl-themed-profile p-3" id="pvThemeStage" data-profile-theme="{{ $currentTheme ?? 'shonen' }}">
                <div class="command-panel {{ $auraMetaPreview['card_class'] ?? '' }}">
                    <div class="panel-header">
                        <span><i class="fas fa-eye me-2 text-info"></i> Vista Previa</span>
                        <span id="pvThemeBadge" class="badge bg-black border border-warning text-warning font-Oswald">{{ $profileThemes[$currentTheme ?? 'shonen']['label'] ?? 'Shonen Clásico' }}</span>
                    </div>
                    <div id="pvHero"
                         class="{{ $auraMetaPreview['hero_class'] ?? '' }}"
                         style="height: 110px; background-image: url('{{ $profile->fondo_url }}'); background-size: cover; background-position: center; border-bottom: 3px solid #000;">
                    </div>
                    <div class="p-4 pt-0 text-center">
                        <div class="live-preview-avatar-wrap {{ $auraMetaPreview['avatar_class'] ?? '' }}">
                            <img id="pvAvatar" src="{{ $profile->avatar_url }}" class="pv-base" alt="Avatar">
                            <img id="pvFrame" src="{{ $profile->marco_url ?? '' }}" class="pv-frame {{ $profile->marco_url ? '' : 'd-none' }}" alt="">
                        </div>
                        <div id="pvName" class="pilot-name font-Oswald fs-2 text-truncate mb-1">
                            {{ old('nombre', $profile->user->name) }}
                        </div>
                        <div id="pvSubtitle" class="small text-white-50 fst-italic mb-3">
                            {{ old('subtitulo', $profile->subtitulo) ? '"' . old('subtitulo', $profile->subtitulo) . '"' : 'Sin subtítulo' }}
                        </div>
                        <div class="d-flex gap-2 justify-content-center mb-3">
                            <span class="pub-tab-btn active py-1 px-2" style="font-size:0.75rem; pointer-events:none;"><span>COMBATE</span></span>
                            <span class="pub-tab-btn py-1 px-2" style="font-size:0.75rem; pointer-events:none;"><span>HISTORIAL</span></span>
                        </div>
                        <div id="pvAccentBar" style="height: 5px; background: {{ $profileThemes[$currentTheme ?? 'shonen']['accent'] ?? '#ffd700' }}; margin-bottom: 12px;"></div>
                        <div class="small text-white-50">
                            <i class="fas fa-info-circle me-1 text-info"></i> Cambia tu skin, nombre, lema o avatar para ver el estilo real al instante.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@section('scripts')
<script>
    function switchEditTab(tabKey, btn) {
        document.querySelectorAll('.edit-tab-pane').forEach(el => el.classList.add('d-none'));
        document.querySelectorAll('.edit-tab-btn').forEach(b => b.classList.remove('active'));
        const pane = document.getElementById('editTab-' + tabKey);
        if (pane) pane.classList.remove('d-none');
        if (btn) btn.classList.add('active');
        const saveBar = document.getElementById('profileSaveBar');
        if (saveBar) saveBar.classList.toggle('d-none', tabKey === 'security');
    }

    function toggleOptions(containerId, headerEl) {
        const container = document.getElementById(containerId);
        if (!container) return;
        const isOpen = container.classList.toggle('show');
        if (headerEl) headerEl.classList.toggle('open', isOpen);
    }

    document.addEventListener('DOMContentLoaded', function() {
        // 1. Provincias dinámicas
        const allProvinces = @json($provinces ?? []);
        const regionSelect = document.getElementById('region_id');
        const provinceSelect = document.getElementById('province_id');
        const currentProvinceId = "{{ old('province_id', $profile->province_id) }}";

        function updateProvinces() {
            const selectedRegionId = regionSelect.value;
            provinceSelect.innerHTML = '<option value="" disabled selected>- Selecciona una provincia -</option>';
            if (selectedRegionId) {
                allProvinces.filter(p => p.region_id == selectedRegionId).forEach(province => {
                    const option = document.createElement('option');
                    option.value = province.id;
                    option.textContent = province.name;
                    if (province.id == currentProvinceId) option.selected = true;
                    provinceSelect.appendChild(option);
                });
            } else {
                provinceSelect.innerHTML = '<option value="" disabled selected>- Selecciona una Comunidad primero -</option>';
            }
        }
        if (regionSelect) {
            regionSelect.addEventListener('change', updateProvinces);
            if (regionSelect.value) updateProvinces();
        }

        // 2. Previsualización en vivo
        const pvName = document.getElementById('pvName');
        const pvSubtitle = document.getElementById('pvSubtitle');
        const pvAvatar = document.getElementById('pvAvatar');
        const pvFrame = document.getElementById('pvFrame');
        const pvHero = document.getElementById('pvHero');
        const pvThemeBadge = document.getElementById('pvThemeBadge');
        const pvAccentBar = document.getElementById('pvAccentBar');
        const subCount = document.getElementById('subtituloCount');

        const nameInput = document.getElementById('nombre');
        if (nameInput && pvName) {
            nameInput.addEventListener('input', () => {
                pvName.textContent = nameInput.value.trim() || 'Blader';
            });
        }

        const subInput = document.getElementById('subtitulo');
        if (subInput && pvSubtitle) {
            const syncSub = () => {
                const v = subInput.value.trim();
                pvSubtitle.textContent = v ? `"${v}"` : 'Sin subtítulo';
                if (subCount) subCount.textContent = subInput.value.length;
            };
            subInput.addEventListener('input', syncSub);
            subInput.addEventListener('change', syncSub);
        }

        document.querySelectorAll('input[name="default_img"]').forEach(r => {
            r.addEventListener('change', () => {
                if (r.checked && r.dataset.previewSrc && pvAvatar) {
                    pvAvatar.src = r.dataset.previewSrc;
                }
            });
        });

        const fileInput = document.getElementById('imagen');
        if (fileInput && pvAvatar) {
            fileInput.addEventListener('change', () => {
                const file = fileInput.files && fileInput.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = e => { pvAvatar.src = e.target.result; };
                    reader.readAsDataURL(file);
                }
            });
        }

        document.querySelectorAll('input[name="marco"]').forEach(r => {
            r.addEventListener('change', () => {
                if (r.checked && r.dataset.frameSrc && pvFrame) {
                    pvFrame.src = r.dataset.frameSrc;
                    pvFrame.classList.remove('d-none');
                }
            });
        });

        document.querySelectorAll('input[name="fondo"]').forEach(r => {
            r.addEventListener('change', () => {
                if (r.checked && r.dataset.bgSrc && pvHero) {
                    pvHero.style.backgroundImage = `url('${r.dataset.bgSrc}')`;
                }
            });
        });

        document.querySelectorAll('input[name="profile_theme"]').forEach(r => {
            r.addEventListener('change', () => {
                if (r.checked) {
                    const stage = document.getElementById('pvThemeStage');
                    if (stage) stage.dataset.profileTheme = r.value;
                    if (pvThemeBadge) pvThemeBadge.textContent = r.dataset.label || r.value;
                    if (pvAccentBar && r.dataset.accent) pvAccentBar.style.background = r.dataset.accent;
                }
            });
        });
    });
</script>
@endsection
