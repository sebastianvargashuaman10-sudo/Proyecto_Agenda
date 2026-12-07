<?php

namespace App\Http\Controllers;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as ReglaPassword;
use Illuminate\View\View;

/** Recuperación de contraseña con el sistema de enlaces de Laravel. */
class PasswordController extends Controller
{
    public function mostrarOlvide(): View
    {
        return view('auth.olvide');
    }

    public function enviarEnlace(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']], [
            'email.required' => 'Escribe tu correo electrónico.',
            'email.email'    => 'El correo no tiene un formato válido.',
        ]);

        Password::sendResetLink($request->only('email'));

        // Respuesta siempre igual: así nadie puede averiguar qué correos están registrados
        return back()->with('estado', 'Si el correo está registrado, te enviamos un enlace para crear una nueva contraseña.');
    }

    public function mostrarRestablecer(Request $request, string $token): View
    {
        return view('auth.restablecer', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function restablecer(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'token'    => ['required'],
            'email'    => ['required', 'email'],
            'password' => ['required', 'confirmed', ReglaPassword::min(8)->letters()->numbers()],
        ], [
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'password.min'       => 'La contraseña debe tener al menos 8 caracteres.',
            'password.letters'   => 'La contraseña debe incluir al menos una letra.',
            'password.numbers'   => 'La contraseña debe incluir al menos un número.',
        ]);

        $estado = Password::reset($datos, function ($usuario, string $password) {
            $usuario->forceFill(['password' => $password])->setRememberToken(Str::random(60));
            $usuario->save();
            event(new PasswordReset($usuario));
        });

        if ($estado === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('estado', 'Listo, tu contraseña se actualizó. Ya puedes iniciar sesión.');
        }

        return back()->withErrors(['email' => 'El enlace no es válido o ya venció. Pide uno nuevo.'])->withInput($request->only('email'));
    }
}
