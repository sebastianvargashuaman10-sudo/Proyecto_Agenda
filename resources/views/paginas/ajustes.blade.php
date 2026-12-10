@extends('layouts.app')

@section('titulo', 'Perfil y ajustes')
@section('pagina', 'Perfil y ajustes')

@section('contenido')
    <div class="mb-4">
        <p class="text-muted-memento mb-1">Tu cuenta y tus preferencias</p>
        <h2 class="titulo-grande">Perfil y ajustes</h2>
    </div>

    <div class="ajustes">
        {{-- Perfil --}}
        <section class="ajuste">
            <div class="ajuste-cabecera">
                <span class="ajuste-icono ajuste-icono-secundario"><i class="fa-regular fa-user"></i></span>
                <div>
                    <h3 class="h6 fw-semibold mb-1">Tu perfil</h3>
                    <p class="small text-muted-memento mb-0">La información que aparece en tu agenda</p>
                </div>
            </div>
            <form id="form-perfil" class="row g-3 mt-2" novalidate>
                <div class="col-sm-6">
                    <label for="perfil-nombre" class="form-label">Nombre visible</label>
                    <input id="perfil-nombre" type="text" class="form-control" maxlength="80" value="{{ auth()->user()->name }}" required>
                </div>
                <div class="col-sm-6">
                    <label for="perfil-correo" class="form-label">Correo electrónico</label>
                    <input id="perfil-correo" type="email" class="form-control" value="{{ auth()->user()->email }}" readonly>
                </div>
                <div class="col-12">
                    <label for="perfil-zona" class="form-label">Zona horaria</label>
                    <select id="perfil-zona" class="form-select">
                        @foreach (config('memento.zonas_horarias') as $valor => $texto)
                            <option value="{{ $valor }}" @selected(auth()->user()->timezone === $valor)>{{ $texto }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary" id="perfil-guardar">Guardar perfil</button>
                </div>
            </form>
        </section>

        {{-- Apariencia --}}
        <section class="ajuste">
            <div class="ajuste-cabecera">
                <span class="ajuste-icono ajuste-icono-acento"><i class="fa-regular fa-sun"></i></span>
                <div>
                    <h3 class="h6 fw-semibold mb-1">Apariencia</h3>
                    <p class="small text-muted-memento mb-0">Elige cómo quieres ver Memento</p>
                </div>
            </div>
            <div class="opciones-tema mt-3" role="group" aria-label="Tema de color">
                @foreach (config('memento.temas') as $valor => $texto)
                    <button type="button" class="btn opcion-tema" data-tema="{{ $valor }}" aria-pressed="{{ auth()->user()->theme === $valor ? 'true' : 'false' }}">
                        <span class="tema-muestra tema-muestra-{{ $valor }}" aria-hidden="true"></span>
                        {{ $texto }}
                    </button>
                @endforeach
            </div>
            <p class="small text-muted-memento mt-3 mb-0">El modo accesible refuerza el contraste y distingue categorías con formas y etiquetas, no solo con color.</p>
        </section>

        {{-- Avisos --}}
        <section class="ajuste">
            <div class="ajuste-cabecera">
                <span class="ajuste-icono ajuste-icono-primario"><i class="fa-regular fa-bell"></i></span>
                <div>
                    <h3 class="h6 fw-semibold mb-1">Avisos</h3>
                    <p class="small text-muted-memento mb-0">Recordatorios mientras la agenda está abierta</p>
                </div>
            </div>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-3">
                <div>
                    <p class="fw-medium small mb-1">Avisos del navegador</p>
                    <p class="small text-muted-memento mb-0">Se mostrarán en tu dispositivo cuando llegue un recordatorio.</p>
                </div>
                <button type="button" class="btn btn-outline-memento" id="avisos-boton">Activar avisos</button>
            </div>
        </section>

        {{-- Sesión --}}
        <section class="ajuste ajuste-sesion">
            <div class="ajuste-cabecera">
                <span class="ajuste-icono ajuste-icono-neutro"><i class="fa-solid fa-right-from-bracket"></i></span>
                <div>
                    <h3 class="h6 fw-semibold mb-1">Sesión</h3>
                    <p class="small text-muted-memento mb-0">Tu agenda se guarda automáticamente en tu cuenta.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button type="submit" class="btn btn-outline-memento">Cerrar sesión</button>
            </form>
        </section>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/ajustes.js') }}"></script>
@endpush
