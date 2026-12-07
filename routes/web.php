<?php

use App\Http\Controllers\AgendaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\PaginaController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PerfilController;
use Illuminate\Support\Facades\Route;

// La raíz decide a dónde ir según si hay sesión o no.
Route::get('/', fn () => redirect()->route(auth()->check() ? 'hoy' : 'login'));

/* ---------- Solo visitantes (sin sesión) ---------- */
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'mostrarLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

    Route::get('/registro', [AuthController::class, 'mostrarRegistro'])->name('registro');
    Route::post('/registro', [AuthController::class, 'registro'])->middleware('throttle:6,1');

    Route::get('/olvide-contrasena', [PasswordController::class, 'mostrarOlvide'])->name('password.request');
    Route::post('/olvide-contrasena', [PasswordController::class, 'enviarEnlace'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/restablecer/{token}', [PasswordController::class, 'mostrarRestablecer'])->name('password.reset');
    Route::post('/restablecer', [PasswordController::class, 'restablecer'])->name('password.update');

    Route::get('/auth/google', [GoogleAuthController::class, 'redirigir'])->name('google.redirigir');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('google.callback');
});

/* ---------- Solo usuarios con sesión ---------- */
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Páginas (Blade)
    Route::get('/hoy', [PaginaController::class, 'hoy'])->name('hoy');
    Route::get('/calendario', [PaginaController::class, 'calendario'])->name('calendario');
    Route::get('/tareas', [PaginaController::class, 'tareas'])->name('tareas');
    Route::get('/ajustes', [PaginaController::class, 'ajustes'])->name('ajustes');

    // Endpoints JSON que consume el JavaScript (fetch)
    Route::prefix('api')->name('api.')->group(function () {
        Route::get('/hoy', [AgendaController::class, 'hoy'])->name('hoy');
        Route::get('/tareas', [AgendaController::class, 'tareas'])->name('tareas');
        Route::get('/recordatorios', [AgendaController::class, 'recordatorios'])->name('recordatorios');

        Route::get('/agenda', [AgendaController::class, 'index'])->name('agenda.index');
        Route::post('/agenda', [AgendaController::class, 'store'])->name('agenda.store');
        Route::put('/agenda/{id}', [AgendaController::class, 'update'])->whereNumber('id')->name('agenda.update');
        Route::delete('/agenda/{id}', [AgendaController::class, 'destroy'])->whereNumber('id')->name('agenda.destroy');
        Route::patch('/agenda/{id}/completar', [AgendaController::class, 'completar'])->whereNumber('id')->name('agenda.completar');

        Route::patch('/perfil', [PerfilController::class, 'actualizar'])->name('perfil.actualizar');
        Route::patch('/perfil/tema', [PerfilController::class, 'tema'])->name('perfil.tema');
        Route::patch('/perfil/avisos', [PerfilController::class, 'avisos'])->name('perfil.avisos');
    });
});
