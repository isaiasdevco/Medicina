<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('titulo') · Medicina</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; background: #eceef0; color: #353e46; font: 16px/1.55 "Segoe UI", system-ui, -apple-system, Roboto, Arial, sans-serif; }
        main { width: 100%; max-width: 460px; background: #fff; border: 1px solid #d9dee2; border-radius: 3px; }
        header { display: flex; align-items: center; gap: 10px; padding: 14px 20px; border-bottom: 1px solid #d9dee2; background: #f5f6f7; font-weight: 600; color: #1a2127; }
        .contenido { padding: 24px 20px; }
        .codigo { margin: 0 0 4px; font: 500 .8rem "Cascadia Mono", Consolas, monospace; color: #66717b; }
        h1 { margin: 0 0 8px; font-size: 1.3rem; color: #1a2127; }
        p { margin: 0 0 20px; }
        .acciones { display: flex; flex-wrap: wrap; gap: 8px; }
        a.btn { display: inline-block; padding: 8px 14px; border-radius: 3px; font-weight: 500; font-size: .9rem; text-decoration: none; border: 1px solid #c9d0d6; color: #1a2127; background: #fff; }
        a.btn-principal { background: #0d5c75; border-color: #0d5c75; color: #fff; }
        a.btn:hover { filter: brightness(.95); }
    </style>
</head>
<body>
<main>
    <header><img src="{{ asset('images/logo.svg') }}" alt="" width="24" height="24"> Medicina</header>
    <div class="contenido">
        <p class="codigo">Error @yield('codigo')</p>
        <h1>@yield('titulo')</h1>
        <p>@yield('mensaje')</p>
        <div class="acciones">
            @hasSection('sin_sesion')
                {{-- Errores del servidor: no se consulta la sesión, que podría ser la causa del fallo. --}}
                <a class="btn btn-principal" href="{{ url('/') }}">Página de inicio</a>
            @else
                @auth
                    <a class="btn btn-principal" href="{{ url('/home') }}">Ir al panel principal</a>
                @else
                    <a class="btn btn-principal" href="{{ url('/login') }}">Iniciar sesión</a>
                @endauth
                <a class="btn" href="{{ url('/') }}">Página de inicio</a>
            @endif
        </div>
    </div>
</main>
</body>
</html>
