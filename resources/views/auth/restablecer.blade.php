@extends('layouts.guest')

@section('titulo', 'Nueva contraseña')
@section('encabezado', 'Crea una nueva contraseña')
@section('subtitulo', 'Elige una contraseña segura que puedas recordar.')

@section('contenido')
    <form method="POST" action="{{ route('password.update') }}" class="d-grid gap-3" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="email" class="form-label">Correo electrónico</label>
            <input id="email" name="email" type="email" class="form-control" value="{{ old('email', $email) }}" required>
        </div>

        <div>
            <label for="password" class="form-label">Nueva contraseña</label>
            <div class="campo-icono">
                <i class="fa-solid fa-lock"></i>
                <input id="password" name="password" type="password" class="form-control campo-con-boton"
                       autocomplete="new-password" placeholder="Mínimo 8 caracteres, con letras y números" required autofocus>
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

        <button type="submit" class="btn btn-primary btn-lg-memento">
            Guardar contraseña <i class="fa-solid fa-arrow-right ms-auto"></i>
        </button>
    </form>
@endsection
