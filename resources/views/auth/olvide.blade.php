@extends('layouts.guest')

@section('titulo', 'Recuperar contraseña')
@section('encabezado', 'Recupera tu acceso')
@section('subtitulo', 'Te enviaremos un enlace para crear una nueva contraseña.')

@section('contenido')
    <form method="POST" action="{{ route('password.email') }}" class="d-grid gap-3" novalidate>
        @csrf

        <div>
            <label for="email" class="form-label">Correo electrónico</label>
            <div class="campo-icono">
                <i class="fa-solid fa-envelope"></i>
                <input id="email" name="email" type="email" class="form-control" autocomplete="email"
                       value="{{ old('email') }}" placeholder="tu@correo.com" required autofocus>
            </div>
        </div>

        <button type="submit" class="btn btn-primary btn-lg-memento">
            Enviar enlace <i class="fa-solid fa-arrow-right ms-auto"></i>
        </button>
    </form>

    <p class="text-center text-muted-memento mt-4 mb-0">
        ¿Recordaste tu contraseña? <a href="{{ route('login') }}">Volver al acceso</a>
    </p>
@endsection
