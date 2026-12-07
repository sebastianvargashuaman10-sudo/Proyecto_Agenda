<?php

namespace App\Http\Controllers;

use App\Models\User;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\ConnectException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

/**
 * Inicio de sesión con Google (OAuth 2.0 mediante Laravel Socialite).
 *
 * Por qué a veces falla "la primera vez": Laravel guarda un valor secreto ("state") en la sesión
 * antes de ir a Google y lo compara al volver. Si la persona abrió el sitio como 127.0.0.1:8000 y
 * Google la devuelve a localhost:8000, son "sitios distintos" para el navegador: la cookie de sesión
 * no viaja y la comparación falla. Aquí lo evitamos de dos maneras:
 *   1) redirigir() nos lleva primero al mismo host que está registrado en Google.
 *   2) si aun así se pierde la sesión, callback() reintenta UNA vez de forma automática.
 */
class GoogleAuthController extends Controller
{
    /** Paso 1: enviamos a la persona a la pantalla de Google. */
    public function redirigir(Request $request): RedirectResponse
    {
        $esperado = $this->origenEsperado();

        // Si entró por otro host (127.0.0.1 vs localhost, http vs https, otro puerto), la sesión no se
        // compartiría con la dirección de retorno. Empezamos el flujo en el host correcto.
        // "canonico=1" evita bucles si un proxy cambia lo que Laravel ve como host.
        if ($esperado && ! $request->boolean('canonico') && $request->getSchemeAndHttpHost() !== $esperado) {
            return redirect()->away($esperado.route('google.redirigir', ['canonico' => 1], false));
        }

        return Socialite::driver('google')->redirect();
    }

    /** Paso 2: Google nos devuelve a esta ruta con los datos de la cuenta. */
    public function callback(Request $request): RedirectResponse
    {
        // La persona pulsó "Cancelar" en la pantalla de Google
        if ($request->has('error')) {
            return $this->fallo('Cancelaste el inicio de sesión con Google. Puedes intentarlo de nuevo cuando quieras.');
        }

        try {
            $google = Socialite::driver('google')->user();
        } catch (InvalidStateException $e) {
            // Se perdió la sesión en el viaje. Reintentamos una sola vez, sin que la persona haga nada.
            if (! $request->session()->pull('google_reintento', false)) {
                $request->session()->put('google_reintento', true);

                return redirect()->route('google.redirigir');
            }
            report($e);

            return $this->fallo('No pudimos validar tu sesión con Google. Inténtalo de nuevo.');
        } catch (ConnectException $e) {
            report($e);

            return $this->fallo('No hay conexión con Google. Revisa tu internet e inténtalo de nuevo.');
        } catch (ClientException $e) {
            report($e);

            return $this->fallo('Google rechazó la solicitud (el código ya se usó o venció). Vuelve a pulsar "Continuar con Google".');
        } catch (\Throwable $e) {
            report($e);

            return $this->fallo(config('app.debug')
                ? 'Error con Google: '.$e->getMessage()
                : 'No pudimos iniciar sesión con Google. Inténtalo de nuevo.');
        }

        $request->session()->forget('google_reintento');

        // Solo aceptamos correos que Google ya verificó
        if (! ($google->user['email_verified'] ?? false) || ! $google->getEmail()) {
            return $this->fallo('Tu cuenta de Google no tiene un correo verificado.');
        }

        // ¿Ya entró antes con Google, o ya existe una cuenta con ese correo?
        $usuario = User::where('google_id', $google->getId())->first()
            ?? User::where('email', $google->getEmail())->first();

        if ($usuario) {
            $usuario->update([
                'google_id' => $google->getId(),
                'avatar'    => $google->getAvatar(),
            ]);
        } else {
            $usuario = User::create([
                'name'      => $google->getName() ?: Str::before($google->getEmail(), '@'),
                'email'     => $google->getEmail(),
                'google_id' => $google->getId(),
                'avatar'    => $google->getAvatar(),
            ]);
            $usuario->forceFill(['email_verified_at' => now()])->save();
        }

        Auth::login($usuario, true);
        $request->session()->regenerate();

        return redirect()->intended(route('hoy'));
    }

    /** "http://localhost:8000" (el origen registrado en GOOGLE_REDIRECT_URI), o null si no está configurado. */
    private function origenEsperado(): ?string
    {
        $partes = parse_url((string) config('services.google.redirect'));
        if (empty($partes['host'])) {
            return null;
        }

        return ($partes['scheme'] ?? 'http').'://'.$partes['host'].(isset($partes['port']) ? ':'.$partes['port'] : '');
    }

    private function fallo(string $mensaje): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['email' => $mensaje]);
    }
}
