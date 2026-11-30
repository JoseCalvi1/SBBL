@extends('layouts.app')

@section('title', 'Mi Arsenal — Colección Beyblade X')

@section('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
<style>
    .arsenal-title {
        font-family: 'Oswald', cursive;
        font-size: clamp(2rem, 4vw, 3rem);
        color: var(--sbbl-gold);
        text-shadow: 2px 2px 0 #000, 4px 4px 0 var(--shonen-red);
        letter-spacing: 2px;
        text-transform: uppercase;
    }

    .kpi-card {
        background: var(--sbbl-blue-1);
        border: 3px solid #000;
        box-shadow: 5px 5px 0 #000;
        padding: 14px 16px;
        height: 100%;
    }
    .kpi-val { font-family: 'Oswald', sans-serif; font-size: 2rem; line-height: 1.05; }
    .kpi-lbl { font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; color: #94a3b8; }

    /* Pestañas estilo SBBL */
    .arsenal-tabs { border-bottom: 4px solid #000; gap: 6px; }
    .arsenal-tabs .nav-link {
        background: #000;
        color: #cbd5e1;
        border: 2px solid #333;
        border-bottom: none;
        font-family: 'Oswald', sans-serif;
        font-size: 1.05rem;
        letter-spacing: 1px;
        border-radius: 0;
        padding: 9px 16px;
        transition: 0.15s;
    }
    .arsenal-tabs .nav-link:hover { color: #fff; border-color: var(--shonen-cyan); }
    .arsenal-tabs .nav-link.active {
        background: var(--sbbl-gold);
        color: #000;
        border-color: #000;
        font-weight: 700;
        box-shadow: 4px -3px 0 var(--shonen-red);
    }

    /* DataTables Dark Shonen */
    .dataTables_wrapper .dataTables_length,
    .dataTables_wrapper .dataTables_filter,
    .dataTables_wrapper .dataTables_info,
    .dataTables_wrapper .dataTables_paginate {
        color: #e2e8f0 !important;
        font-size: 0.85rem;
        font-weight: 600;
    }
    .dataTables_wrapper .dataTables_filter input,
    .dataTables_wrapper .dataTables_length select,
    .dataTables_wrapper .form-control,
    .dataTables_wrapper .form-select {
        background-color: #060913 !important;
        color: #f8fafc !important;
        border: 1px solid #475569 !important;
        border-radius: 0 !important;
    }
    .dataTables_wrapper .dataTables_paginate .page-link {
        background-color: #060913 !important;
        color: #e2e8f0 !important;
        border-color: #334155 !important;
    }
    .dataTables_wrapper .dataTables_paginate .page-item.active .page-link {
        background-color: var(--sbbl-gold) !important;
        color: #000 !important;
        border-color: var(--sbbl-gold) !important;
        font-weight: 700;
    }
    .dataTables_wrapper .dataTables_paginate .page-item.disabled .page-link {
        opacity: 0.45;
    }
    .table-arsenal {
        --bs-table-bg: #080f1e;
        --bs-table-color: #f8fafc;
        --bs-table-striped-bg: #0c162b;
        --bs-table-striped-color: #f8fafc;
        --bs-table-hover-bg: rgba(56, 189, 248, 0.12);
        --bs-table-hover-color: #ffffff;
        --bs-table-border-color: #1e293b;
        color: #f8fafc !important;
        border-color: #1e293b !important;
        background-color: #080f1e !important;
    }
    .table-arsenal thead th {
        background: #000 !important;
        color: var(--sbbl-gold) !important;
        font-family: 'Oswald', sans-serif;
        letter-spacing: 1px;
        border-bottom: 3px solid var(--shonen-cyan) !important;
    }
    .table-arsenal tbody tr {
        background-color: #080f1e !important;
        color: #f8fafc !important;
    }
    .table-arsenal tbody tr:nth-child(even) {
        background-color: #0c162b !important;
    }
    .table-arsenal tbody td {
        background-color: transparent !important;
        color: #f1f5f9 !important;
        border-color: #1e293b !important;
    }
    .table-arsenal tbody tr:hover {
        background-color: rgba(56, 189, 248, 0.14) !important;
    }

    /* Select2 Dark dentro del modal */
    .select2-container--default .select2-selection--single {
        background-color: #000 !important;
        border: 1px solid #475569 !important;
        height: 40px;
        display: flex;
        align-items: center;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: #fff !important;
        line-height: normal !important;
        padding-left: 12px;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height: 38px !important; }
    .select2-dropdown { background-color: #0b1120 !important; border: 2px solid var(--shonen-cyan) !important; z-index: 9999 !important; }
    .select2-search__field { background-color: #000 !important; color: #fff !important; border: 1px solid #475569 !important; }
    .select2-results__option { background-color: #0b1120 !important; color: #e2e8f0 !important; }
    .select2-results__option--highlighted { background-color: #0284c7 !important; color: #fff !important; }

    /* Color Swatch */
    .color-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #000;
        border: 1px solid #475569;
        padding: 3px 8px;
        font-size: 0.78rem;
        font-weight: 700;
    }
    .color-dot { width: 10px; height: 10px; border-radius: 50%; border: 1px solid #fff; display: inline-block; }

    /* Botones +/- cantidad inline */
    .qty-stepper { display: inline-flex; align-items: center; gap: 4px; background: #000; border: 1px solid #334155; padding: 2px 4px; }
    .qty-btn {
        width: 24px; height: 24px; border: none; background: #1e293b; color: #fff;
        font-weight: 900; line-height: 1; cursor: pointer; transition: 0.15s;
    }
    .qty-btn:hover { background: var(--shonen-cyan); color: #000; }

    /* Constructor / Generador */
    .slot-box {
        background: #060913;
        border: 2px solid #334155;
        padding: 16px 12px;
        min-height: 112px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        position: relative;
    }
    .slot-box.locked { border-color: var(--sbbl-gold); box-shadow: inset 0 0 12px rgba(255, 215, 0, 0.2); }
    .slot-lock-btn {
        position: absolute; top: 6px; right: 6px;
        background: #000; border: 1px solid #475569; color: #94a3b8;
        font-size: 0.72rem; padding: 2px 6px; cursor: pointer;
    }
    .slot-lock-btn.active { border-color: var(--sbbl-gold); color: var(--sbbl-gold); }
    .deck-slot-card {
        background: #060913;
        border: 2px solid #334155;
        padding: 14px;
        text-align: left;
    }
</style>
@endsection

@section('content')
@php
    $sections = [
        ['id' => 'tab-blade',  'title' => 'Blades',        'data' => $myBlades,       'type' => 'Blade',        'options' => $blades,        'partKey' => 'partBlade',       'nameField' => 'nombre_takara', 'metaKey' => 'blade'],
        ['id' => 'tab-over',   'title' => 'Over Blades',   'data' => $myOverBlades,   'type' => 'Over Blade',   'options' => $over_blades,   'partKey' => 'partOverBlade',   'nameField' => 'nombre',        'metaKey' => null],
        ['id' => 'tab-assist', 'title' => 'Assist Blades', 'data' => $myAssistBlades, 'type' => 'Assist Blade', 'options' => $assist_blades, 'partKey' => 'partAssistBlade', 'nameField' => 'nombre',        'metaKey' => null],
        ['id' => 'tab-ratchet','title' => 'Ratchets',      'data' => $myRatchets,     'type' => 'Ratchet',      'options' => $ratchets,      'partKey' => 'partRatchet',     'nameField' => 'nombre',        'metaKey' => 'ratchet'],
        ['id' => 'tab-bit',    'title' => 'Bits',          'data' => $myBits,         'type' => 'Bit',          'options' => $bits,          'partKey' => 'partBit',         'nameField' => 'nombre',        'metaKey' => 'bit'],
    ];

    $colorDotHex = function (?string $c): string {
        $v = mb_strtolower(trim((string) $c));
        if (str_contains($v, 'roj')) return '#ef4444';
        if (str_contains($v, 'azul') || str_contains($v, 'cian')) return '#38bdf8';
        if (str_contains($v, 'dorad') || str_contains($v, 'oro')) return '#ffd700';
        if (str_contains($v, 'verd')) return '#22c55e';
        if (str_contains($v, 'morad') || str_contains($v, 'viol')) return '#a855f7';
        if (str_contains($v, 'naranj')) return '#f97316';
        if (str_contains($v, 'rosa')) return '#ec4899';
        if (str_contains($v, 'blanc') || str_contains($v, 'clear')) return '#f8fafc';
        if (str_contains($v, 'plata') || str_contains($v, 'metal')) return '#cbd5e1';
        if (str_contains($v, 'negr')) return '#1e293b';
        return '#64748b';
    };
@endphp

<div class="container-fluid py-4 px-md-4">

    {{-- CABECERA + EXPORTACIÓN --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="arsenal-title mb-1"><i class="fas fa-boxes me-2 text-white" style="text-shadow:none;"></i>MI ARSENAL BEYBLADE X</h1>
            <p class="text-white-50 fw-bold small mb-0">Gestiona tu inventario real, pesos exactos, combos Meta disponibles y genera Decks 3on3 sin repetir piezas.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline-info btn-sm font-Oswald px-3" id="btnCopyDiscordList">
                <i class="fab fa-discord me-1"></i> COPIAR LISTA DISCORD
            </button>
            <button type="button" class="btn btn-outline-warning btn-sm font-Oswald px-3" id="btnExportArsenalCsv">
                <i class="fas fa-file-csv me-1"></i> EXPORTAR CSV
            </button>
            <button class="btn btn-danger btn-sm font-Oswald px-3 d-none" id="global-delete-btn">
                <i class="fas fa-trash-alt me-1"></i> BORRAR (<span id="selected-count">0</span>)
            </button>
        </div>
    </div>

    {{-- KPIS DEL ARSENAL --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="kpi-card">
                <div class="kpi-lbl">Piezas en Arsenal</div>
                <div class="kpi-val text-info" id="kpiUniqueParts">{{ $arsenalStats['unique_parts'] }}</div>
                <div class="small text-white-50 fw-bold">Unidades totales: <span id="kpiTotalUnits" class="text-white">{{ $arsenalStats['total_units'] }}</span></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="kpi-card">
                <div class="kpi-lbl">Completitud Catálogo</div>
                <div class="kpi-val text-warning">{{ $arsenalStats['catalog_coverage'] }}%</div>
                <div class="small text-white-50 fw-bold">{{ $arsenalStats['owned_catalog'] }} / {{ $arsenalStats['total_catalog'] }} piezas distintas</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="kpi-card">
                <div class="kpi-lbl">Peso Medio Blades</div>
                <div class="kpi-val text-white">{{ $arsenalStats['avg_blade_weight'] ? $arsenalStats['avg_blade_weight'] . 'g' : '—' }}</div>
                <div class="small text-white-50 fw-bold">
                    @if($arsenalStats['heaviest_blade'])
                        Top: {{ $arsenalStats['heaviest_blade']['name'] }} ({{ $arsenalStats['heaviest_blade']['weight'] }}g)
                    @else
                        Anota pesos para comparar
                    @endif
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="kpi-card">
                <div class="kpi-lbl">Combos Meta Listos</div>
                <div class="kpi-val text-success">{{ count($readyMetaCombos) }}</div>
                <div class="small text-white-50 fw-bold">+ {{ count($almostMetaCombos) }} a solo 1 pieza</div>
            </div>
        </div>
    </div>

    {{-- NAVEGACIÓN POR PESTAÑAS --}}
    <ul class="nav nav-tabs arsenal-tabs flex-nowrap overflow-auto" id="collectionTabs" role="tablist">
        @foreach($sections as $index => $section)
            <li class="nav-item" role="presentation">
                <button class="nav-link text-nowrap {{ $index === 0 ? 'active' : '' }}"
                        id="{{ $section['id'] }}-tab"
                        data-bs-toggle="tab"
                        data-bs-target="#{{ $section['id'] }}"
                        type="button"
                        role="tab">
                    {{ $section['title'] }}
                    <span class="badge bg-black border border-secondary ms-1 tab-count-badge" data-type-badge="{{ $section['type'] }}">{{ count($section['data']) }}</span>
                </button>
            </li>
        @endforeach
        <li class="nav-item" role="presentation">
            <button class="nav-link text-nowrap" id="tab-meta-ready-tab" data-bs-toggle="tab" data-bs-target="#tab-meta-ready" type="button" role="tab">
                <i class="fas fa-fire text-warning me-1"></i> Combos Meta
                <span class="badge bg-success ms-1">{{ count($readyMetaCombos) }}</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link text-nowrap" id="generator-tab" data-bs-toggle="tab" data-bs-target="#generator" type="button" role="tab">
                <i class="fas fa-random me-1"></i> Constructor 3on3
            </button>
        </li>
    </ul>

    {{-- CONTENIDO DE LAS PESTAÑAS --}}
    <div class="tab-content pt-4" id="collectionTabsContent">
        @foreach($sections as $index => $section)
            <div class="tab-pane fade {{ $index === 0 ? 'show active' : '' }}" id="{{ $section['id'] }}" role="tabpanel">
                <div class="command-panel p-0">
                    <div class="panel-header flex-wrap gap-2">
                        <span>{{ $section['title'] }} en tu Arsenal</span>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <div class="btn-group btn-group-sm" role="group">
                                <button type="button" class="btn btn-outline-light active quick-filter-btn" data-table="table-{{ $section['id'] }}" data-filter="all">Todas</button>
                                <button type="button" class="btn btn-outline-info quick-filter-btn" data-table="table-{{ $section['id'] }}" data-filter="weighted">Con peso</button>
                                <button type="button" class="btn btn-outline-warning quick-filter-btn" data-table="table-{{ $section['id'] }}" data-filter="duplicates">Duplicados (&gt;1)</button>
                            </div>
                            <button class="btn btn-warning btn-sm text-dark fw-bold font-Oswald open-modal"
                                    data-type="{{ $section['type'] }}"
                                    data-name-field="{{ $section['nameField'] }}"
                                    data-table-id="table-{{ $section['id'] }}"
                                    data-options='@json($section['options'])'>
                                <i class="fas fa-plus me-1"></i> AÑADIR {{ strtoupper($section['type']) }}
                            </button>
                        </div>
                    </div>

                    <div class="p-3 p-md-4" style="background: var(--sbbl-blue-1);">
                        <div class="table-responsive">
                            <table class="table table-dark table-hover align-middle table-arsenal datatable-init w-100" id="table-{{ $section['id'] }}">
                                <thead>
                                    <tr>
                                        <th class="text-center" style="width: 38px;">
                                            <input type="checkbox" class="form-check-input select-all-rows">
                                        </th>
                                        <th>Pieza</th>
                                        <th>Peso (g)</th>
                                        <th>Color</th>
                                        <th class="text-center">Cant.</th>
                                        <th>Notas</th>
                                        <th class="text-end">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($section['data'] as $item)
                                        @php
                                            $partName = $item->{$section['partKey']}->{$section['nameField']} ?? $item->{$section['partKey']}->nombre ?? 'N/A';
                                            $metaTag = ($section['metaKey'] && isset($metaPartsRank[$section['metaKey']][mb_strtolower(trim($partName))]))
                                                ? $metaPartsRank[$section['metaKey']][mb_strtolower(trim($partName))]
                                                : null;
                                            $qty = max(1, (int) ($item->quantity ?? 1));
                                        @endphp
                                        <tr id="row-{{ $item->id }}"
                                            data-weight="{{ $item->weight ?? '' }}"
                                            data-qty="{{ $qty }}">
                                            <td class="text-center">
                                                <input type="checkbox" class="form-check-input row-checkbox" value="{{ $item->id }}">
                                            </td>
                                            <td class="fw-bold text-white">
                                                <span class="text-info">{{ $partName }}</span>
                                                @if($metaTag)
                                                    <span class="badge ms-1 {{ $metaTag === 'META S' ? 'bg-warning text-dark' : 'bg-info text-dark' }}" style="font-size:0.65rem;">{{ $metaTag }}</span>
                                                @endif
                                            </td>
                                            <td class="font-Oswald fs-5">{{ $item->weight ? number_format((float)$item->weight, 2) . 'g' : '—' }}</td>
                                            <td>
                                                @if($item->color)
                                                    <span class="color-pill">
                                                        <span class="color-dot" style="background: {{ $colorDotHex($item->color) }};"></span>
                                                        {{ $item->color }}
                                                    </span>
                                                @else
                                                    <span class="text-secondary">—</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                <div class="qty-stepper">
                                                    <button type="button" class="qty-btn js-qty-step" data-id="{{ $item->id }}" data-delta="-1" title="Restar 1">-</button>
                                                    <span class="px-2 fw-bold js-qty-val">{{ $qty }}</span>
                                                    <button type="button" class="qty-btn js-qty-step" data-id="{{ $item->id }}" data-delta="1" title="Sumar 1">+</button>
                                                </div>
                                            </td>
                                            <td class="text-white-50 fst-italic small">{{ Str::limit($item->comment, 32) ?: '—' }}</td>
                                            <td class="text-end text-nowrap">
                                                <button class="btn btn-sm btn-outline-warning open-edit-modal me-1"
                                                    title="Editar"
                                                    data-id="{{ $item->id }}"
                                                    data-type="{{ $section['type'] }}"
                                                    data-part-id="{{ $item->part_id }}"
                                                    data-weight="{{ $item->weight }}"
                                                    data-color="{{ $item->color }}"
                                                    data-quantity="{{ $qty }}"
                                                    data-comment="{{ $item->comment }}"
                                                    data-name-field="{{ $section['nameField'] }}"
                                                    data-table-id="table-{{ $section['id'] }}">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-danger delete-item"
                                                        title="Eliminar"
                                                        data-id="{{ $item->id }}"
                                                        data-type="{{ $section['type'] }}">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach

        {{-- PESTAÑA: COMBOS META DISPONIBLES EN TU ARSENAL --}}
        <div class="tab-pane fade" id="tab-meta-ready" role="tabpanel">
            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="command-panel p-0 h-100">
                        <div class="panel-header">
                            <span><i class="fas fa-check-circle text-success me-2"></i> Listos para jugar (3/3 piezas)</span>
                        </div>
                        <div class="p-3" style="background: var(--sbbl-blue-1);">
                            @forelse($readyMetaCombos as $mc)
                                <div class="p-3 mb-2 bg-black border border-success d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div>
                                        <div class="font-Oswald fs-5 text-white">{{ $mc->blade }} {{ $mc->ratchet }} {{ $mc->bit }}</div>
                                        <small class="text-info fw-bold">{{ $mc->estilo_combate }} · {{ $mc->total_partidas }} combates</small>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-success fs-6 font-Oswald">{{ number_format((float)$mc->percentage_victories, 1) }}% WR</span>
                                        <div class="small text-warning fw-bold">Score {{ $mc->meta_score }}</div>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-4 text-white-50 fw-bold">
                                    Añade más Blades, Ratchets y Bits para detectar combos Top Meta completos.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="command-panel p-0 h-100">
                        <div class="panel-header">
                            <span><i class="fas fa-puzzle-piece text-warning me-2"></i> A solo 1 pieza de completar</span>
                        </div>
                        <div class="p-3" style="background: var(--sbbl-blue-1);">
                            @forelse($almostMetaCombos as $ac)
                                <div class="p-3 mb-2 bg-black border border-secondary d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div>
                                        <div class="font-Oswald fs-5 text-white">{{ $ac->blade }} {{ $ac->ratchet }} {{ $ac->bit }}</div>
                                        <small class="text-warning fw-bold">Te falta: <span class="text-danger">{{ $ac->missing_part }}</span></small>
                                    </div>
                                    <span class="badge bg-dark border border-warning text-warning font-Oswald">{{ number_format((float)$ac->percentage_victories, 1) }}% WR</span>
                                </div>
                            @empty
                                <div class="text-center py-4 text-white-50 fw-bold">
                                    No se detectaron combos Top Meta a 1 pieza de distancia.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- PESTAÑA: CONSTRUCTOR 3on3 Y GENERADOR CON CANDADOS --}}
        <div class="tab-pane fade" id="generator" role="tabpanel">
            <div class="command-panel p-0 mb-4">
                <div class="panel-header">
                    <span><i class="fas fa-dice me-2 text-info"></i> Ruleta de Combo Individual (con Candados)</span>
                </div>
                <div class="p-4 text-center" style="background: var(--sbbl-blue-1);">
                    <div class="row justify-content-center g-3 mb-4">
                        @foreach([
                            ['key' => 'blade',  'label' => 'BLADE *',        'color' => 'text-info'],
                            ['key' => 'over',   'label' => 'OVER BLADE',     'color' => 'text-light'],
                            ['key' => 'assist', 'label' => 'ASSIST BLADE',   'color' => 'text-secondary'],
                            ['key' => 'ratchet','label' => 'RATCHET *',      'color' => 'text-success'],
                            ['key' => 'bit',    'label' => 'BIT *',          'color' => 'text-warning'],
                        ] as $slot)
                            <div class="col-6 col-md-4 col-lg-2">
                                <div class="slot-box" id="box-{{ $slot['key'] }}">
                                    <button type="button" class="slot-lock-btn" data-lock="{{ $slot['key'] }}" title="Fijar pieza">
                                        <i class="fas fa-unlock"></i>
                                    </button>
                                    <span class="font-Oswald fs-4 {{ $slot['color'] }} slot-text" id="slot-{{ $slot['key'] }}">?</span>
                                    <div class="small text-white-50 fw-bold mt-2">{{ $slot['label'] }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="d-flex justify-content-center gap-2 flex-wrap">
                        <button class="btn-shonen btn-shonen-info" id="btn-spin">
                            <span><i class="fas fa-sync-alt me-2"></i> GENERAR COMBO</span>
                        </button>
                        <button class="btn-shonen btn-shonen-warning" id="btn-generate-deck3">
                            <span><i class="fas fa-layer-group me-2"></i> GENERAR DECK 3ON3 LEGAL</span>
                        </button>
                    </div>

                    <div id="combo-stats" class="mt-4 d-none">
                        <p class="text-white mb-2">Peso total estimado: <span id="total-weight" class="fw-bold text-info">0g</span></p>
                        <button class="btn btn-outline-light btn-sm font-Oswald" id="btn-copy-combo"><i class="far fa-copy me-1"></i> COPIAR COMBO</button>
                    </div>
                </div>
            </div>

            {{-- RESULTADO DECK 3on3 SIN REPETIR PIEZAS --}}
            <div id="deck3on3Container" class="command-panel p-0 d-none mb-4">
                <div class="panel-header flex-wrap gap-2">
                    <span><i class="fas fa-shield-alt me-2 text-warning"></i> Deck 3on3 Legal desde tu Arsenal</span>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-info btn-sm fw-bold font-Oswald" id="btnSaveDeckPreset">
                            <i class="fas fa-bookmark me-1"></i> GUARDAR PRESET
                        </button>
                        <button type="button" class="btn btn-warning btn-sm text-dark fw-bold font-Oswald" id="btnSendDeckToBeyLab">
                            <i class="fas fa-flask me-1"></i> ANALIZAR EN BEY-LAB
                        </button>
                    </div>
                </div>
                <div class="p-4" style="background: var(--sbbl-blue-1);">
                    <div class="row g-3" id="deck3on3Grid"></div>
                </div>
            </div>

            {{-- PRESETS DE DECKS 3on3 GUARDADOS EN EL NAVEGADOR --}}
            <div class="command-panel p-0">
                <div class="panel-header">
                    <span><i class="fas fa-bookmark me-2 text-info"></i> Mis Presets de Decks 3on3 Guardados</span>
                </div>
                <div class="p-4" style="background: var(--sbbl-blue-1);">
                    <div id="savedDeckPresetsList" class="row g-3"></div>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@section('scripts')
@include('database.partials.collection-modal')

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$(document).ready(function () {
    const csrfToken = '{{ csrf_token() }}';
    const catalogsByType = {
        'Blade':        { options: @json($blades),        nameField: 'nombre_takara', tableId: 'table-tab-blade' },
        'Over Blade':   { options: @json($over_blades),   nameField: 'nombre',        tableId: 'table-tab-over' },
        'Assist Blade': { options: @json($assist_blades), nameField: 'nombre',        tableId: 'table-tab-assist' },
        'Ratchet':      { options: @json($ratchets),      nameField: 'nombre',        tableId: 'table-tab-ratchet' },
        'Bit':          { options: @json($bits),          nameField: 'nombre',        tableId: 'table-tab-bit' },
    };

    const myDataByType = {
        blade:   @json($myBlades->values()),
        over:    @json($myOverBlades->values()),
        assist:  @json($myAssistBlades->values()),
        ratchet: @json($myRatchets->values()),
        bit:     @json($myBits->values()),
    };

    // 1. Persistencia de pestaña activa en localStorage
    const savedTab = localStorage.getItem('sbbl_arsenal_active_tab');
    if (savedTab) {
        const trigger = document.querySelector(`#collectionTabs button[data-bs-target="${savedTab}"]`);
        if (trigger) bootstrap.Tab.getOrCreateInstance(trigger).show();
    }
    document.querySelectorAll('#collectionTabs button[data-bs-toggle="tab"]').forEach(btn => {
        btn.addEventListener('shown.bs.tab', e => {
            localStorage.setItem('sbbl_arsenal_active_tab', e.target.getAttribute('data-bs-target'));
            $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
        });
    });

    // 2. DataTables + filtros rápidos por tabla
    const quickFilterState = {};
    $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
        const tableId = settings.nTable.id;
        const mode = quickFilterState[tableId] || 'all';
        if (mode === 'all') return true;
        const rowNode = settings.aoData[dataIndex].nTr;
        if (!rowNode) return true;
        if (mode === 'weighted') return parseFloat(rowNode.dataset.weight || 0) > 0;
        if (mode === 'duplicates') return parseInt(rowNode.dataset.qty || 1, 10) > 1;
        return true;
    });

    $('.datatable-init').DataTable({
        language: { url: "//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json" },
        responsive: true,
        pageLength: 15,
        columnDefs: [{ orderable: false, targets: [0, 6] }],
        order: [[1, 'asc']]
    });

    $(document).on('click', '.quick-filter-btn', function () {
        const tableId = $(this).data('table');
        const filter = $(this).data('filter');
        quickFilterState[tableId] = filter;
        $(this).siblings().removeClass('active');
        $(this).addClass('active');
        $(`#${tableId}`).DataTable().draw();
    });

    // 3. Select2 en modal
    $('.select2-search').select2({ dropdownParent: $('#modalPart'), width: '100%' });

    function loadSelectOptions(selectElement, options, nameField, selectedId = null) {
        selectElement.empty().append(new Option('Selecciona una pieza...', '', true, true));
        options.forEach(item => {
            const name = item[nameField] || item.nombre || item.nombre_takara || `ID: ${item.id}`;
            selectElement.append(new Option(name, item.id, false, false));
        });
        selectElement.val(selectedId || null).trigger('change');
    }

    // 4. Abrir Modal Crear / Editar
    $('.open-modal').on('click', function () {
        const type = $(this).data('type');
        const cfg = catalogsByType[type];
        $('#modalPartAlert').addClass('d-none').text('');
        $('#modalTitle').text('AÑADIR ' + type.toUpperCase());
        $('#partType').val(type);
        $('#editingItemId').val('');
        $('#weight, #color, #comment').val('');
        $('#quantity').val(1);
        $('#formMethod').val('POST');
        $('#partForm').attr('action', '{{ route('collection.store') }}');
        $('#btnSaveAndContinue').removeClass('d-none');
        loadSelectOptions($('#partSelect'), cfg.options, cfg.nameField);
        $('#modalPart').modal('show');
    });

    $(document).on('click', '.open-edit-modal', function () {
        const type = $(this).data('type');
        const id = $(this).data('id');
        const cfg = catalogsByType[type];
        $('#modalPartAlert').addClass('d-none').text('');
        $('#modalTitle').text('EDITAR ' + type.toUpperCase());
        $('#partType').val(type);
        $('#editingItemId').val(id);
        $('#weight').val($(this).data('weight'));
        $('#color').val($(this).data('color'));
        $('#quantity').val($(this).data('quantity'));
        $('#comment').val($(this).data('comment'));
        $('#formMethod').val('PUT');
        $('#partForm').attr('action', `/collection/${id}`);
        $('#btnSaveAndContinue').addClass('d-none');
        loadSelectOptions($('#partSelect'), cfg.options, cfg.nameField, $(this).data('part-id'));
        $('#modalPart').modal('show');
    });

    function buildRowArray(item, cfg) {
        const weightTxt = item.weight ? parseFloat(item.weight).toFixed(2) + 'g' : '—';
        const colorHtml = item.color
            ? `<span class="color-pill"><span class="color-dot" style="background:#38bdf8;"></span>${$('<div>').text(item.color).html()}</span>`
            : '<span class="text-secondary">—</span>';
        const commentTxt = item.comment ? $('<div>').text(item.comment.slice(0, 32)).html() : '—';
        const qty = parseInt(item.quantity || 1, 10);

        return [
            `<input type="checkbox" class="form-check-input row-checkbox" value="${item.id}">`,
            `<span class="text-info fw-bold">${$('<div>').text(item.name).html()}</span>`,
            `<span class="font-Oswald fs-5">${weightTxt}</span>`,
            colorHtml,
            `<div class="qty-stepper"><button type="button" class="qty-btn js-qty-step" data-id="${item.id}" data-delta="-1">-</button><span class="px-2 fw-bold js-qty-val">${qty}</span><button type="button" class="qty-btn js-qty-step" data-id="${item.id}" data-delta="1">+</button></div>`,
            `<span class="text-white-50 fst-italic small">${commentTxt}</span>`,
            `<button class="btn btn-sm btn-outline-warning open-edit-modal me-1" data-id="${item.id}" data-type="${item.type}" data-part-id="${item.part_id}" data-weight="${item.weight ?? ''}" data-color="${item.color ?? ''}" data-quantity="${qty}" data-comment="${item.comment ?? ''}" data-name-field="${cfg.nameField}" data-table-id="${cfg.tableId}"><i class="fas fa-edit"></i></button><button class="btn btn-sm btn-outline-danger delete-item" data-id="${item.id}" data-type="${item.type}"><i class="fas fa-trash"></i></button>`
        ];
    }

    function submitPartForm(keepOpen) {
        const form = $('#partForm');
        const partId = $('#partSelect').val();
        if (!partId) {
            $('#modalPartAlert').removeClass('d-none').text('Selecciona una pieza de la lista.');
            return;
        }
        $('#modalPartAlert').addClass('d-none');

        const type = $('#partType').val();
        const cfg = catalogsByType[type];
        const url = form.attr('action');
        const payload = {
            _token: csrfToken,
            _method: $('#formMethod').val(),
            type: type,
            part_id: partId,
            weight: $('#weight').val() || null,
            quantity: $('#quantity').val() || 1,
            color: $('#color').val() || null,
            comment: $('#comment').val() || null,
        };

        $.ajax({
            url: url,
            type: 'POST',
            headers: { 'Accept': 'application/json' },
            data: payload,
            success: function (resp) {
                if (!resp.success || !resp.item) return;
                const item = resp.item;
                const dt = $(`#${cfg.tableId}`).DataTable();
                const editingId = $('#editingItemId').val();

                if (editingId) {
                    const tr = $(`#row-${editingId}`);
                    dt.row(tr).data(buildRowArray(item, cfg)).draw(false);
                    tr.attr('data-weight', item.weight ?? '').attr('data-qty', item.quantity);
                } else {
                    const addedNode = dt.row.add(buildRowArray(item, cfg)).draw(false).node();
                    $(addedNode).attr('id', `row-${item.id}`).attr('data-weight', item.weight ?? '').attr('data-qty', item.quantity);
                    $(addedNode).find('td:first').addClass('text-center');
                    $(addedNode).find('td:eq(4)').addClass('text-center');
                    $(addedNode).find('td:last').addClass('text-end text-nowrap');

                    const badge = $(`.tab-count-badge[data-type-badge="${type}"]`);
                    badge.text((parseInt(badge.text(), 10) || 0) + 1);
                    $('#kpiUniqueParts').text((parseInt($('#kpiUniqueParts').text(), 10) || 0) + 1);
                    $('#kpiTotalUnits').text((parseInt($('#kpiTotalUnits').text(), 10) || 0) + parseInt(item.quantity, 10));
                }

                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: resp.message, showConfirmButton: false, timer: 2000, background: '#0b1120', color: '#fff' });

                if (keepOpen && !editingId) {
                    $('#partSelect').val(null).trigger('change').select2('open');
                    $('#weight, #color, #comment').val('');
                    $('#quantity').val(1);
                } else {
                    $('#modalPart').modal('hide');
                }
            },
            error: function (xhr) {
                const msg = xhr.responseJSON?.message || 'No se pudo guardar la pieza.';
                $('#modalPartAlert').removeClass('d-none').text(msg);
            }
        });
    }

    $('#partForm').on('submit', function (e) {
        e.preventDefault();
        submitPartForm(false);
    });
    $('#btnSaveAndContinue').on('click', function () {
        submitPartForm(true);
    });

    // 5. Ajuste rápido de cantidad (+/-)
    $(document).on('click', '.js-qty-step', function () {
        const btn = $(this);
        const id = btn.data('id');
        const delta = parseInt(btn.data('delta'), 10);
        const valEl = btn.siblings('.js-qty-val');
        const currentQty = parseInt(valEl.text(), 10) || 1;
        if (currentQty + delta < 1) return;

        btn.prop('disabled', true);
        $.ajax({
            url: `/collection/${id}/quantity`,
            type: 'POST',
            headers: { 'Accept': 'application/json' },
            data: { _method: 'PATCH', _token: csrfToken, delta: delta },
            success: function (resp) {
                if (resp.success) {
                    valEl.text(resp.quantity);
                    btn.closest('tr').attr('data-qty', resp.quantity);
                    const totalEl = $('#kpiTotalUnits');
                    totalEl.text(Math.max(0, (parseInt(totalEl.text(), 10) || 0) + (resp.quantity - currentQty)));
                }
            },
            complete: function () { btn.prop('disabled', false); }
        });
    });

    // 6. Borrado individual y masivo sin recargar página
    $(document).on('change', '.select-all-rows', function () {
        const tableId = $(this).closest('table').attr('id');
        $(`#${tableId} .row-checkbox`).prop('checked', $(this).is(':checked'));
        toggleGlobalActions();
    });
    $(document).on('change', '.row-checkbox', toggleGlobalActions);

    function toggleGlobalActions() {
        const totalSelected = $('.row-checkbox:checked').length;
        $('#selected-count').text(totalSelected);
        $('#global-delete-btn').toggleClass('d-none', totalSelected === 0);
    }

    $(document).on('click', '.delete-item', function () {
        const id = $(this).data('id');
        const type = $(this).data('type');
        const row = $(this).closest('tr');
        Swal.fire({
            title: '¿Eliminar pieza?', icon: 'warning', showCancelButton: true,
            confirmButtonColor: '#d33', confirmButtonText: 'Sí, borrar', cancelButtonText: 'Cancelar',
            background: '#0b1120', color: '#fff'
        }).then(r => {
            if (!r.isConfirmed) return;
            $.ajax({
                url: '/collection/' + id,
                type: 'POST',
                headers: { 'Accept': 'application/json' },
                data: { _method: 'DELETE', _token: csrfToken },
                success: function () {
                    row.closest('table').DataTable().row(row).remove().draw(false);
                    const badge = $(`.tab-count-badge[data-type-badge="${type}"]`);
                    badge.text(Math.max(0, (parseInt(badge.text(), 10) || 1) - 1));
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Pieza eliminada', showConfirmButton: false, timer: 2000, background: '#0b1120', color: '#fff' });
                }
            });
        });
    });

    $('#global-delete-btn').click(function () {
        const checked = $('.row-checkbox:checked');
        const selectedIds = checked.map((_, el) => $(el).val()).get();
        Swal.fire({
            title: `¿Borrar ${selectedIds.length} piezas?`, icon: 'warning', showCancelButton: true,
            confirmButtonColor: '#d33', confirmButtonText: 'Sí, borrar', cancelButtonText: 'Cancelar',
            background: '#0b1120', color: '#fff'
        }).then(r => {
            if (!r.isConfirmed) return;
            $.ajax({
                url: '{{ route("collection.bulk_destroy") }}',
                type: 'POST',
                data: { ids: selectedIds, _token: csrfToken },
                success: function () {
                    checked.each((_, el) => {
                        const row = $(el).closest('tr');
                        row.closest('table').DataTable().row(row).remove().draw(false);
                    });
                    toggleGlobalActions();
                }
            });
        });
    });

    // 7. Exportación rápida Discord / CSV
    function getPartLabel(item, key) {
        if (key === 'blade') return item.part_blade?.nombre_takara || 'N/A';
        if (key === 'over') return item.part_over_blade?.nombre || 'N/A';
        if (key === 'assist') return item.part_assist_blade?.nombre || 'N/A';
        if (key === 'ratchet') return item.part_ratchet?.nombre || 'N/A';
        if (key === 'bit') return item.part_bit?.nombre || 'N/A';
        return 'N/A';
    }

    $('#btnCopyDiscordList').click(function () {
        const sectionsMap = [
            { label: 'BLADES', key: 'blade' },
            { label: 'OVER BLADES', key: 'over' },
            { label: 'ASSIST BLADES', key: 'assist' },
            { label: 'RATCHETS', key: 'ratchet' },
            { label: 'BITS', key: 'bit' },
        ];
        let lines = ['**📦 MI ARSENAL SBBL**'];
        sectionsMap.forEach(s => {
            const items = myDataByType[s.key] || [];
            if (!items.length) return;
            lines.push(`\n__${s.label} (${items.length})__`);
            items.forEach(it => {
                const w = it.weight ? ` (${it.weight}g)` : '';
                const q = (it.quantity || 1) > 1 ? ` x${it.quantity}` : '';
                lines.push(`• ${getPartLabel(it, s.key)}${w}${q}`);
            });
        });
        navigator.clipboard?.writeText(lines.join('\n')).then(() => {
            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Lista copiada para Discord', showConfirmButton: false, timer: 2000, background: '#0b1120', color: '#fff' });
        });
    });

    $('#btnExportArsenalCsv').click(function () {
        const rows = [['Tipo', 'Pieza', 'Peso (g)', 'Color', 'Cantidad', 'Notas']];
        [['Blade', 'blade'], ['Over Blade', 'over'], ['Assist Blade', 'assist'], ['Ratchet', 'ratchet'], ['Bit', 'bit']].forEach(([tName, k]) => {
            (myDataByType[k] || []).forEach(it => {
                rows.push([tName, getPartLabel(it, k), it.weight || '', it.color || '', it.quantity || 1, (it.comment || '').replace(/;/g, ',')]);
            });
        });
        const csv = '\uFEFF' + rows.map(r => r.join(';')).join('\n');
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'sbbl-mi-arsenal.csv';
        a.click();
    });

    // 8. Generador con candados + Constructor 3on3 Legal (sin repetir piezas salvo quantity > 1)
    const locks = { blade: false, over: false, assist: false, ratchet: false, bit: false };
    const currentSlots = { blade: null, over: null, assist: null, ratchet: null, bit: null };

    $(document).on('click', '.slot-lock-btn', function () {
        const key = $(this).data('lock');
        locks[key] = !locks[key];
        $(this).toggleClass('active', locks[key]);
        $(this).find('i').toggleClass('fa-lock', locks[key]).toggleClass('fa-unlock', !locks[key]);
        $(`#box-${key}`).toggleClass('locked', locks[key]);
    });

    const pickRandom = arr => arr.length ? arr[Math.floor(Math.random() * arr.length)] : null;

    $('#btn-spin').click(function () {
        if (!myDataByType.blade.length || !myDataByType.ratchet.length || !myDataByType.bit.length) {
            Swal.fire('Faltan piezas', 'Necesitas al menos 1 Blade, 1 Ratchet y 1 Bit en tu Arsenal.', 'warning');
            return;
        }
        ['blade', 'over', 'assist', 'ratchet', 'bit'].forEach(k => {
            if (!locks[k] || !currentSlots[k]) {
                currentSlots[k] = pickRandom(myDataByType[k]);
            }
            const label = currentSlots[k] ? getPartLabel(currentSlots[k], k) : '—';
            $(`#slot-${k}`).text(label);
        });

        const totalW = ['blade', 'over', 'assist', 'ratchet', 'bit'].reduce((sum, k) => sum + (parseFloat(currentSlots[k]?.weight || 0) || 0), 0);
        $('#total-weight').text(totalW > 0 ? totalW.toFixed(2) + 'g' : 'Sin pesos anotados');
        $('#combo-stats').removeClass('d-none');

        const comboTxt = [
            getPartLabel(currentSlots.blade, 'blade'),
            currentSlots.ratchet ? getPartLabel(currentSlots.ratchet, 'ratchet') : '',
            currentSlots.bit ? getPartLabel(currentSlots.bit, 'bit') : '',
        ].filter(Boolean).join(' ');

        $('#btn-copy-combo').off('click').on('click', function () {
            navigator.clipboard?.writeText(`Combo SBBL: ${comboTxt} (${totalW > 0 ? totalW.toFixed(2) + 'g' : 'sin peso'})`);
        });
    });

    function expandPoolByQuantity(items, key) {
        const pool = [];
        items.forEach(it => {
            const q = Math.max(1, parseInt(it.quantity || 1, 10));
            const name = getPartLabel(it, key);
            for (let i = 0; i < q; i++) {
                pool.push({ name: name, weight: parseFloat(it.weight || 0) || 0 });
            }
        });
        return pool.sort(() => Math.random() - 0.5);
    }

    function takeUniqueThree(pool) {
        const chosen = [];
        const usedNames = new Set();
        for (const entry of pool) {
            if (usedNames.has(entry.name)) continue;
            usedNames.add(entry.name);
            chosen.push(entry);
            if (chosen.length === 3) break;
        }
        return chosen;
    }

    let lastGeneratedDeck3 = [];

    function renderDeck3on3(deck) {
        lastGeneratedDeck3 = deck;
        const grid = $('#deck3on3Grid').empty();
        deck.forEach((c, i) => {
            let weightBadge = '<span class="badge bg-secondary mt-1">Sin peso anotado</span>';
            if (c.weight > 0 && c.weight < 34) {
                weightBadge = `<span class="badge bg-danger mt-1"><i class="fas fa-exclamation-triangle me-1"></i>Ligero (${c.weight}g &lt; 34g)</span>`;
            } else if (c.weight >= 34 && c.weight < 36) {
                weightBadge = `<span class="badge bg-info text-dark mt-1">Peso estándar (${c.weight}g)</span>`;
            } else if (c.weight >= 36) {
                weightBadge = `<span class="badge bg-success mt-1"><i class="fas fa-check me-1"></i>Peso sólido (${c.weight}g)</span>`;
            }

            grid.append(`
                <div class="col-md-4">
                    <div class="deck-slot-card h-100">
                        <div class="small text-info fw-bold mb-1">SLOT 0${i + 1}</div>
                        <div class="font-Oswald fs-4 text-white">${c.blade} ${c.ratchet} ${c.bit}</div>
                        <div class="mt-2">${weightBadge}</div>
                    </div>
                </div>
            `);
        });
        $('#deck3on3Container').removeClass('d-none');
    }

    $('#btn-generate-deck3').click(function () {
        const bChosen = takeUniqueThree(expandPoolByQuantity(myDataByType.blade, 'blade'));
        const rChosen = takeUniqueThree(expandPoolByQuantity(myDataByType.ratchet, 'ratchet'));
        const bitChosen = takeUniqueThree(expandPoolByQuantity(myDataByType.bit, 'bit'));

        if (bChosen.length < 3 || rChosen.length < 3 || bitChosen.length < 3) {
            Swal.fire('Arsenal insuficiente para 3on3', 'Necesitas al menos 3 Blades, 3 Ratchets y 3 Bits distintos (respetando la regla de no repetir piezas).', 'warning');
            return;
        }

        const deck = [0, 1, 2].map(idx => ({
            blade: bChosen[idx].name,
            over_blade: '',
            assist_blade: '',
            ratchet: rChosen[idx].name,
            bit: bitChosen[idx].name,
            weight: +(bChosen[idx].weight + rChosen[idx].weight + bitChosen[idx].weight).toFixed(2)
        }));
        renderDeck3on3(deck);
    });

    function loadSavedPresets() {
        try { return JSON.parse(localStorage.getItem('sbbl_arsenal_deck_presets') || '[]'); }
        catch (e) { return []; }
    }

    function renderSavedPresets() {
        const list = loadSavedPresets();
        const cont = $('#savedDeckPresetsList').empty();
        if (!list.length) {
            cont.html('<div class="col-12 text-center text-white-50 small fw-bold py-2">Aún no has guardado ningún Preset 3on3. Genera un Deck arriba y pulsa "Guardar Preset".</div>');
            return;
        }
        list.forEach((p, idx) => {
            const combosHtml = (p.deck || []).map(c => `<div class="small text-white">⚡ ${c.blade} ${c.ratchet} ${c.bit}</div>`).join('');
            cont.append(`
                <div class="col-md-4">
                    <div class="p-3 bg-black border border-secondary h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="font-Oswald fs-5 text-warning mb-2">${$('<div>').text(p.name).html()}</div>
                            ${combosHtml}
                        </div>
                        <div class="d-flex gap-2 mt-3">
                            <button type="button" class="btn btn-sm btn-outline-warning flex-fill font-Oswald js-load-preset" data-idx="${idx}">CARGAR</button>
                            <button type="button" class="btn btn-sm btn-outline-danger font-Oswald js-del-preset" data-idx="${idx}"><i class="fas fa-trash"></i></button>
                        </div>
                    </div>
                </div>
            `);
        });
    }

    $('#btnSaveDeckPreset').click(function () {
        if (lastGeneratedDeck3.length !== 3) return;
        Swal.fire({
            title: 'Nombre del Preset 3on3',
            input: 'text',
            inputPlaceholder: 'Ej: Deck Torneo Sábado',
            showCancelButton: true,
            confirmButtonText: 'Guardar',
            cancelButtonText: 'Cancelar',
            background: '#0b1120', color: '#fff'
        }).then(r => {
            if (!r.isConfirmed || !r.value?.trim()) return;
            const list = loadSavedPresets();
            list.unshift({ name: r.value.trim().slice(0, 40), deck: lastGeneratedDeck3 });
            localStorage.setItem('sbbl_arsenal_deck_presets', JSON.stringify(list.slice(0, 8)));
            renderSavedPresets();
            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Preset guardado', showConfirmButton: false, timer: 1800, background: '#0b1120', color: '#fff' });
        });
    });

    $(document).on('click', '.js-load-preset', function () {
        const list = loadSavedPresets();
        const preset = list[$(this).data('idx')];
        if (preset && preset.deck) renderDeck3on3(preset.deck);
    });

    $(document).on('click', '.js-del-preset', function () {
        const list = loadSavedPresets();
        list.splice($(this).data('idx'), 1);
        localStorage.setItem('sbbl_arsenal_deck_presets', JSON.stringify(list));
        renderSavedPresets();
    });

    renderSavedPresets();

    $('#btnSendDeckToBeyLab').click(function () {
        if (lastGeneratedDeck3.length !== 3) return;
        localStorage.setItem('sbbl_prefill_lab_deck', JSON.stringify(lastGeneratedDeck3));
        window.location.href = '{{ route("inicio.stats") }}?tab=lab';
    });
});
</script>
@endsection
