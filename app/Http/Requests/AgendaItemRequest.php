<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Valida y normaliza los datos de una tarea o evento.
 * La ruta ya está protegida por el middleware "auth", así que authorize() devuelve true.
 */
class AgendaItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $esEvento = $this->input('tipo') === 'evento';

        return [
            'tipo'            => ['required', Rule::in(['tarea', 'evento'])],
            'titulo'          => ['required', 'string', 'max:150'],
            'descripcion'     => ['nullable', 'string', 'max:2000'],
            'categoria'       => ['required', Rule::in(array_keys(config('memento.categorias')))],
            'prioridad'       => ['required', Rule::in(array_keys(config('memento.prioridades')))],
            'inicia_en'       => [$esEvento ? 'required' : 'nullable', 'date'],
            'termina_en'      => $esEvento ? ['nullable', 'date', 'after_or_equal:inicia_en'] : ['nullable', 'date'],
            'vence_en'        => ['nullable', 'date'],
            'recordatorio_en' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'titulo.required'           => 'Escribe un título.',
            'titulo.max'                => 'El título puede tener hasta 150 caracteres.',
            'inicia_en.required'        => 'Indica cuándo empieza el evento.',
            'termina_en.after_or_equal' => 'El fin del evento no puede ser anterior a su inicio.',
            '*.date'                    => 'Una de las fechas no es válida.',
            '*.in'                      => 'Hay una opción que no es válida.',
        ];
    }

    /**
     * Datos listos para guardar: los eventos solo usan inicio/fin
     * y las tareas solo usan la fecha límite.
     */
    public function datos(): array
    {
        $v = $this->validated();
        $fecha = fn (?string $valor) => $valor ? Carbon::parse($valor)->format('Y-m-d H:i:s') : null;
        $esEvento = $v['tipo'] === 'evento';

        return [
            'tipo'            => $v['tipo'],
            'titulo'          => $v['titulo'],
            'descripcion'     => $v['descripcion'] ?? null,
            'categoria'       => $v['categoria'],
            'prioridad'       => $v['prioridad'],
            'inicia_en'       => $esEvento ? $fecha($v['inicia_en'] ?? null) : null,
            'termina_en'      => $esEvento ? $fecha($v['termina_en'] ?? null) : null,
            'vence_en'        => $esEvento ? null : $fecha($v['vence_en'] ?? null),
            'recordatorio_en' => $fecha($v['recordatorio_en'] ?? null),
        ];
    }
}
