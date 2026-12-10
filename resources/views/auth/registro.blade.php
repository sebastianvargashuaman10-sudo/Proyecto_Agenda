@extends('layouts.guest')

@section('titulo', 'Crear cuenta')
@section('encabezado', 'Crea tu cuenta')
@section('subtitulo', 'Empieza a organizar tu día en un minuto.')

@section('contenido')
    @include('auth._google')

    <form method="POST" action="{{ url('/registro') }}" class="d-grid gap-3" novalidate>
        @csrf

        <div>
            <label for="name" class="form-label">Nombre visible</label>
            <input id="name" name="name" type="text" class="form-control" autocomplete="name"
                   value="{{ old('name') }}" placeholder="Cómo te llamamos" required autofocus>
        </div>

        <div>
            <label for="email" class="form-label">Correo electrónico</label>
            <div class="campo-icono">
                <i class="fa-solid fa-envelope"></i>
                <input id="email" name="email" type="email" class="form-control" autocomplete="email"
                       value="{{ old('email') }}" placeholder="tu@correo.com" required>
            </div>
        </div>

        <div>
            <label for="password" class="form-label">Contraseña</label>
            <div class="campo-icono">
                <i class="fa-solid fa-lock"></i>
                <input id="password" name="password" type="password" class="form-control campo-con-boton"
                       autocomplete="new-password" placeholder="Mínimo 8 caracteres, con letras y números" required>
                <button type="button" class="btn-ver-clave" data-ver-clave="password" aria-label="Mostrar contraseña">
                    <i class="fa-solid fa-eye"></i>
                </button>
            </div>
        </div>

        <div>
            <label for="password_confirmation" class="form-label">Confirmar contraseña</label>
            <input id="password_confirmation" name="password_confirmation" type="password" class="form-control"
                   autocomplete="new-password" placeholder="Escríbela de nuevo" required>
        </div>

        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="recordar" id="recordar" value="1" checked>
            <label class="form-check-label text-muted-memento" for="recordar">Mantener mi sesión iniciada</label>
        </div>

        <button type="submit" class="btn btn-primary btn-lg-memento">
            Crear cuenta <i class="fa-solid fa-arrow-right ms-auto"></i>
        </button>
    </form>

    <p class="text-center text-muted-memento mt-4 mb-0">
        ¿Ya tienes cuenta? <a href="{{ route('login') }}">Inicia sesión</a>
    </p>
@endsection
