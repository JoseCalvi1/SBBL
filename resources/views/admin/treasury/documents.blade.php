@extends('layouts.app')

@section('title', 'Documentos Legales y Contables - Tesorería SBBL')

@section('styles')
<style>
    .doc-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 20px;
    }
    .doc-tab-btn {
        background: #000;
        color: #cbd5e1;
        border: 2px solid #334155;
        padding: 8px 16px;
        font-family: 'Oswald', sans-serif;
        font-size: 0.98rem;
        letter-spacing: 0.8px;
        text-transform: uppercase;
        cursor: pointer;
        transition: 0.16s;
    }
    .doc-tab-btn:hover { border-color: var(--sbbl-gold); color: #fff; }
    .doc-tab-btn.active {
        background: var(--sbbl-gold);
        color: #000;
        border-color: #000;
        font-weight: 700;
        box-shadow: 3px 3px 0 var(--shonen-red);
    }

    .doc-input {
        background: #060b16 !important;
        color: #fff !important;
        border: 1px solid #334155 !important;
        border-radius: 0 !important;
        font-size: 0.9rem;
    }
    .doc-input:focus {
        border-color: var(--sbbl-gold) !important;
        box-shadow: none !important;
    }

    /* Hoja A4 formal de previsualización e impresión */
    .a4-sheet {
        background: #ffffff;
        color: #111827;
        padding: 36px 40px;
        border: 3px solid #000;
        box-shadow: 8px 8px 0 #000;
        font-family: 'Segoe UI', Arial, sans-serif;
        font-size: 13px;
        line-height: 1.5;
        min-height: 760px;
    }
    .a4-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        border-bottom: 3px solid #111827;
        padding-bottom: 14px;
        margin-bottom: 20px;
        gap: 16px;
    }
    .a4-brand {
        font-size: 20px;
        font-weight: 900;
        letter-spacing: 1px;
        color: #0f172a;
        text-transform: uppercase;
    }
    .a4-doc-type {
        text-align: right;
    }
    .a4-doc-type h2 {
        font-size: 18px;
        font-weight: 900;
        margin: 0 0 4px 0;
        color: #0f172a;
        text-transform: uppercase;
    }
    .a4-box {
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        padding: 12px 14px;
        margin-bottom: 16px;
    }
    .a4-box-title {
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.8px;
        color: #475569;
        margin-bottom: 6px;
    }
    .a4-table {
        width: 100%;
        border-collapse: collapse;
        margin: 14px 0 18px 0;
    }
    .a4-table th {
        background: #0f172a;
        color: #fff;
        font-size: 11px;
        text-transform: uppercase;
        padding: 8px 10px;
        text-align: left;
    }
    .a4-table td {
        border-bottom: 1px solid #cbd5e1;
        padding: 8px 10px;
        color: #111827;
    }
    .a4-totals {
        width: 260px;
        margin-left: auto;
        border-top: 2px solid #0f172a;
        padding-top: 8px;
    }
    .a4-totals-row {
        display: flex;
        justify-content: space-between;
        padding: 3px 0;
    }
    .a4-totals-grand {
        font-size: 16px;
        font-weight: 900;
        border-top: 2px solid #0f172a;
        margin-top: 4px;
        padding-top: 6px;
    }
    .a4-legal {
        font-size: 11px;
        color: #334155;
        background: #f1f5f9;
        border-left: 3px solid #0f172a;
        padding: 10px 12px;
        margin-top: 18px;
    }
    .a4-signatures {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 28px;
        margin-top: 38px;
        page-break-inside: avoid;
    }
    .a4-sign-box {
        border-top: 1px solid #111827;
        padding-top: 8px;
        font-size: 11.5px;
        color: #334155;
        min-height: 70px;
    }

    /* ESTILOS DE IMPRESIÓN LIMPIA A4 */
    @media print {
        body * { visibility: hidden !important; }
        #printableDoc, #printableDoc * { visibility: visible !important; }
        #printableDoc {
            position: fixed !important;
            left: 0 !important;
            top: 0 !important;
            width: 100% !important;
            min-height: auto !important;
            border: none !important;
            box-shadow: none !important;
            padding: 12mm 14mm !important;
            margin: 0 !important;
            background: #fff !important;
        }
        .no-print { display: none !important; }
        @page { size: A4; margin: 0; }
    }
</style>
@endsection

