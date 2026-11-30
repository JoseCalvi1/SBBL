@extends('layouts.app')

@section('title', 'Aviso Legal y Condiciones de Aportación - SBBL')

@section('content')
<div class="container py-5">
    <div class="command-panel p-0 mb-4">
        <div class="panel-header">
            <span><i class="fas fa-gavel me-2 text-warning"></i> Aviso Legal y Condiciones de Aportación Voluntaria</span>
            <span class="badge bg-black border border-warning text-warning font-Oswald">LO 1/2002</span>
        </div>
        <div class="p-4 p-md-5 text-white" style="background: var(--sbbl-blue-1); line-height: 1.7;">

            <h4 class="font-Oswald text-warning text-uppercase mb-2">1. Identificación de la Entidad</h4>
            <p class="text-white-50 mb-4">
                El presente sitio web es titularidad de la <strong class="text-white">Asociación Spanish BeyBattle League (SBBL)</strong>, entidad asociativa sin ánimo de lucro constituida al amparo de la Ley Orgánica 1/2002, de 22 de marzo, reguladora del Derecho de Asociación.
                Para cualquier consulta legal, de transparencia o ejercicio de derechos, puedes contactar a través del formulario oficial en <a href="{{ route('inicio.contact') }}" class="text-info fw-bold">sbbl.es/contact</a>.
            </p>

            <h4 class="font-Oswald text-warning text-uppercase mb-2">2. Naturaleza de las Aportaciones de Colaboradores / Mecenas (Aura SBBL)</h4>
            <p class="text-white-50 mb-3">
                La plataforma ofrece a los usuarios registrados la posibilidad de realizar una <strong class="text-white">aportación económica voluntaria y periódica</strong> (mensual o anual) a través de PayPal con la única finalidad de ayudar a sufragar los costes técnicos de servidores, dominio, infraestructura y desarrollo continuo de SBBL y SBBL Hub.
            </p>
            <div class="p-3 bg-black border border-warning mb-4">
                <div class="font-Oswald text-warning fs-5 mb-2"><i class="fas fa-exclamation-circle me-2"></i> EXCLUSIÓN EXPRESA DE LA CONDICIÓN DE SOCIO (LEY ORGÁNICA 1/2002)</div>
                <ul class="text-white-50 small mb-0">
                    <li class="mb-1">La realización de cualquier aportación económica a través de esta web <strong class="text-white">NO otorga ni implica en ningún caso la adquisición de la condición jurídica de socio o asociado</strong> de la Asociación SBBL.</li>
                    <li class="mb-1">El colaborador/mecenas <strong class="text-white">NO es inscrito en el Libro de Socios</strong> de la asociación ni asume cuotas asociativas estatutarias.</li>
                    <li>La aportación <strong class="text-white">NO confiere derechos políticos ni internos</strong> de asistencia, voz o voto en la Asamblea General ni participación en los órganos de gobierno de la entidad.</li>
                </ul>
            </div>

            <h4 class="font-Oswald text-warning text-uppercase mb-2">3. Detalles Estéticos y Herramientas de Agradecimiento</h4>
            <p class="text-white-50 mb-4">
                Como muestra de agradecimiento por el apoyo al mantenimiento de la plataforma, la cuenta del colaborador recibe elementos digitales estéticos (Auras, insignias, Skins CSS, tarjetas descargables) y utilidades de análisis mientras el apoyo permanezca vigente. Ninguna aportación concede ventajas competitivas, puntos de ranking ni prioridad en torneos oficiales.
            </p>

            <h4 class="font-Oswald text-warning text-uppercase mb-2">4. Cancelación y Renovación</h4>
            <p class="text-white-50 mb-4">
                El colaborador puede cancelar la renovación automática de su aportación en cualquier momento y sin penalización directamente desde su cuenta de PayPal (<em>Pagos automáticos</em>). Los detalles estéticos permanecerán activos hasta el final del periodo ya cubierto.
            </p>

            <h4 class="font-Oswald text-warning text-uppercase mb-2">5. Transparencia Fiscal</h4>
            <p class="text-white-50 mb-0">
                Salvo declaración expresa de Utilidad Pública conforme a la Ley 49/2002, las aportaciones realizadas en esta plataforma no generan certificado de deducción fiscal en el IRPF. Para más información sobre el tratamiento de datos personales, consulta nuestra <a href="{{ route('inicio.privacy') }}" class="text-info fw-bold">Política de Privacidad</a>.
            </p>
        </div>
    </div>
</div>
@endsection
