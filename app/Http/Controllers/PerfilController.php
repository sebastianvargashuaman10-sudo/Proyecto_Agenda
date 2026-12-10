<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\PerfilActualizarRequest;
use App\Http\Requests\PerfilAvisosRequest;
use App\Http\Requests\PerfilTemaRequest;
use Illuminate\Http\JsonResponse;

/** Preferencias de la cuenta: nombre, zona horaria, tema y avisos. */
class PerfilController extends Controller
{
    public function actualizar(PerfilActualizarRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $request->user()->update($datos);

        return response()->json(['mensaje' => 'Perfil guardado.', 'nombre' => $datos['name']]);
    }

    public function tema(PerfilTemaRequest $request): JsonResponse
    {
        $request->user()->update($request->validated());

        return response()->json(['mensaje' => 'Tema actualizado.']);
    }

    public function avisos(PerfilAvisosRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $request->user()->update(['avisos_navegador' => $datos['activo']]);

        return response()->json([
            'mensaje' => $datos['activo'] ? 'Avisos del navegador activados.' : 'Avisos del navegador desactivados.',
        ]);
    }
}
