@extends('layouts.guest')

@section('titulo', 'Iniciar sesión')
@section('encabezado', 'Te damos la bienvenida')
@section('subtitulo', 'Entra para ver tu agenda.')

@section('contenido')
    @include('auth._google')

    <form method="POST" action="{{ url('/login') }}" class="d-grid gap-3" novalidate>
        @csrf

        <div>
            <label for="email" class="form-label">Correo electrónico</label>
            <div class="campo-icono">
                <i class="fa-solid fa-envelope"></i>
                <input id="email" name="email" type="email" class="form-control" autocomplete="email"
                       value="{{ old('email') }}" placeholder="tu@correo.com" required autofocus>
            </div>
        </div>

        <div>
            <div class="d-flex justify-content-between align-items-center">
                <label for="password" class="form-label mb-2">Contraseña</label>
                <a href="{{ route('password.request') }}" class="enlace-pequeno">¿La olvidaste?</a>
            </div>
            <div class="campo-icono">
                <i class="fa-solid fa-lock"></i>
                <input id="password" name="password" type="password" class="form-control campo-con-boton"
                       autocomplete="current-password" placeholder="Tu contraseña" required>
                <button type="button" class="btn-ver-clave" data-ver-clave="password" aria-label="Mostrar contraseña">
                    <i class="fa-solid fa-eye"></i>
                </button>
            </div>
        </div>

        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="recordar" id="recordar" value="1">
            <label class="form-check-label text-muted-memento" for="recordar">Mantener mi sesión iniciada</label>
        </div>

        <button type="submit" class="btn btn-primary btn-lg-memento">
            Iniciar sesión <i class="fa-solid fa-arrow-right ms-auto"></i>
        </button>
    </form>

    <p class="text-center text-muted-memento mt-4 mb-0">
        ¿Aún no tienes cuenta? <a href="{{ route('registro') }}">Regístrate</a>
    </p>
@endsection