@section('content')
<div class="container-fluid py-4 px-lg-4 mb-5">

    {{-- CABECERA ADMIN --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 no-print">
        <div>
            <a href="{{ route('admin.treasury.index') }}" class="btn btn-sm btn-outline-light rounded-0 font-Oswald mb-2">
                <i class="fas fa-arrow-left me-1"></i> VOLVER A TESORERÍA
            </a>
            <h2 class="font-Oswald text-warning m-0" style="font-size: 2.3rem; text-shadow: 2px 2px 0 #000;">
                <i class="fas fa-file-signature me-2 text-white"></i> CENTRO DE DOCUMENTOS LEGALES Y CONTABLES
            </h2>
            <p class="small text-white-50 fw-bold mb-0">
                Rellena el formulario, revisa la hoja A4 en tiempo real e imprime o guarda en PDF listo para enviar y firmar.
            </p>
        </div>
        <button type="button" class="btn-shonen btn-shonen-warning" onclick="window.print()">
            <span><i class="fas fa-print me-2"></i> IMPRIMIR / GUARDAR PDF</span>
        </button>
    </div>

    {{-- DATOS DE LA ASOCIACIÓN (PERSISTIDOS EN LOCALSTORAGE) --}}
    <div class="command-panel p-0 mb-4 no-print">
        <div class="panel-header" style="cursor:pointer;" onclick="document.getElementById('orgConfigBody').classList.toggle('d-none')">
            <span><i class="fas fa-landmark me-2 text-info"></i> Datos Fiscales de la Asociación SBBL (se guardan en tu navegador)</span>
            <span class="small text-warning font-Oswald"><i class="fas fa-chevron-down me-1"></i> EDITAR / OCULTAR</span>
        </div>
        <div id="orgConfigBody" class="p-3 d-none" style="background: var(--sbbl-blue-1);">
            <div class="row g-2">
                <div class="col-md-4">
                    <label class="small text-white-50 fw-bold">Denominación Oficial</label>
                    <input type="text" id="org_name" class="form-control form-control-sm doc-input js-org" value="Asociación Spanish BeyBattle League (SBBL)">
                </div>
                <div class="col-md-2">
                    <label class="small text-white-50 fw-bold">NIF / CIF</label>
                    <input type="text" id="org_nif" class="form-control form-control-sm doc-input js-org" placeholder="G-00000000">
                </div>
                <div class="col-md-3">
                    <label class="small text-white-50 fw-bold">Correo Oficial</label>
                    <input type="email" id="org_email" class="form-control form-control-sm doc-input js-org" value="contacto@sbbl.es">
                </div>
                <div class="col-md-3">
                    <label class="small text-white-50 fw-bold">Nº Registro Asociaciones</label>
                    <input type="text" id="org_reg" class="form-control form-control-sm doc-input js-org" placeholder="Ej: Reg. Nacional Sec. 1ª Nº ...">
                </div>
                <div class="col-md-5">
                    <label class="small text-white-50 fw-bold">Domicilio Social</label>
                    <input type="text" id="org_address" class="form-control form-control-sm doc-input js-org" placeholder="Calle, CP, Ciudad, Provincia">
                </div>
                <div class="col-md-4">
                    <label class="small text-white-50 fw-bold">IBAN de la Asociación</label>
                    <input type="text" id="org_iban" class="form-control form-control-sm doc-input js-org" placeholder="ES00 0000 0000 00 0000000000">
                </div>
                <div class="col-md-3">
                    <label class="small text-white-50 fw-bold">Tesorero / Presidente (Firma)</label>
                    <input type="text" id="org_signer" class="form-control form-control-sm doc-input js-org" value="Tesorería / Junta Directiva SBBL">
                </div>
            </div>
        </div>
    </div>

    {{-- SELECTOR DE TIPO DE DOCUMENTO --}}
    <div class="doc-tabs no-print" role="tablist">
        <button type="button" class="doc-tab-btn active" onclick="selectDocType('invoice', this)"><i class="fas fa-file-invoice-dollar me-1"></i> Factura / Recibo</button>
        <button type="button" class="doc-tab-btn" onclick="selectDocType('dietas', this)"><i class="fas fa-receipt me-1"></i> Dietas y Gastos</button>
        <button type="button" class="doc-tab-btn" onclick="selectDocType('aportacion', this)"><i class="fas fa-hand-holding-heart me-1"></i> Recibo Aportación / Patrocinio</button>
        <button type="button" class="doc-tab-btn" onclick="selectDocType('premio', this)"><i class="fas fa-trophy me-1"></i> Entrega Premio / Reembolso</button>
        <button type="button" class="doc-tab-btn" onclick="selectDocType('menor', this)"><i class="fas fa-child me-1"></i> Autorización Menores / Imagen</button>
    </div>

    <div class="row g-4">
        {{-- COLUMNA IZQUIERDA: FORMULARIO --}}
        <div class="col-lg-5 no-print">
            <div class="command-panel p-0">
                <div class="panel-header">
                    <span id="formPanelTitle"><i class="fas fa-edit me-2 text-warning"></i> Datos del Documento</span>
                </div>
                <div class="p-3" style="background: var(--sbbl-blue-1);">

                    {{-- CAMPOS COMUNES --}}
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="small text-white-50 fw-bold">Nº Documento / Ref.</label>
                            <input type="text" id="f_ref" class="form-control form-control-sm doc-input js-doc" value="SBBL-{{ date('Y') }}-001">
                        </div>
                        <div class="col-6">
                            <label class="small text-white-50 fw-bold">Fecha</label>
                            <input type="date" id="f_date" class="form-control form-control-sm doc-input js-doc" value="{{ date('Y-m-d') }}">
                        </div>
                        <div class="col-12">
                            <label class="small text-white-50 fw-bold" id="lblPersonName">Nombre completo / Razón Social</label>
                            <input type="text" id="f_name" class="form-control form-control-sm doc-input js-doc" placeholder="Nombre y apellidos o empresa">
                        </div>
                        <div class="col-6">
                            <label class="small text-white-50 fw-bold">DNI / NIE / CIF</label>
                            <input type="text" id="f_nif" class="form-control form-control-sm doc-input js-doc" placeholder="12345678A">
                        </div>
                        <div class="col-6">
                            <label class="small text-white-50 fw-bold">Correo electrónico</label>
                            <input type="email" id="f_email" class="form-control form-control-sm doc-input js-doc" placeholder="correo@ejemplo.com">
                        </div>
                        <div class="col-12">
                            <label class="small text-white-50 fw-bold">Domicilio / Localidad</label>
                            <input type="text" id="f_address" class="form-control form-control-sm doc-input js-doc" placeholder="Dirección completa o ciudad">
                        </div>
                    </div>

                    {{-- CAMPOS EXTRA: FACTURA --}}
                    <div id="sec-invoice" class="doc-section">
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="small text-white-50 fw-bold">Régimen IVA</label>
                                <select id="f_iva" class="form-select form-select-sm doc-input js-doc">
                                    <option value="0">Exento IVA (Art. 20 LIVA)</option>
                                    <option value="21">IVA 21%</option>
                                    <option value="10">IVA 10%</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="small text-white-50 fw-bold">Forma de pago</label>
                                <select id="f_paymethod" class="form-select form-select-sm doc-input js-doc">
                                    <option value="Transferencia bancaria">Transferencia bancaria</option>
                                    <option value="PayPal Business">PayPal Business</option>
                                    <option value="Efectivo">Efectivo</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- CAMPOS EXTRA: DIETAS --}}
                    <div id="sec-dietas" class="doc-section d-none">
                        <div class="row g-2 mb-2">
                            <div class="col-12">
                                <label class="small text-white-50 fw-bold">Evento / Motivo del desplazamiento</label>
                                <input type="text" id="f_dieta_event" class="form-control form-control-sm doc-input js-doc" placeholder="Ej: Torneo Clasificatorio Nacional Madrid">
                            </div>
                            <div class="col-12">
                                <label class="small text-white-50 fw-bold">IBAN del perceptor (para reembolso)</label>
                                <input type="text" id="f_dieta_iban" class="form-control form-control-sm doc-input js-doc" placeholder="ES00 0000 0000 00 0000000000">
                            </div>
                        </div>
                    </div>

                    {{-- CAMPOS EXTRA: APORTACIÓN / PATROCINIO --}}
                    <div id="sec-aportacion" class="doc-section d-none">
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="small text-white-50 fw-bold">Modalidad</label>
                                <select id="f_aport_type" class="form-select form-select-sm doc-input js-doc">
                                    <option value="Aportación voluntaria de apoyo (Mecenas)">Aportación Mecenas</option>
                                    <option value="Colaboración / Patrocinio de evento">Patrocinio de Evento</option>
                                    <option value="Donación puntual de material / fondos">Donación puntual</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="small text-white-50 fw-bold">Importe (€)</label>
                                <input type="number" step="0.01" id="f_aport_amount" class="form-control form-control-sm doc-input js-doc" value="50.00">
                            </div>
                            <div class="col-12">
                                <label class="small text-white-50 fw-bold">Concepto detallado</label>
                                <input type="text" id="f_aport_concept" class="form-control form-control-sm doc-input js-doc" value="Aportación voluntaria para el mantenimiento técnico y organización de actividades de la SBBL">
                            </div>
                        </div>
                    </div>

                    {{-- CAMPOS EXTRA: PREMIO / REEMBOLSO --}}
                    <div id="sec-premio" class="doc-section d-none">
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="small text-white-50 fw-bold">Tipo de entrega</label>
                                <select id="f_premio_type" class="form-select form-select-sm doc-input js-doc">
                                    <option value="Entrega de premio de torneo">Entrega de Premio</option>
                                    <option value="Reembolso de inscripción / pedido">Reembolso</option>
                                    <option value="Compensación de gastos arbitrales">Compensación gastos</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="small text-white-50 fw-bold">Importe / Valor (€)</label>
                                <input type="number" step="0.01" id="f_premio_amount" class="form-control form-control-sm doc-input js-doc" value="25.00">
                            </div>
                            <div class="col-12">
                                <label class="small text-white-50 fw-bold">Evento y detalle del premio / reembolso</label>
                                <input type="text" id="f_premio_detail" class="form-control form-control-sm doc-input js-doc" placeholder="Ej: 1.º puesto Copa 3 to 1 — Pack Beyblade X">
                            </div>
                        </div>
                    </div>

                    {{-- CAMPOS EXTRA: AUTORIZACIÓN MENORES --}}
                    <div id="sec-menor" class="doc-section d-none">
                        <div class="row g-2 mb-2">
                            <div class="col-12">
                                <label class="small text-white-50 fw-bold">Nombre completo del menor</label>
                                <input type="text" id="f_minor_name" class="form-control form-control-sm doc-input js-doc" placeholder="Nombre y apellidos del menor">
                            </div>
                            <div class="col-6">
                                <label class="small text-white-50 fw-bold">Fecha nacimiento menor</label>
                                <input type="date" id="f_minor_dob" class="form-control form-control-sm doc-input js-doc">
                            </div>
                            <div class="col-6">
                                <label class="small text-white-50 fw-bold">Teléfono de urgencia</label>
                                <input type="text" id="f_minor_phone" class="form-control form-control-sm doc-input js-doc" placeholder="600 000 000">
                            </div>
                            <div class="col-12">
                                <label class="small text-white-50 fw-bold">Evento / Temporada autorizada</label>
                                <input type="text" id="f_minor_event" class="form-control form-control-sm doc-input js-doc" value="Torneos y actividades oficiales SBBL — Temporada 3">
                            </div>
                        </div>
                    </div>

                    {{-- LÍNEAS DINÁMICAS (PARA FACTURA Y DIETAS) --}}
                    <div id="linesEditor" class="mt-3 pt-3 border-top border-secondary">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small fw-bold text-warning text-uppercase">Conceptos / Desglose</span>
                            <button type="button" class="btn btn-xs btn-outline-info py-0 px-2 small font-Oswald" onclick="addDocLine()">+ AÑADIR LÍNEA</button>
                        </div>
                        <div id="linesContainer" class="d-flex flex-column gap-2"></div>
                    </div>

                    {{-- OBSERVACIONES --}}
                    <div class="mt-3">
                        <label class="small text-white-50 fw-bold">Observaciones / Notas adicionales</label>
                        <textarea id="f_notes" rows="2" class="form-control form-control-sm doc-input js-doc" placeholder="Opcional: adjuntar tickets originales, condiciones de pago, etc."></textarea>
                    </div>
                </div>
            </div>
        </div>

        {{-- COLUMNA DERECHA: PREVISUALIZACIÓN A4 IMPRIMIBLE --}}
        <div class="col-lg-7">
            <div id="printableDoc" class="a4-sheet"></div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
