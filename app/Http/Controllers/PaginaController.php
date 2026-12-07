<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/** Páginas Blade. El contenido dinámico lo pide el JavaScript a AgendaController. */
class PaginaController extends Controller
{
    public function hoy(Request $request): View
    {
        $primerNombre = explode(' ', trim($request->user()->name))[0] ?: 'amigo';

        return view('paginas.hoy', ['primerNombre' => $primerNombre]);
    }

    public function calendario(): View
    {
        return view('paginas.calendario');
    }

    public function tareas(Request $request): View
    {
        return view('paginas.tareas', ['buscar' => (string) $request->query('buscar', '')]);
    }

    public function ajustes(): View
    {
        return view('paginas.ajustes');
    }
}
