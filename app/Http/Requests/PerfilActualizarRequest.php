<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PerfilActualizarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'timezone' => ['required', Rule::in(array_keys(config('memento.zonas_horarias')))],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Escribe tu nombre visible.',
            'timezone.required' => 'Selecciona una zona horaria.',
            'timezone.in' => 'La zona horaria seleccionada no es válida.',
        ];
    }
}
