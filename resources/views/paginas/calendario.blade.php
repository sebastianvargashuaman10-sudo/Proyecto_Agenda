@extends('layouts.app')

@section('titulo', 'Calendario')
@section('pagina', 'Calendario')

@section('contenido')
    <div class="encabezado-pagina">
        <div>
            <p class="text-muted-memento mb-1">Un vistazo a tus planes</p>
            <h2 class="titulo-grande" id="cal-titulo">&nbsp;</h2>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="grupo-segmentado" role="group" aria-label="Vista del calendario">
                <button type="button" class="btn btn-sm" data-modo="day" aria-pressed="false">Día</button>
                <button type="button" class="btn btn-sm" data-modo="week" aria-pressed="false">Semana</button>
                <button type="button" class="btn btn-sm" data-modo="month" aria-pressed="true">Mes</button>
            </div>
            <button type="button" class="btn btn-outline-memento btn-icono" id="cal-anterior" aria-label="Periodo anterior"><i class="fa-solid fa-chevron-left"></i></button>
            <button type="button" class="btn btn-outline-memento" id="cal-hoy">Hoy</button>
            <button type="button" class="btn btn-outline-memento btn-icono" id="cal-siguiente" aria-label="Periodo siguiente"><i class="fa-solid fa-chevron-right"></i></button>
            <button type="button" class="btn btn-primary" data-accion="nuevo-evento"><i class="fa-solid fa-plus"></i> Nuevo evento</button>
        </div>
    </div>

    <div class="panel calendario" aria-live="polite">
        <div class="cal-semana" id="cal-dias-semana"></div>
        <div class="cal-grilla" id="cal-grilla"></div>
    </div>

    <section class="mt-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div>
                <p class="etiqueta-seccion mb-1">Día seleccionado</p>
                <h3 class="h5 fw-semibold mb-0" id="cal-dia-titulo"></h3>
            </div>
            <button type="button" class="btn btn-outline-memento" data-accion="nueva-tarea"><i class="fa-solid fa-plus"></i> Añadir tarea</button>
        </div>
        <div class="panel panel-cuerpo" id="cal-dia-lista"></div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('js/calendario.js') }}"></script>
@endpush
