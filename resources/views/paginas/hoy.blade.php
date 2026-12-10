@extends('layouts.app')

@section('titulo', 'Mi día')
@section('pagina', 'Mi día')

@section('contenido')
    <div class="encabezado-pagina">
        <div>
            <p class="text-muted-memento mb-1">Hola, {{ $primerNombre }}</p>
            <h2 class="titulo-grande">Tu día, claro y tranquilo.</h2>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline-memento" data-accion="nueva-tarea"><i class="fa-solid fa-plus"></i> Nueva tarea</button>
            <button type="button" class="btn btn-primary" data-accion="nuevo-evento"><i class="fa-solid fa-calendar-plus"></i> Nuevo evento</button>
        </div>
    </div>

    {{-- Tarjetas de resumen --}}
    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <div class="estadistica">
                <p class="etiqueta-seccion">En tu agenda hoy</p>
                <p class="estadistica-numero" id="stat-hoy">--</p>
                <p class="small text-muted-memento mb-0">eventos y tareas</p>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="estadistica">
                <p class="etiqueta-seccion">Pendientes</p>
                <p class="estadistica-numero" id="stat-pendientes">--</p>
                <p class="small text-muted-memento mb-0">tareas por completar</p>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="estadistica estadistica-destacada">
                <p class="etiqueta-seccion">Próximo recordatorio</p>
                <p class="estadistica-texto" id="stat-proximo">Sin avisos</p>
                <p class="small mb-0 opacity-75" id="stat-proximo-hora">Todo en calma por ahora</p>
            </div>
        </div>
    </div>

    <div class="row g-4 align-items-start">
        {{-- Lista de hoy --}}
        <div class="col-xl-8">
            <section class="panel">
                <div class="panel-cabecera">
                    <div>
                        <h3 class="h6 fw-semibold mb-1">Hoy</h3>
                        <p class="small text-muted-memento mb-0">Tu agenda en orden</p>
                    </div>
                    <a href="{{ route('calendario') }}" class="btn btn-ghost">Ver calendario <i class="fa-solid fa-chevron-right"></i></a>
                </div>
                <div class="panel-cuerpo" id="lista-hoy">
                    <p class="text-center text-muted-memento py-5 mb-0">Cargando tu agenda…</p>
                </div>
            </section>
        </div>

        <div class="col-xl-4 d-grid gap-4">
            <section class="panel panel-lateral">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="etiqueta-seccion mb-1">Por hacer</p>
                        <h3 class="h6 fw-semibold mb-0">Tus tareas</h3>
                    </div>
                    <a href="{{ route('tareas') }}" class="btn btn-ghost btn-icono" aria-label="Ver todas las tareas" title="Ver todas las tareas">
                        <i class="fa-solid fa-ellipsis"></i>
                    </a>
                </div>
                <div id="lista-tareas" class="mt-2"></div>
                <button type="button" class="btn btn-outline-memento w-100 mt-3" data-accion="nueva-tarea">
                    <i class="fa-solid fa-plus"></i> Agregar tarea
                </button>
            </section>

            <section class="nota-amable">
                <p class="etiqueta-seccion mb-2">Un recordatorio amable</p>
                <p class="fs-5 fw-medium mb-2">No todo tiene que resolverse hoy.</p>
                <p class="small mb-0 opacity-75">Organiza lo importante y deja espacio para ti.</p>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/hoy.js') }}"></script>
@endpush
