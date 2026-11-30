@extends('layouts.app')

@section('title', 'Política de Privacidad - SBBL')

@section('content')
<div class="container py-5">
    <div class="command-panel p-0">
        <div class="panel-header">
            <span><i class="fas fa-user-shield me-2 text-info"></i> Política de Privacidad</span>
            <span class="badge bg-black border border-info text-info font-Oswald">RGPD · LOPDGDD</span>
        </div>
        <div class="p-4 p-md-5 text-white" style="background: var(--sbbl-blue-1); line-height: 1.7;">
            <p class="text-white-50">
                La presente Política de Privacidad establece los términos en que la <strong class="text-white">Asociación Spanish BeyBattle League (SBBL)</strong>, entidad sin ánimo de lucro, trata y protege la información proporcionada por sus usuarios al utilizar este sitio web.
            </p>

            <h4 class="font-Oswald text-warning text-uppercase mt-4 mb-2">1. Información recogida</h4>
            <p class="text-white-50">
                Nuestra plataforma puede recoger datos identificativos básicos proporcionados voluntariamente por el usuario: nombre o apodo competitivo, dirección de correo electrónico, comunidad autónoma/provincia y, en caso de realizar pedidos de merchandising o aportaciones voluntarias de apoyo, los datos estrictamente necesarios para gestionar el envío o validar la operación con PayPal.
            </p>

            <h4 class="font-Oswald text-warning text-uppercase mt-4 mb-2">2. Finalidad del tratamiento</h4>
            <p class="text-white-50">
                Los datos se emplean exclusivamente para gestionar las cuentas de usuario, la participación en torneos y rankings de la liga, el envío de pedidos de merchandising solicitados y la activación de los detalles estéticos vinculados a las aportaciones voluntarias de mantenimiento. La Asociación SBBL no vende, cede ni distribuye datos personales a terceros con fines comerciales.
            </p>

            <h4 class="font-Oswald text-warning text-uppercase mt-4 mb-2">3. Cookies</h4>
            <p class="text-white-50">
                Este sitio utiliza cookies técnicas necesarias para mantener la sesión y preferencias del usuario, así como cookies analíticas configurables desde nuestro panel de ajustes. Puedes consultar los detalles en nuestra <a href="{{ route('politica.cookies') }}" class="text-info fw-bold">Política de Cookies</a>.
            </p>

            <h4 class="font-Oswald text-warning text-uppercase mt-4 mb-2">4. Derechos del usuario</h4>
            <p class="text-white-50 mb-0">
                En cualquier momento puedes ejercer tus derechos de acceso, rectificación, supresión, oposición y limitación del tratamiento escribiéndonos a través de <a href="{{ route('inicio.contact') }}" class="text-info fw-bold">nuestro formulario de contacto</a>. Para consultar las condiciones de aportación voluntaria, revisa nuestro <a href="{{ route('inicio.legal') }}" class="text-info fw-bold">Aviso Legal</a>.
            </p>
        </div>
    </div>
</div>
@endsection
