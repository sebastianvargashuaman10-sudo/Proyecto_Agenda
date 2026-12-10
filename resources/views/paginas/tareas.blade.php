@extends('layouts.app')

@section('titulo', 'Mis tareas')
@section('pagina', 'Mis tareas')

@push('estilos')
    <link href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
@endpush

@section('contenido')
    <div class="encabezado-pagina">
        <div>
            <p class="text-muted-memento mb-1">Una cosa a la vez</p>
            <h2 class="titulo-grande">Mis tareas</h2>
            <p class="text-muted-memento mt-2 mb-0" id="tareas-resumen">&nbsp;</p>
        </div>
        <button type="button" class="btn btn-primary" data-accion="nueva-tarea"><i class="fa-solid fa-plus"></i> Nueva tarea</button>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <div class="grupo-segmentado" role="group" aria-label="Filtrar tareas">
            <button type="button" class="btn btn-sm" data-filtro="all" aria-pressed="true">Todas</button>
            <button type="button" class="btn btn-sm" data-filtro="open" aria-pressed="false">Pendientes</button>
            <button type="button" class="btn btn-sm" data-filtro="done" aria-pressed="false">Completadas</button>
        </div>
        {{-- Buscador propio en móvil (en pantallas grandes se usa el de la barra superior) --}}
        <input type="search" id="buscar-tareas" class="form-control ms-auto d-md-none" placeholder="Buscar tareas"
               aria-label="Buscar tareas" value="{{ $buscar }}">
    </div>

    <div class="panel panel-tabla">
        <div class="table-responsive">
            <table id="tabla-tareas" class="table align-middle w-100">
                <thead>
                    <tr>
                        <th class="col-check"><span class="visually-hidden">Completada</span></th>
                        <th>Tarea</th>
                        <th class="d-none d-md-table-cell">Categoría</th>
                        <th class="d-none d-sm-table-cell">Prioridad</th>
                        <th class="d-none d-sm-table-cell">Fecha límite</th>
                        <th class="col-acciones"><span class="visually-hidden">Acciones</span></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
    {{-- DataTables necesita jQuery. Es lo único de la app que lo usa. --}}
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
    <script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.min.js"></script>
    <script>window.MEMENTO.buscarInicial = @json($buscar);</script>
    <script src="{{ asset('js/tareas.js') }}"></script>
@endpush
