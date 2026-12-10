<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo') · Memento</title>
    <meta name="description" content="Organiza tu día, tus tareas y tus eventos en una agenda personal segura y sencilla.">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('css/memento.css') }}" rel="stylesheet">
</head>
<body class="pagina-auth">
<main class="auth-grid">

    {{-- Panel azul decorativo (solo en pantallas grandes) --}}
    <aside class="auth-showcase d-none d-lg-flex">
        <div class="auth-marca">
            <span class="marca-icono marca-icono-grande"><i class="fa-solid fa-calendar-days"></i></span>
            <span class="marca-nombre">Memento</span>
        </div>

        <div class="auth-mensaje">
            <p class="auth-etiqueta"><i class="fa-solid fa-wand-magic-sparkles"></i> MI AGENDA PERSONAL</p>
            <h1>Tus días, a tu manera.</h1>
            <p class="auth-texto">Un espacio tranquilo para tus planes, pendientes y todo lo que no quieres olvidar.</p>
            <div class="auth-paleta" aria-hidden="true">
                <span style="width:3.5rem; background:var(--accent)"></span>
                <span style="width:2.25rem; background:var(--secondary)"></span>
                <span style="width:1.5rem; background:color-mix(in oklab, var(--primary-foreground) 70%, transparent)"></span>
            </div>
        </div>

        <div class="auth-pie">
            <span>HECHO PARA TU DÍA A DÍA</span>
            <span>01 — 04</span>
        </div>
        <div class="auth-orbita auth-orbita-1" aria-hidden="true"></div>
        <div class="auth-orbita auth-orbita-2" aria-hidden="true"></div>
    </aside>

    {{-- Formulario --}}
    <section class="auth-panel">
        <div class="auth-caja">
            <div class="auth-marca-movil d-lg-none">
                <span class="marca-icono marca-icono-primario"><i class="fa-solid fa-calendar-days"></i></span>
                <span class="marca-nombre">Memento</span>
            </div>

            <div class="mb-4">
                <p class="etiqueta-seccion mb-2">Tu agenda, contigo</p>
                <h2 class="auth-titulo">@yield('encabezado')</h2>
                <p class="text-muted-memento mb-0">@yield('subtitulo')</p>
            </div>

            @if (session('estado'))
                <div class="aviso-auth aviso-ok" role="status"><i class="fa-solid fa-check"></i><span>{{ session('estado') }}</span></div>
            @endif
            @if ($errors->any())
                <div class="aviso-auth aviso-error" role="alert"><i class="fa-solid fa-circle-exclamation"></i><span>{{ $errors->first() }}</span></div>
            @endif

            @yield('contenido')

            <p class="auth-privacidad"><i class="fa-solid fa-lock"></i> Tus datos personales se mantienen privados.</p>
        </div>
    </section>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/auth.js') }}"></script>
</body>
</html>
