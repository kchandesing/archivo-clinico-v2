<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUsuariosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $usuario = $this->route('usuario');
        $usuarioId = is_object($usuario) ? $usuario->id_usuario : $usuario;

        return [
            'role'             => ['required', 'string', 'exists:roles,name'],
            'nombres'          => ['required', 'string', 'max:50'],
            'apellido_paterno' => ['required', 'string', 'max:50'],
            'apellido_materno' => ['nullable', 'string', 'max:50'],
            'email'            => ['required', 'email', 'max:100', 
            Rule::unique('usuarios', 'email')->ignore($usuarioId, 'id_usuario'),],
        ];
    }

    public function messages(): array
    {
        return [
            'role.required'             => 'Debes seleccionar un perfil de acceso.',
            'role.exists'               => 'El perfil seleccionado no es válido.',
            'nombres.required'          => 'El nombre es obligatorio.',
            'apellido_paterno.required' => 'El apellido paterno es obligatorio.',
            'email.required'            => 'El correo electrónico es obligatorio.',
            'email.unique'              => 'Este correo ya está registrado en el sistema.',
            // 'password.min'              => 'La contraseña debe tener al menos 8 caracteres.',
            // 'password.confirmed'        => 'Las contraseñas no coinciden.',
        ];
    }
}