@extends('layouts.app')

@section('title', 'Inicio')

@section('body')

<header class="site-header">
    <a class="brand" href="{{ route('home') }}" aria-label="Inicio - Alcaldía de Carrizal">
        <img
            src="{{ asset('images/p_animal.png') }}"
            alt="Dirección de Protección Animal"
            class="brand-logo brand-logo-animal"
        >

        <span class="brand-divider" aria-hidden="true"></span>

        <img
            src="{{ asset('images/carrizal.png') }}"
            alt="Alcaldía de Carrizal"
            class="brand-logo brand-logo-alcaldia"
        >
    </a>

    <button
        class="menu-toggle"
        type="button"
        aria-label="Abrir menú"
        aria-expanded="false"
        data-menu-toggle
    >
        ☰
    </button>

    <nav class="main-nav" data-menu>
        <a href="#inicio">Inicio</a>
        <a href="#campanas">Campañas</a>
        <a href="#solicitudes">Solicitudes</a>
        <a href="#contacto">Contacto</a>

        <a class="nav-login" href="{{ route('login') }}">
            Iniciar sesión <span>↗</span>
        </a>
    </nav>
</header>

<main>

    {{-- HERO --}}
    <section class="hero" id="inicio">
        <div class="hero-copy">
            <h1>
                Una comunidad que <em>protege</em> a quienes no tienen voz.
            </h1>

            <p>
                Trabajamos por el bienestar, la protección y el respeto de todos
                los animales de nuestro municipio. Tu compromiso puede cambiar una vida.
            </p>

            <div class="hero-actions">

                <a class="btn btn-soft" href="#solicitudes">
                    Conoce los servicios <span>↓</span>
                </a>
            </div>
            </div>
        </div>

        <div class="hero-visual">
            <div class="hero-image-main">
                <img
                    src="{{ asset('images/animal1.webp') }}"
                    alt="Perro rescatado recibiendo cariño"
                >
            </div>

            <div class="floating-note">
                <span class="note-icon">♥</span>
                <div>
                    <strong>Adopta, no compres</strong>
                    <small>El amor no tiene raza.</small>
                </div>
            </div>
        </div>

        <div class="hero-orb orb-one"></div>
        <div class="hero-orb orb-two"></div>
    </section>

    {{-- SOLICITUDES --}}
    <section class="request-section" id="solicitudes">
        <div class="request-intro">
            <span class="eyebrow">Estamos para ayudarte</span>

            <h2>
                ¿Qué necesitas<br>
                resolver <em>hoy?</em>
            </h2>

            <p>
                Desde una denuncia hasta una oportunidad de adopción,
                estamos aquí para orientarte en cada paso.
            </p>

            <a class="btn btn-primary" href="{{ route('register') }}">
                Crear mi cuenta <span>↗</span>
            </a>
        </div>

        <div class="request-list">

            <a class="request-item" href="{{ route('register') }}">
                <span class="request-icon peach">✚</span>
                <span class="request-text">
                    <strong>Reportar maltrato o abandono</strong>
                    <small>
                        Comunica una situación que requiera atención y protección.
                    </small>
                </span>
                <span class="request-arrow">↗</span>
            </a>

            <a class="request-item" href="{{ route('register') }}">
                <span class="request-icon lilac">✳</span>
                <span class="request-text">
                    <strong>Jornadas y atención veterinaria</strong>
                    <small>
                        Consulta información sobre actividades y servicios disponibles.
                    </small>
                </span>
                <span class="request-arrow">↗</span>
            </a>

            <a class="request-item" href="{{ route('register') }}">
                <span class="request-icon peach">✦</span>
                <span class="request-text"><strong>Permisos para exhibiciones y eventos</strong><small>Solicita autorización para actividades con animales y acredita sus medidas de bienestar.</small></span>
                <span class="request-arrow">↗</span>
            </a>
            <a class="request-item" href="{{ route('register') }}">
                <span class="request-icon lilac">⌂</span>
                <span class="request-text"><strong>Permisos para establecimientos de fauna</strong><small>Inicia el trámite para comercios y establecimientos que trabajan con animales.</small></span>
                <span class="request-arrow">↗</span>
            </a>

        </div>
    </section>

    {{-- FRANJA FOTOGRÁFICA --}}
    <section class="photo-band">
        <img
            src="{{ asset('images/animal2.webp') }}"
            alt="Dos aves coloridas en su hábitat"
        >

        <div class="photo-band-overlay">
            <span class="eyebrow">Una sola comunidad</span>
            <h2>
                El respeto por la vida<br>
                nos hace mejores.
            </h2>
            <p>
                La protección animal es una responsabilidad compartida.
            </p>
        </div>

        <div class="photo-band-stamp">
            CARRIZAL<br>
            <span>CON AMOR</span> 
        </div>
    </section>

    {{-- INVITACIÓN --}}
    @if(isset($publicCampaigns) && $publicCampaigns->isNotEmpty())
    <section class="request-section" id="campanas-publicas">
      <div class="section-heading"><span class="eyebrow">PARTICIPA CON NOSOTROS</span><h2>Próximas campañas</h2><p>Conoce las jornadas y actividades de Protección Animal en Carrizal.</p></div>
      <div class="public-campaign-grid">
      @foreach($publicCampaigns as $campaign)
        <article style="background:#fff;border:1px solid #e9edf3;border-radius:16px;overflow:hidden;box-shadow:0 8px 24px #20324b0a">
          @if($campaign->imagen_path)<img class="public-campaign-image" src="{{ asset('storage/'.$campaign->imagen_path) }}" alt="Flyer de {{ $campaign->tipo }}">@endif
          <div style="padding:18px"><span style="display:inline-block;border-radius:20px;background:#fceaf2;color:#d94383;padding:5px 10px;font-size:11px;font-weight:700">{{ $campaign->tipo }}</span><h3 style="margin:12px 0 7px">{{ $campaign->titulo }}</h3><p style="font-size:13px;color:#69768a;line-height:1.6">{{ $campaign->descripcion }}</p><p style="font-size:12px;color:#34445b"> {{ $campaign->fecha_inicio?->format('d/m/Y') }} @if($campaign->hora) · {{ $campaign->hora }}@endif<br> {{ $campaign->ubicacion }}</p></div>
        </article>
      @endforeach
      </div>
    </section>
    @endif

    <section class="request-section legal-animal-section" id="marco-legal">
      <div class="section-heading"><span class="eyebrow">MARCO NORMATIVO</span><h2>La protección animal es un deber compartido</h2><p>La atención de casos y los trámites municipales se orientan por las normas nacionales y locales aplicables. Esta síntesis es informativa y no sustituye el texto oficial vigente.</p></div>
      <div class="public-campaign-grid legal-cards">
        <article class="legal-card"><span class="eyebrow">VENEZUELA · GACETA 39.338</span><h3>Ley para la Protección de la Fauna Doméstica Libre y en Cautiverio</h3><p>Establece normas de protección, control y bienestar; incluye obligaciones de cuidado, alimentación, prevención sanitaria y prevención del maltrato y abandono.</p><a href="https://faolex.fao.org/docs/pdf/ven92190.pdf" target="_blank" rel="noopener noreferrer">Consultar texto de la ley ↗</a></article>
        <article class="legal-card"><span class="eyebrow">CONSTITUCIÓN · ART. 127</span><h3>Protección del ambiente</h3><p>Reconoce el derecho y deber de proteger el ambiente y conservarlo para las generaciones presentes y futuras, marco relacionado con la protección de los seres vivos y sus entornos.</p><a href="https://www.oas.org/dil/esp/constitucion_venezuela.pdf" target="_blank" rel="noopener noreferrer">Consultar Constitución ↗</a></article>
        <article class="legal-card"><span class="eyebrow">MUNICIPIO CARRIZAL · GACETA 105/2020</span><h3>Ordenanza para la Protección de los Animales</h3><p>La ordenanza municipal contempla trato humanitario, deberes de propietarios y tenedores, prevención del abandono, medidas sanitarias, inspección de establecimientos y sanciones.</p><a href="https://es.scribd.com/document/732181848/Ordenanza-Carrizal" target="_blank" rel="noopener noreferrer">Consultar copia publicada de la ordenanza ↗</a></article>
      </div>
    </section>

