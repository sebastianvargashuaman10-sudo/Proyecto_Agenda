<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Preferencias de la cuenta: nombre, zona horaria, tema y avisos. */
class PerfilController extends Controller
{
    public function actualizar(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'name'     => ['required', 'string', 'max:80'],
            'timezone' => ['required', Rule::in(array_keys(config('memento.zonas_horarias')))],
        ], [
            'name.required' => 'Escribe tu nombre visible.',
        ]);

        $request->user()->update($datos);

        return response()->json(['mensaje' => 'Perfil guardado.', 'nombre' => $datos['name']]);
    }

    public function tema(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'theme' => ['required', Rule::in(array_keys(config('memento.temas')))],
        ]);

        $request->user()->update($datos);

        return response()->json(['mensaje' => 'Tema actualizado.']);
    }

    public function avisos(Request $request): JsonResponse
    {
        $datos = $request->validate(['activo' => ['required', 'boolean']]);

        $request->user()->update(['avisos_navegador' => $request->boolean('activo')]);

        return response()->json([
            'mensaje' => $datos['activo'] ? 'Avisos del navegador activados.' : 'Avisos del navegador desactivados.',
        ]);
    }
}
