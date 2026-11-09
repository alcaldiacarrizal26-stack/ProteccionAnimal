@extends('layouts.app')

@section('title', 'Políticas de privacidad y términos de uso')

@section('body')
<header class="site-header legal-header">
    <a class="brand" href="{{ route('home') }}" aria-label="Inicio - Alcaldía de Carrizal">
        <img src="{{ asset('images/p_animal.png') }}" alt="Dirección de Protección Animal" class="brand-logo brand-logo-animal">
        <span class="brand-divider" aria-hidden="true"></span>
        <img src="{{ asset('images/carrizal.png') }}" alt="Alcaldía de Carrizal" class="brand-logo brand-logo-alcaldia">
    </a>
    <nav class="legal-nav" aria-label="Secciones legales">
        <a href="#privacidad">Privacidad</a>
        <a href="#terminos">Términos de uso</a>
    </nav>
</header>

<main class="legal-page">
    <header class="legal-intro">
        <span class="eyebrow">ALCALDÍA DEL MUNICIPIO CARRIZAL</span>
        <h1>Privacidad y términos de uso</h1>
        <p>Información sobre el uso de la plataforma de la Dirección de Protección Animal y el tratamiento de los datos que compartes en ella.</p>
        <small>Actualizada el 20 de octubre de 2026</small>
    </header>

    <article class="legal-section" id="privacidad">
        <span class="legal-index">01 · DATOS PERSONALES</span>
        <h2>Política de privacidad</h2>
        <h3>Responsable y contacto</h3>
        <p>La Alcaldía del Municipio Carrizal, por medio de la Dirección de Protección Animal, administra la información registrada en esta plataforma. Para consultas sobre tus datos, escribe a <a href="mailto:proteccionanimal@alcaldiacarrizal.gob.ve">proteccionanimal@alcaldiacarrizal.gob.ve</a>.</p>

        <h3>Información que se recopila</h3>
        <p>Según las funciones que uses, la plataforma puede guardar datos de identificación y contacto, credenciales de acceso, animales registrados, solicitudes, reportes, tickets de soporte, documentos que adjuntes y notificaciones relacionadas con tu cuenta.</p>

        <h3>Finalidad y acceso</h3>
        <p>Los datos se utilizan para crear y proteger cuentas, verificar correos, gestionar registros de animales y trámites, atender reportes y responder consultas de soporte. El acceso se limita a las personas autorizadas según su función. No se venden datos personales.</p>

        <h3>Documentos y seguridad</h3>
        <p>Los archivos adjuntos se guardan en almacenamiento privado y se sirven únicamente a usuarios autorizados. No incluyas documentos o información que no sea necesaria para el trámite. Mantén tus credenciales en privado y avisa a la Alcaldía si detectas un acceso que no reconoces.</p>

        <h3>Conservación y solicitudes</h3>
        <p>La información se conserva mientras sea necesaria para operar la cuenta, atender los trámites y cumplir las obligaciones institucionales aplicables. Puedes solicitar información, corrección o revisión de tus datos a través del contacto institucional indicado arriba; algunas constancias pueden conservarse cuando exista una obligación administrativa o legal.</p>
        <h3>Conservación, seguridad y acceso</h3>
        <p>Los datos se conservarán durante el tiempo necesario para gestionar los trámites, cumplir obligaciones administrativas y mantener trazabilidad institucional. Se aplicarán controles de acceso por roles, medidas técnicas razonables y registro de actividad. Ningún sistema conectado a Internet puede garantizar seguridad absoluta.</p>
        <h3>Derechos de las personas usuarias</h3>
        <p>Puedes solicitar información, corrección o actualización de tus datos y plantear consultas sobre su tratamiento mediante los canales oficiales de la Alcaldía. La atención de la solicitud estará sujeta a la normativa aplicable y a la verificación de identidad.</p>
        <h3>Archivos y evidencias</h3>
        <p>Adjunta únicamente documentos y fotografías pertinentes al trámite o reporte. Evita incluir datos personales de terceros que no sean necesarios. El acceso a documentos puede limitarse a personal autorizado y a las personas legitimadas para consultar el expediente.</p>
        <h3>Actualizaciones</h3>
        <p>Esta política puede actualizarse para reflejar cambios legales, operativos o tecnológicos. La versión publicada en esta página será la referencia informativa. El texto definitivo debe ser validado por la asesoría jurídica municipal antes de su adopción formal.</p>
    </article>

    <article class="legal-section" id="terminos">
        <span class="legal-index">02 · USO DE LA PLATAFORMA</span>
        <h2>Términos y condiciones</h2>
        <h3>Uso de la cuenta</h3>
        <p>Proporciona información exacta y actualizada, utiliza únicamente tu cuenta y protege tu contraseña. Eres responsable de las acciones realizadas desde tu sesión mientras no hayas informado de un acceso no autorizado.</p>

        <h3>Uso responsable</h3>
        <p>Utiliza la plataforma para los servicios de Protección Animal de Carrizal. No envíes información deliberadamente falsa, no suplantes a otras personas, no intentes acceder a cuentas o archivos ajenos y no interfieras con la disponibilidad o seguridad del sistema.</p>

        <h3>Trámites y atención</h3>
        <p>El envío de una solicitud o reporte no implica su aprobación ni sustituye la revisión de la Alcaldía. Las fechas, campañas, cupos y servicios publicados pueden cambiar; confirma los detalles con la Dirección antes de desplazarte. La plataforma no reemplaza una evaluación o recomendación veterinaria profesional.</p>

        <h3>Disponibilidad y cambios</h3>
        <p>La plataforma puede actualizarse o suspenderse temporalmente por mantenimiento, seguridad o necesidades del servicio. Estos términos pueden revisarse; la versión vigente estará disponible en esta página.</p>

        <h3>Aceptación</h3>
        <p>Al crear una cuenta y utilizar los servicios, confirmas que leíste esta política y estos términos. Si no estás de acuerdo, no uses las funciones que requieren una cuenta y contacta a la Dirección para recibir orientación.</p>
    </article>

    <footer class="legal-footer">
        <span>Dirección de Protección Animal · Alcaldía del Municipio Carrizal</span>
        <a href="{{ route('home') }}">Volver al inicio</a>
    </footer>
</main>
@endsection
