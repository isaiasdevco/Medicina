<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Sistema académico de gestión clínica: pacientes, médicos y fichas PDF con código QR.">
    <title>Medicina · Gestión clínica</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <style>
        * { box-sizing: border-box; min-width: 0; }
        body { margin: 0; color: #3d4a57; background: #fff; font: 16px/1.6 Inter, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; overflow-x: clip; }
        a { color: #0b5f7a; }
        .wrap { max-width: 1200px; margin: 0 auto; padding: 0 max(4vw, 16px); }
        header { border-bottom: 1px solid #e2e6ea; }
        header .wrap { display: flex; justify-content: space-between; align-items: center; height: 64px; gap: 16px; }
        .brand { display: flex; align-items: center; gap: 10px; font-weight: 600; font-size: 1.05rem; color: #15202b; text-decoration: none; }
        nav { display: flex; gap: 8px; align-items: center; }
        nav a { text-decoration: none; padding: 8px 12px; border-radius: 6px; color: #3d4a57; font-weight: 500; }
        nav a:hover { background: #f6f7f9; }
        nav a.primario { background: #0b5f7a; color: #fff; }
        nav a.primario:hover { background: #084a5f; }
        .hero { padding: clamp(40px, 7vw, 88px) 0 0; }
        .hero .wrap { display: grid; grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); gap: clamp(24px, 5vw, 64px); align-items: center; }
        h1 { color: #15202b; font-size: clamp(2rem, 4.2vw, 3rem); line-height: 1.1; letter-spacing: -.02em; margin: 0 0 16px; font-weight: 700; }
        .intro { font-size: 1.1rem; max-width: 34em; margin: 0 0 28px; }
        .acciones { display: flex; flex-wrap: wrap; gap: 12px; }
        .btn { display: inline-block; padding: 12px 20px; border-radius: 6px; font-weight: 600; text-decoration: none; border: 1px solid #0b5f7a; }
        .btn-primario { background: #0b5f7a; color: #fff; }
        .btn-primario:hover { background: #084a5f; }
        .btn-secundario { color: #0b5f7a; background: #fff; border-color: #c9d2da; }
        button.btn { font: inherit; font-weight: 600; cursor: pointer; }
        .d-inline { display: inline; margin: 0; }
        .nota-demo { margin: 14px 0 0; font-size: .9rem; color: #5b6772; }
        .captura { margin: 0; border: 1px solid #e2e6ea; border-radius: 10px; overflow: hidden; box-shadow: 0 24px 48px -24px rgba(21, 32, 43, .25); background: #f6f7f9; }
        .captura .barra { height: 28px; border-bottom: 1px solid #e2e6ea; display: flex; align-items: center; gap: 6px; padding: 0 12px; background: #fff; }
        .captura .barra i { width: 9px; height: 9px; border-radius: 50%; background: #d3d9df; }
        .captura img { display: block; width: 100%; height: auto; }
        .modulos { padding: clamp(48px, 7vw, 88px) 0; }
        .modulos .wrap { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(230px, 100%), 1fr)); gap: 32px; }
        .modulos article { border-top: 2px solid #15202b; padding-top: 16px; }
        h2 { color: #15202b; font-size: 1.05rem; margin: 0 0 6px; }
        .modulos p { margin: 0; font-size: .95rem; }
        footer { border-top: 1px solid #e2e6ea; padding: 24px 0; font-size: .875rem; color: #6b7785; }
        a:focus-visible { outline: 2px solid #0b5f7a; outline-offset: 3px; }
        @media (max-width: 820px) { .hero .wrap { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<header>
    <div class="wrap">
        <a class="brand" href="{{ route('welcome') }}"><img src="{{ asset('images/logo.svg') }}" alt="" width="30" height="30"> Medicina</a>
        <nav aria-label="Acceso">
            @auth
                <a class="primario" href="{{ route('home') }}">Ir al panel</a>
            @else
                <a href="{{ route('login') }}">Iniciar sesión</a>
                <a class="primario" href="{{ route('register') }}">Registrarse</a>
            @endauth
        </nav>
    </div>
</header>
<main>
    <section class="hero">
        <div class="wrap">
            <div>
                <h1>Pacientes y médicos, en un solo lugar.</h1>
                <p class="intro">Registro de pacientes, agenda de citas, asignación de médicos y fichas clínicas para el personal autorizado.</p>
                <div class="acciones">
                    @if(config('app.demo') && auth()->guest())
                        <form method="POST" action="{{ route('demo.login') }}" class="d-inline">
                            @csrf
                            <button class="btn btn-primario" type="submit">Probar con cuenta demo</button>
                        </form>
                        <a class="btn btn-secundario" href="{{ route('login') }}">Iniciar sesión</a>
                    @else
                        <a class="btn btn-primario" href="{{ route('home') }}">Acceder al sistema</a>
                        @guest<a class="btn btn-secundario" href="{{ route('register') }}">Crear una cuenta</a>@endguest
                    @endif
                </div>
                @if(config('app.demo') && auth()->guest())
                    <p class="nota-demo">Entra sin registrarte. La cuenta demo usa pacientes, médicos y citas ficticios.</p>
                @endif
            </div>
            <figure class="captura">
                <div class="barra" aria-hidden="true"><i></i><i></i><i></i></div>
                <img src="{{ asset('images/captura-panel.jpg') }}" alt="Panel principal con la agenda del día, la actividad de citas y los totales de pacientes y médicos" width="800" height="523">
            </figure>
        </div>
    </section>
    <section class="modulos" aria-label="Módulos">
        <div class="wrap">
            <article><h2>Pacientes</h2><p>Ficha con edad, grupo sanguíneo, contacto, alergias e historial de citas. Buscador y exportación CSV.</p></article>
            <article><h2>Agenda de citas</h2><p>Citas por día, estado y médico, con notas de atención y control de horarios duplicados.</p></article>
            <article><h2>Documentos</h2><p>Fichas PDF y códigos QR cuyos enlaces requieren acceso autorizado.</p></article>
            <article><h2>Panel principal</h2><p>Agenda del día, actividad de los últimos meses, pacientes por edad y médicos por especialidad.</p></article>
        </div>
    </section>
</main>
<footer><div class="wrap">Proyecto académico de demostración. Use exclusivamente datos ficticios.</div></footer>
</body>
</html>
