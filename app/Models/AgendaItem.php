<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgendaItem extends Model
{
    protected $fillable = [
        'user_id', 'tipo', 'titulo', 'descripcion', 'categoria', 'prioridad',
        'inicia_en', 'termina_en', 'vence_en', 'recordatorio_en',
        'completado', 'completado_en',
    ];

    protected function casts(): array
    {
        return ['completado' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** "2026-12-05 14:30:00" -> "2026-12-05T14:30" (formato que entiende <input type="datetime-local">). */
    public static function fechaJson(?string $valor): ?string
    {
        return $valor ? str_replace(' ', 'T', substr($valor, 0, 16)) : null;
    }

    /**
     * Convierte una fila (de un modelo o de un procedimiento almacenado)
     * en el arreglo que viaja al navegador. Un solo lugar = un solo formato.
     */
    public static function paraJson(array|object $fila): array
    {
        $f = (array) $fila;

        return [
            'id'              => (int) $f['id'],
            'tipo'            => $f['tipo'],
            'titulo'          => $f['titulo'],
            'descripcion'     => $f['descripcion'] ?? '',
            'categoria'       => $f['categoria'],
            'prioridad'       => $f['prioridad'],
            'inicia_en'       => self::fechaJson($f['inicia_en'] ?? null),
            'termina_en'      => self::fechaJson($f['termina_en'] ?? null),
            'vence_en'        => self::fechaJson($f['vence_en'] ?? null),
            'recordatorio_en' => self::fechaJson($f['recordatorio_en'] ?? null),
            'completado'      => (bool) $f['completado'],
            // Fecha que usa el calendario: inicio del evento o fecha límite de la tarea
            'fecha'           => self::fechaJson($f['inicia_en'] ?? $f['vence_en'] ?? null),
        ];
    }
}
