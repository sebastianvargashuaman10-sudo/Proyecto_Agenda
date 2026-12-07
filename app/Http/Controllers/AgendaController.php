<?php

namespace App\Http\Controllers;

use App\Http\Requests\AgendaItemRequest;
use App\Models\AgendaItem;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Endpoints JSON de la agenda. Cada método hace una sola cosa:
 * leer con procedimientos almacenados, o escribir con Eloquent.
 * Siempre se filtra por el usuario con sesión: nadie toca datos ajenos.
 */
class AgendaController extends Controller
{
    private const FORMATO_BD = 'Y-m-d H:i:s';

    /** Fecha y hora actuales en la zona horaria elegida en el perfil. */
    private function ahora(Request $request): Carbon
    {
        return Carbon::now($request->user()->timezone);
    }

    /** Contadores de tareas (procedimiento sp_agenda_contadores). */
    private function contadores(int $userId): array
    {
        $fila = DB::select('CALL sp_agenda_contadores(?)', [$userId])[0];

        return [
            'total_tareas' => (int) $fila->total_tareas,
            'pendientes'   => (int) $fila->pendientes,
        ];
    }

    private function lista(array $filas): array
    {
        return array_map(fn ($fila) => AgendaItem::paraJson($fila), $filas);
    }

    /** GET /api/hoy: todo lo que necesita la pantalla "Mi día". */
    public function hoy(Request $request): JsonResponse
    {
        $usuario = $request->user();
        $ahora = $this->ahora($request);
        $inicio = $ahora->copy()->startOfDay();
        $fin = $inicio->copy()->addDay();

        $resumen = DB::select('CALL sp_agenda_resumen(?, ?, ?, ?)', [
            $usuario->id,
            $inicio->format(self::FORMATO_BD),
            $fin->format(self::FORMATO_BD),
            $ahora->format(self::FORMATO_BD),
        ])[0];

        $deHoy = DB::select('CALL sp_agenda_rango(?, ?, ?)', [
            $usuario->id,
            $inicio->format(self::FORMATO_BD),
            $fin->format(self::FORMATO_BD),
        ]);

        $tareas = $usuario->agendaItems()
            ->where('tipo', 'tarea')
            ->where('completado', false)
            ->orderByRaw('vence_en IS NULL')
            ->orderBy('vence_en')
            ->limit(4)
            ->get()
            ->map(fn (AgendaItem $item) => AgendaItem::paraJson($item->getAttributes()))
            ->all();

        return response()->json([
            'total_hoy'            => (int) $resumen->total_hoy,
            'proximo_titulo'       => $resumen->proximo_titulo,
            'proximo_recordatorio' => AgendaItem::fechaJson($resumen->proximo_recordatorio),
            'hoy'                  => $this->lista($deHoy),
            'tareas'               => $tareas,
            'contadores'           => $this->contadores($usuario->id),
        ]);
    }

    /** GET /api/agenda?desde=2026-12-01&hasta=2026-12-31: elementos de un rango (calendario). */
    public function index(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'desde' => ['required', 'date_format:Y-m-d'],
            'hasta' => ['required', 'date_format:Y-m-d', 'after_or_equal:desde'],
        ]);

        $desde = Carbon::createFromFormat('Y-m-d', $datos['desde'])->startOfDay();
        $hasta = Carbon::createFromFormat('Y-m-d', $datos['hasta'])->startOfDay()->addDay(); // el fin es exclusivo

        // Protección: no permitir rangos enormes
        abort_if($desde->diffInDays($hasta) > 62, 422, 'El rango de fechas es demasiado grande.');

        $filas = DB::select('CALL sp_agenda_rango(?, ?, ?)', [
            $request->user()->id,
            $desde->format(self::FORMATO_BD),
            $hasta->format(self::FORMATO_BD),
        ]);

        return response()->json(['items' => $this->lista($filas)]);
    }

    /** GET /api/tareas: todas las tareas (alimenta la tabla DataTable). */
    public function tareas(Request $request): JsonResponse
    {
        $items = $request->user()->agendaItems()
            ->where('tipo', 'tarea')
            ->orderBy('completado')
            ->orderByRaw('vence_en IS NULL')
            ->orderBy('vence_en')
            ->limit(2000)
            ->get()
            ->map(fn (AgendaItem $item) => AgendaItem::paraJson($item->getAttributes()))
            ->all();

        return response()->json([
            'data'       => $items,
            'contadores' => $this->contadores($request->user()->id),
        ]);
    }

    /** GET /api/recordatorios: avisos de los últimos 10 minutos y las próximas 24 horas. */
    public function recordatorios(Request $request): JsonResponse
    {
        $ahora = $this->ahora($request);

        $filas = DB::select('CALL sp_agenda_recordatorios(?, ?, ?)', [
            $request->user()->id,
            $ahora->copy()->subMinutes(10)->format(self::FORMATO_BD),
            $ahora->copy()->addDay()->format(self::FORMATO_BD),
        ]);

        return response()->json([
            'ahora' => $ahora->format('Y-m-d\TH:i:s'),
            'items' => $this->lista($filas),
        ]);
    }

    /** POST /api/agenda */
    public function store(AgendaItemRequest $request): JsonResponse
    {
        $item = $request->user()->agendaItems()->create($request->datos())->refresh();

        return response()->json([
            'mensaje'    => $item->tipo === 'evento' ? 'Evento agregado a tu agenda.' : 'Tarea agregada a tu agenda.',
            'item'       => AgendaItem::paraJson($item->getAttributes()),
            'contadores' => $this->contadores($request->user()->id),
        ], 201);
    }

    /** PUT /api/agenda/{id} */
    public function update(AgendaItemRequest $request, int $id): JsonResponse
    {
        $item = $request->user()->agendaItems()->findOrFail($id);
        $item->update($request->datos());
        $item->refresh();

        return response()->json([
            'mensaje'    => 'Cambios guardados.',
            'item'       => AgendaItem::paraJson($item->getAttributes()),
            'contadores' => $this->contadores($request->user()->id),
        ]);
    }

    /** DELETE /api/agenda/{id} */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $request->user()->agendaItems()->findOrFail($id)->delete();

        return response()->json([
            'mensaje'    => 'Elemento eliminado.',
            'contadores' => $this->contadores($request->user()->id),
        ]);
    }

    /** PATCH /api/agenda/{id}/completar  (cuerpo: {"completado": true}) */
    public function completar(Request $request, int $id): JsonResponse
    {
        $request->validate(['completado' => ['required', 'boolean']]);

        // findOrFail confirma que la tarea existe y es del usuario (si no, 404)
        $item = $request->user()->agendaItems()->where('tipo', 'tarea')->findOrFail($id);

        DB::statement('CALL sp_agenda_marcar(?, ?, ?, ?)', [
            $request->user()->id,
            $item->id,
            $request->boolean('completado') ? 1 : 0,
            $this->ahora($request)->format(self::FORMATO_BD),
        ]);

        $item->refresh();

        return response()->json([
            'item'       => AgendaItem::paraJson($item->getAttributes()),
            'contadores' => $this->contadores($request->user()->id),
        ]);
    }
}
