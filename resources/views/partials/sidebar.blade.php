{{--
    Menú lateral. Se incluye dos veces en el layout:
    una fija (pantallas grandes) y otra dentro del offcanvas (móvil).
    Variables: $contadores (total_tareas, pendientes) y $esMovil (bool).
--}}
@php
    $total = (int) $contadores->total_tareas;
    $pendientes = (int) $contadores->pendientes;
    $porcentaje = $total > 0 ? round((($total - $pendientes) / $total) * 100) : 0;
    $enlaces = [
        ['ruta' => 'hoy',        'texto' => 'Mi día',            'icono' => 'fa-table-columns'],
        ['ruta' => 'calendario', 'texto' => 'Calendario',        'icono' => 'fa-calendar-days'],
        ['ruta' => 'tareas',     'texto' => 'Tareas',            'icono' => 'fa-list-check'],
        ['ruta' => 'ajustes',    'texto' => 'Perfil y ajustes',  'icono' => 'fa-sliders'],
    ];
@endphp

<div class="menu-cabecera">
    <span class="marca-icono"><i class="fa-solid fa-calendar-days"></i></span>
    <span class="marca-nombre">Memento</span>
    @if ($esMovil)
        <button type="button" class="btn btn-ghost-claro ms-auto" data-bs-dismiss="offcanvas" aria-label="Cerrar menú">
            <i class="fa-solid fa-xmark"></i>
        </button>
    @endif
</div>

<p class="menu-titulo">Tu espacio</p>
<nav class="menu-nav" aria-label="Navegación principal">
    @foreach ($enlaces as $enlace)
        <a href="{{ route($enlace['ruta']) }}"
           class="menu-enlace {{ request()->routeIs($enlace['ruta']) ? 'activo' : '' }}"
           @if (request()->routeIs($enlace['ruta'])) aria-current="page" @endif>
            <i class="fa-solid {{ $enlace['icono'] }}"></i>
            <span>{{ $enlace['texto'] }}</span>
            @if ($enlace['ruta'] === 'tareas')
                <span class="menu-contador js-contador-tareas" @if ($pendientes === 0) hidden @endif>{{ $pendientes }}</span>
            @endif
        </a>
    @endforeach
</nav>

<div class="menu-pie">
    <div class="menu-progreso">
        <p class="mb-0 fw-medium small">Un paso a la vez</p>
        <p class="mb-0 small menu-progreso-texto">
            <span class="js-pendientes-texto">{{ $pendientes }} {{ $pendientes === 1 ? 'pendiente' : 'pendientes' }}</span> por delante
        </p>
        <div class="progress mt-2" role="progressbar" aria-label="Tareas completadas" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $porcentaje }}">
            <div class="progress-bar js-progreso" style="width: {{ $porcentaje }}%"></div>
        </div>
    </div>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="menu-enlace w-100 border-0 bg-transparent">
            <i class="fa-solid fa-right-from-bracket"></i> <span>Cerrar sesión</span>
        </button>
    </form>
</div>
