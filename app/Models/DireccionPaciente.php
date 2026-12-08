<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

#[fillable([
    'id_paciente',
    'reside_extranjero',
    'pais_nombre',
    'cve_estado',
    'estado',
    'cve_municipio',
    'municipio',
    'localidad',
    'localidad_especifica',
    'tipo_vialidad_id',
    'tipo_vialidad_nombre',
    'nombre_vialidad',
    'numero_exterior',
    'numero_interior',
    'tipo_asentamiento_id',
    'tipo_asentamiento_nombre',
    'nombre_asentamiento',
    'codigo_postal',
    'se_ignora_cp',
    'telefono'
])]
class DireccionPaciente extends Model
{
    protected $table = 'direcciones_pacientes';
    protected $primaryKey = 'id_direccion';
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'reside_extranjero' => 'boolean',
            'se_ignora_cp' => 'boolean'
        ];
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Pacientes::class, 'id_paciente', 'id_paciente');
    }

}
