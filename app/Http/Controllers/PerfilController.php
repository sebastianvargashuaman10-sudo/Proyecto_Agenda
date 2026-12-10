<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\PerfilActualizarRequest;
use App\Http\Requests\PerfilAvisosRequest;
use App\Http\Requests\PerfilTemaRequest;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/** Preferencias de la cuenta: nombre, zona horaria, tema y avisos. */
class PerfilController extends Controller
{
    public function actualizar(PerfilActualizarRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $request->user()->update($datos);

        return ApiResponse::success('Perfil actualizado', 'Perfil guardado.', ['nombre' => $datos['name']], 200, ['mensaje' => 'Perfil guardado.', 'nombre' => $datos['name']]);
    }

    public function tema(PerfilTemaRequest $request): JsonResponse
    {
        $request->user()->update($request->validated());

        return ApiResponse::success('Tema actualizado', 'Tema actualizado.', [], 200, ['mensaje' => 'Tema actualizado.']);
    }

    public function avisos(PerfilAvisosRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $request->user()->update(['avisos_navegador' => $datos['activo']]);

        $mensaje = $datos['activo'] ? 'Avisos del navegador activados.' : 'Avisos del navegador desactivados.';

        return ApiResponse::success('Preferencia actualizada', $mensaje, [], 200, ['mensaje' => $mensaje]);
    }
}