let currentDocType = 'invoice';
let docLines = [
    { desc: 'Colaboración / Material de evento SBBL', qty: 1, price: 50.00 }
];

const ORG_KEYS = ['org_name', 'org_nif', 'org_email', 'org_reg', 'org_address', 'org_iban', 'org_signer'];

function loadOrgConfig() {
    try {
        const saved = JSON.parse(localStorage.getItem('sbbl_org_fiscal_v1') || '{}');
        ORG_KEYS.forEach(k => {
            if (saved[k] !== undefined && document.getElementById(k)) {
                document.getElementById(k).value = saved[k];
            }
        });
    } catch (e) {}
}

function saveOrgConfig() {
    const data = {};
    ORG_KEYS.forEach(k => { data[k] = document.getElementById(k)?.value || ''; });
    localStorage.setItem('sbbl_org_fiscal_v1', JSON.stringify(data));
}

function esc(str) {
    return String(str ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
}

function fmtEur(n) {
    return (Number(n) || 0).toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €';
}

function fmtDateEs(iso) {
    if (!iso) return '____ / ____ / ______';
    const parts = iso.split('-');
    return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : iso;
}

function selectDocType(type, btn) {
    currentDocType = type;
    document.querySelectorAll('.doc-tab-btn').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');

    document.querySelectorAll('.doc-section').forEach(s => s.classList.add('d-none'));
    const sec = document.getElementById('sec-' + type);
    if (sec) sec.classList.remove('d-none');

    const showLines = (type === 'invoice' || type === 'dietas');
    document.getElementById('linesEditor').classList.toggle('d-none', !showLines);

    const lblName = document.getElementById('lblPersonName');
    if (type === 'menor') lblName.textContent = 'Nombre completo del Padre / Madre / Tutor Legal';
    else if (type === 'dietas') lblName.textContent = 'Nombre del Voluntario / Árbitro / Staff';
    else lblName.textContent = 'Nombre completo / Razón Social';

    if (type === 'dietas' && docLines.length === 1 && docLines[0].desc.includes('Material')) {
        docLines = [
            { desc: 'Desplazamiento / Kilometraje (adjuntar ticket o km)', qty: 1, price: 20.00 },
            { desc: 'Manutención durante el evento', qty: 1, price: 12.50 }
        ];
        renderLinesEditor();
    }
    renderDocument();
}

function addDocLine() {
    docLines.push({ desc: '', qty: 1, price: 0 });
    renderLinesEditor();
    renderDocument();
}

function removeDocLine(idx) {
    if (docLines.length <= 1) return;
    docLines.splice(idx, 1);
    renderLinesEditor();
    renderDocument();
}

function renderLinesEditor() {
    const wrap = document.getElementById('linesContainer');
    wrap.innerHTML = docLines.map((l, idx) => `
        <div class="row g-1 align-items-center">
            <div class="col-6">
                <input type="text" class="form-control form-control-sm doc-input" placeholder="Concepto" value="${esc(l.desc)}" oninput="docLines[${idx}].desc=this.value; renderDocument();">
            </div>
            <div class="col-2">
                <input type="number" step="1" min="1" class="form-control form-control-sm doc-input" value="${l.qty}" oninput="docLines[${idx}].qty=parseFloat(this.value)||0; renderDocument();">
            </div>
            <div class="col-3">
                <input type="number" step="0.01" class="form-control form-control-sm doc-input" value="${l.price}" oninput="docLines[${idx}].price=parseFloat(this.value)||0; renderDocument();">
            </div>
            <div class="col-1 text-end">
                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1" onclick="removeDocLine(${idx})">&times;</button>
            </div>
        </div>
    `).join('');
}

function getVal(id) { return (document.getElementById(id)?.value || '').trim(); }

function renderDocument() {
    const org = {
        name: getVal('org_name') || 'Asociación Spanish BeyBattle League (SBBL)',
        nif: getVal('org_nif') || 'Pendiente NIF',
        email: getVal('org_email') || 'contacto@sbbl.es',
        reg: getVal('org_reg'),
        address: getVal('org_address') || 'España',
        iban: getVal('org_iban'),
        signer: getVal('org_signer') || 'Tesorería / Junta Directiva SBBL',
    };
    const f = {
        ref: getVal('f_ref') || 'S/N',
        date: fmtDateEs(getVal('f_date')),
        name: getVal('f_name') || '________________________________________',
        nif: getVal('f_nif') || '________________',
        email: getVal('f_email') || '________________________',
        address: getVal('f_address') || '________________________________________',
        notes: getVal('f_notes'),
    };

    const titles = {
        invoice: 'FACTURA / RECIBO OFICIAL',
        dietas: 'HOJA DE DIETAS Y LIQUIDACIÓN DE GASTOS',
        aportacion: 'RECIBO DE APORTACIÓN / COLABORACIÓN',
        premio: 'JUSTIFICANTE DE ENTREGA / REEMBOLSO',
        menor: 'AUTORIZACIÓN DE MENORES Y DERECHOS DE IMAGEN',
    };

    let bodyHtml = '';

    if (currentDocType === 'invoice') {
        const ivaPct = parseFloat(getVal('f_iva') || '0');
        const payMethod = getVal('f_paymethod');
        let subtotal = 0;
        const rows = docLines.map(l => {
            const imp = (Number(l.qty) || 0) * (Number(l.price) || 0);
            subtotal += imp;
            return `<tr>
                <td>${esc(l.desc || 'Concepto')}</td>
                <td style="text-align:center;">${l.qty}</td>
                <td style="text-align:right;">${fmtEur(l.price)}</td>
                <td style="text-align:right; font-weight:700;">${fmtEur(imp)}</td>
            </tr>`;
        }).join('');
        const ivaAmt = subtotal * (ivaPct / 100);
        const total = subtotal + ivaAmt;

        bodyHtml = `
            <div class="a4-box">
                <div class="a4-box-title">Datos del Destinatario / Cliente</div>
                <div><strong>Nombre / Razón Social:</strong> ${esc(f.name)}</div>
                <div><strong>NIF / CIF:</strong> ${esc(f.nif)} &nbsp;&nbsp;|&nbsp;&nbsp; <strong>Correo:</strong> ${esc(f.email)}</div>
                <div><strong>Domicilio:</strong> ${esc(f.address)}</div>
            </div>
            <table class="a4-table">
                <thead><tr><th>Concepto</th><th style="width:65px;text-align:center;">Uds.</th><th style="width:105px;text-align:right;">Precio Ud.</th><th style="width:110px;text-align:right;">Importe</th></tr></thead>
                <tbody>${rows}</tbody>
            </table>
            <div class="a4-totals">
                <div class="a4-totals-row"><span>Base Imponible:</span><span>${fmtEur(subtotal)}</span></div>
                <div class="a4-totals-row"><span>IVA (${ivaPct}%):</span><span>${fmtEur(ivaAmt)}</span></div>
                <div class="a4-totals-row a4-totals-grand"><span>TOTAL:</span><span>${fmtEur(total)}</span></div>
            </div>
            <div class="a4-legal">
                <strong>Forma de pago:</strong> ${esc(payMethod)}${org.iban ? ' · <strong>IBAN Asociación:</strong> ' + esc(org.iban) : ''}.<br>
                ${ivaPct === 0 ? 'Operación exenta de IVA conforme al artículo 20 de la Ley 37/1992 del Impuesto sobre el Valor Añadido (entidad sin ánimo de lucro).' : ''}
                ${f.notes ? '<br><strong>Observaciones:</strong> ' + esc(f.notes) : ''}
            </div>
            <div class="a4-signatures">
                <div class="a4-sign-box"><strong>Emitido por ${esc(org.name)}</strong><br>${esc(org.signer)}<br>Fecha: ${esc(f.date)}</div>
                <div class="a4-sign-box"><strong>Conforme / Recibido por</strong><br>${esc(f.name)}<br>NIF/CIF: ${esc(f.nif)}</div>
            </div>
        `;
    } else if (currentDocType === 'dietas') {
        const ev = getVal('f_dieta_event') || 'Actividad oficial SBBL';
        const iban = getVal('f_dieta_iban') || 'ES____ ____ ____ __ __________';
        let total = 0;
        const rows = docLines.map(l => {
            const imp = (Number(l.qty) || 0) * (Number(l.price) || 0);
            total += imp;
            return `<tr>
                <td>${esc(l.desc || 'Gasto justificado')}</td>
                <td style="text-align:center;">${l.qty}</td>
                <td style="text-align:right;">${fmtEur(l.price)}</td>
                <td style="text-align:right; font-weight:700;">${fmtEur(imp)}</td>
            </tr>`;
        }).join('');

        bodyHtml = `
            <div class="a4-box">
                <div class="a4-box-title">Datos del Voluntario / Perceptor de Gastos</div>
                <div><strong>Nombre completo:</strong> ${esc(f.name)} &nbsp;&nbsp;|&nbsp;&nbsp; <strong>DNI/NIE:</strong> ${esc(f.nif)}</div>
                <div><strong>Correo:</strong> ${esc(f.email)} &nbsp;&nbsp;|&nbsp;&nbsp; <strong>Localidad:</strong> ${esc(f.address)}</div>
                <div><strong>Evento / Actividad:</strong> ${esc(ev)}</div>
                <div><strong>IBAN para reembolso:</strong> ${esc(iban)}</div>
            </div>
            <table class="a4-table">
                <thead><tr><th>Concepto del Gasto (adjuntar justificante/ticket)</th><th style="width:65px;text-align:center;">Uds.</th><th style="width:105px;text-align:right;">Importe Ud.</th><th style="width:110px;text-align:right;">Total</th></tr></thead>
                <tbody>${rows}</tbody>
            </table>
            <div class="a4-totals">
                <div class="a4-totals-row a4-totals-grand"><span>TOTAL A REEMBOLSAR:</span><span>${fmtEur(total)}</span></div>
            </div>
            <div class="a4-legal">
                El/la abajo firmante declara que los gastos arriba detallados corresponden estrictamente a suplidos y desplazamientos realizados en calidad de voluntario/colaborador en actividades de <strong>${esc(org.name)}</strong>, sin que exista relación laboral ni retribución salarial, adjuntando los justificantes originales correspondientes.
                ${f.notes ? '<br><strong>Notas:</strong> ' + esc(f.notes) : ''}
            </div>
            <div class="a4-signatures">
                <div class="a4-sign-box"><strong>Firma del Perceptor</strong><br>${esc(f.name)}<br>DNI/NIE: ${esc(f.nif)}</div>
                <div class="a4-sign-box"><strong>V.º B.º Tesorería SBBL</strong><br>${esc(org.signer)}<br>Fecha: ${esc(f.date)}</div>
            </div>
        `;
    } else if (currentDocType === 'aportacion') {
        const aType = getVal('f_aport_type');
        const amount = parseFloat(getVal('f_aport_amount') || '0');
        const concept = getVal('f_aport_concept');
        bodyHtml = `
            <div class="a4-box">
                <div class="a4-box-title">Datos del Colaborador / Entidad Aportante</div>
                <div><strong>Nombre / Razón Social:</strong> ${esc(f.name)}</div>
                <div><strong>DNI / NIF / CIF:</strong> ${esc(f.nif)} &nbsp;&nbsp;|&nbsp;&nbsp; <strong>Correo:</strong> ${esc(f.email)}</div>
                <div><strong>Domicilio:</strong> ${esc(f.address)}</div>
            </div>
            <div class="a4-box" style="background:#fff; border:2px solid #0f172a;">
                <div class="a4-box-title">Detalle de la Aportación</div>
                <div><strong>Modalidad:</strong> ${esc(aType)}</div>
                <div style="margin-top:6px;"><strong>Concepto:</strong> ${esc(concept)}</div>
                <div style="margin-top:10px; font-size:18px; font-weight:900;">IMPORTE RECIBIDO: ${fmtEur(amount)}</div>
            </div>
            <div class="a4-legal">
                <strong>Cláusula Legal (Ley Orgánica 1/2002):</strong> La presente aportación tiene carácter estrictamente voluntario y se destina al sostenimiento técnico y fines asociativos sin ánimo de lucro de <strong>${esc(org.name)}</strong>. Esta contribución <strong>no otorga la condición jurídica de socio</strong>, no conlleva inscripción en el Libro de Socios ni confiere derecho a voz o voto en asambleas. Salvo declaración de Utilidad Pública (Ley 49/2002), este recibo tiene carácter meramente justificativo interno y no constituye certificado de deducción fiscal en IRPF.
                ${f.notes ? '<br><strong>Observaciones:</strong> ' + esc(f.notes) : ''}
            </div>
            <div class="a4-signatures">
                <div class="a4-sign-box"><strong>Recibí — ${esc(org.name)}</strong><br>${esc(org.signer)}<br>Fecha: ${esc(f.date)}</div>
                <div class="a4-sign-box"><strong>Firma del Colaborador</strong><br>${esc(f.name)}<br>NIF/CIF: ${esc(f.nif)}</div>
            </div>
        `;
    } else if (currentDocType === 'premio') {
        const pType = getVal('f_premio_type');
        const amount = parseFloat(getVal('f_premio_amount') || '0');
        const detail = getVal('f_premio_detail') || 'Detalle del premio o reembolso';
        bodyHtml = `
            <div class="a4-box">
                <div class="a4-box-title">Datos del Receptor</div>
                <div><strong>Nombre completo:</strong> ${esc(f.name)} &nbsp;&nbsp;|&nbsp;&nbsp; <strong>DNI/NIE:</strong> ${esc(f.nif)}</div>
                <div><strong>Correo:</strong> ${esc(f.email)} &nbsp;&nbsp;|&nbsp;&nbsp; <strong>Domicilio:</strong> ${esc(f.address)}</div>
            </div>
            <div class="a4-box" style="background:#fff; border:2px solid #0f172a;">
                <div class="a4-box-title">Objeto de la Entrega</div>
                <div><strong>Tipo:</strong> ${esc(pType)}</div>
                <div style="margin-top:6px;"><strong>Descripción:</strong> ${esc(detail)}</div>
                <div style="margin-top:10px; font-size:17px; font-weight:900;">IMPORTE / VALORACIÓN: ${fmtEur(amount)}</div>
            </div>
            <div class="a4-legal">
                El/la receptor/a confirma haber recibido de conformidad el premio, material o reembolso indicado por parte de <strong>${esc(org.name)}</strong>, quedando liquidada cualquier obligación pendiente por dicho concepto.
                ${f.notes ? '<br><strong>Observaciones:</strong> ' + esc(f.notes) : ''}
            </div>
            <div class="a4-signatures">
                <div class="a4-sign-box"><strong>Recibí conforme (Receptor)</strong><br>${esc(f.name)}<br>DNI/NIE: ${esc(f.nif)}</div>
                <div class="a4-sign-box"><strong>Entregado por ${esc(org.name)}</strong><br>${esc(org.signer)}<br>Fecha: ${esc(f.date)}</div>
            </div>
        `;
    } else if (currentDocType === 'menor') {
        const mName = getVal('f_minor_name') || '________________________________________';
        const mDob = fmtDateEs(getVal('f_minor_dob'));
        const mPhone = getVal('f_minor_phone') || '________________';
        const mEv = getVal('f_minor_event') || 'Torneos y actividades oficiales SBBL';
        bodyHtml = `
            <div class="a4-box">
                <div class="a4-box-title">Datos del Padre / Madre / Tutor Legal</div>
                <div><strong>Nombre completo:</strong> ${esc(f.name)} &nbsp;&nbsp;|&nbsp;&nbsp; <strong>DNI/NIE:</strong> ${esc(f.nif)}</div>
                <div><strong>Correo:</strong> ${esc(f.email)} &nbsp;&nbsp;|&nbsp;&nbsp; <strong>Teléfono urgencia:</strong> ${esc(mPhone)}</div>
                <div><strong>Domicilio:</strong> ${esc(f.address)}</div>
            </div>
            <div class="a4-box">
                <div class="a4-box-title">Datos del Menor Participante</div>
                <div><strong>Nombre completo del menor:</strong> ${esc(mName)}</div>
                <div><strong>Fecha de nacimiento:</strong> ${esc(mDob)} &nbsp;&nbsp;|&nbsp;&nbsp; <strong>Actividad:</strong> ${esc(mEv)}</div>
            </div>
            <div class="a4-legal" style="font-size:12px; line-height:1.6;">
                <strong>AUTORIZACIÓN DE PARTICIPACIÓN Y CESIÓN DE DERECHOS DE IMAGEN:</strong><br>
                Yo, <strong>${esc(f.name)}</strong>, con DNI/NIE <strong>${esc(f.nif)}</strong>, en calidad de padre/madre/tutor legal del menor <strong>${esc(mName)}</strong>, <strong>AUTORIZO</strong> su participación en las actividades y torneos organizados por <strong>${esc(org.name)}</strong> (${esc(mEv)}), declarando conocer y aceptar las normas del evento.<br><br>
                Asimismo, <strong>AUTORIZO</strong> (táchese si no procede: [ SÍ ] / [ NO ]) la captación y difusión de fotografías y vídeos tomados durante el evento en la web oficial (sbbl.es), retransmisiones y redes sociales de la asociación con fines exclusivamente informativos y de promoción de la comunidad, conforme al RGPD (UE) 2016/679 y la LOPDGDD. Podrá revocar este consentimiento en cualquier momento escribiendo a <strong>${esc(org.email)}</strong>.
                ${f.notes ? '<br><br><strong>Observaciones / Alergias / Notas:</strong> ' + esc(f.notes) : ''}
            </div>
            <div class="a4-signatures">
                <div class="a4-sign-box"><strong>Firma del Padre / Madre / Tutor Legal</strong><br>${esc(f.name)}<br>DNI/NIE: ${esc(f.nif)}</div>
                <div class="a4-sign-box"><strong>Recepción Organización SBBL</strong><br>${esc(org.signer)}<br>Fecha: ${esc(f.date)}</div>
            </div>
        `;
    }

    document.getElementById('printableDoc').innerHTML = `
        <div class="a4-header">
            <div>
                <div class="a4-brand">${esc(org.name)}</div>
                <div style="font-size:11.5px; color:#475569;">
                    NIF/CIF: <strong>${esc(org.nif)}</strong>${org.reg ? ' · ' + esc(org.reg) : ''}<br>
                    ${esc(org.address)} · ${esc(org.email)}
                </div>
            </div>
            <div class="a4-doc-type">
                <h2>${titles[currentDocType]}</h2>
                <div style="font-size:12px; color:#334155;">
                    <strong>Ref.:</strong> ${esc(f.ref)}<br>
                    <strong>Fecha:</strong> ${esc(f.date)}
                </div>
            </div>
        </div>
        ${bodyHtml}
    `;
}

document.addEventListener('DOMContentLoaded', function () {
    loadOrgConfig();
    renderLinesEditor();
    renderDocument();

    document.querySelectorAll('.js-org').forEach(el => {
        el.addEventListener('input', () => { saveOrgConfig(); renderDocument(); });
    });
    document.querySelectorAll('.js-doc').forEach(el => {
        el.addEventListener('input', renderDocument);
        el.addEventListener('change', renderDocument);
    });
});
</script>
@endsection