</main>

{{-- PIE DE PÁGINA --}}
<footer class="site-footer" id="contacto">

    <div class="footer-top">

        <div class="footer-brand">

            <a class="footer-logos" href="{{ route('home') }}" aria-label="Inicio">
                <img
                    src="{{ asset('images/p_animal.png') }}"
                    alt="Dirección de Protección Animal"
                    class="footer-logo-animal"
                >

                <img
                    src="{{ asset('images/carrizal.png') }}"
                    alt="Alcaldía de Carrizal"
                    class="footer-logo-alcaldia"
                >
            </a>

            <p>
                Promoviendo el respeto, la protección y el bienestar animal
                en nuestro municipio.
            </p>
        </div>

        <div class="footer-column">
            <h4>Explora</h4>
            <a href="#campanas">Campañas</a>
            <a href="#solicitudes">Solicitudes</a>
            <a href="{{ route('login') }}">Iniciar sesión</a>
            <a href="{{ route('register') }}">Crear cuenta</a>
        </div>

        <div class="footer-column">
            <h4>Contacto</h4>

            <p>
                <span>⌖</span>
                Alcaldía del Municipio Carrizal,<br>
                Estado Miranda, Venezuela
            </p>

            <p>
                <span>✉</span>
                proteccionanimal@alcaldiacarrizal.gob.ve
            </p>

            <p>
                <span>◷</span>
                Atención: lunes a viernes
            </p>
        </div>

        <div class="footer-cta">
            <span class="eyebrow">Hagamos la diferencia</span>

            <h3>
                El bienestar animal<br>
                nos une.
            </h3>

            <a href="{{ route('register') }}" class="footer-link">
                Participa con nosotros ↗
            </a>
        </div>

    </div>

    <div class="footer-bottom">
        <span>
            © {{ date('Y') }} Alcaldía de Carrizal · Dirección de Protección Animal
        </span>

        <div>
            <a href="{{ route('legal.policies') }}#privacidad" target="_blank" rel="noopener">Privacidad</a>
            <a href="{{ route('legal.policies') }}#terminos" target="_blank" rel="noopener">Términos y condiciones</a>
        </div>
    </div>

</footer>

@endsection
