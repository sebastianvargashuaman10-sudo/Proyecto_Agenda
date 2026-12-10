@php
    $usuario = auth()->user();
    $tema = $usuario->theme;
    $contadores = \Illuminate\Support\Facades\DB::select('CALL sp_agenda_contadores(?)', [$usuario->id])[0];
    $inicial = mb_strtoupper(mb_substr($usuario->name, 0, 1)) ?: 'M';
    $fechaHoy = \Illuminate\Support\Str::ucfirst(\Carbon\Carbon::now($usuario->timezone)->locale('es')->translatedFormat('l, j \d\e F \d\e Y'));

    // Datos que el JavaScript necesita (se leen desde window.Memento)
    $configuracion = [
        'csrf'       => csrf_token(),
        'timezone'   => $usuario->timezone,
        'avisos'     => (bool) $usuario->avisos_navegador,
        'categorias' => config('memento.categorias'),
        'rutas'      => [
            'login'          => route('login'),
            'agenda'         => url('/api/agenda'),
            'hoy'            => route('api.hoy'),
            'tareas'         => route('api.tareas'),
            'recordatorios'  => route('api.recordatorios'),
            'perfil'         => route('api.perfil.actualizar'),
            'perfilTema'     => route('api.perfil.tema'),
            'perfilAvisos'   => route('api.perfil.avisos'),
            'paginaTareas'   => route('tareas'),
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="es" class="{{ $tema === 'dark' ? 'dark' : ($tema === 'colorblind' ? 'colorblind' : '') }}" data-bs-theme="{{ $tema === 'dark' ? 'dark' : 'light' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('titulo') · Memento</title>
    <meta name="description" content="Organiza tu día, tus tareas y tus eventos en una agenda personal segura y sencilla.">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/simple-notify@1.0.6/dist/simple-notify.css" rel="stylesheet">
    @stack('estilos')
    <link href="{{ asset('css/memento.css') }}" rel="stylesheet">
</head>
<body>
<div class="app">

    {{-- Menú lateral fijo (pantallas grandes) --}}
    <aside class="menu-lateral">
        @include('partials.sidebar', ['contadores' => $contadores, 'esMovil' => false])
    </aside>

    <main class="app-principal">
        {{-- Barra superior --}}
        <header class="barra-superior">
            <div class="barra-titulo">
                <p class="barra-fecha">{{ $fechaHoy }}</p>
                <h1 class="barra-pagina">@yield('pagina')</h1>
            </div>

            <form class="barra-buscar d-none d-md-block" action="{{ route('tareas') }}" method="GET" role="search" id="form-buscar">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" name="buscar" id="buscar-global" class="form-control" placeholder="Buscar en tu agenda"
                       aria-label="Buscar en tu agenda" value="{{ request()->routeIs('tareas') ? request('buscar') : '' }}">
            </form>

            {{-- Campana de avisos --}}
            <div class="dropdown">
                <button type="button" class="btn btn-outline-memento btn-icono position-relative" id="campana-boton"
                        data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Notificaciones">
                    <i class="fa-regular fa-bell"></i>
                    <span class="campana-contador" id="campana-contador" hidden>0</span>
                </button>
                <div class="dropdown-menu dropdown-menu-end campana-panel">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div>
                            <p class="fw-semibold mb-0">Próximos avisos</p>
                            <p class="small text-muted-memento mb-0">Recordatorios para las próximas 24 horas</p>
                        </div>
                        <button type="button" class="btn btn-ghost btn-icono" id="campana-cerrar" aria-label="Cerrar notificaciones">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                    <div id="campana-lista" class="campana-lista"></div>
                    <p class="small text-muted-memento border-top pt-2 mb-0">Los avisos del navegador funcionan mientras Memento está abierto.</p>
                </div>
            </div>

            <a href="{{ route('ajustes') }}" class="barra-perfil d-none d-sm-flex">
                @if ($usuario->avatar)
                    <img src="{{ $usuario->avatar }}" alt="" class="avatar" referrerpolicy="no-referrer">
                @else
                    <span class="avatar">{{ $inicial }}</span>
                @endif
                <span class="text-truncate">{{ $usuario->name }}</span>
            </a>
            <a href="{{ route('ajustes') }}" class="btn btn-ghost btn-icono d-sm-none" aria-label="Abrir perfil"><i class="fa-regular fa-user"></i></a>
        </header>

        <section class="contenido">
            @yield('contenido')
        </section>
    </main>
</div>

{{-- Pestaña flotante para abrir el menú en móvil/tablet --}}
<button type="button" class="pestana-menu" data-bs-toggle="offcanvas" data-bs-target="#menu-movil"
        aria-controls="menu-movil" aria-label="Abrir menú">
    <i class="fa-solid fa-bars"></i>
</button>

<div class="offcanvas offcanvas-start menu-lateral menu-movil" tabindex="-1" id="menu-movil" aria-label="Menú principal">
    @include('partials.sidebar', ['contadores' => $contadores, 'esMovil' => true])
</div>

@include('partials.modal-item')

<script>window.Memento = @json($configuracion);</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/simple-notify@1.0.6/dist/simple-notify.min.js"></script>
<script src="{{ asset('js/memento.js') }}"></script>
@stack('scripts')
</body>
</html>
