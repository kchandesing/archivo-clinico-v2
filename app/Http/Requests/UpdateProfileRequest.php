<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $usuarioId = $this->user()->id_usuario;

        return [
            'nombres'          => ['required', 'string', 'max:50'],
            'apellido_paterno' => ['required', 'string', 'max:50'],
            'apellido_materno' => ['nullable', 'string', 'max:50'],

        ];
    }

    public function messages(): array
    {
        return [
            'nombres.required'          => 'El nombre es obligatorio.',
            'apellido_paterno.required' => 'El primer apellido es obligatorio.',
        ];
    }
}
