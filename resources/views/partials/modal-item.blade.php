{{-- Ventana para crear o editar una tarea / evento. La controla public/js/memento.js --}}
<div class="modal fade" id="modal-item" tabindex="-1" aria-labelledby="modal-item-titulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" id="form-item" novalidate>
            <div class="modal-header">
                <div>
                    <h2 class="modal-title fs-5" id="modal-item-titulo">Nueva tarea</h2>
                    <p class="mb-0 small text-muted-memento">Guarda lo importante en tu agenda.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body d-grid gap-3">
                <input type="hidden" id="item-id">

                {{-- Selector Tarea / Evento --}}
                <div class="btn-group" role="group" aria-label="Tipo de elemento">
                    <input type="radio" class="btn-check" name="tipo" id="tipo-tarea" value="tarea" checked>
                    <label class="btn btn-outline-memento" for="tipo-tarea">Tarea</label>
                    <input type="radio" class="btn-check" name="tipo" id="tipo-evento" value="evento">
                    <label class="btn btn-outline-memento" for="tipo-evento">Evento</label>
                </div>

                <div>
                    <label for="item-titulo" class="form-label">Título</label>
                    <input type="text" class="form-control" id="item-titulo" maxlength="150" required>
                </div>

                <div>
                    <label for="item-descripcion" class="form-label">Notas</label>
                    <textarea class="form-control" id="item-descripcion" rows="3" maxlength="2000"></textarea>
                </div>

                <div class="row g-3">
                    <div class="col-sm-6">
                        <label for="item-categoria" class="form-label">Categoría</label>
                        <select class="form-select" id="item-categoria">
                            @foreach (config('memento.categorias') as $valor => $texto)
                                <option value="{{ $valor }}">{{ $texto }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label for="item-prioridad" class="form-label">Prioridad</label>
                        <select class="form-select" id="item-prioridad">
                            @foreach (config('memento.prioridades') as $valor => $texto)
                                <option value="{{ $valor }}" @selected($valor === 'normal')>{{ $texto }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Campos que solo aplican a eventos --}}
                <div class="row g-3 d-none" id="campos-evento">
                    <div class="col-sm-6">
                        <label for="item-inicia" class="form-label">Inicio</label>
                        <input type="datetime-local" class="form-control" id="item-inicia">
                    </div>
                    <div class="col-sm-6">
                        <label for="item-termina" class="form-label">Fin</label>
                        <input type="datetime-local" class="form-control" id="item-termina">
                    </div>
                </div>

                {{-- Campo que solo aplica a tareas --}}
                <div id="campos-tarea">
                    <label for="item-vence" class="form-label">Fecha límite <span class="text-muted-memento fw-normal">(opcional)</span></label>
                    <input type="datetime-local" class="form-control" id="item-vence">
                </div>

                <div>
                    <label for="item-recordatorio" class="form-label">Recordatorio <span class="text-muted-memento fw-normal">(opcional)</span></label>
                    <input type="datetime-local" class="form-control" id="item-recordatorio">
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-memento" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="item-guardar">Agregar a mi agenda</button>
            </div>
        </form>
    </div>
</div>
