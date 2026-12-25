<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePacienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $pacienteId = $this->route('id');
        $esProvisional = $this->boolean('es_provisional');

        return [
            // Identificación y Tipo de Expediente
            'es_provisional'           => ['boolean'],
            'tipo_provisional_id'      => [$esProvisional ? 'required' : 'nullable', 'in:1,2'],
            'expediente_o_curp_madre' => ['required_if:tipo_provisional_id,1','nullable','string','max:25',
                                            function ($attribute, $value, $fail) {
                                                if ($this->input('tipo_provisional_id') == 1 && !empty($value)) {
                                                    $termino = mb_strtoupper(trim($value), 'UTF-8');
                                                    $existe = \App\Models\Pacientes::where('num_expediente', $termino)
                                                        ->orWhere('curp', $termino)
                                                        ->exists();

                                                    if (!$existe) {
                                                        $fail('No se encontró ninguna madre registrada con esa CURP o Número de Expediente.');
                                                    }
                                                }
                                            },
                                        ],
            'num_expediente'           => [
                'required',
                'string',
                'max:25',
                Rule::unique('pacientes', 'num_expediente')->ignore($pacienteId, 'id_paciente'),
            ],
            'curp'                     => [
                $esProvisional ? 'nullable' : 'required',
                'string',
                'size:18',
                Rule::unique('pacientes', 'curp')->ignore($pacienteId, 'id_paciente'),
            ],

            // Datos Personales
            'nombres'                  => ['required', 'string', 'max:100'],
            'apellido_paterno'         => ['required', 'string', 'max:100'],
            'apellido_materno'         => ['nullable', 'string', 'max:100'],
            'fecha_nacimiento'         => ['required', 'date', 'before_or_equal:today'],
            'edad'                     => ['required', 'integer', 'min:0'],
            'clave_edad_id'            => ['required', 'integer', 'in:1,2,3,4'],
            'sexo_id'                  => ['required', 'integer'],
            'sexo_nombre'              => ['required', 'string', 'max:20'],
            'entidad_nacimiento_id'    => ['required', 'integer'],
            'entidad_nacimiento'       => ['required', 'string', 'max:100'],
            'nacio_extranjero'         => ['boolean'],
            'es_migrante_retornado_id' => ['required', 'integer'],

            // Datos Médicos y Afiliación
            'afiliacion_id'            => ['required', 'integer'],
            'afiliacion_nombre'        => ['required', 'string', 'max:50'],
            'num_afiliacion'           => ['nullable', 'string', 'max:30'],
            'grupo_sanguineo'          => ['nullable', 'string', 'max:10'],
            'alergias'                 => ['nullable', 'string'],

            // Dirección (Tabla direcciones_pacientes)
            'reside_extranjero'        => ['boolean'],
            'pais_nombre'              => ['nullable', 'string', 'max:50'],
            'cve_estado'               => ['nullable', 'string', 'max:2'],
            'estado'                   => ['required', 'string', 'max:100'],
            'cve_municipio'            => ['nullable', 'string', 'max:3'],
            'municipio'                => ['required', 'string', 'max:100'],
            'localidad'                => ['required', 'string', 'max:100'],
            'localidad_especifica'     => ['nullable', 'string', 'max:150'],
            'tipo_vialidad_id'         => ['required', 'integer'],
            'tipo_vialidad_nombre'     => ['required', 'string', 'max:50'],
            'nombre_vialidad'          => ['required', 'string', 'max:150'],
            'numero_exterior'          => ['nullable', 'string', 'max:10'],
            'numero_interior'          => ['nullable', 'string', 'max:10'],
            'tipo_asentamiento_id'     => ['nullable', 'integer'],
            'tipo_asentamiento_nombre' => ['nullable', 'string', 'max:50'],
            'nombre_asentamiento'      => ['required', 'string', 'max:150'],
            'codigo_postal'            => ['nullable', 'string', 'max:5'],
            'se_ignora_cp'             => ['boolean'],
            'telefono'                 => ['nullable', 'string', 'max:15'],

            // Localización Física en Archivo (Tabla localizacion_fisica)
            'pasillo'                  => ['nullable', 'string', 'max:50'],
            'estante'                  => ['nullable', 'string', 'max:50'],
            'caja_nivel'               => ['nullable', 'string', 'max:50'],
        ];
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        $id = $this->route('paciente'); // ajusta al nombre del parámetro en tu ruta
        session()->flash('open_modal', 'modal-paciente-edit-' . $id);
        parent::failedValidation($validator);
    }
}
